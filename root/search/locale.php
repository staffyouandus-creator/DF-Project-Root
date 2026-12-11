<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
require_once dirname(__DIR__) . '/app/modules/search-engine/i18n/LanguageCatalog.php';
require_once dirname(__DIR__) . '/app/config/Config.php';
$config = DF_ConfigRegistry::load('search');
$categoryData = require dirname(__DIR__) . '/app/modules/search-engine/data/categories.php';
$uiData = require dirname(__DIR__) . '/app/modules/search-engine/data/ui.php';
$seoAll = require dirname(__DIR__) . '/app/modules/search-engine/seo.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

$lang = df_language_supported($_GET['lang'] ?? null, $config);
if ($lang === '') {
    http_response_code(400);
    echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$locale = df_load_search_locale($lang);
$seo = $seoAll[$lang] ?? $seoAll[$config['default_lang']];

echo json_encode([
    'ok' => true,
    'lang' => $lang,
    'texts' => $locale,
    'countryNames' => $categoryData['countryNames'][$lang],
    'fallbackCategories' => $categoryData['fallbackCategories'][$lang],
    'deviceAllCategories' => $uiData['deviceAllCategories'][$lang],
    'ogLocale' => $seo['og_locale'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
