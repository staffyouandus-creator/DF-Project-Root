<?php
/** CLI-only maintenance: run from the site root with PHP CLI, not through a public URL. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$ROOT = dirname(__DIR__, 2);
require_once $ROOT.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($ROOT,['ok'=>false,'error'=>'maintenance_paused']))exit;
$_GET['auto'] = '1';
if (isset($argv[1]) && preg_match('/^[a-z0-9-]{1,90}$/D', $argv[1])) $_GET['slug'] = $argv[1];
else $_GET['limit'] = '2';


/* DealFinder v9.0.1 — Current Chrome Web Store Media Sync
 * Primary source: exact Chrome Web Store listing URL from server-side extension catalog.
 * Source: exact current Chrome Web Store listing only.
 * Never mixes media across extension IDs.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive', true);

if (($_GET['auto'] ?? '') !== '1') { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Direct sync disabled']); exit; }

$EXT_FILE = $ROOT . '/app/modules/hub/data/extensions.php';
$MANIFEST_FILE = $ROOT . '/app/modules/hub/data/store-media-manifest.json';
$MEDIA_ROOT = $ROOT . '/hub/assets/store-media';
$LOCK_FILE = $MEDIA_ROOT . '/.sync.lock';
$REFRESH_OK = 3 * 3600;
$REFRESH_ERROR = 30 * 60;
$MAX_MEDIA = 8;

function respond($data, $status=200){ http_response_code($status); echo json_encode($data, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT); exit; }
function load_json($f){ if(!is_file($f)) return null; if(substr($f,-4)==='.php'){ $d=require $f; return is_array($d)?$d:null; } $d=json_decode((string)file_get_contents($f),true); return is_array($d)?$d:null; }
function save_json_atomic($file,$data){ $tmp=$file.'.tmp'; $json=json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)."\n"; if(@file_put_contents($tmp,$json,LOCK_EX)===false)return false; return @rename($tmp,$file); }
function iso_now(){ return gmdate('c'); }
function epoch($s){ $t=$s?strtotime($s):false; return $t?:0; }
function due($entry){ global $REFRESH_OK,$REFRESH_ERROR; $stamp=max(epoch($entry['lastAttempt']??null),epoch($entry['lastChecked']??null)); $ttl=(($entry['syncStatus']??'')==='error')?$REFRESH_ERROR:$REFRESH_OK; return (time()-$stamp)>=$ttl; }
function fetch_remote($url,$timeout=16){
    if(function_exists('curl_init')){
        $ch=curl_init($url); curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,CURLOPT_MAXREDIRS=>5,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>$timeout,CURLOPT_ENCODING=>'',CURLOPT_USERAGENT=>'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/538.06 Chrome/154 Safari/538.06 DealFinderMediaSync/9.0.1',CURLOPT_HTTPHEADER=>['Accept-Language: it-IT,it;q=0.9,en;q=0.7','Accept: text/html,application/xhtml+xml,image/avif,image/webp,image/apng,image/*,*/*;q=0.8'],CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2]);
        $body=curl_exec($ch); $code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE); $type=(string)curl_getinfo($ch,CURLINFO_CONTENT_TYPE); $err=curl_error($ch); curl_close($ch);
        if($body!==false && $code>=200 && $code<400) return ['ok'=>true,'body'=>$body,'type'=>$type,'code'=>$code];
        return ['ok'=>false,'error'=>$err?:('HTTP '.$code),'code'=>$code,'type'=>$type];
    }
    $ctx=stream_context_create(['http'=>['timeout'=>$timeout,'follow_location'=>1,'header'=>"User-Agent: Mozilla/5.0 DealFinderMediaSync/9.0.1\r\nAccept-Language: it-IT,it;q=0.9,en;q=0.7\r\n"]]);
    $body=@file_get_contents($url,false,$ctx); return $body!==false?['ok'=>true,'body'=>$body,'type'=>'']:['ok'=>false,'error'=>'Remote fetch failed'];
}
function normalize_html($h){ return strtr($h,['\\u003d'=>'=','\\u0026'=>'&','\\u002F'=>'/','\\/'=>'/','\\u003a'=>':','\\u0025'=>'%','&amp;'=>'&']); }
function ext_id_from_url($url){ return preg_match('~/detail/(?:[^/]+/)?([a-p]{32})(?:[/?]|$)~i',$url,$m)?strtolower($m[1]):''; }
function clean_url($u){ $u=html_entity_decode($u,ENT_QUOTES|ENT_HTML5,'UTF-8'); $u=str_replace(['\\u003d','\\u0026','\\u002F','\\/'],['=','&','/','/'],$u); return rtrim($u,'\\,;)]}'); }
function ordered_lh3_urls($html,$extensionId){
    $html=normalize_html($html); $regions=[]; $p=stripos($html,$extensionId); if($p!==false){$regions[]=substr($html,max(0,$p-220000),620000);} $regions[]=$html; $seen=[]; $out=[];
    foreach($regions as $region){
        if(preg_match_all('~https://lh3\\.googleusercontent\\.com/[^"\'<>\\s\\\\]+~i',$region,$m)){
            foreach($m[0] as $u){$u=clean_url($u); if(isset($seen[$u]))continue; $seen[$u]=1; $out[]=$u; if(count($out)>=80)break 2;}
        }
    }
    return $out;
}
function image_meta($url){ $r=fetch_remote($url,10); if(!$r['ok']||strlen($r['body']??'')<200)return null; $g=@getimagesizefromstring($r['body']); if(!$g)return null; $mime=$g['mime']??trim(explode(';',$r['type']??'')[0]); return ['url'=>$url,'bytes'=>$r['body'],'w'=>(int)$g[0],'h'=>(int)$g[1],'mime'=>$mime,'hash'=>hash('sha256',$r['body'])]; }
function img_ext($mime){ if(stripos($mime,'webp')!==false)return '.webp'; if(stripos($mime,'jpeg')!==false||stripos($mime,'jpg')!==false)return '.jpg'; if(stripos($mime,'png')!==false)return '.png'; if(stripos($mime,'gif')!==false)return '.gif'; return '.img'; }
function remove_prefix($dir,$prefix){ foreach(glob($dir.'/'.$prefix.'*')?:[] as $f) if(is_file($f))@unlink($f); }
function detect_version($html){ $n=normalize_html($html); $plain=preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($n),ENT_QUOTES|ENT_HTML5,'UTF-8')); foreach(['/\bVersion\s*[:\-]?\s*([0-9]+(?:\.[0-9A-Za-z-]+){1,5})\b/i','/"version"\s*:\s*"([0-9]+(?:\.[0-9A-Za-z-]+){1,5})"/i'] as $p){if(preg_match($p,$plain,$m)||preg_match($p,$n,$m))return $m[1];} return null; }
function direct_cws_media($html,$extensionId){
    if($extensionId===''||stripos($html,$extensionId)===false)return ['screenshots'=>[],'icons'=>[]];
    $screens=[];$icons=[];$checked=0;
    foreach(ordered_lh3_urls($html,$extensionId) as $u){
        if($checked++>48)break; $im=image_meta($u); if(!$im)continue; $ratio=$im['h']?($im['w']/$im['h']):0;
        // CWS screenshots are 16:10 (e.g. 1280x800 / 640x400 / 512x320). Strict tolerance excludes 440x280 promo tiles.
        if($im['w']>=512&&$im['h']>=320&&abs($ratio-1.6)<=0.015){ if(!isset($screens[$im['hash']]))$screens[$im['hash']]=$im; if(count($screens)>=8)break; continue; }
        if($im['w']>=128&&$im['h']>=128&&abs($ratio-1.0)<=0.02&&!$icons){$icons[$im['hash']]=$im;}
    }
    return ['screenshots'=>array_values($screens),'icons'=>array_values($icons)];
}
function first_img_url($img){ foreach(['src','data-src','data-lazy-src'] as $a){$u=trim((string)$img->getAttribute($a));if($u!=='')return clean_url($u);} $ss=trim((string)$img->getAttribute('srcset')); if($ss!==''){ $first=trim(explode(',',$ss)[0]); $u=trim(explode(' ',$first)[0]); if($u!=='')return clean_url($u);} return ''; }
function mirror_media($html,$extensionId){
    $out=['screenshots'=>[]]; if(!class_exists('DOMDocument'))return $out;
    // Hard gate: this mirror page must link to the exact CWS extension ID.
    if(!preg_match('~chromewebstore\\.google\\.com/detail/[^"\'<>\\s]*/'.preg_quote($extensionId,'~').'(?:[/?"\']|$)~i',normalize_html($html)))return $out;
    $prev=libxml_use_internal_errors(true);$dom=new DOMDocument();@$dom->loadHTML($html,LIBXML_NOERROR|LIBXML_NOWARNING);libxml_clear_errors();libxml_use_internal_errors($prev);
    foreach($dom->getElementsByTagName('img') as $img){$label=strtolower(trim($img->getAttribute('alt').' '.$img->getAttribute('title').' '.$img->getAttribute('aria-label')));if(strpos($label,'screenshot')===false)continue;$u=first_img_url($img);if($u==='')continue;$im=image_meta($u);if(!$im)continue;$ratio=$im['h']?$im['w']/$im['h']:0;if($im['w']<480||$im['h']<300||abs($ratio-1.6)>.035)continue;$out['screenshots'][$im['hash']]=$im;if(count($out['screenshots'])>=8)break;}
    $out['screenshots']=array_values($out['screenshots']);return $out;
}
function write_icon($dir,$slug,&$entry,$im,$extId,$source){$ext=img_ext($im['mime']);$path=$dir.'/icon'.$ext;$old=$entry['icon']['hash']??'';if($old!==$im['hash']){remove_prefix($dir,'icon.');@file_put_contents($path,$im['bytes'],LOCK_EX);} $entry['icon']=['path'=>'/hub/assets/store-media/'.$slug.'/icon'.$ext,'source'=>$source,'hash'=>$im['hash'],'width'=>$im['w'],'height'=>$im['h'],'sourceUrl'=>$im['url'],'verifiedForExtensionId'=>$extId];$entry['iconVerified']=true;return $old!==$im['hash'];}
function write_screens($dir,$slug,&$entry,$shots,$extId,$source){ if(!$shots)return false; $newHash=hash('sha256',implode('|',array_column($shots,'hash')));$old=$entry['screenshotsHash']??'';$changed=$newHash!==$old; if($changed){$tmp=$dir.'/.new-'.substr(md5(uniqid('',true)),0,8);@mkdir($tmp,0755,true);$items=[];$ok=true;foreach($shots as $i=>$im){$ext=img_ext($im['mime']);$name='screenshot-'.str_pad((string)($i+1),2,'0',STR_PAD_LEFT).$ext;if(@file_put_contents($tmp.'/'.$name,$im['bytes'],LOCK_EX)===false){$ok=false;break;}$items[]=['path'=>'/hub/assets/store-media/'.$slug.'/'.$name,'source'=>$source,'hash'=>$im['hash'],'width'=>$im['w'],'height'=>$im['h'],'sourceUrl'=>$im['url'],'verifiedForExtensionId'=>$extId];}if($ok){remove_prefix($dir,'screenshot-');foreach(glob($tmp.'/*')?:[] as $f)@rename($f,$dir.'/'.basename($f));$entry['screenshots']=$items;$entry['screenshotsHash']=$newHash;$entry['screenshotsVerified']=true;}foreach(glob($tmp.'/*')?:[] as $f)@unlink($f);@rmdir($tmp);}else{$entry['screenshotsVerified']=true;foreach(($entry['screenshots']??[]) as &$s)$s['verifiedForExtensionId']=$extId;unset($s);}return $changed; }
function sync_platform_icons(&$manifest,$mediaRoot){$changed=false;foreach(($manifest['platforms']??[]) as $key=>$item){$last=epoch($item['lastChecked']??null);if((time()-$last)<7*86400)continue;$url=$item['sourceUrl']??'';if(!$url)continue;$r=fetch_remote($url,8);$manifest['platforms'][$key]['lastChecked']=iso_now();if(!$r['ok'])continue;$g=@getimagesizefromstring($r['body']);if(!$g||($g['mime']??'')!=='image/png')continue;$p=$mediaRoot.'/platforms/'.$key.'.png';$new=hash('sha256',$r['body']);$old=is_file($p)?hash_file('sha256',$p):'';if($new!==$old&&@file_put_contents($p,$r['body'],LOCK_EX)!==false)$changed=true;$manifest['platforms'][$key]['hash']=$new;$manifest['platforms'][$key]['status']='ok';$manifest['platforms'][$key]['source']='google_faviconV2_cache';}return $changed;}

$extensionsData=load_json($EXT_FILE);$manifest=load_json($MANIFEST_FILE);if(!$extensionsData||!$manifest)respond(['ok'=>false,'error'=>'Missing DealFinder data files'],500);
$bySlug=[];foreach(($extensionsData['extensions']??[]) as $e)$bySlug[$e['slug']]=$e;
$slug=preg_replace('/[^a-z0-9-]/','',strtolower($_GET['slug']??''));if($slug!==''&&!isset($bySlug[$slug]))respond(['ok'=>false,'error'=>'Unknown extension'],404);
$limit=max(0,min(4,(int)($_GET['limit']??0)));$targets=$slug!==''?[$slug]:array_keys($bySlug);if($slug===''&&$limit>0){$sel=[];foreach(array_keys($bySlug) as $candidate){$candEntry=$manifest['extensions'][$candidate]??[];if(due($candEntry)){$sel[]=$candidate;if(count($sel)>=$limit)break;}}$targets=$sel;}
@mkdir($MEDIA_ROOT,0755,true);$lock=@fopen($LOCK_FILE,'c');if(!$lock||!@flock($lock,LOCK_EX|LOCK_NB))respond(['ok'=>true,'busy'=>true,'changed'=>false]);
$changed=sync_platform_icons($manifest,$MEDIA_ROOT);$results=[];
foreach($targets as $s){$e=$bySlug[$s];if(!isset($manifest['extensions'][$s]))$manifest['extensions'][$s]=['name'=>$e['name']??$s,'storeUrl'=>$e['stores']['chrome']??$e['store']??''];$entry=&$manifest['extensions'][$s];if(!due($entry)){ $results[$s]=['status'=>'fresh'];unset($entry);continue;}$entry['lastAttempt']=iso_now();$store=$e['stores']['chrome']??$e['store']??'';$extId=ext_id_from_url($store);if(!$store||!$extId){$entry['syncStatus']='error';$entry['lastError']='Missing exact Chrome Web Store ID';$results[$s]='missing-store-id';unset($entry);continue;}
    $storeFetch=$store.(strpos($store,'?')===false?'?':'&').'hl=it';$page=fetch_remote($storeFetch,18);$shots=[];$icons=[];$source='';
    if($page['ok']&&stripos($page['body'],$extId)!==false){$direct=direct_cws_media($page['body'],$extId);$shots=$direct['screenshots'];$icons=$direct['icons'];if($shots)$source='chrome_web_store_direct';}
    $dir=$MEDIA_ROOT.'/'.$s;@mkdir($dir,0755,true);$entryChanged=false;
    if($icons){$entryChanged=write_icon($dir,$s,$entry,$icons[0],$extId,'chrome_web_store_direct')||$entryChanged;}
    if($shots){$entryChanged=write_screens($dir,$s,$entry,array_slice($shots,0,$MAX_MEDIA),$extId,$source)||$entryChanged;$entry['lastMediaSource']=$source;$entry['lastMediaVerifiedAt']=iso_now();} elseif(!($entry['screenshotsVerified']??false)){$entry['screenshotsVerified']=false;}

    $entry['lastChecked']=iso_now();$entry['lastChanged']=$entryChanged?iso_now():($entry['lastChanged']??null);$entry['syncStatus']=$shots?'ok':'error';if(!$shots)$entry['lastError']='No current screenshot set could be verified directly from the exact Chrome Web Store listing; previous same-extension verified media was not replaced.';else unset($entry['lastError']);
    $results[$s]=['status'=>$entry['syncStatus'],'source'=>$source?:null,'screenshots'=>count($shots),'changed'=>$entryChanged];if($entryChanged)$changed=true;unset($entry);
}
$manifest['siteVersion']='9.0.1';$manifest['generatedAt']=iso_now();save_json_atomic($MANIFEST_FILE,$manifest);@flock($lock,LOCK_UN);@fclose($lock);respond(['ok'=>true,'changed'=>$changed,'siteVersion'=>'9.0.1','results'=>$results,'manifest'=>'/tools/store-media-manifest.php']);
