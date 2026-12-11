<?php
declare(strict_types=1);
require_once __DIR__.'/SettingsRuntime.php';
require_once dirname(__DIR__).'/seo/SeoMetadataOverrides.php';
/** Normalized URL-level SEO overrides, with a coherent manifest and append-only change history.
 * No implicit DDL, no live file fallback, no network. All writers use the shared Admin lock. */
final class DF_SeoSettingsRepository {
    private const TABLES=[
        'df_seo_metadata_state'=>['id'=>'tinyint unsigned','generation'=>'bigint unsigned','payload_sha256'=>'binary(32)'],
        'df_seo_metadata'=>['url_hash'=>'binary(32)','canonical_url'=>'varbinary(2048)','title'=>'varbinary(480)','description'=>'varbinary(1280)','revision'=>'varbinary(32)','actor_id'=>'bigint unsigned','modified_at'=>'varbinary(19)'],
        'df_seo_metadata_history'=>['generation'=>'bigint unsigned','url_hash'=>'binary(32)','canonical_url'=>'varbinary(2048)','title'=>'varbinary(480)','description'=>'varbinary(1280)','revision'=>'varbinary(32)','actor_id'=>'bigint unsigned','modified_at'=>'varbinary(19)','operation'=>"enum('import','save','reset')",'event_actor_id'=>'bigint unsigned','event_at'=>'timestamp']
    ];
    private const PK=['df_seo_metadata_state'=>['id'],'df_seo_metadata'=>['url_hash'],'df_seo_metadata_history'=>['generation','url_hash']];
    private const COLS='url_hash,canonical_url,title,description,revision,actor_id,modified_at';
    private const DDL=[
        'CREATE TABLE df_seo_metadata_state (id TINYINT UNSIGNED NOT NULL PRIMARY KEY,generation BIGINT UNSIGNED NOT NULL,payload_sha256 BINARY(32) NOT NULL) ENGINE=InnoDB',
        'CREATE TABLE df_seo_metadata (url_hash BINARY(32) NOT NULL PRIMARY KEY,canonical_url VARBINARY(2048) NOT NULL,title VARBINARY(480) NOT NULL,description VARBINARY(1280) NOT NULL,revision VARBINARY(32) NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,modified_at VARBINARY(19) NOT NULL) ENGINE=InnoDB',
        "CREATE TABLE df_seo_metadata_history (generation BIGINT UNSIGNED NOT NULL,url_hash BINARY(32) NOT NULL,canonical_url VARBINARY(2048) NOT NULL,title VARBINARY(480) NOT NULL,description VARBINARY(1280) NOT NULL,revision VARBINARY(32) NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,modified_at VARBINARY(19) NOT NULL,operation ENUM('import','save','reset') NOT NULL,event_actor_id BIGINT UNSIGNED NOT NULL,event_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(generation,url_hash)) ENGINE=InnoDB"
    ];
    public function __construct(private PDO $pdo,private Closure $authorize){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid SEO connection');
    }
    public static function canonical(array $rows):array {
        if(count($rows)>2000)throw new InvalidArgumentException('SEO row limit');$out=[];
        foreach($rows as $url=>$r){
            if(!is_string($url)||!DF_SeoMetadataOverrides::validUrl($url)||!is_array($r)||count($r)!==4||array_diff(array_keys($r),['values','revision','actor','at'])||!is_string($r['revision']??null)||!preg_match('/^[a-f0-9]{32}$/D',$r['revision'])||!is_int($r['actor']??null)||$r['actor']<1||!is_string($r['at']??null)||!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D',$r['at']))throw new InvalidArgumentException('Invalid SEO row');
            $v=DF_SeoMetadataOverrides::fields($r['values']??[]);if($v!==($r['values']??null))throw new InvalidArgumentException('Invalid SEO fields');
            $out[$url]=['values'=>$v,'revision'=>$r['revision'],'actor'=>$r['actor'],'at'=>$r['at']];
        }
        ksort($out,SORT_STRING);
        if(strlen(self::json(['version'=>1,'rows'=>$out]))>4000000)throw new InvalidArgumentException('SEO archive limit');return $out;
    }
    private static function json(mixed $v):string{return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}
    private static function digest(array $rows):string{return hash('sha256',self::json(['schema'=>1,'rows'=>(object)self::canonical($rows)]),true);}
    private function query(string $sql,array $args=[]):PDOStatement{$q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('SEO query failed');return $q;}
    private function rows(string $sql,array $args=[]):array{$q=$this->query($sql,$args);try{return $q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}}
    private function scalar(string $sql,array $args=[]):mixed{$q=$this->query($sql,$args);try{return $q->fetchColumn();}finally{$q->closeCursor();}}
    private function actor(int $actor):void{if($actor<1||($this->authorize)($actor)!==true)throw new LogicException('SEO write not authorized');}
    private function lockHeld():void{
        $db=$this->scalar('SELECT DATABASE()');if($db!=='my_dealfinder'||(int)$this->scalar('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',['df_admin_test_'.substr(hash('sha256',$db),0,40)])!==1)throw new LogicException('SEO Admin lock required');
    }
    private function tx(Closure $fn):mixed{
        if($this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('SEO transaction unavailable');
        try{$result=$fn();if(!$this->pdo->commit())throw new RuntimeException('SEO commit unconfirmed');return $result;}catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    public function schema():string{
        $names="('df_seo_metadata_state','df_seo_metadata','df_seo_metadata_history')";$filter='TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$names;
        $tables=$this->rows('SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE '.$filter);
        if(!$tables)return 'missing';if(count($tables)!==3)return 'partial';
        foreach($tables as $t)if(!isset(self::TABLES[$t['TABLE_NAME']])||$t['ENGINE']!=='InnoDB'||$t['TABLE_TYPE']!=='BASE TABLE')return 'incompatible';
        $cols=[];foreach($this->rows('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE '.$filter) as $r){if($r['IS_NULLABLE']!=='NO')return 'incompatible';$cols[$r['TABLE_NAME']][$r['COLUMN_NAME']]=strtolower($r['COLUMN_TYPE']);}
        foreach(self::TABLES as $t=>$expected){$actual=$cols[$t]??[];ksort($actual);ksort($expected);if($actual!==$expected)return 'incompatible';}
        $pk=[];foreach($this->rows('SELECT TABLE_NAME,INDEX_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE '.$filter.' ORDER BY TABLE_NAME,SEQ_IN_INDEX') as $r){if($r['INDEX_NAME']!=='PRIMARY'||$r['SUB_PART']!==null||(int)$r['NON_UNIQUE']!==0)return 'incompatible';$pk[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];}
        foreach(self::PK as $t=>$expected)if(($pk[$t]??null)!==$expected)return 'incompatible';
        if($this->rows('SELECT TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE ('.$filter.' OR (REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IN '.$names.')) AND REFERENCED_TABLE_NAME IS NOT NULL LIMIT 1'))return 'incompatible';
        if((int)$this->scalar('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN '.$names)!==0)return 'incompatible';
        if($this->rows('SELECT id FROM df_seo_metadata_state WHERE id<>1 LIMIT 1'))return 'incompatible';
        return 'ready';
    }
    /** One coherent snapshot statement; sorted map hash detects missing/changed rows. */
    public function read():array{
        $rows=$this->rows('SELECT s.generation,s.payload_sha256,m.url_hash,m.canonical_url,m.title,m.description,m.revision,m.actor_id,m.modified_at FROM df_seo_metadata_state s LEFT JOIN df_seo_metadata m ON 1=1 WHERE s.id=1 ORDER BY m.canonical_url LIMIT 2001');
        if(!$rows){if((int)$this->scalar('SELECT COUNT(*) FROM df_seo_metadata')!==0||(int)$this->scalar('SELECT COUNT(*) FROM df_seo_metadata_history')!==0)throw new RuntimeException('SEO state missing');return ['generation'=>0,'data'=>[]];}
        if(count($rows)>2000)throw new RuntimeException('SEO row limit');$generation=(int)$rows[0]['generation'];$hash=$rows[0]['payload_sha256'];$out=[];
        foreach($rows as $r){if($r['url_hash']===null)continue;$url=$r['canonical_url'];if(!is_string($url)||isset($out[$url])||!hash_equals($r['url_hash'],hash('sha256',$url,true)))throw new RuntimeException('SEO URL hash mismatch');$out[$url]=['values'=>['title'=>$r['title'],'description'=>$r['description']],'revision'=>$r['revision'],'actor'=>(int)$r['actor_id'],'at'=>$r['modified_at']];}
        if($generation<1||!is_string($hash)||!hash_equals($hash,self::digest($out)))throw new RuntimeException('SEO snapshot digest mismatch');return ['generation'=>$generation,'data'=>self::canonical($out)];
    }
    public function readActive():array{$s=$this->read();if($s['generation']<1)throw new RuntimeException('SEO not initialized');return $s['data'];}
    private function ledger(bool $lock=false):string {
        $rows=$this->rows('SELECT migration_key,schema_version FROM df_settings_schema_version ORDER BY migration_key LIMIT 2'.($lock?' FOR UPDATE':''));
        if(count($rows)!==1)throw new RuntimeException('SEO authority unavailable');$r=$rows[0];
        if($r['migration_key']===DF_SettingsRuntime::CMS_KEY&&(int)$r['schema_version']===4)return 'file';
        if($r['migration_key']===DF_SettingsRuntime::SEO_KEY&&(int)$r['schema_version']===5)return 'mysql';throw new RuntimeException('R7 CMS SQL authority required');
    }
    private function history(int $generation,string $url,array $r,string $op,int $actor):void {
        $args=[$generation,hash('sha256',$url,true),$url,$r['values']['title'],$r['values']['description'],$r['revision'],$r['actor'],$r['at'],$op,$actor];
        $q=$this->query('INSERT INTO df_seo_metadata_history(generation,'.self::COLS.',operation,event_actor_id) VALUES (?,?,?,?,?,?,?,?,?,?)',$args);if($q->rowCount()!==1)throw new RuntimeException('SEO history write failed');$q->closeCursor();
    }
    /** Called with locked ledger, one row changed per normal save; no repeated full history snapshots. */
    private function replace(array $old,array $next,int $actor,string $op):array{
        $next=self::canonical($next);$before=$old['data'];$gen=$old['generation'];if($gen>0&&$before===$next)return $old;
        $newGen=$gen+1;
        foreach($before as $url=>$row)if(!isset($next[$url])){
            $q=$this->query('DELETE FROM df_seo_metadata WHERE url_hash=? AND canonical_url=?',[hash('sha256',$url,true),$url]);if($q->rowCount()!==1)throw new RuntimeException('SEO delete failed');$q->closeCursor();$this->history($newGen,$url,$row,'reset',$actor);
        }
        foreach($next as $url=>$row){if(isset($before[$url])&&$before[$url]===$row)continue;
            if(isset($before[$url])){$q=$this->query('DELETE FROM df_seo_metadata WHERE url_hash=? AND canonical_url=?',[hash('sha256',$url,true),$url]);if($q->rowCount()!==1)throw new RuntimeException('SEO replace failed');$q->closeCursor();}
            $q=$this->query('INSERT INTO df_seo_metadata('.self::COLS.') VALUES (?,?,?,?,?,?,?)',[hash('sha256',$url,true),$url,$row['values']['title'],$row['values']['description'],$row['revision'],$row['actor'],$row['at']]);if($q->rowCount()!==1)throw new RuntimeException('SEO row write failed');$q->closeCursor();$this->history($newGen,$url,$row,$op,$actor);
        }
        $hash=self::digest($next);$q=$gen===0?$this->query('INSERT INTO df_seo_metadata_state(id,generation,payload_sha256) VALUES (1,?,?)',[$newGen,$hash]):$this->query('UPDATE df_seo_metadata_state SET generation=?,payload_sha256=? WHERE id=1 AND generation=?',[$newGen,$hash,$gen]);if($q->rowCount()!==1)throw new RuntimeException('SEO generation changed');$q->closeCursor();
        $r=$this->read();if($r!==['generation'=>$newGen,'data'=>$next])throw new RuntimeException('SEO readback failed');return $r;
    }
    public function save(string $url,array $raw,string $revision,int $actor,bool $reset=false):void{
        $this->actor($actor);$this->lockHeld();if(!DF_SeoMetadataOverrides::validUrl($url)||!preg_match('/^(?:base|[a-f0-9]{32})$/D',$revision))throw new InvalidArgumentException('Invalid SEO revision');
        $values=$reset?[]:DF_SeoMetadataOverrides::fields($raw);if($this->schema()!=='ready')throw new RuntimeException('SEO schema unavailable');
        $this->tx(function()use($url,$revision,$actor,$reset,$values){
            if($this->ledger(true)!=='mysql')throw new LogicException('SEO authority changed');$old=$this->read();if($old['generation']<1)throw new RuntimeException('SEO not initialized');$next=$old['data'];
            if(!hash_equals(DF_SeoMetadataOverrides::revision($next[$url]??null),$revision))throw new InvalidArgumentException('Revisione cambiata');
            if($reset)unset($next[$url]);elseif(($next[$url]['values']??null)!==$values)$next[$url]=['values'=>$values,'revision'=>bin2hex(random_bytes(16)),'actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s')];
            $this->actor($actor);$this->replace($old,$next,$actor,'save');
        });
    }
    private function plan(int $actor,string $hex,Closure $read):array{
        $this->actor($actor);$this->lockHeld();if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException('Invalid SEO approval key');
        require_once dirname(__DIR__).'/modules/admin/AdminSettingsProvision.php';DF_AdminSettingsProvision::assertSafe($this->pdo);
        if($this->scalar("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")!=='InnoDB')throw new RuntimeException('SEO audit unavailable');
        $mode=$this->ledger();$schema=$this->schema();if(!in_array($schema,['missing','ready'],true)||($mode==='mysql'&&$schema!=='ready'))throw new RuntimeException('SEO schema unavailable');
        $legacy=self::canonical($read());$sql=$schema==='ready'?$this->read():['generation'=>0,'data'=>[]];if($mode==='mysql'&&$sql['generation']<1)throw new RuntimeException('SEO state missing');
        if(self::canonical($read())!==$legacy||$this->ledger()!==$mode)throw new RuntimeException('SEO source changed');
        $op=$mode==='file'?'activate':'deactivate';$token=hash_hmac('sha256',self::json([$actor,$op,$schema,bin2hex(self::digest($legacy)),$sql['generation'],bin2hex(self::digest($sql['data']))]),hash_hkdf('sha256',hex2bin($hex),32,'DealFinder R17 SEO approval'));
        return ['report'=>['schema'=>$schema,'mode'=>$mode,'local'=>count($legacy),'sql'=>$sql['generation']>0?count($sql['data']):null,'generation'=>$sql['generation'],'comparison'=>$sql['generation']===0?'not_imported':($legacy===$sql['data']?'identical':'different'),'operation'=>$op,'token'=>$token],'legacy'=>$legacy,'sql'=>$sql];
    }
    public function preview(int $actor,string $hex,Closure $read):array{return $this->plan($actor,$hex,$read)['report'];}
    public function transition(string $operation,int $actor,string $hex,string $token,Closure $read,Closure $stage):void{
        $p=$this->plan($actor,$hex,$read);$r=$p['report'];if($r['operation']!==$operation||!hash_equals($r['token'],$token))throw new RuntimeException('SEO approval stale');
        if($r['schema']==='missing'){foreach(self::DDL as $sql)$this->pdo->exec($sql);if($this->schema()!=='ready')throw new RuntimeException('SEO schema not verified');}
        if($operation==='deactivate')$stage($p['sql']['data']);
        $expected=$operation==='activate'?$p['legacy']:$p['sql']['data'];if(self::canonical($read())!==$expected)throw new RuntimeException('SEO source changed');$this->actor($actor);
        $this->tx(function()use($p,$r,$operation,$actor,$read,$expected){
            if($this->ledger(true)!==$r['mode']||$this->read()!==$p['sql']||self::canonical($read())!==$expected)throw new RuntimeException('SEO authority changed');
            $current=$operation==='activate'?$this->replace($p['sql'],$expected,$actor,'import'):$p['sql'];
            $from=$operation==='activate'?DF_SettingsRuntime::CMS_KEY:DF_SettingsRuntime::SEO_KEY;$to=$operation==='activate'?DF_SettingsRuntime::SEO_KEY:DF_SettingsRuntime::CMS_KEY;$v=$operation==='activate'?4:5;$next=$v===4?5:4;
            $q=$this->query('UPDATE df_settings_schema_version SET migration_key=?,schema_version=?,applied_at=CURRENT_TIMESTAMP WHERE migration_key=? AND schema_version=?',[$to,$next,$from,$v]);if($q->rowCount()!==1)throw new RuntimeException('SEO authority CAS failed');$q->closeCursor();
            $q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,time(),'seo.authority.'.$operation,self::json(['generation'=>$current['generation'],'rows'=>count($current['data'])])]);if($q->rowCount()!==1)throw new RuntimeException('SEO audit failed');$q->closeCursor();
        });
    }
}
