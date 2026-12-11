<?php
declare(strict_types=1);

define('DF_INTERNAL', true);
require_once dirname(__DIR__).'/app/services/PortalWriterBarrier.php';
if(!DF_PortalWriterBarrier::admitHtml(dirname(__DIR__)))exit;
// La transizione precede bootstrap, sessioni e analisi del traffico.
if (array_key_exists('df_forward', $_GET) || array_key_exists('df', $_GET)) {
    require_once dirname(__DIR__).'/app/modules/search-engine/shared/AmazonForward.php';
    df_forward_render();
    exit;
}
require_once dirname(__DIR__) . '/app/modules/search-engine/bootstrap.php';
require_once dirname(__DIR__) . '/app/templates/contact.php';
df_contact_session();

$context = df_build_context($_GET, $_COOKIE, $_SERVER);

header('Content-Type: text/html; charset=utf-8');
header('Content-Language: ' . $context['lang']);
header('Cache-Control: private, no-cache, no-store, max-age=0');
header('X-Content-Type-Options: nosniff');

echo df_render_page($context);
