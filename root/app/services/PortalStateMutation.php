<?php
declare(strict_types=1);
require_once __DIR__.'/PortalRuntimeState.php';
require_once __DIR__.'/PortalSqlRuntimeStateAccess.php';
/** Request-local mutation seam for a single retry/keyword key.
 * Commercial callers use legacy() only. The explicit CLI injection is for
 * isolated tests of this seam, NOT for enabling SQL on the whole frontend.
 * Caller retains route flock and market flock/guard through reserve, work and
 * finalization. Never infer ownership of business locks from a SQL token.
 */
final class DF_PortalStateMutation {
    private bool $observed=false;
    private ?bool $observedJson=null;
    private bool $failed=false;
    private bool $reserved=false;
    private ?DF_PortalSqlStateValue $token=null;
    private mixed $value=null;
    private function __construct(private string $path,private ?DF_PortalSqlRuntimeStateAccess $sql=null,private ?DF_PortalCommercialStateDispatch $dispatch=null) {}
    public static function legacy(string $path): self {return new self($path);}
    /** No private configuration switch, HTTP parameter, global or fallback. */
    public static function isolatedSqlTest(string $path,DF_PortalSqlRuntimeStateAccess $sql,?DF_PortalCommercialStateDispatch $dispatch=null): self {
        if(PHP_SAPI!=='cli'&&!$dispatch?->productionSql())throw new LogicException('CLI fixture or selected SQL dispatcher required');
        $dispatch?->assertSqlAccess($sql);
        $dispatch?->assertPath($path);
        $kind=DF_PortalOperationalStateMigration::kind(basename($path));
        if(!in_array($kind,['retry','keyword'],true))throw new DF_PortalSqlStateException('invalid_key');
        return new self($path,$sql,$dispatch);
    }
    /** Reject a SQL seam or another key passed to a legacy commercial caller. */
    public function assertLegacyPath(string $path): void {
        if(($this->sql!==null&&!$this->dispatch?->usesRouteSql())||$this->path!==$path){
            $error=new DF_PortalSqlStateException('context_mismatch');
            $this->failed=true;$this->dispatch?->fail($error);throw $error;
        }
    }
    /** Shared provider boundary must not accept a legacy mutation with a SQL
     * dispatcher, or an object belonging to a different SQL context. */
    public function assertForDispatch(DF_PortalCommercialStateDispatch $dispatch): void {
        $dispatch->assertOwnedRefresh();
        if(($this->sql===null&&$dispatch->isIsolatedSql())||($this->sql!==null&&$this->dispatch!==$dispatch)){
            $e=new DF_PortalSqlStateException('context_mismatch');$this->failed=true;$this->dispatch?->fail($e);$dispatch->fail($e);throw $e;
        }
    }
    private function key(): string {return basename($this->path);}
    private function protect(callable $fn): mixed {
        if($this->failed)throw new DF_PortalSqlStateException('unavailable');
        $this->dispatch?->assertAvailable();
        try{return $fn();}catch(Throwable $e){$this->failed=true;$this->dispatch?->fail($e);throw $e;}
    }
    private function observe(bool $json): array {
        return $json?$this->sql->observeJson($this->key()):$this->sql->observeNumber($this->key());
    }
    private function save(array $obs): mixed {
        $this->observed=true;$this->token=$obs['token'];$this->value=$obs['value'];return $this->value;
    }
    private function requireRetry(): void {
        if(DF_PortalOperationalStateMigration::kind($this->key())!=='retry')throw new DF_PortalSqlStateException('invalid_type');
    }
    private function requireWritable(): void {
        $this->requireObserved();
        if(DF_PortalOperationalStateMigration::kind($this->key())==='retry'&&!$this->reserved)throw new DF_PortalSqlStateException('reservation_required');
    }
    private function requireObserved(): void {
        if(!$this->observed)throw new DF_PortalSqlStateException('observation_required');
    }
    public function readNumber(?int $limit=null): int {
        if($this->sql===null)return DF_PortalRuntimeState::numericFile($this->path,$limit);
        // Only a *confirmed* absent row maps to the legacy retry policy zero.
        return $this->protect(function(){if($this->reserved)throw new DF_PortalSqlStateException('reservation_active');if($this->observed)throw new DF_PortalSqlStateException('observation_active');$this->observedJson=false;return $this->save($this->observe(false))??0;});
    }
    public function readJson(): mixed {
        if($this->sql===null)return DF_PortalRuntimeState::retryJsonFile($this->path);
        return $this->protect(function(){if($this->reserved)throw new DF_PortalSqlStateException('reservation_active');if($this->observed)throw new DF_PortalSqlStateException('observation_active');$this->observedJson=true;return $this->save($this->observe(true));});
    }
    /** Fresh observation under business locks; never substitute a newer token
     * for the one used to decide the route/cursor. CAS checks again in SQL. */
    private function confirm(bool $json): void {
        $this->requireObserved();$fresh=$this->observe($json);$t=$fresh['token'];
        if(($t===null)!==($this->token===null)||($t!==null&&!$t->equals($this->token)))
            throw new DF_PortalSqlStateException('conflict');
    }
    /** Before the marketplace stamp, with route and market locks already held.
     * No extra file read in legacy mode; preserve its admission semantics.
     * SQL confirms the SAME observed token, without reserving or refreshing it.
     * CAS reserve still checks again; this is not a multikey transaction. */
    public function readyForSlot(int $now): bool {
        if($this->sql===null)return true;
        return $this->protect(function()use($now){
            $this->requireRetry();$this->requireObserved();
            if($this->reserved||$this->observedJson===null)throw new DF_PortalSqlStateException('invalid_reservation');
            $this->confirm($this->observedJson);
            return ($this->observedJson?($this->value['next']??0):($this->value??0))<=$now;
        });
    }
    /** Marker preflight under the same business scope; never replaces a token. */
    public function confirmKeywordObservation(): void {
        if($this->sql===null)return;
        $this->protect(function(){
            if(DF_PortalOperationalStateMigration::kind($this->key())!=='keyword'||$this->observedJson!==false)throw new DF_PortalSqlStateException('invalid_observation');
            $this->confirm(false);
        });
    }
    private function number(int $value,int $now): int|false {
        if($this->sql===null)return DF_PortalRuntimeState::write($this->path,(string)$value,LOCK_EX);
        return $this->protect(function()use($value,$now){$this->requireObserved();$this->dispatch?->assertRouteMutation($this->path);
            $this->token=$this->sql->setNumber($this->key(),$this->token,$value,$now);$this->value=$value;return strlen((string)$value);});
    }
    public function reserveNumber(int $now,int $until): bool {
        if($this->sql===null)return $this->number($until,$now)!==false;
        return $this->protect(function()use($now,$until){
            $this->requireRetry();if($this->reserved||$until<=$now)throw new DF_PortalSqlStateException('invalid_reservation');
            $this->confirm(false);if(($this->value??0)>$now)return false;
            $ok=$this->number($until,$now)!==false;$this->reserved=$ok;return $ok;
        });
    }
    /** A final write uses the token from the reservation/preceding mutation. */
    public function writeNumber(int $value,int $now): int|false {
        if($this->sql===null)return $this->number($value,$now);
        return $this->protect(function()use($value,$now){$this->requireWritable();return $this->number($value,$now);});
    }
    public function reserveJson(array $value,int $now): bool {
        if($this->sql===null){$raw=json_encode($value);return is_string($raw)&&DF_PortalRuntimeState::write($this->path,$raw,LOCK_EX)===strlen($raw);}
        return $this->protect(function()use($value,$now){
            $this->requireRetry();if($this->reserved||($value['next']??0)<=$now)throw new DF_PortalSqlStateException('invalid_reservation');
            $this->confirm(true);if(($this->value['next']??0)>$now)return false;
            $this->dispatch?->assertRouteMutation($this->path);$this->token=$this->sql->setJson($this->key(),$this->token,$value,$now);$this->value=$value;$this->reserved=true;return true;
        });
    }
    public function finishJson(array $value,int $now): bool {
        if($this->sql===null){$raw=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);return is_string($raw)&&DF_PortalRuntimeState::atomic($this->path,$raw,'df-recovery-');}
        return $this->protect(function()use($value,$now){$this->requireRetry();$this->requireWritable();
            $this->dispatch?->assertRouteMutation($this->path);$this->token=$this->sql->setJson($this->key(),$this->token,$value,$now);$this->value=$value;return true;});
    }
    public function consumeKeyword(): void {
        if($this->sql===null){DF_PortalRuntimeState::consumeKeywordFile($this->path);return;}
        $this->protect(function(){
            $this->requireObserved();$this->dispatch?->assertRouteMutation($this->path);if($this->key()!=='portal-collection-v3-natale.json.keyword')throw new DF_PortalSqlStateException('invalid_delete');
            // No blind deletion on a confirmed absent observation; preserve a later marker.
            if($this->token!==null)$this->sql->consumeKeyword($this->token);
            $this->token=null;$this->value=null;
        });
    }
}
