<?php
declare(strict_types=1);

// Internal presentation data for the existing PHP templates. No HTML output.
require_once __DIR__.'/PortalOfferValidation.php';
require_once __DIR__.'/../config/Personalization.php';
require_once __DIR__.'/../i18n/portal-controller.php';

function df_portal_latest_guides(int $limit = 3): array {
    $guidesFile = DF_ROOT . '/app/modules/search-engine/content/all-guides.php';
    if (!is_file($guidesFile)) {
        return [];
    }
    if (!defined('DF_INTERNAL')) {
        define('DF_INTERNAL', true);
    }
    $all = require $guidesFile;
    if (!is_array($all)) {
        return [];
    }
    $today = (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format('Y-m-d');
    $items = [];
    foreach ($all as $slug => $guide) {
        if (!is_array($guide)) {
            continue;
        }
        $publishDate = (string)($guide['publishDate'] ?? '');
        if ($publishDate === '' || $publishDate > $today) {
            continue;
        }
        $imageValue = (string)($guide['image'] ?? '');
        $imagePath = (string)(parse_url($imageValue, PHP_URL_PATH) ?: '');
        $imageName = basename($imagePath);
        if ($imageName === '' || !is_file(DF_ROOT . '/search/assets/img/editorial/' . $imageName)) {
            continue;
        }
        $items[] = [
            'slug' => (string)$slug,
            'title' => (string)($guide['title'] ?? ''),
            'summary' => (string)($guide['summary'] ?? ''),
            'category' => (string)($guide['category'] ?? 'Guide'),
            'image' => '/search/assets/img/editorial/' . rawurlencode($imageName) . '?v=4.3.17',
            'image_alt' => (string)($guide['imageAlt'] ?? $guide['title'] ?? ''),
            'publish_date' => $publishDate,
        ];
    }
    usort($items, static function (array $a, array $b): int {
        return strcmp($b['publish_date'], $a['publish_date']);
    });
    return array_slice($items, 0, max(1, $limit));
}

function df_portal_rotate_editorials(array $items, string $slot, int $changeEveryDays = 7): array {
    $count = count($items);
    if ($count < 2) return $items;
    $today = new DateTimeImmutable('now', new DateTimeZone('Europe/Rome'));
    $seed = (int)$today->format('z') + abs(crc32($slot));
    $step = max(1, $changeEveryDays);
    $offset = intdiv($seed, $step) % $count;
    if ($offset === 0) return $items;
    return array_merge(array_slice($items, $offset), array_slice($items, 0, $offset));
}


function df_portal_product_extra_label(string $key): string {
    static $labels=[
        'brand'=>['Marca','Brand','Marke','Marque','Marca','Merk','Marka'],
        'list'=>['Prezzo di listino','List price','Listenpreis','Prix catalogue','Precio de lista','Catalogusprijs','Cena katalogowa'],
        'reference'=>['Prezzo di riferimento','Reference price','Referenzpreis','Prix de référence','Precio de referencia','Referentieprijs','Cena referencyjna'],
        'savings'=>['Risparmi','You save','Du sparst','Vous économisez','Ahorras','Je bespaart','Oszczędzasz'],
        'available'=>['Disponibile','In stock','Auf Lager','En stock','Disponible','Op voorraad','Dostępny'],
        'scarce'=>['Scorte limitate','Limited stock','Begrenzter Bestand','Stock limité','Existencias limitadas','Beperkte voorraad','Ograniczona dostępność'],
        'prime'=>['Solo Prime','Prime only','Nur Prime','Prime uniquement','Solo Prime','Alleen Prime','Tylko Prime'],
        'early'=>['Accesso anticipato Prime','Prime early access','Prime-Vorabzugang','Accès anticipé Prime','Acceso anticipado Prime','Vroege Prime-toegang','Wcześniejszy dostęp Prime'],
        'ends'=>['Scadenza prevista tra','Scheduled end in','Voraussichtliches Ende in','Fin prévue dans','Fin previsto en','Verwacht einde over','Planowany koniec za'],
        'claimed'=>['Offerta riscattata','Deal claimed','Angebot eingelöst','Offre réclamée','Oferta canjeada','Deal geclaimd','Wykorzystano oferty'],
        'compare'=>['Confronta il prezzo in Europa','Compare the price in Europe','Preis in Europa vergleichen','Comparer le prix en Europe','Comparar el precio en Europa','Vergelijk de prijs in Europa','Porównaj cenę w Europie'],
        'condition'=>['Condizioni','Condition','Zustand','État','Estado','Conditie','Stan'],
        'new'=>['Nuovo','New','Neu','Neuf','Nuevo','Nieuw','Nowy'],
        'used'=>['Usato','Used','Gebraucht','Occasion','Usado','Gebruikt','Używany'],
        'refurbished'=>['Ricondizionato','Refurbished','Generalüberholt','Reconditionné','Reacondicionado','Gereviseerd','Odnowiony'],
        'unit'=>['Prezzo per unità','Unit price','Grundpreis','Prix unitaire','Precio por unidad','Eenheidsprijs','Cena jednostkowa'],
    ];$i=array_search(df_portal_lang(),['it','en','de','fr','es','nl','pl'],true);return $labels[$key][$i===false?0:$i]??'';
}
function df_portal_card_basis_label(array $product): string {
    $label=trim((string)($product['saving_basis_label']??''));
    // Do not call another reference type a list price. Normalize only known list/RRP labels.
    $known=['Prezzo consigliato','Prezzo di listino','List Price','Recommended Retail Price','RRP','UVP','Unverbindliche Preisempfehlung','Prix conseillé','Prix catalogue','Precio recomendado','Precio de lista','Adviesprijs','Catalogusprijs','Sugerowana cena detaliczna','Cena katalogowa'];
    return $label===''?df_portal_product_extra_label('reference'):(in_array(rtrim($label,':'),$known,true)?df_portal_product_extra_label('list'):rtrim($label,':'));
}
function df_portal_offer_extra_data(array $product, bool $demo=false): array {
    $extras=[];
    $enabled=static fn(string $key):bool=>$demo||DF_Personalization::cardEnabled($key);
    $print=static function(string $value,string $class='',string $key='')use(&$extras):void{if(trim($value)!=='')$extras[$key]= ['text'=>$value,'class'=>$class];};
    $fresh=(int)($product['retrieved_at']??0);$now=time();if($fresh<=0||$fresh>$now||$now-$fresh>3300)return [];
    if($enabled('unit')&&!empty($product['unit_price']))$print(df_portal_product_extra_label('unit').': '.(string)$product['unit_price'],'','unit');
    if($enabled('condition')){$condition=strtolower((string)($product['condition']??''));if(in_array($condition,['new','used','refurbished'],true))$print(df_portal_product_extra_label('condition').': '.df_portal_product_extra_label($condition),'','condition');}
    if($enabled('availability')){ $message=trim((string)($product['availability_message']??''));$type=str_replace('_','',strtoupper((string)($product['availability_type']??'')));if($message==='')$message=match($type){'INSTOCK'=>df_portal_product_extra_label('available'),'INSTOCKSCARCE'=>df_portal_product_extra_label('scarce'),default=>''};$print($message,$type==='INSTOCK'?'df-product-availability':'','availability'); }
    $end=(int)($product['deal_end_at']??0);$live=$end===0||$end>$now;
    if($live&&$enabled('prime')){$access=strtoupper((string)($product['deal_access_type']??''));if($access==='PRIME_EXCLUSIVE')$print(df_portal_product_extra_label('prime'),'df-product-prime','prime');elseif(in_array($access,['PRIMEEARLYACCESS','PRIME_EARLY_ACCESS'],true))$print(df_portal_product_extra_label('early'),'df-product-prime','prime');}
    // Countdown display policy: at most 30 days from the verified snapshot; no fabricated deadline.
    $rawEnd=$product['deal_end_at']??null;
    $validEnd=is_int($rawEnd)||(is_string($rawEnd)&&preg_match('/^[0-9]{1,12}$/D',$rawEnd));
    if($live&&$enabled('countdown')&&$validEnd&&$end>$now&&$end-$fresh<=30*86400)$extras['countdown']=['end'=>$end,'fresh_until'=>$fresh+3300,'label'=>df_portal_product_extra_label('ends')];
    $claimed=$product['deal_claimed']??null;if($live&&$enabled('claimed')&&is_numeric($claimed)&&is_finite((float)$claimed)&&(float)$claimed>=0&&(float)$claimed<=100){$value=(int)round((float)$claimed);$extras['claimed']=['value'=>$value,'label'=>df_portal_product_extra_label('claimed')];}
    return $extras;
}
/** Presentation data only: no API calls, HTML, persistence or additional catalog reads. */
function df_portal_product_card_data(array $product,string $market,bool $homepage=false,bool $demo=false): array {
    $query = (string)($product['query'] ?? $product['title'] ?? '');
    $verified = !empty($product['verified']) && empty($product['preview']);
    $href = $verified ? (string)($product['url'] ?? '') : '/search/?q=' . rawurlencode($query) . '&market=' . rawurlencode($market);
    $rank = max(1, (int)($product['rank'] ?? 1));
    $label = df_portal_catalog_text($verified ? 'Apri su Amazon' : 'Cerca il prodotto');
    // Image badges require an exact verified source label; never infer from rank or text.
    $badge=trim((string)($product['deal_badge']??''));
    $imageBadge=$verified && in_array($badge,['Scelta Amazon','Più venduto','Esclusiva Amazon',"Amazon's Choice",'Best Seller','Amazon Exclusive'],true)?$badge:'';
    $review=null;
    if($verified){
        $rating = (float)($product['review_rating'] ?? 0);
        $ratingsCount = (int)($product['review_count'] ?? 0);
        $reviewUrl = (string)($product['review_link'] ?? '');
        if ($rating > 0 && $rating <= 5 && $ratingsCount > 0) {
            $fillPercent = number_format($rating / 5 * 100, 1, '.', '');
            $reviewValidLink = df_portal_offers_valid_review_url($reviewUrl, $market);
            $review=['rating'=>$rating,'count'=>$ratingsCount,'url'=>$reviewUrl,'fill_percent'=>$fillPercent,'valid_link'=>$reviewValidLink];
        }
    }
    $updated=(int)($product['retrieved_at']??0);
    $fresh=$updated>0&&$updated<=time()&&time()-$updated<=3300;
    $updatedText=$verified&&$updated>0?(new DateTimeImmutable('@'.$updated))->setTimezone(new DateTimeZone('Europe/Rome'))->format('d/m H:i'):'';
    $compareHref='';
    if($homepage&&$verified&&($demo||DF_Personalization::cardEnabled('compare'))&&preg_match('/^[A-Z0-9]{10}$/D',(string)($product['asin']??''))) $compareHref='/compare/?'.http_build_query(['asin'=>$product['asin'],'market'=>$market,'lang'=>df_portal_lang()],'','&',PHP_QUERY_RFC3986);
    $commercial=null;
    if($verified){
        $commercial=[
            'discount'=>!empty($product['discount'])?(string)$product['discount']:null,
            'price'=>(string)($product['price']??''),
            'old_price'=>!empty($product['old_price'])?(string)$product['old_price']:null,
            'savings'=>$fresh&&($demo||DF_Personalization::cardEnabled('savings'))&&!empty($product['saving_display'])?'('.df_portal_product_extra_label('savings').' '.(string)$product['saving_display'].')':null,
            'basis'=>!empty($product['old_price'])&&$fresh&&($demo||DF_Personalization::cardEnabled('basis'))?df_portal_card_basis_label($product).':':null,
            'merchant'=>!empty($product['merchant'])?(string)$product['merchant']:null,
            'deal_badge'=>!empty($product['deal_badge'])?(string)$product['deal_badge']:null,
            'brand'=>($demo||DF_Personalization::cardEnabled('brand'))&&!empty($product['brand'])?df_portal_product_extra_label('brand').': '.(string)$product['brand']:null,
            'extras'=>df_portal_offer_extra_data($product,$demo),
        ];
    }
    $actions=[
        'buy_text'=>$verified?DF_Personalization::cardText('card_buy_text',df_portal_lang(),$demo):null,
        'compare_text'=>$compareHref!==''?DF_Personalization::cardText('card_compare_text',df_portal_lang(),$demo):null,
    ];
    return ['verified'=>$verified,'href'=>$href,'rank'=>$rank,'label'=>$label,'image_badge'=>$imageBadge,'review'=>$review,'fresh'=>$fresh,'updated_text'=>$updatedText,'compare_href'=>$compareHref,
        'identity'=>['favorite_key'=>$market.':'.(string)($product['asin']??$product['id']??'product-'.$rank),
            'title'=>(string)($product['title']??''),'share_title'=>(string)($product['title']??'Offerta Amazon'),
            'link_label'=>$label.': '.(string)($product['title']??'prodotto')],
        'media'=>['src'=>(string)($product['image']??''),'alt'=>(string)($product['image_alt']??$product['title']??'')],
        'commercial'=>$commercial,'actions'=>$actions];
}
/** Resolve editorial language and URL without emitting markup. */
function df_portal_guide_card_data(array $guide,string $lang): array {
    $href = '/blog/?article=' . rawurlencode((string)$guide['slug']);
    $blogLang=in_array($lang,['nl','pl'],true)?'en':$lang;
    if ($blogLang!=='it') {
        if(!defined('DF_INTERNAL')) define('DF_INTERNAL',true);
        static $blogEdits=null;
        // Isolate the included file's loop variables from the requested locale.
        if($blogEdits===null) $blogEdits=(static function():array {
            return require DF_ROOT.'/app/modules/search-engine/content/blog-translations.php';
        })();
        $localizedGuide=$blogEdits[$blogLang][$guide['slug']]??null;
        if(is_array($localizedGuide)) {
            $href.='&lang='.rawurlencode($blogLang);
            $guide['title']=(string)($localizedGuide['title']??$guide['title']);
            $guide['summary']=(string)($localizedGuide['summary']??$guide['summary']);
        }
    }
    $guide['href']=$href;
    $guide['category_label']=df_portal_catalog_text(strtoupper((string)$guide['category']));
    return $guide;
}
