<?php
declare(strict_types=1);

/** Laboratory candidate: atomic diagnostic batches in the existing operational
 * table. No runtime factory, authority change, DDL, file I/O or automatic retry.
 * Enable only after fencing and retiring the legacy mirror writer.
 */
final class DF_SqlDiagnosticCounter {
    public const KEY='portal-runtime-diagnostics.json';
    private const MAX=1000000000000;
    private const EVENTS=['snapshot_write_ok','snapshot_write_failed','snapshot_write_skipped','snapshot_rejected','snapshot_purge_ok','snapshot_purge_failed','snapshot_purge_skipped','snapshot_read_failed','snapshot_probe_failed','state_copy_ok','state_copy_failed','state_copy_skipped','state_release_failed','guard_acquired','guard_busy','guard_failed','guard_skipped','guard_rejected','guard_released','guard_release_failed','snapshot_write_ok:IT','snapshot_write_ok:DE','snapshot_write_ok:FR','snapshot_write_ok:ES','snapshot_write_ok:UK','snapshot_write_ok:NL','snapshot_write_ok:PL'];
    private bool $poisoned=false;
    public function __construct(private PDO $pdo,private ?Closure $authority=null) {
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new InvalidArgumentException('Dedicated MySQL connection required');
    }
    private static function events(array $events):void {
        foreach($events as $key=>$row)if(!in_array($key,self::EVENTS,true)||!is_array($row)||count($row)!==2||!is_int($row['count']??null)||$row['count']<1||!is_int($row['at']??null)||$row['at']<1)throw new InvalidArgumentException('Invalid diagnostic event');
    }
    public static function merge(?array $old,array $batch,int $now):array {
        if($now<1||!$batch)throw new InvalidArgumentException('Invalid diagnostic batch');
        self::events($batch);
        $data=$old??['schema'=>1,'since'=>$now,'updated'=>$now,'events'=>[]];
        if(count($data)!==4||($data['schema']??null)!==1||!is_int($data['since']??null)||$data['since']<1||!is_int($data['updated']??null)||$data['updated']<$data['since']||!is_array($data['events']??null))throw new RuntimeException('Invalid diagnostic history');
        self::events($data['events']);
        foreach($batch as $key=>$row){
            $prev=$data['events'][$key]??['count'=>0,'at'=>0];
            $data['events'][$key]=['count'=>min(self::MAX,min(self::MAX,$prev['count'])+min(1000000,$row['count'])),'at'=>max($prev['at'],$row['at'])];
        }
        $data['updated']=max($now,$data['updated']);
        return $data;
    }
    private function query(string $sql,array $args):PDOStatement {
        $q=$this->pdo->prepare($sql);$q->execute($args);return $q;
    }
    private function scalar(string $sql,array $args):mixed {
        $q=$this->query($sql,$args);try{return $q->fetchColumn();}finally{$q->closeCursor();}
    }
    /** Existing Admin read contract, without creating or resetting a row. */
    public function read():array {
        if($this->poisoned||$this->pdo->inTransaction())throw new RuntimeException('Diagnostic connection unavailable');
        $q=$this->query('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=32768 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_cache_operational_state WHERE state_key=?',[self::KEY]);
        try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if($row===false)return ['status'=>'unavailable'];
        $raw=$row['payload'];
        if($row['kind']!=='diagnostics'||!is_string($raw)||!is_string($row['payload_sha256'])||!hash_equals(hash('sha256',$raw,true),$row['payload_sha256']))throw new RuntimeException('Invalid diagnostic history');
        $data=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($data)||count($data)!==4||($data['schema']??null)!==1||!is_int($data['since']??null)||$data['since']<1||!is_int($data['updated']??null)||$data['updated']<$data['since']||!is_array($data['events']??null))throw new RuntimeException('Invalid diagnostic history');
        self::events($data['events']);
        return ['status'=>'ready','data'=>$data];
    }
    public function append(array $batch,int $now):array {
        self::merge(null,$batch,$now);
        if($this->poisoned||$this->pdo->inTransaction())throw new RuntimeException('Diagnostic connection unavailable');
        // Same lock as operational shadow writes; never coexist as an active
        // authority with those writers. Caller must perform the external fence.
        $lock='df_os_'.substr(hash('sha256','my_dealfinder:'.self::KEY),0,56);
        $held=false;$begun=false;$commitAttempted=false;$error=null;$result=null;
        try{
            $status=(string)$this->scalar('SELECT GET_LOCK(?,0)',[$lock]);
            if($status==='0')throw new RuntimeException('Diagnostic lock busy');
            if($status!=='1')throw new RuntimeException('Diagnostic lock unavailable');
            $held=true;if(!$this->pdo->beginTransaction())throw new RuntimeException('Diagnostic transaction unavailable');$begun=true;
            $q=$this->query('SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=32768 THEN payload ELSE NULL END AS payload,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=? FOR UPDATE',[self::KEY]);
            try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
            if($this->authority!==null&&(($this->authority)()!==true||$row===false))throw new RuntimeException('Diagnostic authority or imported row unavailable');
            $old=null;$mtime=$now;
            if($row!==false){
                $raw=$row['payload'];
                if($row['kind']!=='diagnostics'||!is_string($raw)||!is_string($row['payload_sha256'])||!hash_equals(hash('sha256',$raw,true),$row['payload_sha256'])||(int)$row['file_mtime']<1||(int)$row['copied_at']<1)throw new RuntimeException('Invalid diagnostic history');
                $old=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
                if(!is_array($old))throw new RuntimeException('Invalid diagnostic history');
                $mtime=max($now,(int)$row['file_mtime']);
            }
            $result=self::merge($old,$batch,$now);
            $raw=json_encode($result,JSON_THROW_ON_ERROR);
            $hash=hash('sha256',$raw,true);
            $this->query('INSERT INTO df_cache_operational_state(state_key,kind,payload,payload_sha256,file_mtime,copied_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),payload_sha256=VALUES(payload_sha256),file_mtime=VALUES(file_mtime),copied_at=VALUES(copied_at)',[self::KEY,'diagnostics',$raw,$hash,$mtime,max($mtime,$now)])->closeCursor();
            $readback=$this->scalar('SELECT payload FROM df_cache_operational_state WHERE state_key=?',[self::KEY]);
            if($readback!==$raw)throw new RuntimeException('Diagnostic readback failed');
            $commitAttempted=true;if(!$this->pdo->commit())throw new RuntimeException('Diagnostic outcome unknown');$begun=false;
        }catch(Throwable $e){
            $error=$commitAttempted?'Diagnostic outcome unknown':($e instanceof RuntimeException&&$e->getMessage()==='Diagnostic lock busy'?'Diagnostic lock busy':'Diagnostic write refused');
            if($begun){try{if($this->pdo->inTransaction()&&!$this->pdo->rollBack())$error='Diagnostic outcome unknown';}catch(Throwable){$error='Diagnostic outcome unknown';}}
        }finally{
            if($held){try{if((string)$this->scalar('SELECT RELEASE_LOCK(?)',[$lock])!=='1')$error='Diagnostic outcome unknown';}catch(Throwable){$error='Diagnostic outcome unknown';}}
        }
        if($error!==null){if($error!=='Diagnostic lock busy')$this->poisoned=true;throw new RuntimeException($error);}
        return $result;
    }
}
