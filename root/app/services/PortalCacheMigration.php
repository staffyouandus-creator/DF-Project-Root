<?php
declare(strict_types=1);
require_once __DIR__.'/PortalCacheInventory.php';
require_once __DIR__.'/PortalCacheSchema.php';
require_once __DIR__.'/PortalFileCacheRepository.php';
require_once __DIR__.'/PortalDatabaseCacheRepository.php';
require_once __DIR__.'/PortalWriterAdmission.php';
/** Legacy snapshot import and bounded, read-only comparison for cutover.
 * Import caller authenticates administrator and holds the shared auth advisory lock. */
final class DF_PortalCacheMigration {
    public const BATCH=20;
    private const MAX_ENTRIES=10000;
    private const BYTE_BUDGET=16777216;
    /** Bounded expiry purge, separate from auth transaction; no action if schema absent. */
    public static function purgeOnLogin(PDO $pdo): int {
        DF_PortalWriterAdmission::assertAllowed();
        if($pdo->inTransaction()||DF_PortalCacheSchema::inspect($pdo)['state']!=='ready')return 0;
        return (new DF_PortalDatabaseCacheRepository($pdo))->purgeExpired(time(),100);
    }
    /** Diagnostic only: a bounded comparison, not a simultaneous image of active writers.
     * Compare again with writers stopped before cutover. No API calls or writes. */
    public static function compare(PDO $pdo,string $dir,int $now): array {
        $r=['state'=>'unavailable','examined'=>0,'fresh'=>0,'identical'=>0,'missing'=>0,'different'=>0,'newer'=>0,'skipped'=>0];
        if(is_link($dir)||!is_dir($dir)||!is_readable($dir))return $r;
        $file=new DF_PortalFileCacheRepository($dir);$db=new DF_PortalDatabaseCacheRepository($pdo);$started=microtime(true);$bytes=0;$entries=0;$r['state']='complete';
        try{
            foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $entry){
                if(++$entries>self::MAX_ENTRIES||microtime(true)-$started>2){$r['state']='partial';break;}
                $key=$entry->getFilename();if(DF_PortalCacheSnapshot::identity($key)===null)continue;
                if($r['examined']>=1000||$r['fresh']>=200||$bytes+DF_PortalCacheSnapshot::MAX_BYTES>self::BYTE_BUDGET){$r['state']='partial';break;}
                $r['examined']++;$st=@lstat($dir.'/'.$key);
                if(is_array($st)&&($st['mode']&0170000)===0100000&&$st['size']>0&&$st['size']<=DF_PortalCacheSnapshot::MAX_BYTES)$bytes+=(int)$st['size'];
                $s=$file->read($key,$now);if($s===null){$r['skipped']++;continue;}
                $r['fresh']++;$d=$db->read($key,$now);
                if($d===null)$r['missing']++;
                elseif($d->fetchedAt===$s->fetchedAt&&$d->payload===$s->payload)$r['identical']++;
                elseif($d->fetchedAt>$s->fetchedAt)$r['newer']++;
                else $r['different']++;
            }
        }catch(Throwable $e){$r['state']='error';}
        return $r;
    }
    public static function run(PDO $pdo,string $dir,int $actor,string $cursor=''): array {
        DF_PortalWriterAdmission::assertAllowed();
        if($actor<1||$pdo->inTransaction()||($cursor!==''&&DF_PortalCacheSnapshot::identity($cursor)===null))throw new InvalidArgumentException('Migrazione non valida');
        if(DF_PortalCacheSchema::inspect($pdo)['state']!=='ready')throw new RuntimeException('Schema cache non pronto');
        if($pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='df_users_audit_log' AND TABLE_TYPE='BASE TABLE'")->fetchColumn()!=='InnoDB')throw new RuntimeException('Registro non transazionale');
        $result=DF_PortalCacheInventory::withMarketLocks($dir,static function()use($pdo,$dir,$actor,$cursor):array{
            $r=['state'=>'complete','cursor'=>'','examined'=>0,'copied'=>0,'identical'=>0,'skipped'=>0,'newer'=>0,'purged'=>0];
            $started=microtime(true);$keys=[];$count=0;
            foreach(new FilesystemIterator($dir,FilesystemIterator::SKIP_DOTS) as $entry){
                if(++$count>self::MAX_ENTRIES||microtime(true)-$started>2)throw new RuntimeException('Inventario troppo esteso');
                $key=$entry->getFilename();if(DF_PortalCacheSnapshot::identity($key)!==null&&strcmp($key,$cursor)>0)$keys[]=$key;
            }
            sort($keys,SORT_STRING);
            $file=new DF_PortalFileCacheRepository($dir);$db=new DF_PortalDatabaseCacheRepository($pdo);$bytes=0;
            if(!$pdo->beginTransaction())throw new RuntimeException('Transazione non disponibile');
            try{
                $r['purged']=$db->purgeExpired(time(),100);
                foreach($keys as $key){
                    // Reserve worst-case read size before entering another iteration.
                    if($r['examined']>=self::BATCH||$bytes+DF_PortalCacheSnapshot::MAX_BYTES>self::BYTE_BUDGET||microtime(true)-$started>2){$r['state']='partial';break;}
                    $now=time();$path=$dir.'/'.$key;clearstatcache(true,$path);$st=@lstat($path);
                    // Account for invalid or expired payloads too, not just valid copies.
                    if(is_array($st)&&($st['mode']&0170000)===0100000&&$st['size']>0&&$st['size']<=DF_PortalCacheSnapshot::MAX_BYTES)$bytes+=(int)$st['size'];
                    $s=$file->read($key,$now);$r['examined']++;$r['cursor']=$key;
                    if($s===null){$r['skipped']++;continue;}
                    $old=$db->read($key,$now);
                    if($old!==null&&$old->fetchedAt>$s->fetchedAt){$r['newer']++;continue;}
                    if($old!==null&&$old->payload===$s->payload){$r['identical']++;continue;}
                    // Equal timestamp but distinct bytes: never overwrite silently. Upsert guard
                    // plus read-back catches this case as well as schema/binding errors.
                    $db->put($s,$now);
                    $copy=$db->read($key,$now);
                    if($copy===null||$copy->fetchedAt!==$s->fetchedAt||$copy->payload!==$s->payload||!hash_equals($s->checksum(),$copy->checksum()))throw new RuntimeException('Verifica copia fallita');
                    $r['copied']++;
                }
                if($r['state']==='complete')$r['cursor']='';
                if($r['state']==='partial'&&$r['examined']===0)throw new RuntimeException('Budget scansione esaurito');
                if($r['copied']+$r['purged']>0){
                    $q=$pdo->prepare('INSERT INTO df_users_audit_log (user_id,event_at,event_type,details_json) VALUES (?,?,?,?)');
                    if(!$q||!$q->execute([$actor,time(),'cache.snapshot.import',json_encode(['copied'=>$r['copied'],'purged'=>$r['purged']],JSON_THROW_ON_ERROR)])||$q->rowCount()!==1)throw new RuntimeException('Audit non disponibile');
                }
                if(!$pdo->commit())throw new RuntimeException('Commit non confermato');
                return $r;
            }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
        });
        return $result??['state'=>'busy'];
    }
}
