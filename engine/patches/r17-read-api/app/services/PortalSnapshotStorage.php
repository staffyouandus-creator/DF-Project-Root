<?php
declare(strict_types=1);
require_once __DIR__.'/PortalOfferPolicy.php';
require_once __DIR__.'/PortalRuntimeDiagnostics.php';
require_once __DIR__.'/PortalDatabaseCacheRepository.php';
require_once __DIR__.'/PortalWriterAdmission.php';
require_once __DIR__.'/PortalAuthorityMode.php';
require_once __DIR__.'/PortalSqlFileReplica.php';

/** Snapshot cutover only. No routing of retry, gate, fair rotation or locks.
 * All production writers remain serialized by the existing marketplace lock.
 * Configuration is request-local; change it only with writers quiesced. */
final class DF_PortalSnapshotStorage {
    private ?DF_PortalDatabaseCacheRepository $db=null;
    private bool $failed=false;
    public function __construct(private string $dir,private string $mode,private Closure $connect) {}
    public static function instance(): self {
        static $instance=null;
        if($instance===null){
            $mode=df_portal_refresh_settings()['snapshot_storage']??DF_ConfigRegistry::load('portal')['snapshot_storage']??'file';
            $authority=DF_PortalAuthorityMode::current();if($authority==='mysql')$mode='mysql';elseif($authority==='invalid')$mode='invalid';
            $instance=new self((defined('DF_ROOT')?DF_ROOT:dirname(__DIR__,2)).'/app/cache',is_string($mode)&&in_array($mode,['file','mirror','mysql'],true)?$mode:'invalid',static function(): PDO {
                // Same server-side private database configuration as the protected import.
                // No auth/session initialization and no credentials in the public output.
                $path=DF_ConfigLocator::privatePath('admin.local.php');
                $config=$path===null?null:require $path;
                $db=is_array($config)?($config['database']??null):null;
                if(!is_array($db)||($db['host']??null)!=='localhost'||($db['name']??null)!=='my_dealfinder'||!is_string($db['user']??null)||$db['user']===''||!is_string($db['password']??null))throw new RuntimeException('Cache database non configurato');
                $pdo=new PDO('mysql:host=localhost;dbname=my_dealfinder;charset=utf8mb4',$db['user'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>2,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
                // Bound row/metadata lock waits on the public connection; not a hard statement timeout.
                if($pdo->exec('SET SESSION innodb_lock_wait_timeout=2, SESSION lock_wait_timeout=3')===false)throw new RuntimeException('Cache database non configurabile');
                return $pdo;
            });
        }
        return $instance;
    }
    public function mode(): string {return $this->mode;}
    public function key(string $path): ?string {
        if(realpath(dirname($path))===false||realpath(dirname($path))!==realpath($this->dir)||is_link(dirname($path)))return null;
        $key=basename($path);return DF_PortalCacheSnapshot::identity($key)!==null?$key:null;
    }
    private function fail(): void {
        if(!$this->failed)error_log('DealFinder snapshot SQL operation not confirmed');
        $this->failed=true;
    }
    private function db(): DF_PortalDatabaseCacheRepository {
        if($this->failed)throw new RuntimeException('Snapshot SQL indisponibile');
        if($this->db===null){
            $pdo=($this->connect)();
            // Cheap structural probe before any upstream refresh is admitted.
            $q=$pdo->query('SELECT cache_key,kind,market,fetched_at,expires_at,payload,payload_sha256 FROM df_cache_snapshots LIMIT 0');
            if($q===false)throw new RuntimeException('Snapshot SQL indisponibile');
            $q->closeCursor();
            $this->db=new DF_PortalDatabaseCacheRepository($pdo);
        }
        return $this->db;
    }
    public function canRefresh(): bool {
        if(in_array($this->mode,['file','mirror'],true))return true;
        if($this->mode!=='mysql'||$this->failed)return false;
        try{$this->db();return true;}catch(Throwable $e){DF_PortalRuntimeDiagnostics::record('snapshot_probe_failed');$this->fail();return false;}
    }
    /** Only invoked for recognized snapshot paths in exclusive SQL mode. */
    public function readSql(string $path,int $now): ?array {
        $key=$this->key($path);if($this->mode!=='mysql'||$key===null||$this->failed)return null;
        try{$s=DF_PortalAuthorityMode::current()==='mysql'?$this->db()->observe($key,$now):$this->db()->read($key,$now);return $s===null||$s->expiresAt()<$now?null:json_decode($s->payload,true,128,JSON_THROW_ON_ERROR);}
        catch(Throwable $e){DF_PortalRuntimeDiagnostics::record('snapshot_read_failed');$this->fail();return null;}
    }
    /** Strict read-only observation for the R17 API. No diagnostics, no write, no fallback. */
    public function observeReadOnly(string $path,int $now): ?array {
        $key=$this->key($path);
        if($key===null||$now<=0||$this->failed||!in_array($this->mode,['file','mirror','mysql'],true))throw new RuntimeException('Snapshot unavailable');
        if($this->mode==='mysql'){
            $snapshot=$this->db()->observe($key,$now);
        }else{
            clearstatcache(true,$path);$st=@lstat($path);
            if($st===false){if(!is_readable(dirname($path))||!is_executable(dirname($path)))throw new RuntimeException('Snapshot unavailable');return null;}
            if(($st['mode']&0170000)!==0100000||$st['size']<=0||$st['size']>DF_PortalCacheSnapshot::MAX_BYTES)throw new UnexpectedValueException('Snapshot corrupt');
            $fp=@fopen($path,'rb');if(!$fp)throw new RuntimeException('Snapshot unavailable');
            try{$a=fstat($fp);$raw=stream_get_contents($fp,DF_PortalCacheSnapshot::MAX_BYTES+1);$b=fstat($fp);clearstatcache(true,$path);$c=@lstat($path);
                if(!is_array($a)||!is_array($b)||!is_array($c)||!is_string($raw)||strlen($raw)!==$st['size'])throw new RuntimeException('Snapshot changed');
                foreach(['dev','ino','size','mtime','ctime'] as $k)if($st[$k]!==$a[$k]||$a[$k]!==$b[$k]||$b[$k]!==$c[$k])throw new RuntimeException('Snapshot changed');
            }finally{fclose($fp);}
            $d=json_decode($raw,true,128,JSON_THROW_ON_ERROR);$at=$d['fetched_at']??null;
            if(!is_int($at)||$at<=0||$at>$now||($snapshot=DF_PortalCacheSnapshot::parse($key,$raw,$at))===null)throw new UnexpectedValueException('Snapshot corrupt');
        }
        if($snapshot===null)return null;
        $entry=json_decode($snapshot->payload,true,128,JSON_THROW_ON_ERROR);
        if(!array_is_list($entry['items']))throw new UnexpectedValueException('Snapshot corrupt');
        return $snapshot->expiresAt()<$now?null:$entry;
    }
    /** Atomic legacy writer, also used for non-snapshot JSON via catalog recovery. */
    public static function writeFile(string $path,string $raw,string $prefix): bool {
        if(!DF_PortalWriterAdmission::allowed())return false;
        if(!is_dir(dirname($path))||!is_writable(dirname($path)))return false;
        $tmp=@tempnam(dirname($path),$prefix);if($tmp===false)return false;
        if(@file_put_contents($tmp,$raw,LOCK_EX)!==strlen($raw)||!@rename($tmp,$path)){@unlink($tmp);return false;}return true;
    }
    public function write(string $path,string $raw,string $prefix,int $now): bool {
        if(!DF_PortalWriterAdmission::allowed())return false;
        $key=$this->key($path);if($key===null)return false;
        if($this->mode==='file')return self::writeFile($path,$raw,$prefix);
        if(!in_array($this->mode,['mirror','mysql'],true))return false;
        $s=DF_PortalCacheSnapshot::parse($key,$raw,$now);
        if($s===null){DF_PortalRuntimeDiagnostics::record('snapshot_rejected');return false;}
        if($this->mode==='mirror'&&!self::writeFile($path,$raw,$prefix))return false;
        if($this->failed){DF_PortalRuntimeDiagnostics::record('snapshot_write_skipped');return $this->mode==='mirror';}
        try{
            $r16=DF_PortalAuthorityMode::current()==='mysql';
            if($r16){require_once __DIR__.'/PortalCommercialStateDispatch.php';DF_PortalCommercialStateDispatch::commercial()->assertRouteSnapshotWrite($path);}
            $db=$this->db();$db->put($s,$now);$copy=$db->read($key,$now);
            // Equal generation with different bytes must not be reported as a successful copy.
            if($copy===null||$copy->fetchedAt!==$s->fetchedAt||$copy->payload!==$s->payload)throw new RuntimeException('Verifica snapshot SQL fallita');
            if($r16){DF_PortalCommercialStateDispatch::commercial()->assertRouteSnapshotWrite($path);$dir=realpath($this->dir);if($dir===false)throw new RuntimeException('Replica directory unavailable');DF_PortalSqlFileReplica::replace($dir,$key,$copy->payload,$copy->fetchedAt);}
            DF_PortalRuntimeDiagnostics::record('snapshot_write_ok',$s->market);return true;
        }catch(Throwable $e){DF_PortalRuntimeDiagnostics::record('snapshot_write_failed');$this->fail();return $this->mode==='mirror';}
    }
    /** Called under the pre-existing five-minute maintenance lock; indexed bounded DELETE. */
    public function purge(int $now): ?int {
        if(!DF_PortalWriterAdmission::allowed())return null;
        if(!in_array($this->mode,['mirror','mysql'],true))return null;
        if($this->failed){DF_PortalRuntimeDiagnostics::record('snapshot_purge_skipped');return null;}
        try{$n=$this->db()->purgeExpired($now,100);DF_PortalRuntimeDiagnostics::record('snapshot_purge_ok');return $n;}catch(Throwable $e){DF_PortalRuntimeDiagnostics::record('snapshot_purge_failed');$this->fail();return null;}
    }
}
