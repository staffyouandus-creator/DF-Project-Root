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
 $payload=DF_PortalHomeOffersQuery::publicResponse($market);
 $body=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);if(strlen($body)>524288)throw new RuntimeException('Response too large');
 http_response_code(200);if($method!=='HEAD')echo $body;
}catch(Throwable $e){if(getenv('DF_R17_TEST_DIAGNOSTICS')==='1')error_log('R17 read API: '.get_class($e).': '.$e->getMessage());$emit(503,['schema_version'=>1,'market'=>$market,'status'=>'unavailable','available'=>false,'count'=>0,'updated_at'=>null,'offers'=>[]]);}
