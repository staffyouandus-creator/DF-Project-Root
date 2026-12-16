<?php
declare(strict_types=1);
$root=$argv[1]??'';
if($root===''||!is_dir($root))throw new RuntimeException('root required');
define('DF_PORTAL_COMMERCIAL',true);
define('DF_PORTAL_OBSERVATION_ONLY',true);
$_GET=['ui_lang'=>'it'];
$_SERVER['REQUEST_METHOD']='GET';
$_SERVER['REQUEST_URI']='/collezioni/';
require $root.'/app/templates/portal-home.php';
$markets=['it'=>'IT','en'=>'UK','de'=>'DE','fr'=>'FR','es'=>'ES','nl'=>'NL','pl'=>'PL'];
$checked=0;
foreach($markets as $locale=>$market){
 foreach(df_portal_collection_groups() as $group){
  foreach($group['links'] as $link){
   $slug=(string)$link['slug'];
   $fragment=df_portal_next_collection_detail_fragment($slug,$market,$locale,$root);
   if(!is_string($fragment))throw new RuntimeException('missing '.$locale.'/'.$slug);
   $composed=df_portal_next_collection_detail_compose($fragment,'<div data-qa="dynamic-related"></div>','<div data-qa="dynamic-bottom"></div>');
   if(!is_string($composed)||str_contains($composed,'df-next-v3736-related')||str_contains($composed,'df-next-v3736-bottom'))throw new RuntimeException('compose '.$locale.'/'.$slug);
   $checked++;
  }
 }
}
if($checked!==196)throw new RuntimeException('count '.$checked);
$base=$root.'/app/data/next-collection-details-v1';
$sha=file_get_contents($base.'.sha256');
file_put_contents($base.'.sha256',str_repeat('0',64)."\n");
$bad=df_portal_next_collection_detail_fragment('coupon','IT','it',$root);
file_put_contents($base.'.sha256',$sha);
if($bad!==null)throw new RuntimeException('bad sha did not fallback');
$json=$base.'.json';$hidden=$json.'.qa-hidden';
if(!rename($json,$hidden))throw new RuntimeException('cannot hide bundle for fallback test');
try{$missing=df_portal_next_collection_detail_fragment('coupon','IT','it',$root);}
finally{rename($hidden,$json);}
if($missing!==null)throw new RuntimeException('missing bundle did not fallback');
echo "PASS 196 route lookups, slot composition, corrupt and missing bundle fallback\n";
