<?php
declare(strict_types=1);
require_once __DIR__.'/PortalWriterAdmission.php';
/** A versioned, explicitly allowlisted projection of LOCAL overrides only.
 * Do not substitute for the existing effective configuration/default merge.
 * Never accepts private files, URLs, credentials, tags, account IDs, raw config
 * text, storage authority flags, load-balancer route maps or arbitrary strings. */
final class DF_PortalOperationalConfigProjection {
    public const VERSION=1;
    public const MAX_BYTES=4096;
    private const OFFERS=[
        'economy_mode'=>['bool'], 'min_market_refresh_interval_seconds'=>['int',0,900],
        'max_homepage_products'=>['int',1,50], 'max_queries_per_refresh'=>['int',1,6],
        'max_category_queries_per_refresh'=>['int',1,5], 'max_collection_queries_per_refresh'=>['int',1,6],
        'min_saving_percent'=>['int',1,99], 'max_products_per_theme'=>['int',1,10],
    ];
    private const PROVIDER=[
        'mode'=>['enum','legacy','hybrid','api'],
        'fallback_on_error'=>['bool'], 'diagnostics.enabled'=>['bool'], 'diagnostics.retention_days'=>['int',1,30],
        'creators.enabled'=>['bool'], 'creators.features.search'=>['bool'], 'creators.features.get_items'=>['bool'],
        'creators.features.comparison'=>['bool'], 'creators.budget.max_tpd'=>['int',0,100000],
        'creators.budget.daily_cap_disabled'=>['bool'], 'creators.budget.daily_safety_margin'=>['ratio',0.01,1.0],
        'creators.budget.search_reserve_ratio'=>['ratio',0.0,1.0], 'creators.cache.offers_ttl'=>['int',60,3600],
        'creators.comparison.max_live_marketplaces'=>['int',1,9], 'creators.comparison.verified_cross_asin_search'=>['bool'],
        'endpoint_rate_limit.max_requests'=>['int',1,100], 'endpoint_rate_limit.window_seconds'=>['int',1,3600],
        'comparison_rate_limit.max_requests'=>['int',1,100], 'comparison_rate_limit.window_seconds'=>['int',1,3600],
    ];
    private static function rules(string $kind):array {
        return match($kind){'offers'=>self::OFFERS,'provider'=>self::PROVIDER,default=>throw new InvalidArgumentException('Unsupported config projection')};
    }
    private static function normalize(mixed $v,array $rule):mixed {
        $ok=match($rule[0]){
            'bool'=>is_bool($v),
            'int'=>is_int($v)&&$v>=$rule[1]&&$v<=$rule[2],
            'ratio'=>(is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=$rule[1]&&$v<=$rule[2],
            'enum'=>is_string($v)&&in_array($v,array_slice($rule,1),true),
            default=>false,
        };
        if(!$ok)throw new InvalidArgumentException('Invalid config projection value');
        return $rule[0]==='ratio'?(float)$v:$v;
    }
    private static function encodeProjection(string $kind,array $fields):string {
        $rules=self::rules($kind);if(!$fields||array_diff_key($fields,$rules))throw new InvalidArgumentException('Invalid config projection fields');
        foreach($fields as $k=>$v)$fields[$k]=self::normalize($v,$rules[$k]);
        ksort($fields,SORT_STRING);
        $raw=json_encode(['version'=>self::VERSION,'kind'=>$kind,'overrides'=>$fields],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);
        if(strlen($raw)>self::MAX_BYTES)throw new InvalidArgumentException('Config projection too large');return $raw;
    }
    public static function project(string $kind,array $data):string {
        $out=[];foreach(self::rules($kind) as $path=>$rule){
            $v=$data;$present=true;
            foreach(explode('.',$path) as $key){
                if(!is_array($v))throw new InvalidArgumentException('Invalid config projection structure');
                if(!array_key_exists($key,$v)){$present=false;break;}$v=$v[$key];
            }
            if($present)$out[$path]=self::normalize($v,$rule);
        }
        return self::encodeProjection($kind,$out);
    }
    public static function decode(string $kind,string $raw):array {
        if(strlen($raw)>self::MAX_BYTES)throw new InvalidArgumentException('Config projection too large');
        $p=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
        if(!is_array($p)||($p['version']??null)!==self::VERSION||($p['kind']??null)!==$kind||!is_array($p['overrides']??null)||self::encodeProjection($kind,$p['overrides'])!==$raw)throw new InvalidArgumentException('Invalid canonical config projection');
        return $p['overrides'];
    }
}
/** SQL shadow of explicit local overrides. No production config selector,
 * no migration execution, no secrets. Admin writes require the existing
 * shared Admin advisory lock; source remains authoritative. */
final class DF_PortalOperationalConfigShadow {
    private bool $failed=false;
    public function __construct(private PDO $pdo){}
    private function fixture():void {
        if($this->failed||PHP_SAPI!=='cli'||getenv('DF_R16_DISPOSABLE_MYSQL')!=='YES'||$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$this->pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$this->pdo->getAttribute(PDO::ATTR_PERSISTENT)||$this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$this->pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$this->pdo->inTransaction()||$this->pdo->query('SELECT DATABASE()')->fetchColumn()!=='df_r16_test')throw new LogicException('Disposable MySQL fixture required');
    }
    private function liveConnection():void {
        if($this->failed||$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$this->pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$this->pdo->getAttribute(PDO::ATTR_PERSISTENT)||$this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$this->pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$this->pdo->inTransaction()||$this->pdo->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder')throw new LogicException('Invalid config shadow connection');
    }
    public function schemaLive():string {
        try{
            $this->liveConnection();
            $engine=$this->pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_engine_operational_config' AND TABLE_TYPE='BASE TABLE'")->fetchColumn();
            if($engine===false)return 'missing';
            if($engine!=='InnoDB')return 'incompatible';
            $expected=['config_key'=>'varbinary(32)','schema_version'=>'smallint unsigned','payload'=>'varbinary(4096)','payload_sha256'=>'binary(32)','copied_at'=>'bigint unsigned'];$actual=[];
            $rows=$this->pdo->query("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_engine_operational_config'")->fetchAll(PDO::FETCH_ASSOC);
            foreach($rows as $row)if($row['IS_NULLABLE']==='NO')$actual[$row['COLUMN_NAME']]=strtolower($row['COLUMN_TYPE']);
            ksort($expected);ksort($actual);
            $pk=$this->pdo->query("SELECT COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_engine_operational_config' AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX")->fetchAll(PDO::FETCH_ASSOC);
            return count($rows)===count($expected)&&$expected===$actual&&count($pk)===1&&$pk[0]['COLUMN_NAME']==='config_key'&&$pk[0]['SUB_PART']===null?'ready':'incompatible';
        }catch(Throwable $e){return 'unavailable';}
    }
    /** Read-only, returns status only. A matching copy does not authorize cutover. */
    public function compareLive(string $kind,Closure $readSource):string {
        try{
            $kind=self::key($kind);$schema=$this->schemaLive();if($schema!=='ready')return $schema;
            $raw=DF_PortalOperationalConfigProjection::project($kind,$readSource());$sql=$this->readRaw($kind,false);
            if(DF_PortalOperationalConfigProjection::project($kind,$readSource())!==$raw)return 'source_changed';
            return $sql===null?'missing_row':($sql===$raw?'identical':'different');
        }catch(Throwable $e){return 'unavailable';}
    }
    /** Only the already authorized Admin save/rollback path calls this method.
     * Missing or incompatible schema fails closed without changing the file. */
    public function copyLive(string $kind,Closure $readSource):string {
        try{
            $kind=self::key($kind);$schema=$this->schemaLive();if($schema!=='ready')return $schema;
            $adminLock='df_admin_test_'.substr(hash('sha256','my_dealfinder'),0,40);
            if((string)$this->scalar('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',[$adminLock])!=='1')return 'unauthorized';
            return $this->copy($kind,$readSource,'my_dealfinder');
        }catch(Throwable $e){return 'unavailable';}
    }
    private function query(string $sql,array $args):PDOStatement {
        $q=$this->pdo->prepare($sql);if($q===false||!$q->execute($args))throw new RuntimeException('Config shadow query failed');return $q;
    }
    private function scalar(string $sql,array $args):mixed {$q=$this->query($sql,$args);try{return $q->fetchColumn();}finally{$q->closeCursor();}}
    private static function key(string $kind):string {
        if(!in_array($kind,['offers','provider'],true))throw new InvalidArgumentException('Unsupported config projection');return $kind;
    }
    private function readRaw(string $kind,bool $locked):?string {
        $q=$this->query('SELECT schema_version,CASE WHEN OCTET_LENGTH(payload)<=4096 THEN payload ELSE NULL END AS payload,payload_sha256,copied_at FROM df_engine_operational_config WHERE config_key=?'.($locked?' FOR UPDATE':''),[$kind]);
        try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if($row===false)return null;
        $raw=$row['payload']??null;$hash=$row['payload_sha256']??null;
        if((int)($row['schema_version']??0)!==DF_PortalOperationalConfigProjection::VERSION||!is_string($raw)||!is_string($hash)||strlen($hash)!==32||!hash_equals(hash('sha256',$raw,true),$hash)||(int)($row['copied_at']??0)<=0)throw new RuntimeException('Invalid config shadow row');
        DF_PortalOperationalConfigProjection::decode($kind,$raw);return $raw;
    }
    public function readFixture(string $kind):?array {
        $kind=self::key($kind);$this->fixture();$raw=$this->readRaw($kind,false);return $raw===null?null:DF_PortalOperationalConfigProjection::decode($kind,$raw);
    }
    public function copyFixture(string $kind,Closure $readSource):string {
        $kind=self::key($kind);$this->fixture();return $this->copy($kind,$readSource,'df_r16_test');
    }
    private function copy(string $kind,Closure $readSource,string $database):string {
        DF_PortalWriterAdmission::assertAllowed();
        $lock='df_cfg_'.substr(hash('sha256',$database.':'.$kind),0,56);
        $held=false;$begun=false;$commitAttempted=false;$result='unavailable';
        try{
            if((string)$this->scalar('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',[$lock])==='1')throw new RuntimeException('Config lock already owned');
            $got=$this->scalar('SELECT GET_LOCK(?,0)',[$lock]);if((string)$got==='0')return 'busy';if((string)$got!=='1')throw new RuntimeException('Config lock unavailable');$held=true;
            if(!$this->pdo->beginTransaction())throw new RuntimeException('Config transaction unavailable');$begun=true;
            $raw=DF_PortalOperationalConfigProjection::project($kind,$readSource());$old=$this->readRaw($kind,true);$same=$old===$raw;
            if(!$same){
                $q=$this->query('INSERT INTO df_engine_operational_config (config_key,schema_version,payload,payload_sha256,copied_at) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE schema_version=VALUES(schema_version),payload=VALUES(payload),payload_sha256=VALUES(payload_sha256),copied_at=VALUES(copied_at)',[$kind,DF_PortalOperationalConfigProjection::VERSION,$raw,hash('sha256',$raw,true),time()]);$q->closeCursor();
                if($this->readRaw($kind,true)!==$raw)throw new RuntimeException('Config shadow verification failed');
            }
            if(DF_PortalOperationalConfigProjection::project($kind,$readSource())!==$raw){if(!$this->pdo->rollBack())throw new RuntimeException('Config rollback unconfirmed');$begun=false;$result='source_changed';}
            else{$commitAttempted=true;if(!$this->pdo->commit())throw new RuntimeException('Config commit unconfirmed');$begun=false;$result=$same?'identical':'confirmed';}
        }catch(Throwable $e){
            $result=$commitAttempted?'outcome_unknown':'unavailable';
            if($begun)try{if($this->pdo->inTransaction()&&!$this->pdo->rollBack())$result='outcome_unknown';}catch(Throwable $ignored){$result='outcome_unknown';}
        }finally{
            if($held)try{if((string)$this->scalar('SELECT RELEASE_LOCK(?)',[$lock])!=='1')$result='outcome_unknown';}catch(Throwable $e){$result='outcome_unknown';}
        }
        if($result==='outcome_unknown')$this->failed=true;
        return $result;
    }
}
