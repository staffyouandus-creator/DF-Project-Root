<?php
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
$token = $_POST['token'] ?? $_GET['token'] ?? '';
$validToken = is_string($token) && preg_match('/^[0-9a-f]{64}$/D', $token) === 1;
if (!$validToken) { http_response_code(400); $message = 'Link non valido.'; }
elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        require_once dirname(__DIR__).'/app/services/PortalWriterBarrier.php';
        if (!DF_PortalWriterBarrier::admit(dirname(__DIR__))) {
            http_response_code(503);
            header('Retry-After: 5');
            $message='Operazione non disponibile. Riprova più tardi.';
        } else {
            require_once dirname(__DIR__).'/app/services/Newsletter.php';
            $db = DF_Newsletter::connection();
            DF_Newsletter::unsubscribe($db, $token);
            $message='La richiesta di disiscrizione è stata registrata.';
        }
    } catch (Throwable $e) { http_response_code(503); header('Retry-After: 5'); error_log('DealFinder unsubscribe: '.get_class($e)); $message='Operazione non disponibile. Riprova più tardi.'; }
} else { $message='Conferma la disiscrizione dalla newsletter DealFinder.'; }
$h=static fn(string $v):string=>htmlspecialchars($v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
?><!doctype html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Newsletter | DealFinder</title><style>body{font:16px/1.6 system-ui,sans-serif;max-width:600px;margin:10vh auto;padding:0 22px;color:#17263b}a{color:#ea5200}button{padding:12px 20px;border:0;border-radius:8px;background:#ff5b0b;color:white;cursor:pointer}</style></head><body><h1>Newsletter DealFinder</h1><p><?=$h($message)?></p><?php if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && $validToken): ?><form method="post"><input type="hidden" name="token" value="<?=$h($token)?>"><button type="submit">Conferma disiscrizione</button></form><?php endif; ?><p><a href="/">Torna a DealFinder</a></p></body></html>
