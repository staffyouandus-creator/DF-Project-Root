<?php
declare(strict_types=1);
require_once __DIR__.'/app/config/HeroCampaigns.php';
require_once __DIR__.'/app/config/Personalization.php';
header('X-Content-Type-Options: nosniff');header('X-Robots-Tag: noindex');
if(!in_array($_SERVER['REQUEST_METHOD']??'', ['GET','HEAD'],true)){http_response_code(405);header('Allow: GET, HEAD');exit;}
try{$id=$_GET['id']??null;$kind=$_GET['kind']??'campaign';$file=null;
    if($kind==='editorial'){if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);$file=is_string($id)&&DF_Personalization::customVisualInUse($id)?DF_Personalization::customVisualPathByHash($id):null;}
    elseif($kind==='campaign') {if(!DF_HeroCampaigns::validHash($id)||!in_array($id,array_column(DF_HeroCampaigns::read(),'image'),true))$file=null;else $file=DF_HeroCampaigns::mediaPath($id);}
    if($file===null){http_response_code(404);exit;}
    $ext=pathinfo($file,PATHINFO_EXTENSION);$mime=$kind==='campaign'?(DF_HeroCampaigns::VIDEO_TYPES[$ext]??'image/webp'):'image/webp';
    $size=filesize($file);if($size===false||$size<1){http_response_code(404);exit;}
    header('Content-Type: '.$mime);header('Cache-Control: public, max-age=86400');
    if(str_starts_with($mime,'video/')){
        header('Accept-Ranges: bytes');header("Content-Security-Policy: default-src 'none'; sandbox");
        $start=0;$end=$size-1;$range=$_SERVER['HTTP_RANGE']??'';
        if($range!==''){
            if(!is_string($range)||!preg_match('/\Abytes=([0-9]{0,12})-([0-9]{0,12})\z/D',$range,$m)||($m[1]===''&&$m[2]==='')){http_response_code(416);header('Content-Range: bytes */'.$size);exit;}
            if($m[1]===''){$suffix=(int)$m[2];if($suffix<1){http_response_code(416);header('Content-Range: bytes */'.$size);exit;}$start=max(0,$size-$suffix);}else{$start=(int)$m[1];$end=$m[2]===''?$end:min($end,(int)$m[2]);}
            if($start>$end||$start>=$size){http_response_code(416);header('Content-Range: bytes */'.$size);exit;}
            http_response_code(206);header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
        }
        $length=$end-$start+1;header('Content-Length: '.$length);
        if($_SERVER['REQUEST_METHOD']==='GET'){$fp=fopen($file,'rb');if(!$fp)exit;try{if(fseek($fp,$start)!==0)exit;while($length>0&&!feof($fp)){$chunk=fread($fp,min(65536,$length));if($chunk===false||$chunk==='')break;echo $chunk;$length-=strlen($chunk);}}finally{fclose($fp);}}
    }else{header('Content-Length: '.$size);if($_SERVER['REQUEST_METHOD']==='GET')readfile($file);}
}catch(Throwable $e){http_response_code(404);}
