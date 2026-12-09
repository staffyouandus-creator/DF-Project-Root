<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
// The catalogue describes display languages, never API marketplace permissions.
// A language is enabled only after both interfaces and category data are fully translated.
return [
    'it' => ['label'=>'Italiano',   'flag'=>'it', 'og_locale'=>'it_IT', 'enabled'=>true],
    'en' => ['label'=>'English',    'flag'=>'en', 'og_locale'=>'en_GB', 'enabled'=>true],
    'de' => ['label'=>'Deutsch',    'flag'=>'de', 'og_locale'=>'de_DE', 'enabled'=>true],
    'es' => ['label'=>'Español',    'flag'=>'es', 'og_locale'=>'es_ES', 'enabled'=>true],
    'fr' => ['label'=>'Français',   'flag'=>'fr', 'og_locale'=>'fr_FR', 'enabled'=>true],
    // Translation candidates: disabled until validated across search and compare.
    'nl' => ['label'=>'Nederlands', 'flag'=>'nl', 'og_locale'=>'nl_NL', 'enabled'=>true],
    'pl' => ['label'=>'Polski',     'flag'=>'pl', 'og_locale'=>'pl_PL', 'enabled'=>true],
    'sv' => ['label'=>'Svenska',    'flag'=>'se', 'og_locale'=>'sv_SE', 'enabled'=>false],
    'pt' => ['label'=>'Português',  'flag'=>'pt', 'og_locale'=>'pt_PT', 'enabled'=>false],
    'da' => ['label'=>'Dansk',      'flag'=>'dk', 'og_locale'=>'da_DK', 'enabled'=>false],
    'fi' => ['label'=>'Suomi',      'flag'=>'fi', 'og_locale'=>'fi_FI', 'enabled'=>false],
    'cs' => ['label'=>'Čeština',    'flag'=>'cz', 'og_locale'=>'cs_CZ', 'enabled'=>false],
    'ro' => ['label'=>'Română',     'flag'=>'ro', 'og_locale'=>'ro_RO', 'enabled'=>false],
    'hu' => ['label'=>'Magyar',     'flag'=>'hu', 'og_locale'=>'hu_HU', 'enabled'=>false],
    'el' => ['label'=>'Ελληνικά',   'flag'=>'gr', 'og_locale'=>'el_GR', 'enabled'=>false],
];
