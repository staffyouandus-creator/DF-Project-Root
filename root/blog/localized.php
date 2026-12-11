<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL') || !isset($requestedLang)) { http_response_code(404); exit; }
$dict=require dirname(__DIR__).'/app/modules/search-engine/content/blog-translations.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/EditorialVisuals.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/EditorialAffiliateLinks.php';
require_once dirname(__DIR__).'/app/templates/hero-visuals.php';
if(!isset($dict[$requestedLang])){http_response_code(404);exit;}
$lang=$requestedLang;$editions=array_intersect_key($dict[$lang],$guides);
$assetBase=rtrim((string)($config['assets_path']??'/search/assets'),'/').'/';
$slug=is_string($_GET['article']??null)?trim($_GET['article']):'';
// A non-translated article always resolves to its original Italian canonical URL.
if($slug!==''&&!isset($editions[$slug])) {
    $target=isset($guides[$slug])?'/blog/?article='.rawurlencode($slug):'/blog/';
    header('Location: '.$target,true,302);exit;
}
$h=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
/** Preserve legacy image URLs for translated older posts; use curated illustration for new slugs. */
function dfg_local_illustration_src(string $slug,array $guides,string $version):string {
    $revised=(string)($guides[$slug]['image'] ?? '');
    if (dfg_versioned_cover_stem($revised) !== null) return $revised;
    if (is_file(dirname(__DIR__).'/search/assets/img/editorial/'.$slug.'.webp')) {
        return df_search_asset_url('img/editorial/'.$slug.'.webp').'?v='.rawurlencode($version);
    }
    return (string)($guides[$slug]['image'] ?? df_search_asset_url('img/editorial/checklist-acquisto.webp'));
}

$labels=[
 'en'=>['Blog & guides','Practical guides for European Amazon shoppers','Independent buying guides and practical ideas for more informed choices.','Read article','How to read this article','Read in','Search a product or ASIN','Open DealFinder search','Affiliate disclosure','As an Amazon Associate, DealFinder earns from qualifying purchases made through marked links. Prices and availability must be verified directly on Amazon.','Italian archive','Editorial illustration','Sections'],
 'de'=>['Blog & Ratgeber','Praktische Ratgeber für Einkäufe bei Amazon in Europa','Unabhängige Kaufberatung und praktische Tipps für bessere Entscheidungen.','Artikel lesen','Inhalt','Lesen auf','Produktname oder ASIN suchen','DealFinder-Suche öffnen','Affiliate-Hinweis','Als Amazon-Partner verdient DealFinder an qualifizierten Käufen über gekennzeichnete Links. Bitte Preise und Verfügbarkeit direkt bei Amazon prüfen.','Italienisches Archiv','Redaktionelle Illustration','Abschnitte'],
 'es'=>['Blog y guías','Consejos prácticos para comprar en Amazon Europa','Guías de compra independientes y consejos prácticos para elegir con criterio.','Leer artículo','Contenido','Leer en','Buscar producto o ASIN','Abrir la búsqueda DealFinder','Aviso de afiliación','Como Afiliado de Amazon, DealFinder obtiene ingresos por compras que cumplan los requisitos realizadas mediante enlaces identificados. Confirma precios y disponibilidad en Amazon.','Archivo en italiano','Ilustración editorial','Secciones'],
 'fr'=>['Blog et guides','Conseils pratiques pour acheter sur Amazon en Europe','Guides d’achat indépendants et conseils pratiques pour mieux choisir.','Lire l’article','Sommaire','Lire en','Rechercher un produit ou un ASIN','Ouvrir la recherche DealFinder','Information affiliation','En tant que Partenaire Amazon, DealFinder peut percevoir une commission sur les achats remplissant les conditions requises via des liens signalés. Vérifiez les prix et la disponibilité sur Amazon.','Archives italiennes','Illustration éditoriale','Sections'],
][$lang];
$selected=$slug!==''?$editions[$slug]:null;
// Match the Italian archive: server-side filtering, search and nine cards per page.
$filterCategories=['Guide','Risparmio','Prodotti','News'];
$category=is_string($_GET['category']??null)?trim($_GET['category']):'';
if(!in_array($category,$filterCategories,true))$category='';
$term=is_string($_GET['q']??null)?trim($_GET['q']):'';
$chars=preg_split('//u',$term,-1,PREG_SPLIT_NO_EMPTY);
$term=is_array($chars)?implode('',array_slice($chars,0,90)):'';
$pageValue=$_GET['page']??'1';
$pageValid=(is_string($pageValue)||is_int($pageValue)) && (bool)preg_match('/^[1-9][0-9]{0,3}$/D',(string)$pageValue);
$page=$pageValid?(int)$pageValue:1;
$filtered=[];
// The publication order comes from the Italian catalogue, not the order in translation files.
foreach(array_reverse($guides,true) as $key=>$guide){
    if(!isset($editions[$key]))continue;
    if($category!==''&&($guide['category']??'')!==$category)continue;
    $edition=$editions[$key];
    if($term!==''&&stripos((string)$edition['title'].' '.(string)$edition['summary'].' '.(string)$guide['category'],$term)===false)continue;
    $filtered[$key]=$edition;
}
$totalFiltered=count($filtered);
$pageSize=9;
$totalPages=max(1,(int)ceil($totalFiltered/$pageSize));
$notFound=false;
if(!$selected&&(!$pageValid||$page>$totalPages)){
    http_response_code(404);
    $notFound=true;
    $page=1;
}
$pageItems=array_slice($filtered,($page-1)*$pageSize,$pageSize,true);
$archiveUrl=static function(int $targetPage=1,string $targetCategory='',string $targetTerm='')use($lang):string {
    $args=['lang'=>$lang];
    if($targetCategory!=='')$args['category']=$targetCategory;
    if($targetTerm!=='')$args['q']=$targetTerm;
    if($targetPage>1)$args['page']=$targetPage;
    return '/blog/?'.http_build_query($args,'','&',PHP_QUERY_RFC3986);
};
$base=(string)($config['blog_url'] ?? 'https://dealfinder.altervista.org/blog/');
$canonical=$base.($slug?'?article='.rawurlencode($slug).'&lang='.$lang:'?lang='.$lang.($category===''&&$term===''&&$page>1?'&page='.$page:''));
$archiveL10n=[
 'en'=>['All','Savings','Products','News','Guides','Search articles…','Search','Articles','article','articles','Page','of','Previous','Next','No articles found.','View all articles','Blog page not found','Filter by topic','Article pages'],
 'de'=>['Alle','Sparen','Produkte','News','Ratgeber','Artikel suchen…','Suchen','Artikel','Artikel','Artikel','Seite','von','Zurück','Weiter','Keine Artikel gefunden.','Alle Artikel anzeigen','Blogseite nicht gefunden','Nach Thema filtern','Artikelseiten'],
 'fr'=>['Tous','Économies','Produits','Actualités','Guides','Rechercher des articles…','Rechercher','Articles','article','articles','Page','sur','Précédent','Suivant','Aucun article trouvé.','Voir tous les articles','Page du blog introuvable','Filtrer par thème','Pages des articles'],
 'es'=>['Todos','Ahorro','Productos','Noticias','Guías','Buscar artículos…','Buscar','Artículos','artículo','artículos','Página','de','Anterior','Siguiente','No se han encontrado artículos.','Ver todos los artículos','Página del blog no encontrada','Filtrar por tema','Páginas de artículos'],
][$lang];
$categoryDisplay=['Guide'=>$archiveL10n[4],'Risparmio'=>$archiveL10n[1],'Prodotti'=>$archiveL10n[2],'News'=>$archiveL10n[3]];
$shareCopy=['en'=>'Copy link','de'=>'Link kopieren','es'=>'Copiar enlace','fr'=>'Copier le lien'][$lang];
$sourceLabel=['en'=>'Editorial team','de'=>'Redaktion','es'=>'Redacción','fr'=>'Rédaction'][$lang];
$categoryLabel=['en'=>'Guides','de'=>'Ratgeber','es'=>'Guías','fr'=>'Guides'][$lang];
$title=$selected?$selected['title']:($notFound?$archiveL10n[16]:$labels[0].($page>1?' · '.$archiveL10n[10].' '.$page:''));
$summary=$selected?$selected['summary']:$labels[1];
$coverSlug=$selected?$slug:'che-cosa-e-asin';
// Prefer a release-versioned social cover for a revised article.
if ($selected) {
    $revisedCover=dfg_versioned_cover_stem((string)($guides[$slug]['image'] ?? ''));
    if ($revisedCover !== null && is_file(dirname(__DIR__).'/search/assets/img/editorial/social/'.$revisedCover.'.webp')) $coverSlug=$revisedCover;
}
if ($selected && !is_file(dirname(__DIR__).'/search/assets/img/editorial/social/'.$coverSlug.'.webp')) {
    $coverSlug=basename((string)parse_url((string)($guides[$slug]['image'] ?? ''), PHP_URL_PATH), '.webp');
    if (preg_match('/-editorial-370[0-9]{2,3}$/D', $coverSlug) === 1 && $revisedCover === null) $coverSlug=$slug;
    if (!is_file(dirname(__DIR__).'/search/assets/img/editorial/social/'.$coverSlug.'.webp')) $coverSlug='che-cosa-e-asin';
}
$img='https://dealfinder.altervista.org/search/assets/img/editorial/social/'.rawurlencode($coverSlug).'.webp?v='.rawurlencode($config['version']);
$original=$slug!==''?($guides[$slug]??null):null;
// Nella pagina indice non è selezionato alcun articolo: evitare accessi a null.
$published=is_array($original)?(string)($selected['translationDate']??$original['publishDate']??''):'';
$modified=is_array($selected)&&isset($selected['dateModified'])?max($published,(string)$selected['dateModified']):(is_array($original)?(string)($original['dateModified']??$published):$published);
$ld=$selected?['@context'=>'https://schema.org','@type'=>'Article','headline'=>$title,'description'=>$summary,'inLanguage'=>$lang,'image'=>$img,'datePublished'=>$published,'dateModified'=>$modified,'author'=>['@type'=>'Organization','name'=>'Redazione DealFinder'],'publisher'=>['@type'=>'Organization','name'=>'DealFinder Tool'],'mainEntityOfPage'=>$canonical]:null;
require_once dirname(__DIR__).'/app/seo/SeoMetadataOverrides.php';
$baseSeoTitle=(!empty($selected['seo_title'])?$selected['seo_title']:$title).' · DealFinder';$baseSeoDescription=!empty($selected['seo_description'])?$selected['seo_description']:$summary;$meta=['title'=>$baseSeoTitle,'description'=>$baseSeoDescription];
if(!$notFound&&($selected||($category===''&&$term==='')))$meta=DF_SeoMetadataOverrides::apply($canonical,$baseSeoTitle,$baseSeoDescription);
$seoSocialTitle=$meta['title']!==$baseSeoTitle?$meta['title']:$title;
header('Content-Type: text/html; charset=utf-8');
header('Content-Language: '.$lang);
header('X-Content-Type-Options: nosniff');
?><!doctype html><html lang="<?=$lang?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<?php if($selected): ?><meta name="df-blog-translation" content="available"><?php endif;?>
<meta name="description" content="<?=$h($meta['description'])?>">
<meta name="robots" content="<?=($notFound||(!$selected&&($category!==''||$term!=='')))?'noindex,follow':'index,follow,max-image-preview:large'?>">
<title><?=$h($meta['title'])?></title><link rel="canonical" href="<?=$h($canonical)?>">
<?php if(!$selected&&!$notFound&&$page>1):?><link rel="prev" href="<?=$h('https://dealfinder.altervista.org'.$archiveUrl($page-1,$category,$term))?>"><?php endif;?>
<?php if(!$selected&&!$notFound&&$page<$totalPages):?><link rel="next" href="<?=$h('https://dealfinder.altervista.org'.$archiveUrl($page+1,$category,$term))?>"><?php endif;?>
<?php
// Advertise only real, complete localized equivalents; never point hreflang to a fallback redirect.
$alternates=['it'];
if($selected) {
  foreach(['en','de','es','fr'] as $candidate) {
    if(isset($dict[$candidate][$slug])) $alternates[]=$candidate;
  }
} else {
  foreach(['en','de','es','fr'] as $candidate) $alternates[]=$candidate;
}
if (!$selected && ($page>1 || $category!=='' || $term!=='' || $notFound)) $alternates=[];
foreach($alternates as $alt):
$altUrl=$base.($slug?'?article='.rawurlencode($slug):'');
if($alt!=='it')$altUrl.=($slug?'&':'?').'lang='.$alt; ?>
<link rel="alternate" hreflang="<?=$alt?>" href="<?=$h($altUrl)?>">
<?php endforeach; ?>
<?php if($selected || ($page===1 && $category==='' && $term==='' && !$notFound)): ?><link rel="alternate" hreflang="x-default" href="<?=$h($base.($slug?'?article='.rawurlencode($slug):''))?>"><?php endif; ?>
<meta property="og:type" content="<?=$selected?'article':'website'?>"><meta property="og:title" content="<?=$h($seoSocialTitle)?>"><meta property="og:description" content="<?=$h($meta['description'])?>"><meta property="og:url" content="<?=$h($canonical)?>"><meta property="og:image" content="<?=$h($img)?>"><meta name="twitter:card" content="summary_large_image"><?php if($selected && $revisedCover !== null && $coverSlug === $revisedCover && preg_match('/-editorial-370[0-9]{2,3}$/D', $coverSlug) === 1): ?><meta property="og:image:width" content="1280"><meta property="og:image:height" content="720"><meta name="twitter:image" content="<?=$h($img)?>"><?php endif; ?>
<?php if($ld): ?><script type="application/ld+json"><?=json_encode($ld,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR)?></script><?php endif;?>
<link rel="icon" href="<?=$h($assetBase)?>img/brand/favicon-32.png" type="image/png">
<?php if($selected): ?><link rel="preload" as="image" href="<?=$h(dfg_local_illustration_src($slug,$guides,'4.3.17'))?>"<?=dfg_responsive_cover_attrs(dfg_local_illustration_src($slug,$guides,'4.3.17'),true)?> fetchpriority="high" data-df-article-preload><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800&display=swap">
<?=df_stylesheet_links('blog')?>
<?=df_shared_stylesheet_tag('portal-home-v2')?>
<?=df_shared_stylesheet_tag('portal-mega-v1')?>
<link rel="stylesheet" href="/blog/assets/css/portal-blog-bridge-v1.css?v=<?=$h($portalVersion)?>">
<?=df_shared_stylesheet_tag('portal-chrome-parity-v1')?>
<?=df_shared_stylesheet_tag('portal-hero-compact')?>
<?=df_tracking_head($lang, '../')?>
</head><body class="df-portal df-blog-portal">
<?php df_portal_render_header_shared($portalPage, $portalMarket, $portalMarkets, 'blog', $portalCategories); ?>
<main id="mainContent" tabindex="-1" class="dfg-wrap">
<?php ob_start(); ?><nav class="dfg-breadcrumb" aria-label="Breadcrumb"><a href="/?lang=<?=$lang?>">DealFinder</a><span aria-hidden="true">›</span><a href="?lang=<?=$lang?>">Blog</a><?php if($selected): ?><span aria-hidden="true">›</span><span aria-current="page"><?=$h($title)?></span><?php endif; ?></nav><?php $heroBreadcrumb = (string)ob_get_clean(); ?>
<?php if(!$selected): ?>
<?php df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--blog', 'type' => 'blog', 'slug' => 'blog-l10n-' . $lang . '-' . strtolower($category ?: 'all') . '-' . ($term !== '' ? substr(md5($term),0,8) : 'all') . '-p' . $page, 'kicker' => 'DEALFINDER / BLOG', 'title' => (string)$labels[0], 'description' => (string)$labels[2], 'id' => 'df-blog-l10n-title', 'breadcrumb_html' => $heroBreadcrumb]); ?>
<?php if($notFound):?><section class="dfg-list"><p class="dfg-empty"><?=$h($archiveL10n[16])?>. <a href="<?=$h($archiveUrl())?>"><?=$h($archiveL10n[15])?></a>.</p></section><?php else: ?>
<section class="dfg-list" aria-label="<?=$h($archiveL10n[7])?>">
<div class="dfg-blog-tools">
<nav class="dfg-filters" aria-label="<?=$h($archiveL10n[17])?>"><a class="dfg-filter<?=$category===''?' is-active':''?>" href="<?=$h($archiveUrl(1,'',$term))?>"<?=$category===''?' aria-current="page"':''?>><?=$h($archiveL10n[0])?></a><?php foreach($filterCategories as $cat):?><a class="dfg-filter<?=$category===$cat?' is-active':''?>" href="<?=$h($archiveUrl(1,$cat,$term))?>"<?=$category===$cat?' aria-current="page"':''?>><?=dfg_category_icon($cat)?><?=$h($categoryDisplay[$cat])?></a><?php endforeach;?></nav>
<form class="dfg-blog-search" role="search" method="get" action="/blog/"><input type="hidden" name="lang" value="<?=$h($lang)?>"><?php if($category!==''):?><input type="hidden" name="category" value="<?=$h($category)?>"><?php endif;?><label for="blogSearch" class="visually-hidden"><?=$h($archiveL10n[5])?></label><span class="dfg-search-shell"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><input type="search" name="q" id="blogSearch" maxlength="90" placeholder="<?=$h($archiveL10n[5])?>" value="<?=$h($term)?>" autocomplete="off"></span><button class="dfg-search-submit" type="submit"><?=$h($archiveL10n[6])?></button></form>
</div>
<p id="blogCount" class="dfg-blog-count" role="status" aria-live="polite"><?=$notFound?$h($archiveL10n[16]):($totalFiltered.' '.$h($totalFiltered===1?$archiveL10n[8]:$archiveL10n[9]).($totalPages>1?' · '.$h($archiveL10n[10]).' '.$page.' '.$h($archiveL10n[11]).' '.$totalPages:''))?></p>
<div class="dfg-grid" id="blogGrid">
<?php foreach($pageItems as $key=>$item):?>
<a class="dfg-card" href="?article=<?=rawurlencode($key)?>&amp;lang=<?=$lang?>"><div class="dfg-card-photo"><img src="<?=$h(dfg_local_illustration_src($key,$guides,'4.3.17'))?>" alt=""<?=dfg_cover_dimensions(dfg_local_illustration_src($key,$guides,'4.3.17'))?><?=dfg_responsive_cover_attrs(dfg_local_illustration_src($key,$guides,'4.3.17'),false,true)?> loading="lazy"></div><div class="dfg-card-copy"><span class="dfg-category"><?=dfg_category_icon($guides[$key]['category']??'Guide')?><?=$h($categoryDisplay[$guides[$key]['category']??'Guide']??$categoryLabel)?></span><h3><?=$h($item['title'])?></h3><p><?=$h($item['summary'])?></p><span class="dfg-read"><?=$h($labels[3])?> →</span></div></a>
<?php endforeach; ?></div>
<?php if(!$pageItems):?><p class="dfg-empty"><?=$h($archiveL10n[14])?> <a href="<?=$h($archiveUrl())?>"><?=$h($archiveL10n[15])?></a>.</p><?php endif; ?>
<?php if($totalPages>1):?><nav class="dfg-pagination" aria-label="<?=$h($archiveL10n[18])?>">
<?php if($page>1):?><a class="dfg-page-step" rel="prev" href="<?=$h($archiveUrl($page-1,$category,$term))?>#blogCount" aria-label="<?=$h($archiveL10n[12])?>">← <?=$h($archiveL10n[12])?></a><?php endif; ?>
<?php for($n=1;$n<=$totalPages;$n++):?><a class="dfg-page-number<?=$n===$page?' is-current':''?>" href="<?=$h($archiveUrl($n,$category,$term))?>#blogCount"<?=$n===$page?' aria-current="page"':''?>><?=$n?></a><?php endfor; ?>
<?php if($page<$totalPages):?><a class="dfg-page-step" rel="next" href="<?=$h($archiveUrl($page+1,$category,$term))?>#blogCount" aria-label="<?=$h($archiveL10n[13])?>"><?=$h($archiveL10n[13])?> →</a><?php endif; ?>
</nav><?php endif; ?>
<p class="dfg-translations-note"><a href="/blog/">🇮🇹 <?=$h($labels[10])?> →</a></p></section>
<?php endif; ?>
<?php else: ?>
<?php df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--blog', 'type' => 'blog', 'slug' => 'blog-l10n-article-' . $lang . '-' . $slug, 'kicker' => 'DEALFINDER / BLOG', 'title' => (string)$title, 'description' => (string)$summary, 'id' => 'df-blog-l10n-article-title', 'image_priority' => 'auto', 'breadcrumb_html' => $heroBreadcrumb]); ?>
<article class="dfg-article"><header class="dfg-article-head dfg-article-head--meta"><div class="dfg-byline"><span><?=dfg_byline_icon('author')?><?=$h($sourceLabel)?> DealFinder</span><span><?=dfg_byline_icon('date')?><time datetime="<?=$h($published)?>"><?=$h($published)?></time></span><span><?=dfg_byline_icon('time')?><?=((int)($original['minutes']??6))?> min</span><div class="dfg-share" aria-label="Share"><button type="button" class="dfg-share-native" data-native-share data-url="<?=$h($canonical)?>" data-title="<?=$h($title)?>" aria-label="<?=$h(['en'=>'Share with apps','de'=>'Mit Apps teilen','es'=>'Compartir con apps','fr'=>'Partager avec des apps'][$lang])?>"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="2"/><circle cx="6" cy="12" r="2"/><circle cx="18" cy="19" r="2"/><path d="m8 11 8-5M8 13l8 5"/></svg><span><?=$h(['en'=>'Share','de'=>'Teilen','es'=>'Compartir','fr'=>'Partager'][$lang])?></span></button><span class="dfg-share-result" role="status" aria-live="polite"></span></div></div></header>
<?php $dfgCoverLocale=dfg_editorial_cover_entry(dfg_local_illustration_src($slug,$guides,'4.3.17'))['localized'][$lang] ?? []; ?>
<figure class="dfg-article-hero"><img src="<?=$h(dfg_local_illustration_src($slug,$guides,'4.3.17'))?>"<?=dfg_responsive_cover_attrs(dfg_local_illustration_src($slug,$guides,'4.3.17'))?> alt="<?=$h($dfgCoverLocale['alt'] ?? $title)?>"<?=dfg_cover_dimensions(dfg_local_illustration_src($slug,$guides,'4.3.17'),765,505,true)?> loading="eager" decoding="async" fetchpriority="high"><?php if(!empty($dfgCoverLocale['caption'])): ?><figcaption><?=$h($dfgCoverLocale['caption'])?></figcaption><?php endif; ?></figure>

<div class="dfg-reading-progress" id="dfgReadingProgress" aria-hidden="true"></div>
<div class="dfg-article-layout"><div class="dfg-article-body">
<?php $linkedCount=0; $linkedTerms=[]; ?>
<div class="dfg-introduction dfg-lead"><span class="dfg-lead-label">DEALFINDER · BLOG</span><?=DF_EditorialMarkup::render($selected['intro'],function($text)use($slug,$lang,&$linkedCount,&$linkedTerms){return dfg_localized_affiliate_paragraphs($text,$slug,$lang,$linkedCount,$linkedTerms);})?></div>
<?php foreach($selected['sections'] as $i=>$section):?><section id="step-<?=$i+1?>"><h2><?=$h($section[0])?></h2><?=dfg_section_media($slug,$section[0],$i,$lang)?><?=DF_EditorialMarkup::render($section[1],function($text)use($slug,$lang,&$linkedCount,&$linkedTerms){return dfg_localized_affiliate_paragraphs($text,$slug,$lang,$linkedCount,$linkedTerms);})?></section><?php endforeach;?>
<?php
// The existing localized guides retain the widget in their content. For any
// future translated guide without an inline widget, show it below the index.
$localQuickCheckInline=in_array($slug,['che-cosa-e-asin','prezzo-spedizione-totale'],true);
ob_start(); ?>
<aside class="dfg-quick-check"><div class="dfg-quick-heading"><h2><?=$h($labels[7])?></h2></div><form action="<?=$h((string)$config['search_path'])?>" method="get" role="search" class="dfg-quick-form"><label for="localQuery" class="visually-hidden"><?=$h($labels[6])?></label><input id="localQuery" type="search" name="q" maxlength="160" placeholder="<?=$h($labels[6])?>" list="dfgLocalSuggestions" required><datalist id="dfgLocalSuggestions"><option value="Kindle 2024"><option value="SSD NVMe"><option value="Fire TV Stick 4K"></datalist><input type="hidden" name="lang" value="<?=$lang?>"><button type="submit"><?=$h($labels[7])?> →</button></form></aside>
<?php $localQuickCheckMarkup=ob_get_clean();if($localQuickCheckInline)echo $localQuickCheckMarkup; ?>
<?php $affiliateFooter=match($lang){
'en'=>['As an Amazon Associate, DealFinder earns from qualifying purchases through marked links.','Prices and availability can change: verify the current offer on Amazon.'],
'de'=>['Als Amazon-Partner verdient DealFinder an qualifizierten Käufen über gekennzeichnete Links.','Preise und Verfügbarkeit können sich ändern: Prüfen Sie das aktuelle Amazon-Angebot.'],
'es'=>['Como Afiliado de Amazon, DealFinder obtiene ingresos por compras que cumplan los requisitos mediante enlaces identificados.','Los precios y la disponibilidad pueden cambiar: comprueba la oferta actual en Amazon.'],
'fr'=>['En tant que Partenaire Amazon, DealFinder peut percevoir une commission sur les achats éligibles via les liens signalés.','Les prix et disponibilités peuvent évoluer : vérifiez l’offre actuelle sur Amazon.'],
}; ?>
<footer class="dfg-editorial-footer" aria-label="<?=$h($labels[8])?>"><div class="dfg-editorial-footer-head"><span class="dfg-editorial-info-cell"><svg class="dfg-footer-info" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/></svg></span><p class="dfg-affiliate-disclosure"><?=$h($affiliateFooter[0])?></p><p class="dfg-disclaimer-conditions"><?=$h($affiliateFooter[1])?></p></div></footer>
</div><div class="dfg-side"><aside class="dfg-toc"><p><?=$h($labels[4])?></p><ol><?php foreach($selected['sections'] as $i=>$section):?><li><a href="#step-<?=$i+1?>"><?=$h($section[0])?></a></li><?php endforeach;?></ol></aside><?php if(!$localQuickCheckInline)echo $localQuickCheckMarkup; ?></div></div></article>
<?=dfg_article_navigation($slug,$guides,$editions,$lang)?>
<?=dfg_blog_navigation_runtime($slug,$guides,$editions,$lang)?>
<?php endif; ?>
</main><?php df_portal_render_footer_shared($portalMarket, $portalVersion); ?>
<?=df_bootstrap_script_tag('blog-localized')?><?=df_shared_script_tag('nav-scroll')?><?=df_shared_script_tag('portal-home-v2')?><?=df_shared_script_tag('portal-mega-v1')?><?=df_shared_script_tag('contact-hub-exact')?><?=df_shared_script_tag('blog-extras')?>
</body></html>
