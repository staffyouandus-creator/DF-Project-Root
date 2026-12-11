<?php
declare(strict_types=1);
define('DF_INTERNAL',true);
require_once dirname(__DIR__).'/app/modules/search-engine/helpers.php';
require_once dirname(__DIR__).'/app/config/Config.php';
$config=DF_ConfigRegistry::load('search');
$assetBase=rtrim((string)($config['assets_path']??'/search/assets'),'/').'/';
$guides=require dirname(__DIR__).'/app/modules/search-engine/content/all-guides.php';
$blogTranslations=require dirname(__DIR__).'/app/modules/search-engine/content/blog-translations.php';
$editorialRelations=require dirname(__DIR__).'/app/modules/search-engine/content/related-guides.php';
$newsItems=require dirname(__DIR__).'/app/modules/search-engine/content/blog-news.php';
$newsVisible=dfg_news_visible($newsItems,new DateTimeImmutable('now',new DateTimeZone('Europe/Rome')));

require_once dirname(__DIR__).'/app/modules/search-engine/shared/SiteChrome.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/Analytics.php';
// Portal shell uses the same shared components as Search and Compare.
require_once dirname(__DIR__).'/app/bootstrap.php';
require_once dirname(__DIR__).'/app/templates/portal-chrome.php';
require_once dirname(__DIR__).'/app/templates/hero-visuals.php';
$portalPage = require dirname(__DIR__).'/app/content/portal/it.php';
$portalVersion = (string)(DF_ConfigRegistry::load('portal')['version'] ?? '3.7.10.6');
$portalMarkets = (array)($portalPage['marketplaces'] ?? []);
$portalCategories = (array)($portalPage['categories'] ?? []);
$portalMarket = 'IT';

df_contact_session();
require_once dirname(__DIR__).'/app/modules/search-engine/shared/EditorialVisuals.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/EditorialMarkup.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/EditorialResponsive.php';
require_once dirname(__DIR__).'/app/modules/search-engine/shared/AffiliateTags.php';
/** Adjacent articles in publication order; equal dates retain the catalogue order.
 * Localized editions skip unavailable translations and preserve their language.
 */
function dfg_article_navigation(string $slug, array $catalogue, array $editions, string $lang='it'): string {
    $ordered=array_intersect_key($catalogue,$editions);
    uasort($ordered,static fn($a,$b)=>strcmp((string)($a['publishDate']??''),(string)($b['publishDate']??'')));
    $keys=array_keys($ordered);
    $pos=array_search($slug,$keys,true);
    if($pos===false)return '';
    $labels=[
        'it'=>['Navigazione articoli','Articolo precedente','Articolo successivo','Tutti gli articoli'],
        'en'=>['Article navigation','Previous article','Next article','All articles'],
        'de'=>['Artikelnavigation','Vorheriger Artikel','Nächster Artikel','Alle Artikel'],
        'es'=>['Navegación de artículos','Artículo anterior','Artículo siguiente','Todos los artículos'],
        'fr'=>['Navigation des articles','Article précédent','Article suivant','Tous les articles'],
    ][$lang]??['Article navigation','Previous article','Next article','All articles'];
    $h=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    $url=static function(?string $key=null)use($lang):string {
        $args=[];
        if($key!==null)$args['article']=$key;
        if($lang!=='it')$args['lang']=$lang;
        return '/blog/'.($args?'?'.http_build_query($args,'','&',PHP_QUERY_RFC3986):'');
    };
    $out='<nav class="dfg-post-nav" aria-label="'.$h($labels[0]).'"><div class="dfg-post-nav-grid">';
    foreach([[-1,'prev',1,'←'],[1,'next',2,'→']] as [$offset,$rel,$label,$arrow]) {
        $key=$keys[$pos+$offset]??null;
        if($key===null)continue;
        $out.='<a class="dfg-post-nav-card dfg-post-nav-'.$rel.'" rel="'.$rel.'" href="'.$h($url($key)).'"><span class="dfg-post-nav-label">'.$h($labels[$label]).'</span><strong>'.$h((string)$editions[$key]['title']).'</strong><span class="dfg-post-nav-arrow" aria-hidden="true">'.$arrow.'</span></a>';
    }
    return $out.'</div><a class="dfg-post-nav-all" href="'.$h($url()).'">'.$h($labels[3]).'</a></nav>';
}
/** Minimal public model for the React navigation; never includes article bodies or private data. */
function dfg_blog_navigation_runtime(string $slug,array $catalogue,array $editions,string $lang='it'): string {
    $dates=[];foreach($catalogue as $key=>$row)$dates[(string)$key]=['publishDate'=>(string)($row['publishDate']??'')];
    $titles=[];foreach($editions as $key=>$row)if(is_array($row)&&is_string($row['title']??null))$titles[(string)$key]=['title'=>$row['title']];
    $json=json_encode(['slug'=>$slug,'catalogue'=>$dates,'editions'=>$titles,'lang'=>$lang],JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
    return '<script type="application/json" id="df-blog-nav-model">'.$json.'</script>'.df_shared_script_tag('blog-navigation-r17');
}
// Localized editions are explicitly curated, never automatic template-only translations.
$requestedLang=is_string($_GET['lang']??null)?strtolower(trim($_GET['lang'])):'';
if ($requestedLang==='' && is_string($_GET['ui_lang']??null)) {
    $portalRequested = strtolower(trim($_GET['ui_lang']));
    if (in_array($portalRequested,['en','de','es','fr'],true)) $requestedLang=$portalRequested;
    elseif (in_array($portalRequested,['nl','pl'],true)) $requestedLang='en';
}
// A translated article controls the default portal locale. NL/PL are permitted
// as interface choices; editorial article content falls back explicitly to EN.
if (!isset($_GET['ui_lang'])) $_GET['ui_lang'] = in_array($requestedLang,['en','de','es','fr'],true) ? $requestedLang : 'it';
if(in_array($requestedLang,['en','de','es','fr'],true)) {
    require __DIR__.'/localized.php';
    exit;
}
// Unsupported or explicit Italian language parameters normalize to canonical Italian URLs.
// not create a second, misleading version of the same page.
if (array_key_exists('lang', $_GET)) {
    $params=$_GET; unset($params['lang']);
    $safe=[];
    foreach (['article','category','q','page'] as $key) {
        if (isset($params[$key]) && is_string($params[$key]) && strlen($params[$key]) <= 160) {
            $safe[$key]=$params[$key];
        }
    }
    header('Location: /blog/'.($safe?'?'.http_build_query($safe,'','&',PHP_QUERY_RFC3986):''),true,302);
    exit;
}
$slug=is_string($_GET['article']??null)?trim($_GET['article']):'';
if($slug!==''&&!array_key_exists($slug,$guides)){http_response_code(404);$slug='';$notFound=true;}
$selected=$guides[$slug]??null;
// v4.1.40: real, crawlable pagination. Category/search are server-side and
// still work if JavaScript is disabled. Unfiltered pages are self-canonical.
$categories=['Guide','Risparmio','Prodotti','News'];
$category=is_string($_GET['category']??null)?trim($_GET['category']):'';
if(!in_array($category,$categories,true))$category='';
$term=is_string($_GET['q']??null)?trim($_GET['q']):'';
$letters=preg_split('//u',$term,-1,PREG_SPLIT_NO_EMPTY);
$term=is_array($letters)?implode('',array_slice($letters,0,90)):'';
$pageArg=$_GET['page']??'1';
$pageValid=(is_string($pageArg)||is_int($pageArg))&&preg_match('/^[1-9][0-9]{0,3}$/D',(string)$pageArg);
$page=$pageValid?(int)$pageArg:1;
$allCount=count($guides);
$filtered=[];
foreach(array_reverse($guides,true) as $key=>$guide){
    if($category!==''&&($guide['category']??'')!==$category)continue;
    if($term!==''&&stripos($guide['title'].' '.$guide['summary'].' '.$guide['category'],$term)===false)continue;
    $filtered[$key]=$guide;
}
$totalFiltered=count($filtered);
$pageSize=9;$totalPages=max(1,(int)ceil($totalFiltered/$pageSize));
if(!$selected&&(!$pageValid||$page>$totalPages)){http_response_code(404);$notFound=true;}
$pageItems=array_slice($filtered,($page-1)*$pageSize,$pageSize,true);
function dfg_page_url(int $page,string $category='',string $term=''):string {
    $args=[];
    if($category!=='')$args['category']=$category;
    if($term!=='')$args['q']=$term;
    if($page>1)$args['page']=$page;
    return './'.($args?'?'.http_build_query($args,'','&',PHP_QUERY_RFC3986):'');
}
$base=(string)($config['blog_url'] ?? 'https://dealfinder.altervista.org/blog/');
$canonical=$base.($selected?'?article='.rawurlencode($slug):(!$category&&!$term&&$page>1?'?page='.$page:''));
$privacy='https://www.iubenda.com/privacy-policy/92881949';
$coverSlug=$selected?$slug:'che-cosa-e-asin';
// Prefer a release-versioned social cover for a revised article.
if ($selected) {
    $revisedCover=dfg_versioned_cover_stem((string)($guides[$slug]['image'] ?? ''));
    if ($revisedCover !== null && is_file(dirname(__DIR__).'/search/assets/img/editorial/social/'.$revisedCover.'.webp')) $coverSlug=$revisedCover;
}
if ($selected && !is_file(dirname(__DIR__).'/search/assets/img/editorial/social/'.$coverSlug.'.webp')) {
    $coverSlug=basename((string)parse_url((string)($guides[$slug]['image'] ?? ''), PHP_URL_PATH), '.webp');
    if (preg_match('/-editorial-370[0-9]{2,3}$/D', $coverSlug) === 1 && $revisedCover === null) $coverSlug=$slug;
    if (!is_file(dirname(__DIR__).'/search/assets/img/editorial/social/'.$coverSlug.'.webp')) $coverSlug='che-cosa-e-asin';
}
$coverUrl='https://dealfinder.altervista.org/search/assets/img/editorial/social/'.rawurlencode($coverSlug).'.webp?v='.'4.3.15';
$heading=$selected?$selected['title']:'Guide all’acquisto, tecnologia e risparmio';
if(!$selected&&$page>1)$heading.=' · Pagina '.$page;
$description=$selected?((!empty($selected['seo_description']))?$selected['seo_description']:$selected['summary']):'Approfondimenti indipendenti su acquisti online, tecnologia, risparmio e confronto tra marketplace Amazon, con esempi pratici e verifiche prima dell’ordine.';
if(!$selected && !$category && !$term && $page>1) $description='Pagina '.$page.' di '.$totalPages.' del blog DealFinder: guide pratiche e analisi per confrontare gli acquisti Amazon tra marketplace.';
function guide_h(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
/** Decoration-only SVGs; the textual byline remains fully accessible. */
function dfg_byline_icon(string $kind):string {
    $paths=[
      'author'=>'<circle cx="12" cy="7.5" r="3.5"/><path d="M4 21v-1.2a8 8 0 0 1 16 0V21"/>',
      'date'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>',
      'time'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.3 2"/>',
    ];
    return '<svg class="dfg-byline-icon" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($paths[$kind]??'').'</svg>';
}

/** Render text-only paragraphs, escaped and short for small screens. No user HTML. */
function dfg_editorial_paragraphs(string $body):string {
    $paragraphs=preg_split('/\R{2,}/u',trim($body));
    if(!is_array($paragraphs))return '<p>'.guide_h($body).'</p>';
    $out='';
    foreach($paragraphs as $paragraph){
        $paragraph=trim(preg_replace('/\s+/u',' ',$paragraph)??$paragraph);
        if($paragraph==='')continue;
        $out.='<p>'.guide_h($paragraph).'</p>';
    }
    return $out;
}

/** Editorially approved commerce links: match a real product/category term once per article.
 * Commercial URLs are built only for Amazon.it and only with a valid IT tag.
 * Amazon retail pages are marked as affiliated sources when linked; developer sites aren't stores.
 */
function dfg_affiliate_topics(string $slug):array {
    static $topics=null;
    if ($topics===null) {
        $file=dirname(__DIR__).'/app/modules/search-engine/content/editorial-affiliate-topics.php';
        $topics=is_file($file)?require $file:[];
        if(!is_array($topics))$topics=[];
    }
    return $topics[$slug]??[];
}
function dfg_editorial_highlight(string $paragraph,string $slug):string {
    $phrases=[
     'casa-calda-autunno'=>['grammatura','grado di protezione','costo di consegna'],
     'ssd-archiviazione'=>['compatibilità','backup','temperatura'],
     'recensione-kindle-2024'=>['16 GB','300 ppi','autonomia'],
     'recensione-fire-tv-stick-4k'=>['Wi-Fi 6','4K','memoria'],
     'cuffie-bluetooth-guida'=>['autonomia','codec','comfort'],
     'prezzo-spedizione-totale'=>['spedizione','costo finale'],
     'cambi-bce'=>['tasso BCE','commissioni'],
     'accessori-ricarica'=>['watt','compatibilità','protezione'],
     'cucina-elettrodomestici'=>['capacità utile','dimensioni','pulizia'],
    ];
    foreach(($phrases[$slug]??[]) as $phrase){
        $pos=stripos($paragraph,$phrase);
        if($pos!==false) return guide_h(substr($paragraph,0,$pos)).'<strong>'.guide_h(substr($paragraph,$pos,strlen($phrase))).'</strong>'.guide_h(substr($paragraph,$pos+strlen($phrase)));
    }
    return guide_h($paragraph);
}
/** Never append tags to non-commerce Amazon documentation; reject unapproved hosts. */
function dfg_affiliate_url(string $url,string $tag):string {
    $p=parse_url($url);
    if(!is_array($p)||($p['scheme']??'')!=='https'||($p['host']??'')!=='www.amazon.it')return '';
    parse_str((string)($p['query']??''),$query);
    unset($query['tag']);
    $query['tag']=$tag;
    return 'https://www.amazon.it'.($p['path']??'/').'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
}
function dfg_inline_affiliate(string $slug,string $paragraph,int &$linkedCount):string {
    if($linkedCount>=($GLOBALS['dfg_article_affiliate_cap']??12))return dfg_editorial_highlight($paragraph,$slug);
    $entries=dfg_affiliate_topics($slug);
    if(!$entries)return dfg_editorial_highlight($paragraph,$slug);
    $markets=df_affiliate_market_catalog('blog');
    $tag=trim((string)($markets['IT']['tag']??''));
    if(!preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag))return dfg_editorial_highlight($paragraph,$slug);
    static $used=[];
    // Initialize state per article; every rendered article has just one slug.
    $candidates=[];
    foreach($entries as [$phrase,$target]){
        $phrase=trim((string)$phrase);
        $id=mb_strtolower_safe($phrase);
        if($phrase===''||isset($used[$slug][$id]))continue;
        // Whole words, also Unicode letters: never link 'SSD' inside 'SSDXYZ'
        // or 'lampade' inside a longer word. Prefer longer overlapping phrases.
        $pattern='/(?<![\p{L}\p{N}])'.preg_quote($phrase,'/').'(?![\p{L}\p{N}])/iu';
        if(@preg_match($pattern,$paragraph,$match,PREG_OFFSET_CAPTURE)!==1)continue;
        $url=dfg_affiliate_url((string)$target,$tag);
        if($url==='')continue;
        $candidates[]=['start'=>$match[0][1],'length'=>strlen($match[0][0]),'id'=>$id,'url'=>$url];
    }
    // Left-to-right, longest exact phrase first if expressions overlap.
    usort($candidates,static fn($a,$b)=>($a['start']<=>$b['start'])?:($b['length']<=>$a['length']));
    $html='';$cursor=0;
    foreach($candidates as $candidate){
        if($linkedCount>=($GLOBALS['dfg_article_affiliate_cap']??12))break;
        $start=$candidate['start'];$length=$candidate['length'];
        if($start<$cursor||isset($used[$slug][$candidate['id']]))continue;
        $html.=dfg_editorial_highlight(substr($paragraph,$cursor,$start-$cursor),$slug);
        $matched=substr($paragraph,$start,$length);
        $html.='<a class="dfg-inline-affiliate" href="'.guide_h($candidate['url']).'" target="_blank" rel="sponsored nofollow noopener noreferrer" title="Su Amazon.it · collegamento affiliato" aria-label="'.guide_h($matched).' su Amazon.it">'.guide_h($matched).'<svg viewBox="0 0 24 24" width="12" height="12" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M20 14v6H4V4h6"/></svg></a>';
        $cursor=$start+$length;
        $used[$slug][$candidate['id']]=true;$linkedCount++;
    }
    return $html.dfg_editorial_highlight(substr($paragraph,$cursor),$slug);
}
function mb_strtolower_safe(string $value):string {return strtolower($value);}
/** A retail Amazon.it citation is an affiliate Special Link at the moment of click.
 * Do not tag Amazon developer/help/press sites, other hosts, or unapproved locales.
 * No redirects, click handlers, URL masking or fabricated partner IDs. */
function dfg_source_is_amazon_it(string $url):bool {
    $parts=parse_url($url);
    if(!is_array($parts)||strtolower((string)($parts['scheme']??''))!=='https')return false;
    $host=strtolower((string)($parts['host']??''));
    return in_array($host,['amazon.it','www.amazon.it'],true)&&!isset($parts['user'])&&!isset($parts['pass'])&&!isset($parts['port']);
}
function dfg_source_url(string $url):string {
    if(!dfg_source_is_amazon_it($url))return $url;
    $markets=df_affiliate_market_catalog('blog');
    $tag=trim((string)($markets['IT']['tag']??''));
    $validTag=(bool)preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag);
    $parts=parse_url($url);
    parse_str((string)($parts['query']??''),$query);
    // Preserve all non-tracking search/product parameters and valid fragments.
    unset($query['tag']);
    if ($validTag) $query['tag']=$tag;
    $host=strtolower((string)$parts['host']);
    $queryString=http_build_query($query,'','&',PHP_QUERY_RFC3986);
    $result='https://'.$host.($parts['path']??'/').($queryString!==''?'?'.$queryString:'');
    return $result.(isset($parts['fragment'])?'#'.$parts['fragment']:'');
}
function dfg_source_rel(string $url):string {
    if(!dfg_source_is_amazon_it($url))return 'noopener noreferrer';
    $markets=df_affiliate_market_catalog('blog');
    $tag=trim((string)($markets['IT']['tag']??''));
    return preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag)
        ? 'sponsored nofollow noopener noreferrer' : 'noopener noreferrer';
}
/** ASCII-insensitive matching for known literal snippets, with no mbstring dependency. */
function mb_stripos_fallback(string $haystack,string $needle):int|false {return stripos($haystack,$needle);}
function dfg_article_paragraphs(string $body,string $slug,int &$linkedCount):string {
    $paragraphs=preg_split('/\R{2,}/u',trim($body));
    if(!is_array($paragraphs))return '<p>'.guide_h($body).'</p>';
    $output='';
    foreach($paragraphs as $paragraph){
        $paragraph=trim(preg_replace('/\s+/u',' ',$paragraph)??$paragraph);
        if($paragraph==='')continue;
        $output.='<p>'.dfg_inline_affiliate($slug,$paragraph,$linkedCount).'</p>';
    }
    return $output;
}
/** Concise, sourced model comparisons; not a live price comparison. */
function dfg_review_comparison(string $slug):string {
    if($slug==='recensione-kindle-2024'){
        $headers=['Caratteristica','Kindle 2024 base','Kindle Paperwhite 2024'];
        $rows=[['Display','6 pollici, 300 ppi','7 pollici, 300 ppi'],['Luce calda regolabile','No','Sì'],['Autonomia dichiarata','Fino a 6 settimane','Fino a 12 settimane'],['Resistenza all’acqua IPX8','Non dichiarata','Sì']];
        $source='https://www.amazon.it/kindle-2024/dp/B0CP32JG8B';
    }elseif($slug==='recensione-fire-tv-stick-4k'){
        $headers=['Caratteristica','Fire TV Stick 4K (2023)','Fire TV Stick 4K Max (2023)'];
        $rows=[['Risoluzione','Fino a 4K','Fino a 4K'],['Wi-Fi','Wi-Fi 6','Wi-Fi 6E'],['Spazio di archiviazione','8 GB','16 GB'],['Processore dichiarato','Quad-core fino a 1,7 GHz','Quad-core fino a 2,0 GHz']];
        $source='https://developer.amazon.com/docs/device-specs/device-specifications-fire-tv-streaming-media-player.html';
    }else return '';
    $table='<section class="dfg-review-comparison"><h2>Confronto con un modello alternativo</h2><div class="dfg-comparison-scroll"><table><thead><tr>';
    foreach($headers as $h)$table.='<th scope="col">'.guide_h($h).'</th>';
    $table.='</tr></thead><tbody>';
    foreach($rows as $row){$table.='<tr>';foreach($row as $i=>$value)$table.='<'.($i===0?'th scope="row"':'td').'>'.guide_h($value).'</'.($i===0?'th':'td').'>';$table.='</tr>';}
    return $table.'</tbody>'.dfg_comparison_action_row($slug).'</table></div><p class="dfg-comparison-source">Specifiche dichiarate per le generazioni indicate, non prezzi correnti. <a href="'.guide_h(dfg_source_url($source)).'" rel="'.dfg_source_rel($source).'" target="_blank">Documentazione del produttore</a>.</p></section>';
}
/** A visually prominent model/category CTA, only for the real Italian partner tag.
 * A CTA is a search unless the exact product identity has been verified. */
function dfg_table_commerce_cta(string $slug,string $label='',bool $compact=false):string {
    $terms=[
       'recensione-kindle-2024'=>[['Kindle 2024','https://www.amazon.it/dp/B0CP32JG8B'],['Kindle Paperwhite 2024','https://www.amazon.it/s?k=Kindle+Paperwhite+2024']],
       'recensione-fire-tv-stick-4k'=>[['Fire TV Stick 4K 2023','https://www.amazon.it/s?k=Fire+TV+Stick+4K+2023'],['Fire TV Stick 4K Max 2023','https://www.amazon.it/s?k=Fire+TV+Stick+4K+Max+2023']],
       'ssd-archiviazione'=>[['SSD','https://www.amazon.it/s?k=ssd+nvme+sata']],
       'cuffie-bluetooth-guida'=>[['Cuffie Bluetooth','https://www.amazon.it/s?k=cuffie+bluetooth']],
       'come-scegliere-ereader'=>[['E-reader','https://www.amazon.it/s?k=e-reader']],
       'friggitrice-aria-compatta-cosa-valutare'=>[['Friggitrici ad aria','https://www.amazon.it/s?k=friggitrice+ad+aria']],
       'nuovo-usato-renewed'=>[['Ricondizionati','https://www.amazon.it/s?k=ricondizionati']],
       'cucina-elettrodomestici'=>[['Piccoli elettrodomestici','https://www.amazon.it/s?k=piccoli+elettrodomestici']],
       'accessori-scrivania'=>[['Accessori scrivania','https://www.amazon.it/s?k=accessori+scrivania']],
       'accessori-ricarica'=>[['Caricatori USB-C','https://www.amazon.it/s?k=caricatori+USB-C']],
       'lettura-digitale'=>[['Lettori digitali','https://www.amazon.it/s?k=lettori+ebook']],
       'nuovi-arrivi-amazon-verifica-modello'=>[['Novità tecnologia','https://www.amazon.it/s?k=novita+tecnologia']],
    ];
    $entries=$terms[$slug]??[];if(!$entries)return '';
    $markets=df_affiliate_market_catalog('blog');
    $tag=trim((string)($markets['IT']['tag']??''));
    if(!preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag))return '';
    $links='';
    foreach($entries as [$name,$target]) {
        $url=dfg_affiliate_url($target,$tag);if($url==='')continue;
        $links.='<a class="dfg-table-cta" href="'.guide_h($url).'" target="_blank" rel="sponsored nofollow noopener" title="Apre Amazon.it · collegamento affiliato" aria-label="'.guide_h($name).': verifica le offerte su Amazon.it, collegamento affiliato">Verifica su Amazon <span aria-hidden="true">↗</span></a>';
        $links.=dfg_model_compare_link($name,$target);
    }
    return $links===''?'':'<div class="dfg-table-ctas" aria-label="Verifica prezzi e modelli">'.$links.'</div>';
}
/** One CTA per compared column, aligned with its corresponding product/type.
 * Search links are deliberately marked as searches: no unverified product ASINs. */
function dfg_comparison_action_row(string $slug):string {
    $destinations=[
        'recensione-kindle-2024'=>[
          ['Kindle 2024','https://www.amazon.it/dp/B0CP32JG8B'],
          ['Kindle Paperwhite 2024','https://www.amazon.it/s?k=Kindle+Paperwhite+2024']],
        'recensione-fire-tv-stick-4k'=>[
          ['Fire TV Stick 4K 2023','https://www.amazon.it/s?k=Fire+TV+Stick+4K+2023'],
          ['Fire TV Stick 4K Max 2023','https://www.amazon.it/s?k=Fire+TV+Stick+4K+Max+2023']],
        'ssd-archiviazione'=>[['SSD SATA','https://www.amazon.it/s?k=SSD+SATA'],['SSD NVMe','https://www.amazon.it/s?k=SSD+NVMe']],
        'cuffie-bluetooth-guida'=>[['Cuffie in-ear','https://www.amazon.it/s?k=cuffie+bluetooth+in+ear'],['Cuffie over-ear','https://www.amazon.it/s?k=cuffie+bluetooth+over+ear']],
        'come-scegliere-ereader'=>[['E-reader 6 pollici','https://www.amazon.it/s?k=e-reader+6+pollici'],['E-reader 7 pollici','https://www.amazon.it/s?k=e-reader+7+pollici']],
        'friggitrice-aria-compatta-cosa-valutare'=>[['Friggitrice compatta','https://www.amazon.it/s?k=friggitrice+aria+compatta'],['Friggitrice capiente','https://www.amazon.it/s?k=friggitrice+aria+grande']],
        'nuovo-usato-renewed'=>[['Prodotti nuovi','https://www.amazon.it/s?k=prodotto+nuovo'],['Prodotti ricondizionati','https://www.amazon.it/s?k=amazon+renewed']],
        'cucina-elettrodomestici'=>[['Piccoli elettrodomestici compatti','https://www.amazon.it/s?k=elettrodomestici+cucina+compatti'],['Elettrodomestici capienti','https://www.amazon.it/s?k=elettrodomestici+cucina+grandi']],
        'accessori-scrivania'=>[['Supporti fissi','https://www.amazon.it/s?k=supporto+scrivania+fisso'],['Supporti regolabili','https://www.amazon.it/s?k=supporto+scrivania+regolabile']],
        'accessori-ricarica'=>[['Caricatori USB-A','https://www.amazon.it/s?k=caricatore+USB+A'],['Caricatori USB-C PD','https://www.amazon.it/s?k=caricatore+USB+C+Power+Delivery']],
        'lettura-digitale'=>[['Tablet per leggere','https://www.amazon.it/s?k=tablet+per+lettura'],['E-reader E-Ink','https://www.amazon.it/s?k=e-reader+e+ink']],
        'nuovi-arrivi-amazon-verifica-modello'=>[['Modelli precedenti','https://www.amazon.it/s?k=dispositivi+elettronici'],['Nuovi modelli','https://www.amazon.it/s?k=nuovi+dispositivi+elettronici']],
    ];
    if(!isset($destinations[$slug]))return '';
    $markets=df_affiliate_market_catalog('blog');
    $tag=trim((string)($markets['IT']['tag']??''));
    if(!preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag))return '';
    $row='<tfoot><tr class="dfg-comparison-actions"><th scope="row">Verifica offerte</th>';
    foreach($destinations[$slug] as [$name,$target]) {
        $url=dfg_affiliate_url($target,$tag);
        if($url==='')return '';
        $row.='<td><a class="dfg-table-cta" href="'.guide_h($url).'" target="_blank" rel="sponsored nofollow noopener noreferrer" title="Su Amazon.it · collegamento affiliato" aria-label="'.guide_h($name).': verifica su Amazon.it">Vedi su Amazon <span aria-hidden="true">↗</span></a>'.dfg_model_compare_link($name,$target).'</td>';
    }
    return $row.'</tr></tfoot>';
}
/** Open a fresh DealFinder comparison: exact ASIN only when explicitly
 * documented for this model; all other links are labelled keyword searches.
 * Never imply an unverified marketplace price or model equivalence.
 */
function dfg_model_compare_link(string $name,string $target,string $cssClass='dfg-table-cta'):string {
    $parts=parse_url($target);
    $host=strtolower((string)($parts['host']??''));
    $asin='';
    if(in_array($host,['www.amazon.it','amazon.it'],true)
        && preg_match('~/dp/([A-Z0-9]{10})(?:[/?#]|$)~i',(string)($parts['path']??''),$m)){
        $asin=strtoupper($m[1]);
    }
    $query=$asin!==''?$asin:$name;
    if(trim($query)==='')return '';
    $url='../compare/?'.http_build_query(['q'=>$query,'market'=>'IT'], '', '&',PHP_QUERY_RFC3986);
    $label=$asin!==''?'Confronta ASIN':'Cerca nel comparatore';
    return '<a class="'.guide_h($cssClass).' dfg-internal-compare" href="'.guide_h($url).'" aria-label="'.guide_h($name).': '.guide_h($label).' su DealFinder">'.guide_h($label).' <span aria-hidden="true">↗</span></a>';
}
/** A product review editorial verdict based on documented differences, not hands-on tests. */
function dfg_review_verdict(string $slug):string {
    $reviews=[
      'recensione-kindle-2024'=>[
        ['Schermo E-Ink da 6 pollici a 300 ppi per leggere testi nitidi','16 GB e ricarica USB-C','Peso dichiarato di 158 g, adatto alla portabilità'],
        ['Luce calda regolabile non prevista sul modello base','Schermo meno ampio del Paperwhite','Resistenza all’acqua IPX8 non dichiarata per il modello base'],
        'Il Kindle base è una scelta sensata per chi privilegia leggerezza e lettura di romanzi. Se desideri uno schermo più grande, luce calda regolabile o resistenza all’acqua dichiarata, valuta il Paperwhite della generazione corrispondente. Controlla sempre variante, pubblicità e prezzo finale prima di acquistare.'
      ],
      'recensione-fire-tv-stick-4k'=>[
        ['Riproduzione fino a 4K, secondo contenuto e televisore','Supporto Wi-Fi 6 e principali standard HDR dichiarati','Formato compatto per una porta HDMI'],
        ['Richiede TV, rete e servizi compatibili per sfruttare tutte le funzioni','8 GB di archiviazione dichiarati, meno del modello Max','Non supporta Wi-Fi 6E come il 4K Max (2023)'],
        'La Fire TV Stick 4K di seconda generazione è appropriata per una TV 4K compatibile e una rete Wi-Fi 6. Il modello Max 2023 può offrire più margine su memoria e connettività. Prima dell’acquisto verifica generazione, servizi, alimentazione e formati audio/video del televisore.'
      ]
    ];
    // Documented product analyses share the approved Pro/Contro/Verdetto layout.
    $reviews=array_replace($reviews,require dirname(__DIR__).'/app/modules/search-engine/content/review-verdicts-425.php');
    if(!isset($reviews[$slug]))return '';
    [$pros,$cons,$verdict]=$reviews[$slug];
    $check='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m5 12 4.3 4.3L19 6.6"/></svg>';
    $cross='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m6.5 6.5 11 11m0-11-11 11"/></svg>';
    $thumb='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M7 10v11H3V10h4ZM7 11l5-8c.6-1 2-1 2 1v5h5.2c1.4 0 2.3 1.3 2 2.6l-1.7 7.4c-.3 1.2-1.1 2-2.4 2H7"/></svg>';
    $html='<section class="dfg-procon-verdict" aria-label="Valutazione del prodotto: pro, contro e verdetto"><div class="dfg-assessment-grid">';
    $html.='<div class="dfg-assessment-procon" aria-label="Pro e contro"><h3>Pro e contro</h3><div class="dfg-procon-grid">';
    foreach([['Pro',$pros,'pros',$check],['Contro',$cons,'cons',$cross]] as [$title,$items,$type,$icon]){
        $html.='<div class="dfg-procon-card dfg-'.$type.'"><h4><span class="dfg-assessment-icon" aria-hidden="true">'.$icon.'</span>'.guide_h($title).'</h4><ul>';
        foreach($items as $item)$html.='<li><span class="dfg-list-symbol" aria-hidden="true">'.$icon.'</span><span>'.guide_h($item).'</span></li>';
        $html.='</ul></div>';
    }
    $html.='</div></div>';
    return $html.'<aside class="dfg-verdict-card" aria-label="Il nostro verdetto"><h3><span class="dfg-assessment-icon dfg-verdict-icon" aria-hidden="true">'.$thumb.'</span>Il nostro verdetto</h3><p>'.guide_h($verdict).'</p></aside></div></section>';
}
/** Category-selection matrix rather than fabricated specifications for an exact model. */
function dfg_category_comparison(string $slug):string {
  $matrix=[
   'ssd-archiviazione'=>[['Caratteristica','SSD SATA','SSD NVMe'],['Connessione','SATA, 2,5 pollici o M.2 SATA','PCIe, spesso M.2'],['Prestazione dichiarata','Fino a circa 550 MB/s in lettura sequenziale per SATA III','Dipende da PCIe, controller, modello e raffreddamento'],['Prima di comprare','Verificare porta e alloggiamento disponibili','Verificare supporto NVMe e dimensione M.2']],
   'cuffie-bluetooth-guida'=>[['Criterio','In-ear','Over-ear'],['Ingombro','Molto compatte','Maggiore spazio necessario'],['Isolamento','Dipende dalla tenuta dei gommini e da ANC','Dipende dai padiglioni e da ANC'],['Da controllare','Vestibilità e ricambi gommini','Peso, pressione e dimensioni padiglioni']],
   'come-scegliere-ereader'=>[['Criterio','Lettore compatto (circa 6″)','Lettore grande (7″ o più)'],['Portabilità','Più facile da trasportare','Più spazio per la pagina'],['Uso frequente','Romanzi e lettura fuori casa','PDF, manga o annotazioni se supportate'],['Da verificare','Formati, illuminazione, ecosistema','Peso, dimensioni e formati']],
   'friggitrice-aria-compatta-cosa-valutare'=>[['Criterio','Cestello piccolo','Cestello più grande'],['Ingombro','Generalmente minore','Generalmente maggiore'],['Porzioni','Adeguate a preparazioni limitate','Potenzialmente più spazio per porzioni multiple'],['Da verificare','Superficie utile e pulizia','Dimensioni esterne, ventilazione e accessori']],
   'nuovo-usato-renewed'=>[['Criterio','Nuovo','Usato / ricondizionato'],['Condizioni','Prodotto nuovo secondo la scheda','Grado estetico e stato funzionale dichiarati'],['Accessori','Controllare il contenuto della confezione','Verificare inclusioni e sostituzioni'],['Prima di ordinare','Garanzia, venditore, reso','Programma applicabile, batteria, garanzia, reso']],
   'cucina-elettrodomestici'=>[['Criterio','Compatto','Capiente'],['Spazio necessario','Meno spazio sul piano','Maggiori ingombri'],['Preparazione','Piccole quantità','Più porzioni, secondo la capacità utile'],['Da controllare','Alimentazione e pulizia','Ventilazione, accessori, ricambi']],
   'accessori-scrivania'=>[['Criterio','Accessorio fisso','Accessorio regolabile'],['Uso','Postazione stabile','Più opzioni ergonomiche'],['Compatibilità','Misure e montaggio','Portata e gradi di regolazione'],['Da verificare','Ingombro reale','Stabilità e materiali']],
   'accessori-ricarica'=>[['Criterio','USB-A / ricarica tradizionale','USB-C Power Delivery'],['Potenza','Dipende da porta e alimentatore','Dipende dai profili supportati'],['Cavo','Connettori e corrente ammessa','Cavo compatibile con potenza e protocollo'],['Da verificare','Specifiche dei dispositivi','Watt, tensione e certificazioni']],
   'lettura-digitale'=>[['Criterio','Smartphone / tablet','E-reader e-ink'],['Schermo','LCD/OLED retroilluminato','E-ink con luce frontale nei modelli che la prevedono'],['Versatilità','Molte applicazioni','Focalizzato sulla lettura'],['Da verificare','Riflessi e distrazioni','Formati, servizi disponibili, illuminazione']],
   'nuovi-arrivi-amazon-verifica-modello'=>[['Criterio','Modello già noto','Nuova generazione'],['Vantaggio','Schede e recensioni disponibili','Possibili funzioni aggiornate'],['Rischio','Specifiche talvolta obsolete','Prezzo e disponibilità iniziale variabili'],['Da verificare','Codice modello esatto','Novità concrete e compatibilità']],
  ];
  if(!isset($matrix[$slug]))return '';
  $rows=$matrix[$slug];
  $out='<section class="dfg-review-comparison dfg-category-comparison"><h2>Confronto rapido: cosa cambia nella scelta</h2><div class="dfg-comparison-scroll"><table><thead><tr>';
  foreach(array_shift($rows) as $header)$out.='<th scope="col">'.guide_h($header).'</th>';
  $out.='</tr></thead><tbody>';
  foreach($rows as $row){$out.='<tr>';foreach($row as $i=>$cell)$out.='<'.($i===0?'th scope="row"':'td').'>'.guide_h($cell).'</'.($i===0?'th':'td').'>';$out.='</tr>';}
  return $out.'</tbody>'.dfg_comparison_action_row($slug).'</table></div><p class="dfg-comparison-source">Confronto orientativo tra tipologie: caratteristiche e compatibilità effettive vanno controllate sulla scheda del modello.</p></section>';
}
/** Model-level comparison for source-based buyer's guides. All buy links are Amazon.it searches,
 * not unverified direct product ASINs, prices or invented ratings. */
function dfg_buyers_guide_comparison(?array $article,int &$linkedCount):string {
    if(!$article || !isset($article['comparisons']) || !is_array($article['comparisons']))return '';
    $products=$article['comparisons'];if(count($products)<2||count($products)>4)return '';
    $out='<section class="dfg-review-comparison dfg-buyers-comparison" aria-label="Modelli a confronto"><h2>Modelli a confronto</h2><div class="dfg-comparison-scroll"><table><thead><tr><th scope="col">Criterio</th>';
    foreach($products as $p)$out.='<th scope="col">'.guide_h((string)($p['name']??'')).'</th>';
    $out.='</tr></thead><tbody>';
    foreach(['range'=>'Tecnologia / dato chiave','runtime'=>'Autonomia dichiarata','feature'=>'Dotazione o funzione','for'=>'Quando considerarlo'] as $key=>$title){
      $out.='<tr><th scope="row">'.guide_h($title).'</th>';
      foreach($products as $p)$out.='<td>'.guide_h((string)($p[$key]??'Da verificare')).'</td>';
      $out.='</tr>';
    }
    $out.='</tbody>';
    $marketplaces=df_affiliate_market_catalog('blog');
    $tag=trim((string)($marketplaces['IT']['tag']??''));
    if(preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag) && $linkedCount+count($products)<=12){
        $foot='<tfoot><tr class="dfg-comparison-actions"><th scope="row">Verifica la variante</th>';
        foreach($products as $p){
            $query=(string)($p['query']??'');
            $url=dfg_affiliate_url('https://www.amazon.it/s?k='.rawurlencode($query),$tag);
            if($query===''||$url===''){$foot='';break;}
            $foot.='<td><a class="dfg-table-cta" href="'.guide_h($url).'" target="_blank" rel="sponsored nofollow noopener noreferrer" aria-label="'.guide_h($p['name']).': cerca su Amazon.it (affiliato)">Cerca su Amazon <span aria-hidden="true">↗</span></a>'.dfg_model_compare_link((string)$p['name'],'https://www.amazon.it/s?k='.rawurlencode($query)).'</td>';
        }
        if($foot!==''){$out.=$foot.'</tr></tfoot>';$linkedCount+=count($products);}
    }
    return $out.'</table></div><p class="dfg-comparison-source">Dati e caratteristiche tratti dalle fonti citate, riferiti ai modelli indicati. Le ricerche Amazon non verificano prezzi o disponibilità in tempo reale.</p></section>';
}
/** Contextual reading within the article, never machine-generated keyword stuffing. */
function guide_context_links(string $slug,array $guides,array $relations):string {
    $links=$relations[$slug]??[];$rows='';
    foreach($links as $target){
        if(!isset($guides[$target])||$target===$slug)continue;
        $rows.='<li><a href="?article='.rawurlencode($target).'">'.guide_h($guides[$target]['title']).'</a></li>';
    }
    return $rows!==''?'<aside class="dfg-link-context" aria-label="Approfondimenti correlati"><h2>Per approfondire</h2><ul>'.$rows.'</ul></aside>':'';
}
/** A contextual Amazon.it Special Link only if a known IT partner tag exists.
 *  Link is never created for a pending foreign marketplace or guessed ASIN. */
function guide_affiliate_context(string $slug):string {
    $terms=[
        'cuffie-bluetooth-guida'=>['cuffie Bluetooth','cuffie bluetooth'],
        'ssd-archiviazione'=>['SSD per PC','ssd interno'],
        'come-scegliere-ereader'=>['e-reader','lettore ebook'],
        'black-friday-offerte'=>['prodotti da confrontare','accessori elettronica'],
        'recensione-kindle-2024'=>['Kindle 2024 (16 GB senza pubblicità)','B0CP32JG8B'],
        'recensione-fire-tv-stick-4k'=>['Fire TV Stick 4K di seconda generazione','Fire TV Stick 4K seconda generazione'],
    ];
    if(!isset($terms[$slug]))return '';
    $markets=df_affiliate_market_catalog('blog');
    $tag=trim((string)($markets['IT']['tag']??''));
    if(!preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D',$tag))return '';
    [$label,$query]=$terms[$slug];
    // Exact ASIN when verified; otherwise a clearly labelled search, never a fake product listing.
    $link=preg_match('/^[A-Z0-9]{10}$/D',$query)
        ?'https://www.amazon.it/dp/'.rawurlencode($query).'?tag='.rawurlencode($tag)
        :'https://www.amazon.it/s?k='.rawurlencode($query).'&tag='.rawurlencode($tag);
    return '<aside class="dfg-link-context dfg-affiliate" aria-label="Collegamento commerciale">'.
       '<h2>Esplora la categoria</h2><p>Puoi <a href="'.guide_h($link).'" rel="sponsored nofollow noopener" target="_blank">cercare '.guide_h($label).' su Amazon.it</a> e verificare direttamente caratteristiche, disponibilità e condizioni dell’offerta.</p>'.
       '<span class="dfg-affiliate-inline-note"><strong>Link affiliato:</strong> DealFinder potrebbe ricevere una commissione per acquisti idonei, senza costi aggiuntivi per te. Non stiamo indicando un prezzo o un prodotto verificato.</span></aside>';
}
/** Search only, not a guaranteed live offer: the user validates before purchase. */
function dfg_quick_check(string $slug,array $article):string {
    require_once dirname(__DIR__).'/app/config/Config.php';
    $config = DF_ConfigRegistry::load('search');
    $searchPath = guide_h((string)($config['search_path'] ?? '/search/'));
    // The search widget is available to every published article. Placement is
    // decided by the article template, with exactly one rendered instance.
    $prefill=['recensione-kindle-2024'=>'Kindle 2024 16 GB','recensione-fire-tv-stick-4k'=>'Fire TV Stick 4K',
              'cuffie-bluetooth-guida'=>'cuffie Bluetooth','ssd-archiviazione'=>'SSD NVMe',
              'friggitrice-aria-compatta-cosa-valutare'=>'friggitrice ad aria compatta',
              'come-scegliere-ereader'=>'e-reader','accessori-ricarica'=>'caricatore USB-C',
              'lettura-digitale'=>'lettore e-book'];
    $initial=isset($prefill[$slug])?' value="'.guide_h($prefill[$slug]).'"':'';
    // Native input suggestions: no extra requests, no guessed ASIN or product availability.
    $options=[$prefill[$slug]??'Kindle 2024 16 GB','SSD NVMe 1 TB','cuffie Bluetooth','Fire TV Stick 4K'];
    $datalist='<datalist id="dfgQuickSuggestions">';
    foreach(array_unique($options) as $label)$datalist.='<option value="'.guide_h($label).'">';
    $datalist.='</datalist>';
    return '<aside class="dfg-quick-check" aria-labelledby="dfgQuickTitle">'
      .'<div class="dfg-quick-heading"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>'
      .'<h2 id="dfgQuickTitle">Verifica il prodotto con DealFinder</h2></div>'
      .'<p>Inserisci nome o ASIN: confronta le offerte disponibili e verifica il totale prima di acquistare.</p>'
      .'<form action="'.$searchPath.'" method="get" role="search" class="dfg-quick-form">'
      .'<label class="visually-hidden" for="dfgQuickQuery">Nome prodotto o ASIN</label>'
      .'<input id="dfgQuickQuery" type="search" name="q" maxlength="160" required autocomplete="off" placeholder="Nome del modello o ASIN" list="dfgQuickSuggestions"'.$initial.'>'.$datalist
      .'<input type="hidden" name="lang" value="it">'
      .'<button type="submit">Apri ricerca <span aria-hidden="true">→</span></button></form>'
      .'<p class="dfg-quick-note">Verifica il prezzo e le specifiche tecniche su Amazon.</p></aside>';
}
function dfg_category_icon(string $category):string {
    $p=[
       'Guide'=>'<path d="M4 5.5C6 4 9 4 12 6v13c-3-2-6-2-8-1z"/><path d="M12 6c3-2 6-2 8-.5V18c-2-1-5-1-8 1z"/>',
       'News'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h6m-6 4h11m-11 4h11M16 8h2"/>',
       'Prodotti'=>'<path d="m12 2 9 5-9 5-9-5zM3 7v10l9 5 9-5V7M12 12v10"/>',
       'Risparmio'=>'<path d="M3 8V5h18v4l-9 11z"/><circle cx="9" cy="8" r="1.2"/><path d="m15 11-5 5"/>',
    ][$category]??'';
    return '<svg class="dfg-cat-icon" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$p.'</svg>';
}
/** Decorative SVGs: technical labels remain present as real text. */
function dfg_feature_icon(string $kind):string {
    $paths=[
      'screen'=>'<rect x="4" y="5" width="16" height="13" rx="2"/><path d="M8 21h8m-4-3v3"/>',
      'storage'=>'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M7 15h.01M11 15h6"/>',
      'weight'=>'<path d="M7 7h10l3 14H4L7 7Z"/><circle cx="12" cy="7" r="3"/>',
      'charging'=>'<path d="m13 2-8 11h6l-1 9 9-12h-6V2Z"/>',
      'battery'=>'<rect x="2" y="7" width="19" height="10" rx="2"/><path d="M23 10v4M6 12h11"/>',
      'chip'=>'<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4m6-4v4M9 18v4m6-4v4M2 9h4m-4 6h4m12-6h4m-4 6h4"/>',
      'wifi'=>'<path d="M2 8a16 16 0 0 1 20 0M5 12a11 11 0 0 1 14 0M9 16a5 5 0 0 1 6 0"/><circle cx="12" cy="20" r="1"/>',
      'format'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h4"/>'
    ];
    return '<span class="dfg-feature-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($paths[$kind]??$paths['format']).'</svg></span>';
}
/** Category buyer's guides have selection criteria, not fabricated specs of an unnamed model. */
function dfg_product_guide_facts(string $slug):string {
    $guides=[
      'nuovo-usato-renewed'=>['Condizione'=>'Nuovo, usato o ricondizionato','Batteria'=>'Stato dichiarato, quando rilevante','Dotazione'=>'Accessori e componenti inclusi','Garanzia'=>'Condizioni dell’offerta'],
      'cuffie-bluetooth-guida'=>['Formato'=>'In-ear, on-ear oppure over-ear','Connessione'=>'Bluetooth e multipoint, se previsti','Audio'=>'Codec e ANC dichiarati','Autonomia'=>'Durata dichiarata e ricarica'],
      'ssd-archiviazione'=>['Interfaccia'=>'SATA o NVMe, secondo modello','Formato'=>'M.2, 2,5 pollici oppure esterno','Capacità'=>'Spazio effettivamente richiesto','Prestazioni'=>'Velocità dichiarate e requisiti'],
      'come-scegliere-ereader'=>['Schermo'=>'E-Ink o altra tecnologia','Formato'=>'Dimensione e densità dello schermo','Luce'=>'Illuminazione frontale, se prevista','Compatibilità'=>'Formati dei libri e servizio'],
      'friggitrice-aria-compatta-cosa-valutare'=>['Ingombro'=>'Dimensioni e spazi di ventilazione','Capacità'=>'Volume e superficie utile','Consumi'=>'Potenza nominale dichiarata','Pulizia'=>'Cestello, rivestimenti e ricambi'],
      'nuovi-arrivi-amazon-verifica-modello'=>['Identificazione'=>'Codice modello e generazione','Confezione'=>'Versione e accessori inclusi','Compatibilità'=>'Requisiti del dispositivo','Disponibilità'=>'Data e Paese di vendita'],
      'cucina-elettrodomestici'=>['Dimensioni'=>'Ingombro e ventilazione','Capacità'=>'Volume o quantità utilizzabile','Dotazione'=>'Accessori e programmi dichiarati','Manutenzione'=>'Pulizia e ricambi'],
      'accessori-scrivania'=>['Ingombro'=>'Misure e profondità della scrivania','Ergonomia'=>'Regolazioni e stabilità','Connettività'=>'Porte e protocolli compatibili','Materiali'=>'Facilità di pulizia e durata'],
      'accessori-ricarica'=>['Ricarica'=>'USB Power Delivery e PPS, se previsti','Potenza'=>'Watt per porta e totale','Energia'=>'Wh dichiarati per power bank','Dotazione'=>'Cavi, adattatori e protezioni'],
      'lettura-digitale'=>['Schermo'=>'E-Ink o LCD/OLED','Formato'=>'Formati supportati e protezioni','Ecosistema'=>'Compatibilità dei libri','Autonomia'=>'Durata e connettività dichiarate'],
    ];
    if(!isset($guides[$slug]))return '';
    $icons=['Ingombro'=>'screen','Dimensioni'=>'screen','Capacità'=>'storage','Formato'=>'screen','Schermo'=>'screen','Potenza'=>'charging','Consumi'=>'charging','Energia'=>'battery','Autonomia'=>'battery','Ricarica'=>'charging','Connettività'=>'wifi'];
    $body='';
    foreach($guides[$slug] as $term=>$value){
       $body.='<div><dt>'.dfg_feature_icon($icons[$term]??'format').guide_h($term).'</dt><dd>'.guide_h($value).'</dd></div>';
    }
    return '<aside class="dfg-product-facts dfg-selection-facts" aria-label="Specifiche essenziali da verificare"><h2>Specifiche essenziali da verificare</h2><dl>'.$body.'</dl></aside>';
}
function guide_card(string $key,array $item,bool $compact=false):string {
    $href='?article='.rawurlencode($key);
    $image=guide_h($item['image']);
    return '<a class="dfg-card" data-category="'.guide_h($item['category']).'" href="'.guide_h($href).'">'.
        '<div class="dfg-card-photo"><img src="'.$image.'" alt="" loading="lazy" decoding="async"'.dfg_cover_dimensions($item['image'],640,420).dfg_responsive_cover_attrs($item['image'],false,true).'></div>'.
        '<div class="dfg-card-copy"><span class="dfg-category">'.dfg_category_icon($item['category']).guide_h($item['category']).'</span><h3>'.guide_h($item['title']).'</h3>'.
        '<p>'.guide_h($item['summary']).'</p><span class="dfg-read">Leggi l’articolo <span aria-hidden="true">↗</span></span></div></a>';
}
require_once dirname(__DIR__).'/app/seo/SeoMetadataOverrides.php';
$baseSeoTitle=($selected&&!empty($selected['seo_title'])?$selected['seo_title']:$heading).' · DealFinder Tool';
$meta=['title'=>$baseSeoTitle,'description'=>$description];
if(empty($notFound)&&($selected||($category===''&&$term==='')))$meta=DF_SeoMetadataOverrides::apply($canonical,$baseSeoTitle,$description);
$seoSocialTitle=$meta['title']!==$baseSeoTitle?$meta['title']:$heading;
header('Content-Type: text/html; charset=utf-8');
header('Content-Language: it');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Il modulo contatti contiene un token CSRF di sessione anche negli articoli.
df_private_response();
?><!doctype html>
<html lang="it"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<?php if($selected && isset($blogTranslations['en'][$slug],$blogTranslations['de'][$slug],$blogTranslations['es'][$slug],$blogTranslations['fr'][$slug])): ?><meta name="df-blog-translation" content="available"><?php endif; ?>
<meta name="theme-color" content="#202733"><meta name="description" content="<?=guide_h($meta['description'])?>">
<meta name="robots" content="<?=(!empty($notFound)||(!$selected&&($category!==''||$term!=='')))?'noindex,follow':'index,follow,max-image-preview:large'?>">
<link rel="canonical" href="<?=guide_h($canonical)?>">
<?php
// Emit only hreflang entries that have a real published translation.
$alternateSlug=$selected?'?article='.rawurlencode($slug):'';
$alternateLangs=['it'];
if($selected){
  foreach(['en','de','es','fr'] as $candidate){
    if(isset($blogTranslations[$candidate][$slug])) $alternateLangs[]=$candidate;
  }
}elseif($page===1 && $category==='' && $term==='' && empty($notFound)){
  $alternateLangs=['it','en','de','es','fr'];
}else{
  $alternateLangs=[];
}
foreach($alternateLangs as $aLang):
$alt=$base.$alternateSlug.($aLang==='it'?'':($alternateSlug?'&':'?').'lang='.$aLang); ?>
<link rel="alternate" hreflang="<?=$aLang?>" href="<?=guide_h($alt)?>">
<?php endforeach; ?>
<?php if($alternateLangs):?><link rel="alternate" hreflang="x-default" href="<?=guide_h($base.$alternateSlug)?>"><?php endif;?>
<title><?=guide_h($meta['title'])?></title>
<meta property="og:type" content="<?=$selected?'article':'website'?>"><meta property="og:title" content="<?=guide_h($seoSocialTitle)?>">
<meta property="og:description" content="<?=guide_h($meta['description'])?>"><meta property="og:url" content="<?=guide_h($canonical)?>">
<meta property="og:locale" content="it_IT"><meta property="og:image" content="<?=guide_h($coverUrl)?>"><meta property="og:image:width" content="1280"><meta property="og:image:height" content="720">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?=guide_h($seoSocialTitle)?>"><meta name="twitter:description" content="<?=guide_h($meta['description'])?>"><meta name="twitter:image" content="<?=guide_h($coverUrl)?>">
<link rel="alternate" type="application/rss+xml" title="DealFinder Blog · RSS" href="feed.xml">
<link rel="icon" href="<?=guide_h($assetBase)?>img/brand/favicon-32.png" type="image/png">
<?php if($selected && !empty($selected['image'])): ?><link rel="preload" as="image" href="<?=guide_h($selected['image'])?>"<?=dfg_responsive_cover_attrs($selected['image'],true)?> fetchpriority="high" data-df-article-preload><?php endif; ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800&display=swap">
<?=df_stylesheet_links('blog')?>
<?=df_shared_stylesheet_tag('portal-home-v2')?>
<?=df_shared_stylesheet_tag('portal-mega-v1')?>
<link rel="stylesheet" href="/blog/assets/css/portal-blog-bridge-v1.css?v=<?=guide_h($portalVersion)?>">
<?=df_shared_stylesheet_tag('portal-chrome-parity-v1')?>
<?=df_shared_stylesheet_tag('portal-hero-compact')?>
<?php if($selected): ?>
<script type="application/ld+json"><?=df_json_encode_for_script([
 '@context'=>'https://schema.org','@type'=>'Article','headline'=>$selected['title'],
 'description'=>$selected['summary'],'datePublished'=>$selected['publishDate'],'dateModified'=>$selected['dateModified']??$selected['publishDate'],
 'inLanguage'=>'it','mainEntityOfPage'=>$canonical,'wordCount'=>$selected['wordCount'],
 'author'=>['@type'=>'Organization','name'=>'Redazione DealFinder'],
 'image'=>$coverUrl,
 'publisher'=>['@type'=>'Organization','name'=>'DealFinder','url'=>'https://dealfinder.altervista.org/'],
])?></script>
<?php endif; ?>
<script type="application/ld+json"><?=df_json_encode_for_script([
 '@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
  ['@type'=>'ListItem','position'=>1,'name'=>'Ricerca','item'=>'https://dealfinder.altervista.org/search/'],
  ['@type'=>'ListItem','position'=>2,'name'=>'Blog','item'=>$base],
  ...($selected?[['@type'=>'ListItem','position'=>3,'name'=>$selected['title'],'item'=>$canonical]]:[]),
 ],
])?></script>
<?=df_tracking_head('it', '../')?>
</head><body class="df-portal df-blog-portal">
<?php df_portal_render_header_shared($portalPage, $portalMarket, $portalMarkets, 'blog', $portalCategories); ?>
<main id="mainContent" tabindex="-1" class="dfg-wrap">
<?php ob_start(); ?><nav class="dfg-breadcrumb" aria-label="Percorso"><a href="../">DealFinder</a><span aria-hidden="true">›</span><?php if($selected):?><a href="./">Blog</a><span aria-hidden="true">›</span><span aria-current="page"><?=guide_h($selected['category'])?></span><?php else:?><span aria-current="page">Blog</span><?php endif;?></nav><?php $heroBreadcrumb = (string)ob_get_clean(); ?>
<?php if(!$selected):?>
<?php df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--blog', 'type' => 'blog', 'slug' => 'blog-archive-' . strtolower($category ?: 'all') . '-' . ($term !== '' ? substr(md5($term),0,8) : 'all') . '-p' . $page, 'kicker' => 'BLOG · DEALFINDER', 'title' => !empty($notFound) ? 'Pagina non trovata' : $heading, 'description' => 'Guide indipendenti, analisi di prodotti e aggiornamenti Amazon. Informazioni pratiche per scegliere e confrontare con criterio.', 'id' => 'dfg-title', 'breadcrumb_html' => $heroBreadcrumb]); ?>
<p class="dfg-hero-meta"><?=count($guides)?> articoli · 4 argomenti · Italiano · <a class="dfg-rss-link" href="feed.xml" type="application/rss+xml">Feed RSS ↗</a></p>
<?php if($page===1 && $category==='' && $term==='' && empty($notFound)): ?>
<section class="dfg-pillar" aria-labelledby="dfgPillarTitle"><div class="dfg-pillar-head"><span class="dfg-eyebrow">PERCORSO CONSIGLIATO</span><h2 id="dfgPillarTitle">Acquistare su Amazon Europa: da dove iniziare</h2><p>Quattro passaggi per trovare il prodotto giusto, capire il costo effettivo e scegliere senza sorprese.</p></div>
<div class="dfg-pillar-grid">
<a href="?article=che-cosa-e-asin"><span class="dfg-pillar-icon dfg-pillar-identify" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h7M7 17h4"/></svg></span><span>01 · Prodotto</span><strong>Identifica ASIN e variante</strong><small>Prima confronta articoli davvero equivalenti.</small></a>
<a href="?article=prezzo-spedizione-totale"><span class="dfg-pillar-icon dfg-pillar-price" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.4a5 5 0 1 0 0 7.2M7 10h8M7 14h8"/></svg></span><span>02 · Prezzo</span><strong>Calcola il totale</strong><small>Valuta spedizione, valute e coupon.</small></a>
<a href="?article=acquisti-extra-ue"><span class="dfg-pillar-icon dfg-pillar-shipping" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M2 7h12v11H2zM14 11h4l4 4v3h-8z"/><circle cx="7" cy="19" r="2"/><circle cx="18" cy="19" r="2"/></svg></span><span>03 · Consegna</span><strong>Controlla costi e condizioni</strong><small>Informati su importazioni e disponibilità.</small></a>
<a href="?article=resi-garanzia"><span class="dfg-pillar-icon dfg-pillar-safety" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2 21 6v6c0 5-4 8.5-9 10-5-1.5-9-5-9-10V6Z"/><path d="m8 12 3 3 5-6"/></svg></span><span>04 · Acquisto</span><strong>Verifica resi e garanzia</strong><small>Considera la tutela oltre al prezzo.</small></a>
</div></section>
<?php endif; ?>
<section aria-label="Elenco degli approfondimenti" class="dfg-list"><div class="dfg-list-head"><h2>Esplora gli articoli</h2><p>Guide per scegliere, confrontare e acquistare con criterio.</p></div>
<div class="dfg-blog-tools"><nav class="dfg-filters" aria-label="Filtra per argomento"><a class="dfg-filter<?=$category===''?' is-active':''?>" href="<?=guide_h(dfg_page_url(1,'',$term))?>"<?=$category===''?' aria-current="page"':''?>>Tutti</a><?php foreach($categories as $cat):?><a class="dfg-filter<?=$category===$cat?' is-active':''?>" href="<?=guide_h(dfg_page_url(1,$cat,$term))?>"<?=$category===$cat?' aria-current="page"':''?>><?=dfg_category_icon($cat)?><?=guide_h($cat)?></a><?php endforeach;?></nav>
<form class="dfg-blog-search" role="search" method="get" action="./"><label for="blogSearch" class="visually-hidden">Cerca nel blog</label><?php if($category!==''):?><input type="hidden" name="category" value="<?=guide_h($category)?>"><?php endif;?><span class="dfg-search-shell"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg><input type="search" name="q" id="blogSearch" placeholder="Cerca articoli…" value="<?=guide_h($term)?>" autocomplete="off" maxlength="90"></span><button class="dfg-search-submit" type="submit">Cerca</button></form></div>
<?php if($newsVisible && $page===1 && $category==='' && $term===''): ?>
<section class="dfg-news-block" aria-labelledby="dfg-news-title"><div class="dfg-news-heading"><h2 id="dfg-news-title">Aggiornamenti Amazon</h2><span>Selezione redazionale</span></div>
<p>Notizie e approfondimenti selezionati per aiutarti a valutare prodotti, servizi e offerte.</p>
<ul><?php foreach($newsVisible as $news): ?><li><span class="dfg-news-date"><?=guide_h($news['label'])?></span> — <a href="<?=guide_h($news['href'])?>"<?=!empty($news['external'])?' target="_blank" rel="noopener noreferrer"':''?>><?=guide_h($news['title'])?></a></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>
<p id="blogCount" class="dfg-blog-count" role="status" aria-live="polite"><?=($totalFiltered===0?'Nessun risultato':$totalFiltered.' '.($totalFiltered===1?'articolo':'articoli')).($totalPages>1?' · Pagina '.$page.' di '.$totalPages:'')?></p>
<div class="dfg-grid" id="blogGrid"><?php foreach($pageItems as $key=>$item)echo guide_card($key,$item); ?></div>
<?php if(!$pageItems):?><p class="dfg-empty" id="blogEmpty">Nessun articolo trovato. <a href="./">Visualizza tutti gli articoli</a>.</p><?php endif;?>
<?php if($totalPages>1):?><nav class="dfg-pagination" aria-label="Pagine degli articoli">
<?php if($page>1):?><a class="dfg-page-step" rel="prev" href="<?=guide_h(dfg_page_url($page-1,$category,$term))?>#blogCount" aria-label="Pagina precedente">← Precedente</a><?php endif;?>
<?php for($n=1;$n<=$totalPages;$n++):?><a class="dfg-page-number<?=$n===$page?' is-current':''?>" href="<?=guide_h(dfg_page_url($n,$category,$term))?>#blogCount"<?=$n===$page?' aria-current="page"':''?>><?=$n?></a><?php endfor;?>
<?php if($page<$totalPages):?><a class="dfg-page-step" rel="next" href="<?=guide_h(dfg_page_url($page+1,$category,$term))?>#blogCount" aria-label="Pagina successiva">Successiva →</a><?php endif;?>
</nav><?php endif;?></section>
<?php else: ?>
<?php df_portal_render_horizontal_hero(['modifier' => 'df-catalog-hero--blog', 'type' => 'blog', 'slug' => 'blog-article-' . $slug, 'kicker' => strtoupper((string)$selected['category']) . ' / BLOG', 'title' => (string)$selected['title'], 'description' => (string)$selected['summary'], 'id' => 'df-blog-article-title', 'image_priority' => 'auto', 'breadcrumb_html' => $heroBreadcrumb]); ?>
<article class="dfg-article"><header class="dfg-article-head dfg-article-head--meta"><div class="dfg-byline"><span><?=dfg_byline_icon('author')?>Redazione DealFinder</span><span><?=dfg_byline_icon('date')?><time datetime="<?=guide_h($selected['publishDate'])?>"><?=guide_h((new DateTimeImmutable($selected['publishDate']))->format('d/m/Y'))?></time></span><span><?=dfg_byline_icon('time')?><?=((int)$selected['minutes'])?> minuti di lettura</span><div class="dfg-share" aria-label="Condivisione"><button type="button" data-native-share data-url="<?=guide_h($canonical)?>" data-title="<?=guide_h($selected['title'])?>" class="dfg-share-native" aria-label="Condividi questo articolo con altre app" title="Condividi"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="18" cy="5" r="2"/><circle cx="6" cy="12" r="2"/><circle cx="18" cy="19" r="2"/><path d="m8 11 8-5M8 13l8 5"/></svg><span>Condividi</span></button><span class="dfg-share-result" role="status" aria-live="polite"></span></div></div></header>
<figure class="dfg-article-hero"><img src="<?=guide_h($selected['image'])?>"<?=dfg_responsive_cover_attrs($selected['image'])?> alt="<?=guide_h($selected['imageAlt'])?>"<?=dfg_cover_dimensions($selected['image'],765,505,true)?> loading="eager" decoding="async" fetchpriority="high"><?php if(!empty($selected['imageCaption'])):?><figcaption><?=guide_h($selected['imageCaption'])?></figcaption><?php endif;?></figure>

<div class="dfg-reading-progress" id="dfgReadingProgress" aria-hidden="true"></div>
<div class="dfg-article-layout"><div class="dfg-article-body">

<?php $linkedCount=0; $GLOBALS['dfg_article_affiliate_cap']=isset($selected['comparisons'])?9:12; ?>
<?php if(!empty($selected['intro'])): ?><div class="dfg-introduction dfg-lead" aria-label="Introduzione"><span class="dfg-lead-label">DA SAPERE PRIMA DI ACQUISTARE</span><?=DF_EditorialMarkup::render($selected['intro'],function($body)use($slug,&$linkedCount){return dfg_article_paragraphs($body,$slug,$linkedCount);})?></div><?php endif;?>
<?php if(in_array($slug,['recensione-kindle-2024','recensione-fire-tv-stick-4k'],true)):
$technical=$slug==='recensione-kindle-2024'
 ? ['Schermo'=>'6 pollici E-Ink, 300 ppi','Memoria'=>'16 GB','Peso dichiarato'=>'158 g','Ricarica'=>'USB-C','Autonomia dichiarata'=>'Fino a 6 settimane, secondo condizioni d’uso']
 : ['Risoluzione massima'=>'4K a 60 fps','Processore'=>'Quad-core fino a 1,7 GHz','Memoria'=>'2 GB RAM, 8 GB archiviazione','Wi-Fi'=>'Wi-Fi 6 dual-band','Formati supportati'=>'Dolby Vision, HDR10+, Dolby Atmos'];
$featureIcons=['Schermo'=>'screen','Memoria'=>'storage','Peso dichiarato'=>'weight','Ricarica'=>'charging','Autonomia dichiarata'=>'battery','Risoluzione massima'=>'screen','Processore'=>'chip','Wi-Fi'=>'wifi','Formati supportati'=>'format'];
$official=$slug==='recensione-kindle-2024'
 ? 'https://www.amazon.it/kindle-2024/dp/B0CP32JG8B'
 : 'https://developer.amazon.com/docs/device-specs/device-specifications-fire-tv-streaming-media-player.html'; ?>
<aside class="dfg-product-facts" aria-labelledby="dfgFactsTitle"><h2 id="dfgFactsTitle">Specifiche essenziali</h2><dl><?php foreach($technical as $term=>$value):?><div><dt><?=dfg_feature_icon($featureIcons[$term]??'format')?><?=guide_h($term)?></dt><dd><?=guide_h($value)?></dd></div><?php endforeach;?></dl><p>Fonte: <a href="<?=guide_h(dfg_source_url($official))?>" target="_blank" rel="<?=guide_h(dfg_source_rel($official))?>">documentazione ufficiale del modello indicato</a>.</p></aside>
<?php endif; ?>
<?=dfg_product_guide_facts($slug)?>
<?php if(!empty($selected['specs']) && is_array($selected['specs'])): ?>
<aside class="dfg-product-facts dfg-selection-facts" aria-label="Specifiche essenziali"><h2>Specifiche essenziali</h2><dl><?php foreach($selected['specs'] as $spec=>$value):?><div><dt><?=guide_h((string)$spec)?></dt><dd><?=guide_h((string)$value)?></dd></div><?php endforeach;?></dl><p>Dati documentali: la disponibilità e le varianti vanno ricontrollate sulla scheda ufficiale.</p></aside>
<?php endif; ?>

<?php
// Keep the original in-article widget only where the editorial layout calls for
// it. In every other article (including articles with fewer than two sections),
// the widget is rendered below the table of contents in the sidebar.
$quickCheckInlineSlugs=[
    'che-cosa-e-asin','prezzo-spedizione-totale','cuffie-bluetooth-guida',
    'ssd-archiviazione','come-scegliere-ereader',
    'friggitrice-aria-compatta-cosa-valutare','accessori-ricarica','lettura-digitale'
];
$quickCheckInline=count($selected['sections'])>=2 && in_array($slug,$quickCheckInlineSlugs,true);
$closingMode=in_array(($selected['closingMode']??''),['checklist','conclusion','both'],true)?$selected['closingMode']:'checklist';
$closingIndex=count($selected['sections'])-1;
$renderChecklist=static function()use($selected):void {
 if(empty($selected['checklist']))return; ?>
<section class="dfg-checklist-block"><h2><?=count($selected['checklist'])===1?'Il controllo prima di confermare':'I '.count($selected['checklist']).' controlli prima di confermare'?></h2><ol class="dfg-checklist"><?php foreach($selected['checklist'] as $step):?><li><?=guide_h($step)?></li><?php endforeach;?></ol></section><?php
};
$renderArticleSection=static function($section,$i)use($slug,&$linkedCount):void { ?><section id="step-<?=$i+1?>"><h2><?=guide_h($section[0])?></h2><?=dfg_section_media($slug,$section[0],$i)?><?=DF_EditorialMarkup::render($section[1],function($text)use($slug,&$linkedCount){return dfg_article_paragraphs($text,$slug,$linkedCount);})?></section><?php };
foreach($selected['sections'] as $i=>$section){
 if($closingMode!=='checklist'&&$i===$closingIndex&&$closingIndex>=2)continue;
 $renderArticleSection($section,$i);
 if($i===1){if($quickCheckInline)echo dfg_quick_check($slug,$selected);echo guide_context_links($slug,$guides,$editorialRelations);}
} ?>


<?=dfg_review_comparison($slug)?><?=dfg_category_comparison($slug)?><?=dfg_buyers_guide_comparison($selected,$linkedCount)?><?=dfg_review_verdict($slug)?>
<?php if($closingMode!=='conclusion')$renderChecklist();if($closingMode!=='checklist'&&$closingIndex>=2)$renderArticleSection($selected['sections'][$closingIndex],$closingIndex); ?>
<?php if(!empty($selected['sources'])): ?><aside class="dfg-sources" aria-label="Fonti del contenuto"><h2>Fonti e approfondimenti</h2><ul><?php foreach($selected['sources'] as $source): ?><li><a href="<?=guide_h(dfg_source_url($source[1]))?>" target="_blank" rel="<?=guide_h(dfg_source_rel($source[1]))?>"><?=guide_h($source[0])?></a></li><?php endforeach; ?></ul></aside>
<?php elseif(!empty($selected['sourceUrl'])): ?><aside class="dfg-sources"><h2>Fonte primaria</h2><p><a href="<?=guide_h(dfg_source_url($selected['sourceUrl']))?>" target="_blank" rel="<?=guide_h(dfg_source_rel($selected['sourceUrl']))?>">Comunicazione originale (<?=guide_h($selected['sourceDate']??'data non indicata')?>)</a></p></aside>
<?php endif; ?>
<footer class="dfg-editorial-footer" aria-label="Nota della redazione"><div class="dfg-editorial-footer-head"><span class="dfg-editorial-info-cell"><svg class="dfg-footer-info" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10h.01"/></svg></span><p class="dfg-affiliate-disclosure">I link verso Amazon.it presenti nell’articolo, comprese le schede citate come fonti, possono contenere un tag affiliato. In qualità di Affiliato Amazon, DealFinder riceve un guadagno dagli acquisti idonei, senza costi aggiuntivi per te.</p><p class="dfg-disclaimer-conditions">Prezzi, disponibilità e condizioni possono cambiare: verifica la variante e l’offerta prima dell’acquisto.</p></div></footer>


</div><div class="dfg-side"><aside class="dfg-toc" aria-label="Indice dell’articolo"><p>Indice</p><ol><?php foreach($selected['sections'] as $i=>$section):?><li><a href="#step-<?=$i+1?>"><?=guide_h($section[0])?></a></li><?php endforeach;?></ol></aside><?php if(!$quickCheckInline)echo dfg_quick_check($slug,$selected); ?></div></div>
</article>
<?=dfg_article_navigation($slug,$guides,$guides)?>
<?=dfg_blog_navigation_runtime($slug,$guides,$guides,'it')?>
<section class="dfg-related" aria-label="Altri articoli"><div class="dfg-list-head"><h2>Potrebbe interessarti anche</h2><a href="./">Tutto il blog →</a></div><div class="dfg-grid"><?php $count=0;foreach($guides as $key=>$item){if($key===$slug||$item['category']!==$selected['category'])continue;echo guide_card($key,$item);if(++$count===3)break;}if($count<3)foreach($guides as $key=>$item){if($key===$slug||$item['category']===$selected['category'])continue;echo guide_card($key,$item);if(++$count===3)break;}?></div></section>
<?php endif; ?>
</main>
<?php df_portal_render_footer_shared($portalMarket, $portalVersion); ?>
<?=df_shared_script_tag('nav-scroll')?>
<?=df_shared_script_tag('portal-home-v2')?>
<?=df_shared_script_tag('portal-mega-v1')?>
<?=df_shared_script_tag('contact-hub-exact')?>
<?=df_shared_script_tag('blog-extras')?>

</body></html>
