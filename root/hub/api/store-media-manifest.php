<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive', true);
$file=dirname(__DIR__, 2).'/app/modules/hub/data/store-media-manifest.json';
if(!is_file($file)){http_response_code(503);echo '{"error":"media manifest unavailable"}';exit;}
$src=json_decode((string)file_get_contents($file),true);
if(!is_array($src)){http_response_code(503);echo '{"error":"invalid media manifest"}';exit;}
$out=['siteVersion'=>$src['siteVersion']??'9.0.1','generatedAt'=>$src['generatedAt']??null,'platforms'=>[],'extensions'=>[]];
foreach(($src['platforms']??[]) as $k=>$v){$out['platforms'][$k]=['path'=>$v['path']??null,'hash'=>$v['hash']??null,'status'=>$v['status']??null];}
foreach(($src['extensions']??[]) as $slug=>$v){
  $icon=$v['icon']??null;
  $safe=['screenshotsVerified'=>(bool)($v['screenshotsVerified']??false),'iconVerified'=>(bool)($v['iconVerified']??false),'screenshots'=>[]];
  if(is_array($icon))$safe['icon']=['path'=>$icon['path']??null,'hash'=>$icon['hash']??null,'verifiedForExtensionId'=>$icon['verifiedForExtensionId']??null];
  foreach(($v['screenshots']??[]) as $shot){if(!is_array($shot))continue;$safe['screenshots'][]=['path'=>$shot['path']??null,'hash'=>$shot['hash']??null,'source'=>$shot['source']??null,'verifiedForExtensionId'=>$shot['verifiedForExtensionId']??null];}
  $out['extensions'][$slug]=$safe;
}
echo json_encode($out,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
