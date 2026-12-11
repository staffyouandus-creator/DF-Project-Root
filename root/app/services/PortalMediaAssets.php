<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/Config.php';
/** Risolve un percorso pubblico noto sul disco; non modifica l'URL emesso.
 * Usare esclusivamente percorsi interni già validati dal chiamante.
 */
function df_media_asset_path(string $publicPath): string {
    $aliases = DF_ConfigRegistry::load('media-assets');
    return dirname(__DIR__, 2) . ($aliases[$publicPath] ?? $publicPath);
}

/** Metadati generati in sviluppo; nessuna lettura o hashing del file immagine a runtime. */
function df_hero_asset_metadata(string $path): ?array {
    return DF_ConfigRegistry::load('hero-assets')[$path] ?? null;
}

/** Cache bust for the replacement HERO-01 A; the historical path remains valid. */
function df_hero_image_revision_url(string $path): string {
    if ($path !== '/assets/img/portal/mockup/it/hero-clean/main-orange.webp') return $path;
    $meta=df_hero_asset_metadata($path);
    return $meta ? $path.'?v='.$meta['revision'] : $path;
}
