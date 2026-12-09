<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')exit(1);
$root=$argv[1]??throw new RuntimeException('root required');$lang=$argv[2]??'it';$variant=$argv[3]??'rich';
if(!in_array($lang,['it','de','en','fr','es','nl','pl'],true)||!in_array($variant,['rich','preview','plain','expired','layout'],true))throw new InvalidArgumentException();
$_GET['ui_lang']=$lang;define('DF_PORTAL_COMMERCIAL',true);require $root.'/app/templates/portal-product-card.php';
$market=df_portal_market_for_lang($lang);$domain=df_portal_market_domain($market);$now=time();$currency=df_portal_market_currency($market);
$p=['asin'=>'B000000001','id'=>'B000000001','rank'=>2,'title'=>'Test & <demo> "special" — café','query'=>'demo & test','image'=>'/assets/img/portal/fixture.webp','image_alt'=>'Image & demo','verified'=>true,'preview'=>false,'url'=>'https://www.'.$domain.'/dp/B000000001?tag=fixture-21','price'=>'10 '.$currency,'price_amount'=>10,'retrieved_at'=>$now-60,'discount'=>'-25%','old_price'=>'15 '.$currency,'saving_display'=>'5 '.$currency,'saving_basis_label'=>'List Price','merchant'=>'Fixture store','brand'=>'Fixture brand','deal_badge'=>"Amazon's Choice",'review_rating'=>4.5,'review_count'=>123,'review_link'=>'https://www.'.$domain.'/product-reviews/B000000001','unit_price'=>'1 '.$currency.'/kg','condition'=>'new','availability_type'=>'INSTOCK','deal_access_type'=>'PRIME_EXCLUSIVE','deal_end_at'=>$now+3600,'deal_claimed'=>42];
if($variant==='preview'){$p['verified']=false;$p['preview']=true;}
if($variant==='plain'){foreach(['discount','old_price','saving_display','brand','deal_badge','review_rating','review_count','review_link','unit_price','condition','availability_type','deal_access_type','deal_end_at','deal_claimed','merchant'] as $k)unset($p[$k]);}
if($variant==='expired'){$p['retrieved_at']=$now-3601;$p['review_link']='https://example.invalid/reviews';}
$demo=false;$homepage=$variant!=='plain';
$m=df_portal_product_card_data($p,$market,$homepage,$demo);$defaults=DF_Personalization::cardPlacementDefaults();$placements=[];foreach($defaults as $key=>$default)$placements[$key]=DF_Personalization::cardPlacement($key,$demo);
$m['layout']=['defaults'=>$defaults,'placements'=>$placements,'offset'=>array_map('intval',explode(',',DF_Personalization::visualValue('card','discount_offset')))];$m['labels']=[];
foreach(['rank'=>'Scheda','favorite'=>'Salva nei preferiti DealFinder','favoriteTitle'=>'Salva su questo dispositivo (non su Amazon)','share'=>'Condividi prodotto','review'=>'recensioni Amazon, valutazione','outOf'=>'su 5','preview'=>'ANTEPRIMA','seller'=>'Venditore:','updated'=>'Prezzo aggiornato:','unknown'=>'Prezzo e sconto da verificare'] as $k=>$label)$m['labels'][$k]=df_portal_catalog_text($label);
if($m['review']!==null)$m['review']['rating_text']=number_format($m['review']['rating'],1,',','');
ob_start();df_portal_render_product_card($p,$market,$homepage,$demo);$html=ob_get_clean();
echo json_encode(['id'=>$lang.'-'.$variant,'model'=>$m,'legacy'=>$html],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
