<?php
declare(strict_types=1);
require_once __DIR__.'/SqlCreatorsTokenCache.php';
/** Independent one-way token cache authority. Ordinary runtime rollback
 * MUST NOT change this mode. Explicit provisioning only; never export
 * encrypted tokens to legacy files. No schema creation or HTTP endpoint. */
final class DF_CreatorsTokenAuthority {
    public const GUARD='.df-creators-token-sql';
    public const GUARD_BYTES="DF_CREATORS_TOKEN_SQL_V1\n";
    private ?DF_SqlCreatorsTokenCache $cache=null;
    public function __construct(private string $root,private Closure $connect,private Closure $admit,private Closure $master){
        if(realpath($root)!==$root||is_link($root))throw new LogicException('Invalid token authority root');
    }
    /** Same trusted private bootstrap source as CreatorsCredentials vault
     * overlay. Do not reuse the actual vault encryption key. */
    public static function bootstrapMaster():string{
        require_once dirname(__DIR__).'/config/ConfigLocator.php';
        $path=DF_ConfigLocator::privatePath('admin.local.php');
        $config=is_string($path)&&is_file($path)?require $path:null;
        return self::masterFromConfig($config);
    }
    public static function masterFromConfig(mixed $config):string{
        $hex=is_array($config)&&is_string($config['totp_key_hex']??null)?strtolower(trim($config['totp_key_hex'])):'';
        if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new RuntimeException('Token bootstrap key unavailable');
        $key=hex2bin($hex);if(!is_string($key)||strlen($key)!==32)throw new RuntimeException('Token bootstrap key unavailable');
        return $key;
    }
    private function key():string{
        $master=($this->master)();
        if(!is_string($master)||strlen($master)!==32)throw new RuntimeException('Token bootstrap key unavailable');
        return $master;
    }
    private static function verifier(string $master):string{
        return hash_hmac('sha256','DealFinder/CreatorsTokenCache/authority/v1',hash_hkdf('sha256',$master,32,'DealFinder/CreatorsTokenCache/v1/verifier'),true);
    }
    private function guard():bool{
        $dir=$this->root.'/app/config';$path=$dir.'/'.self::GUARD;
        if(realpath($dir)!==$dir||is_link($dir)||!is_readable($dir))throw new RuntimeException('Token authority guard unavailable');
        clearstatcache(true,$path);$st=@lstat($path);
        if($st===false){
            $names=scandir($dir);if($names===false||in_array(self::GUARD,$names,true))throw new RuntimeException('Token authority guard unavailable');
            return false;
        }
        if(($st['mode']&0170000)!==0100000||$st['nlink']!==1||$st['size']!==strlen(self::GUARD_BYTES))throw new RuntimeException('Token authority guard invalid');
        $fp=@fopen($path,'rb');if(!$fp)throw new RuntimeException('Token authority guard unavailable');
        try{
            $a=fstat($fp);$raw=stream_get_contents($fp,64);$b=fstat($fp);clearstatcache(true,$path);$c=@lstat($path);
            if(!$a||!$b||!$c||$raw!==self::GUARD_BYTES)throw new RuntimeException('Token authority guard invalid');
            foreach(['dev','ino','size','mtime','ctime','nlink','mode'] as $k)if($st[$k]!==$a[$k]||$a[$k]!==$b[$k]||$b[$k]!==$c[$k])throw new RuntimeException('Token authority guard changed');
            return true;
        }finally{fclose($fp);}
    }
    private function connection():PDO{
        $pdo=($this->connect)();
        if(!$pdo instanceof PDO||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new RuntimeException('Token authority connection invalid');
        return $pdo;
    }
    private static function rows(PDO $pdo,string $sql,array $args=[]):array{
        $q=$pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Token authority query failed');
        try{return $q->fetchAll(PDO::FETCH_NUM);}finally{$q->closeCursor();}
    }
    private static function tables(PDO $pdo):array{
        return self::rows($pdo,"SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_creators_token_cache','df_creators_token_authority') ORDER BY TABLE_NAME");
    }
    private static function schema(PDO $pdo):void{
        if(self::tables($pdo)!==[['df_creators_token_authority','InnoDB','BASE TABLE'],['df_creators_token_cache','InnoDB','BASE TABLE']])throw new RuntimeException('Token authority schema incomplete');
        if(self::rows($pdo,"SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN ('df_creators_token_cache','df_creators_token_authority')"))throw new RuntimeException('Unexpected token authority trigger');
    }
    /** Legacy only if neither tables, guard nor previous activation audit exists.
     * Partial provisioning, loss of a table, wrong key and DB error fail closed. */
    public function observe():string{
        try{
            $guard=$this->guard();$pdo=$this->connection();$tables=self::tables($pdo);
            $audit=self::rows($pdo,"SELECT id FROM df_users_audit_log WHERE event_type='runtime.token.authority.activate' LIMIT 1");
            if(!$guard&&!$tables&&!$audit)return 'legacy';
            if(!$guard||!$audit)throw new RuntimeException();
            self::schema($pdo);
            $rows=self::rows($pdo,'SELECT id,schema_version,key_verifier FROM df_creators_token_authority ORDER BY id LIMIT 2');
            if(count($rows)!==1||(int)$rows[0][0]!==1||(int)$rows[0][1]!==1||!is_string($rows[0][2])||!hash_equals(self::verifier($this->key()),$rows[0][2]))throw new RuntimeException();
            return 'mysql';
        }catch(Throwable){throw new RuntimeException('Token authority unavailable');}
    }
    /** No automatic activation, no file reads or token import. Operator must
     * provision both tables and the permanent guard under maintenance first.
     * Partial preparation is deliberately unavailable, never legacy fallback. */
    public function initialize(int $actor,Closure $authorize,Closure $releaseGate):array{
        if($actor<1||$authorize($actor)!==true||$releaseGate()!==true)throw new LogicException('Token activation denied');
        DF_PortalWriterBarrier::assertExclusive($this->root);
        if(!$this->guard())throw new RuntimeException('Token authority guard missing');
        $pdo=$this->connection();self::schema($pdo);
        if(self::rows($pdo,"SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log'")!==[['InnoDB','BASE TABLE']]||self::rows($pdo,"SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE='df_users_audit_log'"))throw new RuntimeException('Token audit schema unavailable');
        $verifier=self::verifier($this->key());
        if(!$pdo->beginTransaction())throw new RuntimeException('Token activation unavailable');
        try{
            if(self::rows($pdo,'SELECT id FROM df_creators_token_authority LIMIT 2 FOR UPDATE')||self::rows($pdo,'SELECT key_hash FROM df_creators_token_cache LIMIT 1 FOR UPDATE')||self::rows($pdo,"SELECT id FROM df_users_audit_log WHERE event_type='runtime.token.authority.activate' LIMIT 1 FOR UPDATE"))throw new RuntimeException('Token activation requires empty new tables');
            $q=$pdo->prepare('INSERT INTO df_creators_token_authority VALUES(1,1,?)');$q->execute([$verifier]);if($q->rowCount()!==1)throw new RuntimeException('Token activation write failed');$q->closeCursor();
            $q=$pdo->prepare('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)');
            $q->execute([$actor,time(),'runtime.token.authority.activate','{"schema":1,"legacy_token_import":false}']);if($q->rowCount()!==1)throw new RuntimeException('Token activation audit failed');$q->closeCursor();
            DF_PortalWriterBarrier::assertExclusive($this->root);
            if($authorize($actor)!==true||$releaseGate()!==true||!$this->guard()||!hash_equals($verifier,self::verifier($this->key())))throw new RuntimeException('Token activation authorization changed');
            if(!$pdo->commit())throw new RuntimeException('Token activation unconfirmed');
            if($this->observe()!=='mysql')throw new RuntimeException('Token activation unconfirmed');
            return ['status'=>'confirmed','mode'=>'mysql','legacy_tokens_imported'=>0];
        }catch(Throwable){
            if($pdo->inTransaction())$pdo->rollBack();
            throw new RuntimeException('Token activation unconfirmed; inspect authority before retry');
        }
    }
    /** Explicit post-activation invalidation of legacy token cache files.
     * Never reads token contents, never touches ordinary cache or lock files.
     * A partial removal is safe only while the independent SQL authority stays
     * active; repeat under a new authorized exclusive maintenance lease. */
    public function purgeLegacy(int $actor,Closure $authorize,Closure $releaseGate):array{
        $check=function()use($actor,$authorize,$releaseGate):void{
            if($actor<1||$authorize($actor)!==true||$releaseGate()!==true)throw new LogicException('Token invalidation denied');
            DF_PortalWriterBarrier::assertExclusive($this->root);
            if($this->observe()!=='mysql')throw new RuntimeException('Encrypted token authority required');
        };
        $check();
        $dir=$this->root.'/app/modules/search-engine/cache/creators';
        if(realpath($dir)!==$dir||is_link($dir)||!is_readable($dir)||!is_writable($dir))throw new RuntimeException('Token cache directory unavailable');
        $names=scandir($dir);if($names===false||count($names)>10000)throw new RuntimeException('Token inventory unavailable');
        $files=[];
        foreach($names as $name){
            if(!str_starts_with($name,'creators-token-')||!str_ends_with($name,'.json'))continue;
            if(!preg_match('/^creators-token-[a-f0-9]{64}\.json$/D',$name))throw new RuntimeException('Unknown token file identity');
            $p=$dir.'/'.$name;clearstatcache(true,$p);$st=@lstat($p);
            if(!$st||($st['mode']&0170000)!==0100000||$st['nlink']!==1||count($files)>=2000)throw new RuntimeException('Token file identity invalid');
            $files[$p]=$st;
        }
        $removed=0;
        foreach($files as $p=>$st){
            $check();if(realpath($dir)!==$dir)throw new RuntimeException('Token directory changed');
            clearstatcache(true,$p);$actual=@lstat($p);
            if(!$actual)throw new RuntimeException('Token file changed');
            foreach(['dev','ino','size','mtime','ctime','mode','nlink'] as $k)if($actual[$k]!==$st[$k])throw new RuntimeException('Token file changed');
            if(!unlink($p))throw new RuntimeException('Token invalidation incomplete');
            clearstatcache(true,$p);if(file_exists($p)||is_link($p))throw new RuntimeException('Token invalidation unconfirmed');
            $removed++;
        }
        $check();$names=scandir($dir);
        if($names===false)throw new RuntimeException('Token inventory unavailable');
        foreach($names as $name)if(str_starts_with($name,'creators-token-')&&str_ends_with($name,'.json'))throw new RuntimeException('Legacy token inventory changed');
        if($removed>0){
            $pdo=$this->connection();
            $q=$pdo->prepare('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)');
            if(!$q->execute([$actor,time(),'runtime.token.legacy.invalidate',json_encode(['removed'=>$removed],JSON_THROW_ON_ERROR)])||$q->rowCount()!==1)throw new RuntimeException('Token invalidation audit unconfirmed');
            $q->closeCursor();
        }
        return ['status'=>'confirmed','removed'=>$removed,'provider_revocation'=>false];
    }
    /** Request factory. Only explicit legacy mode returns null; no fallback
     * on connection error, key loss, partial provisioning or later rollback. */
    public function repository():?DF_SqlCreatorsTokenCache{
        if(($this->admit)()!==true)throw new RuntimeException('Token cache writer not admitted');
        if($this->observe()==='legacy')return null;
        return $this->cache??=new DF_SqlCreatorsTokenCache($this->connection(),fn()=>($this->admit)()===true&&$this->observe()==='mysql',$this->key());
    }
}
