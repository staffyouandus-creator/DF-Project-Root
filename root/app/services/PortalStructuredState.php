<?php
declare(strict_types=1);
require_once __DIR__.'/PortalRuntimeState.php';
require_once __DIR__.'/PortalSqlRuntimeStateAccess.php';
/** Staging seam for recovery/gate/rotation, not a transaction across keys.
 * Legacy callers retain the original file/mirror semantics. SQL injection is CLI only.
 * Gate observations are diagnostic; fairness requires the caller's business locks.
 */
final class DF_PortalStructuredState {
    private bool $observed=false;
    private bool $failed=false;
    private ?DF_PortalSqlStateValue $token=null;
    private ?array $value=null;
    private function __construct(private string $path,private ?DF_PortalSqlRuntimeStateAccess $sql=null,private ?DF_PortalCommercialStateDispatch $dispatch=null) {}
    public static function legacy(string $path): self {return new self($path);}
    public static function isolatedSqlTest(string $path,DF_PortalSqlRuntimeStateAccess $sql,?DF_PortalCommercialStateDispatch $dispatch=null): self {
        if(PHP_SAPI!=='cli'&&!$dispatch?->productionSql())throw new LogicException('CLI fixture or selected SQL dispatcher required');
        $dispatch?->assertSqlAccess($sql);
        $dispatch?->assertPath($path);
        if(!in_array(DF_PortalOperationalStateMigration::kind(basename($path)),['recovery','gate','rotation'],true))throw new DF_PortalSqlStateException('invalid_key');
        return new self($path,$sql,$dispatch);
    }
    private function key(): string {return basename($this->path);}
    private function protect(callable $fn): mixed {
        if($this->failed)throw new DF_PortalSqlStateException('unavailable');
        $this->dispatch?->assertAvailable();
        try{return $fn();}catch(Throwable $e){$this->failed=true;$this->dispatch?->fail($e);throw $e;}
    }
    public function read(): ?array {
        if($this->sql===null)return DF_PortalRuntimeState::structuredFile($this->path);
        return $this->protect(function(){
            // A second observation must not silently replace a decision token.
            if($this->observed)throw new DF_PortalSqlStateException('observation_active');
            $obs=$this->sql->observeJson($this->key());$this->observed=true;$this->token=$obs['token'];return $this->value=$obs['value'];
        });
    }
    public function confirm(): void {
        if($this->sql===null)throw new LogicException('SQL staging only');
        $this->protect(function(){
            if(!$this->observed)throw new DF_PortalSqlStateException('observation_required');
            $fresh=$this->sql->observeJson($this->key())['token'];
            if(($fresh===null)!==($this->token===null)||($fresh!==null&&!$fresh->equals($this->token)))throw new DF_PortalSqlStateException('conflict');
        });
    }
    public function write(array $data,int $now): bool {
        if($this->sql===null){
            $raw=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            return is_string($raw)&&DF_PortalRuntimeState::atomic($this->path,$raw,'df-recovery-');
        }
        return $this->protect(function()use($data,$now){
            if(!$this->observed&&$this->dispatch?->usesRouteSql()&&DF_PortalOperationalStateMigration::kind($this->key())==='recovery')$this->read();
            if(!$this->observed)throw new DF_PortalSqlStateException('observation_required');
            $this->dispatch?->assertRouteMutation($this->path);
            $kind=DF_PortalOperationalStateMigration::kind($this->key());
            if(in_array($kind,['gate','recovery'],true)){
                $at=$data['at']??null;
                if(!is_int($at)||$at>$now||$at<=0)throw new DF_PortalSqlStateException('invalid_payload');
                // A delayed diagnostic must not replace a more recent observation.
                if($this->value!==null&&$at<($this->value['at']??0))throw new DF_PortalSqlStateException('conflict');
            }
            $this->token=$this->sql->setJson($this->key(),$this->token,$data,$now);$this->value=$data;
            if($kind==='recovery')$this->dispatch?->recoveryWritten($this->path);
            return true;
        });
    }
    public static function gateDuplicate(?array $old,string $reason,?int $next,int $now): bool {
        // Exact legacy 60-second deduplication (including clock skew behavior).
        return ($old['reason']??'')===$reason&&($old['next']??null)===$next&&$now-(int)($old['at']??0)<60;
    }
    /** Gate writer may be outside the market lock: single-key CAS only,
     * never acquire a market lock here, never retry a conflict automatically. */
    public function gate(array $data,int $now): bool {
        if($this->sql!==null)$this->protect(function()use($data,$now){
            if(DF_PortalOperationalStateMigration::kind($this->key())!=='gate')throw new DF_PortalSqlStateException('invalid_type');
            $raw=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if(!is_string($raw)||!DF_PortalOperationalStateMigration::valid($this->key(),'gate',$raw)||$data['at']!==$now)throw new DF_PortalSqlStateException('invalid_payload');
        });
        $old=$this->read();
        if($this->sql!==null&&($old['at']??0)>$now)$this->protect(static fn()=>throw new DF_PortalSqlStateException('conflict'));
        if(self::gateDuplicate($old,$data['reason'],$data['next'],$now)){
            if($this->sql!==null)$this->confirm();
            return true;
        }
        return $this->write($data,$now);
    }
    /** Caller holds route/market flock + guard. No stamp write or API here.
     * A SQL failure propagates BEFORE admission; legacy failure remains best effort. */
    public function fairTurn(string $route,int $last,int $now,int $interval): array {
        if($this->sql!==null)$this->protect(function(){if(DF_PortalOperationalStateMigration::kind($this->key())!=='rotation')throw new DF_PortalSqlStateException('invalid_type');});
        $state=$this->read()??[];
        $turn=df_portal_catalog_fair_turn($state,$route,$last,$now,$interval);
        $this->write($turn['state'],$now);
        return $turn;
    }
}

/** Read-set for future scheduler decisions. CLI only; no production dispatcher.
 * Revalidation is NOT a multikey transaction: caller must hold all applicable
 * business locks and exclude writers outside them before acting on the result.
 */
final class DF_PortalSchedulerObservation {
    private array $seen=[];
    private bool $failed=false;
    public function __construct(private DF_PortalSqlRuntimeStateAccess $sql,private ?DF_PortalCommercialStateDispatch $dispatch=null) {
        if(PHP_SAPI!=='cli')throw new LogicException('CLI staging only');
        $dispatch?->assertSqlAccess($sql);
    }
    private function protect(callable $fn): mixed {
        if($this->failed)throw new DF_PortalSqlStateException('unavailable');
        $this->dispatch?->assertAvailable();
        try{return $fn();}catch(Throwable $e){$this->failed=true;$this->dispatch?->fail($e);throw $e;}
    }
    private function fetch(string $key,bool $json): array {
        return $json?$this->sql->observeJson($key):$this->sql->observeNumber($key);
    }
    public function observe(string $key,bool $json): mixed {
        return $this->protect(function()use($key,$json){
            $this->dispatch?->assertKey($key);
            if(isset($this->seen[$key])||count($this->seen)>=8)throw new DF_PortalSqlStateException('invalid_observation');
            // No market stamp (physical lock inode) or diagnostic gate as scheduler authority.
            if(!in_array(DF_PortalOperationalStateMigration::kind($key),['retry','recovery','keyword'],true))throw new DF_PortalSqlStateException('invalid_key');
            $obs=$this->fetch($key,$json);$this->seen[$key]=['json'=>$json,'token'=>$obs['token']];return $obs['value'];
        });
    }
    public function confirm(): void {
        $this->protect(function(){
            if(!$this->seen)throw new DF_PortalSqlStateException('observation_required');
            foreach($this->seen as $key=>$entry){
                $token=$entry['token'];$fresh=$this->fetch($key,$entry['json'])['token'];
                if(($token===null)!==($fresh===null)||($token!==null&&!$token->equals($fresh)))throw new DF_PortalSqlStateException('conflict');
            }
        });
    }
    public static function primaryRetryDue(int $retry,int $now): bool {return $retry>0&&$retry<=$now;}
    public static function alternativeDue(int $retry,mixed $alternative,?array $recovery): bool {
        return (int)($alternative['last']??0)<(int)($recovery['at']??($retry-1800));
    }
    public static function alternativeFirst(int $primaryLast,int $alternativeLast): bool {return $primaryLast>$alternativeLast;}
}
