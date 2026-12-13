<?php
declare(strict_types=1);
if(getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3714_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable CI only');
require_once __DIR__.'/../src/Database/SqlPublicPageCache.php';
require_once __DIR__.'/../src/Database/SqlPublicComparator.php';
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_public_page_fixture;charset=utf8mb4','dfqa','dfqa-disposable-only',[
 PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_AUTOCOMMIT=>true,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='df_public_page_fixture')throw new RuntimeException('Fixture database required');
if((int)$p->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Fresh isolated schema required');
foreach(['discovery-registry-candidate-NOT-FOR-DEPLOY.sql','public-comparator-candidate-NOT-FOR-DEPLOY.sql'] as $name){
 $ddl=file_get_contents(__DIR__.'/../migrations/mysql/'.$name);
 foreach(explode(';',preg_replace('/^--.*$/m','',$ddl)) as $stmt)if(trim($stmt)!=='')$p->exec($stmt);
}
$checks=[];
function ck(bool $condition,string $name):void{global $checks;if(!$condition)throw new RuntimeException('FAIL '.$name);$checks[]=$name;}
function rejected(callable $f,string $name):void{
 try{$f();}catch(Throwable $e){ck(true,$name);return;}
 ck(false,$name);
}
function ready(PDO $p):void{
 $p->prepare('INSERT INTO df_discovery_registry(domain,revision,payload,payload_sha256) VALUES(?,1,?,?)')->execute([DF_SqlPublicPageCache::DOMAIN,DF_SqlPublicPageCache::READY,hash('sha256',DF_SqlPublicPageCache::READY,true)]);
}
function countCache(PDO $p):int{return (int)$p->query('SELECT COUNT(*) FROM df_public_comparator_cache')->fetchColumn();}
function keyHash(string $key):string{return hash('sha256',"dealfinder:public-page-fallback:v1\0".$key,true);}
$admit=true;$a=new DF_SqlPublicPageCache($p,static function()use(&$admit):bool{return $admit;});
$t=1700000000;$robot='robots:www.amazon.it';$pause='market_pause:IT';$offerKey='offer:IT:B000TEST01';$negativeKey='offer:IT:B000TEST02';
rejected(fn()=>$a->load($robot,86400,$t),'unconfirmed_cutover_blocks_read');
rejected(fn()=>$a->save($robot,['allowed'=>false],$t),'unconfirmed_cutover_blocks_write');
ck(countCache($p)===0,'no_implicit_seed_or_write');
ready($p);$a->assertReady();ck(true,'explicit_readiness');
ck($a->load($robot,86400,$t)===null,'empty_cache_miss');
$rules=['text'=>"User-agent: *\nDisallow: /dp/"];
$a->save($robot,$rules,$t);
ck($a->load($robot,86400,$t)===$rules,'robots_roundtrip');
ck($a->load($robot,86400,$t+86400)===$rules,'robots_inclusive_boundary');
ck($a->load($robot,86400,$t+86401)===null,'robots_expired');
$a->save($robot,['allowed'=>false],$t+1);
ck($a->load($robot,86400,$t+1)===['allowed'=>false],'robots_denial_roundtrip');
$a->save($pause,['reason'=>'page_http_failed'],$t);
ck($a->load($pause,3600,$t+3600)===['reason'=>'page_http_failed'],'cooldown_boundary');
ck($a->load($pause,3600,$t+3601)===null,'cooldown_expired');
$offer=['asin'=>'B000TEST01','amount'=>25,'currency'=>'EUR','amountEur'=>25,'shipping'=>null,'shippingVerified'=>false,'coupon'=>null,'couponVerified'=>false,'total'=>null,'totalVerified'=>false,'discountPercent'=>null,'retrievedAt'=>gmdate('c',$t),'source'=>'public_page'];
$a->save($offerKey,['offer'=>$offer],$t);
ck($a->load($offerKey,3600,$t+3600)===['offer'=>$offer],'offer_roundtrip_boundary');
ck($a->load($offerKey,3600,$t+3601)===null,'offer_expired');
$a->save($negativeKey,['offer'=>null],$t);
ck($a->load($negativeKey,600,$t+600)===['offer'=>null],'negative_boundary');
ck($a->load($negativeKey,600,$t+601)===null,'negative_expired');
ck($a->load($negativeKey,3600,$t+601)===['offer'=>null],'legacy_two_stage_negative_lookup');
$a->save($robot,['text'=>'newer'],$t+10);$a->save($robot,['text'=>'older'],$t+9);
ck($a->load($robot,86400,$t+10)===['text'=>'newer'],'older_write_does_not_replace');
rejected(fn()=>$a->load($robot,86400,$t+9),'future_generation_fails_closed');
$before=countCache($p);
rejected(fn()=>$a->save('offer:ZZ:B000TEST01',['offer'=>null],$t),'invalid_market');
rejected(fn()=>$a->save('robots:example.org',['allowed'=>false],$t),'invalid_host');
rejected(fn()=>$a->load($pause,600,$t),'wrong_ttl');
rejected(fn()=>$a->save($offerKey,['offer'=>array_merge($offer,['client_secret'=>'SYNTHETIC'])],$t),'unrecognized_offer_field');
rejected(fn()=>$a->save($offerKey,['offer'=>array_merge($offer,['asin'=>'B000TEST99'])],$t),'wrong_product_identity');
rejected(fn()=>$a->save($robot,['text'=>str_repeat('x',300001)],$t),'oversized_robots');
ck(countCache($p)===$before,'invalid_inputs_no_mutation');
$admit=false;
rejected(fn()=>$a->load($pause,3600,$t),'writer_fence_read');
rejected(fn()=>$a->save($pause,['reason'=>'page_challenge'],$t),'writer_fence_write');
$admit=true;
$p->beginTransaction();rejected(fn()=>$a->load($pause,3600,$t),'transaction_rejected');$p->rollBack();
$c=new DF_SqlPublicComparator($p,static fn()=>true);
$c->store('robots:komparzon.com',['status'=>404,'body'=>''],$t);
ck($c->cached('robots:komparzon.com',21600,$t)===['status'=>404,'body'=>''],'existing_comparator_roundtrip');
ck(countCache($p)===$before+1,'separate_cache_identity');
$p->prepare('UPDATE df_public_comparator_cache SET payload_sha256=? WHERE key_hash=?')->execute([str_repeat("\0",32),keyHash($pause)]);
rejected(fn()=>$a->load($pause,3600,$t),'corrupt_hash_fails_closed');
$p->prepare('UPDATE df_discovery_registry SET payload_sha256=? WHERE domain=?')->execute([str_repeat("\0",32),DF_SqlPublicPageCache::DOMAIN]);
rejected(fn()=>$a->load($robot,86400,$t+10),'corrupt_readiness_fails_closed');
$p->prepare('UPDATE df_discovery_registry SET payload_sha256=? WHERE domain=?')->execute([hash('sha256',DF_SqlPublicPageCache::READY,true),DF_SqlPublicPageCache::DOMAIN]);
$c->cleanup($t+86412,100);
ck(countCache($p)===0,'existing_expiry_cleanup_compatible');
$p->exec('DROP TABLE df_public_comparator_cache');
rejected(fn()=>$a->load($robot,86400,$t),'sql_unavailable_fails_closed');
echo 'PASS '.count($checks)." public-page cache assertions (isolated MySQL, no provider calls)\n";
echo json_encode(['passed'=>true,'checks'=>$checks,'production_changed'=>false,'runtime_wired'=>false],JSON_THROW_ON_ERROR)."\n";
