<?php
declare(strict_types=1);
require_once __DIR__.'/PortalStateMutation.php';
require_once __DIR__.'/PortalStructuredState.php';
require_once __DIR__.'/PortalBusinessLockOwner.php';
require_once __DIR__.'/PortalMarketLockGuard.php';
require_once __DIR__.'/PortalAuthorityMode.php';
require_once __DIR__.'/PortalSqlFileReplica.php';
/** Request-local commercial dispatcher. SQL authority is selected solely by
 * the private, explicitly transitioned R16 marker. No HTTP or environment flag
 * selects production authority. CLI fixture factories remain separate. */
final class DF_PortalCommercialStateDispatch {
    private bool $failed=false;
    private bool $productionSql=false;
    private bool $blocked=false;
    private bool $active=false;
    private bool $closed=false;
    private bool $ownedFixtureUsed=false;
    private bool $ownedFixtureActive=false;
    private bool $ownedStampConfirmed=false;
    private ?string $ownedPhase=null;
    private ?string $firstFailure=null;
    private bool $pageActive=false;
    private bool $pagePhaseUsed=false;
    private bool $pageStampConsumed=false;
    private ?string $pagePhase=null;
    private array $deferredRecovery=[];
    private ?int $scopedRefreshInterval=null;
    private ?string $routeTestDir=null;
    private ?DF_PortalMarketLockGuard $routeTestGuard=null;
    private ?array $routeOwnership=null;
    private ?array $routeStampObservation=null;
    private bool $routeStampCommitted=false;
    /** Exercise the actual commercial admission path with disposable SQL, not
     * the previous callback-only scope. This factory cannot select web authority. */
    public static function routeSqlTest(DF_PortalSqlRuntimeStateAccess $sql,string $directory,DF_PortalMarketLockGuard $guard): self {
        $tmp=realpath(sys_get_temp_dir());$dir=realpath($directory);
        if(PHP_SAPI!=='cli'||getenv('DF_R16_DISPOSABLE_MYSQL')!=='YES'||$tmp===false||$dir===false||$dir!==$directory||is_link($directory)||!str_starts_with($dir,$tmp.DIRECTORY_SEPARATOR)||!defined('DF_ROOT')||realpath(DF_ROOT.'/app/cache')!==$dir)throw new LogicException('Isolated commercial test root required');
        $s=new self($sql);$s->routeTestDir=$dir;$s->routeTestGuard=$guard;return $s;
    }
    public function isRouteSqlTest(): bool {return $this->routeTestDir!==null&&!$this->productionSql;}
    public function usesRouteSql(): bool {return $this->routeTestDir!==null;}
    public function productionSql(): bool {return $this->productionSql;}
    private function canonicalPath(string $path): string {$dir=realpath(dirname($path));if($dir===false||is_link(dirname($path)))throw new DF_PortalSqlStateException('scope_mismatch');return $dir.'/'.basename($path);}
    public function routeGuard(): DF_PortalMarketLockGuard {return $this->routeTestGuard??DF_PortalMarketLockGuard::instance();}
    public function beginRouteSql(string $routePath,$marketHandle,string $marketPath,DF_PortalMarketLockGuard $guard): void {
        $this->assertAvailable();
        $routePath=$this->canonicalPath($routePath);$marketPath=$this->canonicalPath($marketPath);
        if(!$this->usesRouteSql()||$guard!==$this->routeTestGuard||$this->routeOwnership!==null||!DF_PortalBusinessLockOwner::ownsPath($routePath)||!DF_PortalBusinessLockOwner::confirmed($marketHandle,$marketPath)||!$guard->confirmHeld($marketHandle)||realpath(dirname($routePath))!==$this->routeTestDir||realpath(dirname($marketPath))!==$this->routeTestDir)throw new DF_PortalSqlStateException('scope_mismatch');
        if(!preg_match('/^portal-refresh-(it|uk|de|fr|es|nl|pl)\.lock$/D',basename($marketPath),$m)||!str_ends_with($routePath,'.lock')||((DF_PortalCacheSnapshot::identity(substr(basename($routePath),0,-5))[1]??null)!==strtoupper($m[1])))throw new DF_PortalSqlStateException('scope_mismatch');
        $this->routeOwnership=[$routePath,$marketHandle,$marketPath,$guard];$this->routeStampObservation=null;$this->routeStampCommitted=false;
    }
    public function endRouteSql(): void {$this->routeOwnership=null;$this->routeStampObservation=null;$this->routeStampCommitted=false;}
    public function routeStampRead(string $path): int {
        $this->assertOwnedRefresh();$path=$this->canonicalPath($path);
        if(!$this->usesRouteSql()||$this->routeOwnership[2]!==$path||$this->routeStampObservation!==null)throw new DF_PortalSqlStateException('scope_mismatch');
        $obs=$this->sql->observeNumber(basename($path));$now=time();
        if(($obs['value']??0)>$now||($obs['token']?->mtime??0)>$now||($obs['token']?->copiedAt??0)>$now)throw new DF_PortalSqlStateException('conflict');
        $this->routeStampObservation=$obs;return $obs['value']??0;
    }
    public function routeStampWrite(string $path,int $now): bool {
        $this->assertOwnedRefresh();$path=$this->canonicalPath($path);$obs=$this->routeStampObservation;
        if(!$this->usesRouteSql()||$this->routeOwnership[2]!==$path||$obs===null||$this->routeStampCommitted||$now<($obs['value']??0)||$now<=0||$now>time())throw new DF_PortalSqlStateException('invalid_observation');
        $this->sql->setNumber(basename($path),$obs['token'],$now,$now);$this->routeStampCommitted=true;$this->assertAvailable();return true;
    }
    /** SQL retry/keyword writes require the exact held route plus confirmed stamp;
     * fairness rotation is written before the stamp while both locks are held. */
    public function assertRouteMutation(string $path): void {
        if(!$this->usesRouteSql())return;
        $this->assertPath($path);$path=$this->canonicalPath($path);$kind=DF_PortalOperationalStateMigration::kind(basename($path));
        if(in_array($kind,['gate','recovery'],true))return;
        $this->assertOwnedRefresh();[$routePath,,$marketPath]=$this->routeOwnership;
        $base=substr($routePath,0,-5);
        $allowed=$kind==='rotation'&&$path===$marketPath.'.fair.json';
        if($this->routeStampCommitted)$allowed=$allowed||($kind==='retry'&&($path===$base.'.retry'||($base===$this->routeTestDir.'/portal-collection-v3-natale.json'&&$path===$base.'.node.retry')))||($kind==='keyword'&&$base===$this->routeTestDir.'/portal-collection-v3-natale.json'&&$path===$base.'.keyword');
        if(!$allowed)throw new DF_PortalSqlStateException('scope_mismatch');
    }

    /** Immutable request-local policy for explicit concrete staging providers.
     * Legacy and callback-only fixtures retain their existing defaults. */
    public function bindScopedRefreshInterval(int $interval): void {
        $this->assertAvailable();
        if(PHP_SAPI!=='cli'||$this->scope===null||$this->sql===null||!$this->active||$this->ownedFixtureUsed||$this->ownedFixtureActive||$this->scopedRefreshInterval!==null){
            $e=new DF_PortalSqlStateException('integration_pending');$this->fail($e);throw $e;
        }
        $this->scopedRefreshInterval=max(0,min(900,$interval));
    }
    public function scopedRefreshInterval(): ?int {return $this->scopedRefreshInterval;}
    private function __construct(private ?DF_PortalSqlRuntimeStateAccess $sql=null, private ?DF_PortalBusinessLockScope $scope=null) {}
    public static function commercial(): self {
        static $s=null;if($s!==null)return $s;
        $mode=DF_PortalAuthorityMode::current();
        if($mode==='legacy')return $s=new self();
        if($mode!=='mysql'||DF_PortalMarketLockGuard::configuredMode()!=='guard'){$s=new self();$s->blocked=true;return $s;}
        $root=DF_PortalAuthorityMode::root();$dir=realpath($root.'/app/cache');
        if($dir===false||is_link($root.'/app/cache')){$s=new self();$s->blocked=true;return $s;}
        $repo=new DF_PortalSqlOperationalStateRepository(static fn()=>DF_PortalRuntimeConnection::open(),static fn(string $key,?DF_PortalSqlStateValue $value)=>DF_PortalSqlFileReplica::state($root,$key,$value));
        $s=new self(new DF_PortalSqlRuntimeStateAccess($repo));$s->productionSql=true;$s->routeTestDir=$dir;$s->routeTestGuard=DF_PortalMarketLockGuard::instance();return $s;
    }
    /** SQL snapshot publication must belong to the already confirmed refresh.
     * Natale may publish its explicit keyword archive under the Natale lock. */
    public function assertRouteSnapshotWrite(string $path):void {
        $this->assertOwnedRefresh();$path=$this->canonicalPath($path);
        if(!$this->productionSql||!$this->routeStampCommitted||$this->routeOwnership===null)throw new DF_PortalSqlStateException('scope_mismatch');
        $base=substr($this->routeOwnership[0],0,-5);
        if($path!==$base&&!($base===$this->routeTestDir.'/portal-collection-v3-natale.json'&&$path===$this->routeTestDir.'/portal-collection-v3-natale-keyword.json'))throw new DF_PortalSqlStateException('scope_mismatch');
    }
    public static function isolatedSqlTest(DF_PortalSqlRuntimeStateAccess $sql): self {
        if(PHP_SAPI!=='cli')throw new LogicException('CLI staging only');
        return new self($sql);
    }
    /** Bound contexts are created only by the isolated lock lifecycle. */
    public static function scopedSqlTest(DF_PortalSqlRuntimeStateAccess $sql,DF_PortalBusinessLockScope $scope): self {
        if(PHP_SAPI!=='cli')throw new LogicException('CLI staging only');
        $scope->claim();return new self($sql,$scope);
    }
    public function assertKey(string $key): void {
        $this->assertAvailable();
        if($this->scope!==null){try{$this->scope->assertKey($key);}catch(Throwable $e){$this->fail($e);throw $e;}}
    }
    public function assertPath(string $path): void {
        $this->assertAvailable();
        if($this->usesRouteSql()&&(realpath(dirname($path))!==$this->routeTestDir||is_link(dirname($path))||DF_PortalOperationalStateMigration::kind(basename($path))===null))throw new DF_PortalSqlStateException('scope_mismatch');
        if($this->scope!==null){try{$this->scope->assertPath($path);}catch(Throwable $e){$this->fail($e);throw $e;}}
    }
    public function assertAvailable(): void {
        if($this->blocked||$this->failed||$this->closed)throw new DF_PortalSqlStateException('unavailable');
        if($this->routeOwnership!==null){[$r,$h,$m,$g]=$this->routeOwnership;if(!DF_PortalBusinessLockOwner::ownsPath($r)||!DF_PortalBusinessLockOwner::confirmed($h,$m)||!$g->confirmHeld($h)){$e=new DF_PortalSqlStateException('scope_lost');$this->fail($e);throw $e;}}
        if($this->scope!==null){try{$this->scope->assertHeld();}catch(Throwable $e){$this->fail($e);throw $e;}}
    }
    public function isIsolatedSql(): bool {return $this->sql!==null;}
    public function assertSqlAccess(DF_PortalSqlRuntimeStateAccess $sql): void {
        $this->assertAvailable();
        if($this->sql!==$sql){$e=new DF_PortalSqlStateException('context_mismatch');$this->fail($e);throw $e;}
    }
    /** Shared request fault latch, including objects already handed to callers. */
    public function fail(?Throwable $error=null): void {
        if($this->sql!==null){
            $this->failed=true;
            $this->firstFailure??=$error instanceof DF_PortalSqlStateException?$error->reason:'unavailable';
        }
    }
    public function failureReason(): ?string {return $this->firstFailure;}
    public function close(): void {
        if($this->sql===null)throw new LogicException('Cannot close legacy dispatcher');
        $this->closed=true;
    }
    /** Explicitly refuse mixed authority until business lock ownership and the
     * stamp separation are implemented. No provider, stamp, or file mutation. */
    public function assertCommercialReady(): void {
        $this->assertAvailable();
        if($this->sql!==null&&!$this->usesRouteSql()){$error=new DF_PortalSqlStateException('integration_pending');$this->fail($error);throw $error;}
    }
    public function assertOwnedRefresh(): void {
        $this->assertAvailable();
        if($this->sql!==null&&!$this->ownedFixtureActive&&$this->routeOwnership===null){$e=new DF_PortalSqlStateException('integration_pending');$this->fail($e);throw $e;}
    }
    /** Only the explicit CLI ownership boundary can grant snapshot access. */
    public function assertSnapshotAccess(string $path,bool $write=false): void {
        $this->assertAvailable();
        try{
            if(PHP_SAPI!=='cli'||$this->scope===null||$this->sql===null||!$this->active)
                throw new DF_PortalSqlStateException('integration_pending');
            $this->scope->assertSnapshotPath($path,$write?$this->ownedPhase:null);
            if($write&&(!$this->ownedFixtureActive||!$this->ownedStampConfirmed))
                throw new DF_PortalSqlStateException('integration_pending');
        }catch(Throwable $e){$this->fail($e);throw $e;}
    }
    /** Select one foreign thematic publication inside the existing admitted scheduler. */
    public function internationalSnapshot(string $kind,callable $work): mixed {
        $this->assertAvailable();
        if(!$this->ownedFixtureActive||!$this->ownedStampConfirmed||$this->ownedPhase!=='primary'||!in_array($kind,['collection-primary','collection'],true)){
            $e=new DF_PortalSqlStateException('integration_pending');$this->fail($e);throw $e;
        }
        $this->ownedPhase=$kind==='collection-primary'?'international-primary':'international-alternative';
        try{return $work();}catch(Throwable $e){$this->fail($e);throw $e;}finally{$this->ownedPhase='primary';}
    }
    /** Independent read-only pool capability; never accepted by write(). */
    public function compatibleSnapshotQuery(string $path): array {
        $this->assertAvailable();
        try{
            if(PHP_SAPI!=='cli'||$this->scope===null||$this->sql===null||!$this->active)throw new DF_PortalSqlStateException('integration_pending');
            return $this->scope->compatibleSnapshotQuery($path);
        }catch(Throwable $e){$this->fail($e);throw $e;}
    }
    public function snapshotQuery(string $path): ?array {
        $this->assertSnapshotAccess($path);return $this->scope->snapshotQuery($path);
    }
    /** One-shot SQL Homepage fixture (shared stamp authority below), inside an already active ownership
     * boundary. Never selected by HTTP/config; never calls legacy stamp IO.
     * Only the scope-derived canonical stamp key is accessible here. */
    public function homepageFixture(string $dir,string $market,callable $work): mixed {
        return $this->ownedFixture(fn($scope)=>$scope->assertHomepageFixture($dir,$market,$this->pageActive),$work,'primary');
    }
    public function categoryFixture(string $dir,string $market,string $slug,bool $alternative,callable $work): mixed {
        return $this->ownedFixture(fn($scope)=>$scope->assertCategoryFixture($dir,$market,$slug,$alternative,$this->pageActive),$work,$alternative?'alternative':'primary');
    }
    public function collectionFixture(string $dir,string $market,string $slug,callable $work,string $phase='primary'): mixed {
        return $this->ownedFixture(fn($scope)=>$scope->assertCollectionFixture($dir,$market,$slug),$work,$phase);
    }
    public function preflightFixture(string $dir,string $kind,string $market,string $slug,callable $work,string $phase='preflight'): mixed {
        return $this->ownedFixture(fn($scope)=>$scope->assertPreflightFixture($dir,$kind,$market,$slug),$work,$phase);
    }
    /** A closed, ordered CLI page lifecycle inside one already-owned scope.
     * Callbacks must execute their respective fixture exactly once. A single
     * confirmed (or attempted) stamp mutation exhausts the page admission. */
    public function pageFixture(string $dir,string $kind,string $market,string $slug,callable $preflight,callable $primary,callable $alternative,?callable $node=null,?callable $keyword=null): array {
        $this->assertAvailable();
        try{
            if(PHP_SAPI!=='cli'||$this->scope===null||$this->sql===null||!$this->active||$this->ownedFixtureUsed||$this->ownedFixtureActive)
                throw new DF_PortalSqlStateException('integration_pending');
            $this->scope->assertPageFixture($dir,$kind,$market,$slug);
            if(($node!==null||$keyword!==null)&&[$kind,$market,$slug]!==['collection','IT','natale'])throw new DF_PortalSqlStateException('scope_mismatch');
            require_once __DIR__.'/PortalSnapshotReader.php';
            $natale=$node!==null||$keyword!==null;
            if($natale)require_once __DIR__.'/PortalCollections.php';
            $this->ownedFixtureUsed=true;$this->pageActive=true;
            $phase=function(string $name,callable $run):array{
                $this->assertAvailable();$this->pagePhase=$name;$this->pagePhaseUsed=false;
                $result=DF_PortalSnapshotReader::freshPass($run);
                $this->assertAvailable();
                if(!$this->pagePhaseUsed)throw new DF_PortalSqlStateException('integration_pending');
                return $result;
            };
            $before=$phase('preflight',$preflight);
            $main=$phase('primary',$primary);
            $keywordItems=[];
            if($keyword!==null){
                // The keyword read has no admission authority. Even a nested
                // fixture is rejected while this cache phase is active.
                $this->pagePhase='keyword';$this->pagePhaseUsed=false;
                $keywordItems=DF_PortalSnapshotReader::freshPass($keyword);
                $this->assertAvailable();
                $isKeyword=($main[0]['_df_natale_origin']??'')==='keyword';
                if($isKeyword)$keywordItems=df_portal_collection_merge_items($main,$keywordItems);
                if(!$main||$isKeyword)$main=$keywordItems;
            }
            $nodeItems=$node===null?[]:$phase('node',fn()=>$node($main));
            $effective=$nodeItems?:$main;
            if($natale)$effective=df_portal_natale_primary_items($effective);
            $extra=$phase('alternative',fn()=>$keyword===null?$alternative($effective):$alternative($effective,$keywordItems));
            if($natale&&!$effective&&$extra){
                // Same bounded fallback as the Natale template.
                $effective=array_slice($extra,0,min(5,max(1,count($extra)-1)));
                foreach($effective as &$product)$product['_df_natale_origin']='keyword';unset($product);
                $extra=df_portal_catalog_exclude_asins($extra,array_column($effective,'asin'));
            }
            $result=['preflight'=>$before,'primary'=>$effective,'alternative'=>$extra,'slot_consumed'=>$this->pageStampConsumed];
            if($node!==null)$result['node']=$nodeItems;
            if($keyword!==null)$result['keyword']=$keywordItems;
            return $result;
        }catch(Throwable $e){$this->fail($e);throw $e;}
        finally{$this->pageActive=false;$this->pagePhase=null;}
    }
    public function pageSlotAvailable(): bool {
        $this->assertAvailable();return !$this->pageActive||!$this->pageStampConsumed;
    }
    /** Shared one-shot stamp authority; key is always derived from held scope. */
    private function ownedFixture(callable $authorizeScope,callable $work,string $phase): mixed {
        $this->assertAvailable();
        try{
            if(PHP_SAPI!=='cli'||$this->scope===null||$this->sql===null||!$this->active||$this->ownedFixtureActive||
                ($this->pageActive?($this->pagePhaseUsed||$this->pagePhase!==$phase):$this->ownedFixtureUsed))
                throw new DF_PortalSqlStateException('integration_pending');
            $key=$authorizeScope($this->scope);
            if($this->pageActive)$this->pagePhaseUsed=true;else $this->ownedFixtureUsed=true;
            $this->ownedFixtureActive=true;$this->ownedPhase=$phase;$this->ownedStampConfirmed=false;$observed=null;$written=false;$valid=true;
            $read=function()use($key,&$observed,&$valid):int{
                $this->assertAvailable();
                if(!$valid||$observed!==null||!$this->pageSlotAvailable()){$e=new DF_PortalSqlStateException('invalid_observation');$this->fail($e);throw $e;}
                try{$observed=$this->sql->observeNumber($key);$now=time();
                    if(($observed['value']??0)>$now||($observed['token']!==null&&($observed['token']->mtime>$now||$observed['token']->copiedAt>$now)))throw new DF_PortalSqlStateException('conflict');
                    return $observed['value']??0;
                }catch(Throwable $e){$this->fail($e);throw $e;}
            };
            $write=function(int $now)use($key,&$observed,&$written,&$valid):bool{
                $this->assertAvailable();
                try{
                    if(!$valid||$observed===null||$written||!$this->pageSlotAvailable()||$now<($observed['value']??0)||$now<($observed['token']?->mtime??0)||$now<($observed['token']?->copiedAt??0)||$now<=0||$now>time())throw new DF_PortalSqlStateException('invalid_observation');
                    $written=true;if($this->pageActive)$this->pageStampConsumed=true;$this->sql->setNumber($key,$observed['token'],$now,$now);$this->assertAvailable();$this->ownedStampConfirmed=true;return true;
                }catch(Throwable $e){$this->fail($e);throw $e;}
            };
            try{$result=$work($read,$write);$this->assertAvailable();return $result;}
            finally{$valid=false;$this->ownedStampConfirmed=false;$this->ownedFixtureActive=false;$this->ownedPhase=null;}
        }catch(Throwable $e){$this->fail($e);throw $e;}
    }
    public function mutation(string $path): DF_PortalStateMutation {
        $this->assertAvailable();
        try{return $this->sql===null?DF_PortalStateMutation::legacy($path):DF_PortalStateMutation::isolatedSqlTest($path,$this->sql,$this);}
        catch(Throwable $e){$this->fail($e);throw $e;}
    }
    public function structured(string $path): DF_PortalStructuredState {
        $this->assertAvailable();
        try{return $this->sql===null?DF_PortalStructuredState::legacy($path):DF_PortalStructuredState::isolatedSqlTest($path,$this->sql,$this);}
        catch(Throwable $e){$this->fail($e);throw $e;}
    }
    public function scheduler(): DF_PortalSchedulerObservation {
        $this->assertAvailable();
        if($this->sql===null)throw new LogicException('SQL staging only');
        return new DF_PortalSchedulerObservation($this->sql,$this);
    }
    public function numeric(string $path,?int $limit=null): int {return $this->mutation($path)->readNumber($limit);}
    public function retryJson(string $path): mixed {return $this->mutation($path)->readJson();}
    public function structuredRead(string $path): ?array {return $this->structured($path)->read();}
    /** Stage a cache-only recovery observation; never mutate a scheduler read-set
     * while a lifecycle is active. Only the held route's recovery key is allowed. */
    public function deferCompatibleRecovery(string $path,array $data): void {
        $this->assertAvailable();
        try{
            if(PHP_SAPI!=='cli'||$this->scope===null||$this->sql===null||!$this->active||!($this->ownedFixtureActive||$this->pageActive))throw new DF_PortalSqlStateException('integration_pending');
            $this->assertPath($path);$raw=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
            if(!is_string($raw)||!DF_PortalOperationalStateMigration::valid(basename($path),'recovery',$raw)||($data['storage']??null)!=='compatible_cache'||($data['next']??null)!==null||($data['snapshot_at']??null)!==0||$data['at']>time())throw new DF_PortalSqlStateException('invalid_payload');
            if(!isset($this->deferredRecovery[$path])){
                $state=$this->structured($path);$old=$state->read();
                if(($old['at']??0)>$data['at'])throw new DF_PortalSqlStateException('conflict');
                $this->deferredRecovery[$path]=[$state,$data];
            }else $this->deferredRecovery[$path][1]=$data;
        }catch(Throwable $e){$this->fail($e);throw $e;}
    }
    /** An actual later recovery write supersedes an earlier queued observation. */
    public function recoveryWritten(string $path): void {unset($this->deferredRecovery[$path]);}
    private function flushCompatibleRecovery(): void {
        foreach($this->deferredRecovery as $path=>[$state,$data]){
            $this->assertAvailable();$state->write($data,time());
        }
        $this->deferredRecovery=[];
    }
    /** SQL errors remain distinguishable from ordinary empty commercial results.
     * On failure, latch the SQL dispatch (even if a seam error was caught); never retry or switch to files.
     * Caller MUST keep business locks and use a boundary around all SQL work.
     * Legacy mode is not poisoned and unrelated exceptions are not swallowed. */
    public function boundary(callable $work): mixed {
        $this->assertAvailable();
        if($this->active){$error=new DF_PortalSqlStateException('reentrant');$this->fail($error);throw $error;}
        $this->active=true;
        try{$result=$work();$this->assertAvailable();$this->flushCompatibleRecovery();$this->assertAvailable();return $result;}
        catch(Throwable $e){$this->fail($e);throw $e;}
        finally{$this->deferredRecovery=[];$this->active=false;}
    }
}
