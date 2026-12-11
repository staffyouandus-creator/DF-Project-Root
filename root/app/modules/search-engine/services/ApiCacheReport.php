<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL') || PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/ApiCacheSnapshotReader.php';
/** CLI-only compatibility facade. */
final class DF_ApiCacheReport extends DF_ApiCacheSnapshotReader {
    public static function snapshot(string $stateDirectory,string $portalDirectory,array $provider,bool $bounded=false,array $groupAccounting=[],array $profileAliases=[]): array {
        $cfg=(array)($provider['creators']??[]);
        if(($cfg['load_balancer']['enabled']??false)===true){
            require_once __DIR__.'/ApiLoadBalancer.php';require_once __DIR__.'/CreatorsCredentials.php';
            $lb=new DF_ApiLoadBalancer($cfg,static fn($market)=>DF_CreatorsCredentials::loadForMarketplace($cfg,$market));
            $provider['creators']['budget']=$lb->budgetConfig((array)($cfg['budget']??[]));$groupAccounting=$lb->accounting();
        }
        return parent::snapshot($stateDirectory,$portalDirectory,$provider,$bounded,$groupAccounting,$profileAliases);
    }
}
