<?php
declare(strict_types=1);
/** Diagnostica amministrativa solo da CLI: non stampa segreti. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
if (!defined('DF_INTERNAL')) define('DF_INTERNAL', true);
require_once dirname(__DIR__) . '/bootstrap.php';
require_once dirname(__DIR__) . '/config/Config.php';
require_once dirname(__DIR__) . '/config/ConfigLocator.php';
require_once dirname(__DIR__) . '/modules/search-engine/shared/AffiliateTags.php';
require_once dirname(__DIR__) . '/modules/search-engine/services/CreatorsCredentials.php';
require_once dirname(__DIR__) . '/modules/search-engine/providers/CreatorsApiProvider.php';
require_once dirname(__DIR__) . '/services/PortalOffers.php';

$canonical = dirname(__DIR__) . '/config/';
$legacy = dirname(__DIR__) . '/modules/search-engine/config/';
$names = DF_ConfigLocator::PRIVATE_FILES;
$warnings = [];
echo "DealFinder - controllo configurazioni (solo presenza e attivazioni)\n";
foreach ($names as $name) {
    $primary = is_file($canonical . $name);
    $fallback = $name !== 'newsletter-db.local.php' && is_file($legacy . $name);
    $selected = DF_ConfigLocator::privatePath($name);
    $source = $selected === $canonical . $name ? 'centrale'
        : ($selected === $legacy . $name ? 'legacy' : 'ASSENTE');
    echo sprintf("%-34s %s\n", $name, $source);
    if ($primary && $selected !== $canonical . $name) {
        $warnings[] = "$name: la copia centrale e' l'esempio non operativo di un vecchio ZIP";
    } elseif ($primary && $fallback) {
        $warnings[] = "$name: esistono due copie; prevale quella centrale";
    }
    if ($primary && !is_readable($canonical . $name)) {
        $warnings[] = "$name: file centrale non leggibile";
    }
}
require_once dirname(__DIR__) . '/modules/search-engine/shared/AmazonForward.php';
$forward = DF_ConfigRegistry::load('amazon-forward');
if (df_forward_config_valid($forward)) {
    echo "Inoltro: " . ($forward['enabled'] ? 'ON' : 'OFF') . "; quote "
        . $forward['search_percent'] . '/' . $forward['compare_percent'] . '/' . $forward['portal_percent'] . "%\n";
} else {
    $warnings[] = 'amazon-forward.php: configurazione non valida';
}
$config = DF_ConfigRegistry::load('providers');
$creators = (array)($config['creators'] ?? []);
$mode = (string)($config['mode'] ?? 'legacy');
$portalPath = DF_ConfigLocator::privatePath('portal-offers.local.php');
$portal = $portalPath === null ? [] : require $portalPath;
$portal = is_array($portal) ? $portal : [];
$tags = df_affiliate_tags_for_module('search');
$markets = ['IT','DE','FR','ES','UK','NL','PL'];
$creators['diagnostics'] = (array)($config['diagnostics'] ?? []);
$provider = new DF_CreatorsApiProvider($creators, df_affiliate_market_catalog('search'));

echo "\nProvider: " . $mode . "; Creators " . (!empty($creators['enabled']) ? 'ON' : 'OFF')
    . "; Search " . (!empty($creators['features']['search']) ? 'ON' : 'OFF')
    . "; Budget " . (!empty($creators['budget']['enabled']) ? 'ON' : 'OFF')
    . "; Home offerte " . (!empty($portal['enabled']) ? 'ON' : 'OFF') . "\n";
echo "Homepage: fino a " . df_portal_offers_max_items() . " prodotti; fino a "
    . df_portal_refresh_query_limit('max_queries_per_refresh', 2, 6)
    . " ricerche per aggiornamento (SearchItems: massimo 10 risultati a richiesta)\n";

foreach ($markets as $market) {
    $market = strtoupper($market);
    $tag = !empty($tags[$market]);
    $cred = DF_CreatorsCredentials::loadForMarketplace($creators, $market);
    $configured = !empty($cred['client_id']) && !empty($cred['client_secret']);
    $allowed = df_portal_offers_api_enabled($market);
    $diag = $provider->diagnosticStatus(['market' => $market, 'q' => 'offerte', 'category' => 'aps']);
    $cachedCount = count(df_portal_offers_cached($market));
    $retryFile = df_portal_offers_cache_file($market) . '.retry';
    $retryAt = DF_PortalRuntimeState::numericFile($retryFile);
    echo "$market: tag Search " . ($tag ? 'presente' : 'assente')
       . ', credenziali ' . ($configured ? 'presenti' : 'assenti/incomplete')
       . ', gate homepage ' . ($allowed ? 'abilitato' : 'bloccato')
       . ', provider ' . (string)($diag['reason'] ?? 'unknown')
       . ', offerte valide in cache ' . $cachedCount
       . ', retry fra ' . max(0, $retryAt - time()) . "s\n";
    if ($allowed && (!$tag || !$configured)) {
        $warnings[] = "$market: homepage abilitata ma mancano tag o credenziali";
    }
}
if ($portalPath !== null && str_contains((string)@file_get_contents($portalPath), 'CONFIGURAZIONE HOMEPAGE: copia privata')) {
    $warnings[] = 'portal-offers.local.php potrebbe essere ancora il file dimostrativo del vecchio ZIP';
}
$providerLocal = DF_ConfigLocator::privatePath('providers.local.php');
if ($providerLocal !== null && str_contains((string)@file_get_contents($providerLocal), 'ESEMPIO SICURO: copia')) {
    $warnings[] = 'providers.local.php potrebbe essere ancora il file dimostrativo del vecchio ZIP';
}
if (!is_writable(dirname(df_portal_offers_cache_file('IT')))) {
    $warnings[] = 'Directory app/cache non scrivibile: impossibile salvare cache e timer di riprova delle offerte';
}
foreach ($warnings as $warning) echo "ATTENZIONE: $warning\n";
echo "\nNessun token o Partner Tag viene stampato. Non dimostra autorizzazione o risposte Amazon senza un test autenticato.\n";
