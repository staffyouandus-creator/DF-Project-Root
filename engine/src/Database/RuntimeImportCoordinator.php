<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
/** Stage and exact-parity transition coordinator for the existing ROOT. Reuses the cooperative
 * exclusive writer barrier, authenticated actor callback and existing audit.
 * No DDL or commercial snapshot changes; explicit inverse publication only.
 * Transition needs separate explicit release capability and exclusive lease. */
final class DF_RuntimeImportCoordinator {
    private const TABLES=[
        'rate_scope'=>['df_runtime_rate_scope',['scope'],['scope']],
        'rate_bucket'=>['df_runtime_rate_bucket',['scope','client_hash','window_start','requests'],['scope','client_hash']],
        'circuit'=>['df_runtime_circuit',['scope','reason','open_until','updated_at'],['scope']],
        'cache'=>['df_api_cache',['namespace','key_hash','stored_at','expires_at','payload','payload_sha256'],['namespace','key_hash']],
        'maintenance'=>['df_api_cache_maintenance',['id','last_cleanup'],['id']]
    ];
    public function __construct(private PDO $pdo,private string $root,private Closure $authorize,private Closure $legacy,private string $key){
        if(strlen($key)!==32||realpath($root)!==$root||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid runtime import context');
    }
    private function guard(int $actor,bool $exclusive):void{
        if($actor<1||($this->authorize)($actor)!==true||($this->legacy)()!==true)throw new LogicException('Runtime staging unauthorized');
        if($exclusive)DF_PortalWriterBarrier::assertExclusive($this->root);
    }
    private function query(string $sql,array $args=[]):PDOStatement{
        $q=$this->pdo->prepare($sql);if(!$q->execute($args))throw new RuntimeException('Runtime import query failed');return $q;
    }
    private function rows(string $sql,array $args=[]):array{
        $q=$this->query($sql,$args);try{return $q->fetchAll(PDO::FETCH_NUM);}finally{$q->closeCursor();}
    }
    private function schema():void{
        foreach([...array_column(self::TABLES,0),'df_cache_operational_state','df_users_audit_log'] as $name){
            if($this->rows('SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?',[$name])!==[['InnoDB','BASE TABLE']])throw new RuntimeException('Transactional runtime schema unavailable');
            if($this->rows('SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE=?',[$name]))throw new RuntimeException('Unexpected runtime trigger');
        }
        foreach(self::TABLES as [$name,$cols,$pk]){
            $actual=$this->rows('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? ORDER BY ORDINAL_POSITION',[$name]);
            if(array_column($actual,0)!==$cols)throw new RuntimeException('Runtime table columns differ');
            $actual=$this->rows("SELECT COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND INDEX_NAME='PRIMARY' ORDER BY SEQ_IN_INDEX",[$name]);
            if(array_column($actual,0)!==$pk)throw new RuntimeException('Runtime table primary key differs');
            foreach($actual as $r)if($r[1]!==null||(int)$r[2]!==0)throw new RuntimeException('Runtime table primary key invalid');
        }
    }
    private function token(int $actor,string $digest):string{return hash_hmac('sha256','runtime-stage-v1:'.$actor.':'.$digest,$this->key);}
    public function preview(int $actor):array{
        $this->guard($actor,false);$p=DF_RuntimeImportPlan::capture($this->root,time());
        return ['operation'=>'stage','counts'=>array_map('count',$p['rows']),'tokens_excluded'=>$p['tokens_excluded'],'token'=>$this->token($actor,$p['digest'])];
    }
    private static function normalize(string $group,array $row):array{
        if($group==='rate_bucket'){$row[1]=bin2hex($row[1]);$row[2]=(int)$row[2];$row[3]=(int)$row[3];}
        elseif($group==='circuit'){$row[2]=(int)$row[2];$row[3]=(int)$row[3];}
        elseif($group==='cache'){$row[1]=bin2hex($row[1]);$row[2]=(int)$row[2];$row[3]=(int)$row[3];$row[5]=bin2hex($row[5]);}
        elseif($group==='maintenance'){$row[0]=(string)$row[0];$row[1]=(int)$row[1];}
        return $row;
    }
    private static function binary(string $group,array $row):array{
        if($group==='rate_bucket'||$group==='cache')$row[1]=hex2bin($row[1]);
        if($group==='cache')$row[5]=hex2bin($row[5]);
        return $row;
    }
    private function verifyShadow(array $rows):void{
        foreach($rows as [$key,$kind,$hash]){
            $r=$this->rows('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=? FOR UPDATE',[$key]);
            if(count($r)!==1||$r[0][0]!==$kind||!is_string($r[0][1])||!is_string($r[0][2])||!hash_equals($r[0][2],hash('sha256',$r[0][1],true))||!hash_equals($hash,hash('sha256',$r[0][1]))||(int)$r[0][3]<1||(int)$r[0][4]<1)throw new RuntimeException('Reconcile existing operational shadow before staging');
        }
    }
    /** Separate release capability: absence disables all authority transitions.
     * In production it must be supplied by the reviewed release entry point,
     * never from a POST parameter or a user-editable setting. */
    private function transitionGuard(int $actor,Closure $releaseGate,bool $exclusive):void{
        if($actor<1||($this->authorize)($actor)!==true||$releaseGate()!==true)throw new LogicException('Runtime transition unauthorized');
        if($exclusive)DF_PortalWriterBarrier::assertExclusive($this->root);
    }
    private function ledger(bool $lock):array{
        $r=$this->rows('SELECT id,schema_version,authority,revision FROM df_runtime_authority ORDER BY id LIMIT 2'.($lock?' FOR UPDATE':''));
        if(count($r)!==1||(int)$r[0][0]!==1||(int)$r[0][1]!==1||!in_array($r[0][2],['legacy','mysql'],true)||!preg_match('/^[1-9][0-9]{0,17}$/D',(string)$r[0][3]))throw new RuntimeException('Runtime ledger invalid');
        return ['mode'=>$r[0][2],'revision'=>(int)$r[0][3]];
    }
    private function transitionToken(int $actor,string $target,int $revision,string $digest):string{
        return hash_hmac('sha256','runtime-transition-v1:'.$actor.':'.$target.':'.$revision.':'.$digest,$this->key);
    }
    private function transitionSchema():void{
        $this->schema();
        if($this->rows("SELECT ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_runtime_authority'")!==[['InnoDB','BASE TABLE']])throw new RuntimeException('Transactional authority ledger unavailable');
        if($this->rows("SELECT TRIGGER_NAME FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE() AND EVENT_OBJECT_TABLE='df_runtime_authority'"))throw new RuntimeException('Unexpected authority trigger');
        $columns=$this->rows("SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_runtime_authority' ORDER BY ORDINAL_POSITION");
        if($columns!==[['id','tinyint unsigned','NO'],['schema_version','smallint unsigned','NO'],['authority',"enum('legacy','mysql')",'NO'],['revision','bigint unsigned','NO']])throw new RuntimeException('Authority ledger schema differs');
        $pk=$this->rows("SELECT COLUMN_NAME,SUB_PART,NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_runtime_authority' AND INDEX_NAME='PRIMARY'");
        if(count($pk)!==1||$pk[0][0]!=='id'||$pk[0][1]!==null||(int)$pk[0][2]!==0)throw new RuntimeException('Authority ledger key differs');
    }
    /** Project only the explicitly unrepresentable closed-circuit metadata.
     * Preserve open and expired (nonzero deadline) rows byte-for-byte.
     * Validate every SQL row before dropping or normalizing any field. */
    private static function legacyCircuitRows(array $rows,int $now):array{
        if(count($rows)>32)throw new RuntimeException('Circuit inventory limit');
        $out=[];$seen=[];
        foreach($rows as $r){
            [$scope,$reason,$until,$at]=$r;
            if(!preg_match('/^creators-circuit-([a-z0-9_-]{1,12})\.json$/D',$scope,$m)||isset($seen[$scope])||$at<0||$at>$now||$until<0||($until===0&&$reason!=='')||($until>0&&(!in_array($reason,['throttled','auth_or_access','server_error','network_error','temporary_failure'],true)||$at<1||$until<=$at)))throw new RuntimeException('Invalid SQL circuit state');
            $seen[$scope]=true;
            if($until===0){
                if(!in_array($m[1],DF_RuntimeImportPlan::CIRCUITS,true))continue;
                $r[3]=0;
            }
            $out[]=$r;
        }
        foreach(DF_RuntimeImportPlan::CIRCUITS as $market)if(!isset($seen['creators-circuit-'.$market.'.json']))throw new RuntimeException('Required SQL circuit missing');
        return $out;
    }
    /** Snapshot digest of only the five dedicated runtime tables. The two
     * operational shadow rows may legitimately track legacy writes later. */
    private static function runtimeDigest(array $rows):string{return hash('sha256',serialize($rows));}
    private function lockedRuntimeRows():array{
        $rows=[];$limits=['rate_scope'=>6,'rate_bucket'=>49152,'circuit'=>32,'cache'=>2000,'maintenance'=>1];
        foreach(self::TABLES as $group=>[$table,$cols,$pk]){
            if($group==='cache'){
                $size=$this->rows('SELECT COUNT(*),COALESCE(SUM(OCTET_LENGTH(payload)),0) FROM '.$table);
                if(count($size)!==1||(int)$size[0][0]>2000||(int)$size[0][1]>16777216)throw new RuntimeException('Runtime cache inventory limit');
                $cols[4]='CASE WHEN OCTET_LENGTH(payload)<=4194304 THEN payload ELSE NULL END';
            }
            $r=$this->rows('SELECT '.implode(',',$cols).' FROM '.$table.' ORDER BY '.implode(',',$pk).' LIMIT '.($limits[$group]+1).' FOR UPDATE');
            if(count($r)>$limits[$group])throw new RuntimeException('Runtime inventory limit');
            foreach($r as $v)if($group==='cache'&&!is_string($v[4]))throw new RuntimeException('Runtime cache payload limit');
            $rows[$group]=array_map(static fn($v)=>self::normalize($group,$v),$r);
        }
        return $rows;
    }
    private function rollbackReceipt(int $revision,bool $lock):string{
        $r=$this->rows("SELECT event_type,CASE WHEN OCTET_LENGTH(details_json)<=65536 THEN details_json ELSE NULL END FROM df_users_audit_log WHERE event_type IN ('runtime.authority.activate','runtime.authority.rollback') ORDER BY id DESC LIMIT 1".($lock?' FOR UPDATE':''));
        if(count($r)!==1||$r[0][0]!=='runtime.authority.rollback'||!is_string($r[0][1]))throw new RuntimeException('Confirmed rollback receipt required');
        $v=json_decode($r[0][1],true,64,JSON_THROW_ON_ERROR);
        if(!is_array($v)||($v['revision']??null)!==$revision||($v['from']??null)!=='mysql'||($v['to']??null)!=='legacy'||!is_string($v['runtime_rollback_digest']??null)||!preg_match('/^[a-f0-9]{64}$/D',$v['runtime_rollback_digest']))throw new RuntimeException('Rollback receipt unavailable for this revision');
        return $v['runtime_rollback_digest'];
    }
    private static function reactivationDigest(array $plan,string $receipt):string{
        return hash('sha256',serialize([$plan['digest'],$plan['shadow_payloads'],$receipt]));
    }
    private function replaceAfterRollback(array $plan,string $receipt):void{
        // Refuse unknown incoming foreign keys, including cross-schema references.
        // No TRUNCATE (implicit commit); only these exact dedicated tables are replaced.
        $names=array_column(self::TABLES,0);
        $fk=$this->rows('SELECT TABLE_SCHEMA,TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE REFERENCED_TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IN ('.implode(',',array_fill(0,count($names),'?')).') ORDER BY TABLE_SCHEMA,TABLE_NAME,COLUMN_NAME',$names);
        $db=$this->rows('SELECT DATABASE()');
        if(count($db)!==1||$fk!==[[$db[0][0],'df_runtime_rate_bucket','scope','df_runtime_rate_scope','scope']])throw new RuntimeException('Runtime foreign key inventory differs');
        $old=$this->lockedRuntimeRows();
        if(!hash_equals($receipt,self::runtimeDigest($old)))throw new RuntimeException('Retired SQL runtime changed after rollback');
        // Validate existing shadows before replacing only the two known keys.
        // Other operational/commercial state stays untouched.
        foreach($plan['shadow_payloads'] as $key=>$f){
            $r=$this->rows('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=? FOR UPDATE',[$key]);
            if(count($r)!==1||$r[0][0]!==$f['kind']||!is_string($r[0][1])||!is_string($r[0][2])||!hash_equals($r[0][2],hash('sha256',$r[0][1],true))||!DF_PortalOperationalStateMigration::valid($key,$f['kind'],$r[0][1])||(int)$r[0][3]<1||(int)$r[0][4]<1)throw new RuntimeException('Retired operational shadow invalid');
            if($r[0][1]!==$f['raw']||(int)$r[0][3]!==$f['mtime']){
                $q=$this->query('UPDATE df_cache_operational_state SET payload=?,payload_sha256=?,file_mtime=?,copied_at=? WHERE state_key=? AND kind=?',[$f['raw'],hash('sha256',$f['raw'],true),$f['mtime'],time(),$key,$f['kind']]);
                if($q->rowCount()!==1)throw new RuntimeException('Operational shadow replacement unconfirmed');$q->closeCursor();
            }
        }
        foreach(array_reverse(self::TABLES) as [$table,$cols,$pk])$this->query('DELETE FROM '.$table)->closeCursor();
        foreach(self::TABLES as $group=>[$table,$cols,$pk]){
            $q=$this->pdo->prepare('INSERT INTO '.$table.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');
            foreach($plan['rows'][$group] as $v)if(!$q->execute(self::binary($group,$v))||$q->rowCount()!==1)throw new RuntimeException('Runtime reactivation write failed');
            $q->closeCursor();
        }
        $this->assertParity($plan);
    }
    private function assertParity(array $plan,bool $stageIfEmpty=false,bool $legacyRollback=false,?array &$closedMetadata=null,?string &$rollbackDigest=null):bool{
        $this->verifyShadow($plan['rows']['shadow']);
        $empty=true;$same=true;
        $locked=$legacyRollback?$this->lockedRuntimeRows():null;
        if($legacyRollback)$rollbackDigest=self::runtimeDigest($locked);
        foreach(self::TABLES as $group=>[$table,$cols,$pk]){
            if($locked!==null)$actual=$locked[$group];
            else{
                $r=$this->rows('SELECT '.implode(',',$cols).' FROM '.$table.' ORDER BY '.implode(',',$pk).' LIMIT '.(count($plan['rows'][$group])+1).' FOR UPDATE');
                $actual=array_map(static fn($v)=>self::normalize($group,$v),$r);
            }
            $empty=$empty&&!$actual;
            if($legacyRollback&&$group==='circuit'){
                $projected=self::legacyCircuitRows($actual,time());
                // Record only metadata that legacy cannot express, without altering SQL.
                $closedMetadata=[];
                foreach($actual as $c)if($c[2]===0&&($c[3]!==0||!in_array(substr($c[0],17,-5),DF_RuntimeImportPlan::CIRCUITS,true)))$closedMetadata[]=['scope'=>$c[0],'closed_at'=>$c[3]];
                $actual=$projected;
            }
            $same=$same&&$actual===$plan['rows'][$group];
        }
        if($same)return false;
        if(!$stageIfEmpty||!$empty)throw new RuntimeException('Runtime SQL and legacy state differ');
        // One transaction with the authority ledger and audit; never replace partial or divergent staging.
        foreach(self::TABLES as $group=>[$table,$cols,$pk]){
            $q=$this->pdo->prepare('INSERT INTO '.$table.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');
            foreach($plan['rows'][$group] as $v)if(!$q->execute(self::binary($group,$v))||$q->rowCount()!==1)throw new RuntimeException('Runtime activation staging write failed');
            $q->closeCursor();
        }
        $this->assertParity($plan);
        return true;
    }
    /** Does not acquire the exclusive lease, provision tables or change modes. */
    public function previewTransition(int $actor,string $target,Closure $releaseGate,bool $stageIfEmpty=false,bool $reconcileAfterRollback=false):array{
        $this->transitionGuard($actor,$releaseGate,false);
        if(!in_array($target,['legacy','mysql'],true)||(($stageIfEmpty||$reconcileAfterRollback)&&$target!=='mysql')||($stageIfEmpty&&$reconcileAfterRollback))throw new InvalidArgumentException('Invalid runtime target');
        $operation=$reconcileAfterRollback?'mysql+reactivate':($stageIfEmpty?'mysql+stage':$target);
        require_once __DIR__.'/RuntimeSqlAccess.php';
        $authority=new DF_RuntimeAuthority($this->root,fn()=>$this->pdo,static fn()=>false);
        $current=$authority->observe();
        if($current['revision']<1||$current['revision']>=999999999999999999||$current['mode']===$target)throw new RuntimeException('Runtime transition not applicable');
        $plan=DF_RuntimeImportPlan::capture($this->root,time());
        $digest=$reconcileAfterRollback?self::reactivationDigest($plan,$this->rollbackReceipt($current['revision'],false)):$plan['digest'];
        return ['operation'=>$reconcileAfterRollback?'reconcile-reactivate':($stageIfEmpty?'stage-activate':($target==='mysql'?'activate':'rollback')),'revision'=>$current['revision'],'counts'=>array_map('count',$plan['rows']),'token'=>$this->transitionToken($actor,$operation,$current['revision'],$digest)];
    }
    /** Exact match or explicitly approved empty-target staging in the same transaction.
     * Rollback permits only the legacy representation of valid closed SQL circuits.
     * All other rows, including expired/open circuits, must match exactly.
     * Nonrepresentable metadata remains in SQL and the transition audit. */
    public function transition(int $actor,string $target,string $token,Closure $releaseGate,bool $stageIfEmpty=false,bool $reconcileAfterRollback=false):array{
        $this->transitionGuard($actor,$releaseGate,true);
        if(!in_array($target,['legacy','mysql'],true)||(($stageIfEmpty||$reconcileAfterRollback)&&$target!=='mysql')||($stageIfEmpty&&$reconcileAfterRollback))throw new InvalidArgumentException('Invalid runtime target');
        $operation=$reconcileAfterRollback?'mysql+reactivate':($stageIfEmpty?'mysql+stage':$target);
        require_once __DIR__.'/RuntimeSqlAccess.php';
        $authority=new DF_RuntimeAuthority($this->root,fn()=>$this->pdo,static fn()=>false);
        $before=$authority->observe();
        if($before['revision']<1||$before['revision']>=999999999999999999||$before['mode']===$target)throw new RuntimeException('Runtime transition not applicable');
        $this->transitionSchema();
        $plan=DF_RuntimeImportPlan::capture($this->root,time());
        $receipt=$reconcileAfterRollback?$this->rollbackReceipt($before['revision'],false):null;
        $digest=$reconcileAfterRollback?self::reactivationDigest($plan,$receipt):$plan['digest'];
        if(!hash_equals($this->transitionToken($actor,$operation,$before['revision'],$digest),$token))throw new RuntimeException('Runtime transition approval stale');
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Runtime transition unavailable');
        $committing=false;
        try{
            if($this->ledger(true)!==$before)throw new RuntimeException('Runtime authority changed');
            $closedMetadata=[];$rollbackDigest=null;
            if($reconcileAfterRollback){
                if(!hash_equals($receipt,$this->rollbackReceipt($before['revision'],true)))throw new RuntimeException('Rollback receipt changed');
                $this->replaceAfterRollback($plan,$receipt);$staged=false;
            }else $staged=$this->assertParity($plan,$stageIfEmpty,$target==='legacy',$closedMetadata,$rollbackDigest);
            $this->transitionGuard($actor,$releaseGate,true);
            $fresh=DF_RuntimeImportPlan::capture($this->root,time());
            if($fresh['digest']!==$plan['digest']||($reconcileAfterRollback&&self::reactivationDigest($fresh,$receipt)!==$digest))throw new RuntimeException('Runtime source changed under fence');
            $revision=$before['revision']+1;
            $q=$this->query('UPDATE df_runtime_authority SET authority=?,revision=? WHERE id=1 AND schema_version=1 AND authority=? AND revision=?',[$target,$revision,$before['mode'],$before['revision']]);
            if($q->rowCount()!==1)throw new RuntimeException('Runtime authority write unconfirmed');$q->closeCursor();
            if($this->ledger(false)!==['mode'=>$target,'revision'=>$revision])throw new RuntimeException('Runtime authority readback differs');
            $q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)',[$actor,time(),$target==='mysql'?'runtime.authority.activate':'runtime.authority.rollback',json_encode(['from'=>$before['mode'],'to'=>$target,'revision'=>$revision,'staged_during_activation'=>$staged,'closed_circuit_metadata'=>$closedMetadata,'runtime_rollback_digest'=>$rollbackDigest,'reconciled_after_rollback'=>$reconcileAfterRollback,'counts'=>array_map('count',$plan['rows'])],JSON_THROW_ON_ERROR)]);
            if($q->rowCount()!==1)throw new RuntimeException('Runtime authority audit unconfirmed');$q->closeCursor();
            $this->transitionGuard($actor,$releaseGate,true);
            $authority->assertProvisioned();
            $fresh=DF_RuntimeImportPlan::capture($this->root,time());
            if($fresh['digest']!==$plan['digest']||($reconcileAfterRollback&&self::reactivationDigest($fresh,$receipt)!==$digest))throw new RuntimeException('Runtime source changed under fence');
            $committing=true;
            if(!$this->pdo->commit())throw new RuntimeException('Runtime transition outcome unknown');
            if($authority->observe()!==['mode'=>$target,'revision'=>$revision])throw new RuntimeException('Runtime transition outcome unknown');
            return ['status'=>'confirmed','mode'=>$target,'revision'=>$revision,'authority_changed'=>true,'staged_during_activation'=>$staged,'closed_circuit_metadata_preserved'=>count($closedMetadata),'reconciled_after_rollback'=>$reconcileAfterRollback];
        }catch(Throwable $e){
            try{if($this->pdo->inTransaction()&&!$this->pdo->rollBack())throw new RuntimeException('Rollback unconfirmed');}catch(Throwable){throw new RuntimeException('Runtime transition outcome unknown');}
            if($committing)throw new RuntimeException('Runtime transition outcome unknown');
            throw $e;
        }
    }
    /** Read-only inverse projection. Requires the same exclusive fence as
     * activation. Optional explicit inverse publication, no token reads or authority changes.
     * Internal callers only: the raw candidate is CLI-only, never an Admin response. */
    private function captureRollbackProjection(int $actor,Closure $releaseGate,?string $publishToken=null):array{
        $this->transitionGuard($actor,$releaseGate,true);
        require_once __DIR__.'/RuntimeSqlAccess.php';
        require_once __DIR__.'/RuntimeRollbackProjection.php';
        $authority=new DF_RuntimeAuthority($this->root,fn()=>$this->pdo,static fn()=>false);
        $before=$authority->observe();
        if($before['mode']!=='mysql'||$before['revision']<1)throw new RuntimeException('SQL authority required for inverse projection');
        $this->transitionSchema();
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Runtime rollback snapshot unavailable');
        try{
            if($this->ledger(true)!==$before)throw new RuntimeException('Runtime authority changed');
            $rows=[];
            $limits=['rate_scope'=>6,'rate_bucket'=>49152,'circuit'=>32,'cache'=>2000,'maintenance'=>1];
            foreach(self::TABLES as $group=>[$table,$cols,$pk]){
                if($group==='cache'){
                    $size=$this->rows('SELECT COUNT(*),COALESCE(SUM(OCTET_LENGTH(payload)),0) FROM '.$table);
                    if(count($size)!==1||(int)$size[0][0]>$limits[$group]||(int)$size[0][1]>16777216)throw new RuntimeException('Rollback cache inventory limit');
                    $cols[4]='CASE WHEN OCTET_LENGTH(payload)<=4194304 THEN payload ELSE NULL END';
                }
                $r=$this->rows('SELECT '.implode(',',$cols).' FROM '.$table.' ORDER BY '.implode(',',$pk).' LIMIT '.($limits[$group]+1).' FOR UPDATE');
                if(count($r)>$limits[$group])throw new RuntimeException('Rollback inventory limit');
                $rows[$group]=array_map(static fn($v)=>self::normalize($group,$v),$r);
            }
            $shadow=[];
            foreach(['search:creators-budget.json','portal-runtime-diagnostics.json'] as $key){
                $r=$this->rows('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=? FOR UPDATE',[$key]);
                if(count($r)!==1||!is_string($r[0][1])||!is_string($r[0][2])||(int)$r[0][3]<1||(int)$r[0][4]<1)throw new RuntimeException('Rollback operational state invalid');
                $shadow[$key]=[$r[0][0],$r[0][1],bin2hex($r[0][2]),(int)$r[0][3]];
            }
            $projection=DF_RuntimeRollbackProjection::build($rows,$shadow,time());
            // Bind approval to the actual SQL snapshot, not projection mtimes generated at preview.
            $digest=hash('sha256',serialize([$rows,$shadow]));
            $approval=$this->transitionToken($actor,'legacy+publish',$before['revision'],$digest);
            $projection['approval']=$approval;
            if($publishToken!==null){
                if(!hash_equals($approval,$publishToken))throw new RuntimeException('Rollback publication approval stale');
                require_once __DIR__.'/RuntimeRollbackPublisher.php';
                $admit=function()use($actor,$releaseGate,$before,$authority):bool{
                    $this->transitionGuard($actor,$releaseGate,true);
                    $authority->assertProvisioned();
                    return $this->ledger(false)===$before;
                };
                $projection['publication']=DF_RuntimeRollbackPublisher::publish($this->root,$projection['files'],$admit);
                $plan=DF_RuntimeImportPlan::capture($this->root,time());
                // Verify all representable fields; closed circuit metadata is separately reported.
                foreach($rows as $group=>$expected){
                    if($group==='circuit')$expected=self::legacyCircuitRows($expected,time());
                    if($plan['rows'][$group]!==$expected)throw new RuntimeException('Published runtime state differs');
                }
                $this->verifyShadow($plan['rows']['shadow']);
                $q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)',[$actor,time(),'runtime.sql.rollback.publish',json_encode(['revision'=>$before['revision'],'counts'=>$projection['counts'],'publication'=>$projection['publication'],'closed_circuit_parity_blockers'=>$projection['closed_circuit_parity_blockers']],JSON_THROW_ON_ERROR)]);
                if($q->rowCount()!==1)throw new RuntimeException('Rollback publication audit failed');$q->closeCursor();
            }
            $this->transitionGuard($actor,$releaseGate,true);$authority->assertProvisioned();
            if($this->ledger(false)!==$before)throw new RuntimeException('Runtime authority changed');
            if(!$this->pdo->commit())throw new RuntimeException('Runtime rollback snapshot unconfirmed');
            if($authority->observe()!==$before)throw new RuntimeException('Runtime authority changed');
            return $projection+['revision'=>$before['revision']];
        }catch(Throwable $e){
            if($this->pdo->inTransaction())$this->pdo->rollBack();
            throw $e;
        }
    }
    public function previewRollbackReconciliation(int $actor,Closure $releaseGate):array{
        $p=$this->captureRollbackProjection($actor,$releaseGate);
        return ['operation'=>'rollback-reconciliation-preview','revision'=>$p['revision'],'counts'=>$p['counts'],'files'=>count($p['files']),'bytes'=>$p['bytes'],'closed_circuit_parity_blockers'=>$p['closed_circuit_parity_blockers'],'token'=>$p['approval'],'authority_changed'=>false,'filesystem_changed'=>false];
    }
    /** Separate publication approval; never changes authority. A partial write
     * is recoverable by a fresh preview and retry while SQL remains authoritative. */
    public function publishRollbackReconciliation(int $actor,string $token,Closure $releaseGate):array{
        $p=$this->captureRollbackProjection($actor,$releaseGate,$token);
        return ['status'=>'published','revision'=>$p['revision'],'publication'=>$p['publication'],'closed_circuit_parity_blockers'=>$p['closed_circuit_parity_blockers'],'authority_changed'=>false];
    }
    /** QA seam for roundtrip on an isolated synthetic ROOT, not an export endpoint. */
    public function inspectRollbackProjection(int $actor,Closure $releaseGate):array{
        if(PHP_SAPI!=='cli')throw new LogicException('CLI rollback projection inspection only');
        return $this->captureRollbackProjection($actor,$releaseGate);
    }
    public function stage(int $actor,string $token):array{
        $this->guard($actor,true);$this->schema();$plan=DF_RuntimeImportPlan::capture($this->root,time());
        if(!hash_equals($this->token($actor,$plan['digest']),$token))throw new RuntimeException('Runtime staging approval stale');
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Runtime staging unavailable');
        $committing=false;
        try{
            $this->verifyShadow($plan['rows']['shadow']);
            $actual=[];$empty=true;$same=true;
            foreach(self::TABLES as $group=>[$table,$cols,$pk]){
                $r=$this->rows('SELECT '.implode(',',$cols).' FROM '.$table.' ORDER BY '.implode(',',$pk).' LIMIT '.(count($plan['rows'][$group])+1).' FOR UPDATE');
                $actual[$group]=array_map(static fn($v)=>self::normalize($group,$v),$r);
                $empty=$empty&&!$r;$same=$same&&$actual[$group]===$plan['rows'][$group];
            }
            if(!$empty&&!$same)throw new RuntimeException('Existing staging differs; explicit reconciliation required');
            if($empty){
                foreach(self::TABLES as $group=>[$table,$cols,$pk]){
                    $this->guard($actor,true);
                    $q=$this->pdo->prepare('INSERT INTO '.$table.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')');
                    foreach($plan['rows'][$group] as $v)if(!$q->execute(self::binary($group,$v))||$q->rowCount()!==1)throw new RuntimeException('Runtime staging write failed');
                    $q->closeCursor();
                }
            }
            foreach(self::TABLES as $group=>[$table,$cols,$pk]){
                $r=$this->rows('SELECT '.implode(',',$cols).' FROM '.$table.' ORDER BY '.implode(',',$pk).' LIMIT '.(count($plan['rows'][$group])+1));
                if(array_map(static fn($v)=>self::normalize($group,$v),$r)!==$plan['rows'][$group])throw new RuntimeException('Runtime staging readback differs');
            }
            $this->guard($actor,true);
            if(DF_RuntimeImportPlan::capture($this->root,time())['digest']!==$plan['digest'])throw new RuntimeException('Runtime source changed under fence');
            $counts=array_map('count',$plan['rows']);
            if(!$same){
                $q=$this->query('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)',[$actor,time(),'runtime.sql.stage',json_encode(['counts'=>$counts,'tokens_excluded'=>$plan['tokens_excluded']],JSON_THROW_ON_ERROR)]);
                if($q->rowCount()!==1)throw new RuntimeException('Runtime staging audit failed');$q->closeCursor();
            }
            $this->guard($actor,true);$committing=true;
            if(!$this->pdo->commit())throw new RuntimeException('Runtime staging outcome unknown');
            return ['status'=>$same?'identical':'staged','counts'=>$counts,'authority_changed'=>false];
        }catch(Throwable $e){
            try{if($this->pdo->inTransaction()&&!$this->pdo->rollBack())throw new RuntimeException('Rollback unconfirmed');}catch(Throwable){throw new RuntimeException('Runtime staging outcome unknown');}
            if($committing)throw new RuntimeException('Runtime staging outcome unknown');
            throw $e;
        }
    }
}
