<?php
declare(strict_types=1);
// Candidate only; not wired into the production frontend.
header_remove('X-Powered-By');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');header('Referrer-Policy: no-referrer');
$method=$_SERVER['REQUEST_METHOD']??'GET';$market=is_string($_GET['market']??'IT')?strtoupper(trim($_GET['market']??'IT')):'';
$emit=static function(int $code,array $data)use($method):void{http_response_code($code);if($method!=='HEAD')echo json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);};
if(!in_array($method,['GET','HEAD'],true)){header('Allow: GET, HEAD');$emit(405,['error'=>'method_not_allowed']);exit;}
if(!in_array($market,['IT','DE','FR','ES','UK','NL','PL'],true)){$emit(400,['error'=>'invalid_market']);exit;}
try{
 $root=dirname(__DIR__,3);require_once $root.'/app/bootstrap.php';require_once $root.'/app/services/PortalOffers.php';require_once $root.'/app/services/PortalHomeOffersReadModel.php';
 $now=time();$before=DF_PortalAuthorityMode::read($root);if($before==='invalid')throw new RuntimeException('Authority unavailable');
 $enabled=df_portal_offers_api_enabled($market);$entry=$enabled?DF_PortalSnapshotStorage::instance()->observeReadOnly(df_portal_offers_cache_file($market),$now):null;
 $payload=DF_PortalHomeOffersReadModel::build($market,$enabled?($entry===null?'empty':'ready'):'disabled',$entry['items']??[],$now,df_portal_offers_max_items());
 if(DF_PortalAuthorityMode::read($root)!==$before)throw new RuntimeException('Authority changed');
 $body=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);if(strlen($body)>524288)throw new RuntimeException('Response too large');
 http_response_code(200);if($method!=='HEAD')echo $body;
}catch(Throwable $e){$emit(503,['schema_version'=>1,'market'=>$market,'status'=>'unavailable','available'=>false,'count'=>0,'updated_at'=>null,'offers'=>[]]);}
