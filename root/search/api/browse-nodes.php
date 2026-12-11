<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
$dfWriterRoot=dirname(__DIR__,2);
require_once $dfWriterRoot.'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitJson($dfWriterRoot,['ok'=>false,'error'=>'temporarily_unavailable']))exit;
@ini_set('display_errors', '0');
@ini_set('html_errors', '0');

require_once dirname(__DIR__, 2) . '/app/modules/search-engine/services/BrowseNodeService.php';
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

function df_bn_respond(int $status, array $payload, array $headers = []): void {
    http_response_code($status);
    foreach ($headers as $name => $value) {
        header($name . ': ' . $value);
    }
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo is_string($json) ? $json : '{"ok":false}';
    exit;
}

function df_bn_host(string $raw): string {
    $host = parse_url('http://' . trim(strtolower($raw)), PHP_URL_HOST);
    return is_string($host) ? strtolower($host) : '';
}

function df_bn_same_origin(): bool {
    $targetHost = df_bn_host((string)($_SERVER['HTTP_HOST'] ?? ''));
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
    df_bn_respond(405, ['ok' => false, 'error' => 'method_not_allowed'], ['Allow' => 'POST']);
}
if (!df_bn_same_origin() || (string)($_SERVER['HTTP_X_DEALFINDER_PROVIDER'] ?? '') !== '1') {
    df_bn_respond(403, ['ok' => false, 'error' => 'forbidden']);
}
$contentType = strtolower(trim((string)($_SERVER['CONTENT_TYPE'] ?? '')));
if ($contentType === '' || strpos($contentType, 'application/json') !== 0) {
    df_bn_respond(415, ['ok' => false, 'error' => 'unsupported_media_type']);
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 2048) {
    df_bn_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}

$limitCfg = (array)($providerConfig['comparison_rate_limit'] ?? []);
$limiter = new DF_RequestRateLimiter(
    dirname(__DIR__, 2) . '/app/modules/search-engine/runtime/state/browse-node-endpoint-rate-limit.json',
    max(1, (int)($limitCfg['max_requests'] ?? 8)),
    max(1, (int)($limitCfg['window_seconds'] ?? 300))
);
$key = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 160);
$rate = $limiter->check($key);
if (empty($rate['ok'])) {
    df_bn_respond(429, ['ok' => false, 'error' => 'rate_limited'], ['Retry-After' => (string)max(1, (int)($rate['retry_after'] ?? 5))]);
}

$raw = file_get_contents('php://input');
if (!is_string($raw) || strlen($raw) > 2048) {
    df_bn_respond(413, ['ok' => false, 'error' => 'payload_too_large']);
}
try {
    $input = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    df_bn_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}
if (!is_array($input)) {
    df_bn_respond(400, ['ok' => false, 'error' => 'invalid_json']);
}

$action = trim((string)($input['action'] ?? 'status'));
if (!in_array($action, ['status', 'seeds'], true)) {
    df_bn_respond(422, ['ok' => false, 'error' => 'invalid_action']);
}
$market = strtoupper(trim((string)($input['market'] ?? 'IT')));
if (!isset($markets[$market])) {
    df_bn_respond(422, ['ok' => false, 'error' => 'invalid_market']);
}

$service = new DF_BrowseNodeService($providerConfig, $markets);
if ($action === 'status') {
    df_bn_respond(200, $service->status($market));
}
if ($action === 'seeds') {
    df_bn_respond(200, [
        'ok' => true,
        'market' => $market,
        'note' => 'seed_candidates_require_amazon_verification',
        'candidates' => $service->seedCandidates($market),
    ]);
}


df_bn_respond(422, ['ok' => false, 'error' => 'invalid_action']);
