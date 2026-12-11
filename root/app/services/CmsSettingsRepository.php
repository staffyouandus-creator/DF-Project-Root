<?php
declare(strict_types=1);
require_once __DIR__.'/SettingsRuntime.php';
require_once __DIR__.'/SettingsDomainService.php';
require_once dirname(__DIR__).'/config/Personalization.php';
/** Closed, structured CMS settings. Each field/empty map is a row, not a document blob.
 * Revision headers and rows are immutable through this service. A revision is a full
 * coherent snapshot of one domain. No implicit schema creation or file fallback. */
final class DF_CmsSettingsRepository {
    public const DOMAINS=['editorial','tags'];
    private const TABLES=['df_cms_setting_revision'=>['domain'=>'varbinary(16)','revision'=>'bigint unsigned','actor_id'=>'bigint unsigned','payload_sha256'=>'binary(32)','created_at'=>'timestamp'],'df_cms_setting_field'=>['domain'=>'varbinary(16)','revision'=>'bigint unsigned','field_path'=>'varbinary(255)','value_type'=>"enum('map','null','string')",'value_text'=>'varbinary(4096)']];
    private const PK=['df_cms_setting_revision'=>['domain','revision'],'df_cms_setting_field'=>['domain','revision','field_path']];
    private const DDL=[
        'CREATE TABLE df_cms_setting_revision (domain VARBINARY(16) NOT NULL,revision BIGINT UNSIGNED NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,payload_sha256 BINARY(32) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(domain,revision)) ENGINE=InnoDB',
        "CREATE TABLE df_cms_setting_field (domain VARBINARY(16) NOT NULL,revision BIGINT UNSIGNED NOT NULL,field_path VARBINARY(255) NOT NULL,value_type ENUM('map','null','string') NOT NULL,value_text VARBINARY(4096) NULL,PRIMARY KEY(domain,revision,field_path),FOREIGN KEY(domain,revision) REFERENCES df_cms_setting_revision(domain,revision)) ENGINE=InnoDB"
    ];
    private const MAX_FIELDS=4096;
    private const MAX_BYTES=262144;
    public function __construct(private PDO $pdo,private Closure $authorize){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid CMS connection');
    }
    private static function domain(string $domain):void{if(!in_array($domain,self::DOMAINS,true))throw new InvalidArgumentException('Invalid CMS domain');}
    private static function json(mixed $v):string{return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);}
    private static function path(array $p):string{return implode('.',$p);}
    private static function editorialPaths():array{
        static $cache=null;if($cache!==null)return $cache;
        $fields=[];$ancestors=[];
        foreach(DF_Personalization::LANGS as $lang)foreach(DF_Personalization::SLIDES as $slide)foreach(DF_Personalization::fields() as $key=>$max){
            $path=DF_Personalization::editorialPath($lang,$slide,$key);$fields[self::path($path)]=[$key,$max];
            while(count($path)>1){array_pop($path);$ancestors[self::path($path)]=true;}
        }
        return $cache=[$fields,$ancestors];
    }
    /** Strictly preserve explicit null, empty string, absent key and empty map. Unknown legacy
     * fields block activation, never get dropped or sent to diagnostics. */
    public static function flatten(string $domain,array $data):array{
        self::domain($domain);$rows=[];$bytes=0;
        [$fields,$ancestors]=$domain==='editorial'?self::editorialPaths():[[],[]];
        $walk=static function(array $map,array $prefix)use(&$walk,&$rows,&$bytes,$domain,$fields,$ancestors):void{
            foreach($map as $key=>$value){
                if(!is_string($key)||!preg_match('/^[A-Za-z0-9_-]+$/D',$key))throw new InvalidArgumentException('Unsupported CMS key');
                $path=[...$prefix,$key];$name=self::path($path);if(strlen($name)>255)throw new InvalidArgumentException('CMS key limit');
                if($domain==='editorial'){
                    if(is_array($value)){if(!isset($ancestors[$name]))throw new InvalidArgumentException('Unsupported editorial branch');}
                    else{if(!isset($fields[$name])||!is_string($value)||(!((str_ends_with($fields[$name][0],'_image')&&DF_Personalization::customVisualHash($value)!==null))&&DF_Personalization::fieldValue($fields[$name][0],$value,$fields[$name][1],false)!==$value))throw new InvalidArgumentException('Unsupported editorial field');}
                }else{
                    if(count($path)===1){if(!is_array($value)||!in_array($key,['owner','search','compare','blog','fallback'],true))throw new InvalidArgumentException('Unsupported tag branch');}
                    elseif(count($path)===2&&$path[0]==='fallback'){if(!in_array($key,['search','compare','blog'],true)||!in_array($value,['','same_marketplace_owner'],true))throw new InvalidArgumentException('Unsupported tag fallback');}
                    elseif(count($path)===2){if(!preg_match('/^[A-Z]{2}$/D',$key)||($value!==null&&(!is_string($value)||($value!==''&&!preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$value)))))throw new InvalidArgumentException('Unsupported partner tag');}
                    else throw new InvalidArgumentException('Unsupported tag path');
                }
                $type=is_array($value)?'map':($value===null?'null':'string');$text=$type==='string'?$value:null;
                $bytes+=strlen($name)+strlen($text??'');if(count($rows)>=self::MAX_FIELDS||$bytes>self::MAX_BYTES||strlen($text??'')>4096)throw new InvalidArgumentException('CMS field limit');
                $rows[$name]=[$type,$text];if(is_array($value))$walk($value,$path);
            }
        };$walk($data,[]);ksort($rows,SORT_STRING);
        if($domain==='editorial')DF_Personalization::change('editorial',$data,['lang'=>'it','slide'=>'europe','actions'=>[]]);
        return $rows;
    }
    public static function inflate(string $domain,array $rows):array{
        self::domain($domain);$out=[];
        if(count($rows)>self::MAX_FIELDS)throw new RuntimeException('CMS row limit');
        foreach($rows as $name=>$row){
            if(!is_string($name)||!is_array($row)||count($row)!==2)throw new RuntimeException('Invalid CMS row');
            $parts=explode('.',$name);$key=array_pop($parts);$node=&$out;
            foreach($parts as $part){if(!array_key_exists($part,$node)||!is_array($node[$part]))throw new RuntimeException('Missing CMS parent');$node=&$node[$part];}
            if(array_key_exists($key,$node))throw new RuntimeException('Duplicate CMS row');
            [$type,$value]=$row;$node[$key]=match($type){'map'=>$value===null?[]:throw new RuntimeException('Invalid map row'),'null'=>$value===null?null:throw new RuntimeException('Invalid null row'),'string'=>is_string($value)?$value:throw new RuntimeException('Invalid string row'),default=>throw new RuntimeException('Invalid CMS row type')};unset($node);
        }
        if(self::flatten($domain,$out)!==$rows)throw new RuntimeException('Invalid CMS rows');return $out;
    }
    private static function digest(string $domain,array $rows):string{return hash('sha256',self::json(['schema'=>1,'domain'=>$domain,'rows'=>(object)$rows]),true);}
    private function query(string $sql,array $args=[]):PDOStatement{$q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('CMS query failed');return $q;}
    private function rows(string $sql,array $args=[]):array{$q=$this->query($sql,$args);try{return $q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}}
    /** Read coherent revision and fields in one SQL statement. No MAX/read split. */
    public function read(string $domain,?int $revision=null):array{
        self::domain($domain);$args=$revision===null?[$domain,$domain]:[$domain,$revision];
        $where=$revision===null?'r.domain=? AND r.revision=(SELECT MAX(revision) FROM df_cms_setting_revision WHERE domain=?)':'r.domain=? AND r.revision=?';
        $rows=$this->rows('SELECT r.revision,r.payload_sha256,f.field_path,f.value_type,f.value_text FROM df_cms_setting_revision r LEFT JOIN df_cms_setting_field f ON f.domain=r.domain AND f.revision=r.revision WHERE '.$where.' ORDER BY f.field_path LIMIT 4097',$args);
        if(!$rows){if($revision!==null)throw new RuntimeException('CMS revision missing');return ['revision'=>0,'data'=>[]];}
        if(count($rows)>self::MAX_FIELDS)throw new RuntimeException('CMS row limit');$fields=[];$rev=(int)$rows[0]['revision'];$hash=$rows[0]['payload_sha256'];
        foreach($rows as $r){$k=$r['field_path'];if($k===null)continue;if(isset($fields[$k]))throw new RuntimeException('Duplicate CMS row');$fields[$k]=[$r['value_type'],$r['value_text']];}
        if($rev<1||!is_string($hash)||!hash_equals($hash,self::digest($domain,$fields)))throw new RuntimeException('CMS revision digest mismatch');
        return ['revision'=>$rev,'data'=>self::inflate($domain,$fields)];
    }
    /** Shape, PK, FK, triggers and incoming FK checks for the two fixed tables.
     * Not on the public read path. No DROP/ALTER of an unknown existing schema. */
    public function schema():string{
        $filter="TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('df_cms_setting_revision','df_cms_setting_field')";
        $tables=$this->rows('SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE '.$filter);
        if(!$tables)return 'missing';if(count($tables)!==2)return 'partial';
        foreach($tables as $t)if(!isset(self::TABLES[$t['TABLE_NAME']])||$t['ENGINE']!=='InnoDB'||$t['TABLE_TYPE']!=='BASE TABLE')return 'incompatible';
        $cols=[];foreach($this->rows('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE '.$filter) as $r){if($r['IS_NULLABLE']!==($r['COLUMN_NAME']==='value_text'?'YES':'NO'))return 'incompatible';$cols[$r['TABLE_NAME']][$r['COLUMN_NAME']]=strtolower($r['COLUMN_TYPE']);}
        foreach(self::TABLES as $t=>$expected){$actual=$cols[$t]??[];ksort($actual);ksort($expected);if($actual!==$expected)return 'incompatible';}
        $pk=[];foreach($this->rows('SELECT TABLE_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE '.$filter." AND INDEX_NAME='PRIMARY' ORDER BY TABLE_NAME,SEQ_IN_INDEX") as $r){if($r['SUB_PART']!==null||(int)$r['NON_UNIQUE']!==0)return 'incompatible';$pk[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];}
        foreach(self::PK as $t=>$v)if(($pk[$t]??[])!==$v)return 'incompatible';
        $fk=$this->rows("SELECT TABLE_SCHEMA,TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_SCHEMA,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE (".$filter." OR (REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IN ('df_cms_setting_revision','df_cms_setting_field'))) AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,ORDINAL_POSITION");
        $db=$this->pdo->query('SELECT DATABASE()')->fetchColumn();$expected=[];foreach(['domain','revision'] as $c)$expected[]=['TABLE_SCHEMA'=>$db,'TABLE_NAME'=>'df_cms_setting_field','COLUMN_NAME'=>$c,'REFERENCED_TABLE_SCHEMA'=>$db,'REFERENCED_TABLE_NAME'=>'df_cms_setting_revision','REFERENCED_COLUMN_NAME'=>$c];if($fk!==$expected)return 'incompatible';
        if((int)$this->pdo->query("SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN ('df_cms_setting_revision','df_cms_setting_field')")->fetchColumn()!==0)return 'incompatible';
        if($this->rows("SELECT DISTINCT domain FROM df_cms_setting_revision WHERE domain NOT IN ('editorial','tags') LIMIT 1"))return 'incompatible';
        return 'ready';
    }
    private function actor(int $actor):void{if($actor<1||($this->authorize)($actor)!==true)throw new LogicException('CMS write not authorized');}
    private function lockHeld():void{
        $db=$this->pdo->query('SELECT DATABASE()')->fetchColumn();if($db!=='my_dealfinder')throw new LogicException('Invalid CMS database');
        $q=$this->query('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',['df_admin_test_'.substr(hash('sha256',$db),0,40)]);$held=(int)$q->fetchColumn()===1;$q->closeCursor();if(!$held)throw new LogicException('CMS Admin lock required');
    }
    private function tx(Closure $fn):mixed{
        if($this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('CMS transaction unavailable');
        try{$result=$fn();if(!$this->pdo->commit())throw new RuntimeException('CMS commit unconfirmed');return $result;}catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    private function ledger(bool $lock=false):string{
        $rows=$this->rows('SELECT migration_key,schema_version FROM df_settings_schema_version ORDER BY migration_key LIMIT 2'.($lock?' FOR UPDATE':''));
        if(count($rows)!==1)throw new RuntimeException('CMS authority unavailable');$r=$rows[0];
        if($r['migration_key']===DF_SettingsRuntime::MYSQL_KEY&&(int)$r['schema_version']===3)return 'file';
        if(($r['migration_key']===DF_SettingsRuntime::CMS_KEY&&(int)$r['schema_version']===4)||($r['migration_key']===DF_SettingsRuntime::SEO_KEY&&(int)$r['schema_version']===5))return 'mysql';throw new RuntimeException('R6 SQL authority required');
    }
    private function append(string $domain,int $expected,array $data,int $actor):array{
        $fields=self::flatten($domain,$data);$old=$this->read($domain);if($old['revision']!==$expected)throw new RuntimeException('Configurazione cambiata');
        if($expected>0&&self::flatten($domain,$old['data'])===$fields)return $old;
        $next=$expected+1;$this->query('INSERT INTO df_cms_setting_revision(domain,revision,actor_id,payload_sha256) VALUES (?,?,?,?)',[$domain,$next,$actor,self::digest($domain,$fields)])->closeCursor();
        foreach(array_chunk($fields,50,true) as $batch){$args=[];foreach($batch as $path=>[$type,$value])array_push($args,$domain,$next,$path,$type,$value);$q=$this->query('INSERT INTO df_cms_setting_field(domain,revision,field_path,value_type,value_text) VALUES '.implode(',',array_fill(0,count($batch),'(?,?,?,?,?)')),$args);if($q->rowCount()!==count($batch))throw new RuntimeException('CMS field write failed');$q->closeCursor();}
        $r=$this->read($domain);if($r['revision']!==$next||self::flatten($domain,$r['data'])!==$fields)throw new RuntimeException('CMS readback failed');return $r;
    }
    private static function hmac(string $hex,array $body):string{
        if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException('Invalid CMS key');
        return hash_hmac('sha256',self::json($body),hash_hkdf('sha256',hex2bin($hex),32,'DealFinder R17 CMS settings v1'));
    }
    public static function token(string $domain,array $snapshot,string $hex):string{return self::hmac($hex,[$domain,$snapshot['revision'],self::flatten($domain,$snapshot['data'])]);}
    public function save(string $domain,int $actor,string $token,string $hex,Closure $edit):array{
        $this->actor($actor);$this->lockHeld();if($this->schema()!=='ready')throw new RuntimeException('CMS schema unavailable');
        // Translation and file upload validation must happen outside the SQL transaction.
        if($this->ledger()!=='mysql')throw new LogicException('CMS not active');$old=$this->read($domain);
        if($old['revision']<1||!hash_equals(self::token($domain,$old,$hex),$token))throw new InvalidArgumentException('Configurazione cambiata');
        $next=$edit($old);if(!is_array($next))throw new InvalidArgumentException('Invalid CMS edit');self::flatten($domain,$next);$this->actor($actor);
        return $this->tx(function()use($domain,$old,$next,$actor){if($this->ledger(true)!=='mysql')throw new LogicException('CMS authority changed');return $this->append($domain,$old['revision'],$next,$actor);});
    }
    /** Redacted plan: source maps never returned to UI. HMAC binds actor, authority,
     * exact schema state, file maps and current SQL revisions. */
    private function plan(int $actor,string $hex,Closure $read):array{
        $this->actor($actor);
        require_once dirname(__DIR__).'/modules/admin/AdminSettingsProvision.php';
        DF_AdminSettingsProvision::assertSafe($this->pdo);
        $audit=$this->rows("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'");
        if(count($audit)!==1||$audit[0]['ENGINE']!=='InnoDB')throw new RuntimeException('CMS audit unavailable');
        $mode=$this->ledger();$schema=$this->schema();
        if(!in_array($schema,['missing','ready'],true)||($mode==='mysql'&&$schema!=='ready'))throw new RuntimeException('CMS schema unavailable');
        $legacy=[];$sql=[];$counts=[];
        foreach(self::DOMAINS as $d){$legacy[$d]=$read($d);$rows=self::flatten($d,$legacy[$d]);$sql[$d]=$schema==='ready'?$this->read($d):['revision'=>0,'data'=>[]];if($mode==='mysql'&&$sql[$d]['revision']<1)throw new RuntimeException('CMS domain missing');
            $counts[$d]=['local'=>count(array_filter($rows,static fn($r)=>$r[0]!=='map')),'sql'=>$sql[$d]['revision']>0?count(array_filter(self::flatten($d,$sql[$d]['data']),static fn($r)=>$r[0]!=='map')):null,'revision'=>$sql[$d]['revision'],'comparison'=>$sql[$d]['revision']===0?'not_imported':($rows===self::flatten($d,$sql[$d]['data'])?'identical':'different')];
        }
        foreach(self::DOMAINS as $d)if(self::flatten($d,$read($d))!==self::flatten($d,$legacy[$d]))throw new RuntimeException('CMS source changed');
        if($this->ledger()!==$mode)throw new RuntimeException('CMS authority changed');
        $op=DF_SettingsRuntime::seoActive($this->pdo)?'blocked':($mode==='file'?'activate':'deactivate');$body=[$actor,$op,$schema];foreach(self::DOMAINS as $d)$body[]=[$d,self::flatten($d,$legacy[$d]),$sql[$d]['revision'],self::flatten($d,$sql[$d]['data'])];
        return ['report'=>['schema'=>$schema,'mode'=>$mode,'domains'=>$counts,'operation'=>$op,'token'=>self::hmac($hex,$body)],'legacy'=>$legacy,'sql'=>$sql];
    }
    public function preview(int $actor,string $hex,Closure $read):array{return $this->plan($actor,$hex,$read)['report'];}
    public function transition(string $operation,int $actor,string $hex,string $token,Closure $read,Closure $stage):void{
        $this->lockHeld();if(!in_array($operation,['activate','deactivate'],true)||DF_SettingsRuntime::seoActive($this->pdo))throw new LogicException('Deactivate SEO settings first');$p=$this->plan($actor,$hex,$read);$r=$p['report'];if($r['operation']!==$operation||!hash_equals($r['token'],$token))throw new RuntimeException('CMS approval stale');
        // DDL explicitly authorized by Admin, never executed by GET/runtime. Partial schema is not repaired.
        if($r['schema']==='missing'){foreach(self::DDL as $sql)$this->pdo->exec($sql);if($this->schema()!=='ready')throw new RuntimeException('CMS schema not verified');}
        if($operation==='deactivate'){foreach(self::DOMAINS as $d)$stage($d,$p['sql'][$d]['data']);}
        foreach(self::DOMAINS as $d){$expected=$operation==='activate'?$p['legacy'][$d]:$p['sql'][$d]['data'];if(self::flatten($d,$read($d))!==self::flatten($d,$expected))throw new RuntimeException('CMS source changed');}
        $this->actor($actor);
        $this->tx(function()use($p,$r,$operation,$actor,$read){
            if($this->ledger(true)!==$r['mode'])throw new RuntimeException('CMS authority changed');$revs=[];
            foreach(self::DOMAINS as $d){$old=$this->read($d);if($old['revision']!==$p['sql'][$d]['revision']||self::flatten($d,$old['data'])!==self::flatten($d,$p['sql'][$d]['data']))throw new RuntimeException('CMS SQL changed');
                $expected=$operation==='activate'?$p['legacy'][$d]:$old['data'];if(self::flatten($d,$read($d))!==self::flatten($d,$expected))throw new RuntimeException('CMS source changed');
                if($operation==='activate')$old=$this->append($d,$old['revision'],$expected,$actor);$revs[$d]=$old['revision'];}
            $from=$operation==='activate'?DF_SettingsRuntime::MYSQL_KEY:DF_SettingsRuntime::CMS_KEY;$to=$operation==='activate'?DF_SettingsRuntime::CMS_KEY:DF_SettingsRuntime::MYSQL_KEY;$v=$operation==='activate'?3:4;$next=$v===3?4:3;
            $q=$this->query('UPDATE df_settings_schema_version SET migration_key=?,schema_version=?,applied_at=CURRENT_TIMESTAMP WHERE migration_key=? AND schema_version=?',[$to,$next,$from,$v]);if($q->rowCount()!==1)throw new RuntimeException('CMS authority CAS failed');$q->closeCursor();
            $q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,time(),'settings.cms.'.$operation,self::json(['revisions'=>$revs])]);if($q->rowCount()!==1)throw new RuntimeException('CMS audit failed');$q->closeCursor();
        });
    }
}
