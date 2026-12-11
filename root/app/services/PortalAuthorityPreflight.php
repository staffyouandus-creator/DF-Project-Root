<?php
declare(strict_types=1);
require_once __DIR__.'/PortalWriterBarrier.php';
require_once __DIR__.'/PortalAuthorityMode.php';
require_once __DIR__.'/PortalOperationalStateMigration.php';
require_once __DIR__.'/PortalCacheSchema.php';
require_once __DIR__.'/PortalCacheRepository.php';

/** Necessary cutover evidence, never authority selection. The caller must retain
 * the exclusive cooperative writer lease. Compare both directions, including
 * SQL-only fresh snapshots. No writes, no automatic repair, no upstream calls.
 * A complete observation is not proof of exclusion of external/hosting writers. */
final class DF_PortalAuthorityPreflight {
    private const MAX_ENTRIES=10000;
    private const MAX_SNAPSHOTS=1000;
    private const MAX_BYTES=33554432;
    private const MAX_SECONDS=5.0;
    private static function assertBudget(float $start,int $bytes,int $entries):void {
        if($entries>self::MAX_ENTRIES||$bytes>self::MAX_BYTES||microtime(true)-$start>self::MAX_SECONDS)throw new LengthException('Transition observation limit');
    }
    private static function stamp(mixed $v):int {
        if(!is_int($v)&&(!is_string($v)||!preg_match('/^[0-9]{1,19}$/D',$v)))throw new RuntimeException('Invalid snapshot metadata');
        $i=(int)$v;if($i<=0||(string)$i!==(string)$v)throw new RuntimeException('Invalid snapshot metadata');return $i;
    }
    private static function stableFile(string $p):string {
        clearstatcache(true,$p);$a=@lstat($p);
        if(!is_array($a)||($a['mode']&0170000)!==0100000||$a['nlink']!==1||$a['size']<=0||$a['size']>DF_PortalCacheSnapshot::MAX_BYTES)throw new RuntimeException('Invalid snapshot file');
        $f=@fopen($p,'rb');if(!$f)throw new RuntimeException('Snapshot unavailable');
        try{
            $b=fstat($f);$raw=stream_get_contents($f,$a['size']+1);$c=fstat($f);clearstatcache(true,$p);$d=@lstat($p);
            if(!is_string($raw)||strlen($raw)!==$a['size']||!is_array($b)||!is_array($c)||!is_array($d))throw new RuntimeException('Snapshot changed');
            foreach(['dev','ino','size','mtime','ctime','nlink'] as $k)if($a[$k]!==$b[$k]||$a[$k]!==$c[$k]||$a[$k]!==$d[$k])throw new RuntimeException('Snapshot changed');
            return $raw;
        }finally{fclose($f);}
    }
    /** Distinguish legitimately expired rows/files from invalid/corrupt entries.
     * Parse at the original generation, never renew the commercial TTL. */
    private static function parse(string $key,string $raw,int $now):DF_PortalCacheSnapshot {
        $d=json_decode($raw,true,128,JSON_THROW_ON_ERROR);$at=$d['fetched_at']??null;
        if(!is_int($at)||$at<=0||$at>$now)throw new RuntimeException('Invalid snapshot generation');
        $v=DF_PortalCacheSnapshot::parse($key,$raw,$at);
        if($v===null)throw new RuntimeException('Invalid snapshot envelope');return $v;
    }
    /** Bounded keyset pages on the verified VARBINARY primary keys. Do not
     * change PDO connection attributes: some shared hosts refuse this. Each
     * result is at most 8 MiB (snapshots) or 4 MiB (states) plus metadata.
     * All cursors close before yielding; caller holds exclusive writer lease
     * and enforces the full-scan row/byte budget. Not an atomic DB snapshot
     * against external writers; those must be suspended separately. */
    public static function boundedRows(PDO $pdo,string $root,string $scope): Generator {
        [$table,$key,$columns,$page,$cap]=match($scope){
            'snapshots'=>['df_cache_snapshots','cache_key','cache_key,kind,market,fetched_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=4194304 THEN payload ELSE NULL END AS payload,payload_sha256',2,self::MAX_SNAPSHOTS],
            'states'=>['df_cache_operational_state','state_key','state_key,kind,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END AS payload,payload_sha256,file_mtime,copied_at',64,10000],
            default=>throw new InvalidArgumentException('Invalid observation scope')
        };
        $last=null;$count=0;
        do {
            DF_PortalWriterBarrier::assertExclusive($root);
            $q=$pdo->prepare('SELECT '.$columns.' FROM '.$table.($last===null?'':' WHERE '.$key.' > ?').' ORDER BY '.$key.' LIMIT '.$page);
            if(!$q)throw new RuntimeException('Observation query unavailable');
            try {
                if(!$q->execute($last===null?[]:[$last]))throw new RuntimeException('Observation query failed');
                $rows=$q->fetchAll(PDO::FETCH_ASSOC);
            } finally {if(!$q->closeCursor())throw new RuntimeException('Observation cursor not closed');}
            if(count($rows)>$page)throw new RuntimeException('Observation page limit');
            foreach($rows as $row){
                $k=$row[$key]??null;
                if(!is_string($k)||strlen($k)>255||($last!==null&&strcmp($k,$last)<=0))throw new RuntimeException('Observation key order invalid');
                if(++$count>$cap)throw new LengthException('Observation row limit');
                $last=$k;yield $row;
            }
            $size=count($rows);unset($rows,$row);
        }while($size===$page);
        DF_PortalWriterBarrier::assertExclusive($root);
    }
    /** No raw payload, cache key, or filesystem path in the returned report. */
    public static function snapshots(PDO $pdo,string $root,int $now):array {
        DF_PortalWriterBarrier::assertExclusive($root);
        $r=['state'=>'complete','file_fresh'=>0,'sql_fresh'=>0,'identical'=>0,'file_only'=>0,'sql_only'=>0,'different'=>0,'expired_file'=>0,'expired_sql'=>0,'invalid_file'=>0,'invalid_sql'=>0,'bytes'=>0,'ready'=>false,'phase'=>'source','failure'=>'none','sqlstate'=>null,'entries'=>0,'elapsed_ms'=>0];
        $dir=realpath($root.'/app/cache');$start=microtime(true);$n=0;$f=[];$s=[];
        try {
            if($dir===false||is_link($root.'/app/cache')||$now<=0||$pdo->inTransaction()||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION)throw new RuntimeException('Transition source unavailable');
            $r['phase']='schema';
            if(DF_PortalCacheSchema::inspect($pdo)['state']!=='ready')throw new RuntimeException('Snapshot schema unavailable');
            $r['phase']='file_scan';
            foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $entry){
                self::assertBudget($start,$r['bytes'],++$n);$key=$entry->getFilename();if(DF_PortalCacheSnapshot::identity($key)===null)continue;
                if(count($f)+$r['expired_file']+$r['invalid_file']>=self::MAX_SNAPSHOTS)throw new LengthException('Snapshot count limit');
                try{$raw=self::stableFile($dir.'/'.$key);$r['bytes']+=strlen($raw);$v=self::parse($key,$raw,$now);if($v->expiresAt()<$now){$r['expired_file']++;continue;}$f[$key]=[$v->fetchedAt,hash('sha256',$raw)];$r['file_fresh']++;}
                catch(Throwable $e){$r['invalid_file']++;}
            }
            $r['phase']='sql_scan';
            foreach(self::boundedRows($pdo,$root,'snapshots') as $row){
                self::assertBudget($start,$r['bytes'],++$n);
                if(count($s)+$r['expired_sql']+$r['invalid_sql']>=self::MAX_SNAPSHOTS)throw new LengthException('Snapshot count limit');
                try{
                    $key=$row['cache_key'];$raw=$row['payload'];if(!is_string($key)||!is_string($raw))throw new RuntimeException('Invalid SQL snapshot');
                    $r['bytes']+=strlen($raw);$v=self::parse($key,$raw,$now);
                    if($v->kind!==$row['kind']||$v->market!==$row['market']||$v->fetchedAt!==self::stamp($row['fetched_at'])||$v->expiresAt()!==self::stamp($row['expires_at'])||!is_string($row['payload_sha256'])||!hash_equals($v->checksum(),$row['payload_sha256']))throw new RuntimeException('Invalid SQL snapshot');
                    if($v->expiresAt()<$now){$r['expired_sql']++;continue;}
                    $s[$key]=[$v->fetchedAt,hash('sha256',$raw)];$r['sql_fresh']++;
                }catch(Throwable $e){$r['invalid_sql']++;}
            }
            $r['phase']='comparison';
            self::assertBudget($start,$r['bytes'],$n);
            foreach($f as $key=>$v){if(!isset($s[$key]))$r['file_only']++;elseif($v===$s[$key])$r['identical']++;else $r['different']++;unset($s[$key]);}
            $r['sql_only']=count($s);
            $r['phase']='lease_check';
            DF_PortalWriterBarrier::assertExclusive($root);
            $r['ready']=$r['file_fresh']===$r['identical']&&$r['sql_fresh']===$r['identical']&&$r['invalid_file']===0&&$r['invalid_sql']===0;
            $r['phase']='complete';
        }catch(LengthException $e){$r['state']='partial';$r['failure']='limit';}catch(Throwable $e){$r['state']='error';$r['failure']=$e instanceof PDOException?'pdo':($e instanceof TypeError?'type':'runtime');if($e instanceof PDOException&&preg_match('/^[A-Z0-9]{5}$/D',(string)$e->getCode()))$r['sqlstate']=(string)$e->getCode();}
        finally{$r['entries']=$n;$r['elapsed_ms']=(int)round((microtime(true)-$start)*1000);}
        return $r;
    }
    /** Payload and integrity parity; never use to authorize legacy -> SQL. */
    public static function replicaGate(array $r):bool {
        $n=$r['difference_reasons']['mtime_only']??null;
        if(!is_int($n)||$n<0||($r['different']??null)!==$n||!is_int($r['identical']??null))return false;
        foreach(['sql_integrity','kind','payload'] as $k)if(($r['difference_reasons'][$k]??null)!==0)return false;
        $r['identical']+=$n;$r['different']=0;
        return DF_PortalOperationalStateMigration::dataGate($r);
    }
    public static function inspect(PDO $pdo,string $root,int $now):array {
        DF_PortalWriterBarrier::assertExclusive($root);
        $r=['ready'=>false,'scope'=>'cooperative_only','operational_scope'=>'commercial','operational'=>null,'snapshots'=>null];
        if($pdo->inTransaction()||DF_PortalOperationalStateMigration::schema($pdo)['state']!=='ready')return $r;
        $canonical=realpath($root);if($canonical===false)return $r;
        $r['operational']=DF_PortalOperationalStateMigration::compare($pdo,$canonical.'/app/cache',true);
        DF_PortalWriterBarrier::assertExclusive($root);
        $r['snapshots']=self::snapshots($pdo,$canonical,$now);
        DF_PortalWriterBarrier::assertExclusive($root);
        // Physical modification time is metadata, not the commercial timestamp.
        // Only while SQL is already authoritative may pure mtime mismatches
        // qualify as replica parity. Legacy activation remains strictly exact.
        $mode=DF_PortalAuthorityMode::read($canonical);
        $r['operational']['timestamp_policy']=$mode==='mysql'?'logical':'physical';
        $r['operational']['replica_gate']=self::replicaGate($r['operational']);
        $gate=$mode==='mysql'?$r['operational']['replica_gate']:($mode==='legacy'&&DF_PortalOperationalStateMigration::dataGate($r['operational']));
        $r['ready']=$gate&&$r['snapshots']['ready']===true;
        return $r;
    }
}
