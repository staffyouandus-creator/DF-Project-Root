<?php
declare(strict_types=1);
if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
$guides=require dirname(__DIR__).'/app/modules/search-engine/content/all-guides.php';
header('Content-Type: application/xml; charset=UTF-8');
header('Cache-Control: public, max-age=300, must-revalidate');
require_once dirname(__DIR__).'/app/config/Config.php';
$config=DF_ConfigRegistry::load('search');
$base=(string)$config['canonical'];
$compareBase=(string)($config['compare_url'] ?? 'https://dealfinder.altervista.org/compare/');
$blogBase=(string)($config['blog_url'] ?? 'https://dealfinder.altervista.org/blog/');
function xml_escape(string $s):string{return htmlspecialchars($s,ENT_XML1|ENT_QUOTES,'UTF-8');}
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";

$root = rtrim((string)(\DF_ConfigRegistry::load('site')['base_url'] ?? 'https://dealfinder.altervista.org'), '/');
require_once dirname(__DIR__).'/app/seo/PortalI18nSeo.php';
require_once dirname(__DIR__).'/app/i18n/portal-controller.php';
$portalLanguages = array_keys(df_portal_locales());
foreach (df_portal_seo_routes() as $route) {
    $alternates=df_portal_seo_alternates($route,$root,$portalLanguages);
    foreach ($portalLanguages as $lang) {
        echo '<url><loc>'.xml_escape($alternates[$lang]).'</loc>';
        foreach ($alternates as $altLang=>$href)
            echo '<xhtml:link rel="alternate" hreflang="'.xml_escape($altLang).'" href="'.xml_escape($href).'"/>';
        echo '</url>' . "\n";
    }
}
// Hub: list only pages whose actual editorial files exist in all advertised languages.
$hubConf=DF_ConfigRegistry::load('site');
require_once dirname(__DIR__).'/app/modules/hub/ContentCatalog.php';
$hubLocales=(array)($hubConf['indexed_languages']??$hubConf['languages']??['it','en','de','es','fr']);
$hubTypes=[['home',''],['webapp','']];
$hubData=require dirname(__DIR__).'/app/modules/hub/data/extensions.php';
foreach (($hubData['extensions']??[]) as $entry)
    if (!empty($entry['slug'])) $hubTypes[]=['extension',(string)$entry['slug']];
$hubUrl=static function(string $l,string $type,string $slug) use($root,$hubConf):string {
    if($type==='home')return $root.($l==='it'?'/hub/':'/lang/'.$l.'/');
    if($type==='webapp')return $root.'/lang/'.$l.'/web-app/amazon-discount-finder/';
    return $root.'/lang/'.$l.'/'.($hubConf['extension_segment'][$l]??'extensions').'/'.$slug.'/';
};
foreach($hubTypes as [$type,$slug]){
    $avail=[];
    // Hub NL/PL landing and extensions are still editorial drafts; the Web App
    // has full seven-language content and may be indexed independently.
    $eligibleLanguages = $type === 'webapp' ? (array)($hubConf['languages'] ?? $hubLocales) : $hubLocales;
    foreach($eligibleLanguages as $l){
        $file=df_hub_content_path($type, $l, $slug);
        if($file===null)continue;
        $metadata=require $file;
        if (!is_array($metadata) || stripos((string)($metadata['robots'] ?? ''), 'noindex') !== false) continue;
        $avail[$l]=$hubUrl($l,$type,$slug);
    }
    if(!isset($avail['it']))continue;
    foreach($avail as $url){
        echo '<url><loc>'.xml_escape($url).'</loc>';
        foreach($avail as $code=>$alt)
            echo '<xhtml:link rel="alternate" hreflang="'.xml_escape($code).'" href="'.xml_escape($alt).'"/>';
        echo '<xhtml:link rel="alternate" hreflang="x-default" href="'.xml_escape($avail['it']).'"/>';
        echo '</url>' . "\n";
    }
}
// Search/Compare: both have seven independently translated interface locales.
foreach ([$base,$compareBase] as $landing) {
    $alts=[];
    foreach (['it','en','de','es','fr','nl','pl'] as $language)
        $alts[$language]=$landing.($language==='it'?'':'?lang='.$language);
    foreach ($alts as $page) {
        echo '<url><loc>'.xml_escape($page).'</loc>';
        foreach ($alts as $language=>$alternative)
            echo '<xhtml:link rel="alternate" hreflang="'.xml_escape($language).'" href="'.xml_escape($alternative).'"/>';
        echo '<xhtml:link rel="alternate" hreflang="x-default" href="'.xml_escape($alts['it']).'"/>';
        echo '</url>' . "\n";
    }
}
// Blog: include only genuinely translated article pages, not redirected fallbacks.
$translated=require dirname(__DIR__).'/app/modules/search-engine/content/blog-translations.php';
$indexLocales=['it'=>$blogBase];
foreach(['en','de','es','fr'] as $l) $indexLocales[$l]=$blogBase.'?lang='.$l;
foreach ($indexLocales as $url){
    echo '<url><loc>'.xml_escape($url).'</loc>';
    foreach($indexLocales as $language=>$alt)
        echo '<xhtml:link rel="alternate" hreflang="'.xml_escape($language).'" href="'.xml_escape($alt).'"/>';
    echo '<xhtml:link rel="alternate" hreflang="x-default" href="'.xml_escape($blogBase).'"/></url>' . "\n";
}
$count=(int)ceil(count($guides)/9);
for($i=2;$i<=$count;$i++)echo '<url><loc>'.xml_escape($blogBase.'?page='.$i).'</loc></url>'."\n";
// Paginated localized archives are self-canonical but have different article
// counts; do not publish page-to-page hreflang links between unequal archives.
foreach (['en','de','es','fr'] as $locale) {
    $published=count(array_intersect_key($translated[$locale]??[], $guides));
    for($i=2,$max=(int)ceil($published/9);$i<=$max;$i++)
        echo '<url><loc>'.xml_escape($blogBase.'?lang='.$locale.'&page='.$i).'</loc></url>'."\n";
}
foreach ($guides as $slug=>$item){
    $primary=$blogBase.'?article='.rawurlencode($slug);
    $alts=['it'=>$primary];
    foreach (['en','de','es','fr'] as $l)
        if(isset($translated[$l][$slug]))$alts[$l]=$primary.'&lang='.$l;
    foreach($alts as $l=>$url) {
        echo '<url><loc>'.xml_escape($url).'</loc>';
        if($l==='it'){
            $date=$item['dateModified']??$item['publishDate']??null;
            if(is_string($date) && $date!=='')echo '<lastmod>'.xml_escape($date).'</lastmod>';
        }
        foreach($alts as $code=>$alt)
            echo '<xhtml:link rel="alternate" hreflang="'.xml_escape($code).'" href="'.xml_escape($alt).'"/>';
        echo '<xhtml:link rel="alternate" hreflang="x-default" href="'.xml_escape($primary).'"/>';
        echo '</url>'."\n";
    }
}
echo '</urlset>';
