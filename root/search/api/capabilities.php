<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
$dfWriterRoot=dirname(__DIR__,2);
require_once $dfWriterRoot.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($dfWriterRoot,['ok'=>false,'error'=>'temporarily_unavailable']))exit;
@ini_set('display_errors', '0');
@ini_set('html_errors', '0');

require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/MarketplaceCapabilityRegistry.php';
require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/RequestRateLimiter.php';

require_once dirname(__DIR__, 2) . '/app/config/Config.php';
$providerConfig = DF_ConfigRegistry::load('providers');
$markets = require dirname(__DIR__, 2) . '/app/modules/search-engine/data/marketplaces.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Referrer-Policy: same-origin');

function df_caps_respond(int $status, array $payload, array $headers = []): void {
    http_response_code($status);
    foreach ($headers as $name => $value) header($name . ': ' . $value);
    $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo is_string($encoded) ? $encoded : '{"ok":false}';
    exit;
}

function df_caps_host_only(string $raw): string {
    $raw = trim(strtolower($raw));
    if ($raw === '') return '';
    $host = parse_url('http://' . $raw, PHP_URL_HOST);
    return is_string($host) ? strtolower($host) : '';
}

function df_caps_same_origin(): bool {
    $targetHost = df_caps_host_only((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($targetHost === '') return false;
    $fetchSite = strtolower(trim((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
    if ($fetchSite !== '' && !in_array($fetchSite, ['same-origin', 'none'], true)) return false;
    $sawSource = false;
    foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $key) {
        $raw = trim((string)($_SERVER[$key] ?? ''));
        if ($raw === '') continue;
        $sawSource = true;
        $parts = parse_url($raw);
        if (!is_array($parts)) return false;
        if (strtolower((string)($parts['host'] ?? '')) !== $targetHost) return false;
        if (!in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)) return false;
    }
    return $sawSource;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    df_caps_respond(405, ['ok' => false, 'error' => 'method_not_allowed'], ['Allow' => 'POST']);
}
if (!df_caps_same_origin() || (string)($_SERVER['HTTP_X_DEALFINDER_PROVIDER'] ?? '') !== '1') {
    df_caps_respond(403, ['ok' => false, 'error' => 'forbidden']);
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 512) {
    df_caps_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}

$endpointCfg = (array)($providerConfig['comparison_rate_limit'] ?? []);
$limiter = new DF_RequestRateLimiter(
    dirname(__DIR__, 2) . '/app/modules/search-engine/runtime/state/capabilities-rate-limit.json',
    max(1, (int)($endpointCfg['max_requests'] ?? 8)),
    max(1, (int)($endpointCfg['window_seconds'] ?? 300))
);
$clientKey = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
$rate = $limiter->check($clientKey);
if (empty($rate['ok'])) {
    $retryAfter = max(1, (int)($rate['retry_after'] ?? 30));
    df_caps_respond(429, ['ok' => false, 'error' => 'rate_limited'], ['Retry-After' => (string)$retryAfter]);
}

try {
    // Query the canonical capability registry directly. Retired the unused
    // single-ASIN comparator service, but preserve the capabilities endpoint.
    $creators=(array)($providerConfig['creators']??[]);
    $eligible=array_values(array_unique(array_merge(
        array_map('strtoupper',(array)($creators['approved_marketplaces']??[])),
        array_map('strtoupper',(array)($creators['api_attempt_marketplaces']??[]))
    )));
    $blocked=array_map('strtoupper',(array)($creators['blocked_marketplaces']??[]));
    $wanted=array_map('strtoupper',(array)($creators['comparison']['marketplaces']??[]));
    $codes=array_values(array_unique(array_filter($wanted,static fn($m)=>in_array($m,$eligible,true)&&!in_array($m,$blocked,true)&&isset($markets[$m]))));
    $registry=new DF_MarketplaceCapabilityRegistry(
        dirname(__DIR__, 2).'/app/modules/search-engine/runtime/state/creators-capabilities.json',
        (array)($creators['capabilities']??[])
    );
    $status=$registry->status($codes);
} catch (Throwable $e) {
    df_caps_respond(500, ['ok' => false, 'error' => 'internal_error']);
}

$out = [];
foreach ($status as $code => $row) {
    $out[$code] = [
        'policy' => (string)($row['policy'] ?? 'auto'),
        'state' => (string)($row['state'] ?? 'unknown'),
        'eligible_now' => !empty($row['eligible_now']),
        'checked_at' => max(0, (int)($row['checked_at'] ?? 0)),
        'expires_at' => max(0, (int)($row['expires_at'] ?? 0)),
    ];
}
df_caps_respond(200, ['ok' => true, 'marketplaces' => $out]);
