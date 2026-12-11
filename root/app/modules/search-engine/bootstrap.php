<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/shared/MarketplaceCatalog.php';

function df_build_context(array $query, array $cookies, array $server): array {
    require_once __DIR__ . '/../../config/Config.php';
    $config = DF_ConfigRegistry::load('search');
    // The unparameterized homepage is the stable Italian hreflang landing page.
    // Other languages always have explicit ?lang= codes; stored preferences are
    // applied by app.js, which also updates the browser URL and canonical.
    [$lang, $langSource] = df_select_language($config, $query, $cookies, $server);
    if (!isset($query['lang']) || df_language_supported($query['lang'], $config) === '') {
        $lang = $config['default_lang'];
        $langSource = 'default';
    }

    // Search UI language follows its own Amazon marketplace (not portal ui_lang).
    // NL/PL currently use the existing English Search translation as fallback.
    $searchMarket=strtoupper((string)($query['market']??''));
    $marketLanguages=['IT'=>'it','DE'=>'de','FR'=>'fr','ES'=>'es','UK'=>'en','NL'=>'nl','PL'=>'pl'];
    if (isset($marketLanguages[$searchMarket]) && !isset($query['lang'])) {
        $lang=$marketLanguages[$searchMarket];
        $langSource='marketplace';
    }

    if ($langSource === 'query') {
        df_set_language_cookie($config, $lang);
    }

    $locale = df_load_search_locale($lang);
    $markets = require __DIR__ . '/data/marketplaces.php';
    $categoryData = require __DIR__ . '/data/categories.php';
    $filterData = require __DIR__ . '/data/filters.php';
    $uiData = require __DIR__ . '/data/ui.php';
    $seoAll = require __DIR__ . '/seo.php';
    $seo = $seoAll[$lang] ?? $seoAll[$config['default_lang']];
    $publicMarkets = df_public_marketplaces($markets);

    $fallbackSuggestions = [
        'it' => ['fotocamera mirrorless','cuffie bluetooth','SSD 1TB','smartwatch','robot aspirapolvere'],
        'en' => ['mirrorless camera','bluetooth headphones','1TB SSD','smartwatch'],
        'de' => ['Systemkamera','Bluetooth Kopfhörer','SSD 1TB','Smartwatch'],
        'es' => ['cámara sin espejo','auriculares bluetooth','SSD 1TB','smartwatch'],
        'fr' => ['appareil photo hybride','casque bluetooth','SSD 1 To','montre connectée'],
        'nl' => ['draadloze oordopjes','1TB SSD','robotstofzuiger','laptop'],
        'pl' => ['słuchawki bezprzewodowe','SSD 1TB','robot sprzątający','laptop'],
    ];

    $client = [
        'version' => $config['version'],
        'compareUrl' => $config['compare_path'] ?? '/compare/',
        'lang' => $lang,
        'langSource' => $langSource,
        'languageCookieName' => $config['language_cookie'],
        'languageCookiePath' => $config['language_cookie_path'],
        'texts' => df_runtime_texts($locale),
        'markets' => $publicMarkets,
        'countryNames' => [$lang => $categoryData['countryNames'][$lang]],
        'categories' => $categoryData['categories'],
        'specialCategoryParams' => $categoryData['specialCategoryParams'],
        'extraCategories' => $categoryData['extraCategories'],
        'fallbackCategories' => [$lang => $categoryData['fallbackCategories'][$lang]],
        'rating4Ids' => $filterData['rating4Ids'],
        'primeFilterIds' => $filterData['primeFilterIds'],
        'advancedFilterCapabilities' => $filterData['advancedFilterCapabilities'],
        'languageMeta' => $uiData['languageMeta'],
        'deviceAllCategories' => [$lang => $uiData['deviceAllCategories'][$lang]],
        'fallbackSuggestions' => $fallbackSuggestions[$lang] ?? $fallbackSuggestions['it'],
    ];

    $jsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'WebApplication',
        'name' => 'DealFinder Tool',
        'url' => $config['canonical'] . ($lang === 'it' ? '' : '?lang=' . rawurlencode($lang)),
        'description' => (string)($locale['description'] ?? ''),
        'applicationCategory' => 'ShoppingApplication',
        'operatingSystem' => 'Any',
        'browserRequirements' => 'JavaScript enabled',
        'isAccessibleForFree' => true,
        'inLanguage' => $config['supported_langs'],
        'featureList' => $seo['features'],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'DealFinder',
            'url' => $config['site_url'],
        ],
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'EUR',
        ],
    ];

    return [
        'config' => $config,
        'lang' => $lang,
        'lang_source' => $langSource,
        'locale' => $locale,
        'seo' => $seo,
        'client' => $client,
        'json_ld' => $jsonLd,
    ];
}
