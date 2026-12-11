<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/renderer.php';
require_once __DIR__ . '/stylesheet-assets.php';
require_once __DIR__ . '/../services/PortalOffers.php';
require_once __DIR__ . '/portal-catalog.php';
require_once __DIR__ . '/portal-chrome.php';
require_once __DIR__ . '/../services/PortalPresentationData.php';
require_once __DIR__ . '/../services/PortalHeroPresentationData.php';
require_once __DIR__ . '/../services/PortalHeroRenderData.php';

require_once __DIR__.'/portal-product-card.php';

/** Original nine Search Tool shortcuts, adapted to the portal's horizontal slider. */
function df_portal_render_quick_choices(string $market): void {
    if (!defined('DF_INTERNAL')) define('DF_INTERNAL', true);
    $defs = require dirname(__DIR__) . '/modules/search-engine/data/quick-links.php';
    $uiLocale=df_portal_lang();
    $uiLocale=in_array($uiLocale,['it','en','de','es','fr'],true)?$uiLocale:'en';
    $labels = require dirname(__DIR__) . '/modules/search-engine/locales/'.$uiLocale.'.php';
    $stores = (static function (): array { return require dirname(__DIR__) . '/modules/search-engine/data/marketplaces.php'; })();
    $store = (array)($stores[$market] ?? []);
    $domain = (string)($store['domain'] ?? '');
    $tag = (string)($store['tag'] ?? '');
    $validHost = preg_match('/^amazon\\.(?:it|de|fr|es|co\\.uk|nl|pl|com(?:\\.[a-z]{2})?|ca|sg|co\\.jp|com\\.au|com\\.mx|com\\.br|se|com\\.be|ie|in|ae|sa|eg|co\\.za|com\\.tr)$/D', $domain) === 1;
    echo '<section class="df-section df-quick-section" aria-labelledby="df-quick-title">';
    echo df_portal_section_heading('df-quick-title', 'Scelte rapide', 'ESPLORA', 'Parti dalle raccolte più utili per trovare ciò che cerchi.', 'Ricerca completa', '/search/?market=' . rawurlencode($market),false,2,$market);
    echo '<div class="df-quick-carousel" data-quick-carousel><div class="df-quick-viewport" data-quick-viewport tabindex="0" aria-label="' . df_portal_h(df_portal_catalog_text('Scorri le scelte rapide Amazon')) . '"><div class="df-quick-track">';
    foreach ((array)($defs['quickDefs'] ?? []) as $def) {
        $id = (string)($def['id'] ?? '');
        if (!preg_match('/^[a-z]+$/', $id)) continue;
        $path = $id === 'resale' ? (string)(($defs['resalePaths'] ?? [])[$market] ?? '/s?ie=UTF8&keywords=Amazon%20Resale') : (string)($def['path'] ?? '/');
        $image = '/assets/img/portal/quick-choices/' . $id . '.webp';
        $label = (string)(($labels['quick'] ?? [])[$id] ?? $id);
        $desc = (string)(($labels['quickSub'] ?? [])[$id] ?? '');
        // Editorial Amazon links use the official Search Tool module's same-country tag.
        $href = '/search/?market=' . rawurlencode($market);
        if ($validHost && preg_match('/^[A-Za-z0-9-]{3,40}$/D', $tag) && str_starts_with($path, '/') && !str_starts_with($path, '//')) {
            $query = (string)(parse_url($path, PHP_URL_QUERY) ?: '');
            $pathname = (string)(parse_url($path, PHP_URL_PATH) ?: '/');
            parse_str($query, $params);
            $params['tag'] = $tag;
            $href = 'https://www.' . $domain . $pathname . '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }
        $external = str_starts_with($href, 'https://');
        echo '<a class="df-quick-card df-quick-' . df_portal_h($id) . '" href="' . df_portal_h($href) . '"' . ($external ? ' target="_blank" rel="sponsored noopener noreferrer"' : '') . ' aria-label="' . df_portal_h($label . ': ' . $desc) . '"><img src="' . df_portal_h($image) . '" alt="" width="418" height="418" loading="lazy" decoding="async"><span class="df-quick-label">' . df_portal_h($label) . '</span></a>';
    }
    echo '</div></div>' . df_portal_carousel_controls('quick', df_portal_catalog_text('Scelte rapide precedenti'), df_portal_catalog_text('Scelte rapide successive')) . '</div></section>';
}

function df_render_portal_home(array $page, string $view = 'home', string $categorySlug = ''): void {
    $lang = df_portal_lang();
    $page['lang'] = $lang;
    // Translate curated UI creatives; do not translate supplier product names.
    foreach (['hero_tiles','hero_bottom','hero_slides','categories','popular_categories'] as $group) {
        if (empty($page[$group]) || !is_array($page[$group])) continue;
        foreach ($page[$group] as &$row) {
            if (!is_array($row)) continue;
            foreach (['heading','description','button','label','title','cta','alt'] as $field) {
                if (isset($row[$field]) && is_string($row[$field])) $row[$field]=df_portal_catalog_text(df_portal_editorial_t($row[$field],$lang),$lang);
            }
        }
        unset($row);
    }
    if ($view === 'home' && $lang !== 'it') {
        $page['title']=df_portal_t('homeTitle');
        $page['description']=df_portal_t('homeDesc');
        if (isset($page['og']) && is_array($page['og'])) {
            $page['og']['title']=$page['title'];$page['og']['description']=$page['description'];
        }
        if (isset($page['twitter']) && is_array($page['twitter'])) {
            $page['twitter']['title']=$page['title'];$page['twitter']['description']=$page['description'];
        }
    }
    if ($view !== 'home' && $lang !== 'it') {
        $titleByView=[
            'offerte'=>df_portal_t('topDeals'),
            'natale'=>df_portal_catalog_text('Natale',$lang),
            'collezioni'=>df_portal_t('megaCollectionsTitle'),
            'categorie'=>df_portal_t('megaCategoriesTitle')
        ];
        $viewName=$titleByView[$view]??'DealFinder';
        $name=$viewName;
        if ($categorySlug !== '' && $view === 'categorie') {
            $category=df_portal_category_by_slug($page,$categorySlug);
            if ($category) $name=df_portal_catalog_text((string)($category['label']??$viewName),$lang);
        }
        if ($categorySlug !== '' && $view === 'collezioni') {
            $collection=df_portal_collection_by_slug($categorySlug);
            if ($collection) $name=df_portal_catalog_text((string)($collection['label']??$viewName),$lang);
        }
        $page['title']=$name.' | DealFinder';
        $page['description']=$view==='natale'?df_portal_catalog_text('Idee regalo, decorazioni e acquisti per le feste.',$lang):df_portal_t('homeDesc');
        if (isset($page['og']) && is_array($page['og'])) {
            $page['og']['title']=$page['title'];$page['og']['description']=$page['description'];
        }
    }
    $market = df_portal_market_for_lang($lang);$page['market']=$market;
    $marketplaces = (array)($page['marketplaces'] ?? []);
    $guides = df_portal_latest_guides(3);
    $heroCreatives = df_portal_hero_creatives($page,$lang,$view);
    $slides = $heroCreatives['slides'];
    $tiles = $heroCreatives['tiles'];
    $custom = $heroCreatives['custom'];
    $selection=df_portal_catalog_home_selection($view,$market,(array)($page['products']??[]));
    $offerData=$selection['offerData'];$products=$selection['products'];
    $categories = (array)($page['categories'] ?? []);
    $portalVersion = (string)(DF_ConfigRegistry::load('portal')['version'] ?? 'n.d.');
    // Canonical and reciprocal hreflang must match the rendered interface language.
    require_once dirname(__DIR__) . '/seo/PortalI18nSeo.php';
    $seoPath = $view === 'natale' ? '/natale/' : ($view === 'home' ? '/' : ($view === 'offerte' ? '/offerte/' :
        ('/' . ($view === 'collezioni' ? 'collezioni' : 'categorie') . '/' .
        ($categorySlug !== '' ? rawurlencode($categorySlug) . '/' : ''))));
    $seoBase = rtrim((string)df_config()['base_url'], '/');
    $page['canonical'] = df_portal_seo_url($seoPath, $lang, $seoBase);
    $page['alternates'] = df_portal_seo_alternates($seoPath, $seoBase, array_keys(df_portal_locales()));
    if (isset($page['og']) && is_array($page['og'])) $page['og']['url'] = $page['canonical'];
    foreach (($page['jsonld'] ?? []) as &$ld) {
        if (!is_array($ld)) continue;
        if (($ld['@type'] ?? '') === 'WebSite') $ld['inLanguage'] = $lang;
        if (($ld['@type'] ?? '') === 'BreadcrumbList') {
            foreach ($ld['itemListElement'] as &$crumb) {
                if (isset($crumb['item']) && is_string($crumb['item'])) {
                    $crumbPath = parse_url($crumb['item'], PHP_URL_PATH);
                    if (is_string($crumbPath) && $crumbPath !== '')
                        $crumb['item'] = df_portal_seo_url($crumbPath, $lang, $seoBase);
                }
            }
            unset($crumb);
        }
    }
    unset($ld);
    df_contact_session();
    // Il preload deve coincidere con l'immagine effettivamente selezionata dopo lo shuffle.
    // Se in futuro le due sorgenti divergono, non anticipare un download potenzialmente errato.
    if ($view === 'home' && !empty($slides)) {
        $media=df_portal_hero_slide_media_data($slides[0]);
        $compact=$media['compact'];$wide=$media['wide'];
        if ($compact === $wide && df_hero_asset_metadata($compact) !== null) {
            $page['critical_hero_image'] = $compact;
        }
    }

    DF_PortalProductRuntime::begin($lang,$market);
    ob_start();
    echo '<!doctype html><html lang="' . df_portal_h($lang) . '" data-market="'  . df_portal_h($market) . '"><head>';
    df_render_head($page);
    if ($view === 'home') echo '<meta name="google-site-verification" content="j2Gtc8CtSfCDlFnIAhgEZTOFV9_8ojytMfzkT1mXXUo" />';
    echo df_shared_stylesheet_tag('portal-home-v2');
    echo df_shared_script_tag('portal-home-v2');
    echo df_shared_stylesheet_tag('portal-mega-v1');
    echo df_shared_script_tag('portal-mega-v1');
    echo df_shared_script_tag('portal-quick-v1');
    echo df_shared_stylesheet_tag('contact');
    echo df_shared_stylesheet_tag('portal-chrome-parity-v1');
    echo df_shared_stylesheet_tag('portal-hero-compact');
    echo df_shared_script_tag('contact-hub-exact');
    echo df_shared_script_tag('nav-scroll'); 
    echo '</head><body class="df-portal">';
    $head=(string)ob_get_clean();
    ob_start();

    df_portal_render_header_shared($page, (string)$market, $marketplaces, $view, $categories);

    echo '<main id="mainContent" tabindex="-1" class="df-main' . ($view !== 'home' ? ' df-main--catalog' : '') . '"><div class="df-shell">';
    if ($view === 'home') {

    // Hero mosaic: the approved DealFinder creative is intentionally used edge-to-edge.
    $heroPromotions=df_portal_hero_promotions($page,$products,(string)$market,$lang,'df_portal_catalog_read_safely');
    $personalizedBanners=$heroPromotions['banners'];
    $bannerLayout=$heroPromotions['editorial_layout'];
    $railPicks=$heroPromotions['rail_picks'];
    $hero04Selection=$heroPromotions['hero04_selection'];
    $bannerPicks=$heroPromotions['banner_picks'];
    echo '<section class="df-hero-grid'.($bannerLayout?' df-hero-grid--editorial':'').'" aria-label="' . df_portal_h(df_portal_catalog_text('Offerte e contenuti in evidenza')) . '" data-hero-rail tabindex="0">';
    if ($slides) {
        echo '<div class="df-main-slider" data-df-hero-slot="HERO-01" data-main-slider role="region" aria-roledescription="carousel" aria-label="' . df_portal_h(df_portal_catalog_text('Promozioni in evidenza')) . '">';
        foreach ($slides as $index => $slide) {
            $slideData=df_portal_hero_slide_data($slide,(string)$market,$lang);
            $compact=$slideData['compact'];$wide=$slideData['wide'];$slideId=$slideData['id'];$slideHref=$slideData['href'];
            $active = $index === 0;
            echo '<a class="df-main-slide' . ($active ? ' is-active' : '') . '"'.(!empty($slide['custom'])?DF_HeroCampaigns::attributes($slide):DF_Personalization::visualAttributes('slide',$slideId)).' data-main-slide data-df-promotion="' . df_portal_h(DF_Personalization::promotionCode((string)$slide['id'])) . '" data-slide-index="' . (int)$index . '" data-creative-theme="' . df_portal_h((string)($slide['theme'] ?? 'dark')) . '" href="' . df_portal_h($slideHref) . '" aria-label="' . df_portal_h((string)($slide['alt'] ?? 'Promozione DealFinder')) . '"' . ($active ? '' : ' tabindex="-1" aria-hidden="true"') . '>';
            echo (!empty($slide['custom'])?df_portal_campaign_video($compact,'df-main-slide-image'):'') ?: df_portal_picture($compact, $wide, '', 'df-main-slide-image', $active ? 'eager' : 'lazy', $active);
            echo '<span class="df-main-copy"><strong>' . str_replace('&lt;br&gt;', '<br>', df_portal_h((string)($slide['heading'] ?? ''))) . '</strong><small>' . df_portal_h((string)($slide['description'] ?? '')) . '</small><span class="df-hero-button">' . df_portal_h((string)($slide['button'] ?? 'Esplora')) . ' →</span></span>';
            echo '</a>';
        }
        if (count($slides) > 1) {
            echo '<div class="df-slider-controls" aria-label="' . df_portal_h(df_portal_catalog_text('Controlli slider')) . '"><button type="button" data-main-toggle hidden aria-label="' . df_portal_h(df_portal_catalog_text('Sospendi scorrimento automatico')) . '" data-pause-label="' . df_portal_h(df_portal_catalog_text('Sospendi scorrimento automatico')) . '" data-play-label="' . df_portal_h(df_portal_catalog_text('Avvia scorrimento automatico')) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><path data-main-pause-icon d="M8 5h3v14H8zm5 0h3v14h-3z"/><path data-main-play-icon d="M8 5v14l11-7z" style="display:none"/></svg></button><button type="button" data-slide-prev aria-label="' . df_portal_h(df_portal_catalog_text('Promozione precedente')) . '">‹</button><div class="df-slider-dots">';
            foreach ($slides as $index => $_slide) {
                echo '<button type="button" data-slide-to="' . (int)$index . '" aria-label="' . df_portal_h(df_portal_t('goPromotion')) . ' ' . ((int)$index + 1) . '"' . ($index === 0 ? ' aria-current="true"' : '') . '></button>';
            }
            echo '</div><button type="button" data-slide-next aria-label="' . df_portal_h(df_portal_catalog_text('Promozione successiva')) . '">›</button></div><span class="df-visually-hidden" role="status" aria-live="polite" data-main-status data-label="' . df_portal_h(df_portal_t('promotionStatus')) . '"></span>';
        }
        echo '</div>';
    }
    // Featured rail: original cards are shuffled and cycled client-side, without clones.
    echo '<div class="df-feature-carousel" data-df-hero-slot="HERO-02" data-hero-rotation="'.df_portal_h(DF_Personalization::heroRotation('HERO-02')).'" data-feature-carousel role="region" aria-label="' . df_portal_h(df_portal_catalog_text('Promozioni in evidenza')) . '"><button type="button" class="df-feature-autoplay" data-feature-toggle hidden aria-label="' . df_portal_h(df_portal_catalog_text('Sospendi scorrimento automatico')) . '" data-pause-label="' . df_portal_h(df_portal_catalog_text('Sospendi scorrimento automatico')) . '" data-play-label="' . df_portal_h(df_portal_catalog_text('Avvia scorrimento automatico')) . '"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><path data-feature-pause-icon d="M8 5h3v14H8zm5 0h3v14h-3z"/><path data-feature-play-icon d="M8 5v14l11-7z" style="display:none"/></svg></button><div class="df-feature-viewport" data-feature-viewport tabindex="0"><div class="df-feature-track">';
    foreach ($tiles as $index => $tile) {
        $tileData=df_portal_hero_tile_data($tile,$index,(string)$market,$lang,$view);
        $tileClass=$tileData['class_id'];$tileId=$tileData['id'];$href=$tileData['href'];$tile=$tileData['tile'];
        if ($tileId === 'top-picks') {
            $verifiedPicks=$railPicks;
            if (count($verifiedPicks)===3) {
                $topData=df_portal_hero_top_data($lang,$tileId,$view);
                $heading=$topData['heading'];$headingBrand=$topData['brand'];$viewAll=$topData['cta'];$openProduct=$topData['open_product'];
                echo '<div class="df-hero-tile df-hero-top-picks df-top-picks-live"'.DF_Personalization::visualAttributes('tile_top-picks').DF_Personalization::gradientAttributes('tile_top-picks').' data-df-promotion="PROMO-TOP-PICKS">';
                $customHeading=$topData['custom_heading'];
                echo '<span class="df-top-picks-heading">' . ($customHeading!==null?df_portal_h($customHeading):df_portal_h($heading) . '<br>' . df_portal_h($headingBrand)) . '</span>';
                echo '<div class="df-top-picks-mini-grid">';
                foreach ($verifiedPicks as $rank=>$pick) {
                    $mini=df_portal_hero_mini_product_data($pick,$rank,DF_Personalization::visualValue('tile_top-picks','metric'),$openProduct);$metric=$mini['metric'];
                    echo '<a href="' . df_portal_h($mini['href']) . '" target="_blank" rel="sponsored noopener noreferrer" class="df-top-picks-mini" aria-label="' . df_portal_h($mini['aria_label']) . '">';
                    echo '<span class="df-top-picks-rank" aria-hidden="true">' . $mini['rank'] . '</span>';
                    echo '<img src="' . df_portal_h($mini['image']) . '" alt="" loading="lazy" decoding="async">';
                    echo '<span class="df-bottom-products-metrics">'.($metric['discount']!==''?'<small class="df-bottom-products-discount df-discount">'.df_portal_h($metric['discount']).'</small>':'').($metric['price']!==''?'<small class="df-bottom-products-price">'.df_portal_h($metric['price']).'</small>':'').'</span></a>';
                }
                echo '<a class="df-top-picks-mini df-top-picks-view-all" href="' . df_portal_h($href) . '"><span class="df-top-picks-cta-content"><span>' . df_portal_h($viewAll) . '</span>' . df_portal_icon('arrow') . '</span></a>';
                echo '</div></div>';
                continue;
            }
        }
        echo '<a class="df-hero-tile df-hero-' . df_portal_h($tileClass) . '"'.(!empty($tile['custom'])?DF_HeroCampaigns::attributes($tile):DF_Personalization::visualAttributes('tile_'.$tileId)).' data-df-promotion="' . df_portal_h(DF_Personalization::promotionCode($tileId)) . '" data-creative-theme="' . df_portal_h((string)($tile['theme'] ?? 'dark')) . '" href="' . df_portal_h($href) . '" aria-label="' . df_portal_h((string)($tile['label'] ?? 'Scopri')) . '">';
        if (!empty($tile['heading'])) {
            // First three visible rail cards must load immediately; later cards stay lazy.
            echo (!empty($tile['custom'])?df_portal_campaign_video((string)$tile['image'],'df-hero-tile-image'):'') ?: '<img referrerpolicy="no-referrer" class="df-hero-tile-image" src="' . df_portal_h(DF_Personalization::visualImage('tile_'.($tile['id']??''),(string)$tile['image'])) . '" alt="' . df_portal_h(DF_Personalization::visualValue('tile_'.$tileId,'image')==='default'?(string)($tile['alt'] ?? ''):'') . '" loading="' . ($index < 3 ? 'eager' : 'lazy') . '" decoding="async">';
            echo '<span class="df-feature-overlay"><strong>' . str_replace('&lt;br&gt;', '<br>', df_portal_h((string)$tile['heading'])) . '</strong><small>' . df_portal_h((string)($tile['description'] ?? '')) . '</small><span>' . df_portal_h((!empty($tile['custom'])?$tile['button']:(($view==='home'?DF_Personalization::tileOverride($tileId,$lang,'button'):null)??df_portal_catalog_text((string)($tile['button'] ?? 'Scopri ora'))))) . ' →</span></span>';
        } else {
            // The original three ads contain typography: retain the correct portrait asset.
            echo df_portal_picture((string)($tile['compact'] ?? ''), (string)($tile['compact'] ?? ''), (string)($tile['alt'] ?? ''), 'df-hero-tile-image', $index < 3 ? 'eager' : 'lazy');
        }
        echo '</a>';
    }
    echo '</div></div>' . df_portal_carousel_controls('feature', df_portal_catalog_text('Pagina precedente del carosello'), df_portal_catalog_text('Pagina successiva del carosello')) . '<span class="df-visually-hidden" aria-live="off" data-feature-status data-label="' . df_portal_h(df_portal_catalog_text('Promozioni')) . '"></span></div>';
    // Bottom carousels: one slot per region; no new catalog requests.
    echo '<div class="df-hero-bottom">';
    $tileIds=array_column($tiles,'id');
    foreach (array_reverse($personalizedBanners) as $baseBanner) {
        $baseId=DF_Personalization::BANNER_ROUTES[$baseBanner['href']??'']??null;
        if(!in_array($baseId,['tools','guides'],true))continue;
        $slot=$baseId==='tools'?'HERO-03':'HERO-04';
        $variants=df_portal_hero_bottom_variants($slot,$tileIds,(bool)$bannerPicks,$custom);
        echo '<div class="df-bottom-carousel" data-bottom-carousel data-df-hero-slot="'.$slot.'" data-bottom-interval="'.($baseId==='tools'?7500:9500).'" role="region" aria-roledescription="carousel" aria-label="'.$slot.'"><div class="df-bottom-stage">';
        foreach($variants as $variantIndex=>$variant){
            $banner=$baseBanner;$toolsPair=$baseId==='tools'?$variant:[];$guideVariant=$baseId==='guides'?$variant:'guides';
            echo '<div class="df-bottom-slide'.($variantIndex===0?' is-active':'').'" data-bottom-slide aria-hidden="'.($variantIndex===0?'false':'true').'"'.($variantIndex===0?'':' inert'). '>';
            do {
        if(is_array($variant)&&isset($variant['custom'])){
            $item=$variant['custom'];echo '<a class="df-hero-bottom-card df-hero-custom"'.DF_HeroCampaigns::attributes($item).' data-df-promotion="'.df_portal_h(DF_Personalization::promotionCode($item['id'])).'" href="'.df_portal_h(DF_HeroCampaigns::href($item,(string)$market)).'">'.(df_portal_campaign_video($item['image'],'df-promo-video-bottom')?:'<img referrerpolicy="no-referrer" src="'.df_portal_h($item['image']).'" alt="" loading="lazy" decoding="async">').'<span class="df-bottom-content"><strong>'.df_portal_h($item['heading']).'</strong><small>'.df_portal_h($item['description']).'</small><span>'.df_portal_h($item['button']).' →</span></span></a>';break;
        }
        if($baseId==='tools' && $toolsPair){
            $selected=df_portal_hero03_pair_data($toolsPair);
            if(count($selected)===2){
                echo '<div class="df-hero-bottom-card df-hero-tools-split" data-df-guide-variant="tools" data-df-tools-variant="split">';
                foreach($selected as $i=>$tile){
                    $mini=df_portal_hero03_mini_data($tile,$lang,(string)$market);
                    $id=$mini['id'];$heading=$mini['heading'];$cta=$mini['cta'];$href=$mini['href'];
                    echo '<a class="df-hero-mini-banner"'.DF_Personalization::visualAttributes('tile_'.$id).' data-df-hero-slot="HERO-03'.($i===0?'A':'B').'" data-df-promotion="'.df_portal_h(DF_Personalization::promotionCode($id)).'" href="'.df_portal_h($href).'"><img referrerpolicy="no-referrer" src="'.df_portal_h($mini['image']).'" alt="" loading="lazy" decoding="async"><span class="df-mini-copy"><strong>'.df_portal_h($heading).'</strong><span>'.df_portal_h($cta).' →</span></span></a>';
                }
                echo '</div>';break;
            }
        }
        if($baseId==='guides' && $guideVariant==='products' && $hero04Selection){
            $productsData=df_portal_hero04_products_data($hero04Selection,$lang,(string)$market);
            $heading=$productsData['heading'];$label=$productsData['cta'];$href=$productsData['href'];$promotionId=$productsData['promotion_id'];
            $attrs=DF_Personalization::visualAttributes('hero04-products').' data-df-promotion="'.df_portal_h(DF_Personalization::promotionCode($promotionId)).'" data-df-guide-variant="products"';
            if(!$bannerPicks){
                echo '<a class="df-hero-bottom-card df-hero04-fallback"'.$attrs.' href="'.df_portal_h($href).'">'.(!empty($productsData['image'])?'<img src="'.df_portal_h($productsData['image']).'" alt="" loading="lazy" decoding="async">':'').'<span class="df-bottom-content"><strong>'.df_portal_h($heading).'</strong><span>'.df_portal_h($label).' →</span></span></a>';break;
            }
            $metricMode=DF_Personalization::visualValue('hero04-products','metric');
            echo '<div class="df-hero-bottom-card df-hero-bottom-products"'.$attrs.DF_Personalization::gradientAttributes('hero04-products').'><div class="df-bottom-products-head"><strong>'.df_portal_h($heading).'</strong><a href="'.df_portal_h($href).'">'.df_portal_h($label).' →</a></div><div class="df-bottom-products-grid">';
            foreach($bannerPicks as $rank=>$pick){$mini=df_portal_hero_mini_product_data($pick,$rank,$metricMode);$metric=$mini['metric'];echo '<a href="'.df_portal_h($mini['href']).'" target="_blank" rel="sponsored noopener noreferrer" aria-label="'.df_portal_h($mini['aria_label']).'"><span class="df-bottom-products-rank" aria-hidden="true">'.$mini['rank'].'</span><img src="'.df_portal_h($mini['image']).'" alt="" loading="lazy" decoding="async"><span class="df-bottom-products-metrics">'.($metric['discount']!==''?'<small class="df-bottom-products-discount df-discount">'.df_portal_h($metric['discount']).'</small>':'').($metric['price']!==''?'<small class="df-bottom-products-price">'.df_portal_h($metric['price']).'</small>':'').'</span></a>';}
            echo '</div></div>';break;
        }
        $bottomData=df_portal_hero_bottom_banner_data($banner,$baseId,$guideVariant,$lang,(string)$market);
        $banner=$bottomData['banner'];$href=$bottomData['href'];$visualId=$bottomData['visual_id'];
        echo '<a class="df-hero-bottom-card'.($baseId==='guides'&&$guideVariant==='kitchen'?' df-hero-bottom-kitchen':'').'"'.DF_Personalization::visualAttributes($visualId).' data-df-promotion="'.df_portal_h(DF_Personalization::promotionCode($baseId==='guides'&&$guideVariant==='kitchen'?'hero04-kitchen':(string)$baseId)).'" data-df-guide-variant="'.df_portal_h($baseId==='guides'?$guideVariant:'tools').'" href="' . df_portal_h($href) . '"><img referrerpolicy="no-referrer" src="' . df_portal_h($bottomData['image']) . '" alt="' . df_portal_h($bottomData['alt']) . '" loading="lazy" decoding="async"><span class="df-bottom-content"><strong>' . df_portal_h((string)$banner['title']) . '</strong><small>' . df_portal_h((string)$banner['description']) . '</small><span>' . df_portal_h((string)$banner['cta']) . ' →</span></span></a>';
            } while(false);
            echo '</div>';
        }
        echo '</div>';
        if(count($variants)>1){
            echo df_portal_carousel_controls('bottom', df_portal_catalog_text('Pagina precedente del carosello'), df_portal_catalog_text('Pagina successiva del carosello')) . '<button type="button" class="df-feature-autoplay" data-bottom-toggle hidden aria-label="'.df_portal_h(df_portal_catalog_text('Sospendi scorrimento automatico')).'" data-pause-label="'.df_portal_h(df_portal_catalog_text('Sospendi scorrimento automatico')).'" data-play-label="'.df_portal_h(df_portal_catalog_text('Avvia scorrimento automatico')).'"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="currentColor"><path data-feature-pause-icon d="M8 5h3v14H8zm5 0h3v14h-3z"/><path data-feature-play-icon d="M8 5v14l11-7z" style="display:none"/></svg></button><span class="df-visually-hidden" data-bottom-status aria-live="polite" data-label="'.df_portal_h(df_portal_t('promotionStatus')).'"></span>';
        }
        echo '</div>';
    }
    echo '</div>';
    echo '</section><p class="df-hero-swipe-hint">'.df_portal_h(df_portal_catalog_text('Scorri le promozioni',$lang)).' <span aria-hidden="true">→</span></p>';

    $officialCount = (int)($offerData['official_count'] ?? 0);
    echo '<section class="df-section df-deals-section" id="offerte" aria-labelledby="df-deals-title">';
    echo df_portal_section_heading('df-deals-title', 'Le migliori offerte di oggi', 'RISPARMIA', 'Selezioni aggiornate per confrontare i ribassi e scegliere con maggiore consapevolezza.', 'Vedi tutte le offerte', '/offerte/?market=' . rawurlencode((string)$market), true, 1,(string)$market);
    if ($officialCount < 1) {
        echo '<div class="df-products-empty" role="status"><strong>' . df_portal_h(df_portal_catalog_text('Al momento non ci sono offerte disponibili.')) . '</strong> ';
        echo df_portal_h(df_portal_catalog_text('Scopri altri prodotti su Amazon')) . ' ' . df_portal_h(strtoupper($market)) . ' ' . df_portal_h(df_portal_catalog_text('oppure torna a trovarci più tardi.')) . ' ';
        echo '<a href="/search/?market=' . df_portal_h($market) . '">' . df_portal_h(df_portal_catalog_text('Esplora i prodotti')) . '</a>.</div>';
    }
    if ($products) {
    echo '<div class="df-products-carousel" data-products-carousel aria-label="Offerte Amazon verificate">';
    echo '<div class="df-products-viewport" data-products-viewport tabindex="0" aria-label="Scorri le schede prodotto">';
    echo '<div class="df-products-grid">';
    foreach ($products as $product) df_portal_render_product_card($product, $market,true);
    echo '</div></div>';
    // Reuse the exact feature-carousel arrow controls and styles. Keep independent JS data attributes.
    echo df_portal_carousel_controls('products', 'Prodotti precedenti', 'Prodotti successivi');
    echo '</div><p class="df-product-legal">Prezzi e disponibilità possono cambiare: verifica i dettagli prima di acquistare. Inoltre, come affiliato Amazon DealFinder può ricevere commissioni sugli acquisti idonei.</p>';
    }
    echo '</section>';

    df_portal_render_quick_choices((string)$market);

    echo '<section class="df-section df-category-section" id="categorie" aria-labelledby="df-category-title">';
    echo df_portal_section_heading('df-category-title', 'Categorie popolari', 'ESPLORA PER REPARTO', 'Dalla tecnologia alla casa: scegli il reparto che ti interessa.', 'Vedi tutte le categorie', '/categorie/?market=' . rawurlencode((string)$market),false,2,(string)$market);
    echo '<div class="df-category-grid">';
    foreach ((array)($page['popular_categories'] ?? $categories) as $category) {
        $href = '/categorie/' . rawurlencode((string)($category['slug'] ?? 'elettronica')) . '/?market=' . rawurlencode($market);
        echo df_portal_category_card($href, (string)($category['image'] ?? ''), (string)($category['label'] ?? 'Categoria'), (string)($category['label'] ?? 'Categoria'));
    }
    echo '</div></section>';

    echo '<section class="df-section df-editorial-section" id="guide" aria-labelledby="df-guides-title">';
    echo df_portal_section_heading('df-guides-title', 'Guide e approfondimenti', 'ACQUISTA MEGLIO', 'Consigli e confronti pratici prima di scegliere un prodotto.', 'Vedi tutte le guide', df_portal_blog_url($lang),false,2,(string)$market);
    if ($guides) {
        echo '<div class="df-editorial-grid">';
        foreach ($guides as $guide) {
            echo df_portal_guide_card(df_portal_guide_card_data($guide,$lang));
        }
        echo '</div>';
    } else {
        echo '<p class="df-empty-guides">Le guide saranno disponibili qui appena pubblicate.</p>';
    }
    echo '</section>';

    } else {
        df_portal_render_catalog($page, $view, $categorySlug, $market, $products);
    }
    echo '</div></main>';
    df_portal_render_footer_shared((string)$market, $portalVersion);

    $body=df_portal_localize_navigation((string)ob_get_clean(),$lang,$market);
    $payload=DF_PortalProductRuntime::finish();
    // Only pages with validated card models receive the standalone React asset.
    // Insert before the existing deferred legacy script attaches listeners.
    $legacy=df_shared_script_tag('portal-home-v2');
    if($payload!==null&&is_file(DF_ROOT.'/assets/js/portal-product-react-r17.js')&&substr_count($head,$legacy)===1){
        $asset='<script defer src="/assets/js/portal-product-react-r17.js?v=98258b59858f" integrity="sha256-mCWLWYWP/H+hHIsVFHReHLSHZh9NyjfLb6DNqgLAf1Y="></script>';
        $head=str_replace($legacy,$asset.$legacy,$head);
        $body.='<script type="application/json" id="df-product-react-models">'.$payload.'</script>';
    }
    echo $head.$body.'</body></html>';
}
