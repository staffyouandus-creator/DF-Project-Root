<?php
declare(strict_types=1);
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
$isJson = str_contains((string)($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
function df_newsletter_response(int $status, bool $ok, string $code, bool $json): void {
    http_response_code($status);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'code' => $code], JSON_UNESCAPED_SLASHES);
    } else {
        header('Location: /?newsletter=' . ($ok ? 'ok' : 'error') . '#df-newsletter', true, 303);
    }
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    df_newsletter_response(405, false, 'error', $isJson);
}
// Join the shared writer barrier before session state, private configuration or PDO.
try {
    require_once dirname(__DIR__).'/app/services/PortalWriterBarrier.php';
    if (!DF_PortalWriterBarrier::admit(dirname(__DIR__))) {
        header('Retry-After: 5');
        df_newsletter_response(503, false, 'not_ready', $isJson);
    }
} catch (Throwable $exception) {
    error_log('DealFinder newsletter gate: '.get_class($exception));
    header('Retry-After: 5');
    df_newsletter_response(503, false, 'not_ready', $isJson);
}
require_once dirname(__DIR__).'/app/templates/contact.php';
df_contact_session();
$submitted = $_POST['csrf'] ?? null;
$csrf = $_SESSION['df_newsletter_csrf'] ?? null;
if (!is_string($submitted) || !is_string($csrf) || !hash_equals($csrf, $submitted)) {
    df_newsletter_response(403, false, 'error', $isJson);
}
// Invisible honeypot field; never commit spam entries.
if (!empty($_POST['website'])) df_newsletter_response(200, true, 'success', $isJson);
$email = $_POST['email'] ?? null;
if (!is_string($email) || strlen($email) > 254 || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
    df_newsletter_response(422, false, 'invalid_email', $isJson);
}
$now = time();
if ($now - (int)($_SESSION['df_newsletter_last'] ?? 0) < 15) {
    df_newsletter_response(429, false, 'rate_limited', $isJson);
}
$_SESSION['df_newsletter_last'] = $now;
$lang = $_POST['lang'] ?? 'it';
if (!is_string($lang)) $lang = 'it';
$page = '/';
$referer = parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
if (is_array($referer) && isset($referer['host']) && strcasecmp((string)$referer['host'], (string)($_SERVER['HTTP_HOST'] ?? '')) === 0) {
    $path = (string)($referer['path'] ?? '');
    if (preg_match('~^/(?:[a-z0-9/\-]*)$~D', $path)) $page = substr($path, 0, 190);
}
try {
    require_once dirname(__DIR__).'/app/services/Newsletter.php';
    $pdo = DF_Newsletter::connection();
    DF_Newsletter::subscribe($pdo, trim($email), $lang, $page);
    df_newsletter_response(200, true, 'success', $isJson);
} catch (Throwable $exception) {
    // Never expose credentials, queries, or addresses to the client.
    error_log('DealFinder newsletter: '.get_class($exception));
    df_newsletter_response(503, false, 'not_ready', $isJson);
}
