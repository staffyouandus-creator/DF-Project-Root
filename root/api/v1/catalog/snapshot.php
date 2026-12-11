<?php
declare(strict_types=1);
// Read-only cached primary catalog sample; never a full page or a refresh API.
header_remove('X-Powered-By');header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex, nofollow');header('Referrer-Policy: no-referrer');
$method=$_SERVER['REQUEST_METHOD']??'GET';$market=is_string($_GET['market']??'IT')?strtoupper(trim($_GET['market']??'IT')):'';
$kind=is_string($_GET['kind']??null)?$_GET['kind']:'';$slug=is_string($_GET['slug']??null)?$_GET['slug']:'';
$emit=static function(int $code,array $data)use($method):void{http_response_code($code);if($method!=='HEAD')echo json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);};
if(!in_array($method,['GET','HEAD'],true)){header('Allow: GET, HEAD');$emit(405,['error'=>'method_not_allowed']);exit;}
if(!in_array($market,['IT','DE','FR','ES','UK','NL','PL'],true)||!in_array($kind,['category','collection'],true)||strlen($slug)>100||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug)){$emit(400,['error'=>'invalid_route']);exit;}
try{
 $root=dirname(__DIR__,3);require_once $root.'/app/bootstrap.php';require_once $root.'/app/services/PortalCollections.php';
 if(!DF_PortalCatalogQuery::validRoute($kind,$slug)){$emit(400,['error'=>'invalid_route']);exit;}
 $payload=DF_PortalCatalogQuery::publicResponse($kind,$slug,$market);
 $body=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);if(strlen($body)>524288)throw new RuntimeException('Response too large');
 http_response_code(200);if($method!=='HEAD')echo $body;
}catch(Throwable $e){$emit(503,['kind'=>$kind,'slug'=>$slug,'scope'=>'primary_snapshot','schema_version'=>1,'market'=>$market,'status'=>'unavailable','available'=>false,'count'=>0,'updated_at'=>null,'offers'=>[]]);}
