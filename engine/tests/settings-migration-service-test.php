<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL opt-in required');
$root=$argv[1]??throw new RuntimeException('Fixture root required');
require $root.'/app/services/PortalOperationalConfigShadow.php'; require $root.'/app/config/Config.php';
require __DIR__.'/../src/Database/SettingsRepository.php'; require __DIR__.'/../src/Database/SettingsMigrationService.php';
$user=getenv('DF_R17_MYSQL_USER')?:'root';$password=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$server=new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$db='df_v3711_settings_ci';$server->exec('DROP DATABASE IF EXISTS `'.$db.'`');$server->exec('CREATE DATABASE `'.$db.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db.';charset=utf8mb4',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$n=0;$check=static function(bool $ok,string $label)use(&$n):void{if(!$ok)throw new RuntimeException('FAIL '.$label);$n++;};
$throws=static function(callable $fn,string $label)use($check):void{try{$fn();}catch(Throwable){$check(true,$label);return;}throw new RuntimeException('FAIL '.$label);};
try {
 $sql=file_get_contents(__DIR__.'/../migrations/mysql/r17-settings-candidate-NOT-FOR-DEPLOY.sql'); foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$p->exec($statement);
 $allow=static fn(string $domain,int $actor):bool=>in_array($actor,[1,2],true); $repo=new DF_SettingsRepository($p,$allow); $service=new DF_SettingsMigrationService($repo);
 $offers=['economy_mode'=>true,'min_market_refresh_interval_seconds'=>0,'max_homepage_products'=>50,'max_queries_per_refresh'=>6,'max_category_queries_per_refresh'=>5,'max_collection_queries_per_refresh'=>6,'min_saving_percent'=>20,'max_products_per_theme'=>4,'legacy_private'=>'DO_NOT_STORE_OFFERS'];
 $providerValues=['mode'=>'hybrid','fallback_on_error'=>true,'diagnostics.enabled'=>true,'diagnostics.retention_days'=>14,'creators.enabled'=>true,'creators.features.search'=>true,'creators.features.get_items'=>false,'creators.features.comparison'=>true,'creators.budget.max_tpd'=>0,'creators.budget.daily_cap_disabled'=>true,'creators.budget.daily_safety_margin'=>0.99,'creators.budget.search_reserve_ratio'=>0,'creators.cache.offers_ttl'=>300,'creators.comparison.max_live_marketplaces'=>7,'creators.comparison.verified_cross_asin_search'=>false,'endpoint_rate_limit.max_requests'=>10,'endpoint_rate_limit.window_seconds'=>60,'comparison_rate_limit.max_requests'=>12,'comparison_rate_limit.window_seconds'=>90];
 $provider=DF_SettingsRepository::expand('provider',$providerValues)+['legacy_private'=>['token'=>'DO_NOT_STORE_PROVIDER']];
 $source=static fn(string $domain):array=>$domain==='offers'?$offers:$provider;
 $throws(fn()=>$service->importShadow('offers',$source,0,1,false),'explicit approval is mandatory'); $check($repo->read('offers')===['revision'=>0,'values'=>[]],'no write without explicit approval');
 $reads=0;$unstable=static function(string $domain)use(&$reads,$offers):array{$reads++;return $reads===1?$offers:$offers+['changed_during_import'=>true];};
 $throws(fn()=>$service->importShadow('offers',$unstable,0,1,true),'source change before import is refused'); $check($repo->read('offers')===['revision'=>0,'values'=>[]],'unstable source leaves SQL untouched');
 $throws(fn()=>$service->importShadow('offers',$source,0,99,true),'repository authorization still enforced'); $check($repo->read('offers')===['revision'=>0,'values'=>[]],'unauthorized import leaves SQL untouched');
 $offerResult=$service->importShadow('offers',$source,0,1,true); $check($offerResult['status']==='imported'&&$offerResult['revision']===1&&$offerResult['imported_fields']===8,'offers shadow import writes exactly eight owned fields');
 $check($offerResult['residual_fields']===1,'offers residual count reported without values');
 $expectedOffers=DF_SettingsRepository::splitLocal('offers',$offers)['values']; $check($repo->read('offers')['values']===$expectedOffers,'offers SQL values match owned source');
 $again=$service->importShadow('offers',$source,1,1,true); $check($again['status']==='identical'&&$again['revision']===1&&$again['imported_fields']===0,'repeat import is idempotent');
 $throws(fn()=>$service->importShadow('offers',$source,0,1,true),'stale expected revision rejected');
 $changed=$offers;$changed['max_homepage_products']=49;$different=static fn(string $domain):array=>$changed;
 $throws(fn()=>$service->importShadow('offers',$different,1,1,true),'different initialized shadow requires reconciliation'); $check($repo->read('offers')['values']['max_homepage_products']===50,'conflicting shadow remains unchanged');
 $providerResult=$service->importShadow('provider',$source,0,2,true); $check($providerResult['status']==='imported'&&$providerResult['imported_fields']===19,'provider shadow import writes 19 owned fields');
 $check($providerResult['residual_fields']===1,'provider residual count only');
 $private=(int)$p->query("SELECT COUNT(*) FROM df_settings WHERE value_json LIKE '%DO_NOT_STORE%'")->fetchColumn(); $history=(int)$p->query("SELECT COUNT(*) FROM df_settings_revisions WHERE payload LIKE '%DO_NOT_STORE%'")->fetchColumn();
 $check($private===0&&$history===0,'non-owned private fields never enter SQL or revision history'); $actualProvider=$repo->read('provider')['values'];$expectedProvider=DF_SettingsRepository::normalize('provider',$providerValues);ksort($actualProvider,SORT_STRING);ksort($expectedProvider,SORT_STRING);$check($actualProvider===$expectedProvider,'provider SQL values match exact typed ownership');
 echo 'PASS '.$n.' explicit settings shadow-import assertions; 27 owned fields; no authority cutover'.PHP_EOL;
} finally { $p=null;$server->exec('DROP DATABASE IF EXISTS `'.$db.'`'); }
