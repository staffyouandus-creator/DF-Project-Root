<?php
declare(strict_types=1);
require_once __DIR__.'/PortalCollections.php';
require_once dirname(__DIR__).'/i18n/portal-controller.php';

/** Local, curated search terms. Market, not interface language, determines query language. */
function df_portal_thematic_category_terms(string $market,string $slug): array {
    $languages=['IT'=>'it','UK'=>'en','DE'=>'de','FR'=>'fr','ES'=>'es','NL'=>'nl','PL'=>'pl'];
    if (!isset($languages[$market])) return [];
    $category=null;foreach(df_portal_amazon_categories('') as $c) if ($c['slug']===$slug) {$category=$c;break;}
    if (!$category) return [];
    // Two specific Italian terms plus a translated category label for other markets.
    $it=[
        'elettronica'=>['auricolari bluetooth','accessori elettronica'], 'moda'=>['abbigliamento moda','accessori moda'],
        'casa'=>['accessori casa','tessili arredamento'], 'cucina'=>['utensili cucina','pentole padelle'],
        'sport'=>['attrezzatura fitness','accessori sport'], 'giocattoli'=>['giochi bambini','costruzioni giocattoli'],
        'gaming'=>['videogiochi PlayStation 5','giochi Nintendo Switch','controller Xbox gaming'],
        'bellezza'=>['cosmetici viso','prodotti bellezza'], 'abbigliamento'=>['abbigliamento uomo donna','magliette felpe'],
        'elettrodomestici'=>['lavatrici lavastoviglie','frigoriferi congelatori'], 'auto-moto'=>['accessori auto','accessori moto'],
        'prima-infanzia'=>['accessori neonato','prodotti prima infanzia'], 'libri'=>['libri narrativa','libri saggistica'],
        'informatica'=>['accessori computer','monitor pc'], 'musica-digitale'=>['album musica digitale','download mp3'],
        'libri-stranieri'=>['libri in inglese','libri edizione straniera'], 'giardino'=>['attrezzi giardinaggio','accessori giardino'],
        'buoni-regalo'=>['buoni regalo Amazon','carte regalo'], 'alimentari'=>['prodotti alimentari','caffè biscotti'],
        'handmade'=>['prodotti artigianali','oggetti fatti a mano'], 'cura-persona'=>['igiene personale','spazzolini rasoi elettrici'],
        'industria'=>['strumenti laboratorio','strumenti misura industriale'], 'gioielli'=>['collane gioielli','orecchini bracciali'],
        'kindle'=>['ebook Kindle','libri Kindle'], 'illuminazione'=>['lampade LED','illuminazione casa'],
        'valigeria'=>['valigia trolley','bagaglio cabina'], 'app-giochi'=>['app giochi Android','giochi Appstore'],
        'film-tv'=>['film Blu-ray','film DVD'], 'musica'=>['vinili musicali','CD audio'],
        'strumenti-musicali'=>['strumenti musicali','chitarre tastiere musicali'], 'ufficio'=>['cancelleria ufficio','accessori scrivania'],
        'animali'=>['accessori cane gatto','prodotti animali domestici'], 'scarpe-borse'=>['scarpe sneakers','borse a tracolla'],
        'software'=>['software computer','licenze software'], 'fai-da-te'=>['utensili fai da te','trapani avvitatori'],
        'orologi'=>['orologi da polso','orologi automatici'],
    ];
    $gaming=['UK'=>['PlayStation 5 games','Nintendo Switch games','Xbox gaming controllers'], 'DE'=>['PlayStation 5 Spiele','Nintendo Switch Spiele','Xbox Controller'], 'FR'=>['jeux PlayStation 5','jeux Nintendo Switch','manettes Xbox'], 'ES'=>['juegos PlayStation 5','juegos Nintendo Switch','mandos Xbox'], 'NL'=>['PlayStation 5 games','Nintendo Switch games','Xbox controllers'], 'PL'=>['gry PlayStation 5','gry Nintendo Switch','kontrolery Xbox']];
    if ($market==='IT') return $it[$slug]??[];
    if ($slug==='gaming') return $gaming[$market];
    $label=df_portal_catalog_text($category['label'],$languages[$market]);
    $term=df_portal_category_search_term($market,$slug);
    // The historical fallback for the extended taxonomy is the untranslated label.
    // Prefer the localized catalog label, then the existing genuinely localized term.
     $sale=['UK'=>'deals','DE'=>'Angebote','FR'=>'promotions','ES'=>'ofertas','NL'=>'aanbiedingen','PL'=>'oferty'];
    return array_values(array_unique(array_filter([$label,$term!==$category['label']?$term:'',$label.' '.$sale[$market]])));
}

/** The only accepted contexts are actual product routes. No arbitrary query/path input. */
function df_portal_thematic_plan(string $kind,string $slug,string $market): array {
    if (!in_array($market,['IT','UK','DE','FR','ES','NL','PL'],true)) return [];
    $category='';$terms=[];$discountOnly=false;$maxPrice=null;$topic='';
    if ($kind==='category') {
        $terms=df_portal_thematic_category_terms($market,$slug);$category=$slug;
    } elseif (in_array($kind,['collection','collection-primary'],true) && $market!=='IT' && df_portal_collection_by_slug($slug)!==null) {
        return df_portal_international_collection_plan($slug,$market,$kind==='collection-primary');
    } elseif ($kind==='collection' && $market==='IT' && df_portal_collection_by_slug($slug)!==null) {
        $criteria=df_portal_collection_criteria($slug);$category=(string)($criteria['category']??'');$maxPrice=$criteria['max_price'];
        if ($slug==='natale') $terms=df_portal_natale_terms($market);
        elseif ($slug==='top-smartphone') {$terms=['smartphone','cellulari smartphone'];$topic=$slug;}
        elseif ($slug==='top-homecinema') {$terms=['smart TV','soundbar home cinema'];$topic=$slug;}
        elseif ($slug==='regali-30') {$terms=['idee regalo','confezioni regalo'];$topic=$slug;}
        elseif ($category!=='') $terms=df_portal_thematic_category_terms($market,$category);
        else {$terms=df_portal_collection_search_plan($slug)['terms']??[];if (!$terms) $terms=['offerte casa cucina','offerte elettronica','offerte accessori'];$discountOnly=$maxPrice===null;}
    } elseif ($kind==='offers' && $slug==='offers') {
        $terms=array_merge(df_portal_thematic_category_terms($market,'elettronica'),df_portal_thematic_category_terms($market,'cucina'),df_portal_thematic_category_terms($market,'sport'));
        $discountOnly=true;
    } else return [];
    if (!$terms) return [];
    $queries=[];
    // Start at page 1 unless a verified keyword snapshot already provides it.
    // The initial cursor below skips page 1 in that case.
    $pages=$slug==='natale'?[1,2,3]:[1,2];
    if($slug==='natale'){foreach(array_slice(array_values(array_unique($terms)),0,6) as $term)foreach($pages as $page)$queries[]=['q'=>$term,'page'=>$page];}
    else foreach($pages as $page) foreach(array_slice(array_values(array_unique($terms)),0,6) as $term) $queries[]=['q'=>$term,'page'=>$page];
    return ['queries'=>$queries,'category'=>$category,'discount_only'=>$discountOnly,'max_price'=>$maxPrice,'topic'=>$topic];
}
function df_portal_thematic_target(): int {return 11;}
function df_portal_thematic_cache_key(string $kind,string $slug,array $query): string {
    return 'alt-'.$kind.'-'.$slug.'-'.substr(hash('sha256',$query['q'].'|'.$query['page']),0,16);
}
/** Filter real results: no stale, cross-market, duplicate or unverified cards. */
function df_portal_thematic_filter(array $items,array $plan,string $market,array $excludeAsins=[]): array {
    $out=[];$excluded=array_fill_keys(array_map('strtoupper',array_filter($excludeAsins,'is_string')),true);
    foreach($items as $item){
        if(!is_array($item)||empty($item['verified'])||!empty($item['preview']))continue;
        $asin=(string)($item['asin']??'');$at=(int)($item['retrieved_at']??0);$discount=(int)($item['discount_pct']??0);
        if(!preg_match('/^[A-Z0-9]{10}$/D',$asin)||isset($excluded[$asin])||$at<=0||$at>time()||time()-$at>3300
            ||trim((string)($item['title']??''))===''||trim((string)($item['price']??''))===''||!df_portal_offers_valid_url((string)($item['url']??''),$market)||!df_portal_offers_valid_image((string)($item['image']??'')))continue;
        if($discount<0||$discount>99||(($item['discount']??'')!==($discount>0?'-'.$discount.'%':'')))continue;
        if(!empty($plan['discount_only'])&&$discount<1)continue;
        if(!empty($plan['strict_currency'])&&(!is_numeric($item['price_amount']??null)||!is_finite((float)$item['price_amount'])||(float)$item['price_amount']<=0||($item['price_currency']??'')!==df_portal_market_currency($market)))continue;
        if(isset($plan['min_discount'])&&$discount<(int)$plan['min_discount'])continue;
        if(($plan['special']??'')==='lightning'&&strtoupper((string)($item['offer_type']??''))!=='LIGHTNINGDEAL')continue;
        if(($plan['special']??'')==='prime_access'&&!in_array(strtoupper((string)($item['deal_access_type']??'')),['PRIME_EXCLUSIVE','PRIMEEARLYACCESS'],true))continue;
        if(isset($plan['max_price'])){$amount=$market==='IT'?df_portal_collection_eur_price((string)$item['price']):df_portal_international_eur_price($item,$market);if($amount===null||$amount<=0||$amount>=(float)$plan['max_price'])continue;}
        if(!empty($plan['topic'])&&!df_portal_specific_topic_matches($plan['topic'],(string)$item['title']))continue;
        if(df_portal_category_title_conflicts((string)($plan['category']??''),(string)$item['title']))continue;
        // Gaming results returned by broad All searches must actually refer to gaming.
        if(($plan['category']??'')==='gaming'&&!df_portal_category_title_matches('gaming',(string)$item['title']))continue;
        if(!isset($out[$asin])||$at>(int)$out[$asin]['retrieved_at'])$out[$asin]=$item;
    }
    $out=array_values($out);usort($out,static fn($a,$b)=>((int)($b['discount_pct']??0)<=>(int)($a['discount_pct']??0))?:strcmp($a['asin'],$b['asin']));return $out;
}
function df_portal_thematic_cached(string $kind,string $slug,string $market,array $plan): array {
    return DF_PortalSnapshotReader::pass(static function()use($kind,$slug,$market,$plan):array{
        $items=[];foreach($plan['queries'] as $query){
            $key=df_portal_thematic_cache_key($kind,$slug,$query);
            $path=df_portal_category_cache($market,$key);
            if(in_array(DF_PortalSnapshotStorage::instance()->mode(),['file','mirror'],true)&&!is_file($path))continue;
            $entry=DF_PortalSnapshotReader::read($path);
            if(!DF_PortalCatalogQuery::thematicMatches($entry,$kind,$slug,$query))continue;
            $items=array_merge($items,df_portal_category_read_cache($market,$key));
        }return $items;
    });
}
function df_portal_thematic_criteria(string $market,array $plan,array $query,array $creators): array {
    $alias='aps';foreach(df_portal_amazon_categories('') as $c)if($c['slug']===($plan['category']??'')){
        $matched=array_search($c['amazon_index'],(array)($creators['search_indexes'][$market]??[]),true);
        if(is_string($matched)&&$matched!=='')$alias=$matched;break;
    }
    return ['market'=>$market,'q'=>$query['q'],'category'=>$alias,'discount'=>(int)($plan['min_discount']??0),'page'=>$query['page']]+(in_array(($plan['special']??''),['lightning','prime_access'],true)?['_df_require_full_resources'=>true]:[]);
}
function df_portal_thematic_normalize(array $result,string $market): array {
    if(empty($result['ok']))return [];
    $currency=df_portal_market_currency($market);
    $raw=array_values(array_filter((array)($result['items']??[]),static function($item)use($currency):bool{
        $p=is_array($item)?(array)($item['price']??[]):[];$a=$p['amount']??null;
        return is_numeric($a)&&is_finite((float)$a)&&(float)$a>0&&strtoupper((string)($p['currency']??''))===$currency;
    }));
    return df_portal_category_normalize_items($raw,$market);
}
function df_portal_thematic_search(string $market,array $plan,array $query,string $kind): array {
    require_once dirname(__DIR__).'/modules/search-engine/shared/AffiliateTags.php';
    require_once dirname(__DIR__).'/modules/search-engine/providers/CreatorsApiProvider.php';
    $creators=df_portal_creator_options(in_array($kind,['collection','collection-primary'],true));$creators['_df_application']=$kind==='category'?'Categorie':(in_array($kind,['collection','collection-primary'],true)?'Collezioni':'Homepage');
    $markets=df_affiliate_market_catalog('search');if(empty($markets[$market]['tag']))return [];
    $provider=new DF_CreatorsApiProvider($creators,$markets);
    return df_portal_thematic_normalize(df_portal_catalog_search($provider,df_portal_thematic_criteria($market,$plan,$query,$creators),in_array($kind,['collection','collection-primary'],true)),$market);
}
/** A single keyword attempt per route per 30 minutes; shared market lock and
 * provider quotas apply. Read-only requests never call the provider. The optional
 * callable is for offline tests; production uses the existing Creators provider. */
function df_portal_thematic_alternatives(string $kind,string $slug,string $market,int $primaryCount,array $excludeAsins,array $existing=[],?callable $search=null, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    $plan=df_portal_thematic_plan($kind,$slug,$market);
    if(!$plan||!df_portal_offers_api_enabled($market))return [];
    $read=static fn()=>df_portal_thematic_filter(array_merge($existing,df_portal_thematic_cached($kind,$slug,$market,$plan)),$plan,$market,$excludeAsins);
    $items=$read();$needed=max(1,df_portal_thematic_target()-$primaryCount);
    if(count($items)<$needed){
        $collection=in_array($kind,['collection','collection-primary'],true);$cfg=df_portal_creator_options($collection);
        $reused=[];
        foreach(array_slice($plan['queries'],0,6) as $query){
            $criteria=df_portal_thematic_criteria($market,$plan,$query,$cfg);$cached=df_portal_catalog_cached_search($criteria,$collection);
            if(!$cached)continue;
            $fresh=df_portal_thematic_filter(df_portal_thematic_normalize($cached,$market),$plan,$market,$excludeAsins);
            if(!$fresh)continue;
            $reused=array_merge($reused,$fresh);
            if(df_portal_refresh_is_requested()){
                df_portal_catalog_trace_reset();df_portal_catalog_trace($criteria,$cached);
                df_portal_catalog_record($kind,$slug,$market,count($fresh),'compatible_cache', dispatch:$dispatch);
            }
        }
        $items=df_portal_thematic_filter(array_merge($items,$reused),$plan,$market,$excludeAsins);
        // Keep compatible cache results through the locked reread.
        $read=static fn()=>df_portal_thematic_filter(array_merge($existing,$reused,df_portal_thematic_cached($kind,$slug,$market,$plan)),$plan,$market,$excludeAsins);
    }
    // The alternatives section needs a real result even with a full main grid.
    // No extra slot if there is already a sufficient fresh selection.
    if(count($items)>=$needed||!df_portal_refresh_is_requested())return array_slice($items,0,11);
    if(df_portal_refresh_slot_used($market)){df_portal_catalog_gate($kind,$slug,$market,'request_slot_used', dispatch:$dispatch);return array_slice($items,0,11);}
    $state=df_portal_category_cache($market,'alt-'.$kind.'-'.$slug);
    if(!is_dir(dirname($state))||!is_writable(dirname($state)))return array_slice($items,0,11);
    $lock=DF_PortalBusinessLockOwner::open($state.'.lock');if($lock===false)return array_slice($items,0,11);
    try{
        if(!DF_PortalBusinessLockOwner::acquire($lock,$state.'.lock'))return array_slice($items,0,11);
        $items=$read();if(count($items)>=$needed)return array_slice($items,0,11);
        $retry=$state.'.retry';$retryState=$dispatch->mutation($retry);$attempt=$retryState->readJson();
        if(is_array($attempt)&&(int)($attempt['next']??0)>time()){df_portal_catalog_gate($kind,$slug,$market,'route_retry',(int)$attempt['next'], dispatch:$dispatch);return array_slice($items,0,11);}
        $initial=$slug==='natale' && ($market==='IT'?df_portal_natale_keyword_items(dispatch:$dispatch):($kind==='collection'&&df_portal_international_collection_cached($slug,$market)))?1:0;
        $index=max(0,(int)($attempt['cursor']??$initial))%count($plan['queries']);$query=$plan['queries'][$index];
        $extra=df_portal_with_refresh_slot($market,static function()use($kind,$slug,$market,$plan,$query,$index,$retryState,$search, $dispatch):array{
            return df_portal_thematic_retry_work($retryState,$dispatch,$kind,$slug,$market,$plan,$index,
                static fn()=>($search??'df_portal_thematic_search')($market,$plan,$query,$kind),
                static function(array $fresh)use($kind,$slug,$market,$query):array{
                    $path=null;$storage='no_items';
                    if($fresh){
                        $key=df_portal_thematic_cache_key($kind,$slug,$query);$path=df_portal_category_cache($market,$key);
                        $payload=df_portal_thematic_snapshot_payload($kind,$slug,$market,$query,$fresh,time());
                        $storage='snapshot_not_available';
                        if(is_string($payload)&&DF_PortalSnapshotStorage::instance()->write($path,$payload,'df-alt-',time()))$storage='snapshot_available';
                    }
                    return [$path,$storage];
                },static function(array $fresh,int $next,array $snapshot)use($kind,$slug,$market,$dispatch):void{
                    df_portal_catalog_record($kind,$slug,$market,count($fresh),$snapshot[1],$next,$snapshot[0], dispatch:$dispatch);
                });
        },null,[$kind,$slug],static fn()=>$retryState->readyForSlot(time()), dispatch:$dispatch);
        return array_slice(df_portal_thematic_filter(array_merge($items,$extra),$plan,$market,$excludeAsins),0,11);
    }catch(DF_PortalSqlStateException $e){error_log('DealFinder commercial state not confirmed');return array_slice($items,0,11);}
    finally{DF_PortalBusinessLockOwner::close($lock);}
}

/** Avoid starvation when the only visitor arrives after both retry windows.
 * If the last primary attempt is newer than the last keyword attempt and its
 * cache is empty, allow the alternative query to take this request's slot.
 * Christmas's pending node-to-keyword fallback keeps priority over alternatives. */
function df_portal_thematic_preflight(string $kind,string $slug,string $market,?callable $search=null, ?DF_PortalCommercialStateDispatch $dispatch=null): void {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if($kind==='collection'&&$market!=='IT')return; // handled by the international collection scheduler
    if(($slug==='natale'&&df_portal_natale_keyword_pending(dispatch:$dispatch))||!df_portal_refresh_is_requested()||df_portal_refresh_slot_used($market)||!df_portal_offers_api_enabled($market))return;
    if(!df_portal_thematic_plan($kind,$slug,$market))return;
    if($kind==='category')$primary=df_portal_category_cache($market,$slug);
    elseif($kind==='collection')$primary=df_portal_collection_api_cache($slug);
    elseif($kind==='offers')$primary=df_portal_offers_cache_file($market);else return;
    $retry=$dispatch->numeric($primary.'.retry',32);
    if(!DF_PortalSchedulerObservation::primaryRetryDue($retry,time()))return;
    $state=df_portal_category_cache($market,'alt-'.$kind.'-'.$slug).'.retry';
    $last=$dispatch->retryJson($state);
    $primaryKind=$kind==='collection'?'collection-main':($kind==='offers'?'homepage':'category-main');
    $primarySlug=$kind==='offers'?'offers':$slug;
    $observed=$dispatch->structured((string)df_portal_catalog_diag_path($primaryKind,$primarySlug,$market))->read();
    if(!DF_PortalSchedulerObservation::alternativeDue($retry,$last,$observed))return;
    if($kind==='category'){$items=df_portal_category_read_cache($market,$slug);$existing=[];if(!$items)$existing=df_portal_catalog_category_alternatives($market,$slug);}
    elseif($kind==='collection'){$items=DF_PortalSnapshotReader::pass(static fn()=>df_portal_collection_available_items($slug,df_portal_collection_search_plan($slug), dispatch:$dispatch));$existing=[];if(!$items)$existing=df_portal_collection_alternatives($slug, dispatch:$dispatch)['items']??[];}
    else {$items=df_portal_offers_cached($market);$existing=[];if(!$items)$existing=df_portal_catalog_general_alternatives($market);}
    if(!$items)df_portal_thematic_alternatives($kind,$slug,$market,0,[],$existing,$search, dispatch:$dispatch);
}


/** Localized queries for foreign collections. No Italian browse node or bubble ID is reused. */
function df_portal_international_collection_terms(string $slug,string $market): array {
    if(!in_array($market,['UK','DE','FR','ES','NL','PL'],true)||df_portal_collection_by_slug($slug)===null)return [];
    if($slug==='natale')return df_portal_natale_terms($market);
    $special=[
        'top-smartphone'=>['UK'=>'smartphones','DE'=>'Smartphones','FR'=>'smartphones','ES'=>'teléfonos móviles smartphones','NL'=>'smartphones','PL'=>'smartfony'],
        'top-homecinema'=>['UK'=>'home cinema smart TV soundbar','DE'=>'Heimkino Smart TV Soundbar','FR'=>'home cinéma téléviseur soundbar','ES'=>'cine en casa televisor barra de sonido','NL'=>'thuisbioscoop smart TV soundbar','PL'=>'kino domowe telewizor soundbar'],
        'regali-30'=>['UK'=>'gift sets','DE'=>'Geschenksets','FR'=>'coffrets cadeaux','ES'=>'sets de regalo','NL'=>'cadeausets','PL'=>'zestawy prezentowe']
    ];
    if(isset($special[$slug][$market]))return [$special[$slug][$market]];
    $criteria=df_portal_collection_criteria($slug);$category=(string)($criteria['category']??'');
    if($category!=='')return df_portal_thematic_category_terms($market,$category);
    $terms=[];foreach(['cucina','elettronica','cura-persona','informatica','sport'] as $c){$t=df_portal_thematic_category_terms($market,$c);if($t)$terms[]=$t[0];}return array_values(array_unique($terms));
}
function df_portal_international_collection_plan(string $slug,string $market,bool $primary): array {
    $terms=df_portal_international_collection_terms($slug,$market);if(!$terms)return [];
    $base=df_portal_collection_search_plan($slug);if($primary&&empty($base['supported']))return [];
    $criteria=df_portal_collection_criteria($slug);$queries=[];
    if($slug==='natale'){foreach($terms as $q)foreach([1,2,3] as $page)$queries[]=['q'=>$q,'page'=>$page];}
    else foreach([1,2] as $page)foreach($terms as $q)$queries[]=['q'=>$q,'page'=>$page];
    $plan=['queries'=>$queries,'category'=>(string)($criteria['category']??''),'discount_only'=>false,'max_price'=>$criteria['max_price'],'topic'=>'','strict_currency'=>true];
    // Foreign query wording and mapped SearchIndex establish the theme; narrow
    // product types still use the multilingual title check in the shared filter.
    if(in_array($slug,['top-smartphone','top-homecinema','regali-30'],true))$plan['topic']=$slug;
    if($primary){$plan['min_discount']=$slug==='natale'?0:(int)($base['min_discount']??0);$plan['special']=$base['special']??'none';}
    elseif($slug!=='natale'&&$plan['category']===''&&$criteria['max_price']===null&&$plan['topic']==='')$plan['discount_only']=true;
    return $plan;
}
/** Price collections are denominated in EUR. For GBP/PLN use only a valid,
 * existing official ECB snapshot, never a network call from a catalog read. */
function df_portal_international_eur_price(array $item,string $market): ?float {
    $amount=$item['price_amount']??null;$currency=$item['price_currency']??'';
    if(!is_numeric($amount)||!is_finite((float)$amount)||(float)$amount<=0||$currency!==df_portal_market_currency($market))return null;
    if($currency==='EUR')return (float)$amount;
    if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
    require_once dirname(__DIR__).'/modules/search-engine/services/EcbFxRateService.php';
    static $snapshotLoaded=false,$snapshot=null;
    $fx=new DF_EcbFxRateService(null,static fn()=>null);
    if(!$snapshotLoaded){$snapshot=$fx->rates();$snapshotLoaded=true;}
    return $fx->toEuros((float)$amount,$currency,$snapshot);
}
function df_portal_international_collection_cached(string $slug,string $market): array {
    $plan=df_portal_international_collection_plan($slug,$market,true);if(!$plan)return [];
    $p=df_portal_thematic_cached('collection-primary',$slug,$market,$plan);
    $alt=df_portal_international_collection_plan($slug,$market,false);
    if($alt)$p=array_merge($p,df_portal_thematic_cached('collection',$slug,$market,$alt));
    return df_portal_thematic_filter($p,$plan,$market);
}
/** Give both searches a turn under the existing market slot and retry limits. */
function df_portal_international_collection_load(string $slug,string $market, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if(!df_portal_offers_api_enabled($market))return ['products'=>[],'alternatives'=>[]];
    $plan=df_portal_international_collection_plan($slug,$market,true);
    $cached=static fn()=>df_portal_international_collection_cached($slug,$market);
    $last=static fn(string $kind)=>(int)($dispatch->retryJson(df_portal_category_cache($market,'alt-'.$kind.'-'.$slug).'.retry')['last']??0);
    $route=static fn(string $kind,int $count,array $exclude,array $existing)=>df_portal_thematic_alternatives($kind,$slug,$market,$count,$exclude,$existing, dispatch:$dispatch);
    return df_portal_international_collection_schedule($slug,$market,$plan,$cached,$last,$route);
}

/** Shared scheduler: preserve the legacy order, merge, exclusion and Natale cap.
 * Callbacks own their authority, cache and admission; no locking here. */
function df_portal_international_collection_schedule(string $slug,string $market,array $plan,callable $cached,callable $last,callable $route): array {
    $products=$plan?$cached():[];$alternatives=[];
    if($plan&&DF_PortalSchedulerObservation::alternativeFirst($last('collection-primary'),$last('collection'))){
        $alternatives=$route('collection',0,[],[]);
    }
    $allPrimary=$products;
    if($plan){
        $products=$route('collection-primary',0,[],$products);
        if($alternatives)$products=df_portal_thematic_filter(array_merge($products,$alternatives),$plan,$market);
        $allPrimary=df_portal_collection_merge_items($allPrimary,$products);
        if($slug==='natale'&&count($products)>5)$products=array_slice($products,0,5);
    }
    $existing=array_merge($alternatives,$allPrimary,$cached());
    $alternatives=$route('collection',count($products),array_column($products,'asin'),$existing);
    return ['products'=>$products,'alternatives'=>$alternatives];
}


/** Shared thematic retry/rotation/filter/finalization, no additional lock acquisition. */
function df_portal_thematic_retry_work(DF_PortalStateMutation $retryState,DF_PortalCommercialStateDispatch $dispatch,string $kind,string $slug,string $market,array $plan,int $index,callable $provider,callable $snapshot,callable $record): array {
    $retryState->assertForDispatch($dispatch);$query=$plan['queries'][$index];
    $now=time();$state=['next'=>$now+1800,'last'=>time(),'cursor'=>($index+1)%count($plan['queries'])];
    if(!$retryState->reserveJson($state,$now))return [];
    df_portal_catalog_trace_reset();
    try{$dispatch->assertAvailable();$fresh=$provider();$dispatch->assertAvailable();}
    catch(Throwable $e){if($dispatch->isIsolatedSql()){$dispatch->fail($e);throw $e;}error_log('DealFinder thematic alternatives refresh failed');return [];}
    $fresh=df_portal_thematic_filter($fresh,$plan,$market);
    $delay=df_portal_catalog_retry_delay($dispatch);$next=time()+$delay;
    $cursor=$delay<1800?$index:($index+1)%count($plan['queries']);
    $attempts=df_portal_catalog_last_attempt();$last=end($attempts)?:[];
    if($slug==='natale'&&!$fresh&&$delay>=1800&&in_array($last['reason']??'',['ok','no_results','empty_result'],true)){
        for($i=0;$i<count($plan['queries'])&&$plan['queries'][$cursor]['q']===$query['q'];$i++)$cursor=($cursor+1)%count($plan['queries']);
    }
    $retryState->finishJson(['next'=>$next,'last'=>time(),'cursor'=>$cursor],time());
    $dispatch->assertAvailable();$saved=$snapshot($fresh);$dispatch->assertAvailable();$record($fresh,$next,$saved);$dispatch->assertAvailable();return $fresh;
}



/** Exact legacy query envelope. */
function df_portal_thematic_snapshot_payload(string $kind,string $slug,string $market,array $query,array $items,int $at): string|false {
    $key=df_portal_thematic_cache_key($kind,$slug,$query);
    return json_encode(['schema'=>2,'source'=>'creators-api','market'=>$market,'category'=>$key,'thematic_kind'=>$kind,'thematic_slug'=>$slug,'search_keyword'=>$query['q'],'search_page'=>$query['page'],'fetched_at'=>$at,'items'=>$items],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}




