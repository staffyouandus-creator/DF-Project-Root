<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
$dfWriterRoot=dirname(__DIR__,2);
require_once $dfWriterRoot.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($dfWriterRoot,['ok'=>false,'error'=>'temporarily_unavailable']))exit;
@ini_set('display_errors', '0');
@ini_set('html_errors', '0');

require_once dirname(__DIR__, 2) . '/app/modules/search-engine/providers/ProviderManager.php';
require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/RequestRateLimiter.php';

require_once dirname(__DIR__, 2) . '/app/config/Config.php';
$appConfig = DF_ConfigRegistry::load('search');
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

function df_ps_respond(int $status, array $payload, array $headers = []): void {
    http_response_code($status);
    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo is_string($json) ? $json : '{"ok":false}';
    exit;
}

function df_ps_host(string $raw): string {
    $host = parse_url('http://' . trim(strtolower($raw)), PHP_URL_HOST);
    return is_string($host) ? strtolower($host) : '';
}

function df_ps_same_origin(): bool {
    $targetHost = df_ps_host((string)($_SERVER['HTTP_HOST'] ?? ''));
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
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        $host = strtolower((string)($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host !== $targetHost) {
            return false;
        }
    }
    return $sawSource;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    df_ps_respond(405, ['ok' => false, 'error' => 'method_not_allowed'], ['Allow' => 'POST']);
}
if (!df_ps_same_origin() || (string)($_SERVER['HTTP_X_DEALFINDER_PROVIDER'] ?? '') !== '1') {
    df_ps_respond(403, ['ok' => false, 'error' => 'forbidden']);
}
$contentType = strtolower(trim((string)($_SERVER['CONTENT_TYPE'] ?? '')));
if ($contentType === '' || strpos($contentType, 'application/json') !== 0) {
    df_ps_respond(415, ['ok' => false, 'error' => 'unsupported_media_type']);
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 4096) {
    df_ps_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}

$limiter = new DF_RequestRateLimiter(
    dirname(__DIR__, 2) . '/app/modules/search-engine/runtime/state/provider-status-rate-limit.json',
    20,
    60
);
$key = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
$rate = $limiter->check($key);
if (empty($rate['ok'])) {
    df_ps_respond(429, ['ok' => false, 'error' => 'rate_limited'], ['Retry-After' => (string)max(1, (int)($rate['retry_after'] ?? 5))]);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 4096) {
    df_ps_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}
try {
    $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    df_ps_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}
if (!is_array($input)) {
    df_ps_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}

$market = strtoupper(trim((string)($input['market'] ?? 'IT')));
if (!isset($markets[$market])) {
    df_ps_respond(422, ['ok' => false, 'error' => 'invalid_market']);
}
$q = trim((string)($input['q'] ?? ''));
if ((function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q)) > 160) {
    df_ps_respond(422, ['ok' => false, 'error' => 'invalid_keyword']);
}
$category = trim((string)($input['category'] ?? 'aps')) ?: 'aps';
$allowedCategories = [];
foreach ((array)($categoryData['categories'][$market] ?? []) as $row) {
    if (is_array($row) && isset($row[0]) && is_scalar($row[0])) {
        $allowedCategories[(string)$row[0]] = true;
    }
}
if (!isset($allowedCategories[$category])) {
    df_ps_respond(422, ['ok' => false, 'error' => 'invalid_category']);
}

$criteria = [
    'market' => $market,
    'q' => $q,
    'category' => $category,
    'discount' => max(0, min(100, (int)($input['discount'] ?? 0))),
    'rating' => trim((string)($input['rating'] ?? '')),
    'prime' => !empty($input['prime']),
    'sort' => trim((string)($input['sort'] ?? 'relevanceblender')),
    'shipping' => trim((string)($input['shipping'] ?? '')),
    'condition' => trim((string)($input['condition'] ?? '')),
    'deal' => trim((string)($input['deal'] ?? '')),
    'globalStore' => !empty($input['globalStore']),
    'searchIndex' => trim((string)($input['searchIndex'] ?? '')),
    'browseNodeId' => trim((string)($input['browseNodeId'] ?? '')),
    'page' => 1,
];

$manager = new DF_ProviderManager($providerConfig, $markets);
$status = $manager->diagnosticStatus($criteria);
$status['version'] = (string)($appConfig['version'] ?? '');
$status['network_calls'] = 0;
$status['note'] = 'preflight_only_no_oauth_or_catalog_calls';

df_ps_respond(200, $status);
