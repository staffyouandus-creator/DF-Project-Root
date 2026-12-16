<?php
declare(strict_types=1);
/**
 * Read-only Next.js static fragment bridge for /collezioni/{slug}/.
 * The current PHP template remains authoritative for live offer selection,
 * empty states, alternative offers, product cards, SEO and shared chrome.
 */
function df_portal_next_collection_detail_variant(string $market,string $lang): ?string {
    $map=[
        'IT'=>['it'=>'it-it'],'DE'=>['de'=>'de-de'],'FR'=>['fr'=>'fr-fr'],
        'ES'=>['es'=>'es-es'],'UK'=>['en'=>'en-gb'],'NL'=>['nl'=>'nl-nl'],'PL'=>['pl'=>'pl-pl'],
    ];
    return $map[$market][$lang]??null;
}
function df_portal_next_collection_detail_fragment(string $slug,string $market,string $lang,string $root): ?string {
    if(!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))return null;
    $variant=df_portal_next_collection_detail_variant($market,$lang);
    if($variant===null)return null;
    $base=$root.'/app/data/next-collection-details-v1';
    try {
        if(!is_file($base.'.json')||!is_file($base.'.sha256'))return null;
        $sha=@file_get_contents($base.'.sha256',false,null,0,66);
        $raw=@file_get_contents($base.'.json',false,null,0,16777217);
        if(!is_string($sha)||!preg_match('/^[a-f0-9]{64}\n?$/D',$sha)||!is_string($raw)||strlen($raw)>16777216||!hash_equals(trim($sha),hash('sha256',$raw)))return null;
        $bundle=json_decode($raw,true,48,JSON_THROW_ON_ERROR);
        if(!is_array($bundle)||($bundle['schema']??null)!==1||($bundle['renderer']??null)!=='next-static-collection-detail-v3736')return null;
        $entry=$bundle['routes'][$variant.'/'.$slug]??null;
        if(!is_array($entry)||!is_string($entry['html']??null)||!is_string($entry['sha256']??null)||!hash_equals($entry['sha256'],hash('sha256',$entry['html'])))return null;
        $html=$entry['html'];
        if(strlen($html)>524288||str_contains(strtolower($html),'<script'))return null;
        $marker='<template id="df-next-v3736-related"></template>';
        if(substr_count($html,$marker)!==1||!str_starts_with($html,'<div class="df-shell">'))return null;
        return $html;
    } catch(Throwable $e){return null;}
}
function df_portal_next_collection_detail_compose(string $fragment,string $relatedHtml): ?string {
    $marker='<template id="df-next-v3736-related"></template>';
    if(substr_count($fragment,$marker)!==1||strlen($relatedHtml)>524288||str_contains(strtolower($relatedHtml),'<script'))return null;
    $result=str_replace($marker,$relatedHtml,$fragment,$count);
    if($count!==1||str_contains($result,'df-next-v3736-related'))return null;
    return $result;
}
