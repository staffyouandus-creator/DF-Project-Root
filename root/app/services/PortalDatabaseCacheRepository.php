<?php
declare(strict_types=1);
require_once __DIR__.'/PortalCacheRepository.php';
require_once __DIR__.'/PortalWriterAdmission.php';
/** SQL snapshot storage. Writers hold the established marketplace lock.
 * Expiry purges are bounded and indexed; timestamp guards preserve newer rows. */
final class DF_PortalDatabaseCacheRepository implements DF_PortalCacheRepository {
    public function __construct(private PDO $pdo) {}
    private function query(string $sql,array $args=[]): PDOStatement {
        $q=$this->pdo->prepare($sql);if(!$q||!$q->execute($args))throw new RuntimeException('Cache database non disponibile');return $q;
    }
    public function read(string $key,int $now): ?DF_PortalCacheSnapshot {
        if(DF_PortalCacheSnapshot::identity($key)===null||$now<=0)return null;
        $r=$this->query('SELECT kind,market,fetched_at,expires_at,payload,HEX(payload_sha256) AS checksum FROM df_cache_snapshots WHERE cache_key=? AND expires_at>=? AND fetched_at<=? AND OCTET_LENGTH(payload)<=4194304',[$key,$now,$now])->fetch(PDO::FETCH_ASSOC);
        if(!is_array($r)||!is_string($r['payload']??null)||!is_string($r['checksum']??null))return null;
        $s=DF_PortalCacheSnapshot::parse($key,$r['payload'],$now);
        if($s===null||$s->kind!==$r['kind']||$s->market!==$r['market']||$s->fetchedAt!==(int)$r['fetched_at']||$s->expiresAt()!==(int)$r['expires_at']||!hash_equals(strtoupper(bin2hex($s->checksum())),$r['checksum']))return null;
        return $s;
    }
    /** Isolated staging observation: distinguish absent, expired and corrupt.
     * Preserve generation metadata even for expired rows; bounded payload read.
     * Legacy read() and its existing miss semantics are intentionally unchanged. */
    public function observeFixture(string $key,int $now): ?DF_PortalCacheSnapshot {
        if(PHP_SAPI!=='cli')throw new InvalidArgumentException('Invalid fixture snapshot identity');
        return $this->observe($key,$now);
    }
    /** Strict generation observation for the selected SQL runtime. */
    public function observe(string $key,int $now): ?DF_PortalCacheSnapshot {
        if(DF_PortalCacheSnapshot::identity($key)===null||$now<=0)throw new InvalidArgumentException('Invalid snapshot identity');
        if($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||
            (int)$this->pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||
            !(bool)$this->pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||(bool)$this->pdo->getAttribute(PDO::ATTR_PERSISTENT)||
            (bool)$this->pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$this->pdo->inTransaction())throw new RuntimeException('Snapshot fixture connection unavailable');
        $q=$this->query('SELECT kind,market,fetched_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=4194304 THEN payload ELSE NULL END AS payload,HEX(payload_sha256) AS checksum FROM df_cache_snapshots WHERE cache_key=?',[$key]);
        try{$r=$q->fetch(PDO::FETCH_ASSOC);}finally{if(!$q->closeCursor())throw new RuntimeException('Snapshot read unconfirmed');}
        if($r===false)return null;
        if(!is_array($r)||!is_string($r['payload']??null)||!is_string($r['checksum']??null))throw new UnexpectedValueException('Snapshot corrupt');
        $at=filter_var($r['fetched_at']??null,FILTER_VALIDATE_INT);$expires=filter_var($r['expires_at']??null,FILTER_VALIDATE_INT);
        if($at===false||$at<=0||$at>$now||$expires===false)throw new UnexpectedValueException('Snapshot corrupt');
        // Parse at its own generation to validate expired rows without renewing them.
        $s=DF_PortalCacheSnapshot::parse($key,$r['payload'],$at);
        if($s===null||$s->kind!==($r['kind']??null)||$s->market!==($r['market']??null)||$s->fetchedAt!==$at||$s->expiresAt()!==$expires||
            !hash_equals(strtoupper(bin2hex($s->checksum())),$r['checksum']))throw new UnexpectedValueException('Snapshot corrupt');
        return $s;
    }
    /** Newer generation wins; an equal timestamp never overwrites an existing row. */
    public function put(DF_PortalCacheSnapshot $snapshot,int $now): void {
        DF_PortalWriterAdmission::assertAllowed();
        $s=DF_PortalCacheSnapshot::parse($snapshot->key,$snapshot->payload,$now);if($s===null)throw new InvalidArgumentException('Snapshot non valido o scaduto');
        // MySQL 8.0.19+ row alias. fetched_at is assigned last, so every guard
        // compares against the previous generation. No REPLACE/delete or timestamp renewal.
        $this->query('INSERT INTO df_cache_snapshots (cache_key,kind,market,fetched_at,expires_at,payload,payload_sha256) VALUES (?,?,?,?,?,?,UNHEX(?)) AS incoming ON DUPLICATE KEY UPDATE kind=IF(incoming.fetched_at>df_cache_snapshots.fetched_at,incoming.kind,df_cache_snapshots.kind),market=IF(incoming.fetched_at>df_cache_snapshots.fetched_at,incoming.market,df_cache_snapshots.market),expires_at=IF(incoming.fetched_at>df_cache_snapshots.fetched_at,incoming.expires_at,df_cache_snapshots.expires_at),payload=IF(incoming.fetched_at>df_cache_snapshots.fetched_at,incoming.payload,df_cache_snapshots.payload),payload_sha256=IF(incoming.fetched_at>df_cache_snapshots.fetched_at,incoming.payload_sha256,df_cache_snapshots.payload_sha256),fetched_at=GREATEST(incoming.fetched_at,df_cache_snapshots.fetched_at)',[$s->key,$s->kind,$s->market,$s->fetchedAt,$s->expiresAt(),$s->payload,bin2hex($s->checksum())]);
    }
    public function purgeExpired(int $now,int $limit=100): int {
        DF_PortalWriterAdmission::assertAllowed();
        if($now<=0||$limit<1||$limit>100)throw new InvalidArgumentException('Limite manutenzione non valido');
        return $this->query('DELETE FROM df_cache_snapshots WHERE expires_at < ? ORDER BY expires_at,cache_key LIMIT '.$limit,[$now])->rowCount();
    }
}
