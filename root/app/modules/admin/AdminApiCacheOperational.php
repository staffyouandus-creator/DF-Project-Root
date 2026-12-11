<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccounts.php';
/** Read-only, explicit opt-in; never instantiate API clients or read OAuth tokens. */
final class DF_AdminApiCacheOperational {
    public static function allows(array $m,array $proof,array $config,int $now): bool {
        return ($config['operational_api_read']??false)===true && ($m['role']??null)==='administrator'
            && DF_AdminSecurity::permits($m['role'],'api.read') && DF_AdminAccounts::verified($m,$proof,$config,$now);
    }
    public static function report(array $m,array $proof,array $config,int $now,bool $inventory=false,?PDO $pdo=null,bool $operationalReconcile=false): array {
        if(!self::allows($m,$proof,$config,$now))throw new InvalidArgumentException('Accesso negato');
        // Only after authorization: initialize the internal context for guarded readers.
        if (!defined('DF_INTERNAL')) define('DF_INTERNAL',true);
        $root=dirname(__DIR__,2);
        require_once $root.'/modules/search-engine/services/ApiCacheSnapshotReader.php';
        require_once $root.'/services/PortalOfferPolicy.php';
        $provider=DF_ConfigRegistry::load('providers');
        $state=$root.'/modules/search-engine/runtime/state';
        foreach([$root.'/modules/search-engine/runtime',$state,$root.'/cache'] as $dir)if(is_link($dir))throw new RuntimeException('Directory non valida');
        require_once $root.'/modules/search-engine/services/MarketplaceFallbackPlan.php';
        require_once $root.'/modules/search-engine/services/CreatorsCredentials.php';
        require_once $root.'/modules/search-engine/services/ApiLoadBalancer.php';
        $cfg=(array)($provider['creators']??[]);
        $balancer=new DF_ApiLoadBalancer($cfg,static fn($market)=>DF_CreatorsCredentials::loadForMarketplace($cfg,$market));
        $providerForPreflight=$provider;
        $provider['creators']['budget']=$balancer->budgetConfig((array)($cfg['budget']??[]));
        $dfAffiliateContext='search';
        $markets=require $root.'/modules/search-engine/data/marketplaces.php';
        $aliases=[];
        foreach(array_keys((array)($cfg['marketplace']??[])) as $market){
            if(!is_string($market)||!preg_match('/^[A-Z]{2}$/D',$market)||!isset($markets[$market]))continue;
            $cred=DF_CreatorsCredentials::loadForMarketplace($cfg,$market);
            if(trim($cred['client_id'])===''||trim($cred['client_secret'])===''||!in_array($cred['credential_version'],['3.1','3.2','3.3'],true))continue;
            $key=DF_ApiBudget::profileKey(trim($cred['client_id']));if(!isset($aliases[$key]))$aliases[$key]='P'.(count($aliases)+1);
        }
        $report=DF_ApiCacheSnapshotReader::snapshot($state,$root.'/cache',$provider,true,$balancer->accounting(),$aliases);
        require_once $root.'/modules/search-engine/services/ApiFailureReader.php';
        $report['failure_intelligence']=DF_ApiFailureReader::read($root.'/modules/search-engine/runtime/diagnostics');
        $report['load_balancer']['strategy']=$cfg['load_balancer']['strategy']??'adaptive';
        $report['load_balancer']['routes']=[];
        foreach(array_keys((array)($cfg['marketplace']??[])) as $target){$rows=$balancer->candidates($target);if($rows)$report['load_balancer']['routes'][$target]=array_map(static fn($row)=>['source'=>$row['source'],'group'=>$row['group']],$rows);}
        $report['fallback_plan']=DF_MarketplaceFallbackPlan::build($provider,$markets,$report,static function(string $market)use($provider):array {
            return DF_CreatorsCredentials::loadForMarketplace((array)($provider['creators']??[]),$market);
        });
        $active=array_keys(array_filter((array)($provider['comparison_ui']['enabled_marketplaces']??[]),static fn($v)=>$v===true));
        // Filter display only: retain global totals and count hidden-market attempts.
        $hidden=array_diff_key($report['marketplaces'],array_flip($active));
        $report['hidden_market_attempts']=array_sum(array_column($hidden,'calls_consumed'));
        $report['marketplaces']=array_intersect_key($report['marketplaces'],array_flip($active));
        $report['fallback_plan']['rows']=array_intersect_key($report['fallback_plan']['rows'],array_flip($active));
        foreach($report['fallback_plan']['rows'] as &$row)$row['alternatives']=array_values(array_intersect($row['alternatives'],$active));unset($row);
        $report['load_balancer']['routes']=array_intersect_key($report['load_balancer']['routes'],array_flip($active));
        require_once $root.'/modules/search-engine/services/ApiLoadBalancerPreflight.php';
        $report['balancer_preflight']=DF_ApiLoadBalancerPreflight::inspect($providerForPreflight,$active,$report['fallback_plan']['rows'],$state.'/creators-budget.json',static fn($market)=>DF_CreatorsCredentials::loadForMarketplace($cfg,$market));
        $settings=df_portal_refresh_settings();
        $report['economy_mode']=!empty($settings['economy_mode']??true);
        // A budget from yesterday resets logically; it is not evidence of observed requests today.
        $report['metrics_known']=$report['budget']['state']==='current';
        if($inventory){require_once $root.'/services/PortalCacheInventory.php';$report['cache_inventory']=DF_PortalCacheInventory::scan($root.'/cache',$now);$report['cache_inventory']['maintenance']=DF_PortalCacheInventory::status($root.'/cache');}
        if($inventory&&$pdo!==null){require_once $root.'/services/PortalCacheSchema.php';$report['cache_inventory']['database_foundation']=DF_PortalCacheSchema::inspect($pdo);
            require_once $root.'/services/PortalSnapshotStorage.php';
            $report['cache_inventory']['snapshot_storage']=DF_PortalSnapshotStorage::instance()->mode();
            if($report['cache_inventory']['database_foundation']['state']==='ready'){
                try{$report['cache_inventory']['sql_counts']=$pdo->query("SELECT kind,market,COUNT(*) AS n,SUM(expires_at >= UNIX_TIMESTAMP() AND fetched_at <= UNIX_TIMESTAMP()) AS fresh FROM df_cache_snapshots GROUP BY kind,market ORDER BY kind,market LIMIT 28")->fetchAll(PDO::FETCH_ASSOC);}catch(Throwable $e){$report['cache_inventory']['sql_counts']=null;}
                if(in_array($report['cache_inventory']['snapshot_storage'],['file','mirror'],true)){
                    require_once $root.'/services/PortalCacheMigration.php';
                    $report['cache_inventory']['sql_parity']=DF_PortalCacheMigration::compare($pdo,$root.'/cache',$now);
                }
            }}
        if($inventory&&$pdo!==null){
            require_once $root.'/services/PortalOperationalStateMigration.php';
            require_once $root.'/services/PortalMarketLockGuard.php';
            require_once $root.'/services/PortalRuntimeState.php';
            $report['cache_inventory']['operational_mode']=DF_PortalRuntimeState::configuredMode();
            $report['cache_inventory']['market_lock_mode']=DF_PortalMarketLockGuard::configuredMode();
            $state=DF_PortalOperationalStateMigration::schema($pdo);
            $report['cache_inventory']['state_schema']=$state;
            if($state['state']==='ready')$report['cache_inventory']['state_parity']=DF_PortalOperationalStateMigration::compare($pdo,$root.'/cache');
        }
        if($operationalReconcile){
            require_once $root.'/services/PortalOperationalStateMigration.php';
            require_once $root.'/services/PortalMarketLockGuard.php';
            require_once $root.'/services/PortalRuntimeState.php';
            // Reuse an explicitly requested inventory scan rather than repeating it.
            $schema=$report['cache_inventory']['state_schema']??($pdo!==null?DF_PortalOperationalStateMigration::schema($pdo):['state'=>'unavailable','rows'=>null,'bytes'=>null]);
            $reconciliation=[
                'state_schema'=>$schema,
                'authority_mode'=>DF_PortalAuthorityMode::read(dirname($root)),
                'operational_mode'=>DF_PortalRuntimeState::configuredMode(),
                'market_lock_mode'=>DF_PortalMarketLockGuard::configuredMode(),
                'parity'=>null,
            ];
            if($pdo!==null&&$schema['state']==='ready')$reconciliation['parity']=$report['cache_inventory']['state_parity']??DF_PortalOperationalStateMigration::compare($pdo,$root.'/cache');
            if($pdo!==null){
                require_once $root.'/services/PortalOperationalConfigShadow.php';
                require_once __DIR__.'/AdminOperationalConfig.php';
                $configRepo=new DF_PortalOperationalConfigShadow($pdo);
                // Separate settings authority from R16 commercial authority; never infer it from shadow parity.
                try{require_once $root.'/services/SettingsRuntime.php';$reconciliation['config_authority']=DF_SettingsRuntime::mode($pdo);}catch(Throwable $e){$reconciliation['config_authority']='unavailable';}
                $reconciliation['config_schema']=$configRepo->schemaLive();
                $reconciliation['config_parity']=[];
                if($reconciliation['config_schema']==='ready')foreach(['offers','provider'] as $kind)$reconciliation['config_parity'][$kind]=$configRepo->compareLive($kind,static fn()=>DF_AdminOperationalConfig::effectiveProjectionSource($kind));
            }
            $report['operational_reconciliation']=$reconciliation;
        }
        return $report;
    }
}
