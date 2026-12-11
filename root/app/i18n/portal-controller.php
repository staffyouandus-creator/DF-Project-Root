<?php
declare(strict_types=1);
/** Shared locale vocabulary; only public commerce routes couple locale and storefront. */
function df_portal_market_map(): array {return ['it'=>'IT','en'=>'UK','de'=>'DE','fr'=>'FR','es'=>'ES','nl'=>'NL','pl'=>'PL'];}
function df_portal_market_for_lang(string $lang): string {return df_portal_market_map()[$lang]??'IT';}
function df_portal_market_lang(string $market): string {return array_search($market,df_portal_market_map(),true)?:'it';}
function df_portal_market_domain(string $market): string {return ['IT'=>'amazon.it','UK'=>'amazon.co.uk','DE'=>'amazon.de','FR'=>'amazon.fr','ES'=>'amazon.es','NL'=>'amazon.nl','PL'=>'amazon.pl'][$market]??'amazon.it';}
function df_portal_market_currency(string $market): string {return ['UK'=>'GBP','PL'=>'PLN'][$market]??'EUR';}
function df_portal_christmas_keyword(string $market): string {return ['IT'=>'Natale','UK'=>'Christmas','DE'=>'Weihnachten','FR'=>'Noël','ES'=>'Navidad','NL'=>'Kerstmis','PL'=>'Boże Narodzenie'][$market]??'';}

function df_portal_locales(): array { static $v=null; return $v ??= require __DIR__.'/portal.php'; }
function df_portal_lang(): string {
    static $selected=null;
    if ($selected !== null) return $selected;
    $supported=df_portal_locales();
    $raw=$_GET['ui_lang']??null;
    $raw=is_string($raw)?strtolower(trim($raw)):'';
    // Explicit locale has priority over contradictory legacy market parameters.
    // Legacy market-only links select the corresponding locale on the commerce portal.
    if (!isset($supported[$raw]) && defined('DF_PORTAL_COMMERCIAL')) {
        $market=$_GET['market']??null;
        if(is_string($market)) {$legacy=array_search(strtoupper($market),df_portal_market_map(),true);if($legacy!==false)$raw=$legacy;}
    }
    if (isset($supported[$raw])) {
        $selected=$raw;
        if (!headers_sent()) setcookie('df_portal_lang',$selected,[
            'expires'=>time()+31536000,'path'=>'/','samesite'=>'Lax',
            'secure'=>!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS'])!=='off','httponly'=>false
        ]);
    } else {
        $cookie=$_COOKIE['df_portal_lang']??null;
        $selected=is_string($cookie)&&isset($supported[$cookie])?$cookie:'it';
    }
    return $selected;
}
function df_portal_t(string $key, ?string $lang=null): string {
    $catalog=df_portal_locales(); $lang=$lang??df_portal_lang();
    if($key==='announcement'){require_once dirname(__DIR__).'/config/Personalization.php';$override=DF_Personalization::editorial($lang);if(isset($override[$key]))return $override[$key];}
    return (string)($catalog[$lang][$key]??$catalog['it'][$key]??$key);
}
require_once __DIR__.'/portal-editorial.php';
require_once __DIR__.'/portal-catalog-text.php';
/** Small fixed map for section headings; dynamic editorial/merchandise titles are untouched. */
function df_portal_translate_phrase(string $text): string {
    $map=[
        'Le migliori offerte di oggi'=>'topDeals','Categorie popolari'=>'popularCategories',
        'Guide e approfondimenti'=>'guides','Scelte rapide'=>'quickChoices',
        'Vedi tutte le offerte'=>'allOffers','Vedi tutte le categorie'=>'allCategories',
        'Vedi tutte le guide'=>'allGuides','RISPARMIA'=>'sectionSave',
        'ESPLORA PER REPARTO'=>'sectionBrowse','ACQUISTA MEGLIO'=>'sectionLearn',
        'Selezioni aggiornate per confrontare i ribassi e scegliere con maggiore consapevolezza.'=>'sectionDealsDesc',
        'Dalla tecnologia alla casa: scegli il reparto che ti interessa.'=>'sectionCatsDesc',
        'Consigli e confronti pratici prima di scegliere un prodotto.'=>'sectionGuidesDesc',
        'ESPLORA'=>'sectionQuickKicker',
        'Parti dalle raccolte più utili per trovare ciò che cerchi.'=>'sectionQuickDesc',
        'Ricerca completa'=>'fullSearch',
    ];
    return isset($map[$text])?df_portal_t($map[$text]):$text;
}

/** Preserve language in same-origin commerce links (and seed Search on entry).
 * Only href attributes of anchors are touched; external links and assets untouched.
 * Canonical, hreflang, metadata and tool-specific selections are not rewritten. */
function df_portal_localize_navigation(string $html,string $lang,string $market): string {
    return preg_replace_callback('~(<a\b[^>]*?\s+href=")([^"]*)(")~i',static function($m)use($lang,$market){
        $url=html_entity_decode($m[2],ENT_QUOTES|ENT_HTML5,'UTF-8');
        if(!str_starts_with($url,'/')||str_starts_with($url,'//'))return $m[0];
        $p=parse_url($url);if(!is_array($p))return $m[0];$path=$p['path']??'';
        $commerce=preg_match('~^/(?:$|natale/$|offerte/$|(?:categorie|collezioni)/(?:[a-z0-9-]+/)?$)~D',$path)===1;
        if(!$commerce&&$path!=='/search/')return $m[0];
        // Preserve unrelated query components verbatim (including repeated keys
        // and encoded characters in owner-provided internal CTA URLs).
        $parts=isset($p['query'])&&$p['query']!==''?explode('&',$p['query']):[];$seen=[];$keep=[];
        foreach($parts as $part){$key=urldecode(explode('=',$part,2)[0]);
            if($commerce&&in_array($key,['ui_lang','market'],true))continue;
            $seen[$key]=true;$keep[]=$part;
        }
        $defaults=$commerce?['ui_lang'=>$lang,'market'=>$market]:['market'=>$market,'ui_lang'=>$lang,'lang'=>in_array($lang,['nl','pl'],true)?'en':$lang];
        foreach($defaults as $key=>$value)if(!isset($seen[$key]))$keep[]=rawurlencode($key).'='.rawurlencode($value);
        $href=$path.'?'.implode('&',$keep).(isset($p['fragment'])?'#'.$p['fragment']:'');
        return $m[1].htmlspecialchars($href,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8').$m[3];
    },$html)??$html;
}
