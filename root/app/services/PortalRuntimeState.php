<?php
declare(strict_types=1);
require_once __DIR__.'/PortalOfferPolicy.php';
require_once __DIR__.'/PortalOperationalStateMigration.php';
require_once __DIR__.'/PortalSnapshotStorage.php';
require_once __DIR__.'/PortalWriterAdmission.php';
require_once __DIR__.'/PortalOperationalShadowRepository.php';
require_once __DIR__.'/PortalAuthorityMode.php';
/** Shadow-only repository: SQL never supplies operational decisions. */
final class DF_PortalRuntimeState {
    private ?DF_PortalOperationalShadowRepository $shadow=null;
    private bool $shadowErrorLogged=false;
    public function __construct(private string $dir,private string $mode,private Closure $connect,private string $keyPrefix='') {}
    public static function instance(): self {
        static $s=null;
        return $s??=new self(DF_ROOT.'/app/cache',self::shadowMode(),static fn()=>DF_PortalRuntimeConnection::open());
    }
    /** Separate mirror namespace for Search's persistent Creators budget counters. */
    public static function searchEngineInstance(): self {
        static $s=null;
        return $s??=new self(dirname(__DIR__).'/modules/search-engine/runtime/state',self::shadowMode(),static fn()=>DF_PortalRuntimeConnection::open(),'search:');
    }
    public static function configuredMode(): string {
        $authority=DF_PortalAuthorityMode::current();if($authority==='mysql')return 'mysql';if($authority==='invalid')return 'invalid';return self::shadowMode();
    }
    private static function shadowMode(): string {
        $v=df_portal_refresh_settings()['operational_state_storage']??'file';
        return in_array($v,['file','mirror'],true)?$v:'invalid';
    }
    /** All live mirror writers use the same shadow repository. SQL failures never
     * override an already committed file write. No implicit deletes or retries. */
    public function sync(string $path,bool $recordDiagnostics=true): bool {
        if($this->mode==='file')return true;
        if($this->mode!=='mirror')return false;
        $key=$this->keyPrefix.basename($path);
        $authority=DF_PortalAuthorityMode::current();if($authority==='invalid'||($authority==='mysql'&&DF_PortalAuthorityMode::authoritativeKind(DF_PortalOperationalStateMigration::kind($key))))return false;
        if(DF_PortalOperationalStateMigration::kind($key)===null||is_link($this->dir)||is_link(dirname($path)))return false;
        $canonical=realpath($this->dir);
        if($canonical===false||realpath(dirname($path))!==$canonical)return false;
        $repo=$this->shadow??=new DF_PortalOperationalShadowRepository($this->connect);
        $result=$repo->sync($this->dir,$key);
        if($recordDiagnostics){
            $event=match($result){'confirmed'=>'state_copy_ok','busy','source_unconfirmed','source_changed','paused'=>'state_copy_skipped','release_unconfirmed'=>'state_release_failed',default=>'state_copy_failed'};
            DF_PortalRuntimeDiagnostics::record($event);
        }
        if(!$this->shadowErrorLogged&&in_array($result,['unavailable','release_unconfirmed'],true)){
            $this->shadowErrorLogged=true;error_log('DealFinder operational shadow not confirmed');
        }
        return $result==='confirmed';
    }
    private static function legacyWriteAllowed(string $path):bool {
        $mode=DF_PortalAuthorityMode::current();
        return $mode==='legacy'||($mode==='mysql'&&!DF_PortalAuthorityMode::authoritativeKind(DF_PortalOperationalStateMigration::kind(basename($path))));
    }
    /** Preserve legacy writes only in legacy mode; no reverse mirror for SQL-owned keys. */
    public static function write(string $path,string $raw,int $flags=LOCK_EX): int|false {
        if(!self::legacyWriteAllowed($path)||!DF_PortalWriterAdmission::allowed())return false;
        $n=@file_put_contents($path,$raw,$flags);if($n===strlen($raw))self::instance()->sync($path);return $n;
    }
    public static function atomic(string $path,string $raw,string $prefix): bool {
        if(!self::legacyWriteAllowed($path)||!DF_PortalWriterAdmission::allowed())return false;
        $ok=DF_PortalSnapshotStorage::writeFile($path,$raw,$prefix);
        if($ok&&DF_PortalOperationalStateMigration::kind(basename($path))!==null)self::instance()->sync($path);
        return $ok;
    }
    /** B2b staging seam: preserve the exact legacy read semantics in file/mirror.
     * These are NOT authoritative SQL reads. Do not select SQL via configuration. */
    public static function numericFile(string $path,?int $limit=null): int {
        return $limit===null?(is_file($path)?(int)@file_get_contents($path):0):(int)@file_get_contents($path,false,null,0,$limit);
    }
    public static function retryJsonFile(string $path): mixed {
        return json_decode((string)@file_get_contents($path,false,null,0,4096),true);
    }
    public static function structuredFile(string $path): ?array {
        // Preserve the existing request-local memoization in the legacy modes.
        require_once __DIR__.'/PortalSnapshotReader.php';
        return DF_PortalSnapshotReader::read($path);
    }
    public static function consumeKeywordFile(string $path): void {
        // Preserve the legacy SQL-only shadow marker after consumption. Reconciliation is separate.
        DF_PortalWriterAdmission::assertAllowed();
        if(!self::legacyWriteAllowed($path))throw new RuntimeException('Legacy state mutation disabled');
        if(is_file($path)) @unlink($path);
    }
    /** Legacy physical stamp stays on the locked inode; logical access separated for later cutover. */
    public static function stampRead($handle): int {return (int)stream_get_contents($handle);}
    public static function stampWrite($handle,string $path,string $raw): bool {
        if(!self::legacyWriteAllowed($path)||!DF_PortalWriterAdmission::allowed())return false;
        rewind($handle);$ok=ftruncate($handle,0)&&fwrite($handle,$raw)===strlen($raw)&&fflush($handle);
        if($ok)self::instance()->sync($path);return $ok;
    }
}
/** Independent nonpersistent connection; no auth/session initialization. */
final class DF_PortalRuntimeConnection {
    public static function open(): PDO {
        $path=DF_ConfigLocator::privatePath('admin.local.php');$cfg=$path===null?null:require $path;$db=is_array($cfg)?($cfg['database']??null):null;
        if(!is_array($db)||($db['host']??null)!=='localhost'||($db['name']??null)!=='my_dealfinder'||!is_string($db['user']??null)||$db['user']===''||!is_string($db['password']??null))throw new RuntimeException('Runtime database not configured');
        $pdo=new PDO('mysql:host=localhost;dbname=my_dealfinder;charset=utf8mb4',$db['user'],$db['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_TIMEOUT=>2,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
        if($pdo->exec('SET SESSION innodb_lock_wait_timeout=2, SESSION lock_wait_timeout=3')===false)throw new RuntimeException('Runtime database not configured');return $pdo;
    }
}
