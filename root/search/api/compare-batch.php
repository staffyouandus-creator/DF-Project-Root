<?php
declare(strict_types=1);
define('DF_INTERNAL',true);
$dfWriterRoot=dirname(__DIR__,2);
require_once $dfWriterRoot.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($dfWriterRoot,['ok'=>false,'error'=>'temporarily_unavailable']))exit;
@ini_set('display_errors','0');
require_once dirname(__DIR__, 2).'/app/modules/search-engine/services/BatchComparisonService.php';
require_once dirname(__DIR__, 2).'/app/modules/search-engine/shared/MarketplaceCatalog.php';
require_once dirname(__DIR__, 2).'/app/modules/search-engine/services/LicensedPriceFeed.php';
require_once dirname(__DIR__, 2).'/app/modules/search-engine/services/PublicComparatorSources.php';
require_once dirname(__DIR__, 2).'/app/modules/search-engine/services/PublicPagePriceFallback.php';
require_once dirname(__DIR__, 2).'/app/modules/search-engine/services/RequestRateLimiter.php';
$comparisonMarkets=require dirname(__DIR__, 2).'/app/modules/search-engine/data/comparison-markets.php';
require_once dirname(__DIR__, 2).'/app/config/Config.php';
$config=DF_ConfigRegistry::load('providers');
$activeMarkets=df_compare_active_marketplaces($config);
require_once dirname(__DIR__, 2).'/app/modules/search-engine/shared/AffiliateTags.php';
$markets=df_affiliate_market_catalog('compare');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
function df_batch_respond(int $status,array $data):void{http_response_code($status);echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
if (($_SERVER['REQUEST_METHOD']??'')!=='POST')df_batch_respond(405,['ok'=>false,'error'=>'method_not_allowed']);
$host=strtolower((string)parse_url('http://'.($_SERVER['HTTP_HOST']??''),PHP_URL_HOST));
$fetchSite=strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE']??''));
$origin=$_SERVER['HTTP_ORIGIN']??($_SERVER['HTTP_REFERER']??'');
$sourceHost=strtolower((string)parse_url((string)$origin,PHP_URL_HOST));
if (!$host||$sourceHost!==$host || ($fetchSite!==''&&!in_array($fetchSite,['same-origin','none'],true)) || ($_SERVER['HTTP_X_DEALFINDER_PROVIDER']??'')!=='1') df_batch_respond(403,['ok'=>false,'error'=>'forbidden']);
if (strpos(strtolower((string)($_SERVER['CONTENT_TYPE']??'')),'application/json')!==0)df_batch_respond(415,['ok'=>false,'error'=>'content_type']);
if ((int)($_SERVER['CONTENT_LENGTH']??0)>2048)df_batch_respond(413,['ok'=>false,'error'=>'too_large']);
// Both providers are separately opt-in. API permissions are never inferred
// from a public-page option; vice versa licensed data access remains unchanged.
$publicCfg=(array)($config['public_page_fallback']??[]);
$publicEnabled=($publicCfg['enabled'] ?? false) === true;
$thirdCfg=(array)($config['public_comparators']??[]);
$thirdEnabled=($thirdCfg['enabled']??false)===true;
$feedCfg=(array)($config['licensed_feed']??[]);
$feedEnabled=($feedCfg['enabled']??false)===true && ($feedCfg['redistribution_permitted']??false)===true;
$apiEnabled= !empty($config['creators']['comparison']['public_ui_enabled']) &&
    !empty($config['creators']['enabled']) && !empty($config['creators']['features']['comparison']) &&
    !empty($config['creators']['features']['get_items']) &&
    in_array(($config['mode']??'legacy'),['hybrid','api'],true);
if (!$apiEnabled && !$publicEnabled && !$feedEnabled && !$thirdEnabled) df_batch_respond(409,['ok'=>false,'error'=>'feature_unavailable']);
$rules=(array)($config['comparison_rate_limit']??[]);
$limiter=new DF_RequestRateLimiter(dirname(__DIR__, 2).'/app/modules/search-engine/runtime/state/compare-batch-rate-limit.json',max(1,(int)($rules['max_requests']??8)),max(1,(int)($rules['window_seconds']??300)));
$r=$limiter->check((string)($_SERVER['REMOTE_ADDR']??'unknown').'|'.substr((string)($_SERVER['HTTP_USER_AGENT']??''),0,120));
if(empty($r['ok']))df_batch_respond(429,['ok'=>false,'error'=>'rate_limited']);
$raw=file_get_contents('php://input');
if (!is_string($raw) || strlen($raw)>2048)df_batch_respond(413,['ok'=>false,'error'=>'too_large']);
try {$input=json_decode($raw,true,8,JSON_THROW_ON_ERROR);}catch(Throwable $e){df_batch_respond(400,['ok'=>false,'error'=>'invalid_json']);}
if (!is_array($input)||!is_array($input['asins']??null)||count($input['asins'])<1||count($input['asins'])>10)df_batch_respond(422,['ok'=>false,'error'=>'invalid_asins']);
$asins=[];
foreach($input['asins'] as $asin) {
  if (!is_string($asin) || !preg_match('/^[A-Z0-9]{10}$/iD',$asin))df_batch_respond(422,['ok'=>false,'error'=>'invalid_asins']);
  $asins[]=strtoupper($asin);
}
$source=(string)($input['source_market']??'IT');
if (!in_array($source,$activeMarkets,true))df_batch_respond(422,['ok'=>false,'error'=>'invalid_source']);
$query=$input['query']??'';
if (!is_string($query)||strlen($query)>160)df_batch_respond(422,['ok'=>false,'error'=>'invalid_query']);
$targets=$input['markets']??['IT','UK','ES'];
if (!is_array($targets)||count($targets)<1||count($targets)>count($comparisonMarkets))df_batch_respond(422,['ok'=>false,'error'=>'invalid_markets']);
foreach($targets as $market)if(!is_string($market)||!in_array($market,$activeMarkets,true))df_batch_respond(422,['ok'=>false,'error'=>'invalid_markets']);
try {
    if ($apiEnabled){$svc=new DF_BatchComparisonService($config,$markets);$output=$svc->compare($asins,$targets,$source,$query);}
    else $output=['ok'=>true,'asins'=>$asins,'countries'=>array_map(static fn(string $market):array=>['market'=>$market,'state'=>'not_authorized','items'=>[]],$targets),'display_currency'=>'EUR'];
    // Source priority: official API > licensed local feed > public comparators
    // > Amazon PDP fallback. A lower-priority observation cannot override an
    // already present official offer.
    if ($feedEnabled && !empty($output['ok'])) {
        $output=(new DF_LicensedPriceFeed($feedCfg,$markets))->enrich($output,$asins);
    }
    if ($thirdEnabled && !empty($output['ok'])) {
        $output=(new DF_PublicComparatorSources($thirdCfg,$markets))->enrich($output,$asins);
    }
    if ($publicEnabled && !empty($output['ok'])) {
        $fallback=new DF_PublicPagePriceFallback($publicCfg,$markets);
        $output=$fallback->enrich($output,$asins);
    }
    // Keep provenance in private cache/log only, not the UI JSON.
    $output=DF_PublicPagePriceFallback::publicOutput($output);
} catch(Throwable $e){df_batch_respond(500,['ok'=>false,'error'=>'internal_error']);}
df_batch_respond(!empty($output['ok'])?200:422,$output);
