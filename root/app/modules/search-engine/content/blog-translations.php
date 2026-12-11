<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}
$editions=require __DIR__.'/blog-locales.php';
foreach((require __DIR__.'/blog-locales-extra-425.php') as $lang=>$items){$editions[$lang]=array_replace($editions[$lang]??[],$items);}
foreach ((require __DIR__.'/blog-locales-extra-427.php') as $language => $articles) {
  $editions[$language] = array_replace($editions[$language]??[], $articles);
}
// Traduzioni complete dei nuovi articoli; blog/localized.php mostra solo
// gli slug già pubblicati nel catalogo italiano.
foreach ((require __DIR__.'/blog-locales-438.php') as $language => $articles) {
    $editions[$language] = array_replace($editions[$language] ?? [], $articles);
}
// New verified full translations; absent article/language pairs are never advertised.
$v3=json_decode((string)file_get_contents(__DIR__.'/blog-v3-new.json'),true,512,JSON_THROW_ON_ERROR);
foreach($v3 as $lang=>$items) $editions[$lang]=array_replace($editions[$lang]??[],$items);
// Additional hand-reviewed full-language editions for the v3 beta.
$beta = json_decode((string)file_get_contents(__DIR__.'/blog-v3-beta1.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($beta as $language => $articles) {
    foreach ($articles as $slug => $edition) {
        if (!isset($edition['title'], $edition['summary'], $edition['intro'], $edition['sections']) || !is_array($edition['sections'])) continue;
        $editions[$language][$slug] = $edition;
    }
}
// v3.1.0: additional complete editorial editions (each includes all original sections).
$additions = json_decode((string)file_get_contents(__DIR__.'/blog-v3-1-additions.json'), true, 512, JSON_THROW_ON_ERROR);
foreach ($additions as $lang => $articles) {
    if (!in_array($lang, ['en','de','fr','es'], true)) continue;
    foreach ($articles as $slug => $edition) {
        if (!isset($edition['title'], $edition['summary'], $edition['intro'], $edition['sections']) || !is_array($edition['sections']) || count($edition['sections']) !== 5) continue;
        $editions[$lang][$slug] = $edition;
    }
}
// v3.1.0: six full articles added in EN and ES to reach parity with DE/FR.
$parity=json_decode((string)file_get_contents(__DIR__.'/blog-v3-1-parity.json'),true,512,JSON_THROW_ON_ERROR);
foreach (['en','es'] as $language) {
    foreach (($parity[$language] ?? []) as $slug => $edition) {
        if (!isset($edition['title'],$edition['summary'],$edition['intro'],$edition['sections']) ||
            !is_array($edition['sections']) || count($edition['sections']) !== 5) continue;
        $editions[$language][$slug]=$edition;
    }
}
require_once dirname(__DIR__).'/shared/EditorialPublications.php';
if(empty($dfEditorialSkipNew))$editions=DF_EditorialPublications::appendTranslations($editions,!empty($dfEditorialIncludeFuture));
if(empty($dfEditorialBaseOnly)){require_once dirname(__DIR__).'/shared/EditorialOverrides.php';foreach($editions as $locale=>&$edition)if(in_array($locale,DF_EditorialOverrides::LANGS,true))$edition=DF_EditorialOverrides::apply($edition,$locale);unset($edition);}
return $editions;
