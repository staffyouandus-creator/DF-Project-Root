<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/i18n/LanguageCatalog.php';
require_once dirname(__DIR__, 2) . '/templates/stylesheet-assets.php';
require_once dirname(__DIR__, 2) . '/services/PortalMediaAssets.php';

/** Public Search application paths, independent from the private core location. */
function df_search_public_root(): string {
    return dirname(__DIR__, 3) . '/search';
}
function df_search_asset_path(string $relative): string {
    return df_media_asset_path('/search/assets/' . ltrim($relative, '/'));
}
function df_search_asset_url(string $relative): string {
    require_once __DIR__ . '/../../config/Config.php';
    $config = DF_ConfigRegistry::load('search');
    return rtrim((string)($config['assets_path'] ?? '/search/assets'), '/') . '/' . ltrim($relative, '/');
}

function df_escape(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function df_select_language(array $config, array $query, array $cookies, array $server): array {
    $lang = $config['default_lang'];
    // Priority: explicit query > saved cookie > Accept-Language > default.
    $queryLang = df_language_supported($query['lang'] ?? null, $config);
    if ($queryLang !== '') return [$queryLang, 'query'];
    $cookieLang = df_language_supported($cookies[$config['language_cookie']] ?? null, $config);
    if ($cookieLang !== '') return [$cookieLang, 'cookie'];

    $accept = (string)($server['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $candidates = [];
    foreach (array_slice(explode(',', $accept), 0, 24) as $index => $token) {
        $parts = explode(';', trim($token));
        $code = df_language_supported(trim($parts[0]), $config);
        if ($code === '') continue;
        $quality = 1.0;
        foreach (array_slice($parts, 1) as $param) {
            if (preg_match('/^\s*q\s*=\s*(0(?:\.\d{0,3})?|1(?:\.0{0,3})?)\s*$/iD', $param, $m)) {
                $quality = (float)$m[1];
            } elseif (stripos(trim($param), 'q=') === 0) {
                $quality = 0.0;
            }
        }
        if ($quality > 0) $candidates[] = [$quality, $index, $code];
    }
    usort($candidates, static fn(array $a, array $b): int => ($b[0] <=> $a[0]) ?: ($a[1] <=> $b[1]));
    if ($candidates) return [$candidates[0][2], 'accept-language'];
    return [$lang, 'default'];
}

function df_set_language_cookie(array $config, string $lang): void {
    if (headers_sent()) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off');
    setcookie(
        $config['language_cookie'],
        $lang,
        [
            'expires' => time() + 31536000,
            'path' => $config['language_cookie_path'],
            'secure' => $secure,
            'httponly' => false,
            'samesite' => 'Lax',
        ]
    );
}

function df_runtime_texts(array $locale): array {
    $keys = [
        'affiliate','cleared','conditionNew','conditionRefurbished','conditionUsed','confirmClear',
        'contactClose','contactError','contactOpen','contactSend','contactSending','contactSuccess',
        'copied','copyFail','dealDaily','dealSavings','filterSupportNote','globalStore','globalStoreHint',
        'globalStoreUnsupported','keywordPlaceholder','externalSearchHint','discountScaleAria','discountPresetAria','loaded','moreCategories','needSearch','primeHint',
        'primeUnsupported','quick','quickSub','rating4','ratingAny','removeAria','removed','savedExists',
        'savedFallback','savedOk','shippingFree','shippingHint','shippingUnsupported','summary',
        'suggestionsEmpty','title','description','navArticles','learningEyebrow','learningTitle','learningLead','learningAll','learningLanguage','privacyDataNote','compareButton','compareHelper','asinDetected','keywordDetected','invalidProductLink','navCompare','navTool','navFeatures','navFaq','navContact','independentNotice','priceDisclaimerShared',
    ];
    $out = [];
    foreach ($keys as $key) {
        if (array_key_exists($key, $locale)) {
            $out[$key] = $locale[$key];
        }
    }
    return $out;
}

function df_json_encode_for_script(array $data): string {
    $json = json_encode(
        $data,
        JSON_UNESCAPED_UNICODE |
        JSON_UNESCAPED_SLASHES |
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT
    );
    return is_string($json) ? $json : '{}';
}

function df_render_page(array $ctx): string {
    require_once __DIR__.'/shared/SiteChrome.php';
    require_once __DIR__.'/shared/Analytics.php';
    // Use the SAME portal chrome functions as the homepage; do not render the
    // homepage, load offers, or replace any Search controller / search actions.
    require_once dirname(__DIR__, 2) . '/bootstrap.php';
    require_once dirname(__DIR__, 2) . '/templates/portal-chrome.php';
    $portalPage = require dirname(__DIR__, 2) . '/content/portal/it.php';
    $portalVersion = (string)(DF_ConfigRegistry::load('portal')['version'] ?? '3.7.10.6');
    $allowedMarkets = array_column((array)($portalPage['marketplaces'] ?? []), 'code');
    $requestedMarket = isset($_GET['market']) && is_string($_GET['market']) ? strtoupper($_GET['market']) : 'IT';
    $selectedMarket = in_array($requestedMarket, $allowedMarkets, true) ? $requestedMarket : 'IT';
    ob_start();
    df_portal_render_header_shared($portalPage, $selectedMarket,
        (array)($portalPage['marketplaces'] ?? []), 'search', (array)($portalPage['categories'] ?? []));
    $portalHeader = (string)ob_get_clean();
    ob_start();
    df_portal_render_footer_shared($selectedMarket, $portalVersion);
    $portalFooter = (string)ob_get_clean();
    $template = require __DIR__ . '/templates/page.php';
    // Fingerprint the Search assets as well as the release. These files changed
    // The independent Search version is sourced from app/config/search.php; the Portal version is separate.
    // that caused long-lived browser caches to execute obsolete controllers.
    $searchPublicRoot = df_search_public_root();
    $assetSignatures = [];
    foreach (['assets/js/app.js', 'assets/js/portal-search-locales-v1.js', 'assets/js/portal-search-results-v2.js', 'assets/js/portal-search-ui-v1.js', 'assets/js/amazon-routing.js', 'assets/js/site-ui.js',
              'assets/js/nav-scroll.js', 'assets/css/site.css', 'assets/css/chrome.css',
              'assets/css/contact-hub.css', 'assets/css/portal-bridge-v1.css'] as $asset) {
        $assetFile = $searchPublicRoot . '/' . $asset;
        $assetSignatures[] = is_file($assetFile) ? hash_file('sha256', $assetFile) : 'missing:' . $asset;
    }
    $searchAssetVersion = (string)$ctx['config']['version'] . '-' . substr(hash('sha256', implode('|', $assetSignatures)), 0, 12);
    $locale = $ctx['locale'];
    $base = rtrim((string)$ctx['config']['canonical'], '/') . '/';
    $lang = (string)$ctx['lang'];
    $canonical = $base . ($lang === 'it' ? '' : '?lang=' . rawurlencode($lang));
    $hreflangs = '';
    foreach (['it','en','de','es','fr','nl','pl'] as $code) {
        if (!in_array($code, $ctx['config']['supported_langs'], true)) continue;
        $url = $base . ($code === 'it' ? '' : '?lang=' . rawurlencode($code));
        $hreflangs .= '<link rel="alternate" hreflang="' . df_escape($code) . '" href="' . df_escape($url) . '">' . "\n";
    }
    $hreflangs .= '<link rel="alternate" hreflang="x-default" href="' . df_escape($base) . '">';
    $replacements = [
        '%%LANG%%' => df_escape($ctx['lang']),
        '%%CANONICAL_URL%%' => df_escape($canonical),
        '%%HREFLANG_LINKS%%' => $hreflangs,
        '%%VERSION%%' => df_escape($searchAssetVersion),
        '%%SHARED_NAV_JS%%' => df_shared_script_tag('nav-scroll'),
        '%%SHARED_CONTACT_JS%%' => df_shared_script_tag('contact-hub-exact'),
        '%%SHARED_BOOTSTRAP_CSS%%' => df_stylesheet_links('search-bootstrap'),
        '%%SHARED_BOOTSTRAP_JS%%' => df_bootstrap_script_tag('search'),
        '%%SHARED_CHROME_CONTACT_CSS%%' => df_stylesheet_links('search-chrome-contact'),
        '%%OPTIONAL_LANE_PRELOAD%%' => is_file(df_search_public_root().'/fonts/lanenar_Lane.woff') ? '<link as="font" crossorigin href="fonts/lanenar_Lane.woff" rel="preload" type="font/woff">' : '',
        '%%SEO_TITLE%%' => df_escape((string)($locale['title'] ?? 'DealFinder Tool')),
        '%%SEO_DESCRIPTION%%' => df_escape((string)($locale['description'] ?? '')),
        '%%OG_LOCALE%%' => df_escape((string)$ctx['seo']['og_locale']),
        '%%HERO_TITLE_ATTR%%' => df_escape(strip_tags((string)($locale['heroTitle'] ?? 'DealFinder Tool'))),
        '%%JSON_LD%%' => df_json_encode_for_script($ctx['json_ld']),
        '%%BOOTSTRAP_JSON%%' => df_json_encode_for_script($ctx['client']),
        '%%TRACKING_HEAD%%' => df_tracking_head($lang,''),
        '%%PORTAL_HEADER%%' => $portalHeader,
        '%%PORTAL_VERSION%%' => df_escape($portalVersion),
        '%%DF_ASSET_PORTAL_HOME_V2_CSS%%' => df_shared_stylesheet_tag('portal-home-v2'),
        '%%DF_ASSET_PORTAL_MEGA_V1_CSS%%' => df_shared_stylesheet_tag('portal-mega-v1'),
        '%%DF_ASSET_PORTAL_CHROME_PARITY_V1_CSS%%' => df_shared_stylesheet_tag('portal-chrome-parity-v1'),
        '%%DF_ASSET_PORTAL_HERO_COMPACT_CSS%%' => df_shared_stylesheet_tag('portal-hero-compact'),
        '%%DF_ASSET_PORTAL_HOME_V2_JS%%' => df_shared_script_tag('portal-home-v2'),
        '%%DF_ASSET_PORTAL_MEGA_V1_JS%%' => df_shared_script_tag('portal-mega-v1'),
        '%%PORTAL_FOOTER%%' => $portalFooter,
        '%%LANGUAGE_OPTIONS_HTML%%' => df_language_options_html(),
        '%%LANG_FLAG%%' => df_escape(df_enabled_language_meta()[$ctx['lang']]['flag']),
        '%%LANG_LABEL%%' => df_escape(strtoupper($ctx['lang'])),
    ];

    $searchUiAll = require __DIR__ . '/i18n/PortalSearchLabels.php';
    $searchUi = $searchUiAll[$lang] ?? $searchUiAll['it'];
    require_once dirname(__DIR__, 2) . '/templates/hero-visuals.php';
    ob_start();
    df_portal_render_horizontal_hero([
        'type'=>'tool', 'slug'=>'search', 'modifier'=>'df-catalog-hero--tool',
        'kicker'=>(string)$searchUi['headKicker'], 'title'=>(string)$searchUi['headTitle'],
        'description'=>(string)$searchUi['headLead'], 'id'=>'df-search-tool-name', 'search_i18n'=>true,
    ]);
    $replacements['%%SEARCH_CATALOG_HERO%%'] = (string)ob_get_clean();
    $replacements['%%SEARCH_UI_JSON%%'] = df_json_encode_for_script($searchUiAll);
    foreach ($searchUi as $key=>$value) {
        $replacements['%%SEARCH_UI_' . $key . '%%'] = df_escape($value);
    }
    foreach ($locale as $key => $value) {
        if (!is_string($value)) {
            continue;
        }
        $replacements['%%I18N_HTML_' . $key . '%%'] = $value;
        $replacements['%%I18N_ATTR_' . $key . '%%'] = df_escape(strip_tags($value));
    }

    return strtr($template, $replacements);
}
