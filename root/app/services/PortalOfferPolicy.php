<?php
declare(strict_types=1);
/**
 * Politica condivisa delle offerte del portale: legge una sola volta per richiesta
 * le impostazioni private e prepara le opzioni del provider senza eseguire chiamate API.
 * Non modificare qui i limiti: le personalizzazioni restano nei file centrali
 * providers.php e portal-offers.local.php. Search e Compare non usano questa politica.
 */
require_once dirname(__DIR__) . '/config/ConfigLocator.php';
require_once dirname(__DIR__) . '/config/Config.php';

/** I file locali sono configurazioni dichiarative; aggiornamenti visibili dalla richiesta successiva. */
function df_portal_refresh_settings(): array {
    static $settings = null;
    if ($settings === null) {
        $path = DF_ConfigLocator::privatePath('portal-offers.local.php');
        $data = $path === null ? [] : require $path;
        require_once __DIR__.'/SettingsRuntime.php';
        if(DF_SettingsRuntime::active('offers')&&!is_array($data))throw new RuntimeException('Invalid residual offer settings');
        $settings = DF_SettingsRuntime::overrides('offers',is_array($data)?$data:[]);
    }
    return $settings;
}

/** Mantiene l'ordine storico delle risorse e richiede il tipo di offerta solo per le collezioni. */
function df_portal_creator_options(bool $collection = false): array {
    return df_portal_creator_options_from_config(DF_ConfigRegistry::load('providers'),$collection);
}
function df_portal_creator_options_from_config(array $config,bool $collection=false): array {
    $creators = (array)($config['creators'] ?? []);
    $creators['_df_portal_market_credentials']=true;
    $creators['require_marketplace_profiles']=array_values(array_unique(array_merge((array)($creators['require_marketplace_profiles']??[]),['UK','DE','FR','ES','NL','PL'])));
    $creators['search']['item_count'] = 10;
    $resources = $collection
        ? ['images.primary.large', 'offersV2.listings.price', 'offersV2.listings.dealDetails',
           'offersV2.listings.merchantInfo', 'offersV2.listings.type']
        : ['images.primary.large', 'offersV2.listings.price', 'offersV2.listings.merchantInfo',
           'offersV2.listings.dealDetails'];
    $creators['search']['resources'] = array_values(array_unique(array_merge(
        (array)($creators['search']['resources'] ?? []), $resources
    )));
    $creators['diagnostics'] = (array)($config['diagnostics'] ?? []);
    return $creators;
}
