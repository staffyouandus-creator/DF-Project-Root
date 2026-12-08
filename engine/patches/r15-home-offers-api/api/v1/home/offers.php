<?php
declare(strict_types=1);

/** DealFinder homepage offers API v1. GET/HEAD only; cached, verified snapshot read. */
$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
header_remove('X-Powered-By');
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
header('Vary: Accept-Encoding');

if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

$marketValue = $_GET['market'] ?? 'IT';
$market = is_string($marketValue) ? strtoupper(trim($marketValue)) : '';
$allowedMarkets = ['IT', 'DE', 'FR', 'ES', 'UK', 'NL', 'PL'];
if (!in_array($market, $allowedMarkets, true)) {
    http_response_code(400);
    if ($method !== 'HEAD') echo json_encode(['error' => 'invalid_market']);
    exit;
}

try {
    $root = dirname(__DIR__, 3);
    require_once $root . '/app/bootstrap.php';
    require_once $root . '/app/services/PortalOffers.php';
    require_once $root . '/app/services/PortalHomeOffersReadModel.php';

    // Configuration eligibility and snapshot reads only: no provider calls or persistence writes.
    $enabled = df_portal_offers_api_enabled($market);
    $items = $enabled ? df_portal_offers_cached($market) : [];
    $payload = DF_PortalHomeOffersReadModel::build($market, $enabled, $items, time());
    $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if (!is_string($body)) throw new RuntimeException('Homepage offers serialization failed');

    $etag = '"' . hash('sha256', $body) . '"';
    header('Cache-Control: public, max-age=30, stale-while-revalidate=60');
    header('ETag: ' . $etag);
    $candidateTags = array_map('trim', explode(',', trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''))));
    if (in_array('*', $candidateTags, true) || in_array($etag, $candidateTags, true) || in_array('W/' . $etag, $candidateTags, true)) {
        http_response_code(304);
        exit;
    }

    header('Content-Length: ' . strlen($body));
    http_response_code(200);
    if ($method !== 'HEAD') echo $body;
} catch (Throwable $error) {
    error_log('DealFinder homepage offers API unavailable');
    http_response_code(503);
    header('Cache-Control: no-store');
    $body = json_encode([
        'schema_version' => 1, 'market' => $market, 'status' => 'unavailable',
        'available' => false, 'count' => 0, 'updated_at' => null, 'offers' => [],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($method !== 'HEAD' && is_string($body)) echo $body;
}
