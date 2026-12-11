<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
$dfWriterRoot=dirname(__DIR__);
require_once $dfWriterRoot.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($dfWriterRoot,['suggestions'=>[]]))exit;
require_once dirname(__DIR__) . '/app/config/Config.php';
$config = DF_ConfigRegistry::load('search');
$markets = require dirname(__DIR__) . '/app/modules/search-engine/data/marketplaces.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function respond_suggestions(array $values, int $status = 200): void {
    http_response_code($status);
    echo json_encode(['suggestions' => array_values($values)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// Reject array query parameters before PHP's array-to-string notices can leak
// into a JSON response on shared hosts with verbose PHP error settings.
if (!is_string($_GET['market'] ?? 'IT') || !is_string($_GET['q'] ?? '')) {
    respond_suggestions([], 400);
}
$market = strtoupper(trim((string)($_GET['market'] ?? 'IT')));
$query = trim((string)($_GET['q'] ?? ''));

if (!isset($markets[$market]) || empty($markets[$market]['autocomplete'])) {
    $market = 'US';
}
$length = function_exists('mb_strlen') ? mb_strlen($query) : strlen($query);
if ($length < 2 || $length > 160) {
    respond_suggestions([], 400);
}

// Shared-server cache prevents repeat external Amazon autocomplete calls when
// multiple visitors type identical terms. A cache hit does not spend rate quota.
require_once dirname(__DIR__) . '/app/modules/search-engine/services/FileCache.php';
require_once dirname(__DIR__) . '/app/modules/search-engine/services/RequestRateLimiter.php';
$cache = new DF_FileCache(dirname(__DIR__) . '/app/modules/search-engine/cache/suggestions');
$cacheKey = $market . '|' . (function_exists('mb_strtolower') ? mb_strtolower($query, 'UTF-8') : strtolower($query));
$cached = $cache->get('autocomplete', $cacheKey);
if (is_array($cached)) {
    respond_suggestions(array_slice(array_values(array_filter($cached, 'is_string')), 0, 8));
}
// A browser-side debounce alone does not protect public GET endpoints from
// high-cardinality automated traffic. Return [] (existing UI has local fallback).
$limiter = new DF_RequestRateLimiter(
    dirname(__DIR__) . '/app/modules/search-engine/runtime/state/suggestions-rate-limit.json', 60, 60
);
$rate = $limiter->check((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
if (empty($rate['ok'])) {
    header('Retry-After: ' . max(1, (int)($rate['retry_after'] ?? 60)));
    respond_suggestions([], 429);
}

$auto = $markets[$market]['autocomplete'];
$params = http_build_query([
    'mid' => $auto['mid'],
    'alias' => 'aps',
    'prefix' => $query,
    'lop' => $auto['lop'],
    'page-type' => 'Search',
    'site-variant' => 'desktop',
    'client-info' => 'amazon-search-ui',
    'event' => 'onKeyPress',
    'limit' => '8',
    'suggestion-type' => 'KEYWORD',
], '', '&', PHP_QUERY_RFC3986);

$url = 'https://' . $auto['host'] . '/api/2017/suggestions?' . $params;
$userAgent = 'DealFinder/' . $config['version'];

function fetch_remote(string $url, string $userAgent): ?string {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
            CURLOPT_USERAGENT => $userAgent,
            CURLOPT_PROTOCOLS => defined('CURLPROTO_HTTPS') ? CURLPROTO_HTTPS : 2,
            CURLOPT_MAXFILESIZE => 65536,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (is_string($body)) {
            // No retry via stream wrapper when Amazon has returned a denial.
            return $code >= 200 && $code < 300 && strlen($body) <= 65536 ? $body : null;
        }
    }

    if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $ctx = stream_context_create([
            'http' => [
                'timeout' => 5,
                'follow_location' => 0,
                'max_redirects' => 0,
                'ignore_errors' => false,
                'header' => "Accept: application/json\r\nUser-Agent: {$userAgent}\r\n",
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);
        $body = @file_get_contents($url, false, $ctx, 0, 65537);
        if (is_string($body) && strlen($body) <= 65536) {
            return $body;
        }
    }

    return null;
}

$body = fetch_remote($url, $userAgent);
if ($body === null && $auto['host'] !== 'completion.amazon.com') {
    $fallbackUrl = 'https://completion.amazon.com/api/2017/suggestions?' . $params;
    $body = fetch_remote($fallbackUrl, $userAgent);
}
if ($body === null) {
    $cache->set('autocomplete', $cacheKey, [], 30);
    respond_suggestions([]);
}

$data = json_decode($body, true);
$raw = is_array($data['suggestions'] ?? null) ? $data['suggestions'] : [];
$out = [];
$seen = [];

foreach ($raw as $item) {
    $value = is_string($item) ? $item : (is_array($item) ? ($item['value'] ?? $item['keyword'] ?? '') : '');
    $value = trim((string)$value);
    $key = function_exists('mb_strtolower') ? mb_strtolower($value) : strtolower($value);
    if ($value === '' || isset($seen[$key])) {
        continue;
    }
    $seen[$key] = true;
    $out[] = $value;
    if (count($out) >= 8) {
        break;
    }
}

// Suggestions are hints, not prices or availability; 5-minute TTL is safe.
$cache->set('autocomplete', $cacheKey, $out, $out ? 300 : 30);
respond_suggestions($out);
