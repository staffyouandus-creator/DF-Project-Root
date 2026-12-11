<?php
declare(strict_types=1);
/** Production Blog archive authority. One row per article/edition, coherent ordered
 * snapshots, append-only row history, explicit file<->MySQL transition. No fallback. */
final class DF_BlogArchiveRepository {
    private const LIMITS=['drafts'=>[100,8000000],'updates'=>[1000,16000000],'publications'=>[100,8000000]];
    private const TABLES=[
        'df_blog_archive_state'=>['id'=>'tinyint unsigned','schema_version'=>'smallint unsigned','authority'=>"enum('file','mysql')",'generation'=>'bigint unsigned','payload_sha256'=>'binary(32)','changed_by'=>'bigint unsigned','changed_at'=>'timestamp'],
        'df_blog_archive_scope'=>['domain'=>'varbinary(16)','generation'=>'bigint unsigned','payload_sha256'=>'binary(32)'],
        'df_blog_archive_record'=>['domain'=>'varbinary(16)','record_key'=>'varbinary(160)','ordinal'=>'int unsigned','payload'=>'mediumblob','row_sha256'=>'binary(32)'],
        'df_blog_archive_history'=>['domain'=>'varbinary(16)','generation'=>'bigint unsigned','record_key'=>'varbinary(160)','actor_id'=>'bigint unsigned','change_payload'=>'longblob','change_sha256'=>'binary(32)','event_at'=>'timestamp']
    ];
    private const PK=['df_blog_archive_state'=>['id'],'df_blog_archive_scope'=>['domain'],'df_blog_archive_record'=>['domain','record_key'],'df_blog_archive_history'=>['domain','generation','record_key']];
    private const DDL=[
        "CREATE TABLE df_blog_archive_state (id TINYINT UNSIGNED NOT NULL PRIMARY KEY,schema_version SMALLINT UNSIGNED NOT NULL,authority ENUM('file','mysql') NOT NULL,generation BIGINT UNSIGNED NOT NULL,payload_sha256 BINARY(32) NULL,changed_by BIGINT UNSIGNED NOT NULL,changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB",
        "CREATE TABLE df_blog_archive_scope (domain VARBINARY(16) NOT NULL PRIMARY KEY,generation BIGINT UNSIGNED NOT NULL DEFAULT 0,payload_sha256 BINARY(32) NULL) ENGINE=InnoDB",
        "CREATE TABLE df_blog_archive_record (domain VARBINARY(16) NOT NULL,record_key VARBINARY(160) NOT NULL,ordinal INT UNSIGNED NOT NULL,payload MEDIUMBLOB NOT NULL,row_sha256 BINARY(32) NOT NULL,PRIMARY KEY(domain,record_key),UNIQUE KEY uq_blog_ordinal(domain,ordinal),FOREIGN KEY(domain) REFERENCES df_blog_archive_scope(domain)) ENGINE=InnoDB",
        "CREATE TABLE df_blog_archive_history (domain VARBINARY(16) NOT NULL,generation BIGINT UNSIGNED NOT NULL,record_key VARBINARY(160) NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,change_payload LONGBLOB NOT NULL,change_sha256 BINARY(32) NOT NULL,event_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(domain,generation,record_key),FOREIGN KEY(domain) REFERENCES df_blog_archive_scope(domain)) ENGINE=InnoDB"
    ];
    private ?string $schemaCache=null;
    public function __construct(private PDO $pdo,private Closure $authorize){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid Blog repository connection');
    }
    private static function json(mixed $v):string{return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION|JSON_THROW_ON_ERROR);}
    private static function domain(string $d):void{if(!isset(self::LIMITS[$d]))throw new InvalidArgumentException('Unknown Blog archive');}
    private static function validate(string $d,array $rows):array{
        self::domain($d);[$limit,$bytes]=self::LIMITS[$d];if(count($rows)>$limit)throw new InvalidArgumentException('Blog archive row limit');
        match($d){'drafts'=>DF_AdminBlogDrafts::validateArchive($rows),'updates'=>DF_EditorialOverrides::validateArchive($rows),'publications'=>DF_EditorialPublications::validateArchive($rows)};
        if(strlen(self::json(['version'=>1,$d==='drafts'?'drafts':'rows'=>$rows]))>$bytes)throw new InvalidArgumentException('Blog archive byte limit');return $rows;
    }
    public static function validateArchives(array $archives):array{if(array_keys($archives)!==array_keys(self::LIMITS))throw new InvalidArgumentException('Blog archive set incomplete');foreach($archives as $d=>$rows){if(!is_array($rows))throw new InvalidArgumentException('Blog archive invalid');$archives[$d]=self::validate($d,$rows);}return $archives;}
    private static function digest(string $d,array $rows):string{return hash('sha256',self::json(['schema'=>1,'domain'=>$d,'ordered_rows'=>$rows]),true);}
    private function query(string $sql,array $args=[]):PDOStatement{$q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Blog SQL query failed');return $q;}
    private function rows(string $sql,array $args=[]):array{$q=$this->query($sql,$args);try{return $q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}}
    private function scalar(string $sql,array $args=[]):mixed{$q=$this->query($sql,$args);try{return $q->fetchColumn();}finally{$q->closeCursor();}}
    private function actor(int $actor):void{if($actor<1||($this->authorize)($actor)!==true)throw new LogicException('Blog write not authorized');}
    private function lockHeld():void{$db=$this->scalar('SELECT DATABASE()');$name='df_admin_test_'.substr(hash('sha256',(string)$db),0,40);if(!is_string($db)||$db===''||(int)$this->scalar('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',[$name])!==1)throw new LogicException('Blog Admin lock required');}
    private function tx(Closure $fn):mixed{if($this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('Blog transaction unavailable');try{$r=$fn();if(!$this->pdo->commit())throw new RuntimeException('Blog commit unconfirmed');return $r;}catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}}
    public function schema():string{if($this->schemaCache!==null)return $this->schemaCache;return $this->schemaCache=$this->inspectSchema();}
    private function inspectSchema():string{
        $names="('df_blog_archive_state','df_blog_archive_scope','df_blog_archive_record','df_blog_archive_history')";$filter='TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$names;
        $tables=$this->rows('SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE '.$filter);if(!$tables)return 'missing';if(count($tables)!==4)return 'partial';
        foreach($tables as $t)if(!isset(self::TABLES[$t['TABLE_NAME']])||$t['ENGINE']!=='InnoDB'||$t['TABLE_TYPE']!=='BASE TABLE')return 'incompatible';
        $cols=[];foreach($this->rows('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE '.$filter) as $r){$nullable=in_array($r['TABLE_NAME'].'|'.$r['COLUMN_NAME'],['df_blog_archive_state|payload_sha256','df_blog_archive_scope|payload_sha256'],true);if($r['IS_NULLABLE']!==($nullable?'YES':'NO'))return 'incompatible';$cols[$r['TABLE_NAME']][$r['COLUMN_NAME']]=strtolower($r['COLUMN_TYPE']);}
        foreach(self::TABLES as $t=>$expected){$actual=$cols[$t]??[];ksort($actual);ksort($expected);if($actual!==$expected)return 'incompatible';}
        $pk=[];$unique=[];foreach($this->rows('SELECT TABLE_NAME,INDEX_NAME,COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE '.$filter.' ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX') as $r){if($r['SUB_PART']!==null)return 'incompatible';if($r['INDEX_NAME']==='PRIMARY'){if((int)$r['NON_UNIQUE']!==0)return 'incompatible';$pk[$r['TABLE_NAME']][]=$r['COLUMN_NAME'];}elseif((int)$r['NON_UNIQUE']===0)$unique[$r['TABLE_NAME']][$r['INDEX_NAME']][]=$r['COLUMN_NAME'];}
        foreach(self::PK as $t=>$expected)if(($pk[$t]??null)!==$expected)return 'incompatible';
        if(($unique['df_blog_archive_record']['uq_blog_ordinal']??null)!==['domain','ordinal']||count($unique['df_blog_archive_record']??[])!==1||count($unique['df_blog_archive_history']??[])!==0||count($unique['df_blog_archive_state']??[])!==0||count($unique['df_blog_archive_scope']??[])!==0)return 'incompatible';
        $fks=$this->rows('SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$names.' AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME,COLUMN_NAME');$expectedFks=[['df_blog_archive_history','domain','df_blog_archive_scope','domain'],['df_blog_archive_record','domain','df_blog_archive_scope','domain']];$actualFks=array_map(static fn($r)=>[$r['TABLE_NAME'],$r['COLUMN_NAME'],$r['REFERENCED_TABLE_NAME'],$r['REFERENCED_COLUMN_NAME']],$fks);if($actualFks!==$expectedFks)return 'incompatible';
        if((int)$this->scalar('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN '.$names)!==0)return 'incompatible';
        if($this->rows("SELECT id FROM df_blog_archive_state WHERE id<>1 LIMIT 1")||(int)$this->scalar('SELECT COUNT(*) FROM df_blog_archive_state WHERE id=1')!==1||array_column($this->rows('SELECT domain FROM df_blog_archive_scope ORDER BY domain'), 'domain')!==['drafts','publications','updates'])return 'incompatible';
        return 'ready';
    }
    /** Missing state means file authority only if no successful prior activation is in audit. */
    public function authority():string{
        try{$r=$this->rows('SELECT schema_version,authority,generation,payload_sha256 FROM df_blog_archive_state WHERE id=1');if(count($r)===1){if((int)$r[0]['schema_version']!==1||!in_array($r[0]['authority'],['file','mysql'],true))throw new RuntimeException('Blog authority malformed');if((int)$r[0]['generation']===0){if($r[0]['payload_sha256']!==null)throw new RuntimeException('Blog empty ledger malformed');}elseif(!is_string($r[0]['payload_sha256'])||!hash_equals($r[0]['payload_sha256'],$this->globalDigest()))throw new RuntimeException('Blog authority digest mismatch');if($r[0]['authority']==='mysql'&&(int)$r[0]['generation']<1)throw new RuntimeException('Blog SQL authority uninitialized');return $r[0]['authority'];}}
        catch(Throwable $e){$missing=str_contains(strtolower($e->getMessage()),'doesn\'t exist')||str_contains(strtolower($e->getMessage()),'unknown table');if(!$missing)throw $e;}
        $last=$this->scalar("SELECT event_type FROM df_users_audit_log WHERE event_type IN ('blog.authority.activate','blog.authority.deactivate') ORDER BY event_at DESC LIMIT 1");
        if($last==='blog.authority.activate')throw new RuntimeException('Blog SQL authority ledger missing; fail closed');
        return 'file';
    }
    /** Read a candidate snapshot without selecting its authority. */
    public function snapshot(string $d):array{
        self::domain($d);[$limit]=self::LIMITS[$d];$r=$this->rows('SELECT s.generation,s.payload_sha256,x.record_key,x.ordinal,x.payload,x.row_sha256 FROM df_blog_archive_scope s LEFT JOIN df_blog_archive_record x ON x.domain=s.domain WHERE s.domain=? ORDER BY x.ordinal LIMIT '.($limit+1),[$d]);
        if(!$r||count($r)>$limit)throw new RuntimeException('Blog scope missing or oversized');$generation=(int)$r[0]['generation'];$hash=$r[0]['payload_sha256'];$out=[];
        foreach($r as $x){if($x['record_key']===null)continue;$key=$x['record_key'];if(!is_string($key)||array_key_exists($key,$out)||(int)$x['ordinal']!==count($out)||!is_string($x['payload'])||!is_string($x['row_sha256'])||!hash_equals($x['row_sha256'],hash('sha256',$x['payload'],true)))throw new RuntimeException('Blog row integrity failure');$v=json_decode($x['payload'],true,64,JSON_THROW_ON_ERROR);if(!is_array($v)||self::json($v)!==$x['payload'])throw new RuntimeException('Blog row encoding failure');$out[$key]=$v;}
        self::validate($d,$out);if($generation===0){if($out||$hash!==null)throw new RuntimeException('Blog uninitialized scope malformed');}elseif(!is_string($hash)||!hash_equals($hash,self::digest($d,$out)))throw new RuntimeException('Blog scope digest mismatch');return ['generation'=>$generation,'rows'=>$out];
    }
    public function read(string $d):array{if($this->authority()!=='mysql')throw new LogicException('Blog SQL is not authoritative');if($this->schema()!=='ready')throw new RuntimeException('Blog SQL schema unavailable');$s=$this->snapshot($d);if($s['generation']<1)throw new RuntimeException('Blog SQL archive uninitialized');return $s['rows'];}
    private function globalDigest():string{$s=$this->rows('SELECT domain,generation,HEX(payload_sha256) AS payload_sha256 FROM df_blog_archive_scope ORDER BY domain');if(array_column($s,'domain')!==['drafts','publications','updates'])throw new RuntimeException('Blog scopes incomplete');return hash('sha256',self::json($s),true);}
    private function stateRow(bool $lock=false):array{$r=$this->rows('SELECT schema_version,authority,generation,payload_sha256 FROM df_blog_archive_state WHERE id=1'.($lock?' FOR UPDATE':''));if(count($r)!==1||(int)$r[0]['schema_version']!==1||!in_array($r[0]['authority'],['file','mysql'],true))throw new RuntimeException('Blog authority state invalid');return $r[0];}
    private function history(string $d,int $g,string $key,?array $before,?array $after,?int $bo,?int $ao,int $actor,string $operation):void{$p=self::json(['operation'=>$operation,'before'=>$before,'after'=>$after,'before_ordinal'=>$bo,'after_ordinal'=>$ao]);$q=$this->query('INSERT INTO df_blog_archive_history(domain,generation,record_key,actor_id,change_payload,change_sha256) VALUES (?,?,?,?,?,?)',[$d,$g,$key,$actor,$p,hash('sha256',$p,true)]);if($q->rowCount()!==1)throw new RuntimeException('Blog history write failed');$q->closeCursor();}
    private function replace(string $d,array $before,array $after,int $actor,string $op):array{
        self::validate($d,$after);$old=$before['rows'];$g=$before['generation'];if($g>0&&$old===$after)return $before;$next=$g+1;$oldOrder=array_flip(array_keys($old));$newOrder=array_flip(array_keys($after));
        if(array_keys($old)!==array_keys($after)){$this->query('DELETE FROM df_blog_archive_record WHERE domain=?',[$d])->closeCursor();$i=0;foreach($after as $key=>$row){$p=self::json($row);$this->query('INSERT INTO df_blog_archive_record(domain,record_key,ordinal,payload,row_sha256) VALUES (?,?,?,?,?)',[$d,$key,$i++,$p,hash('sha256',$p,true)])->closeCursor();}}
        else{foreach($after as $key=>$row){if(($old[$key]??null)===$row)continue;$p=self::json($row);$q=$this->query('UPDATE df_blog_archive_record SET payload=?,row_sha256=? WHERE domain=? AND record_key=?',[$p,hash('sha256',$p,true),$d,$key]);if($q->rowCount()!==1)throw new RuntimeException('Blog record update failed');$q->closeCursor();}}
        foreach(array_unique(array_merge(array_keys($old),array_keys($after))) as $key){$a=$old[$key]??null;$b=$after[$key]??null;if($a===$b&&($oldOrder[$key]??null)===($newOrder[$key]??null))continue;$this->history($d,$next,$key,$a,$b,$oldOrder[$key]??null,$newOrder[$key]??null,$actor,$op);}
        $q=$this->query('UPDATE df_blog_archive_scope SET generation=?,payload_sha256=? WHERE domain=? AND generation=?',[$next,self::digest($d,$after),$d,$g]);if($q->rowCount()!==1)throw new RuntimeException('Blog scope generation changed');$q->closeCursor();
        $q=$this->query('UPDATE df_blog_archive_state SET generation=generation+1,payload_sha256=?,changed_by=? WHERE id=1',[$this->globalDigest(),$actor]);if($q->rowCount()!==1)throw new RuntimeException('Blog global state update failed');$q->closeCursor();
        $r=$this->snapshot($d);if($r!==['generation'=>$next,'rows'=>$after])throw new RuntimeException('Blog readback mismatch');return $r;
    }
    /** Mutator returns [nextRows, result]. Requires the shared AdminStore lock. */
    public function mutate(string $d,int $actor,Closure $mutator):mixed{
        self::domain($d);$this->actor($actor);$this->lockHeld();if($this->schema()!=='ready')throw new RuntimeException('Blog SQL schema unavailable');
        return $this->tx(function()use($d,$actor,$mutator){$state=$this->stateRow(true);if($state['authority']!=='mysql')throw new LogicException('Blog authority changed');$q=$this->query('SELECT generation FROM df_blog_archive_scope WHERE domain=? FOR UPDATE',[$d]);$scope=$q->fetch(PDO::FETCH_ASSOC);$q->closeCursor();if(!$scope)throw new RuntimeException('Blog scope missing');$before=$this->snapshot($d);if((int)$scope['generation']!==$before['generation'])throw new RuntimeException('Blog generation changed');[$next,$result]=$mutator($before['rows']);if(!is_array($next))throw new InvalidArgumentException('Blog mutator returned invalid rows');if($next!==$before['rows'])$this->replace($d,$before,$next,$actor,'save');return $result;});
    }
    private function canonicalAll(array $archives):array{return self::validateArchives($archives);}
    private function fileDigest(array $a):string{$v=[];foreach($a as $d=>$rows)$v[$d]=bin2hex(self::digest($d,$rows));return hash('sha256',self::json($v));}
    private function sqlSnapshots(string $schema):array{$out=[];foreach(array_keys(self::LIMITS) as $d)$out[$d]=$schema==='ready'?$this->snapshot($d):['generation'=>0,'rows'=>[]];return $out;}
    private function assertAudit():void{if($this->scalar("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")!=='InnoDB')throw new RuntimeException('Blog transactional audit unavailable');}
    private function plan(int $actor,string $hex,Closure $readFiles):array{
        $this->actor($actor);if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException('Invalid Blog approval key');$this->assertAudit();$schema=$this->schema();$mode=$this->authority();if(!in_array($schema,['missing','ready'],true)||($mode==='mysql'&&$schema!=='ready'))throw new RuntimeException('Blog schema unavailable');
        $fileValid=true;$files=[];try{$files=$this->canonicalAll($readFiles());}catch(Throwable $e){if($mode==='file')throw $e;$fileValid=false;}
        $sql=$this->sqlSnapshots($schema);if($mode==='mysql')foreach($sql as $d=>$snap)if($snap['generation']<1)throw new RuntimeException('Blog SQL state missing');
        $comparison=[];$domainReport=[];foreach(array_keys(self::LIMITS) as $d){$rows=$files[$d]??[];$comparison[$d]=!$fileValid?'file_unreadable':($sql[$d]['generation']===0?'not_imported':($rows===$sql[$d]['rows']?'identical':'different'));$domainReport[$d]=['file'=>$fileValid?count($rows):'Non leggibile','sql'=>count($sql[$d]['rows']),'generation'=>$sql[$d]['generation'],'comparison'=>$comparison[$d]];}
        $op=$mode==='file'?'activate':'deactivate';$can=$mode==='mysql'||($schema==='missing'||($fileValid&&!in_array('different',$comparison,true)));
        $fileFingerprint=$fileValid?$this->fileDigest($files):'file-unreadable';
        $token=hash_hmac('sha256',self::json([$actor,$op,$schema,$fileFingerprint,array_map(static fn($d,$snap)=>[$d,$snap['generation'],bin2hex(self::digest($d,$snap['rows']))],array_keys($sql),array_values($sql))]),hash_hkdf('sha256',hex2bin($hex),32,'DealFinder R17 Blog archive approval'));
        return ['report'=>['schema'=>$schema,'mode'=>$mode,'operation'=>$can?$op:'blocked','token'=>$can?$token:null,'can_activate'=>$can&&$op==='activate','can_deactivate'=>$can&&$op==='deactivate','domains'=>$domainReport,'global_generation'=>$schema==='ready'?(int)($this->scalar('SELECT generation FROM df_blog_archive_state WHERE id=1')?:0):0],'files'=>$files,'file_valid'=>$fileValid,'sql'=>$sql,'token'=>$token,'can'=>$can,'schema'=>$schema,'mode'=>$mode,'operation'=>$op];
    }
    public function preview(int $actor,string $hex,Closure $readFiles):array{return $this->plan($actor,$hex,$readFiles)['report'];}
    private function insertAudit(int $actor,string $event,array $details):void{$last=(int)($this->scalar("SELECT COALESCE(MAX(event_at),0) FROM df_users_audit_log WHERE event_type IN ('blog.authority.activate','blog.authority.deactivate')")??0);$eventAt=max(time(),$last+1);$q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,$eventAt,$event,self::json($details)]);if($q->rowCount()!==1)throw new RuntimeException('Blog audit insert failed');$q->closeCursor();}
    private function importAll(array $sql,array $files,int $actor):array{
        $out=[];foreach($files as $d=>$rows){$before=$sql[$d];if($before['generation']>0){if($before['rows']!==$rows)throw new RuntimeException('Blog candidate differs');$out[$d]=$before;continue;}
            $this->replace($d,$before,$rows,$actor,'import');$out[$d]=$this->snapshot($d);
        }return $out;
    }
    public function transition(string $operation,int $actor,string $hex,string $token,Closure $readFiles,Closure $stageFiles):void{
        $this->actor($actor);$this->lockHeld();$p=$this->plan($actor,$hex,$readFiles);$r=$p['report'];if(!$p['can']||$r['operation']!==$operation||!is_string($token)||!hash_equals($p['token'],$token))throw new RuntimeException('Blog authority approval stale');
        if($operation==='activate'&&$p['schema']==='missing'){foreach(self::DDL as $ddl)$this->pdo->exec($ddl);$this->pdo->exec("INSERT INTO df_blog_archive_state(id,schema_version,authority,generation,payload_sha256,changed_by) VALUES(1,1,'file',0,NULL,0)");foreach(array_keys(self::LIMITS) as $d)$this->pdo->exec('INSERT INTO df_blog_archive_scope(domain,generation,payload_sha256) VALUES('.$this->pdo->quote($d).',0,NULL)');$this->schemaCache=null;if($this->schema()!=='ready')throw new RuntimeException('Blog schema creation not verified');}
        if($operation==='deactivate'){$current=[];foreach($p['sql'] as $d=>$s)$current[$d]=$s['rows'];if($stageFiles($current)!==true)throw new RuntimeException('Blog file export failed');if($this->canonicalAll($readFiles())!==$current)throw new RuntimeException('Blog file export verification failed');}
        $expected=$operation==='activate'?$p['files']:$this->canonicalAll($readFiles());
        $this->tx(function()use($operation,$actor,$p,$expected,$readFiles){$state=$this->stateRow(true);if($state['authority']!==$p['mode'])throw new RuntimeException('Blog authority changed');$sql=$this->sqlSnapshots('ready');if($sql!==$p['sql'])throw new RuntimeException('Blog SQL snapshot changed');$currentFiles=$this->canonicalAll($readFiles());
            if($operation==='activate'){if(($p['file_valid']??false)!==true||$currentFiles!==$p['files'])throw new RuntimeException('Blog source changed');$this->importAll($sql,$currentFiles,$actor);$authority='mysql';$event='blog.authority.activate';}
            else{$sqlRows=[];foreach($p['sql'] as $d=>$snap)$sqlRows[$d]=$snap['rows'];if($currentFiles!==$expected||$currentFiles!==$sqlRows)throw new RuntimeException('Blog file export changed');$authority='file';$event='blog.authority.deactivate';}
            $q=$this->query('UPDATE df_blog_archive_state SET authority=?,generation=generation+1,payload_sha256=?,changed_by=? WHERE id=1 AND authority=?',[$authority,$this->globalDigest(),$actor,$p['mode']]);if($q->rowCount()!==1)throw new RuntimeException('Blog authority CAS failed');$q->closeCursor();$this->insertAudit($actor,$event,['generation'=>(int)$this->scalar('SELECT generation FROM df_blog_archive_state WHERE id=1'),'domains'=>array_keys(self::LIMITS)]);
        });
    }
}
