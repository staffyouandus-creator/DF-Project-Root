<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
$dfWriterRoot=dirname(__DIR__,2);
require_once $dfWriterRoot.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($dfWriterRoot,['ok'=>false,'error'=>'temporarily_unavailable']))exit;
@ini_set('display_errors', '0');
@ini_set('html_errors', '0');

require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/SearchService.php';
require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/RequestRateLimiter.php';
require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/Diagnostics.php';
require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/EcbFxRateService.php';

require_once dirname(__DIR__, 2) . '/app/config/Config.php';
$providerConfig = DF_ConfigRegistry::load('providers');
$markets = require dirname(__DIR__, 2) . '/app/modules/search-engine/data/marketplaces.php';
$categoryData = require dirname(__DIR__, 2) . '/app/modules/search-engine/data/categories.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: same-origin');

function df_api_respond(int $status, array $payload, array $headers = []): void {
    http_response_code($status);
    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo is_string($encoded) ? $encoded : '{"ok":false}';
    exit;
}

function df_api_host_only(string $raw): string {
    $raw = trim(strtolower($raw));
    if ($raw === '') {
        return '';
    }
    $host = parse_url('http://' . $raw, PHP_URL_HOST);
    return is_string($host) ? strtolower($host) : '';
}

function df_api_same_origin(): bool {
    $targetHost = df_api_host_only((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($targetHost === '') {
        return false;
    }

    $fetchSite = strtolower(trim((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
    if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'none'], true)) {
        return false;
    }

    $sawSource = false;
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
        $raw = trim((string)($_SERVER[$key] ?? ''));
        if ($raw === '') {
            continue;
        }
        $sawSource = true;
        $parts = parse_url($raw);
        if (!is_array($parts)) {
            return false;
        }
        $sourceHost = strtolower((string)($parts['host'] ?? ''));
        $sourceScheme = strtolower((string)($parts['scheme'] ?? ''));
        if ($sourceHost === '' || !in_array($sourceScheme, ['http', 'https'], true) || $sourceHost !== $targetHost) {
            return false;
        }
    }

    // Browser requests must carry Origin and/or Referer. The custom header below
    // adds a second barrier and prevents ordinary cross-site form submissions.
    return $sawSource;
}

function df_api_scalar_string(array $input, string $key, string $default = ''): ?string {
    if (!array_key_exists($key, $input)) {
        return $default;
    }
    if (!is_string($input[$key]) && !is_int($input[$key]) && !is_float($input[$key])) {
        return null;
    }
    return trim((string)$input[$key]);
}

function df_api_bool(array $input, string $key): ?bool {
    if (!array_key_exists($key, $input)) {
        return false;
    }
    return is_bool($input[$key]) ? $input[$key] : null;
}

function df_api_int(array $input, string $key, int $default, int $min, int $max): ?int {
    if (!array_key_exists($key, $input)) {
        return $default;
    }
    $value = $input[$key];
    if (is_int($value)) {
        $intValue = $value;
    } elseif (is_string($value) && preg_match('/^-?\d+$/', $value) === 1) {
        $intValue = (int)$value;
    } else {
        return null;
    }
    return ($intValue >= $min && $intValue <= $max) ? $intValue : null;
}

function df_api_preview_status(string $reason): string {
    if (in_array($reason, ['provider_mode_legacy', 'legacy_core', 'api_disabled', 'search_feature_disabled', 'credentials_missing', 'local_budget_disabled', 'local_budget_invalid'], true)) {
        return 'configuration';
    }
    if ($reason === 'keyword_required_for_api') {
        return 'keyword_required';
    }
    if (in_array($reason, ['market_invalid', 'market_not_api_enabled', 'marketplace_config_mismatch'], true)) {
        return 'market_unavailable';
    }
    if (in_array($reason, [
        'category_not_mapped_exactly', 'condition_not_supported_exactly', 'deal_filter_not_supported',
        'discount_100_not_supported_by_api', 'search_refinements_feature_disabled', 'search_index_not_allowed',
        'browse_node_feature_disabled', 'browse_node_not_verified'
    ], true)) {
        return 'unsupported';
    }
    if (in_array($reason, ['unauthorized', 'forbidden'], true)) {
        return 'authorization';
    }
    if (in_array($reason, [
        'circuit_open', 'daily_soft_cap', 'tps_soft_cap', 'search_budget_reserve', 'budget_denied',
        'cache_lock_busy', 'token_lock_unavailable', 'throttled', 'upstream_error', 'network_error',
        'http_transport_unavailable', 'token_response_invalid', 'request_failure_cooldown'
    ], true)) {
        return 'temporary';
    }
    return $reason === '' ? 'unavailable' : 'api_error';
}

function df_api_public_result(array $result, bool $exposeReasons, string $requestId, array $providerConfig = []): array {
    $items = [];
    $verified = ($result['provider'] ?? '') === 'creators' && empty($result['fallback']);
    foreach ((array)($result['items'] ?? []) as $item) {
        if (!is_array($item)) {
            continue;
        }
        $items[] = [
            'asin' => (string)($item['asin'] ?? ''),
            'title' => (string)($item['title'] ?? ''),
            'url' => (string)($item['url'] ?? ''),
            'image' => (string)($item['image'] ?? ''),
            'price' => is_array($item['price'] ?? null) ? $item['price'] : null,
            'saving_percent' => isset($item['saving_percent']) ? (int)$item['saving_percent'] : null,
            // Only source-supplied commercial metadata. Never infer labels or reviews.
            'old_price' => $verified && is_string($item['old_price'] ?? null) ? trim($item['old_price']) : '',
            'merchant' => $verified && is_string($item['merchant'] ?? null) ? trim($item['merchant']) : '',
            'deal_badge' => $verified && is_string($item['deal_badge'] ?? null) ? trim($item['deal_badge']) : '',
            'review_rating' => $verified && is_numeric($item['review_rating'] ?? null) && is_finite((float)$item['review_rating'])
                && (float)$item['review_rating'] > 0 && (float)$item['review_rating'] <= 5 ? (float)$item['review_rating'] : null,
            'review_count' => $verified && is_numeric($item['review_count'] ?? null) && (int)$item['review_count'] > 0
                ? (int)$item['review_count'] : null,
            'brand' => $verified && is_string($item['brand'] ?? null) ? substr(trim($item['brand']), 0, 80) : '',
            'condition' => $verified && is_string($item['condition'] ?? null) ? substr(trim($item['condition']), 0, 36) : '',
            'offer_type' => $verified && is_string($item['offer_type'] ?? null) ? substr(trim($item['offer_type']), 0, 42) : '',
            'deal_access_type' => $verified && is_string($item['deal_access_type'] ?? null) ? substr(trim($item['deal_access_type']), 0, 42) : '',
            'features' => $verified ? array_values(array_filter(array_map(
                static fn($v) => is_string($v) ? substr(trim($v), 0, 110) : '',
                array_slice((array)($item['features'] ?? []),0,3)
            ))) : [],
        ];
    }

    // Reuse the licensed source-market SearchItems price: no extra Amazon call.
    // Convert foreign currency server-side with the ECB rate. The comparison
    // gate applies to ALL public source prices, not just GetItems batch data.
    $priceGate = !empty($providerConfig['creators']['comparison']['public_ui_enabled'])
        && !empty($providerConfig['creators']['features']['comparison'])
        && !empty($providerConfig['creators']['enabled'])
        && in_array(($providerConfig['mode'] ?? 'legacy'), ['hybrid','api'], true);
    $fxService = null;
    $fxSnapshot = null;
    foreach ($items as &$publicItem) {
        $price = (array)($publicItem['price'] ?? []);
        $amount = $price['amount'] ?? null;
        $currency = strtoupper((string)($price['currency'] ?? ''));
        if (!$priceGate || ($result['provider'] ?? '') !== 'creators' || !empty($result['fallback'])
            || !is_numeric($amount) || !is_finite((float)$amount) || (float)$amount < 0
            || !in_array($currency, ['EUR','GBP'], true)) {
            // Keep SearchItems price for private diagnostics as before, but
            // NEVER expose an un-gated usable price in the public result.
            if (!$priceGate || ($result['provider'] ?? '') !== 'creators' || !empty($result['fallback'])) $publicItem['price'] = null;
            continue;
        }
        if ($currency !== 'EUR' && $fxService === null) {
            $fxService = new DF_EcbFxRateService();
            $fxSnapshot = $fxService->rates();
        }
        $euros = $currency === 'EUR' ? round((float)$amount,2)
            : $fxService->toEuros((float)$amount,$currency,$fxSnapshot);
        $publicItem['price']['amountEur'] = $euros;
        $publicItem['price']['fxDate'] = $euros!==null && $currency!=='EUR'
            ? ($fxSnapshot['date']??null) : null;
        // Preserve the original fetch time supplied by the Creators client/cache.
        $observed=$price['retrievedAt']??null;
        $publicItem['price']['retrievedAt']=is_string($observed)&&preg_match('/^20\d{2}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/D',$observed)?$observed:null;
    }
    unset($publicItem);

    $public = [
        'ok' => !empty($result['ok']),
        'provider' => in_array(($result['provider'] ?? ''), ['legacy', 'creators'], true)
            ? (string)$result['provider']
            : 'legacy',
        'fallback' => !empty($result['fallback']),
        'items' => $items,
        'total' => isset($result['total']) ? max(0, (int)$result['total']) : count($items),
        'search_url' => is_string($result['search_url'] ?? null) ? (string)$result['search_url'] : '',
        'cache' => in_array(($result['cache'] ?? ''), ['hit', 'miss', 'hit_after_lock'], true) ? (string)$result['cache'] : '',
        'request_id' => $requestId,
        'preview_status' => (!empty($result['ok']) && ($result['provider'] ?? '') === 'creators' && empty($result['fallback']))
            ? 'ready'
            : df_api_preview_status((string)($result['reason'] ?? '')),
        'refinements' => [
            'search_indexes' => [],
            'browse_nodes' => [],
        ],
    ];
    $refinements = is_array($result['refinements'] ?? null) ? $result['refinements'] : [];
    foreach ((array)($refinements['search_indexes'] ?? []) as $row) {
        if (!is_array($row)) { continue; }
        $id = trim((string)($row['id'] ?? ''));
        $label = trim((string)($row['label'] ?? ''));
        if ($id !== '' && $label !== '') {
            $public['refinements']['search_indexes'][] = ['id' => $id, 'label' => $label];
        }
    }
    foreach ((array)($refinements['browse_nodes'] ?? []) as $row) {
        if (!is_array($row)) { continue; }
        $id = trim((string)($row['id'] ?? ''));
        $label = trim((string)($row['label'] ?? $row['display_name'] ?? ''));
        if ($id !== '' && $label !== '') {
            $public['refinements']['browse_nodes'][] = ['id' => $id, 'label' => $label];
        }
    }
    if ($exposeReasons && isset($result['reason']) && is_scalar($result['reason'])) {
        $public['reason'] = (string)$result['reason'];
    }
    return $public;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    df_api_respond(405, ['ok' => false, 'error' => 'method_not_allowed'], ['Allow' => 'POST']);
}
if (!df_api_same_origin()) {
    df_api_respond(403, ['ok' => false, 'error' => 'forbidden']);
}
if ((string)($_SERVER['HTTP_X_DEALFINDER_PROVIDER'] ?? '') !== '1') {
    df_api_respond(403, ['ok' => false, 'error' => 'forbidden']);
}

$contentType = strtolower(trim((string)($_SERVER['CONTENT_TYPE'] ?? '')));
if ($contentType === '' || strpos($contentType, 'application/json') !== 0) {
    df_api_respond(415, ['ok' => false, 'error' => 'unsupported_media_type']);
}
$contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > 4096) {
    df_api_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}

$endpointCfg = (array)($providerConfig['endpoint_rate_limit'] ?? []);
$limit = max(1, (int)($endpointCfg['max_requests'] ?? 15));
$window = max(1, (int)($endpointCfg['window_seconds'] ?? 60));
$runtimeDir = dirname(__DIR__, 2) . '/app/modules/search-engine/runtime/state';
$limiter = new DF_RequestRateLimiter($runtimeDir . '/endpoint-rate-limit.json', $limit, $window);
$clientKey = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
$rate = $limiter->check($clientKey);
if (empty($rate['ok'])) {
    $retryAfter = max(1, (int)($rate['retry_after'] ?? 5));
    df_api_respond(429, ['ok' => false, 'error' => 'rate_limited'], ['Retry-After' => (string)$retryAfter]);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 4096) {
    df_api_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}
try {
    $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    df_api_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}
if (!is_array($input)) {
    df_api_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}

$market = df_api_scalar_string($input, 'market', '');
if ($market === null) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_input']);
}
$market = strtoupper($market);
if (!isset($markets[$market])) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_market']);
}

$q = df_api_scalar_string($input, 'q', '');
if ($q === null) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_input']);
}
$qLength = function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q);
if ($qLength > 160) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_keyword']);
}

$category = df_api_scalar_string($input, 'category', 'aps');
$discount = df_api_int($input, 'discount', 0, 0, 100);
$page = df_api_int($input, 'page', 1, 1, 10);
$minPrice = df_api_int($input, 'minPrice', 0, 0, 1000);
$maxPrice = df_api_int($input, 'maxPrice', 0, 0, 1000);
$rating = df_api_scalar_string($input, 'rating', '');
$condition = df_api_scalar_string($input, 'condition', '');
$deal = df_api_scalar_string($input, 'deal', '');
$sort = df_api_scalar_string($input, 'sort', 'relevanceblender');
$shipping = df_api_scalar_string($input, 'shipping', '');
$prime = df_api_bool($input, 'prime');
$globalStore = df_api_bool($input, 'globalStore');
$searchIndex = df_api_scalar_string($input, 'searchIndex', '');
$browseNodeId = df_api_scalar_string($input, 'browseNodeId', '');
if ($category === null || $discount === null || $page === null || $minPrice === null || $maxPrice === null || ($maxPrice > 0 && $minPrice > $maxPrice) || $rating === null || $condition === null
    || $deal === null || $sort === null || $shipping === null || $prime === null || $globalStore === null
    || $searchIndex === null || $browseNodeId === null) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_input']);
}

$allowedCategories = [];
foreach ((array)($categoryData['categories'][$market] ?? []) as $row) {
    if (is_array($row) && isset($row[0]) && is_scalar($row[0])) {
        $allowedCategories[(string)$row[0]] = true;
    }
}
if ($category === '' || !isset($allowedCategories[$category])) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_category']);
}
if (!in_array($rating, ['', '4'], true)
    || !in_array($condition, ['', 'New', 'Used', 'Refurbished'], true)
    || !in_array($deal, ['', 'daily', 'savings'], true)
    || !in_array($shipping, ['', 'free'], true)) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_filter']);
}
$sortAllowed = [
    'relevanceblender',
    'exact-aware-popularity-rank',
    'price-asc-rank',
    'price-desc-rank',
    'review-rank',
    'date-desc-rank',
];
if (!in_array($sort, $sortAllowed, true)) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_sort']);
}
if ($searchIndex !== '' && (strlen($searchIndex) > 80 || preg_match('/^[A-Za-z0-9:_-]+$/', $searchIndex) !== 1)) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_search_index']);
}
if ($browseNodeId !== '' && (preg_match('/^[1-9][0-9]{0,18}$/', $browseNodeId) !== 1
    || (strlen($browseNodeId) === 19 && strcmp($browseNodeId, '9223372036854775807') > 0))) {
    df_api_respond(422, ['ok' => false, 'error' => 'invalid_browse_node']);
}

$criteria = [
    'market' => $market,
    'q' => $q,
    'category' => $category,
    'discount' => $discount,
    'rating' => $rating,
    'prime' => $prime,
    'sort' => $sort,
    'shipping' => $shipping,
    'condition' => $condition,
    'deal' => $deal,
    'globalStore' => $globalStore,
    'searchIndex' => $searchIndex,
    'browseNodeId' => $browseNodeId,
    'minPrice' => $minPrice > 0 ? $minPrice * 100 : 0,
    'maxPrice' => $maxPrice > 0 ? $maxPrice * 100 : 0,
    'page' => $page,
];

// Attribution is informational only; all existing authentication, rate and budget gates remain.
$compareOrigin = DF_ProviderManager::isCompareReferer((string)($_SERVER['HTTP_REFERER'] ?? ''),(string)($_SERVER['HTTP_X_DEALFINDER_ORIGIN'] ?? ''));
$providerConfig['_df_compare_origin'] = $compareOrigin;
$providerConfig['_df_compare_prime'] = $compareOrigin && $prime === true;
$diagnostics = new DF_Diagnostics((array)($providerConfig['diagnostics'] ?? []));
$requestId = bin2hex(random_bytes(6));
try {
    $service = new DF_SearchService($providerConfig, $markets);
    $result = $service->search($criteria);
    $diagnostics->event('endpoint.search', [
        'request_id' => $requestId,
        'provider' => (string)($result['provider'] ?? 'legacy'),
        'fallback' => !empty($result['fallback']),
        'marketplace' => $market,
        'operation' => 'search',
        'status' => !empty($result['ok']) ? 'ok' : 'failed',
        'reason' => (string)($result['reason'] ?? ''),
    ]);
} catch (Throwable $e) {
    $diagnostics->event('endpoint.exception', [
        'request_id' => $requestId,
        'provider' => 'legacy',
        'fallback' => true,
        'marketplace' => $market,
        'operation' => 'search',
        'status' => 'failed',
        'reason' => 'internal_exception',
    ]);
    df_api_respond(500, ['ok' => false, 'error' => 'internal_error']);
}

$exposeReasons = !empty($providerConfig['diagnostics']['expose_reason_codes']);
df_api_respond(200, df_api_public_result($result, $exposeReasons, $requestId, $providerConfig));
