<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
/** Stage-only coordinator for the exact existing ROOT. Reuses the cooperative
 * exclusive writer barrier, authenticated actor callback and existing audit.
 * Does not perform DDL, change any authority, write/delete legacy files,
 * overwrite commercial snapshots, or activate incomplete runtime wiring. */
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
