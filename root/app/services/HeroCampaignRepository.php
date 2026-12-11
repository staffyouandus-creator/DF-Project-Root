<?php
declare(strict_types=1);

/** Transactional MySQL repository for custom HERO campaigns. Media binaries remain immutable files. */
final class DF_HeroCampaignRepository {
    private const TABLES=['df_hero_campaign_state','df_hero_campaign_record','df_hero_campaign_history'];
    private function __construct(private PDO $pdo) {}
    public static function connect(PDO $pdo): self { return new self($pdo); }
    private static function json(array $v): string {
        $raw=json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        if(!is_string($raw))throw new RuntimeException('Hero JSON encoding failed');
        return $raw;
    }
    private function rows(string $sql,array $params=[]): array {
        $q=$this->pdo->prepare($sql);if(!$q||!$q->execute($params))throw new RuntimeException('Hero SQL query failed');
        $r=$q->fetchAll(PDO::FETCH_ASSOC);$q->closeCursor();return $r;
    }
    private function scalar(string $sql,array $params=[]): mixed {
        $q=$this->pdo->prepare($sql);if(!$q||!$q->execute($params))throw new RuntimeException('Hero SQL query failed');
        $v=$q->fetchColumn();$q->closeCursor();return $v;
    }
    private function assertDatabase(): void {
        $db=$this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $testDb=in_array($db,['df_r17_ci','df_r17_hero_ci'],true)&&PHP_SAPI==='cli'&&getenv('DF_R17_DISPOSABLE_MYSQL')==='YES';
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||($db!=='my_dealfinder'&&!$testDb))throw new LogicException('Invalid Hero database');
    }
    private function lockHeld(): void {
        $db=$this->pdo->query('SELECT DATABASE()')->fetchColumn();
        $name='df_admin_test_'.substr(hash('sha256',(string)$db),0,40);
        if((int)$this->scalar('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',[$name])!==1)throw new LogicException('Hero Admin lock required');
    }
    public function schema(): string {
        $this->assertDatabase();
        $in="('df_hero_campaign_state','df_hero_campaign_record','df_hero_campaign_history')";
        $tables=$this->rows('SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$in);
        if(!$tables)return 'missing';
        if(count($tables)!==3)return 'partial';
        foreach($tables as $t)if($t['ENGINE']!=='InnoDB'||$t['TABLE_TYPE']!=='BASE TABLE')return 'incompatible';
        $expected=[
            'df_hero_campaign_state'=>['id'=>'tinyint unsigned','schema_version'=>'smallint unsigned','authority'=>"enum('file','mysql')",'generation'=>'bigint unsigned','payload_sha256'=>'binary(32)','changed_by'=>'bigint unsigned','changed_at'=>'bigint unsigned'],
            'df_hero_campaign_record'=>['campaign_id'=>'varbinary(32)','ordinal'=>'smallint unsigned','payload_json'=>'mediumtext','row_sha256'=>'binary(32)'],
            'df_hero_campaign_history'=>['history_id'=>'bigint unsigned','generation'=>'bigint unsigned','campaign_id'=>'varbinary(32)','actor_id'=>'bigint unsigned','operation'=>'varbinary(16)','before_json'=>'mediumtext','after_json'=>'mediumtext','change_sha256'=>'binary(32)','created_at'=>'timestamp']
        ];
        $cols=[];foreach($this->rows('SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$in) as $r)$cols[$r['TABLE_NAME']][$r['COLUMN_NAME']]=[strtolower($r['COLUMN_TYPE']),$r['IS_NULLABLE'],$r['EXTRA']];
        foreach($expected as $table=>$fields){
            $actual=$cols[$table]??[];
            foreach($fields as $name=>$type)if(($actual[$name][0]??null)!==$type)return 'incompatible';
            if(count($actual)!==count($fields))return 'incompatible';
        }
        if(($cols['df_hero_campaign_state']['payload_sha256'][1]??null)!=='YES')return 'incompatible';
        if(($cols['df_hero_campaign_history']['history_id'][2]??null)!=='auto_increment')return 'incompatible';
        $idx=$this->rows('SELECT TABLE_NAME,INDEX_NAME,COLUMN_NAME,NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$in." ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX");
        $unique=[];foreach($idx as $r)if((int)$r['NON_UNIQUE']===0)$unique[$r['TABLE_NAME']][$r['INDEX_NAME']][]=$r['COLUMN_NAME'];
        if(($unique['df_hero_campaign_state']['PRIMARY']??null)!==['id']||($unique['df_hero_campaign_record']['PRIMARY']??null)!==['campaign_id']||($unique['df_hero_campaign_record']['uq_df_hero_campaign_ordinal']??null)!==['ordinal']||($unique['df_hero_campaign_history']['PRIMARY']??null)!==['history_id'])return 'incompatible';
        if((int)$this->scalar('SELECT COUNT(*) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE IN '.$in)!==0)return 'incompatible';
        if($this->rows('SELECT TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN '.$in.' AND REFERENCED_TABLE_NAME IS NOT NULL'))return 'incompatible';
        if((int)$this->scalar('SELECT COUNT(*) FROM df_hero_campaign_state WHERE id<>1')!==0)return 'incompatible';
        return 'ready';
    }
    private function auditLast(): ?string {
        if($this->scalar("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")!=='InnoDB')throw new RuntimeException('Hero audit unavailable');
        $v=$this->scalar("SELECT event_type FROM df_users_audit_log WHERE event_type IN ('hero_campaign.authority.activate','hero_campaign.authority.deactivate') ORDER BY event_at DESC LIMIT 1");
        return is_string($v)?$v:null;
    }
    private function state(bool $lock=false): array {
        $r=$this->rows('SELECT schema_version,authority,generation,payload_sha256,changed_by,changed_at FROM df_hero_campaign_state WHERE id=1'.($lock?' FOR UPDATE':''));
        if(count($r)!==1||(int)$r[0]['schema_version']!==1||!in_array($r[0]['authority'],['file','mysql'],true))throw new RuntimeException('Hero authority state invalid');
        return $r[0];
    }
    private function digest(array $rows): string {
        $shape=[];$i=0;foreach($rows as $id=>$row)$shape[]=[$id,$i++,hash('sha256',self::json($row))];
        return hash('sha256',self::json($shape),true);
    }
    public function snapshot(): array {
        if($this->schema()!=='ready')throw new RuntimeException('Hero SQL schema unavailable');
        $records=$this->rows('SELECT campaign_id,ordinal,payload_json,row_sha256 FROM df_hero_campaign_record ORDER BY ordinal');
        if(count($records)>DF_HeroCampaigns::MAX)throw new RuntimeException('Hero SQL catalog oversized');
        $out=[];foreach($records as $i=>$r){
            $id=$r['campaign_id'];$raw=$r['payload_json'];
            if(!is_string($id)||isset($out[$id])||(int)$r['ordinal']!==$i||!is_string($raw)||!is_string($r['row_sha256'])||!hash_equals($r['row_sha256'],hash('sha256',$raw,true)))throw new RuntimeException('Hero SQL row integrity failure');
            $row=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($row)||self::json($row)!==$raw)throw new RuntimeException('Hero SQL row encoding failure');$out[$id]=$row;
        }
        DF_HeroCampaigns::validateRows($out);
        $state=$this->state();$generation=(int)$state['generation'];$hash=$state['payload_sha256'];
        if($generation===0){if($out||$hash!==null)throw new RuntimeException('Hero empty state malformed');}
        elseif(!is_string($hash)||!hash_equals($hash,$this->digest($out)))throw new RuntimeException('Hero catalog digest mismatch');
        return ['generation'=>$generation,'rows'=>$out,'digest'=>$generation===0?null:bin2hex($hash)];
    }
    public function authority(): string {
        $schema=$this->schema();
        if($schema==='missing'){if($this->auditLast()==='hero_campaign.authority.activate')throw new RuntimeException('Hero SQL authority ledger missing; fail closed');return 'file';}
        if($schema!=='ready')throw new RuntimeException('Hero SQL schema incompatible');
        $s=$this->state();$generation=(int)$s['generation'];
        if($generation===0){if($s['payload_sha256']!==null||$s['authority']==='mysql')throw new RuntimeException('Hero SQL state uninitialized');}
        else $this->snapshot();
        return $s['authority'];
    }
    public function read(): array {
        if($this->authority()!=='mysql')throw new LogicException('Hero SQL is not authoritative');
        $s=$this->snapshot();if($s['generation']<1)throw new RuntimeException('Hero SQL catalog uninitialized');return $s['rows'];
    }
    private function writeRows(array $before,array $after,int $generation,int $actor,string $operation): void {
        $oldKeys=array_keys($before);$newKeys=array_keys($after);$oldOrder=array_flip($oldKeys);$newOrder=array_flip($newKeys);
        $this->pdo->exec('DELETE FROM df_hero_campaign_record');
        $q=$this->pdo->prepare('INSERT INTO df_hero_campaign_record(campaign_id,ordinal,payload_json,row_sha256) VALUES (?,?,?,?)');
        $i=0;foreach($after as $id=>$row){$raw=self::json($row);$q->execute([$id,$i++,$raw,hash('sha256',$raw,true)]);}
        $q->closeCursor();
        $keys=array_unique(array_merge($oldKeys,$newKeys));
        $h=$this->pdo->prepare('INSERT INTO df_hero_campaign_history(generation,campaign_id,actor_id,operation,before_json,after_json,change_sha256) VALUES (?,?,?,?,?,?,?)');
        foreach($keys as $id){
            $a=$before[$id]??null;$b=$after[$id]??null;$oa=$oldOrder[$id]??null;$ob=$newOrder[$id]??null;
            if($a===$b&&$oa===$ob)continue;
            $beforeEntry=$a===null?null:['ordinal'=>$oa,'row'=>$a];$afterEntry=$b===null?null:['ordinal'=>$ob,'row'=>$b];
            $change=self::json(['before'=>$beforeEntry,'after'=>$afterEntry]);
            $h->execute([$generation,$id,$actor,$operation,$beforeEntry===null?null:self::json($beforeEntry),$afterEntry===null?null:self::json($afterEntry),hash('sha256',$change,true)]);
        }
        $h->closeCursor();
        $u=$this->pdo->prepare('UPDATE df_hero_campaign_state SET generation=?,payload_sha256=?,changed_by=?,changed_at=? WHERE id=1');
        $u->execute([$generation,$this->digest($after),$actor,time()]);if($u->rowCount()!==1)throw new RuntimeException('Hero state update failed');$u->closeCursor();
    }
    public function mutate(int $actor,Closure $mutator): mixed {
        $this->lockHeld();if($actor<1||$this->schema()!=='ready')throw new RuntimeException('Hero repository unavailable');
        if($this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('Hero transaction unavailable');
        try{
            $state=$this->state(true);if($state['authority']!=='mysql')throw new LogicException('Hero SQL is not authoritative');
            $before=$this->snapshot();[$after,$result]=$mutator($before['rows']);if(!is_array($after))throw new InvalidArgumentException('Hero mutation invalid');
            DF_HeroCampaigns::validateRows($after);
            if($after!==$before['rows'])$this->writeRows($before['rows'],$after,$before['generation']+1,$actor,'save');
            if(!$this->pdo->commit())throw new RuntimeException('Hero commit unconfirmed');
            return $result;
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    private function prepareSchema(): void {
        $this->assertDatabase();if($this->schema()!=='missing')throw new RuntimeException('Hero schema is not empty');
        $this->auditLast();
        $ddl=[
            "CREATE TABLE df_hero_campaign_state (id TINYINT UNSIGNED NOT NULL PRIMARY KEY,schema_version SMALLINT UNSIGNED NOT NULL,authority ENUM('file','mysql') NOT NULL,generation BIGINT UNSIGNED NOT NULL,payload_sha256 BINARY(32) NULL,changed_by BIGINT UNSIGNED NOT NULL,changed_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB",
            "CREATE TABLE df_hero_campaign_record (campaign_id VARBINARY(32) NOT NULL PRIMARY KEY,ordinal SMALLINT UNSIGNED NOT NULL,payload_json MEDIUMTEXT NOT NULL,row_sha256 BINARY(32) NOT NULL,UNIQUE KEY uq_df_hero_campaign_ordinal(ordinal)) ENGINE=InnoDB",
            "CREATE TABLE df_hero_campaign_history (history_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,generation BIGINT UNSIGNED NOT NULL,campaign_id VARBINARY(32) NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,operation VARBINARY(16) NOT NULL,before_json MEDIUMTEXT NULL,after_json MEDIUMTEXT NULL,change_sha256 BINARY(32) NOT NULL,created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,KEY idx_df_hero_campaign_history_generation(generation),KEY idx_df_hero_campaign_history_campaign(campaign_id)) ENGINE=InnoDB"
        ];
        foreach($ddl as $sql)if($this->pdo->exec($sql)===false)throw new RuntimeException('Hero schema creation failed');
        $q=$this->pdo->prepare("INSERT INTO df_hero_campaign_state(id,schema_version,authority,generation,payload_sha256,changed_by,changed_at) VALUES (1,1,'file',0,NULL,0,?)");$q->execute([time()]);
        if($this->schema()!=='ready')throw new RuntimeException('Hero schema verification failed');
    }
    private function insertAudit(int $actor,string $event,array $details): void {
        $last=(int)($this->scalar("SELECT COALESCE(MAX(event_at),0) FROM df_users_audit_log WHERE event_type IN ('hero_campaign.authority.activate','hero_campaign.authority.deactivate')")??0);
        $at=max(time(),$last+1);$q=$this->pdo->prepare('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES (?,?,?,?)');
        $q->execute([$actor,$at,$event,self::json($details)]);$q->closeCursor();
    }
    private function planToken(int $actor,string $operation,string $schema,string $mode,array $files,?array $sql,string $hex): string {
        if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException('Invalid Hero approval key');
        $fileDigest=hash('sha256',self::json($files));$sqlDigest=$sql===null?'missing':$sql['digest'];
        return hash_hmac('sha256',self::json([$actor,$operation,$schema,$mode,$fileDigest,$sqlDigest,$sql['generation']??0]),hash_hkdf('sha256',hex2bin($hex),32,'DealFinder R17 Hero campaign approval'));
    }
    public function preview(int $actor,string $hex,Closure $readFiles): array {
        $this->lockHeld();if($actor<1)throw new InvalidArgumentException();
        $schema=$this->schema();$mode=$this->authority();
        if(!in_array($schema,['missing','ready'],true))return ['schema'=>$schema,'mode'=>'unavailable','operation'=>'blocked','token'=>null,'file_count'=>0,'sql_count'=>0,'comparison'=>'unavailable'];
        $operation=$mode==='mysql'?'deactivate':'activate';
        if($mode==='mysql'){$files=[];$fileDigest='sql-authority';}
        else{$files=$readFiles();DF_HeroCampaigns::validateRows($files);foreach($files as $row)if(!DF_HeroCampaigns::imageAvailable($row['image']))throw new RuntimeException('Hero media missing');$fileDigest=hash('sha256',self::json($files));}
        $sql=$schema==='ready'?$this->snapshot():null;
        $comparison=$mode==='mysql'?'sql_authoritative':($sql===null?'not_imported':($files===$sql['rows']?'identical':'different'));
        $can=$mode==='mysql'||$schema==='missing'||$comparison!=='different';
        $sqlDigest=$sql['digest']??'missing';
        $token=$can?$this->planToken($actor,$operation,$schema,$mode,$files,$sql,$hex):null;
        return ['schema'=>$schema,'mode'=>$mode,'operation'=>$can?$operation:'blocked','token'=>$token,'file_count'=>count($files),'sql_count'=>count($sql['rows']??[]),'generation'=>$sql['generation']??0,'comparison'=>$comparison,'file_digest'=>$fileDigest,'sql_digest'=>$sqlDigest,'requested'=>true];
    }
    public function transition(string $operation,int $actor,string $hex,string $token,Closure $readFiles,Closure $stageFiles): void {
        $this->lockHeld();$plan=$this->preview($actor,$hex,$readFiles);
        if(!in_array($operation,['activate','deactivate'],true)||$plan['operation']!==$operation||!is_string($token)||!is_string($plan['token'])||!hash_equals($plan['token'],$token))throw new RuntimeException('Hero approval stale');
        if($operation==='activate'&&$plan['schema']==='missing')$this->prepareSchema();
        if($operation==='deactivate'){
            $current=$this->snapshot()['rows'];
            if($stageFiles($current)!==true||$readFiles()!==$current)throw new RuntimeException('Hero file export failed');
        }
        if($this->pdo->inTransaction()||!$this->pdo->beginTransaction())throw new RuntimeException('Hero transaction unavailable');
        try{
            $state=$this->state(true);
            $currentFiles=$operation==='activate'?$readFiles():null;
            if($operation==='activate'){
                DF_HeroCampaigns::validateRows($currentFiles);
                foreach($currentFiles as $row)if(!DF_HeroCampaigns::imageAvailable($row['image']))throw new RuntimeException('Hero media missing');
                if(!hash_equals($plan['file_digest'],hash('sha256',self::json($currentFiles))))throw new RuntimeException('Hero source changed');
            }
            $sql=$this->snapshot();
            if($plan['schema']==='ready'&&($sql['generation']!==$plan['generation']||$sql['digest']!==$plan['sql_digest']))throw new RuntimeException('Hero SQL snapshot changed');
            if($operation==='activate'){
                if($state['authority']!=='file')throw new RuntimeException('Hero authority changed');
                if($sql['generation']===0){
                    $this->writeRows([],$currentFiles,1,$actor,'import');
                    $expectedGeneration=1;$afterRows=$currentFiles;
                }else{
                    if($sql['rows']!==$currentFiles)throw new RuntimeException('Hero file and SQL differ');
                    $expectedGeneration=$sql['generation'];$afterRows=$sql['rows'];
                }
                $authority='mysql';$event='hero_campaign.authority.activate';
            }else{
                $currentFiles=$readFiles();
                if($state['authority']!=='mysql'||$currentFiles!==$sql['rows'])throw new RuntimeException('Hero file export changed');
                $expectedGeneration=$sql['generation'];$afterRows=$sql['rows'];
                $authority='file';$event='hero_campaign.authority.deactivate';
            }
            $q=$this->pdo->prepare('UPDATE df_hero_campaign_state SET authority=?,generation=generation+1,payload_sha256=?,changed_by=?,changed_at=? WHERE id=1 AND authority=? AND generation=?');
            $q->execute([$authority,$this->digest($afterRows),$actor,time(),$state['authority'],$expectedGeneration]);
            if($q->rowCount()!==1)throw new RuntimeException('Hero authority CAS failed');$q->closeCursor();
            $this->insertAudit($actor,$event,['generation'=>(int)$this->scalar('SELECT generation FROM df_hero_campaign_state WHERE id=1'),'campaigns'=>count($afterRows)]);
            if(!$this->pdo->commit())throw new RuntimeException('Hero transition commit unconfirmed');
        }catch(Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
}
