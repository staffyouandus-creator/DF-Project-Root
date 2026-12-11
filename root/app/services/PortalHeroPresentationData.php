<?php
declare(strict_types=1);

// HERO presentation data only. No HTML, writes or new provider requests.
// Local snapshot readers and editorial media resolver retain their existing policies.
require_once __DIR__.'/PortalPresentationData.php';
require_once __DIR__.'/PortalCollections.php';
require_once __DIR__.'/PortalHeroVisualData.php';

/** Three-day editorial cycle. No network or additional catalog reads. */
function df_portal_hero_guide_variant(DateTimeImmutable $date): string {
    $local=$date->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d');
    $day=intdiv((new DateTimeImmutable($local,new DateTimeZone('UTC')))->getTimestamp(),86400);
    return ['guides','products','kitchen'][$day%3];
}
function df_portal_hero_tools_pair(DateTimeImmutable $date): array {
    $local=$date->setTimezone(new DateTimeZone('Europe/Rome'))->format('Y-m-d');
    $day=intdiv((new DateTimeImmutable($local,new DateTimeZone('UTC')))->getTimestamp(),86400);
    return [[],['beauty','gaming'],['home','technology']][$day%3];
}
function df_portal_hero_banner_picks(array $products,string $market,?int $now=null): array {
    $now=$now??time();$picks=[];
    foreach($products as $p){
        if(!is_array($p)||empty($p['verified'])||!empty($p['preview']))continue;
        $asin=(string)($p['asin']??'');$at=(int)($p['retrieved_at']??0);
        if(!preg_match('/^[A-Z0-9]{10}$/D',$asin)||isset($picks[$asin])||$at<=0||$at>$now||$now-$at>3300
            ||trim((string)($p['title']??''))===''||trim((string)($p['price']??''))===''
            ||!df_portal_offers_valid_url((string)($p['url']??''),$market)||!df_portal_offers_valid_image((string)($p['image']??'')))continue;
        $picks[$asin]=$p;if(count($picks)===3)break;
    }
    return count($picks)===3?array_values($picks):[];
}

/** Read only existing, fresh category/collection snapshots; never refresh or call Amazon. */
function df_portal_hero_sources(string $market): array {
    if(!df_portal_offers_api_enabled($market))return [];
    return DF_PortalSnapshotReader::pass(static function() use($market):array {
        $sources=[];
        foreach(df_portal_amazon_categories('') as $category){$slug=$category['slug'];$sources[]=['kind'=>'categorie','slug'=>$slug,'label'=>$category['label'],'items'=>df_portal_category_read_cache($market,$slug)];}
        foreach(df_portal_collection_groups() as $group)foreach($group['links'] as $link){$slug=$link['slug'];$sources[]=['kind'=>'collezioni','slug'=>$slug,'label'=>$link['label'],'items'=>df_portal_collection_cached($slug,$market)];}
        return $sources;
    });
}
function df_portal_hero_collection_pool(string $market): array {
    return array_merge([], ...array_column(df_portal_hero_sources($market),'items'));
}
/** Only verified positive supplier percentages; retain the price when unavailable. */
function df_portal_hero04_metric(array $pick,string $mode): array {
    if($mode==='none')return ['price'=>'','discount'=>'','text'=>''];
    $pct=$pick['discount_pct']??null;$price=(string)($pick['price']??'');$discount='';
    if(in_array($mode,['discount','both'],true)&&!empty($pick['verified'])&&empty($pick['preview'])&&(is_int($pct)||is_string($pct))&&preg_match('/^[1-9][0-9]?$/D',(string)$pct))$discount='-'.(int)$pct.'%';
    if($mode==='discount'&&$discount!=='')$price='';
    return ['price'=>$price,'discount'=>$discount,'text'=>implode(' · ',array_filter([$discount,$price],static fn($v)=>$v!==''))];
}
/** Use catalog HERO masters; reserve the category artwork already assigned to HERO-02/03.
 * Corresponding collection art is an independent, thematically consistent alternative.
 */
function df_portal_hero04_fallback_image(string $kind,string $slug,string $label): string {
    if($kind==='categorie'){
        $alternate=['bellezza'=>'top-bellezza','gaming'=>'top-videogiochi','moda'=>'top-moda','sport'=>'top-sport','giocattoli'=>'top-giocattoli','informatica'=>'top-informatica'];
        if(isset($alternate[$slug]))return df_portal_hero_visual_src('collection',$alternate[$slug],$label);
    }
    return df_portal_hero_visual_src($kind==='categorie'?'category':'collection',$slug,$label);
}
/** Choose a coherent source; never attach an unrelated category label to mixed products. */
function df_portal_hero04_selection(array $sources,array $rail,string $market,string $lang,string $preferred='__auto__'): array {
    $catalog=DF_Personalization::hero04SourceCatalog($market);
    $cached=[];foreach($sources as $source)$cached[($source['kind']??'').'/'.($source['slug']??'')]=(array)($source['items']??[]);
    $ordered=[];foreach($catalog as $key=>$row)if($key!=='__auto__')$ordered[$key]=$row;
    if($preferred!=='__auto__'&&isset($ordered[$preferred]))$ordered=[$preferred=>$ordered[$preferred]];
    else {$keys=array_keys($ordered);shuffle($keys);$ordered=array_replace(array_fill_keys($keys,[]),$ordered);}
    $excluded=array_column($rail,'asin');$fallback=[];$overlap=[];
    foreach($ordered as $key=>$source){
        $items=$cached[$key]??[];shuffle($items);
        $distinct=array_values(array_filter($items,static fn(array $p):bool=>!in_array($p['asin']??'', $excluded,true)));
        $picks=df_portal_hero_banner_picks($distinct,$market);$all=$picks?:df_portal_hero_banner_picks($items,$market);
        $rawLabel=explode(' · ',$source['label'],2)[1]??$source['label'];
        $result=['title'=>df_portal_catalog_text(df_portal_editorial_t($rawLabel,$lang),$lang),'href'=>'/'.$key.'/?market='.rawurlencode($market),'id'=>'hero04-'.str_replace('/','-',$key),'items'=>$all,'image'=>df_portal_hero04_fallback_image($source['kind'],$source['slug'],$rawLabel)];
        if($picks)return $result;
        if($all&&!$overlap)$overlap=$result;
        if(!$fallback)$fallback=$result;
    }
    return $overlap?:$fallback;
}
function df_portal_hero_random_picks(array $pool,array $fallback,array $rail,string $market): array {
    // Randomize distinct ASINs, not raw rows (an ASIN may occur in multiple snapshots).
    $unique=[];foreach($pool as $p){if(!is_array($p))continue;$id=(string)($p['asin']??'');
        if(!isset($unique[$id])||(int)($p['retrieved_at']??0)>(int)($unique[$id]['retrieved_at']??0))$unique[$id]=$p;
    }
    $pool=array_values($unique);shuffle($pool);
    $exclude=array_column($rail,'asin');
    $distinct=array_values(array_filter($pool,static fn(array $p):bool=>!in_array($p['asin']??'', $exclude,true)));
    return df_portal_hero_banner_picks($distinct,$market)?:df_portal_hero_banner_picks($pool,$market)?:df_portal_hero_banner_picks($fallback,$market);
}

/** HERO-01 and HERO-02 creative selection, before page head/preload. */
function df_portal_hero_creatives(array $page,string $lang,string $view,?DateTimeImmutable $date=null): array {
    $slides = array_values((array)($page['hero_slides'] ?? []));
    $custom=[];if($view==='home'){require_once dirname(__DIR__).'/config/HeroCampaigns.php';$custom=DF_HeroCampaigns::publicEntries($lang);}
    $today = ($date ?? new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->setTimezone(new DateTimeZone('Europe/Rome'));
    // No dated campaign headline survives its event. Campaign assets are editorial,
    // not photos or offers purporting to describe a specific Amazon product.
    foreach ($slides as &$slide) {
        if (($slide['id'] ?? '') !== 'black-friday') continue;
        $ymd = $today->format('Y-m-d');
        if ($ymd >= '2026-11-23' && $ymd <= '2026-11-29') {
            $slide['heading'] = 'Black Week<br>2026';
            $slide['description'] = 'Una settimana di offerte da scoprire e confrontare.';
        } elseif ($ymd === '2026-11-30') {
            $slide['heading'] = 'Cyber Monday<br>2026';
            $slide['description'] = 'Le occasioni del giorno per tecnologia, casa e tempo libero.';
        } elseif ($ymd >= '2026-12-01' && $ymd <= '2026-12-25') {
            $slide['heading'] = 'Idee regalo<br>di Natale';
            $slide['description'] = 'Scopri offerte verificate e ispirazioni per i regali.';
        } elseif ($ymd < '2026-11-23') {
            $slide['heading'] = 'Black Week<br>in arrivo';
            $slide['description'] = 'Preparati alla settimana delle offerte, dal 23 novembre.';
        } else {
            $slide['heading'] = 'Scopri le offerte<br>del momento';
            $slide['description'] = 'Occasioni verificate e idee d’acquisto in tutta Europa.';
        }
        $slide['compact'] = $slide['wide'] = '/assets/img/portal/seasonal-gifts-2026.webp';
        $slide['alt'] = 'Selezione editoriale di tecnologia, accessori e regali su sfondo arancione.';
    }
    unset($slide);
    // Seasonal campaign copy is selected by date first, then localized.
    foreach ($slides as &$slide) {
        foreach (['heading','description','alt'] as $field) {
            if (isset($slide[$field])) $slide[$field]=df_portal_catalog_text(df_portal_editorial_t((string)$slide[$field], $lang), $lang);
        }
    }
    unset($slide);
    if($view==='home'){require_once dirname(__DIR__).'/config/Personalization.php';foreach($slides as &$slide){$slide=array_replace($slide,DF_Personalization::editorial($lang,(string)($slide['id']??'')));}unset($slide);}
    if($view==='home')$slides=array_values(array_filter($slides,static fn($s)=>($s['id']??'')==='black-friday'?DF_Personalization::creativeEnabled('seasonal'):DF_Personalization::creativeEnabled('slide',(string)$s['id'])));
    foreach($custom['HERO-01']??[] as $item)$slides[]=$item+['compact'=>$item['image'],'wide'=>$item['image'],'alt'=>$item['heading'],'theme'=>'dark','custom'=>true];
    if($view==='home'&&count($slides)>1&&DF_Personalization::heroRotation('HERO-01')!=='ordered')shuffle($slides); // Once per response, without repetition in each cycle.
    $tiles = (array)($page['hero_tiles'] ?? []); // Client shuffles once per homepage load.
    if($view==='home')$tiles=array_values(array_filter($tiles,static fn($t)=>DF_Personalization::creativeEnabled('tile_'.(string)$t['id'])));
    foreach($custom['HERO-02']??[] as $item)$tiles[]=$item+['alt'=>'','label'=>$item['heading'],'theme'=>'dark','custom'=>true];
    return ['slides'=>$slides,'tiles'=>$tiles,'custom'=>$custom];
}

/** Personalization and existing snapshot-only dynamic promotions.
 * The caller supplies its existing recoverable catalog-read boundary.
 */
function df_portal_hero_promotions(array $page,array $products,string $market,string $lang,callable $readSafely): array {
    $heroBanners=(array)($page['hero_bottom']??[]);$personalizedBanners=[];
    foreach($heroBanners as $banner)$personalizedBanners[]=DF_Personalization::banner($banner,$lang);
    $bannerLayout=$personalizedBanners!==$heroBanners;
    // Keep HERO-02 independent; HERO-04 reads only fresh local snapshots.
    $railPicks=df_portal_hero_banner_picks($products,(string)$market);
    $hero04Sources=$readSafely('home.hero04.snapshots',static fn():array=>df_portal_hero_sources($market));
    $collectionPool=array_merge([], ...array_column($hero04Sources,'items'));
    if(!$railPicks)$railPicks=df_portal_hero_banner_picks($collectionPool,(string)$market);
    $hero04PreferredSource=DF_Personalization::hero04ProductsSource($lang,(string)$market);
    $hero04Selection=df_portal_hero04_selection($hero04Sources,$railPicks,(string)$market,$lang,$hero04PreferredSource);
    $bannerPicks=$hero04Selection['items']??[];
    return ['banners'=>$personalizedBanners,'editorial_layout'=>$bannerLayout,'rail_picks'=>$railPicks,'hero04_selection'=>$hero04Selection,'banner_picks'=>$bannerPicks];
}

/** HERO-03/04 rotation; called once per region in the original render order. */
function df_portal_hero_bottom_variants(string $slot,array $tileIds,bool $hasProducts,array $custom): array {
    $variants=DF_Personalization::bottomVariants($slot,$tileIds,$hasProducts);
    foreach($custom[$slot]??[] as $item)$variants[]=['custom'=>$item];
    if(count($variants)>1&&DF_Personalization::heroRotation($slot)!=='ordered')shuffle($variants); // Independent permutation per page render; a full cycle has no repeated variant.
    return $variants;
}

/** Existing localized Top Picks labels (supplier product titles are untouched). */
function df_portal_hero_top_labels(string $lang): array {
    $topLabels=[
                    'it'=>['Scelte top','di DealFinder','Vedi tutto','Apri prodotto Amazon: '],
                    'en'=>['Top picks','from DealFinder','View all','Open Amazon product: '],
                    'de'=>['Top-Auswahl','von DealFinder','Alle ansehen','Amazon-Produkt öffnen: '],
                    'fr'=>['Meilleurs choix','de DealFinder','Tout voir','Ouvrir le produit Amazon : '],
                    'es'=>['Selección top','de DealFinder','Ver todo','Abrir producto Amazon: '],
                    'nl'=>['Topkeuzes','van DealFinder','Alles bekijken','Open Amazon-product: '],
                    'pl'=>['Najlepsze wybory','DealFinder','Zobacz wszystko','Otwórz produkt Amazon: '],
                ];
    return $topLabels[$lang]??$topLabels['it'];
}
