<?php
declare(strict_types=1);
define('DF_INTERNAL', true);
require_once dirname(__DIR__).'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitHtml(dirname(__DIR__)))exit;
// Handle forwarding before sessions, configuration, providers or analytics.
if (array_key_exists('df_forward', $_GET) || array_key_exists('df', $_GET)) {
    require __DIR__.'/forward.php';
    exit;
}
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
require_once dirname(__DIR__).'/app/modules/search-engine/services/AsinResolver.php';
require_once dirname(__DIR__).'/app/modules/search-engine/helpers.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/SiteChrome.php';
require_once dirname(__DIR__).'/app/templates/contact.php';
df_contact_session();
require_once dirname(__DIR__).'/app/modules/search-engine/shared/Analytics.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/MarketplaceCatalog.php';
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/templates/portal-chrome.php';
require_once dirname(__DIR__).'/app/templates/hero-visuals.php';
require_once dirname(__DIR__).'/app/config/Config.php';
$config = DF_ConfigRegistry::load('search');
$assetBase = rtrim((string)($config['assets_path'] ?? '/search/assets'), '/') . '/';
$searchApiBase = rtrim((string)($config['search_path'] ?? '/search/'), '/') . '/api/';
$suggestionsUrl = rtrim((string)($config['search_path'] ?? '/search/'), '/') . '/suggestions.php';
// The selected Amazon marketplace determines Compare's initial UI language.
// A manual portal-language choice (ui_lang) remains available independently.
$sourceMarket = isset($_GET['market']) && is_string($_GET['market']) ? strtoupper($_GET['market']) : '';
$compareMarketLocales=['IT'=>'it','DE'=>'de','FR'=>'fr','ES'=>'es','UK'=>'en','NL'=>'nl','PL'=>'pl'];
if (!isset($_GET['lang']) && isset($compareMarketLocales[$sourceMarket])) {
    $_GET['lang']=$compareMarketLocales[$sourceMarket];
}
[$language, $languageSource] = df_select_language($config, $_GET, $_COOKIE, $_SERVER);
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array(strtolower($_GET['lang']),['nl','pl'],true)) {
    $language=strtolower($_GET['lang']); $languageSource='query';
}
// The clean /compare/ URL is the Italian hreflang landing page.
if (df_language_supported($_GET['lang'] ?? null, $config) === '' && !in_array($language,['nl','pl'],true)) {
    $language = $config['default_lang'];
    $languageSource = 'default';
}
if ($languageSource === 'query' && in_array($language,['it','en','de','fr','es'],true)) df_set_language_cookie($config, $language);
$t = df_load_compare_locale($language);
$version = $config['version'];
$cacheKey = static function (string $asset) use ($version): string {
    $assetRoot = realpath(dirname(__DIR__).'/search/assets');
    $relative = preg_replace('~^assets/~', '', ltrim($asset, '/'));
    $path = $assetRoot ? realpath($assetRoot.'/'.$relative) : false;
    $root = $assetRoot;
    if (!$path || !$root || !str_starts_with($path,$root.DIRECTORY_SEPARATOR) || !is_file($path)) return $version;
    return $version.'-'.substr(hash_file('sha256',$path),0,12);
};
$seoAll = require dirname(__DIR__).'/app/modules/search-engine/data/compare-seo.php';
if (in_array($language,['nl','pl'],true)) {
    $compareSeo = array_replace($seoAll['en'], (require __DIR__.'/seo-nl-pl.php')[$language]);
} else { $compareSeo = $seoAll[$language]; }
$baseCompare = (string)($config['compare_url'] ?? 'https://dealfinder.altervista.org/compare/');
$compareCanonical = rtrim($baseCompare,'/').'/'.($language==='it'?'':'?lang='.rawurlencode($language));
require_once dirname(__DIR__).'/app/modules/search-engine/shared/AffiliateTags.php';
$markets=df_affiliate_market_catalog('compare');
require_once dirname(__DIR__).'/app/config/Config.php';
$providerCfg=DF_ConfigRegistry::load('providers');
$creatorsCfg=(array)($providerCfg['creators']??[]);
$featuresCfg=(array)($creatorsCfg['features']??[]);
$providerIsLive=in_array(($providerCfg['mode']??'legacy'),['hybrid','api'],true) && !empty($creatorsCfg['enabled']);
$approvedCodes=array_values(array_filter(array_map('strtoupper',(array)($creatorsCfg['approved_marketplaces']??[])),
    static fn(string $m):bool=>!in_array($m,(array)($creatorsCfg['blocked_marketplaces']??[]),true)));
$catalogReady=$providerIsLive && !empty($featuresCfg['search']);
// Public price aggregation remains subject to independent administrator authorization.
$apiCompareReady=$providerIsLive && !empty($featuresCfg['get_items']) && !empty($featuresCfg['comparison']) && !empty($creatorsCfg['comparison']['public_ui_enabled']);
$publicFallback=(array)($providerCfg['public_page_fallback']??[]);
$publicCompareReady=($publicFallback['enabled'] ?? false) === true;
$feedCfg=(array)($providerCfg['licensed_feed']??[]);
$feedCompareReady=($feedCfg['enabled']??false)===true && ($feedCfg['redistribution_permitted']??false)===true;
$thirdCompareReady=($providerCfg['public_comparators']['enabled']??false)===true;
$comparisonReady=$apiCompareReady || $publicCompareReady || $feedCompareReady || $thirdCompareReady;

$source= $_GET['market'] ?? 'IT';
if (!is_string($source) || !isset($markets[$source])) $source='IT';
$raw=$_GET['asin'] ?? $_GET['q'] ?? '';
if (!is_string($raw)) $raw='';
$raw=substr(trim($raw),0,2048);
// Index only the stable informational landing page, never a user-specific search.
$isLanding = $raw === '';
if($isLanding){require_once dirname(__DIR__).'/app/seo/SeoMetadataOverrides.php';$meta=DF_SeoMetadataOverrides::apply($compareCanonical,$compareSeo['seoTitle'],$compareSeo['seoDescription']);$compareSeo['seoTitle']=$meta['title'];$compareSeo['seoDescription']=$meta['description'];}
if (!$isLanding) header('X-Robots-Tag: noindex, follow');
$result=$raw!=='' ? DF_AsinResolver::recognize($raw,$markets) : ['type'=>'empty'];
if ($result['type']==='asin' && ($result['market']??'')!=='') $source=$result['market'];
// Other worldwide Amazon locales can be parsed as ASIN sources, but this UI only lists Europe.
if (!in_array($source,df_compare_active_marketplaces($providerCfg),true)) $source='IT';
function df_e(string $s):string {return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
$display=($result['type']??'')==='asin' ? $result['asin'] : $raw;
$rows = df_compare_market_rows($markets, df_compare_active_marketplaces($providerCfg));
$boot=['lang'=>$language,'texts'=>$t,'query'=>$raw,'type'=>$result['type'],'asin'=>($result['asin']??''),'market'=>$source,'rows'=>$rows,'catalogEnabled'=>$catalogReady,'comparisonEnabled'=>$comparisonReady,'batchEnabled'=>$comparisonReady,'approvedMarkets'=>$approvedCodes,'searchApiBase'=>$searchApiBase,'suggestionsUrl'=>$suggestionsUrl,'assetBase'=>$assetBase];
$json=json_encode($boot, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
// Same portal shell as /search/: shared branding, navigation, contact and footer.
$portalPage = require dirname(__DIR__).'/app/content/portal/it.php';
$portalVersion = (string)(DF_ConfigRegistry::load('portal')['version'] ?? '3.7.10.6');
$portalMarkets = (array)($portalPage['marketplaces'] ?? []);
$portalCategories = (array)($portalPage['categories'] ?? []);
$portalCodes = array_column($portalMarkets, 'code');
$portalMarket = in_array($source, $portalCodes, true) ? $source : 'IT';
if (!isset($_GET['ui_lang']) && isset($_GET['lang']) && in_array($language, ['it','en','de','fr','es','nl','pl'], true)) {
    $_GET['ui_lang'] = $language;
}
df_portal_lang();

?><!doctype html><html lang="<?=df_e($language)?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="<?=$isLanding ? 'index,follow,max-image-preview:large' : 'noindex,follow'?>"><meta name="theme-color" content="#182130">
<title><?=df_e($compareSeo['seoTitle'])?></title>
<meta name="description" content="<?=df_e($compareSeo['seoDescription'])?>">
<link rel="canonical" href="<?=df_e($compareCanonical)?>">
<?php if($isLanding): foreach(['it','en','de','es','fr','nl','pl'] as $code): ?>
<link rel="alternate" hreflang="<?=$code?>" href="<?=df_e($baseCompare.($code==='it'?'':'?lang='.$code))?>">
<?php endforeach; ?><link rel="alternate" hreflang="x-default" href="<?=df_e($baseCompare)?>"><?php endif; ?>
<meta property="og:type" content="website"><meta property="og:site_name" content="DealFinder">
<meta property="og:title" content="<?=df_e($compareSeo['seoTitle'])?>">
<meta property="og:description" content="<?=df_e($compareSeo['seoDescription'])?>">
<meta property="og:url" content="<?=df_e($compareCanonical)?>">
<meta property="og:image" content="<?=df_e(rtrim((string)$config['assets_url'],'/'))?>/img/brand/dealfinder-tool-og.jpg">
<meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta property="og:image:alt" content="DealFinder: <?=df_e($t['heading'])?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?=df_e($compareSeo['seoTitle'])?>">
<meta name="twitter:description" content="<?=df_e($compareSeo['seoDescription'])?>">
<meta name="twitter:image" content="<?=df_e(rtrim((string)$config['assets_url'],'/'))?>/img/brand/dealfinder-tool-og.jpg">
<meta name="twitter:image:alt" content="DealFinder: <?=df_e($t['heading'])?>">
<link rel="icon" href="<?=df_e($assetBase)?>img/brand/favicon-32.png" type="image/png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800&display=swap">
<?=df_stylesheet_links('compare')?>
<?=df_shared_stylesheet_tag('portal-home-v2')?>
<?=df_shared_stylesheet_tag('portal-mega-v1')?>
<link rel="stylesheet" href="/compare/assets/css/portal-compare-bridge-v1.css?v=r17r12">
<?=df_shared_stylesheet_tag('portal-chrome-parity-v1')?>
<?=df_shared_stylesheet_tag('portal-hero-compact')?>
<?php if($isLanding): ?><script type="application/ld+json"><?=df_json_encode_for_script([
 '@context'=>'https://schema.org','@type'=>'WebApplication','name'=>'DealFinder – Compara',
 'url'=>$compareCanonical,'applicationCategory'=>'ShoppingApplication','operatingSystem'=>'Any',
 'isAccessibleForFree'=>true,'inLanguage'=>$language,'description'=>$compareSeo['seoDescription'],
 'publisher'=>['@type'=>'Organization','name'=>'DealFinder','url'=>$config['site_url']]
])?></script><?php endif; ?>
<?=df_tracking_head(in_array($language,['nl','pl'],true)?'en':$language,'../')?>
</head><body class="df-portal df-compare-portal">
<?php df_portal_render_header_shared($portalPage, $portalMarket, $portalMarkets, 'compare', $portalCategories); ?>
<main class="wrap df-compare-main" id="mainContent" tabindex="-1"><?php df_portal_render_horizontal_hero(['type'=>'tool','slug'=>'compare','modifier'=>'df-catalog-hero--tool','kicker'=>(string)$t['tagline'],'title'=>(string)$t['heading'],'description'=>(string)$t['lead'],'id'=>'df-compare-tool-title']); ?>
<section class="panel" aria-label="<?=df_e($t['input'])?>"><form method="get" action="./" id="compareForm">
<input type="hidden" name="lang" id="compareLanguage" value="<?=df_e($language)?>">
<div class="df-search-fields">
  <div class="df-market-control">
    <label class="df-form-label" for="compareMarketPicker"><?=df_e($t['marketLabel'])?></label>
    <button class="df-compare-market-picker" id="compareMarketPicker" type="button" aria-expanded="false" aria-haspopup="listbox" aria-controls="compareMarketMenu">
      <img id="compareMarketFlag" alt="" width="24" height="16" src="<?=df_e($assetBase)?>img/flags/<?=df_e(strtolower($source))?>.svg">
      <span id="compareMarketLabel"><?=df_e($markets[$source]['label'])?></span><span class="df-chevron" aria-hidden="true"></span>
    </button>
    <div class="df-market-menu" id="compareMarketMenu" role="listbox" hidden></div>
    <select name="market" id="sourceMarket" class="df-native-market" aria-label="<?=df_e($t['marketLabel'])?>" tabindex="-1">
      <?php foreach($rows as $row): ?><option value="<?=df_e($row['code'])?>" <?=$row['code']===$source?'selected':''?>><?=df_e($row['label'])?></option><?php endforeach; ?>
    </select>
  </div>
  <div class="df-keyword-control">
    <label class="df-form-label" for="compareInput"><?=df_e($t['input'])?></label>
    <div class="df-keyword-shell"><span class="df-search-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19"><circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/></svg></span>
    <input id="compareInput" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="compareSuggestions" type="search" name="q" maxlength="2048" value="<?=df_e($display)?>" placeholder="<?=df_e($t['placeholder'])?>" autocomplete="off" spellcheck="false"></div>
    <div class="compare-suggestions" id="compareSuggestions" role="listbox" aria-label="<?=df_e($t['autocompleteLabel'])?>" hidden></div>
  </div>
  <button class="df-main-search-btn" id="compareSubmit" type="submit"><span class="df-submit-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="23" height="23"><circle cx="11" cy="11" r="6"/><path d="m16 16 4 4"/></svg></span><?=df_e($t['compareCta']??'Confronta prezzi')?></button>
</div>
</form>
</section>
<?php if (!$catalogReady && !$isLanding && ($result['type'] ?? '') === 'keyword'): ?>
<?php
$manualCopy = [
 'it'=>['Ricerca automatica non disponibile','Il provider Amazon di questo server non è attivo: non sono stati verificati prodotti o prezzi. Puoi comunque cercare manualmente lo stesso termine nei marketplace ufficiali:','Apri la ricerca su'],
 'en'=>['Automatic search unavailable','The Amazon provider is not active on this server: no products or prices have been verified. You can search for the same term manually on official marketplaces:','Search on'],
 'de'=>['Automatische Suche nicht verfügbar','Der Amazon-Anbieter ist auf diesem Server nicht aktiv. Es wurden keine Produkte oder Preise verifiziert. Du kannst direkt auf den offiziellen Marktplätzen suchen:','Suche auf'],
 'fr'=>['Recherche automatique indisponible','Le fournisseur Amazon n’est pas actif sur ce serveur : aucun produit ni prix n’a été vérifié. Vous pouvez rechercher manuellement sur les marketplaces officiels :','Rechercher sur'],
 'es'=>['Búsqueda automática no disponible','El proveedor Amazon no está activo en este servidor: no se han verificado productos ni precios. Puedes buscar manualmente en los marketplaces oficiales:','Buscar en'],
 'nl'=>['Automatisch zoeken niet beschikbaar','De Amazon-provider is niet actief op deze server. Er zijn geen producten of prijzen geverifieerd. Je kunt handmatig zoeken op de officiële marktplaatsen:','Zoeken op'],
 'pl'=>['Wyszukiwanie automatyczne niedostępne','Dostawca Amazon nie jest aktywny na tym serwerze. Nie zweryfikowano produktów ani cen. Możesz wyszukać ręcznie na oficjalnych rynkach:','Szukaj w'],
][$language] ?? ['Automatic search unavailable','No verified products or prices are available. Use official Amazon searches below:','Search on'];
?>
<div class="notice df-compare-provider-notice" role="status">
  <strong><?=df_e($manualCopy[0])?></strong>
  <p><?=df_e($manualCopy[1])?></p>
  <div class="df-compare-manual-links">
    <?php foreach ($rows as $row):
      $code=(string)($row['code']??''); $marketData=$markets[$code]??null;
      if(!is_array($marketData) || !preg_match('/^amazon(?:\.co\.uk|\.com\.be|\.[a-z]{2,3})$/D', (string)($marketData['domain']??'')))continue;
      $params=['k'=>substr($raw,0,160)];
      if (is_string($marketData['tag']??null) && preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$marketData['tag']))$params['tag']=$marketData['tag'];
      $amazonLink='https://'.$marketData['domain'].'/s?'.http_build_query($params,'','&',PHP_QUERY_RFC3986);
    ?>
    <a href="<?=df_e($amazonLink)?>" rel="sponsored nofollow noopener noreferrer" target="_blank"><?=df_e($manualCopy[2].' '.(string)($marketData['label']??$code))?></a>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<section id="keywordGallery" class="market-panel" <?=($result['type']??'')==='empty'||($result['type']??'')==='invalid'?'hidden':''?> aria-label="<?=df_e($t['galleryTitle'])?>">
  <h2 class="visually-hidden" id="compareResultsHeading"><?=df_e($t['galleryTitle'])?></h2>
  <div id="productGallery" class="df-gallery" aria-live="polite" aria-labelledby="compareResultsHeading"></div>
  <p id="galleryStatus" class="notice" role="status" aria-live="polite" <?=($result['type']??'')==='empty'?'hidden':''?>><?=df_e($t['catalogChecking'])?></p>
</section>
<div id="catalogStatus" class="notice wrap" role="status" aria-live="polite" hidden></div>
<?php if($isLanding): ?>
<section class="df-compare-guide" aria-labelledby="compareGuideHeading">
  <header class="df-compare-guide-head">
    <h2 id="compareGuideHeading"><?=df_e($compareSeo['readingHeading'])?></h2>
    <p><?=df_e($compareSeo['readingIntro'])?></p>
  </header>
  <div class="df-compare-guide-grid">
    <article class="df-compare-guide-card">
      <img src="<?=df_e($assetBase)?>img/editorial/amazon-confronto.webp?v=4.3.14" alt="<?=df_e($compareSeo['steps'][0]['alt'])?>" loading="lazy" decoding="async" width="765" height="506">
      <div><h3><?=df_e($compareSeo['title1'])?></h3><p><?=df_e($compareSeo['body1'])?></p></div>
    </article>
    <article class="df-compare-guide-card">
      <img src="<?=df_e($assetBase)?>img/editorial/spedizione-europa.webp?v=4.3.14" alt="<?=df_e($compareSeo['steps'][2]['alt'])?>" loading="lazy" decoding="async" width="765" height="506">
      <div><h3><?=df_e($compareSeo['title2'])?></h3><p><?=df_e($compareSeo['body2'])?></p></div>
    </article>
  </div>
  <p class="df-compare-guide-tip"><strong><?=df_e($compareSeo['steps'][1]['title'])?>:</strong> <?=df_e($compareSeo['steps'][1]['body'])?></p>
</section>
<section class="df-compare-faq" aria-labelledby="compareFaqHeading">
  <h2 id="compareFaqHeading"><?=df_e($compareSeo['faqHeading'])?></h2>
  <?php foreach ($compareSeo['faq'] as $faq): ?>
  <details class="df-compare-faq-item"><summary><?=df_e($faq['q'])?></summary><p><?=df_e($faq['a'])?></p></details>
  <?php endforeach; ?>
  <p class="df-compare-faq-guides"><a href="<?=df_e((string)$config['blog_path'])?><?=($language==='it'?'':'?lang='.rawurlencode($language))?>" title="<?=df_e($compareSeo['faqGuideLink'])?>"><?=df_e($compareSeo['faqGuideLink'])?></a></p>
</section>
<?php endif; ?>
</main><aside class="wrap df-policy-footer" aria-label="<?=df_e($t['priceMayChange'])?>">
<div class="df-price-policy"><strong><?=df_e($t['priceMayChange'])?></strong><p><?=df_e($t['fullPriceDisclaimer'])?></p></div></aside>
<?php df_portal_render_footer_shared($portalMarket, $portalVersion); ?>
<?=df_shared_script_tag('nav-scroll')?>
<?=df_shared_script_tag('portal-home-v2')?>
<?=df_shared_script_tag('portal-mega-v1')?>
<?=df_shared_script_tag('contact-hub-exact')?>
<script id="compareBootstrap" type="application/json"><?=$json ?: '{}'?></script><?=df_shared_script_tag('compare-logic')?><script defer src="/compare/assets/js/compare.js?v=r17r12-<?=df_e($version.'-'.substr(hash_file('sha256',__DIR__.'/assets/js/compare.js'),0,12))?>"></script>
</body></html>
