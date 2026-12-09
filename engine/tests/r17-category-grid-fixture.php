<?php
declare(strict_types=1);
// CLI-only fixture generator for the sanitized R17 R2 reference tree.
if(PHP_SAPI!=='cli')exit(1);
$root=$argv[1]??throw new RuntimeException('Reference root required');
$lang=$argv[2]??'it';
if(!in_array($lang,['it','de','fr','es','en','nl','pl'],true))throw new RuntimeException('Invalid locale');
define('DF_PORTAL_COMMERCIAL',true);$_GET['ui_lang']=$lang;
require $root.'/app/bootstrap.php';require $root.'/app/templates/portal-catalog.php';
$market=df_portal_market_for_lang($lang);$page=require $root.'/app/content/portal/it.php';
ob_start();df_portal_catalog_category_cards($page,$market);$html=ob_get_clean();
if($lang!=='it')$html=df_portal_catalog_localize_markup($html,$lang);
echo df_portal_localize_navigation($html,$lang,$market);
