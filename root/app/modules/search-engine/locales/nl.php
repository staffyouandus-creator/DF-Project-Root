<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
$base = require __DIR__.'/en.php';
$overrides=json_decode((string)file_get_contents(__DIR__.'/../i18n/nl-ui-overrides.json'),true,512,JSON_THROW_ON_ERROR);
return array_replace($base,$overrides);
