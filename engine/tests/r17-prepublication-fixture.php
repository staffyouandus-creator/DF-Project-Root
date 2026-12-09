<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=$argv[1]??throw new RuntimeException('Reference root required');$lang=$argv[2]??'it';
if(!in_array($lang,['it','de','fr','es','en','nl','pl'],true))throw new RuntimeException('Invalid locale');
define('DF_PORTAL_COMMERCIAL',true);$_GET['ui_lang']=$lang;
require $root.'/app/bootstrap.php';require $root.'/app/templates/portal-catalog.php';
$market=df_portal_market_for_lang($lang);$page=require $root.'/app/content/portal/it.php';
// Input to the existing renderer before localization and navigation transforms.
$cards=[];foreach((array)($page['categories']??[]) as $category){$slug=(string)($category['slug']??'');if($slug==='')continue;$cards[]=['href'=>'/categorie/'.rawurlencode($slug).'/?market='.rawurlencode($market),'ariaLabel'=>df_portal_catalog_text('Esplora le categorie').' '.df_portal_catalog_text((string)$category['label']),'image'=>(string)($category['image']??''),'label'=>(string)($category['label']??'')];}
$flags=JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR;
ob_start();df_portal_catalog_category_cards($page,$market);$html=ob_get_clean();
echo json_encode(['cards'=>$cards,'input_sha256'=>hash('sha256',json_encode($cards,$flags)),'legacy_html_sha256'=>hash('sha256',$html)],$flags);
