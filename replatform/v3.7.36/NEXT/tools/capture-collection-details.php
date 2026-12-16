<?php
declare(strict_types=1);
$root=$argv[1]??'';$lang=strtolower((string)($argv[2]??''));
if($root===''||!in_array($lang,['it','en','de','fr','es','nl','pl'],true)){fwrite(STDERR,"Usage: php capture-collection-details.php ROOT LANG\n");exit(2);}
chdir($root);define('DF_PORTAL_COMMERCIAL',true);define('DF_PORTAL_OBSERVATION_ONLY',true);
$_GET=['ui_lang'=>$lang];$_SERVER['REQUEST_METHOD']='GET';$_SERVER['REQUEST_URI']='/collezioni/';
require $root.'/app/templates/portal-home.php';
require_once $root.'/app/templates/portal-next-collection-detail.php';
$market=df_portal_market_for_lang($lang);$variant=df_portal_next_collection_detail_variant($market,$lang);
if($variant===null){fwrite(STDERR,"Unsupported locale/market pair\n");exit(3);}
$rows=[];
foreach(df_portal_collection_groups() as $group)foreach($group['links'] as $link){
 $slug=(string)$link['slug'];$collection=df_portal_collection_by_slug($slug);
 if($collection===null)throw new RuntimeException('Taxonomy lookup failed: '.$slug);
 $heroTips=df_portal_catalog_guidance('collection',$slug,df_portal_collection_advice($slug),df_portal_lang());
 $heroDescription=(string)($heroTips[0]??$collection['description']);
 $breadcrumb='<nav class="df-catalog-breadcrumb" aria-label="Breadcrumb"><a href="/">Home</a><span aria-hidden="true">›</span><a href="/collezioni/">Collezioni</a><span aria-hidden="true">›</span><span aria-current="page">'.df_portal_h((string)$collection['label']).'</span></nav>';
 $hero=df_portal_next_collection_detail_capture(static function()use($slug,$collection,$heroDescription,$breadcrumb):void{
  df_portal_render_horizontal_hero(['modifier'=>'df-catalog-hero--collection','type'=>'collection','slug'=>$slug,'kicker'=>'COLLEZIONI / '.(string)$collection['group_label'],'title'=>(string)$collection['label'],'description'=>$heroDescription,'id'=>'catalog-collection-title','breadcrumb_html'=>$breadcrumb]);
 });
 $plan=df_portal_collection_search_plan($slug);$filterDescription=df_portal_collection_filter_description($plan);
 $advice=df_portal_next_collection_detail_capture(static function()use($collection,$slug):void{
  df_portal_render_advice('Come scegliere: '.(string)$collection['label'],df_portal_catalog_guidance('collection',$slug,df_portal_collection_advice($slug),df_portal_lang()),'collection',$slug);
 });
 $relatedMarker='<template id="df-next-v3736-related"></template>';$bottomMarker='<template id="df-next-v3736-bottom"></template>';
 $relatedOpen='<section class="df-collection-related" aria-labelledby="df-collection-related-title"><h2 id="df-collection-related-title" class="df-visually-hidden">Prodotti della selezione DealFinder</h2><p class="df-collection-related-note">'.df_portal_h($filterDescription).'</p>';
 $rows[]=['variant'=>$variant,'slug'=>$slug,'referenceHtml'=>$hero.$relatedOpen.$relatedMarker.$advice.'</section>'.$bottomMarker];
}
if(count($rows)!==28)throw new RuntimeException('Expected 28 collection details, got '.count($rows));
echo json_encode($rows,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
