<?php
declare(strict_types=1);
/** The canonical + hreflang vocabulary for public portal routes. */
function df_portal_seo_url(string $path, string $lang, string $base): string {
    if (!preg_match('~^/(?:$|natale/$|offerte/$|categorie/(?:[a-z0-9-]+/)?$|collezioni/(?:[a-z0-9-]+/)?$)~D', $path)) {
        throw new InvalidArgumentException('Invalid portal route');
    }
    $base = rtrim($base, '/');
    return $base . $path . ($lang === 'it' ? '' : '?ui_lang=' . rawurlencode($lang));
}
function df_portal_seo_alternates(string $path, string $base, array $langs): array {
    $out=[];
    foreach ($langs as $lang) $out[$lang]=df_portal_seo_url($path, $lang, $base);
    $out['x-default']=$out['it'];
    return $out;
}
/** List only actual navigable pages, never arbitrary slugs or marketing filters. */
function df_portal_seo_routes(): array {
    require_once dirname(__DIR__).'/data/portal-taxonomy.php';
    $routes=['/','/offerte/','/categorie/','/collezioni/','/natale/'];
    foreach (df_portal_amazon_categories('/assets/img/portal/') as $cat) {
        if (!empty($cat['slug'])) $routes[]='/categorie/'.$cat['slug'].'/';
    }
    foreach (df_portal_collection_groups() as $group) {
        foreach (($group['links']??[]) as $item) {
            if (!empty($item['slug'])) $routes[]='/collezioni/'.$item['slug'].'/';
        }
    }
    return array_values(array_unique($routes));
}
