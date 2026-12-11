<?php
declare(strict_types=1);
require_once __DIR__.'/AdminBlogDrafts.php';
final class DF_AdminBlogEditor {
    public static function allowed(array $m,array $proof,string $mode): bool {return DF_AdminBlogDrafts::allows($m,$proof,$mode)&&DF_AdminBlogSupport::allows($m,'publish');}
    public static function article(mixed $slug,mixed $lang): array {
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        require_once dirname(__DIR__).'/search-engine/shared/EditorialPublications.php';
        $key=DF_EditorialOverrides::key($slug,$lang);$dir=dirname(__DIR__).'/search-engine/content/';$load=static function(string $file): array {$dfEditorialBaseOnly=true;$dfEditorialIncludeFuture=true;return require $file;};$catalog=$load($dir.'all-guides.php');
        $scheduled=isset($catalog[$slug])&&($catalog[$slug]['publishDate']??'')>DF_EditorialPublications::today();
        if(!isset($catalog[$slug]))throw new InvalidArgumentException('Articolo non disponibile');
        if($lang==='it')$base=$catalog[$slug];else{$dict=$load($dir.'blog-translations.php');$base=$dict[$lang][$slug]??null;if(!is_array($base))throw new InvalidArgumentException('Traduzione non disponibile');}
        $scheduled=$scheduled||($base['translationDate']??'')>DF_EditorialPublications::today();
        $rows=DF_EditorialOverrides::read(DF_EditorialOverrides::directory());$entry=$rows[$key]??null;
        return ['slug'=>$slug,'lang'=>$lang,'key'=>$key,'base'=>$base,'fields'=>$entry['fields']??DF_EditorialOverrides::fields($base),'revision'=>DF_EditorialOverrides::revision($base,$entry),'has_previous'=>$entry!==null,'scheduled'=>$scheduled,'date'=>$base['translationDate']??$catalog[$slug]['publishDate']??''];
    }
}
