<?php
declare(strict_types=1);
require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/templates/renderer.php';

$path = df_request_path();
// Direct requests to the public front controller are aliases of the root URL.
// Keep query parameters (language, marketplace, etc.) and the HTTP method.
if ($path === '/index.php/') {
    $query = (string)($_SERVER['QUERY_STRING'] ?? '');
    // Never pass literal control characters into a response header.
    $query = str_replace(["\r", "\n", "\0"], ['%0D', '%0A', '%00'], $query);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    header('Location: /' . ($query !== '' ? '?' . $query : ''), true,
        in_array($method, ['GET', 'HEAD'], true) ? 301 : 308);
    exit;
}
// Commerce routes couple storefront and UI locale; independent tools do not.
if (preg_match('~^/(?:$|natale/$|offerte/$|(?:categorie|collezioni)/(?:[a-z0-9-]+/)?$)~D',$path)) {
    define('DF_PORTAL_COMMERCIAL', true);
    require_once __DIR__.'/app/services/PortalWriterBarrier.php';
    // Acquire before reading any private portal mode; speculative requests stay read-only.
    $ordinary=strtoupper((string)($_SERVER['REQUEST_METHOD']??'GET'))==='GET';
    foreach(['HTTP_SEC_PURPOSE','HTTP_PURPOSE','HTTP_X_PURPOSE','HTTP_X_MOZ'] as $name){if(preg_match('/prefetch|prerender|preview/i',(string)($_SERVER[$name]??'')))$ordinary=false;}
    if($ordinary)DF_PortalWriterBarrier::admit(DF_ROOT);
}
$cfg = df_config();
$base = rtrim($cfg['base_url'], '/');

// The root is now the DealFinder commerce portal. The former extension hub
// remains available independently at /hub/.
if ($path === '/') {
    $page = require __DIR__ . '/app/content/portal/it.php';
    require_once __DIR__ . '/app/templates/portal-home.php';
    df_render_portal_home($page);
    require_once __DIR__.'/app/services/PortalCacheInventory.php';
    df_portal_cache_maintenance_after_render();
    exit;
}

if ($path === '/natale/') {
    $page=require __DIR__.'/app/content/portal/it.php';
    require_once __DIR__.'/app/templates/portal-home.php';
    $page['title']='Natale | DealFinder';
    $page['description']='Idee regalo, decorazioni e acquisti per le feste.';
    $page['canonical']=$base.'/natale/';
    $page['jsonld'][]=['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$base.'/'],['@type'=>'ListItem','position'=>2,'name'=>'Natale','item'=>$base.'/natale/']]];
    if (isset($page['og']) && is_array($page['og'])) { $page['og']['url']=$page['canonical'];$page['og']['title']=$page['title'];$page['og']['description']=$page['description']; }
    df_render_portal_home($page,'natale','natale');
    require_once __DIR__.'/app/services/PortalCacheInventory.php';
    df_portal_cache_maintenance_after_render();
    exit;
}
if ($path === '/collezioni/natale/') { $query=str_replace(["\r","\n","\0"], '', (string)($_SERVER['QUERY_STRING']??'')); header('Location: /natale/'.($query!==''?'?'.$query:''),true,301); exit; }

// Portal catalog routes reuse the same header, footer, contact form and Amazon provider.
if ($path === '/offerte/' || $path === '/collezioni/' || $path === '/categorie/' || preg_match('~^/(categorie|collezioni)/([a-z0-9-]+)/$~D', $path, $matched)) {
    $page = require __DIR__ . '/app/content/portal/it.php';
    require_once __DIR__ . '/app/templates/portal-home.php';
    $view = $path === '/offerte/' ? 'offerte' : (($path === '/collezioni/' || str_starts_with($path, '/collezioni/')) ? 'collezioni' : 'categorie');
    $slug = $matched[2] ?? '';
    if ($view === 'categorie' && $slug !== '' && !df_portal_category_by_slug($page, $slug)) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        exit;
    }
    if ($view === 'collezioni' && $slug !== '' && df_portal_collection_by_slug($slug) === null) {
        http_response_code(404);
        require __DIR__ . '/404.php';
        exit;
    }
    $category = $view === 'categorie' && $slug !== '' ? df_portal_category_by_slug($page, $slug) : null;
    $collection = $view === 'collezioni' && $slug !== '' ? df_portal_collection_by_slug($slug) : null;
    $page['title'] = $view === 'collezioni' ? ($collection ? $collection['label'] . ' | Collezioni DealFinder' : df_portal_t('megaCollectionsTitle','it') . ' | DealFinder') : ($view === 'offerte' ? 'Top offerte Amazon | DealFinder' : ($category ? $category['label'] . ' | DealFinder' : df_portal_t('megaCategoriesTitle','it') . ' | DealFinder'));
    $page['description'] = $view === 'collezioni' ? ($collection ? 'Scopri offerte correlate a ' . $collection['label'] . ' su DealFinder e apri la raccolta Amazon.it.' : 'Esplora le collezioni tematiche DealFinder e trova offerte Amazon verificate.') : ($view === 'offerte' ? 'Fino a 50 offerte Amazon verificate e ordinate per sconto, per il marketplace selezionato.' : ($category ? 'Scopri le offerte nella categoria ' . $category['label'] . ' su DealFinder.' : 'Esplora le categorie di prodotti e le offerte Amazon per categoria.'));
    $page['canonical'] = $base . $path;
    // Helpful, specific metadata for eventual production publication.
    // Staging intentionally keeps noindex; do not change it during testing.
    require_once __DIR__ . '/app/data/portal-shopping-guide.php';
    if ($category !== null) {
        $practical = df_portal_category_advice($slug);
        $page['description'] = 'Scopri ' . (string)$category['label'] . ': ' . (string)($practical[0] ?? '') ;
    } elseif ($collection !== null) {
        $practical = df_portal_collection_advice($slug);
        $page['description'] = (string)$collection['label'] . ': ' . (string)($practical[0] ?? 'Confronta prodotti e prezzi in questa selezione.');
    }
    $page['description'] = function_exists('mb_substr') ? mb_substr($page['description'], 0, 156, 'UTF-8') : substr($page['description'],0,156);
    $breadcrumbs = [['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$base.'/']];
    if ($view === 'collezioni') {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>2,'name'=>'Collezioni','item'=>$base.'/collezioni/'];
        if ($collection !== null) $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,'name'=>(string)$collection['label'],'item'=>$base.$path];
    } elseif ($view === 'categorie') {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>2,'name'=>'Categorie','item'=>$base.'/categorie/'];
        if ($category !== null) $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,'name'=>(string)$category['label'],'item'=>$base.$path];
    } else {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>2,'name'=>'Top offerte','item'=>$base.'/offerte/'];
    }
    $page['jsonld'][] = ['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$breadcrumbs];
    if (isset($page['og']) && is_array($page['og'])) { $page['og']['url']=$base.$path; $page['og']['title']=$page['title']; $page['og']['description']=$page['description']; }
    $page['alternates'] = ['it'=>$base.$path, 'x-default'=>$base.$path];
    df_render_portal_home($page, $view, $slug);
    require_once __DIR__.'/app/services/PortalCacheInventory.php';
    df_portal_cache_maintenance_after_render();
    exit;
}

// Legacy localized extension URLs are delegated to the independent Hub router.
// /hub/ itself is now served by the physical /hub/index.php.
if ($path === '/hub/' || str_starts_with($path, '/lang/')) {
    require_once __DIR__ . '/app/modules/hub/Router.php';
    if (df_hub_dispatch($path, $base)) exit;
    if (str_starts_with($path, '/lang/')) {
        http_response_code(404);
        $hubNotFound = require __DIR__ . '/app/content/404.php';
        df_render_page($hubNotFound);
        exit;
    }
}

require __DIR__ . '/404.php';
