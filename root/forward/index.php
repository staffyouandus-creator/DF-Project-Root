<?php
declare(strict_types=1);
define('DF_INTERNAL', true);
// Transizione neutra: nessuna sessione, catalogo o chiamata API.
require_once dirname(__DIR__) . '/app/modules/search-engine/shared/AmazonForward.php';
df_forward_render();
