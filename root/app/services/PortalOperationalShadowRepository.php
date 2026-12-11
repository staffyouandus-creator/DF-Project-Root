<?php
declare(strict_types=1);
require_once __DIR__.'/PortalOperationalStateMigration.php';
/** Shadow only. Never returns an SQL payload to commercial callers. */
final class DF_PortalOperationalShadowRepository {
    private ?PDO $pdo=null;
    private bool $failed=false;
    public function __construct(private Closure $connect) {}
    private static function query(PDO $pdo,string $sql,array $args): PDOStatement {
        $q=$pdo->prepare($sql);
        if($q===false||!$q->execute($args))throw new RuntimeException('Shadow query failed');
        return $q;
    }
    private static function scalar(PDO $pdo,string $sql,array $args): mixed {
        $q=self::query($pdo,$sql,$args);
        try{return $q->fetchColumn();}finally{$q->closeCursor();}
    }
    private static function same(array $a,array $b): bool {
        return $a['kind']===$b['kind']&&$a['mtime']===$b['mtime']&&$a['raw']===$b['raw']&&hash_equals($a['hash'],$b['hash']);
    }
    /** Typed results; contention or a moving source is not a permanent DB error.
     * Writer-owned locks, where present, stay with the caller. A second source
     * read detects changes during copying, but cannot prove cross-store atomicity. */
    public function sync(string $dir,string $key): string {
        if(!DF_PortalWriterAdmission::allowed())return 'paused';
        if(DF_PortalOperationalStateMigration::kind($key)===null)return 'invalid_key';
        if($this->failed)return 'unavailable';
        $lock=DF_PortalOperationalStateMigration::sqlLockName($key);
        $pdo=null;$held=false;$result='unavailable';
        try{
            $pdo=$this->pdo??=($this->connect)();
            if($pdo->inTransaction())throw new RuntimeException('Shadow transaction not allowed');
            $v=self::scalar($pdo,'SELECT GET_LOCK(?,0)',[$lock]);
            if((string)$v==='0')return 'busy';
            if((string)$v!=='1')throw new RuntimeException('Shadow lock unavailable');
            $held=true;
            $result=self::copyLocked($pdo,$dir,$key,false)['state'];
        }catch(Throwable $e){$this->failed=true;$result='unavailable';}
        finally{
            if($held&&$pdo!==null){
                try{if((string)self::scalar($pdo,'SELECT RELEASE_LOCK(?)',[$lock])!=='1')throw new RuntimeException('Shadow release unconfirmed');}
                catch(Throwable $e){$this->failed=true;$result='release_unconfirmed';}
            }
            if($this->failed)$this->pdo=null;
        }
        return $result;
    }
    /** Shared copy primitive. Caller owns the canonical per-key SQL lock.
     * Administrative batches keep it until commit or rollback. The source remains
     * the filesystem; a concurrent file change can still require reconciliation. */
    private static function copyLocked(PDO $pdo,string $dir,string $key,bool $skipIdentical): array {
        $f=DF_PortalOperationalStateMigration::read($dir,$key);
        if($f===null)return ['state'=>'source_unconfirmed','bytes'=>0];
        $read=static function()use($pdo,$key,$skipIdentical): mixed {
            $q=self::query($pdo,'SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END AS payload,payload_sha256,file_mtime FROM df_cache_operational_state WHERE state_key=?'.($skipIdentical?' FOR UPDATE':''),[$key]);
            try{return $q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        };
        $matches=static fn($row):bool=>is_array($row)&&($row['kind']??null)===$f['kind']&&($row['payload']??null)===$f['raw']&&is_string($row['payload_sha256']??null)&&hash_equals($f['hash'],$row['payload_sha256'])&&(int)($row['file_mtime']??0)===$f['mtime'];
        $identical=$skipIdentical&&$matches($read());
        if(!$identical){
            $q=self::query($pdo,'INSERT INTO df_cache_operational_state (state_key,kind,payload,payload_sha256,file_mtime,copied_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE kind=VALUES(kind),payload=VALUES(payload),payload_sha256=VALUES(payload_sha256),file_mtime=VALUES(file_mtime),copied_at=VALUES(copied_at)',[$key,$f['kind'],$f['raw'],$f['hash'],$f['mtime'],time()]);$q->closeCursor();
            if(!$matches($read()))throw new RuntimeException('Shadow verification failed');
        }
        $after=DF_PortalOperationalStateMigration::read($dir,$key);
        return ['state'=>$after!==null&&self::same($f,$after)?($identical?'identical':'confirmed'):'source_changed','bytes'=>strlen($f['raw'])];
    }
    /** Bounded admin import, called inside the existing seven-market lock scope.
     * No deletion. On contention the whole batch rolls back and the caller's cursor
     * remains unchanged. Audit and copies commit together. Do not use for cutover. */
    public static function importBatch(PDO $pdo,string $dir,array $keys,int $actor,string $cursor): array {
        DF_PortalWriterAdmission::assertAllowed();
        if($actor<1||$pdo->inTransaction()||count($keys)>10000||($cursor!==''&&DF_PortalOperationalStateMigration::kind($cursor)===null))throw new RuntimeException('Invalid shadow batch');
        $previous='';
        foreach($keys as $key){
            if(!is_string($key)||DF_PortalOperationalStateMigration::kind($key)===null||str_starts_with($key,'search:')||$key==='portal-runtime-diagnostics.json'||strcmp($key,$previous)<=0)throw new RuntimeException('Invalid shadow inventory');
            $previous=$key;
        }
        $r=['state'=>'complete','cursor'=>'','examined'=>0,'copied'=>0,'identical'=>0,'skipped'=>0,'total'=>count($keys),'remaining'=>0];
        $r['remaining']=count(array_filter($keys,static fn($k)=>strcmp($k,$cursor)>0));
        $start=microtime(true);$bytes=0;$locks=[];$busy=false;$error=null;
        if(!$pdo->beginTransaction())throw new RuntimeException('Transaction unavailable');
        try{
            foreach($keys as $key){
                if(strcmp($key,$cursor)<=0)continue;
                if($r['examined']>=DF_PortalOperationalStateMigration::BATCH||microtime(true)-$start>2||$bytes>4194304-65536){$r['state']='partial';break;}
                $lock=DF_PortalOperationalStateMigration::sqlLockName($key);
                $v=self::scalar($pdo,'SELECT GET_LOCK(?,0)',[$lock]);
                if((string)$v==='0'){$busy=true;break;}
                if((string)$v!=='1')throw new RuntimeException('Shadow lock unavailable');
                $locks[]=$lock;
                $copy=self::copyLocked($pdo,$dir,$key,true);
                $bytes+=$copy['bytes'];
                if($copy['state']==='source_changed')throw new RuntimeException('Source changed during shadow batch');
                $r['examined']++;$r['cursor']=$key;
                if($copy['state']==='confirmed')$r['copied']++;
                elseif($copy['state']==='identical')$r['identical']++;
                elseif($copy['state']==='source_unconfirmed')$r['skipped']++;
                else throw new RuntimeException('Unexpected shadow result');
            }
            if($busy){if(!$pdo->rollBack())throw new RuntimeException('Rollback unconfirmed');}
            else{
                $r['remaining']-=$r['examined'];
                if($r['state']==='complete')$r['cursor']='';
                if($r['state']==='partial'&&$r['examined']===0)throw new RuntimeException('Batch did not advance');
                if($r['copied']>0){
                    $q=self::query($pdo,'INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)',[$actor,time(),'cache.state.import',json_encode(['copied'=>$r['copied']],JSON_THROW_ON_ERROR)]);
                    try{if($q->rowCount()!==1)throw new RuntimeException('Audit unavailable');}finally{$q->closeCursor();}
                }
                if(!$pdo->commit())throw new RuntimeException('Commit unconfirmed');
            }
        }catch(Throwable $e){
            $error=$e;
            if($pdo->inTransaction())try{if(!$pdo->rollBack())throw new RuntimeException('Rollback unconfirmed');}catch(Throwable $rollback){$error=$rollback;}
        }finally{
            foreach(array_reverse($locks) as $lock){
                try{if((string)self::scalar($pdo,'SELECT RELEASE_LOCK(?)',[$lock])!=='1')throw new RuntimeException('Shadow release unconfirmed');}
                catch(Throwable $release){$error=$release;}
            }
        }
        if($error!==null)throw $error;
        return $busy?['state'=>'busy']:$r;
    }
}
