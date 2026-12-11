<?php
/** Physical entrypoint for the DealFinder extension hub. */
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/templates/renderer.php';
require_once dirname(__DIR__) . '/app/modules/hub/Router.php';

$path = df_request_path();
$base = rtrim(df_config()['base_url'], '/');
if (!df_hub_dispatch($path, $base)) {
    http_response_code(404);
    $page = require dirname(__DIR__) . '/app/content/404.php';
    $page['canonical'] = '';
    $page['alternates'] = [];
    df_render_page($page);
}
