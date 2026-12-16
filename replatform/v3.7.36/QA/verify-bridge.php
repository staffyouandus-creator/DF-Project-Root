<?php
declare(strict_types=1);
$root=$argv[1]??'';if($root===''||!is_dir($root))exit(2);
define('DF_PORTAL_COMMERCIAL',true);$_GET=['ui_lang'=>'it'];$_SERVER['REQUEST_METHOD']='GET';$_SERVER['REQUEST_URI']='/collezioni/';
require $root.'/app/templates/portal-home.php';
$markets=['it'=>'IT','en'=>'UK','de'=>'DE','fr'=>'FR','es'=>'ES','nl'=>'NL','pl'=>'PL'];$checked=0;
if(df_portal_collection_count()!==28)throw new RuntimeException('Taxonomy count mismatch');
foreach($markets as $locale=>$market)foreach(df_portal_collection_groups() as $group)foreach($group['links'] as $link){
 $slug=(string)$link['slug'];$fragment=df_portal_next_collection_detail_fragment($slug,$market,$locale,$root);
 if(!is_string($fragment))throw new RuntimeException('Static fragment missing: '.$locale.'/'.$slug);
 $composed=df_portal_next_collection_detail_compose($fragment,'<div data-qa="dynamic-related"></div>','<div data-qa="dynamic-bottom"></div>');
 if(!is_string($composed)||str_contains($composed,'df-next-v3736-related')||str_contains($composed,'df-next-v3736-bottom'))throw new RuntimeException('Slot composition failed: '.$locale.'/'.$slug);
 $checked++;
}
if($checked!==196)throw new RuntimeException('Expected 196 fragments, got '.$checked);
if(df_portal_next_collection_detail_fragment('natale','IT','it',$root)!==null)throw new RuntimeException('Natale redirect must not be replatformed');
if(df_portal_next_collection_detail_compose('<p>missing markers</p>','x','y')!==null)throw new RuntimeException('Invalid slot markers must fail closed');
$base=$root.'/app/data/next-collection-details-v1';$sha=(string)file_get_contents($base.'.sha256');
file_put_contents($base.'.sha256',str_repeat('0',64)."\n");
$corrupt=df_portal_next_collection_detail_fragment('coupon','IT','it',$root);
file_put_contents($base.'.sha256',$sha);
if($corrupt!==null)throw new RuntimeException('Corrupt bundle checksum did not fall back');
$json=$base.'.json';$hidden=$json.'.qa-hidden';rename($json,$hidden);
try{$missing=df_portal_next_collection_detail_fragment('coupon','IT','it',$root);}finally{rename($hidden,$json);}
if($missing!==null)throw new RuntimeException('Missing bundle did not fall back');
echo "PASS: 196/196 route fragments; slot composition; unsupported route; invalid marker; corrupt checksum; missing bundle fallback\n";
