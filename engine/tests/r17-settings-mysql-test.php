<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable opt-in required');
$root=$argv[1]??throw new RuntimeException('Fixture root required');
require $root.'/app/services/PortalOperationalConfigShadow.php';require $root.'/app/config/Config.php';require_once $root.'/app/modules/admin/AdminSettingsMigration.php';require_once $root.'/app/modules/admin/AdminSettingsProvision.php';require_once $root.'/app/services/SettingsMigrationCoordinator.php';
// Configuration maps have named keys; preserve list ordering and all scalar types.
function canonical(mixed $v):mixed{if(!is_array($v))return $v;if(!array_is_list($v))ksort($v,SORT_STRING);foreach($v as $k=>$x)$v[$k]=canonical($x);return $v;}
function conn():PDO{
    $p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    if($p->query('SELECT DATABASE()')->fetchColumn()!=='df_r17_ci')throw new RuntimeException('Wrong database');return $p;
}
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function throws(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException($label);}
$p=conn();$p2=conn();$allow=static fn($domain,$actor)=>in_array($actor,[1,2],true);
$repo=new DF_SettingsRepository($p,$allow);$other=new DF_SettingsRepository($p2,$allow);
$offerPreview=['economy_mode'=>true,'snapshot_storage'=>'mirror'];$providerPreview=['mode'=>'hybrid','private_marker'=>'NEVER_EXPORT'];$forwardPreview=['search_percent'=>60,'compare_percent'=>30,'portal_percent'=>10,'fallback_delay_ms'=>2500,'enabled'=>true,'loader_enabled'=>false,'default_locale'=>'it','private_marker'=>'NEVER_EXPORT_FORWARD'];
$previewSource=static function($kind)use(&$offerPreview,&$providerPreview,&$forwardPreview):array{return match($kind){'offers'=>$offerPreview,'provider'=>$providerPreview,'forward'=>$forwardPreview,default=>throw new InvalidArgumentException('Unknown source domain')};};
$preview=DF_AdminSettingsMigration::report($p,$previewSource);
ck($preview['schema']==='missing'&&$preview['domains']['offers']['explicit']===1&&$preview['domains']['offers']['residual']===1&&$preview['domains']['provider']['explicit']===1&&$preview['domains']['forward']['explicit']===7,'preview missing schema and all 34 typed settings counts');
ck(!str_contains(json_encode($preview),'NEVER_EXPORT'),'preview redacted');
 // Verify partial-schema refusal, then exercise the same provisioner used by the Admin POST.
$p->exec('CREATE TABLE df_settings_scope (domain VARBINARY(32) NOT NULL PRIMARY KEY,revision BIGINT UNSIGNED NOT NULL DEFAULT 0,payload_sha256 BINARY(32) NULL) ENGINE=InnoDB');
ck(DF_AdminSettingsMigration::report($p,$previewSource)['schema']==='partial','partial schema refused');$p->exec('DROP TABLE df_settings_scope');
DF_AdminSettingsProvision::prepare($p,$previewSource);
ck(DF_AdminSettingsMigration::report($p,$previewSource)['schema']==='ready','Admin provisioner creates and verifies complete four-table schema');
// Compare the standalone candidate DDL with the protected Admin provisioner on a clean disposable schema.
foreach(['df_settings_revisions','df_settings','df_settings_scope','df_settings_schema_version'] as $table)$p->exec('DROP TABLE '.$table);
$sql=file_get_contents(__DIR__.'/../migrations/mysql/r17-settings-candidate-NOT-FOR-DEPLOY.sql');foreach(explode(';',$sql) as $statement)if(trim($statement)!=='')$p->exec($statement);
$preview=DF_AdminSettingsMigration::report($p,$previewSource);
ck($preview['schema']==='ready'&&$preview['domains']['offers']['sql']==='uninitialized'&&$preview['domains']['provider']['sql']==='uninitialized'&&$preview['domains']['forward']['sql']==='uninitialized','four-table SQL candidate and three domain scopes verified');
$p->exec('ALTER TABLE df_settings ADD COLUMN fixture_incompatible INT NULL');
ck(DF_AdminSettingsMigration::report($p,$previewSource)['schema']==='incompatible','unexpected columns refused');
$p->exec('ALTER TABLE df_settings DROP COLUMN fixture_incompatible');
ck($repo->read('offers')===['revision'=>0,'values'=>[]]&&$repo->read('forward')===['revision'=>0,'values'=>[]],'uninitialized offers and forward scopes');
throws(fn()=>$repo->effective('offers',[],[]),'no read of uninitialized scope');
// Exercise the real Admin migration coordinator: token-bound import under the shared advisory lock, without authority cutover.
$keyHex=str_repeat('a',64);$coordinator=new DF_SettingsMigrationCoordinator($p,$allow,$keyHex);
$forwardPlan=$coordinator->preview('forward',1,$previewSource,'initialize');ck($forwardPlan['rows']===7&&$forwardPlan['revision']===0,'Admin preflight approves seven forward settings');
$forwardImported=$coordinator->initializeApproved('forward',1,$previewSource,$forwardPlan['token']);ck($forwardImported['revision']===1&&$forwardImported['rows']===7,'Admin coordinator imports forward domain');
ck(!DF_SettingsRuntime::active('forward',$p),'shadow import does not change file authority');
$forwardSql=$repo->read('forward');ck(count($forwardSql['values'])===7&&$forwardSql['values']['search_percent']===60&&$forwardSql['values']['default_locale']==='it','forward typed values persisted');
$forwardParts=DF_SettingsRepository::splitLocal('forward',$forwardPreview);ck($forwardParts['residual']['private_marker']==='NEVER_EXPORT_FORWARD','forward residual remains outside SQL');
$forwardEffective=$repo->effective('forward',['search_percent'=>50,'compare_percent'=>25,'portal_percent'=>25,'fallback_delay_ms'=>1000,'enabled'=>false,'loader_enabled'=>true,'default_locale'=>'en'],$forwardParts['residual']);
ck($forwardEffective['search_percent']===60&&$forwardEffective['default_locale']==='it'&&$forwardEffective['private_marker']==='NEVER_EXPORT_FORWARD','forward effective overlay preserves residual file values');
$stalePlan=$coordinator->preview('forward',1,$previewSource,'reconcile');$forwardPreview['fallback_delay_ms']=3000;
throws(fn()=>$coordinator->reconcileApproved('forward',1,$previewSource,$stalePlan['token']),'stale reconciliation token rejected after source change');$forwardPreview['fallback_delay_ms']=2500;
ck($repo->read('forward')===$forwardSql,'stale reconciliation leaves SQL unchanged');
throws(fn()=>DF_SettingsRepository::normalize('forward',['search_percent'=>60]),'incomplete forward share set rejected');
throws(fn()=>DF_SettingsRepository::normalize('forward',['search_percent'=>60,'compare_percent'=>30,'portal_percent'=>9]),'forward shares must total 100');
throws(fn()=>DF_SettingsRepository::normalize('forward',['fallback_delay_ms'=>499]),'forward numeric lower bound enforced');
throws(fn()=>DF_SettingsRepository::normalize('forward',['default_locale'=>'xx']), 'forward locale allowlist enforced');
$empty=$repo->replace('offers',0,[],1);ck($empty===['revision'=>1,'values'=>[]],'explicit empty initialized');
ck($repo->replace('offers',1,[],1)===$empty,'empty no-op');
$offer=['economy_mode'=>false,'min_market_refresh_interval_seconds'=>0,'max_homepage_products'=>50,'max_queries_per_refresh'=>6,'max_category_queries_per_refresh'=>5,'max_collection_queries_per_refresh'=>6,'min_saving_percent'=>20,'max_products_per_theme'=>4];
$o=$repo->replace('offers',1,$offer,1);ck($o['revision']===2&&count($o['values'])===8,'all eight offer fields');ck($o['values']['economy_mode']===false&&$o['values']['min_market_refresh_interval_seconds']===0,'false/zero fidelity');
$pv=['mode'=>'hybrid','fallback_on_error'=>true,'diagnostics.enabled'=>true,'diagnostics.retention_days'=>14,'creators.enabled'=>true,'creators.features.search'=>true,'creators.features.get_items'=>false,'creators.features.comparison'=>true,'creators.budget.max_tpd'=>0,'creators.budget.daily_cap_disabled'=>true,'creators.budget.daily_safety_margin'=>0.99,'creators.budget.search_reserve_ratio'=>0,'creators.cache.offers_ttl'=>300,'creators.comparison.max_live_marketplaces'=>7,'creators.comparison.verified_cross_asin_search'=>false,'endpoint_rate_limit.max_requests'=>10,'endpoint_rate_limit.window_seconds'=>60,'comparison_rate_limit.max_requests'=>12,'comparison_rate_limit.window_seconds'=>90];
$pv+=DF_SettingsLoadBalancer::encode(['enabled'=>false,'quotas_confirmed'=>false,'strategy'=>'adaptive','total_max_tpd'=>0]);$pr=$repo->replace('provider',0,$pv,2);ck($pr['revision']===1&&count(DF_SettingsRepository::scalarRows($pr['values']))===19&&isset($pr['values']['lb.strategy']),'19 provider scalars plus typed Load Balancer rows');ck($pr['values']['creators.budget.search_reserve_ratio']===0.0&&$pr['values']['mode']==='hybrid','typed ratios and enum');
ck($other->read('provider')===$pr&&$other->read('offers')===$o,'independent connections and domains');
$forwardValues=$forwardSql['values'];$source=static fn($kind)=>DF_SettingsRepository::expand($kind,$kind==='offers'?$o['values']:($kind==='provider'?$pr['values']:$forwardValues))+['fixture_private'=>'SECRET_NEVER_RETURNED'];
$beforeCount=(int)$p->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn();
$preview=DF_AdminSettingsMigration::report($p,$source);
ck($preview['schema']==='ready'&&$preview['domains']['offers']['sql']==='identical'&&$preview['domains']['provider']['sql']==='identical'&&$preview['domains']['forward']['sql']==='identical','identical three domains');
ck($preview['domains']['offers']['explicit']===8&&$preview['domains']['provider']['explicit']===19&&$preview['domains']['provider']['policy_rows']>0&&$preview['domains']['forward']['explicit']===7,'exact 34 scalar counts plus separate Load Balancer rows');
ck(!str_contains(json_encode($preview),'SECRET_NEVER_RETURNED'),'residual values not returned');
$diff=DF_AdminSettingsMigration::report($p,static fn($k)=>$k==='offers'?['economy_mode'=>true]:[]);
ck($diff['domains']['offers']['sql']==='different'&&$diff['domains']['provider']['source']==='valid'&&$diff['domains']['provider']['explicit']===0,'different and empty source');
$reads=0;$unstable=DF_AdminSettingsMigration::report($p,static function($k)use(&$reads){return $k==='offers'?['economy_mode'=>(++$reads===1)]:[];});
ck($unstable['domains']['offers']['source']==='changed'&&$unstable['domains']['offers']['sql']==='not_checked','changed source refuses comparison');
$bad=DF_AdminSettingsMigration::report($p,static fn($k)=>$k==='offers'?['economy_mode'=>2]:[]);
ck($bad['domains']['offers']['source']==='invalid'&&$bad['domains']['offers']['explicit']===null,'invalid source refuses comparison');
ck((int)$p->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn()===$beforeCount&&$other->read('offers')===$o&&$other->read('provider')===$pr&&$other->read('forward')===$forwardSql,'preview has no data changes');
$base=['creators'=>['budget'=>['max_tpd'=>500],'other'=>['keep'=>true],'load_balancer'=>['enabled'=>true]],'mode'=>'legacy'];
$nonMigrated=['creators'=>['other'=>['keep'=>true]]];
$e=$repo->effective('provider',$base,$nonMigrated);ck($e['creators']['budget']['max_tpd']===0&&$e['creators']['other']['keep']===true&&$e['creators']['load_balancer']['enabled']===false,'effective nested overlay with SQL-owned Load Balancer');
ck($repo->effective('offers',['economy_mode'=>true],['snapshot_storage'=>'mirror'])['snapshot_storage']==='mirror','protected R16 mode preserved');
$legacy=DF_SettingsRepository::expand('provider',$pr['values']);
$legacy['creators']['other_private_field']='FIXTURE_RESIDUAL_DO_NOT_STORE';
$parts=DF_SettingsRepository::splitLocal('provider',$legacy);
ck($parts['values']===$pr['values'],'exact ownership extraction with typed Load Balancer codec');
ck(!isset($parts['residual']['creators']['load_balancer'])&&$parts['residual']['creators']['other_private_field']==='FIXTURE_RESIDUAL_DO_NOT_STORE','Load Balancer is SQL-owned while unrelated private fields remain residual');
ck(canonical($repo->effective('provider',$base,$parts['residual']))===canonical(DF_ConfigRegistry::mergeOverrides($base,$legacy)),'source to SQL effective parity (named-map order only)');
ck((int)$p->query("SELECT COUNT(*) FROM df_settings WHERE value_json LIKE '%FIXTURE_RESIDUAL_DO_NOT_STORE%'")->fetchColumn()===0,'residual not persisted');
throws(fn()=>$repo->effective('provider',$base,$legacy),'legacy owned keys rejected');
throws(fn()=>DF_SettingsRepository::splitLocal('provider',['creators'=>['budget'=>false]]),'malformed residual structure rejected');
foreach([['offers',['economy_mode'=>1]],['offers',['max_homepage_products'=>51]],['offers',['snapshot_storage'=>'mysql']],['provider',['creators.client_secret'=>'secret']],['provider',['mode'=>'invalid']],['provider',['creators.budget.daily_safety_margin'=>NAN]],['provider',['creators'=>true,'creators.enabled'=>true]],['provider',['creators.enabled'=>true,'creators.unknown'=>false]]] as [$d,$v])throws(fn()=>$repo->replace($d,$repo->read($d)['revision'],$v,1),'invalid field/type rejected');
throws(fn()=>$repo->replace('offers',2,$offer,99),'unauthorized writer');throws(fn()=>$repo->replace('offers',1,$offer,1),'stale writer');
ck($repo->read('offers')===$o,'rejected writes unchanged');
$p->beginTransaction();$p->query("SELECT revision FROM df_settings_scope WHERE domain='offers' FOR UPDATE")->closeCursor();
$p2->exec('SET SESSION innodb_lock_wait_timeout=1');
ck($other->read('offers')===$o,'reader sees committed scope under lock');
$offer['max_homepage_products']=49;$blocked=false;try{$other->replace('offers',2,$offer,2);}catch(PDOException $ex){$blocked=($ex->errorInfo[1]??null)===1205;}
ck($blocked,'real concurrent row lock timeout');$p->rollBack();ck($other->read('offers')===$o,'lock timeout leaves no partial writes');
$next=$other->replace('offers',2,$offer,2);ck($next['revision']===3&&$next['values']['max_homepage_products']===49,'retry after release');
$reset=$repo->restore('offers',3,1,1);ck($reset===['revision'=>4,'values'=>[]],'restore empty as new revision');ck($repo->effective('offers',['economy_mode'=>true,'max_homepage_products'=>25],['snapshot_storage'=>'mirror'])['max_homepage_products']===25,'reset returns to defaults');throws(fn()=>$repo->effective('offers',['max_homepage_products'=>25],['max_homepage_products'=>50]),'reset cannot fall back to stale file value');
$restore=$repo->restore('offers',4,2,2);ck($restore['revision']===5&&$restore['values']===$o['values'],'restore populated settings');
$p->exec("UPDATE df_settings SET value_json='48' WHERE domain='offers' AND setting_key='max_homepage_products'");
throws(fn()=>$repo->read('offers'),'corrupt data rejected');throws(fn()=>$repo->replace('offers',5,$offer,1),'corrupt source cannot be overwritten');
$p->exec("UPDATE df_settings SET value_json='50' WHERE domain='offers' AND setting_key='max_homepage_products'");
ck($repo->read('offers')===$restore,'fixture repair only');
$p->exec("INSERT INTO df_settings_revisions(domain,revision,actor_id,payload,payload_sha256) SELECT domain,6,actor_id,payload,payload_sha256 FROM df_settings_revisions WHERE domain='offers' AND revision=5");
throws(fn()=>$repo->replace('offers',5,$offer,1),'history insert failure rolls back');ck($other->read('offers')===$restore,'atomic rollback');
$p->exec("UPDATE df_settings_revisions SET payload_sha256=REPEAT('x',32) WHERE domain='offers' AND revision=2");
throws(fn()=>$repo->restore('offers',5,2,1),'history digest mismatch');ck($other->read('provider')===$pr,'provider unchanged by offers failure');
echo "PASS $n unified typed SQL settings assertions (34 fields, three domains, Admin coordinator, lock contention, empty reset and revision restore)\n";
