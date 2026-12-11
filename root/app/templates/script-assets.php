<?php
declare(strict_types=1);
/** Restituisce l'URL versionato di uno script condiviso, senza calcoli hash in runtime. */
function df_shared_script_url(string $key): string {
    $assets = DF_ConfigRegistry::load('js-assets');
    if (!isset($assets[$key])) throw new InvalidArgumentException('Script condiviso non riconosciuto');
    $asset = $assets[$key];
    return $asset['path'] . '?v=' . $asset['revision'];
}
/** Mantiene il caricamento differito degli script classici. */
function df_shared_script_tag(string $key): string {
    $assets = DF_ConfigRegistry::load('js-assets');
    if (!isset($assets[$key])) throw new InvalidArgumentException('Script condiviso non riconosciuto');
    $tag = '<script defer src="' . htmlspecialchars(df_shared_script_url($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
    $integrity = $assets[$key]['integrity'] ?? null;
    if (is_string($integrity) && preg_match('/^sha256-[A-Za-z0-9+\/=]+$/D', $integrity)) {
        $tag .= ' integrity="' . htmlspecialchars($integrity, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" crossorigin="anonymous"';
    }
    return $tag . '></script>';
}

/** Carica Bootstrap solo nei moduli dichiarati nel manifesto centrale. */
function df_bootstrap_script_tag(string $module): string {
    $asset = DF_ConfigRegistry::load('js-assets')['bootstrap'];
    return in_array($module, $asset['modules'], true) ? df_shared_script_tag('bootstrap') : '';
}
