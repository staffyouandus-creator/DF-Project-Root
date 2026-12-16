<?php
declare(strict_types=1);
/**
 * Route-level Next.js static export bridge for /collezioni/.
 * PHP remains authoritative for the document, SEO, HERO, editorial guidance,
 * note, bottom links, current market model and the safe legacy fallback.
 */
function df_portal_next_collection_index_key(array $model): ?string {
    try { return hash('sha256',json_encode($model,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)); }
    catch (Throwable $e) { return null; }
}
function df_portal_next_collection_index_fragment(array $model,string $root): ?string {
    $key=df_portal_next_collection_index_key($model);
    if($key===null)return null;
    $base=$root.'/app/data/next-collection-index-v1';
    try {
        if(!is_file($base.'.sha256')||!is_file($base.'.json'))return null;
        $sha=@file_get_contents($base.'.sha256',false,null,0,66);
        $raw=@file_get_contents($base.'.json',false,null,0,2097153);
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}\n?$/D',$sha)||!is_string($raw)||strlen($raw)>2097152||!hash_equals(trim($sha),hash('sha256',$raw)))return null;
        $bundle=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($bundle)||($bundle['schema']??null)!==1||($bundle['renderer']??null)!=='next-static-collection-index-v3735')return null;
        $entry=$bundle['fragments'][$key]??null;
        if(!is_array($entry)||!is_string($entry['html']??null)||!is_string($entry['sha256']??null)||!hash_equals($entry['sha256'],hash('sha256',$entry['html'])))return null;
        $html=$entry['html'];
        if(strlen($html)>262144||str_contains(strtolower($html),'<script'))return null;
        $slots=['hero','advice','note','bottom'];$previous=-1;
        foreach($slots as $slot){
            $marker='<template id="df-next-v3735-'.$slot.'"></template>';
            if(substr_count($html,$marker)!==1)return null;
            $position=strpos($html,$marker);
            if($position===false||$position<=$previous)return null;
            $previous=$position;
        }
        if(!str_starts_with($html,'<template id="df-next-v3735-hero"></template>'))return null;
        return $html;
    } catch (Throwable $e) { return null; }
}
function df_portal_next_collection_index_compose(string $fragment,string $hero,string $advice,string $note,string $bottom): string {
    return strtr($fragment,[
        '<template id="df-next-v3735-hero"></template>'=>$hero,
        '<template id="df-next-v3735-advice"></template>'=>$advice,
        '<template id="df-next-v3735-note"></template>'=>$note,
        '<template id="df-next-v3735-bottom"></template>'=>$bottom,
    ]);
}
function df_portal_next_collection_index_capture(callable $render): string {
    $level=ob_get_level();ob_start();
    try { $render(); return (string)ob_get_clean(); }
    finally { while(ob_get_level()>$level)ob_end_clean(); }
}
