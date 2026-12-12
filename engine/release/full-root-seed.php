<?php
declare(strict_types=1);
// Only the disposable service from the dedicated GitHub Actions workflow.
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_FULL_ROOT_DISPOSABLE')!=='YES')throw new RuntimeException('Disposable CI only');
$root=realpath($argv[1]??'');$temp=realpath(getenv('RUNNER_TEMP')?:'');
if(!$root||!$temp||!str_starts_with($root,$temp.'/')||!in_array(basename($root),['baseline','v3712-baseline'],true))throw new RuntimeException('Invalid fixture ROOT');
$repo=dirname(__DIR__,2);
define('DF_ROOT',$root);define('DF_INTERNAL',true);
require_once $root.'/app/config/ConfigLocator.php';
require_once $root.'/app/config/Config.php';
require_once $root.'/app/services/PortalOperationalConfigShadow.php';
require_once $root.'/app/services/SettingsRepository.php';
require_once $root.'/app/services/CmsSettingsRepository.php';
require_once $root.'/app/services/SeoSettingsRepository.php';
require_once $root.'/app/modules/admin/AdminStore.php';
require_once $root.'/app/config/HeroCampaigns.php';
require_once $root.'/app/services/HeroCampaignRuntime.php';
require_once $root.'/app/modules/admin/AdminBlogDrafts.php';
require_once $root.'/app/modules/search-engine/shared/EditorialOverrides.php';
require_once $root.'/app/modules/search-engine/shared/EditorialPublications.php';
require_once $root.'/app/services/PortalDatabaseCacheRepository.php';
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||(int)$p->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Fixture must be a fresh empty database');
foreach([$root.'/app/modules/admin/schema/install-admin.sql',$repo.'/engine/tests/r5/schema-disposable.sql',$repo.'/engine/migrations/mysql/0002-create-cache-snapshots.sql',$repo.'/engine/migrations/mysql/0003-create-operational-state.sql'] as $path){
    $sql=file_get_contents($path);$sql=preg_replace('/^--.*$/m','',$sql);
    foreach(explode(';',$sql) as $stmt)if(trim($stmt)!=='')$p->exec($stmt);
}
$allow=static fn($domain,$actor)=>$actor===1;
$s=new DF_SettingsRepository($p,$allow);
$s->replace('offers',0,['economy_mode'=>true,'max_homepage_products'=>50],1);
$s->replace('provider',0,['mode'=>'hybrid','creators.enabled'=>true,'creators.features.search'=>true],1);
$s->replace('forward',0,[],1);
$p->exec("UPDATE df_settings_schema_version SET migration_key='r17-r6-settings-v3',schema_version=3");
$hex=str_repeat('a',64);$admin=new DF_AdminStore($p);$auth=static fn($actor)=>$actor===1;
$admin->locked(function()use($p,$auth,$hex){
    $cms=new DF_CmsSettingsRepository($p,$auth);$empty=static fn($domain)=>$domain==='tags'?['search'=>['IT'=>'fixture-test-21']]:[];
    $plan=$cms->preview(1,$hex,$empty);$cms->transition('activate',1,$hex,$plan['token'],$empty,static fn()=>throw new LogicException('Unexpected file export'));
    $seo=new DF_SeoSettingsRepository($p,$auth);$read=static fn()=>[];
    $plan=$seo->preview(1,$hex,$read);$seo->transition('activate',1,$hex,$plan['token'],$read,static fn()=>throw new LogicException('Unexpected file export'));
    $blog=new DF_BlogArchiveRepository($p,$auth);$archives=static fn()=>['drafts'=>[],'updates'=>[],'publications'=>[]];
    $plan=$blog->preview(1,$hex,$archives);$blog->transition('activate',1,$hex,$plan['token'],$archives,static fn()=>throw new LogicException('Unexpected file export'));
    $hero=DF_HeroCampaignRepository::connect($p);$plan=$hero->preview(1,$hex,$read);$hero->transition('activate',1,$hex,$plan['token'],$read,static fn()=>throw new LogicException('Unexpected file export'));
});
if(DF_SettingsRuntime::mode($p)!=='mysql'||!DF_SettingsRuntime::cmsActive($p)||!DF_SettingsRuntime::seoActive($p)||(new DF_BlogArchiveRepository($p,$auth))->authority()!=='mysql'||DF_HeroCampaignRepository::connect($p)->authority()!=='mysql')throw new RuntimeException('Synthetic existing authority not ready');
$now=time();$item=['asin'=>'B000000001','title'=>'Synthetic fixture product','image'=>'https://m.media-amazon.com/images/test.jpg','url'=>'https://www.amazon.it/dp/B000000001','price'=>'10 EUR','price_amount'=>10,'price_currency'=>'EUR','verified'=>true,'preview'=>false,'retrieved_at'=>$now-1,'discount'=>'-20%','discount_pct'=>20];
$rows=['portal-offers-v4-it.json'=>['schema'=>4,'market'=>'IT'],'portal-category-v2-it-elettronica.json'=>['schema'=>2,'market'=>'IT','category'=>'elettronica'],'portal-collection-v3-offerte-top.json'=>['schema'=>3,'market'=>'IT','collection'=>'offerte-top']];
$q=$p->prepare('INSERT INTO df_cache_snapshots(cache_key,kind,market,fetched_at,expires_at,payload,payload_sha256) VALUES(?,?,?,?,?,?,?)');
$i=0;
foreach($rows as $key=>$v){$i++;$product=$item;$product['asin']='B00000000'.$i;$product['url']='https://www.amazon.it/dp/'.$product['asin'];$product['title']='Synthetic fixture product '.$i;$product['discount']='-40%';$product['discount_pct']=40;$raw=json_encode($v+['source'=>'creators-api','fetched_at'=>$now-1,'items'=>[$product]],JSON_THROW_ON_ERROR);$s=DF_PortalCacheSnapshot::parse($key,$raw,$now);if(!$s)throw new RuntimeException('Fixture snapshot rejected');$q->execute([$s->key,$s->kind,$s->market,$s->fetchedAt,$s->expiresAt(),$raw,$s->checksum()]);}
$q->closeCursor();
if((int)$p->query('SELECT COUNT(*) FROM df_cache_snapshots')->fetchColumn()!==3)throw new RuntimeException('Fixture snapshots missing');
echo "PASS disposable MySQL seeded: settings, CMS, SEO, Blog, HERO, commercial snapshots; new runtime authorities absent\n";
