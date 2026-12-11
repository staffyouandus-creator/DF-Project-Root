<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

function df_language_registry(): array {
    static $registry = null;
    if ($registry === null) $registry = require __DIR__.'/languages.php';
    return $registry;
}
function df_enabled_language_meta(): array {
    return array_filter(df_language_registry(), static fn(array $entry): bool => !empty($entry['enabled']));
}
function df_enabled_language_codes(): array {
    return array_keys(df_enabled_language_meta());
}
/** Locale dialects use their base translation: en-US -> en, fr-CA -> fr. */
function df_language_base(mixed $value): string {
    if (!is_string($value)) return '';
    $value = strtolower(trim($value));
    if (!preg_match('/^([a-z]{2,3})(?:[-_][a-z0-9]{2,8})*$/D', $value, $m)) return '';
    return $m[1];
}
function df_language_supported(mixed $value, array $config): string {
    $base = df_language_base($value);
    return in_array($base, $config['supported_langs'], true) ? $base : '';
}
function df_load_search_locale(string $lang): array {
    if (!isset(df_enabled_language_meta()[$lang])) throw new InvalidArgumentException('Unsupported display language');
    $locale = require __DIR__.'/../locales/'.$lang.'.php';
    if (!is_array($locale)) throw new RuntimeException('Malformed locale');
    require_once dirname(__DIR__,3).'/seo/SeoMetadataOverrides.php';
    $meta=DF_SeoMetadataOverrides::apply('https://dealfinder.altervista.org/search/'.($lang==='it'?'':'?lang='.rawurlencode($lang)),(string)($locale['title']??'DealFinder Tool'),(string)($locale['description']??''));
    $locale['title']=$meta['title'];$locale['description']=$meta['description'];
    return $locale;
}
function df_load_compare_locale(string $lang): array {
    if (!isset(df_enabled_language_meta()[$lang]) && !in_array($lang,['nl','pl'],true)) throw new InvalidArgumentException('Unsupported compare language');
    // Included translation file uses a foreach($lang => ...) internally; do not
    // let PHP include scope overwrite the requested language on first load.
    $requested = $lang;
    static $all = null;
    if ($all === null) $all = require dirname(__DIR__, 4).'/compare/i18n.php';
    if (!isset($all[$requested]) || !is_array($all[$requested])) throw new RuntimeException('Missing compare translation');
    return $all[$requested];
}
/** Server-rendered and client language selector draw from one canonical registry. */
function df_language_options_html(): string {
    $escape = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $html = '';
    foreach (df_enabled_language_meta() as $code => $entry) {
        $c = $escape($code); $f = $escape($entry['flag']); $label = $escape($entry['label']);
        $html .= '<button data-lang="'.$c.'" role="menuitem" type="button"><img alt="" src="assets/img/flags/'.$f.'.svg"/><span>'.$label.'</span></button>';
    }
    return $html;
}
