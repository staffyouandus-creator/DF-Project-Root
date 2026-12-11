<?php
declare(strict_types=1);
require_once __DIR__.'/PortalOperationalStateMigration.php';
require_once __DIR__.'/PortalWriterAdmission.php';

/** B2a candidate, deliberately NOT wired to the production runtime.
 * SQL is the sole source for this repository. Null means confirmed absence,
 * never an unavailable database, corrupt payload, lock contention or uncertain commit.
 * Callers must still hold the route/market locks around commercial decisions.
 * No file I/O, no TTL, no implicit fallback, no automatic reconciliation.
 */
final class DF_PortalSqlStateException extends RuntimeException {
    public function __construct(public readonly string $reason) {
        parent::__construct('Operational SQL state: '.$reason);
    }
}
final class DF_PortalSqlStateValue {
    public function __construct(
        public readonly string $key,
        public readonly string $kind,
        public readonly string $payload,
        public readonly int $mtime,
        public readonly int $copiedAt
    ) {}
    public function equals(self $other): bool {
        return $this->key===$other->key && $this->kind===$other->kind
            && $this->payload===$other->payload && $this->mtime===$other->mtime
            && $this->copiedAt===$other->copiedAt;
    }
}
final class DF_PortalSqlOperationalStateRepository {
    private const MAX_BYTES=65536;
    private const KEYWORD='portal-collection-v3-natale.json.keyword';
    private ?PDO $pdo=null;
    private bool $failed=false;
    private bool $active=false;
    /** Factory MUST provide a dedicated nonpersistent, autocommit PDO connection,
     * ERRMODE_EXCEPTION, native prepares; never share with a guard or admin job. */
    public function __construct(private Closure $connect,private ?Closure $afterCommit=null) {}
    private function db(): PDO {
        if($this->failed)throw new DF_PortalSqlStateException('unavailable');
        if($this->pdo===null){
            $this->pdo=($this->connect)();
            if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'
                ||(int)$this->pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION
                ||(bool)$this->pdo->getAttribute(PDO::ATTR_PERSISTENT)
                ||(bool)$this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)
                ||!(bool)$this->pdo->getAttribute(PDO::ATTR_AUTOCOMMIT))throw new DF_PortalSqlStateException('unavailable');
        }
        if($this->pdo->inTransaction())throw new DF_PortalSqlStateException('unavailable');
        return $this->pdo;
    }
    private function query(PDO $pdo,string $sql,array $args): PDOStatement {
        $q=$pdo->prepare($sql);
        if($q===false||!$q->execute($args))throw new DF_PortalSqlStateException('unavailable');
        return $q;
    }
    private function scalar(PDO $pdo,string $sql,array $args): mixed {
        $q=$this->query($pdo,$sql,$args);
        try{return $q->fetchColumn();}finally{$q->closeCursor();}
    }
    private static function kind(string $key): string {
        $kind=DF_PortalOperationalStateMigration::kind($key);
        if($kind===null)throw new DF_PortalSqlStateException('invalid_key');
        return $kind;
    }
    private static function valid(string $key,string $kind,string $raw,int $mtime,int $copiedAt): bool {
        return $mtime>0 && $copiedAt>0 && strlen($raw)<=self::MAX_BYTES
            && DF_PortalOperationalStateMigration::valid($key,$kind,$raw);
    }
    private static function timestamp(mixed $v): int {
        if(!is_int($v)&&(!is_string($v)||!preg_match('/^[0-9]{1,19}$/D',$v)))return 0;
        $n=(int)$v;
        return $n>0 && (string)$n===(string)$v ? $n : 0;
    }
    private function fetch(PDO $pdo,string $key,bool $forUpdate=false): ?DF_PortalSqlStateValue {
        // Bound transferred bytes even for a malformed legacy row.
        $q=$this->query($pdo,'SELECT kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END AS payload,payload_sha256,file_mtime,copied_at FROM df_cache_operational_state WHERE state_key=?'.($forUpdate?' FOR UPDATE':''),[$key]);
        try{$row=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if($row===false)return null;
        $kind=self::kind($key);$raw=$row['payload']??null;$hash=$row['payload_sha256']??null;
        $mtime=self::timestamp($row['file_mtime']??null);$copiedAt=self::timestamp($row['copied_at']??null);
        if(($row['kind']??null)!==$kind||!is_string($raw)||!is_string($hash)||strlen($hash)!==32
            ||!self::valid($key,$kind,$raw,$mtime,$copiedAt)||!hash_equals(hash('sha256',$raw,true),$hash))
            throw new DF_PortalSqlStateException('corrupt');
        return new DF_PortalSqlStateValue($key,$kind,$raw,$mtime,$copiedAt);
    }
    private function poison(): void {$this->failed=true;$this->pdo=null;}
    /** Confirmed absent row => null; all errors throw. No cache of old values. */
    public function read(string $key): ?DF_PortalSqlStateValue {
        self::kind($key);
        if($this->active)throw new DF_PortalSqlStateException('reentrant');
        try{return $this->fetch($this->db(),$key);}
        catch(Throwable $e){$this->poison();throw new DF_PortalSqlStateException($e instanceof DF_PortalSqlStateException?$e->reason:'unavailable');}
    }
    /** Compare under the same per-key namespace as shadow writes, including absent
     * keys. Administrative shadow import shares this namespace but remains
     * excluded from authoritative runtime. No automatic retry if a commit or release cannot be confirmed. */
    private function change(string $key,?DF_PortalSqlStateValue $expected,?DF_PortalSqlStateValue $replacement): ?DF_PortalSqlStateValue {
        self::kind($key);
        if($this->active)throw new DF_PortalSqlStateException('reentrant');
        if($expected!==null&&$expected->key!==$key)throw new DF_PortalSqlStateException('invalid_expected');
        if($replacement===null&&$key!==self::KEYWORD)throw new DF_PortalSqlStateException('invalid_delete');
        if(!DF_PortalWriterAdmission::allowed())throw new DF_PortalSqlStateException('paused');
        $this->active=true;$pdo=null;$held=false;$begun=false;$commitAttempted=false;$error=null;$result=null;
        $lock=DF_PortalOperationalStateMigration::sqlLockName($key);
        try{
            $pdo=$this->db();
            if($pdo->inTransaction())throw new DF_PortalSqlStateException('unavailable');
            $v=$this->scalar($pdo,'SELECT GET_LOCK(?,0)',[$lock]);
            if((string)$v==='0')throw new DF_PortalSqlStateException('busy');
            if((string)$v!=='1')throw new DF_PortalSqlStateException('unavailable');
            $held=true;
            if(!$pdo->beginTransaction())throw new DF_PortalSqlStateException('unavailable');$begun=true;
            $current=$this->fetch($pdo,$key,true);
            if(($current===null)!==($expected===null)||($current!==null&&$expected!==null&&!$current->equals($expected)))
                throw new DF_PortalSqlStateException('conflict');
            if($replacement!==null){
                // Do not turn an older logical timestamp into a new state.
                if($current!==null&&$replacement->mtime<$current->mtime)throw new DF_PortalSqlStateException('conflict');
                $q=$this->query($pdo,'INSERT INTO df_cache_operational_state (state_key,kind,payload,payload_sha256,file_mtime,copied_at) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE kind=VALUES(kind),payload=VALUES(payload),payload_sha256=VALUES(payload_sha256),file_mtime=VALUES(file_mtime),copied_at=VALUES(copied_at)',[$key,$replacement->kind,$replacement->payload,hash('sha256',$replacement->payload,true),$replacement->mtime,$replacement->copiedAt]);$q->closeCursor();
            }elseif($current!==null){
                $q=$this->query($pdo,'DELETE FROM df_cache_operational_state WHERE state_key=?',[$key]);
                try{if($q->rowCount()!==1)throw new DF_PortalSqlStateException('unavailable');}finally{$q->closeCursor();}
            }
            $result=$this->fetch($pdo,$key,true);
            if(($result===null)!==($replacement===null)||($result!==null&&$replacement!==null&&!$result->equals($replacement)))throw new DF_PortalSqlStateException('verification_failed');
            $commitAttempted=true;
            if(!$pdo->commit())throw new DF_PortalSqlStateException('outcome_unknown');
            $begun=false;
            // Commit is confirmed. A replica error is NOT an uncertain SQL
            // commit and must never trigger automatic replay or file fallback.
            if($this->afterCommit!==null){
                try{($this->afterCommit)($key,$result);}catch(Throwable $replica){$error='replica_unconfirmed';}
            }
        }catch(Throwable $e){
            $reason=$commitAttempted?'outcome_unknown':($e instanceof DF_PortalSqlStateException?$e->reason:'unavailable');
            if($begun&&$pdo!==null){try{if($pdo->inTransaction()&&!$pdo->rollBack())$reason='outcome_unknown';}catch(Throwable $ignored){$reason='outcome_unknown';}}
            $error=$reason;
        }finally{
            if($held&&$pdo!==null){try{if((string)$this->scalar($pdo,'SELECT RELEASE_LOCK(?)',[$lock])!=='1')$error='outcome_unknown';}catch(Throwable $e){$error='outcome_unknown';}}
            $this->active=false;
            if($error!==null&&!in_array($error,['busy','conflict'],true))$this->poison();
        }
        if($error!==null)throw new DF_PortalSqlStateException($error);
        return $result;
    }
    /** Expected null is INSERT-if-absent, not an unconditional overwrite.
     * Hold higher-level locks throughout the surrounding business decision. */
    public function compareAndSet(string $key,?DF_PortalSqlStateValue $expected,string $payload,int $mtime,int $now): DF_PortalSqlStateValue {
        $kind=self::kind($key);
        // These rows are file-authoritative shadow copies in R15.2. The CAS
        // candidate may inspect them but must not overwrite the live mirror.
        if(in_array($kind,['budget','diagnostics'],true))throw new DF_PortalSqlStateException('readonly');
        if(!self::valid($key,$kind,$payload,$mtime,$now)||$mtime>$now)throw new DF_PortalSqlStateException('invalid_payload');
        $new=new DF_PortalSqlStateValue($key,$kind,$payload,$mtime,$now);
        $result=$this->change($key,$expected,$new);
        if($result===null)throw new DF_PortalSqlStateException('verification_failed');
        return $result;
    }
    /** Explicit consumption ONLY for Natale. Caller must hold the existing route
     * and market locks across marker decision and upstream attempt. SQL deletion
     * never deletes the legacy file, and is not suitable for shadow mode. */
    public function consumeKeyword(DF_PortalSqlStateValue $expected): void {
        if($expected->key!==self::KEYWORD)throw new DF_PortalSqlStateException('invalid_delete');
        $this->change(self::KEYWORD,$expected,null);
    }
}
