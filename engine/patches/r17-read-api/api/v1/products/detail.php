<?php
declare(strict_types=1);

header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');

$method=$_SERVER['REQUEST_METHOD']??'GET';
$market=is_string($_GET['market']??'IT')?strtoupper(trim($_GET['market']??'IT')):'';
$asin=is_string($_GET['asin']??null)?strtoupper(trim($_GET['asin'])):'';
$emit=static function(int $code,array $payload)use($method):void{
    http_response_code($code);
    if($method!=='HEAD')echo json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
};

if(!in_array($method,['GET','HEAD'],true)){
    header('Allow: GET, HEAD');
    $emit(405,['error'=>'method_not_allowed']);
    exit;
}
if(!in_array($market,['IT','DE','FR','ES','UK','NL','PL'],true)||!preg_match('/^[A-Z0-9]{10}$/D',$asin)){
    $emit(400,['error'=>'invalid_product_request']);
    exit;
}

try{
    $root=dirname(__DIR__,3);
    require_once $root.'/app/bootstrap.php';
    require_once $root.'/app/services/ProductDetailQuery.php';
    $payload=DF_PortalProductDetailQuery::publicResponse($asin,$market);
    $body=json_encode($payload,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if(strlen($body)>262144)throw new RuntimeException('Response too large');
    http_response_code(200);
    if($method!=='HEAD')echo $body;
}catch(Throwable $e){
    $payload=[
        'schema_version'=>1,'scope'=>'primary_snapshot','market'=>$market,'status'=>'unavailable',
        'canonical_id'=>'asin:'.$asin,'updated_at'=>null,'product'=>null,'offers'=>[],
        'price_history'=>[],'coupons'=>[],'similar_products'=>[],
    ];
    $emit(503,$payload);
}
