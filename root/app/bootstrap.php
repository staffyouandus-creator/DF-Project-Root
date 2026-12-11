<?php
declare(strict_types=1);

require_once __DIR__ . '/config/Config.php';
require_once __DIR__ . '/templates/script-assets.php';

const DF_ROOT = __DIR__ . '/..';
// Mantiene il simbolo storico, ma usa la versione Hub dalla configurazione centrale.
if (!defined('DF_VERSION')) define('DF_VERSION', (string) DF_ConfigRegistry::load('site')['version']);

function df_config(): array {
    return DF_ConfigRegistry::load('site');
}
function df_ui(): array {
    return DF_ConfigRegistry::load('ui');
}
function df_extensions(): array {
    static $v=null; if ($v===null) $v=require DF_ROOT . '/app/modules/hub/data/extensions.php'; return $v;
}
function df_locale(string $lang): array {
    $cfg=df_config(); if (!in_array($lang,$cfg['languages'],true)) $lang=$cfg['default_lang'];
    static $cache=[]; if (!isset($cache[$lang])) $cache[$lang]=require DF_ROOT . '/app/modules/hub/locales/' . $lang . '.php'; return $cache[$lang];
}
function df_h(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function df_json($v): string { return json_encode($v, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT); }
function df_request_path(): string {
    $path=parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path=preg_replace('~/+~','/',$path) ?: '/';
    if ($path !== '/' && substr($path,-1) !== '/') $path .= '/';
    return $path;
}
function df_extension_by_slug(string $slug): ?array {
    foreach ((df_extensions()['extensions'] ?? []) as $e) if (($e['slug'] ?? '') === $slug) return $e;
    return null;
}
function df_page_path(string $lang, string $type, ?string $slug=null): string {
    $cfg=df_config(); $segment=$cfg['extension_segment'][$lang] ?? 'extensions';
    if ($type==='home') return $lang === ($cfg['default_lang'] ?? 'it') ? '/hub/' : '/lang/'.$lang.'/';
    if ($type==='webapp') return '/lang/'.$lang.'/web-app/amazon-discount-finder/';
    if ($type==='extension' && $slug) return '/lang/'.$lang.'/'.$segment.'/'.$slug.'/';
    return '/';
}
function df_page_alternates(string $type, string $lang, ?string $slug=null): array {
    $cfg=df_config(); $base=rtrim($cfg['base_url'],'/'); $out=[];
    foreach (($cfg['indexed_languages']??$cfg['languages']) as $l) $out[$l]=$base.df_page_path($l,$type,$slug);
    $out['x-default']=$out[$cfg['default_lang']] ?? reset($out);
    return $out;
}
function df_minimal_client_extensions(?string $onlySlug=null): array {
    $out=['extensions'=>[]];
    foreach ((df_extensions()['extensions'] ?? []) as $e) {
        if ($onlySlug!==null && ($e['slug'] ?? '')!==$onlySlug) continue;
        $stores=$e['stores'] ?? [];
        $out['extensions'][]=['slug'=>$e['slug'] ?? '','store'=>$e['store'] ?? ($stores['chrome'] ?? ''),'stores'=>$stores];
    }
    return $out;
}
