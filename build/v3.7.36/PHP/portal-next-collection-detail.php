<?php
declare(strict_types=1);
/**
 * Route-level Next.js static export bridge for /collezioni/{slug}/.
 * Next owns the static hero/editorial shell. PHP remains authoritative for
 * live selection, empty state, offers, alternatives, legal copy and bottom CTAs.
 * Any missing, stale, corrupt or mismatched bundle returns null and preserves
 * the original PHP renderer without changing the public URL or document SEO.
 */
function df_portal_next_collection_detail_variant(string $market,string $locale): ?string {
    $map=['IT'=>'it-it','UK'=>'en-gb','DE'=>'de-de','FR'=>'fr-fr','ES'=>'es-es','NL'=>'nl-nl','PL'=>'pl-pl'];
    $variant=$map[strtoupper($market)]??null;
    if($variant===null||substr($variant,0,2)!==strtolower($locale))return null;
    return $variant;
}
function df_portal_next_collection_detail_source_fingerprint(string $root): ?string {
    static $cache=[];
    $rootKey=realpath($root)?:$root;
    if(array_key_exists($rootKey,$cache))return $cache[$rootKey];
    $files=[
        'app/bootstrap.php','app/templates/portal-home.php','app/templates/portal-catalog.php',
        'app/templates/portal-next-collection-detail.php','app/templates/hero-visuals.php',
        'app/data/portal-taxonomy.php','app/data/portal-shopping-guide.php',
        'app/data/portal-shopping-guide-rich-it.json','app/services/PortalCollections.php',
        'app/services/PortalHeroVisualData.php','app/services/PortalMediaAssets.php',
        'app/i18n/portal-controller.php','app/i18n/portal-catalog-guidance.php',
        'app/i18n/portal-catalog-text.php','app/i18n/portal-catalog-extra.php',
        'app/i18n/portal-editorial.php','app/i18n/portal.php','app/config/hero-assets.php',
        'app/config/hero-responsive.php','app/config/media-assets.php','app/config/release-manifest.php',
    ];
    $assets=[];
    foreach(['assets/img/portal/hero-art/collection-*.webp','assets/img/portal/hero-responsive/collection-*.webp'] as $pattern){
        foreach((glob($root.'/'.$pattern)?:[]) as $path)if(is_file($path))$assets[]=substr($path,strlen(rtrim($root,'/'))+1);
    }
    $files=array_values(array_unique(array_merge($files,$assets)));sort($files,SORT_STRING);$fingerprints=[];
    foreach($files as $relative){
        $path=$root.'/'.$relative;if(!is_file($path))return null;
        $digest=@hash_file('sha256',$path);
        if(!is_string($digest)||!preg_match('/^[a-f0-9]{64}$/D',$digest))return null;
        $fingerprints[$relative]=$digest;
    }
    try{$cache[$rootKey]=hash('sha256',json_encode($fingerprints,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));return $cache[$rootKey];}
    catch(Throwable $e){return null;}
}
function df_portal_next_collection_detail_fragment(string $slug,string $market,string $locale,string $root): ?string {
    if($slug===''||$slug==='natale'||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))return null;
    if(!function_exists('df_portal_collection_by_slug')||df_portal_collection_by_slug($slug)===null)return null;
    $variant=df_portal_next_collection_detail_variant($market,$locale);
    if($variant===null)return null;
    $fingerprint=df_portal_next_collection_detail_source_fingerprint($root);
    if($fingerprint===null)return null;
    $base=$root.'/app/data/next-collection-details-v1';
    try{
        if(!is_file($base.'.json')||!is_file($base.'.sha256'))return null;
        $sha=@file_get_contents($base.'.sha256',false,null,0,66);
        $raw=@file_get_contents($base.'.json',false,null,0,16777217);
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}\n?$/D',$sha)||!is_string($raw)||strlen($raw)>16777216)return null;
        if(!hash_equals(trim($sha),hash('sha256',$raw)))return null;
        $bundle=json_decode($raw,true,48,JSON_THROW_ON_ERROR);
        if(!is_array($bundle)||($bundle['schema']??null)!==1||($bundle['renderer']??null)!=='next-static-collection-detail-v3736')return null;
        if(!is_string($bundle['source_fingerprint']??null)||!hash_equals($fingerprint,$bundle['source_fingerprint']))return null;
        $entry=$bundle['routes'][$variant.'/'.$slug]??null;
        if(!is_array($entry)||!is_string($entry['html']??null)||!is_string($entry['sha256']??null))return null;
        $html=$entry['html'];
        if(strlen($html)>524288||!hash_equals($entry['sha256'],hash('sha256',$html))||str_contains(strtolower($html),'<script'))return null;
        $related='<template id="df-next-v3736-related"></template>';$bottom='<template id="df-next-v3736-bottom"></template>';
        if(substr_count($html,$related)!==1||substr_count($html,$bottom)!==1)return null;
        if(!str_starts_with($html,'<section class="df-catalog-hero ')||strpos($html,$related)>strpos($html,$bottom))return null;
        return $html;
    }catch(Throwable $e){return null;}
}
function df_portal_next_collection_detail_compose(string $fragment,string $related,string $bottom): ?string {
    $relatedMarker='<template id="df-next-v3736-related"></template>';$bottomMarker='<template id="df-next-v3736-bottom"></template>';
    if(substr_count($fragment,$relatedMarker)!==1||substr_count($fragment,$bottomMarker)!==1)return null;
    if(strlen($related)>2097152||strlen($bottom)>262144)return null;
    if(str_contains($related,$relatedMarker)||str_contains($related,$bottomMarker)||str_contains($bottom,$relatedMarker)||str_contains($bottom,$bottomMarker))return null;
    $html=strtr($fragment,[$relatedMarker=>$related,$bottomMarker=>$bottom]);
    if(str_contains($html,'df-next-v3736-related')||str_contains($html,'df-next-v3736-bottom'))return null;
    return $html;
}
function df_portal_next_collection_detail_capture(callable $render): string {
    $level=ob_get_level();ob_start();
    try{$render();return (string)ob_get_clean();}
    finally{while(ob_get_level()>$level)ob_end_clean();}
}
