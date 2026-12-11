<?php
declare(strict_types=1);

/** URL di un CSS revisionato, senza hashing a ogni richiesta. */
function df_shared_stylesheet_url(string $key): string {
    $assets = DF_ConfigRegistry::load('css-assets')['assets'];
    if (!isset($assets[$key])) throw new InvalidArgumentException('CSS condiviso non riconosciuto');
    return $assets[$key]['path'] . '?v=' . $assets[$key]['revision'];
}
function df_shared_stylesheet_tag(string $key): string {
    return '<link rel="stylesheet" href="' . htmlspecialchars(df_shared_stylesheet_url($key), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
}

/** Renderizza un gruppo di CSS dal manifesto centrale, conservando l'ordine della cascata. */
function df_stylesheet_links(string $group): string {
    $manifest = DF_ConfigRegistry::load('css-assets');
    if (!isset($manifest['groups'][$group])) throw new InvalidArgumentException('Gruppo CSS non riconosciuto');
    $links = [];
    foreach ($manifest['groups'][$group] as $key) {
        $links[] = df_shared_stylesheet_tag($key);
    }
    return implode("\n", $links);
}
