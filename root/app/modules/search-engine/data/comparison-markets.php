<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
// 11 European and adjacent Amazon storefronts + United States.
// Canonical catalogue only; NEVER grants API authorization or display activation.
return ['IT','DE','FR','ES','UK','NL','BE','IE','PL','SE','TR','US'];
