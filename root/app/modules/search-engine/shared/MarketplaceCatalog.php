<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
/** UI catalogue; authorizations and credentials remain in the provider layer. */
function df_public_marketplaces(array $markets): array {
    $result = [];
    foreach ($markets as $code => $market) {
        $result[$code] = array_intersect_key($market, array_flip(['label','domain','currency','tag','flag']));
    }
    return $result;
}
/** Comparator marketplace choices are not API permission grants. */
function df_compare_active_marketplaces(array $config, ?array $catalog = null): array {
    $catalog = $catalog ?? require __DIR__.'/../data/comparison-markets.php';
    $visibility = (array)($config['comparison_ui']['enabled_marketplaces'] ?? []);
    // Explicit per-market booleans. Configured visibility never grants API access.
    $active=[];
    foreach ($catalog as $code) {
        if (($visibility[$code] ?? false) === true) $active[]=$code;
    }
    return $active ?: ['IT'];
}
function df_compare_market_rows(array $markets, ?array $selected = null): array {
    $canonical = require __DIR__.'/../data/comparison-markets.php';
    $countries = $selected === null ? $canonical : array_values(array_intersect($canonical, $selected));
    $rows = [];
    foreach ($countries as $code) {
        if (!isset($markets[$code])) continue;
        $market = $markets[$code];
        $rows[] = ['code'=>$code,'label'=>$market['label'],'domain'=>'www.'.$market['domain'],'tag'=>($market['tag'] ?? ''),'flag'=>$market['flag']];
    }
    return $rows;
}
