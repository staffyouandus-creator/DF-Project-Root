<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(404); exit; }
// Compatibility entry point for the first version of the compare forwarding patch.
require_once dirname(__DIR__).'/app/modules/search-engine/shared/AmazonForward.php';
df_forward_render();
