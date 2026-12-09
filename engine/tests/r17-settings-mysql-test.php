<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable opt-in required');
$root=$argv[1]??throw new RuntimeException('Fixture root required');
require $root.'/app/services/PortalOperationalConfigShadow.php';require $root.'/app/config/Config.php';require_once $root.'/app/modules/admin/AdminSettingsMigration.php';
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
$previewSource=static fn($kind)=>$kind==='offers'?['economy_mode'=>true,'snapshot_storage'=>'mirror']:['mode'=>'hybrid','private_marker'=>'NEVER_EXPORT'];
$preview=DF_AdminSettingsMigration::report($p,$previewSource);
ck($preview['schema']==='missing'&&$preview['domains']['offers']['explicit']===1&&$preview['domains']['offers']['residual']===1,'preview missing schema and validated counts');
ck(!str_contains(json_encode($preview),'NEVER_EXPORT'),'preview redacted');
 // Candidate DDL executed solely in the fresh disposable database, never on live.
$sql=file_get_contents(__DIR__.'/../migrations/mysql/r17-settings-candidate-NOT-FOR-DEPLOY.sql');
$step=0;foreach(explode(';',$sql) as $statement)if(trim($statement)!==''){$p->exec($statement);if(++$step===1)ck(DF_AdminSettingsMigration::report($p,$previewSource)['schema']==='partial','partial schema');}
$preview=DF_AdminSettingsMigration::report($p,$previewSource);
ck($preview['schema']==='ready'&&$preview['domains']['offers']['sql']==='uninitialized','schema verified without initialization');
$p->exec('ALTER TABLE df_settings ADD COLUMN fixture_incompatible INT NULL');
ck(DF_AdminSettingsMigration::report($p,$previewSource)['schema']==='incompatible','unexpected columns refused');
$p->exec('ALTER TABLE df_settings DROP COLUMN fixture_incompatible');
ck($repo->read('offers')===['revision'=>0,'values'=>[]],'uninitialized offers');
throws(fn()=>$repo->effective('offers',[],[]),'no read of uninitialized scope');
$empty=$repo->replace('offers',0,[],1);ck($empty===['revision'=>1,'values'=>[]],'explicit empty initialized');
ck($repo->replace('offers',1,[],1)===$empty,'empty no-op');
$offer=['economy_mode'=>false,'min_market_refresh_interval_seconds'=>0,'max_homepage_products'=>50,'max_queries_per_refresh'=>6,'max_category_queries_per_refresh'=>5,'max_collection_queries_per_refresh'=>6,'min_saving_percent'=>20,'max_products_per_theme'=>4];
$o=$repo->replace('offers',1,$offer,1);ck($o['revision']===2&&count($o['values'])===8,'all eight offer fields');ck($o['values']['economy_mode']===false&&$o['values']['min_market_refresh_interval_seconds']===0,'false/zero fidelity');
$pv=['mode'=>'hybrid','fallback_on_error'=>true,'diagnostics.enabled'=>true,'diagnostics.retention_days'=>14,'creators.enabled'=>true,'creators.features.search'=>true,'creators.features.get_items'=>false,'creators.features.comparison'=>true,'creators.budget.max_tpd'=>0,'creators.budget.daily_cap_disabled'=>true,'creators.budget.daily_safety_margin'=>0.99,'creators.budget.search_reserve_ratio'=>0,'creators.cache.offers_ttl'=>300,'creators.comparison.max_live_marketplaces'=>7,'creators.comparison.verified_cross_asin_search'=>false,'endpoint_rate_limit.max_requests'=>10,'endpoint_rate_limit.window_seconds'=>60,'comparison_rate_limit.max_requests'=>12,'comparison_rate_limit.window_seconds'=>90];
$pr=$repo->replace('provider',0,$pv,2);ck($pr['revision']===1&&count($pr['values'])===19,'19 provider fields');ck($pr['values']['creators.budget.search_reserve_ratio']===0.0&&$pr['values']['mode']==='hybrid','typed ratios and enum');
ck($other->read('provider')===$pr&&$other->read('offers')===$o,'independent connections and domains');
$source=static fn($kind)=>DF_SettingsRepository::expand($kind,$kind==='offers'?$o['values']:$pr['values'])+['fixture_private'=>'SECRET_NEVER_RETURNED'];
$beforeCount=(int)$p->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn();
$preview=DF_AdminSettingsMigration::report($p,$source);
ck($preview['schema']==='ready'&&$preview['domains']['offers']['sql']==='identical'&&$preview['domains']['provider']['sql']==='identical','identical two domains');
ck($preview['domains']['offers']['explicit']===8&&$preview['domains']['provider']['explicit']===19,'exact typed counts');
ck(!str_contains(json_encode($preview),'SECRET_NEVER_RETURNED'),'residual values not returned');
$diff=DF_AdminSettingsMigration::report($p,static fn($k)=>$k==='offers'?['economy_mode'=>true]:[]);
ck($diff['domains']['offers']['sql']==='different'&&$diff['domains']['provider']['source']==='valid'&&$diff['domains']['provider']['explicit']===0,'different and empty source');
$reads=0;$unstable=DF_AdminSettingsMigration::report($p,static function($k)use(&$reads){return $k==='offers'?['economy_mode'=>(++$reads===1)]:[];});
ck($unstable['domains']['offers']['source']==='changed'&&$unstable['domains']['offers']['sql']==='not_checked','changed source refuses comparison');
$bad=DF_AdminSettingsMigration::report($p,static fn($k)=>$k==='offers'?['economy_mode'=>2]:[]);
ck($bad['domains']['offers']['source']==='invalid'&&$bad['domains']['offers']['explicit']===null,'invalid source refuses comparison');
ck((int)$p->query('SELECT COUNT(*) FROM df_settings_revisions')->fetchColumn()===$beforeCount&&$other->read('offers')===$o&&$other->read('provider')===$pr,'preview has no data changes');
$base=['creators'=>['budget'=>['max_tpd'=>500],'other'=>['keep'=>true]],'mode'=>'legacy'];
$nonMigrated=['creators'=>['load_balancer'=>['enabled'=>false]]];
$e=$repo->effective('provider',$base,$nonMigrated);ck($e['creators']['budget']['max_tpd']===0&&$e['creators']['other']['keep']===true&&$e['creators']['load_balancer']['enabled']===false,'effective nested overlay');
ck($repo->effective('offers',['economy_mode'=>true],['snapshot_storage'=>'mirror'])['snapshot_storage']==='mirror','protected R16 mode preserved');
$legacy=DF_SettingsRepository::expand('provider',$pr['values']);
$legacy['creators']['load_balancer']=['enabled'=>false,'groups'=>['fixture'=>['max_tpd'=>500]]];
$legacy['creators']['other_private_field']='FIXTURE_RESIDUAL_DO_NOT_STORE';
$parts=DF_SettingsRepository::splitLocal('provider',$legacy);
ck($parts['values']===$pr['values'],'exact ownership extraction against R16 projection');
ck($parts['residual']['creators']['load_balancer']===$legacy['creators']['load_balancer']&&$parts['residual']['creators']['other_private_field']==='FIXTURE_RESIDUAL_DO_NOT_STORE','non-owned fields preserved, not projected');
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
echo "PASS $n unified typed SQL settings assertions (27 fields, two domains, lock contention, empty reset and revision restore)\n";
