<?php
declare(strict_types=1);
require_once __DIR__.'/PortalRuntimeState.php';
/** Optional additive guard. flock remains the single authoritative lock.
 * Order: route -> file market -> SQL market. Maintenance/import acquire markets in existing sorted order.
 * No waiting for SQL market locks and no automatic fallback when guard enabled. */
final class DF_PortalMarketLockGuard {
    private ?PDO $pdo=null;
    private array $held=[];
    private bool $failed=false;
    public function __construct(private string $mode,private Closure $connect){}
    public static function configuredMode(): string {
        $v=df_portal_refresh_settings()['market_lock_mode']??'file';return in_array($v,['file','guard'],true)?$v:'invalid';
    }
    public static function instance(): self {static $s=null;return $s??=new self(self::configuredMode(),static fn()=>DF_PortalRuntimeConnection::open());}
    private function scalar(string $sql,string $name): mixed {
        $q=$this->pdo->prepare($sql);if(!$q->execute([$name]))throw new RuntimeException('Market guard query failed');$v=$q->fetchColumn();$q->closeCursor();return $v;
    }
    public function acquire($handle,string $path): bool {
        if($this->mode==='file')return true;
        if($this->mode==='guard'&&$this->failed){DF_PortalRuntimeDiagnostics::record('guard_skipped');return false;}
        if($this->mode!=='guard'||!is_resource($handle)||!preg_match('/^portal-refresh-(de|es|fr|it|nl|pl|uk)\.lock$/D',basename($path),$m))return false;
        $id=(int)$handle;$name='df_market_my_dealfinder_'.$m[1];
        if(isset($this->held[$id])||in_array($name,$this->held,true)){DF_PortalRuntimeDiagnostics::record('guard_rejected');return false;}
        try{
            $this->pdo??=($this->connect)();$v=$this->scalar('SELECT GET_LOCK(?,0)',$name);
            if((string)$v==='0'){DF_PortalRuntimeDiagnostics::record('guard_busy');return false;}if((string)$v!=='1')throw new RuntimeException('Market guard unavailable');
            $this->held[$id]=$name;DF_PortalRuntimeDiagnostics::record('guard_acquired');return true;
        }catch(Throwable $e){DF_PortalRuntimeDiagnostics::record('guard_failed');$this->fail();return false;}
    }
    /** File mode retains flock authority; guard mode also requires current SQL session ownership. */
    public function confirmForRefresh($handle): bool {return $this->mode==='file'?is_resource($handle):$this->confirmHeld($handle);}
    /** Staging ownership probe: a local held entry alone does not prove that
     * the MySQL session still owns the named lock. No reacquisition. */
    public function confirmHeld($handle): bool {
        if($this->mode!=='guard'||$this->failed||!is_resource($handle)||!isset($this->held[(int)$handle]))return false;
        try{
            if((string)$this->scalar('SELECT IS_USED_LOCK(?) = CONNECTION_ID()',$this->held[(int)$handle])==='1')return true;
        }catch(Throwable $e){}
        $this->fail();return false;
    }
    public function release($handle): void {$this->releaseConfirmed($handle);}
    /** Existing release behaviour; additionally return its confirmation to scoped tests. */
    public function releaseConfirmed($handle): bool {
        $id=(int)$handle;if(!isset($this->held[$id]))return false;$name=$this->held[$id];unset($this->held[$id]);$ok=false;
        try{if((string)$this->scalar('SELECT RELEASE_LOCK(?)',$name)!=='1')throw new RuntimeException('Guard release not confirmed');DF_PortalRuntimeDiagnostics::record('guard_released');$ok=true;}catch(Throwable $e){DF_PortalRuntimeDiagnostics::record('guard_release_failed');$this->fail();}
        if(!$this->held)$this->pdo=null;
        return $ok;
    }
    private function fail(): void {if(!$this->failed)error_log('DealFinder market SQL guard not confirmed');$this->failed=true;}
}
