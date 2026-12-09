<?php
declare(strict_types=1);
/** DealFinder's editorial collection landing pages, distinct from Amazon's own promotion filters. */
require_once __DIR__ . '/../data/portal-taxonomy.php';
require_once __DIR__ . '/PortalCategoryOffers.php';

/** An editorial Amazon.it URL with the Search Partner Tag.
 *  Never run Creators API item detailPageURLs through this function: use them verbatim.
 */
function df_portal_collection_affiliate_url(array $collection,string $market='IT'): ?string {
    if($market!=='IT'){
        require_once __DIR__.'/PortalThematicAlternatives.php';
        if(!in_array($market,['UK','DE','FR','ES','NL','PL'],true))return null;
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        require_once dirname(__DIR__).'/modules/search-engine/shared/AffiliateTags.php';
        $tags=df_affiliate_tags_for_module('search');$tag=$tags[$market]??'';
        if($tag==='')return null;
        $slug=(string)($collection['slug']??'');$terms=df_portal_international_collection_terms($slug,$market);
        // Foreign bubble/node IDs have not been verified. Search only by curated local keyword.
        return 'https://www.'.df_portal_market_domain($market).($terms?'/s?'.http_build_query(['k'=>$terms[0],'tag'=>$tag],'','&',PHP_QUERY_RFC3986):'/deals?'.http_build_query(['tag'=>$tag],'','&',PHP_QUERY_RFC3986));
    }
    $url = (string)($collection['url'] ?? '');
    $p = parse_url($url);
    if (!is_array($p) || strtolower((string)($p['scheme'] ?? '')) !== 'https'
        || !in_array(strtolower((string)($p['host'] ?? '')), ['amazon.it','www.amazon.it'], true)
        || (!in_array((string)($p['path'] ?? ''), ['/deals','/blackfriday'], true)
            && $url !== 'https://www.amazon.it/b?node=212927046031')) return null;
    if (!defined('DF_INTERNAL')) define('DF_INTERNAL', true);
    require_once dirname(__DIR__) . '/modules/search-engine/shared/AffiliateTags.php';
    $tags = df_affiliate_tags_for_module('search');
    $tag = (string)($tags['IT'] ?? '');
    if ($tag === '') return null; // No non-affiliated fallback and no cross-market tag.
    parse_str((string)($p['query'] ?? ''), $query);
    // Catalog URLs are editorial links, not Creators API-provided URLs.
    $query['tag'] = $tag;
    $qs = http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    return 'https://www.amazon.it' . $p['path'] . ($qs !== '' ? '?' . $qs : '');
}

function df_portal_collection_criteria(string $slug): array {
    $c = ['min_discount'=>null,'max_price'=>null,'category'=>null];
    if (preg_match('/^sotto-(20|50|100)$/D', $slug, $m)) $c['max_price'] = (float)$m[1];
    if ($slug === 'oltre-30') $c['min_discount'] = 30;
    if (preg_match('/-(25|30)$/D', $slug, $m)) $c['min_discount'] = (int)$m[1];
    $map = [
      'bellezza-30'=>'bellezza','casa-25'=>'casa','tecnologia-25'=>'elettronica',
      'giocattoli-30'=>'giocattoli','cura-persona-25'=>'cura-persona',
      'top-informatica'=>'informatica','top-bellezza'=>'bellezza','top-casa'=>'casa',
      'top-giocattoli'=>'giocattoli','top-smartphone'=>'elettronica',
      'top-cura-persona'=>'cura-persona','top-moda'=>'moda','top-sport'=>'sport',
      'top-tecnologia'=>'elettronica','top-videogiochi'=>'gaming',
      'top-fai-da-te'=>'fai-da-te','top-homecinema'=>'elettronica',
    ];
    $c['category'] = $map[$slug] ?? null;
    return $c;
}
/** Handles API price strings like "1.234,56 €" without misreading decimal commas. */
function df_portal_collection_eur_price(string $display): ?float {
    if (!preg_match('/([0-9][0-9. ]*,[0-9]{2})/u', $display, $m)) return null;
    return (float)str_replace(',', '.', str_replace(['.',' '], '', $m[1]));
}

/** API collection plans are deliberately not Amazon bubble-id queries.
 * Each page searches for its own eligible products. Fields unsupported by
 * Creators API are NOT guessed or claimed as part of an Amazon collection.
 */
function df_portal_collection_search_plan(string $slug): array {
    if ($slug === 'natale-keyword') return df_portal_natale_keyword_plan(df_portal_collection_search_plan('natale'));
    $collection = df_portal_collection_by_slug($slug);
    if ($collection === null) return ['supported'=>false,'reason'=>'unknown','terms'=>[]];
    if ($slug === 'natale') return ['supported'=>true,'reason'=>'verified_node_subset','terms'=>['natale','regali','decorazioni natalizie'],'category'=>null,'max_price'=>null,'min_discount'=>0,'special'=>'none','strict_verified'=>true,'browse_node_id'=>$collection['browse_node_id']];
    $criteria = df_portal_collection_criteria($slug);
    $unverifiable = ['coupon','minimo-365','top-minimo-365'];
    if (in_array($slug, $unverifiable, true)) {
        return ['supported'=>false,'reason'=>'unsupported_official_filter','terms'=>[], 'criteria'=>$criteria];
    }
    $termsByCategory = [
        'bellezza'=>'crema viso cosmetici', 'casa'=>'elettrodomestici casa cucina',
        'elettronica'=>'elettronica accessori', 'giocattoli'=>'giocattoli bambini',
        'cura-persona'=>'igiene cura personale', 'informatica'=>'computer notebook accessori',
        'moda'=>'abbigliamento moda', 'sport'=>'sport attrezzatura fitness',
        'gaming'=>'videogiochi console', 'fai-da-te'=>'utensili fai da te',
    ];
    $customTerms = [
        'top-smartphone'=>['smartphone cellulari'],
        'top-homecinema'=>['televisori home cinema'],
        'regali-30'=>['idee regalo regali'],
        'offerte-lampo'=>['elettronica accessori','casa cucina','cura della persona'],
        'offerte-top'=>['casa cucina','elettronica','sport fitness','moda abbigliamento'],
        'prime-stellari'=>['elettronica accessori','casa cucina','informatica'],
        'sotto-20'=>['accessori per la casa','cura personale','accessori elettronica'],
        'sotto-50'=>['casa cucina','accessori informatica','moda abbigliamento'],
        'sotto-100'=>['elettrodomestici cucina','elettronica accessori','sport fitness'],
        'oltre-30'=>['casa cucina','elettronica accessori','cura persona'],
    ];
    $terms = $customTerms[$slug] ?? [$termsByCategory[$criteria['category'] ?? ''] ?? 'offerte accessori'];
    $categorySlug = $criteria['category'] ?? null;
    $min = max(1, (int)($criteria['min_discount'] ?? 10));
    // Only a LIGHTNINGDEAL offer_type is a verified lightning deal;
    // PRIME_EXCLUSIVE is a Prime-access deal, not proof of "Prime Stellari".
    $special = $slug === 'offerte-lampo' ? 'lightning' : ($slug === 'prime-stellari' ? 'prime_access' : 'none');
    return [
        'supported'=>true,'reason'=>'supported_subset', 'terms'=>$terms,
        'category'=>$categorySlug, 'max_price'=>$criteria['max_price'] ?? null,
        'min_discount'=>$min,'special'=>$special,
        'strict_verified'=>($special === 'lightning' || ($criteria['max_price'] ?? null) !== null || ($criteria['min_discount'] ?? null) !== null),
    ];
}

/** Curated terms by marketplace; generic historical query remains first for cache compatibility. */
function df_portal_natale_terms(string $market): array {
    return [
        'IT'=>['Natale','addobbi natalizi','albero di Natale','luci natalizie LED','idee regalo Natale','palline albero di Natale'],
        'UK'=>['Christmas','Christmas decorations','Christmas tree','Christmas lights','Christmas gift ideas','Christmas baubles'],
        'DE'=>['Weihnachten','Weihnachtsdeko','Weihnachtsbaum','Weihnachtsbeleuchtung','Weihnachtsgeschenke','Christbaumkugeln'],
        'FR'=>['Noël','décorations de Noël','sapin de Noël','guirlande lumineuse Noël','idées cadeaux Noël','boules de Noël'],
        'ES'=>['Navidad','adornos navideños','árbol de Navidad','luces navideñas','regalos de Navidad','bolas de Navidad'],
        'NL'=>['Kerstmis','kerstdecoratie','kerstboom','kerstverlichting','kerstcadeaus','kerstballen'],
        'PL'=>['Boże Narodzenie','ozdoby świąteczne','choinka','lampki choinkowe','prezenty świąteczne','bombki choinkowe'],
    ][$market]??[];
}
function df_portal_natale_rotate_terms(array $terms, array $last): array {
    $attempts=(array)($last['attempts']??[]);$a=end($attempts);
    if(!is_array($a)||!empty($a['node'])||!in_array($a['reason']??'',['ok','no_results','empty_result'],true))return $terms;
    $i=array_search($a['keyword']??null,$terms,true);if($i===false)return $terms;
    $i=($i+1)%count($terms);return array_merge(array_slice($terms,$i),array_slice($terms,0,$i));
}
/** Keyword fallback is a distinct source, not a claim of Browse Node membership. */
function df_portal_natale_keyword_plan(array $plan): array {
    unset($plan['browse_node_id']);
    $plan['terms']=$plan['_df_natale_fallback_terms']??df_portal_natale_terms('IT');
    unset($plan['_df_natale_fallback_terms']);
    $plan['reason']='keyword_fallback';
    $plan['strict_verified']=false;
    return $plan;
}

/** Reserve one SearchItems slot for keyword fallback when possible. In Economy
 * a failed node attempt schedules the keyword for the next eligible request. */
function df_portal_natale_search(array $plan, int $maxQueries, bool $nodeUsable, bool $keywordPending, callable $search): array {
    $maxQueries=max(1,$maxQueries);
    if ($nodeUsable && !$keywordPending) {
        $nodeQueries=max(1,$maxQueries-1);
        $raw=df_portal_collection_collect_results($plan['terms'],$nodeQueries,'aps',$plan,$search);
        $items=df_portal_collection_normalize_items($raw,$plan);
        if ($items) return ['items'=>$items,'origin'=>'node','pending'=>false];
        $maxQueries-=$nodeQueries;
        if ($maxQueries<1) return ['items'=>[],'origin'=>'','pending'=>true];
    }
    $fallback=df_portal_natale_keyword_plan($plan);
    $raw=df_portal_collection_collect_results($fallback['terms'],$maxQueries,'aps',$fallback,$search);
    return ['items'=>df_portal_collection_normalize_items($raw,$fallback),'origin'=>'keyword','pending'=>false];
}

/** A failed node attempt must give the next eligible request to the keyword.
 * This is a persistent pending marker, not a time-limited permission: a page
 * with sparse visits must not repeatedly spend its only slot on the node. */
function df_portal_natale_keyword_pending(?DF_PortalStateMutation $markerState=null, ?DF_PortalCommercialStateDispatch $dispatch=null): bool {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    $path=df_portal_collection_api_cache('natale').'.keyword';
    $markerState??=$dispatch->mutation($path);
    $markerState->assertLegacyPath($path);
    $marker=$markerState->readNumber(32);
    return $marker>0 && $marker<=time()+1800;
}

function df_portal_collection_api_cache(string $slug): string {
    return DF_PortalCatalogQuery::collectionPath($slug);
}

/** Convert only confirmed Amazon API items, with independently verified price
 * and discount thresholds. Never turn editorial imagery into product imagery. */
function df_portal_collection_normalize_items(array $rawItems, array $plan): array {
    $out = []; $seen = [];
    foreach ($rawItems as $item) {
        if (!is_array($item)) continue;
        $asin = strtoupper(trim((string)($item['asin'] ?? '')));
        $image = (string)($item['image'] ?? '');
        $url = (string)($item['url'] ?? '');
        $title = trim((string)($item['title'] ?? ''));
        $price = (array)($item['price'] ?? []);
        $amount = $price['amount'] ?? null;
        $currency = strtoupper((string)($price['currency'] ?? ''));
        $discount = (int)($item['saving_percent'] ?? 0);
        $at = strtotime((string)($price['retrievedAt'] ?? ''));
        if (preg_match('/^[A-Z0-9]{10}$/D', $asin) !== 1 || isset($seen[$asin])
            || $title === '' || !df_portal_offers_valid_url($url,'IT')
            || !df_portal_offers_valid_image($image)
            || $at === false || $at > time() || time()-$at > 3300
            || $currency !== 'EUR' || !is_numeric($amount) || !is_finite((float)$amount)
            || (float)$amount <= 0 || trim((string)($price['display'] ?? '')) === ''
            || $discount < (int)$plan['min_discount'] || $discount > 99) continue;
        if (isset($plan['max_price']) && (float)$amount >= (float)$plan['max_price']) continue;
        $special = (string)($plan['special'] ?? 'none');
        if ($special === 'lightning' && strtoupper((string)($item['offer_type'] ?? '')) !== 'LIGHTNINGDEAL') continue;
        if ($special === 'prime_access' && !in_array(strtoupper((string)($item['deal_access_type'] ?? '')), ['PRIME_EXCLUSIVE','PRIMEEARLYACCESS'], true)) continue;
        $seen[$asin] = true;
        $review = (array)($item['customerReviews'] ?? []);
        $reviewLink = (string)($review['link'] ?? '');
        $out[] = [
            'rank'=>0,'id'=>$asin,'asin'=>$asin,'verified'=>true,'preview'=>false,
            'title'=>$title,'image'=>$image,'image_alt'=>$title,'url'=>$url,
            'discount'=>$discount>0?'-'.$discount.'%':'','discount_pct'=>$discount,
            'price'=>(string)$price['display'],'old_price'=>(string)($item['old_price'] ?? ''),
            'merchant'=>(string)($item['merchant'] ?? ''),
            'deal_badge'=>(string)($item['deal_badge'] ?? ''),
            'offer_type'=>(string)($item['offer_type'] ?? ''),
            'deal_access_type'=>(string)($item['deal_access_type'] ?? ''),
            'review_rating'=>(float)($item['review_rating'] ?? 0),
            'review_count'=>(int)($item['review_count'] ?? 0),
            'review_link'=>df_portal_offers_valid_review_url($reviewLink, 'IT') ? $reviewLink : '',
            'retrieved_at'=>$at,
        ];
    }
    usort($out, static fn($a,$b): int => ((int)$b['discount_pct'] <=> (int)$a['discount_pct']) ?: strcmp($a['asin'],$b['asin']));
    foreach ($out as $i => &$item) $item['rank'] = $i + 1;
    unset($item);
    return array_slice($out,0,50);
}

function df_portal_collection_cached(string $slug,string $market='IT'): array {
    if($market!=='IT') {require_once __DIR__.'/PortalThematicAlternatives.php';return df_portal_international_collection_cached($slug,$market);}
    return DF_PortalCatalogQuery::collectionLegacy($slug);
}

/** Share the exact legacy envelope, provenance and TTL checks with staging. */
function df_portal_collection_cached_entry(string $slug,?array $entry): array {
    if (!is_array($entry) || ($entry['schema'] ?? null) !== 3 || ($entry['source'] ?? '') !== 'creators-api'
        || ($entry['market'] ?? '') !== 'IT' || ($entry['collection'] ?? '') !== $slug) return [];
    $at = (int)($entry['fetched_at'] ?? 0);
    if ($at <= 0 || $at > time() || time()-$at > 3300) return [];
    $plan = df_portal_collection_search_plan($slug);
    if (empty($plan['supported'])) return [];
    $nataleOrigin='';
    if ($slug==='natale') {
        if (($entry['browse_node_id']??null)===$plan['browse_node_id'] && !array_key_exists('search_keyword',$entry)) $nataleOrigin='node';
        elseif (($entry['search_keyword']??null)==='Natale' && !array_key_exists('browse_node_id',$entry)) {
            $nataleOrigin='keyword';$plan=df_portal_natale_keyword_plan($plan);
        } else return [];
    } elseif ($slug==='natale-keyword') {
        if (($entry['search_keyword']??null)!=='Natale' || array_key_exists('browse_node_id',$entry)) return [];
        $nataleOrigin='keyword';
    } elseif (isset($plan['browse_node_id']) && ($entry['browse_node_id']??null)!==$plan['browse_node_id']) return [];
    $items = (array)($entry['items'] ?? []);
    // Revalidate all essential requirements even when data came from our own cache.
    $valid=array_values(array_filter($items, static function($p) use($plan): bool {
        if (!is_array($p) || empty($p['verified']) || !empty($p['preview'])) return false;
        $observed = (int)($p['retrieved_at'] ?? 0);
        if ($observed <= 0 || $observed > time() || time()-$observed > 3300) return false;
        if (!preg_match('/^[A-Z0-9]{10}$/D', (string)($p['asin'] ?? ''))
            || !df_portal_offers_valid_url((string)($p['url'] ?? ''),'IT')
            || !df_portal_offers_valid_image((string)($p['image'] ?? ''))
            || trim((string)($p['price'] ?? '')) === '') return false;
        if ((isset($plan['browse_node_id']) || ($plan['reason']??'')==='keyword_fallback') && (int)$plan['min_discount']===0 && (string)($p['discount']??'')===''  && (int)($p['discount_pct']??0)===0) { /* Valid priced product without advertised discount. */ }
        elseif (!preg_match('/^-(\d{1,2})%$/D',(string)($p['discount'] ?? ''),$m) || (int)$m[1] < (int)$plan['min_discount'] || (int)$m[1]===0) return false;
        if (($plan['special'] ?? '') === 'lightning' && strtoupper((string)($p['offer_type'] ?? '')) !== 'LIGHTNINGDEAL') return false;
        if (($plan['special'] ?? '') === 'prime_access' && !in_array(strtoupper((string)($p['deal_access_type'] ?? '')), ['PRIME_EXCLUSIVE','PRIMEEARLYACCESS'], true)) return false;
        if (isset($plan['max_price'])) {
            $amount=df_portal_collection_eur_price((string)$p['price']);
            if ($amount===null || $amount >= (float)$plan['max_price']) return false;
        }
        return true;
    }));
    if ($nataleOrigin!=='') foreach($valid as &$item) $item['_df_natale_origin']=$nataleOrigin;
    unset($item);
    return $valid;
}

/** Skip exhausted terms only on an explicit upstream total; never infer from
 * normalized item count. Unused slots are not reassigned to other terms.
 */
function df_portal_collection_collect_results(array $terms, int $maxQueries, string $categoryAlias, array $plan, callable $search): array {
    if (!$terms) return [];
    $raw = []; $exhausted = [];
    for ($i = 0; $i < $maxQueries; $i++) {
        $index = $i % count($terms);
        if (isset($exhausted[$index])) continue;
        $term = (string)$terms[$index];
        $page = intdiv($i, count($terms)) + 1;
        $criteria = ['market'=>'IT','q'=>$term,'category'=>$categoryAlias,'discount'=>(int)$plan['min_discount'],'page'=>$page];
        if (isset($plan['browse_node_id'])) $criteria['browseNodeId']=$plan['browse_node_id'];
        if (($plan['special']??'none')!=='none') $criteria['_df_require_full_resources']=true;
        if (isset($plan['max_price'])) $criteria['maxPrice'] = max(1,(int)round(((float)$plan['max_price'])*100)-1);
        $res = $search($criteria);
        if (empty($res['ok'])) break;
        foreach ((array)($res['items'] ?? []) as $item) $raw[] = $item;
        $total = $res['total'] ?? null;
        if (($res['total_known'] ?? false) === true && is_int($total) && $total >= 0 && $total <= $page * 10) $exhausted[$index] = true;
    }
    return $raw;
}

/** Shared marker transition after the real Natale search decision. */
function df_portal_natale_apply_marker(DF_PortalStateMutation $marker,callable $retryState,bool $pending,int $interval): void {
    if($pending){
        $delay=max(60,min(900,$interval));
        if($marker->writeNumber(time()+1800,time())!==false)$retryState()->writeNumber(time()+$delay,time());
    }else $marker->consumeKeyword();
}

function df_portal_collection_refresh(string $slug,?DF_PortalStateMutation $retryState=null, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    $retryState?->assertLegacyPath(df_portal_collection_api_cache($slug).'.retry');
    $plan=df_portal_collection_search_plan($slug);
    if (empty($plan['supported']) || !df_portal_offers_api_enabled('IT')) return [];
    require_once dirname(__DIR__) . '/modules/search-engine/shared/AffiliateTags.php';
    require_once dirname(__DIR__) . '/modules/search-engine/providers/CreatorsApiProvider.php';
    $creators = df_portal_creator_options(true);
    $creators['_df_application']='Collezioni';
    $markets=df_affiliate_market_catalog('search');
    if (empty($markets['IT']['tag'])) return [];
    $provider=new DF_CreatorsApiProvider($creators,$markets);
    // Economy mode caps the whole portal refresh at one SearchItems invocation.
    $maxQueries=df_portal_refresh_query_limit('max_collection_queries_per_refresh', 4, 6);
    $terms=(array)($plan['terms'] ?? []);
    // Rotate multi-term searches across cache windows without consuming more quota.
    if (count($terms)>1) {
        $offset=intdiv(time(),3300)%count($terms);
        $terms=array_merge(array_slice($terms,$offset),array_slice($terms,0,$offset));
    }
    $categoryAlias='aps';
    $categorySlug=(string)($plan['category'] ?? '');
    if ($categorySlug!=='') {
        foreach (df_portal_amazon_categories('') as $cat) {
            if ((string)($cat['slug'] ?? '') !== $categorySlug) continue;
            $index=(string)($cat['amazon_index'] ?? '');
            $alias=array_search($index,(array)($creators['search_indexes']['IT'] ?? []),true);
            if (is_string($alias) && $alias!=='') $categoryAlias=$alias;
            break;
        }
    }
    $search=static fn(array $criteria): array => df_portal_catalog_search($provider,$criteria,true);
    $provenance=[];
    $nataleOrigin='';
    if ($slug==='natale') {
        $cache=df_portal_collection_api_cache($slug);
        $pendingPath=$cache.'.keyword';
        $markerState=$dispatch->mutation($pendingPath);
        $pending=df_portal_natale_keyword_pending($markerState, dispatch:$dispatch);
        $nodeUsable=false;
        if (!$pending && !empty($creators['features']['browse_nodes']) && !empty($creators['features']['search_refinements'])) {
            $stateDir=(string)($creators['_test_state_directory']??dirname(__DIR__).'/modules/search-engine/runtime/state');
            $registry=new DF_BrowseNodeRegistry($stateDir.'/creators-browse-nodes.json',(array)($creators['browse_nodes']??[]));
            $nodeUsable=$registry->isUsable('IT',$plan['browse_node_id']);
            // Never spend the only Economy request on verification instead of products.
            // Outside Economy keep automatic node verification, reserving a search slot.
            if (!$nodeUsable && $maxQueries>1) {
                require_once dirname(__DIR__).'/modules/search-engine/services/BrowseNodeService.php';
                $config=DF_ConfigRegistry::load('providers');$config['creators']=df_portal_creator_options(true);
                try {(new DF_BrowseNodeService($config,$markets))->verify('IT',[$plan['browse_node_id']]);}
                catch(Throwable $e){error_log('DealFinder Natale node verification failed');}
                $maxQueries--;
                $nodeUsable=$registry->isUsable('IT',$plan['browse_node_id']);
            }
        }
        $plan['terms']=$terms;
        $diag=$dispatch->structuredRead(df_portal_catalog_diag_path('collection-main','natale','IT'));
        $plan['_df_natale_fallback_terms']=df_portal_natale_rotate_terms(df_portal_natale_terms('IT'),is_array($diag)?$diag:[]);
        $result=df_portal_natale_search($plan,$maxQueries,$nodeUsable,$pending,$search);
        $items=$result['items'];$nataleOrigin=$result['origin'];
        df_portal_natale_apply_marker($markerState,static function()use(&$retryState,$dispatch,$cache){return $retryState??=$dispatch->mutation($cache.'.retry');},$result['pending'],(int)(df_portal_refresh_settings()['min_market_refresh_interval_seconds']??15));
        $provenance=$nataleOrigin==='node'?['browse_node_id'=>$plan['browse_node_id']]:['search_keyword'=>'Natale','search_terms'=>array_values(array_unique(array_filter(array_column(df_portal_catalog_last_attempt(),'keyword'),static fn($q)=>in_array($q,df_portal_natale_terms('IT'),true))))];
    } else {
        $raw=df_portal_collection_collect_results($terms,$maxQueries,$categoryAlias,$plan,$search);
        $items=df_portal_collection_normalize_items($raw,$plan);
        if ($slug==='natale-keyword') {$provenance=['search_keyword'=>'Natale'];$nataleOrigin='keyword';}
    }
    if ($items) {
        $cache=df_portal_collection_api_cache($slug);
        if (is_dir(dirname($cache)) && is_writable(dirname($cache))) {
            $encoded=df_portal_collection_snapshot_payload($slug,$items,time(),$provenance);
            if (is_string($encoded)) DF_PortalSnapshotStorage::instance()->write($cache,$encoded,'df-coll-',time());
        }
    }
    if ($nataleOrigin!=='') foreach($items as &$item) $item['_df_natale_origin']=$nataleOrigin;
    unset($item);
    return $items;
}

/** Avoid request storms: one locked refresh per collection at most every 30 min. */
function df_portal_collection_related_category_items(string $slug, array $plan, ?callable $readCategoryDeals=null): array {
    $special = (string)($plan['special'] ?? 'none');
    if ($special === 'lightning' || $special === 'prime_access') return [];
    $category = (string)($plan['category'] ?? '');
    if ($category === '') return [];
    // A broad department cannot establish a specific smartphone/home cinema theme.
    if (in_array($slug, ['top-smartphone','top-homecinema'], true)) return [];
    $items = ($readCategoryDeals??df_portal_collection_cached_category_deals(...))($category);
    if (!$items) return [];
    $maxPrice = isset($plan['max_price']) ? (float)$plan['max_price'] : null;
    $minDiscount = (int)($plan['min_discount'] ?? 0);
    $filtered = [];
    foreach ($items as $item) {
        if (!is_array($item) || empty($item['verified']) || !empty($item['preview'])) continue;
        $discount = (int)($item['discount_pct'] ?? 0);
        if ($discount < $minDiscount || !df_portal_collection_is_discounted($item)) continue;
        if ($maxPrice !== null) {
            $amount = df_portal_collection_eur_price((string)($item['price'] ?? ''));
            if ($amount === null || $amount >= $maxPrice) continue;
        }
        $filtered[] = $item;
    }
    return array_slice($filtered, 0, 24);
}

function df_portal_collection_merge_items(array ...$groups): array {
    $merged = [];
    $seen = [];
    foreach ($groups as $group) {
        foreach ($group as $item) {
            if (!is_array($item)) continue;
            $asin = strtoupper(trim((string)($item['asin'] ?? '')));
            if ($asin === '' || isset($seen[$asin])) continue;
            $seen[$asin] = true;
            $merged[] = $item;
        }
    }
    usort($merged, static fn($a,$b): int => ((int)($b['discount_pct'] ?? 0) <=> (int)($a['discount_pct'] ?? 0)) ?: strcmp((string)($a['asin'] ?? ''), (string)($b['asin'] ?? '')));
    foreach ($merged as $i => &$item) $item['rank'] = $i + 1;
    unset($item);
    return array_slice($merged, 0, 50);
}

/** Reuse only the already approved, fresh collection/category pool. No API calls. */
function df_portal_collection_available_items(string $slug, array $plan, ?string &$origin = null, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    return df_portal_collection_available_read($slug,$plan,$origin,df_portal_collection_cached(...),static fn()=>df_portal_natale_keyword_items(dispatch:$dispatch),df_portal_collection_cached_category_deals(...),df_portal_collection_cached_pool(...));
}
/** Shared selection; supplied readers have no publication authority. */
function df_portal_collection_available_read(string $slug,array $plan,?string &$origin,callable $readCollection,callable $readKeyword,callable $readCategoryDeals,callable $readPool): array {
    $cached=$readCollection($slug);
    if ($slug==='natale' && (!$cached || ($cached[0]['_df_natale_origin']??'')==='keyword')) {
        $cached=df_portal_collection_merge_items($cached,$readKeyword());
    }
    $related = df_portal_collection_related_category_items($slug, $plan,$readCategoryDeals);
    if (in_array($slug, ['sotto-20','sotto-50','sotto-100','oltre-30'], true)) {
        // These criteria are numerical, not an Amazon promotion membership claim.
        $related = df_portal_collection_merge_items($related, array_values(array_filter(
            $readPool($slug), static function (array $item) use($plan): bool {
                if ((int)$item['discount_pct'] < (int)$plan['min_discount']) return false;
                $amount = df_portal_collection_eur_price((string)$item['price']);
                return !isset($plan['max_price']) || ($amount !== null && $amount < (float)$plan['max_price']);
            }
        )));
    }
    $origin=$cached?($related?'mixed_hit':'hit'):($related?'related_hit':null);
    return df_portal_collection_merge_items($cached, $related);
}

function df_portal_collection_offers(string $slug, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    $plan=df_portal_collection_search_plan($slug);
    if (empty($plan['supported']) || !df_portal_offers_api_enabled('IT')) return [];
    $origin=null;
    $readAvailable = static function()use($slug,$plan,&$origin, $dispatch):array {
        return DF_PortalSnapshotReader::pass(static function()use($slug,$plan,&$origin, $dispatch):array { return df_portal_collection_available_items($slug,$plan,$origin, dispatch:$dispatch); });
    };
    $available = $readAvailable();
    if ($available) return $available;
    if (!df_portal_refresh_is_requested()) return [];
    $cache=df_portal_collection_api_cache($slug);
    if (!is_dir(dirname($cache)) || !is_writable(dirname($cache))) return [];
    $handle=DF_PortalBusinessLockOwner::open($cache.'.lock');
    if ($handle===false) return [];
    try {
        if (!DF_PortalBusinessLockOwner::acquire($handle,$cache.'.lock')) return [];
        $available = $readAvailable();
        if ($available) return $available;
        $retry=$cache.'.retry';
        $retryState=$dispatch->mutation($retry);
        $next=$retryState->readNumber();
        if (time()<$next) {df_portal_catalog_gate('collection-main',$slug,'IT','route_retry',$next, dispatch:$dispatch);return [];}
        return df_portal_with_refresh_slot('IT', static function () use($slug, $retryState, $dispatch): array {
            return df_portal_collection_retry_work($retryState,$dispatch,
                static fn()=>df_portal_collection_refresh($slug,$retryState, dispatch:$dispatch),
                static fn()=>$slug==='natale' && df_portal_natale_keyword_pending(dispatch:$dispatch),
                (int)(df_portal_refresh_settings()['min_market_refresh_interval_seconds']??15),
                static function(array $items,int $next)use($slug,$dispatch):void{
                    $snapshot=df_portal_collection_api_cache($slug);$stored=df_portal_collection_cached($slug);
                    df_portal_catalog_record('collection-main',$slug,'IT',count($items),$items?($stored?'snapshot_available':'snapshot_not_available'):'no_items',$next,$snapshot, dispatch:$dispatch);
                });
        }, $readAvailable,['collection-main',$slug],static fn()=>$retryState->readyForSlot(time()), dispatch:$dispatch);
    } catch (DF_PortalSqlStateException $e) {error_log('DealFinder commercial state not confirmed');return [];} finally {
        DF_PortalBusinessLockOwner::close($handle);
    }
}

/** Shared primary collection retry and finalization; no new lock acquisition. */
function df_portal_collection_retry_work(DF_PortalStateMutation $retry,DF_PortalCommercialStateDispatch $dispatch,callable $provider,callable $pending,int $interval,callable $record): array {
    $retry->assertForDispatch($dispatch);
    $now=time();if(!$retry->reserveNumber($now,$now+1800))return [];
    df_portal_catalog_trace_reset();
    try{
        $dispatch->assertAvailable();$items=df_portal_collection_merge_items($provider());$dispatch->assertAvailable();
        $delay=df_portal_catalog_retry_delay($dispatch);if($pending())$delay=min($delay,max(60,min(900,$dispatch->scopedRefreshInterval()??$interval)));
        $next=time()+$delay;$retry->writeNumber($next,time());$record($items,$next);$dispatch->assertAvailable();return $items;
    }catch(Throwable $e){if($dispatch->isIsolatedSql()){$dispatch->fail($e);throw $e;}error_log('DealFinder collections API refresh failed');return [];}
}

/** Compatibility for callers from v2.8.9. */
function df_portal_collection_related(string $slug): array {
    return df_portal_collection_offers($slug);
}

/** Only real, positive, consistently recorded savings are eligible as alternatives. */
function df_portal_collection_is_discounted(array $item): bool {
    $discount = (int)($item['discount_pct'] ?? 0);
    $amount = df_portal_collection_eur_price((string)($item['price'] ?? ''));
    return !empty($item['verified']) && empty($item['preview'])
        && $discount >= 1 && $discount <= 99 && (string)($item['discount'] ?? '') === '-'.$discount.'%'
        && $amount !== null && $amount > 0;
}

/** Keep the freshest observation per ASIN and rank by savings. No provider calls. */
function df_portal_collection_cached_deals(array ...$groups): array {
    $byAsin = [];
    foreach ($groups as $group) foreach ($group as $item) {
        if (!is_array($item) || !df_portal_collection_is_discounted($item)) continue;
        $asin = (string)$item['asin'];
        if (!isset($byAsin[$asin]) || (int)$item['retrieved_at'] > (int)$byAsin[$asin]['retrieved_at']) $byAsin[$asin] = $item;
    }
    $items = array_values($byAsin);
    usort($items, static fn($a,$b): int => ((int)$b['discount_pct'] <=> (int)$a['discount_pct']) ?: strcmp($a['asin'],$b['asin']));
    return $items;
}

function df_portal_collection_cached_category_deals(string $category): array {
    return df_portal_collection_category_deals_read($category,df_portal_category_read_cache(...),df_portal_collection_cached(...));
}
function df_portal_collection_category_deals_read(string $category,callable $readCategory,callable $readCollection): array {
    if ($category === '') return [];
    $groups = [$readCategory('IT', $category)];
    // Only reuse saved collection results whose plan actually targets this department.
    foreach (df_portal_collection_groups() as $group) foreach ($group['links'] as $link) {
        $slug = (string)$link['slug'];
        if ((df_portal_collection_criteria($slug)['category'] ?? null) === $category) $groups[] = $readCollection($slug);
    }
    return df_portal_collection_cached_deals(...$groups);
}

/** Legacy Italian collection pool. International collections use isolated thematic caches.
 * Do not mix marketplaces or use API results from unauthorized storefronts.
 */
function df_portal_collection_cached_pool(string $excludeSlug = ''): array {
    return df_portal_collection_pool_read($excludeSlug,df_portal_offers_cached(...),df_portal_category_read_cache(...),df_portal_collection_cached(...));
}
function df_portal_collection_pool_read(string $excludeSlug,callable $readHome,callable $readCategory,callable $readCollection): array {
    $groups = [$readHome('IT')];
    foreach (df_portal_amazon_categories('') as $category) $groups[] = $readCategory('IT', (string)$category['slug']);
    foreach (df_portal_collection_groups() as $group) foreach ($group['links'] as $link) {
        $slug = (string)$link['slug'];
        if ($slug !== $excludeSlug) $groups[] = $readCollection($slug);
    }
    return df_portal_collection_cached_deals(...$groups);
}

/** Dedicated keyword source; never infer thematic provenance from a title or a generic pool. */
function df_portal_natale_keyword_items(?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    return df_portal_natale_keyword_pool(
        df_portal_collection_cached('natale'),df_portal_collection_cached('natale-keyword'),
        static fn()=>df_portal_offers_api_enabled('IT'),static fn(array $criteria)=>df_portal_catalog_cached_search($criteria,true),
        static function(array $fresh,array $criteria,array $cached)use($dispatch):void{
            if(df_portal_refresh_is_requested()){
                df_portal_catalog_trace_reset();df_portal_catalog_trace($criteria,$cached);
                df_portal_catalog_record('collection-main','natale','IT',count($fresh),'compatible_cache',null, dispatch:$dispatch);
            }
        });
}

/** Read-only compatible cache selection, with explicit IO boundaries. */
function df_portal_natale_keyword_pool(array $primary,array $archive,callable $enabled,callable $cachedSearch,callable $record): array {
    $primary=array_values(array_filter($primary,static fn(array $p):bool=>($p['_df_natale_origin']??'')==='keyword'));
    $items=df_portal_collection_merge_items($primary,$archive);
    if(count($items)>=10||!$enabled())return $items;
    $plan=df_portal_natale_keyword_plan(df_portal_collection_search_plan('natale'));
    $criteria=['market'=>'IT','q'=>'Natale','category'=>'aps','discount'=>0,'page'=>1];
    $cached=$cachedSearch($criteria);
    if($cached){
        $fresh=df_portal_collection_normalize_items((array)$cached['items'],$plan);
        foreach($fresh as &$item)$item['_df_natale_origin']='keyword';unset($item);
        $items=df_portal_collection_merge_items($items,$fresh);
        if($fresh)$record($fresh,$criteria,$cached);
    }
    return $items;
}

/** Leave up to ten verified keyword products for the alternatives section,
 * retaining at least five main products when available. Discount is optional
 * for a keyword result. Node results always remain intact. */
function df_portal_natale_primary_items(array $items): array {
    if (($items[0]['_df_natale_origin']??'')!=='keyword' || count($items)<=5) return $items;
    return array_slice($items,0,max(5,count($items)-10));
}

/** Alternative offers: one clearly labelled tier, never presented as a match.
 * This method must remain read-only: no call to *_offers(), *_load() or *_refresh().
 */
function df_portal_collection_alternatives(string $slug,array $excludeAsins=[], ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    return DF_PortalSnapshotReader::pass(static fn(): array => df_portal_collection_alternatives_read($slug,$excludeAsins, dispatch:$dispatch));
}

function df_portal_collection_alternatives_read(string $slug,array $excludeAsins=[], ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    $empty = ['kind'=>'','items'=>[]];
    if (df_portal_collection_by_slug($slug) === null || !df_portal_offers_api_enabled('IT')) return $empty;
    return df_portal_collection_alternatives_select($slug,$excludeAsins,static fn()=>df_portal_natale_keyword_items(dispatch:$dispatch),df_portal_collection_cached_pool(...),static fn($category,$exclude)=>df_portal_catalog_category_alternatives_read('IT',$category,false,$exclude));
}
function df_portal_collection_alternatives_select(string $slug,array $excludeAsins,callable $readKeyword,callable $readPool,callable $readCategoryAlternatives): array {
    $empty=['kind'=>'','items'=>[]];
    if ($slug==='natale') {
        $items=df_portal_catalog_exclude_asins($readKeyword(),$excludeAsins);
        return $items ? ['kind'=>'keyword','items'=>array_slice($items,0,11)] : $empty;
    }
    $criteria = df_portal_collection_criteria($slug);
    $category = (string)($criteria['category'] ?? '');
    $exclude=static fn(array $items):array=>df_portal_catalog_exclude_asins($items,$excludeAsins);
    if (in_array($slug, ['top-smartphone','top-homecinema','regali-30'], true)) {
        $items = array_values(array_filter($exclude($readPool($slug)), static fn(array $item): bool => df_portal_specific_topic_matches($slug, (string)($item['title'] ?? ''))));
        return $items ? ['kind'=>'similar','items'=>array_slice($items,0,10)] : $empty;
    }
    if ($category !== '') {
        $same = $readCategoryAlternatives($category,$excludeAsins);
        if ($same) return ['kind'=>'category','items'=>array_slice($same,0,10)];
        return $empty; // Never replace a themed collection with unrelated departments.
    }
    $pool = $exclude($readPool($slug));
    if (isset($criteria['max_price'])) {
        $max = (float)$criteria['max_price'];
        $near = array_values(array_filter($pool, static function (array $item) use($max): bool {
            $amount = df_portal_collection_eur_price((string)$item['price']);
            return $amount !== null && $amount <= $max * 1.2;
        }));
        return $near ? ['kind'=>'similar','items'=>array_slice($near,0,10)] : $empty;
    }
    if (isset($criteria['min_discount'])) {
        $floor=max(1,(int)$criteria['min_discount']-10);
        $pool=array_values(array_filter($pool,static fn(array $item):bool => (int)$item['discount_pct'] >= $floor));
    }
    return $pool ? ['kind'=>'general','items'=>array_slice($pool,0,10)] : $empty;
}


/** Narrow topics cannot be inferred from a broad department. Prefer no result to an unrelated card. */
function df_portal_specific_topic_matches(string $slug, string $title): bool {
    $patterns = [
        'top-smartphone' => ['~\b(?:smartphone|cellulare|telefon[oi] cellular[ei]|mobile phones?|handy|téléphones? mobiles?|teléfonos? móviles?|mobiele telefoons?|smartfony?|iphone|galaxy\s+[asz]\d{1,3}|pixel\s+\d{1,2}|redmi\s+(?:note\s+)?\d{1,2})\b~iu', '~\b(?:custodi[ae]|cover|pellicol[ae]|cav[oi]|caricabatterie|support[oi]|adattator[ei]|ricambi[oi]|protezione|compatibile|vetro temperato|auricolari|holder|case|charger|screen protector|stand|power bank|hülle|schutzfolie|ladegerät|coque|chargeur|funda|cargador|hoesje|oplader|etui|ładowarka)\b~iu'],
        'top-homecinema' => ['~\b(?:televisor[ei]|television|fernseher|téléviseur|televisie|telewizor|heimkino|smart\s*tv|tv\s*(?:led|oled|qled|4k)|home\s*cinema|soundbar|proiettor[ei]|videoproiettor[ei])\b~iu','~\b(?:custodi[ae]|cover|cav[oi]|support[oi]|staff[ae]|telecomand[oi]|adattator[ei]|ricambi[oi]|compatibile)\b~iu'],
        'regali-30' => ['~\b(?:regal[oi]|idea regalo|confezione regalo|gift sets?|geschenksets?|coffrets? cadeaux?|sets? de regalo|cadeausets?|zestawy prezentowe)\b~iu','~\b(?:carta regalo|biglietto regalo)\b~iu'],
    ];
    if (!isset($patterns[$slug])) return false;
    return preg_match($patterns[$slug][0], $title) === 1 && preg_match($patterns[$slug][1], $title) === 0;
}

/** Validate savings without assuming an EUR price display (UK/PL are not EUR). */
function df_portal_catalog_discount_pool(array ...$groups): array {
    $byAsin = [];
    foreach ($groups as $group) foreach ($group as $item) {
        if (!is_array($item) || empty($item['verified']) || !empty($item['preview'])) continue;
        $discount = (int)($item['discount_pct'] ?? 0);
        $asin = (string)($item['asin'] ?? '');
        $at = (int)($item['retrieved_at'] ?? 0);
        if ($discount < 1 || $discount > 99 || ($item['discount'] ?? '') !== '-'.$discount.'%' || trim((string)($item['price'] ?? '')) === '' || trim((string)($item['title'] ?? '')) === '' || !preg_match('/^[A-Z0-9]{10}$/D',$asin) || $at <= 0 || $at > time() || time()-$at > 3300) continue;
        if (!isset($byAsin[$asin]) || $at > (int)$byAsin[$asin]['retrieved_at']) $byAsin[$asin] = $item;
    }
    $items = array_values($byAsin);
    usort($items,static fn(array $a,array $b):int => ((int)$b['discount_pct'] <=> (int)$a['discount_pct']) ?: strcmp($a['asin'],$b['asin']));
    return $items;
}

/** Portal Home records its actual query theme. Match exact known themes, not arbitrary title words. */
function df_portal_home_theme_category(string $market, string $theme): string {
    $keys=['elettronica','casa','sport','cura-persona','giocattoli','informatica','fai-da-te','moda','elettrodomestici','auto-moto','animali','ufficio'];
    $terms=[
        'IT'=>['elettronica','casa e cucina','sport fitness','cura personale','giocattoli','informatica','fai da te','moda','elettrodomestici','auto accessori','animali domestici','ufficio'],
        'DE'=>['Elektronik','Haushalt Küche','Sport Fitness','Körperpflege','Spielzeug','Computer Zubehör','Heimwerken','Mode','Haushaltsgeräte','Auto Zubehör','Tierbedarf','Büro'],
        'FR'=>['électronique','maison cuisine','sport fitness','soins beauté','jouets','informatique','bricolage','mode','électroménager','accessoires voiture','animaux','bureau'],
        'ES'=>['electrónica','hogar cocina','deporte fitness','cuidado personal','juguetes','informática','bricolaje','moda','electrodomésticos','accesorios coche','mascotas','oficina'],
        'UK'=>['electronics','home kitchen','sports fitness','personal care','toys','computer accessories','DIY tools','fashion','appliances','car accessories','pet supplies','office'],
        'NL'=>['elektronica','huis keuken','sport fitness','persoonlijke verzorging','speelgoed','computer accessoires','gereedschap','mode','huishoudapparaten','auto accessoires','huisdieren','kantoor'],
        'PL'=>['elektronika','dom kuchnia','sport fitness','pielęgnacja','zabawki','komputer akcesoria','narzędzia','moda','AGD','akcesoria samochodowe','artykuły dla zwierząt','biuro'],
    ];
    $i=array_search($theme,$terms[$market]??[],true);
    return $i===false ? '' : $keys[$i];
}

/** Detect explicit toy context before reusing a product in a non-toy department.
 * This is a conservative lexical veto, not a complete taxonomy classifier.
 * Character names/brands alone are not exclusions (e.g. Frozen T-shirt).
 */
function df_portal_category_title_conflicts(string $category,string $title): bool {
    if (!in_array($category,['moda','abbigliamento','scarpe-borse','elettronica','informatica','casa','cucina','elettrodomestici','sport','gaming','strumenti-musicali','fai-da-te','orologi','gioielli','valigeria'],true)) return false;
    $toy='bambol[ae]|giocattol[oi]|dolls?|toys?|puppen?|spielzeug|poupées?|jouets?|muñecas?|juguetes?|poppen|speelgoed|lalk[aię]|lalek|zabawk[aię]|zabawek';
    // Real apparel printed with a character or toy image is not the toy itself.
    $print='(?:magliett[ae]|t-shirt|felp[ae]|sweatshirt|hoodie|shirt|pullover|camiseta|sudadera|koszulka|bluza|trui)\b.{0,80}\b(?:stampa|print|motivo|motif|estampad[oa]|aufdruck|nadruk|opdruk)\b';
    if (in_array($category,['moda','abbigliamento'],true) && preg_match('~'.$print.'~iu',$title)===1
        && preg_match('~\b(?:per|for|für|pour|para|voor|dla)\s+(?:una?\s+|a\s+|eine?\s+)?(?:'.$toy.')\b~iu',$title)!==1) return false;
    if(preg_match('~(?:^|[^\p{L}\p{N}])(?:'.$toy.')(?:$|[^\p{L}\p{N}])~iu',$title)===1) return true;
    // A garment with a gaming reference is not gaming hardware/software.
    if($category==='gaming' && preg_match('~(?:^|[^\p{L}\p{N}])(?:magliett[ae]|t-shirt|felp[ae]|hoodie|sweatshirt|camiseta|sudadera|koszulka|bluza|trui)(?:$|[^\p{L}\p{N}])~iu',$title)===1) return true;
    return false;
}

/** Conservative multilingual title evidence for an alternative from a different
 * snapshot. A query department alone is not evidence for a narrower category.
 * Unrecognised/ambiguous products are omitted, not assigned a category. */
function df_portal_category_title_matches(string $category, string $title): bool {
    if (df_portal_category_title_conflicts($category,$title)) return false;
    static $terms = [
        'elettronica'=>'smartphone|cellulare|iphone|smart tv|televisore|soundbar|auricolari|headphones|kopfhörer|écouteurs|auriculares|słuchawki|hoofdtelefoon|tablet',
        'moda'=>'abito|vestito|giacca|camicia|pantaloni|jeans|felpa|dress|jacket|kleid|robe|chaqueta|jurk|sukienka',
        'casa'=>'tenda oscurante|copripiumino|lenzuola|cuscino decorativo|tappeto|lampada da tavolo|libreria mobile|curtain|duvet cover|bettwäsche|housse de couette|funda nórdica|dekbedovertrek|pościel',
        'cucina'=>'padella|pentola|casseruola|friggitrice ad aria|frullatore|scolapasta|teglia|frying pan|saucepan|pfanne|poêle à frire|sartén|koekenpan|patelnia',
        'sport'=>'manubri palestra|tappetino yoga|racchetta tennis|pallone calcio|kettlebell|banda elastica fitness|dumbbells|yoga mat|tennis racket|hanteln|haltères|mancuernas|halterset|hantle',
        'giocattoli'=>'lego|playmobil|giocattolo|bambola|puzzle bambini|toy set|dollhouse|spielzeug|jouet|juguete|speelgoed|zabawka',
        'gaming'=>'playstation(?:\s*[45])?|ps[45]|xbox(?: series)?|nintendo switch(?:\s*2)?|videogioch[io]|videogame[s]?|video games?|gamepad|controller gaming|gaming controller|gaming headset|jeu[x]? vidéo[s]?|videojuego[s]?|spielkonsole|konsola do gier|gry komputerowe|steam deck',
        'bellezza'=>'crema viso|crema idratante|siero viso|mascara|rossetto|fondotinta|ombretto|face serum|face cream|lipstick|gesichtscreme|crème visage|rouge à lèvres|crema facial|gezichtscrème|krem do twarzy',
        'abbigliamento'=>'maglietta|camicia|pantaloni|jeans|felpa|giacca|t-shirt|sweatshirt|hose|chemise|pantalón|broek|koszulka',
        'elettrodomestici'=>'lavatrice|asciugatrice|lavastoviglie|frigorifero|congelatore|washing machine|dishwasher|refrigerator|waschmaschine|geschirrspüler|lave-linge|lave-vaisselle|lavadora|lavavajillas|wasmachine|pralka|zmywarka',
        'auto-moto'=>'tappetini auto|tergicristallo|casco moto|caricabatterie auto|car floor mats|wiper blade|motorcycle helmet|scheibenwischer|essuie-glace|limpiaparabrisas|ruitenwisser|wycieraczki',
        'prima-infanzia'=>'biberon|passeggino|seggiolino auto bambino|fasciatoio|ciuccio|baby bottle|stroller|baby monitor|kinderwagen|biberon bébé|cochecito|kinderwagen|wózek dziecięcy',
        'libri'=>'libro cartaceo|copertina rigida|copertina flessibile|paperback|hardcover|taschenbuch|livre broché|tapa blanda|paperback boek|książka w miękkiej oprawie',
        'informatica'=>'notebook|laptop|computer portatile|ssd|scheda madre|memoria ram|monitor pc|tastiera pc|motherboard|arbeitsspeicher|ordinateur portable|disque ssd|portátil|płyta główna',
        'musica-digitale'=>'album mp3|download mp3|digital music download|mp3-download|téléchargement mp3|descarga mp3|muziekdownload|pobieranie mp3',
        'libri-stranieri'=>'english edition|german edition|french edition|spanish edition|dutch edition|polish edition|edizione inglese|edizione tedesca|edizione francese|edizione spagnola|édition anglaise|englische ausgabe',
        'giardino'=>'tagliaerba|decespugliatore|tubo irrigazione|cesoie da giardino|lawn mower|garden hose|rasenmäher|tondeuse à gazon|cortacésped|grasmaaier|kosiarka',
        'buoni-regalo'=>'buono regalo amazon|amazon gift card|amazon geschenkgutschein|carte cadeau amazon|tarjeta regalo amazon|amazon cadeaukaart|karta podarunkowa amazon',
        'alimentari'=>'caffè in grani|pasta di semola|olio extravergine|biscotti|coffee beans|olive oil|kaffeebohnen|café en grains|aceite de oliva|koffiebonen|oliwa z oliwek',
        'handmade'=>'fatto a mano|realizzato a mano|handmade|handgefertigt|fait main|hecho a mano|handgemaakt|ręcznie wykonany',
        'cura-persona'=>'spazzolino elettrico|rasoio elettrico|testine rasoio|idropulsore|electric toothbrush|electric shaver|elektrische zahnbürste|brosse à dents électrique|cepillo eléctrico|elektrische tandenborstel|szczoteczka elektryczna',
        'industria'=>'micrometro|calibro digitale|pipetta graduata|microscopio laboratorio|digital caliper|micrometer|messschieber|pied à coulisse|calibre digital|schuifmaat|suwmiarka',
        'gioielli'=>'collana argento|orecchini argento|bracciale argento|anello oro|silver necklace|gold ring|silberkette|collier argent|collar plata|zilveren ketting|srebrny naszyjnik',
        'kindle'=>'kindle edition|edizione kindle|ebook kindle|kindle-ausgabe|édition kindle|edición kindle|kindle-editie|wydanie kindle',
        'illuminazione'=>'lampadina led|striscia led|lampada da tavolo|lampada da soffitto|led bulb|led strip|led-lampe|ampoule led|bombilla led|ledlamp|żarówka led',
        'valigeria'=>'valigia trolley|valigia cabina|bagaglio a mano|carry-on suitcase|cabin suitcase|handgepäckkoffer|valise cabine|maleta cabina|handbagagekoffer|walizka kabinowa',
        'app-giochi'=>'android app|fire tv app|appstore app|mobile app download|jeu mobile|juego móvil|mobiele app|aplikacja mobilna',
        'film-tv'=>'film blu-ray|film dvd|cofanetto dvd|blu-ray movie|dvd box set|dvd-film|film en blu-ray|película blu-ray|film blu-ray|film na dvd',
        'musica'=>'vinile 180|lp vinile|cd audio|audio cd|vinyl record|schallplatte|disque vinyle|disco de vinilo|vinylplaat|płyta winylowa',
        'strumenti-musicali'=>'chitarra acustica|chitarra elettrica|pianoforte digitale|tastiera musicale|acoustic guitar|digital piano|akustikgitarre|guitare acoustique|guitarra acústica|akoestische gitaar|gitara akustyczna',
        'ufficio'=>'carta a4|cartuccia stampante|toner stampante|raccoglitore anelli|printer paper|printer toner|druckerpapier|papier imprimante|papel impresora|printerpapier|papier do drukarki',
        'animali'=>'crocchette cane|crocchette gatto|lettiera gatto|guinzaglio cane|dog food|cat litter|hundefutter|nourriture chien|comida perro|hondenvoer|karma dla psa',
        'scarpe-borse'=>'scarpe running|sneakers|stivaletti|borsa a tracolla|running shoes|crossbody bag|laufschuhe|chaussures de course|zapatillas running|hardloopschoenen|buty do biegania',
        'software'=>'licenza software|antivirus licenza|software license|antivirus subscription|softwarelizenz|licence logiciel|licencia software|softwarelicentie|licencja oprogramowania',
        'fai-da-te'=>'trapano avvitatore|sega circolare|levigatrice|smerigliatrice|cordless drill|circular saw|akkuschrauber|perceuse visseuse|taladro atornillador|accuboormachine|wiertarko-wkrętarka',
        'orologi'=>'orologio da polso|orologio automatico|orologio quarzo|wristwatch|automatic watch|armbanduhr|montre automatique|reloj de pulsera|polshorloge|zegarek na rękę',
    ];
    if (!isset($terms[$category]) || preg_match('~(?:^|[^\p{L}\p{N}])(?:'.$terms[$category].')(?:$|[^\p{L}\p{N}])~iu', $title) !== 1) return false;
    // Avoid obvious accessory/compatibility titles for departments that describe complete goods.
    if (in_array($category,['elettrodomestici','prima-infanzia','valigeria','orologi','strumenti-musicali','informatica'],true)
        && preg_match('~(?:^|[^\p{L}])(?:ricambio|custodia|compatibile con|spare part|replacement part|ersatzteil|pièce détachée|repuesto|reserveonderdeel|część zamienna)(?:$|[^\p{L}])~iu',$title) === 1) return false;
    return true;
}

/** Prefer exact category evidence. Only category landing pages may use narrow
 * title evidence from other validated snapshots of the same marketplace. */
function df_portal_catalog_exclude_asins(array $items,array $excludeAsins): array {
    $excluded=array_fill_keys(array_map('strtoupper',array_filter($excludeAsins,'is_string')),true);
    return array_values(array_filter($items,static fn(array $item):bool=>!isset($excluded[strtoupper((string)($item['asin']??''))])));
}
function df_portal_catalog_category_alternatives_read(string $market,string $category,bool $expand=false,array $excludeAsins=[],?callable $readHome=null,?callable $readCategory=null,?callable $readCollection=null): array {
    $readHome??='df_portal_offers_cached';$readCategory??='df_portal_category_read_cache';$readCollection??='df_portal_collection_cached';
    $groups=[$readCategory($market,$category)];
    $home=$readHome($market);
    $groups[]=array_values(array_filter($home,static fn(array $item):bool => df_portal_home_theme_category($market,(string)($item['selection_theme']??'')) === $category));
    {
        foreach(df_portal_collection_groups() as $group) foreach($group['links'] as $link) {
            $slug=(string)$link['slug'];
            if ((df_portal_collection_criteria($slug)['category']??null)===$category) $groups[]=$readCollection($slug,$market);
        }
    }
    $exact=df_portal_catalog_exclude_asins(df_portal_catalog_discount_pool(...$groups),$excludeAsins);
    $exact=array_values(array_filter($exact,static fn(array $item):bool=>!df_portal_category_title_conflicts($category,(string)($item['title']??''))));
    if ($exact || !$expand) return array_slice($exact,0,10);
    $known=array_column(df_portal_amazon_categories(''),'slug');
    if (!in_array($category,$known,true)) return [];
    $matches=static fn(array $items):array=>array_values(array_filter($items,static fn(array $item):bool=>df_portal_category_title_matches($category,(string)($item['title']??''))));
    $related=[$matches($home)];
    foreach($known as $other) {
        if ($other!==$category) $related[]=$matches($readCategory($market,$other));
    }
    foreach(df_portal_collection_groups() as $group) foreach($group['links'] as $link) {
        $related[]=$matches($readCollection((string)$link['slug'],$market));
    }
    return array_slice(df_portal_catalog_exclude_asins(df_portal_catalog_discount_pool(...$related),$excludeAsins),0,10);
}
function df_portal_catalog_category_alternatives(string $market,string $category,array $excludeAsins=[]): array {
    if (!df_portal_offers_api_enabled($market)) return [];
    return DF_PortalSnapshotReader::pass(static fn():array=>df_portal_catalog_category_alternatives_read($market,$category,true,$excludeAsins));
}

/** Actual compatible pool, read-only and bound to the legacy readers.
 * Called inside the existing request-local pass. No provider, locks, publication
 * or cross-market copy. Admission remains in the outer commercial callers. */
function df_portal_catalog_compatible_snapshot_groups(string $market,?callable $readHome=null,?callable $readCategory=null,?callable $readCollection=null): array {
    $readHome??='df_portal_offers_cached';$readCategory??='df_portal_category_read_cache';$readCollection??='df_portal_collection_cached';
        $groups=[$readHome($market)];
        foreach(df_portal_amazon_categories('') as $category) $groups[]=$readCategory($market,(string)$category['slug']);
        foreach(df_portal_collection_groups() as $group) foreach($group['links'] as $link) $groups[]=$readCollection((string)$link['slug'],$market);
    return $groups;
}

/** General offer page: consume only fresh existing snapshots, enforce the operator's discount floor. */
function df_portal_catalog_offers_from_snapshots(string $market): array {
    if (!df_portal_offers_api_enabled($market)) return [];
    return DF_PortalSnapshotReader::pass(static function() use($market):array {
        $groups=df_portal_catalog_compatible_snapshot_groups($market);
        $min=max(1,min(99,(int)(df_portal_refresh_settings()['min_saving_percent']??20)));
        return array_slice(array_values(array_filter(df_portal_catalog_discount_pool(...$groups),static fn(array $item):bool => (int)$item['discount_pct'] >= $min)),0,df_portal_offers_max_items());
    });
}

/** Additional offers outside the primary page, from the same authorized marketplace only. */
function df_portal_catalog_general_alternatives(string $market,array $excludeAsins=[]): array {
    if (!df_portal_offers_api_enabled($market)) return [];
    return DF_PortalSnapshotReader::pass(static function() use($market,$excludeAsins):array {
        $groups=df_portal_catalog_compatible_snapshot_groups($market);
        return array_slice(df_portal_catalog_exclude_asins(df_portal_catalog_discount_pool(...$groups),$excludeAsins),0,10);
    });
}

/** An occasional node probe may use the existing single market slot only once
 * keyword products are already available. No extra quota, no loss of keyword
 * data, no attempt with an unverified node. Returns node items if available. */
function df_portal_natale_node_opportunity(array $products,?callable $verify=null,?callable $search=null, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if (!df_portal_refresh_is_requested()) return [];
    if(!df_portal_offers_api_enabled('IT')){df_portal_catalog_gate('node','natale','IT','market_not_enabled', dispatch:$dispatch);return [];}
    $cfg=df_portal_creator_options(true);$cfg['_df_application']='Collezioni';
    if(empty($cfg['features']['browse_nodes'])||empty($cfg['features']['search_refinements'])){df_portal_catalog_gate('node','natale','IT','node_features_disabled', dispatch:$dispatch);return [];}
    if(!$products){df_portal_catalog_gate('node','natale','IT','waiting_keyword', dispatch:$dispatch);return [];}
    if(($products[0]['_df_natale_origin']??'')!=='keyword')return [];
    if(df_portal_refresh_slot_used('IT')){df_portal_catalog_gate('node','natale','IT','request_slot_used', dispatch:$dispatch);return [];}
    $plan=df_portal_collection_search_plan('natale');$node=(string)$plan['browse_node_id'];
    require_once dirname(__DIR__).'/modules/search-engine/services/BrowseNodeService.php';
    require_once dirname(__DIR__).'/modules/search-engine/providers/CreatorsApiProvider.php';
    $market='IT';$markets=df_affiliate_market_catalog('search');
    $stateDir=(string)($cfg['_test_state_directory']??dirname(__DIR__).'/modules/search-engine/runtime/state');
    $registry=new DF_BrowseNodeRegistry($stateDir.'/creators-browse-nodes.json',(array)($cfg['browse_nodes']??[]));
    $path=df_portal_collection_api_cache('natale');$retry=$path.'.node.retry';
    $lock=DF_PortalBusinessLockOwner::open($path.'.lock');if($lock===false)return [];
    try{
        if(!DF_PortalBusinessLockOwner::acquire($lock,$path.'.lock'))return [];
        $retryState=$dispatch->mutation($retry);$next=$retryState->readNumber(32);if($next>time()){df_portal_catalog_gate('node','natale','IT','route_retry',$next, dispatch:$dispatch);return [];}
        $existing=df_portal_collection_cached('natale');if(($existing[0]['_df_natale_origin']??'')==='node')return $existing;
        return df_portal_with_refresh_slot('IT',static function()use($cfg,$registry,$node,$plan,$path,$retryState,$markets,$verify,$search, $dispatch):array{
            return df_portal_natale_node_work($dispatch,$retryState,$plan,
                static fn()=>$registry->isUsable('IT',$node),
                static function()use($cfg,$registry,$node,$markets,$verify):array{
                    $config=DF_ConfigRegistry::load('providers');$config['creators']=$cfg;
                    return $verify?$verify($registry,$node):(new DF_BrowseNodeService($config,$markets))->verify('IT',[$node]);
                },
                static function(array $criteria)use($cfg,$markets,$search):array{
                    $provider=new DF_CreatorsApiProvider($cfg,$markets);
                    return $search?df_portal_catalog_trace($criteria,$search($criteria)):df_portal_catalog_search($provider,$criteria,true);
                },
                static fn(string $which)=>DF_PortalSnapshotReader::read($which==='primary'?$path:df_portal_collection_api_cache('natale-keyword')),
                static fn(string $which,array $entry)=>df_portal_catalog_atomic_json($which==='primary'?$path:df_portal_collection_api_cache('natale-keyword'),$entry),
                static function(array $items,string $storage,int $next,bool $snapshot)use($path,$dispatch):void{
                    df_portal_catalog_record('node','natale','IT',count($items),$storage,$next,$snapshot?$path:null, dispatch:$dispatch);
                },static fn()=>(int)(df_portal_refresh_settings()['min_market_refresh_interval_seconds']??15));
        },null,['node','natale'],static fn()=>$retryState->readyForSlot(time()), dispatch:$dispatch);
    }catch(Throwable $e){error_log('DealFinder Natale node opportunity failed');return [];}
    finally{DF_PortalBusinessLockOwner::close($lock);}
}

/** Shared node opportunity work. One verification OR one search; preserve a
 * fresh keyword snapshot before replacing the primary. No new locks acquired. */
function df_portal_natale_node_work(DF_PortalCommercialStateDispatch $dispatch,DF_PortalStateMutation $retryState,array $plan,callable $usable,callable $verify,callable $search,callable $read,callable $write,callable $record,callable $interval): array {
    $dispatch->assertOwnedRefresh();$retryState->assertForDispatch($dispatch);
    $now=time();if(!$retryState->reserveNumber($now,$now+1800))return [];
    df_portal_catalog_trace_reset();$node=(string)$plan['browse_node_id'];
    $dispatch->assertAvailable();
    if(!$usable()){
        $dispatch->assertAvailable();$res=$verify();$dispatch->assertAvailable();$isUsable=$usable();
        $GLOBALS['df_portal_catalog_attempts']=[['keyword'=>'','node'=>$node,'page'=>0,'reason'=>$isUsable?'node_usable':(!empty($res['ok'])?'node_not_returned':df_portal_catalog_reason($res)),
            'status'=>(int)($res['status']??0),'cache'=>(string)($res['cache']??'N/D'),'received'=>0,'normalized'=>0]];
        $delay=$isUsable?max(60,min(900,$dispatch->scopedRefreshInterval()??$interval())):(!empty($res['ok'])?86400:df_portal_catalog_retry_delay($dispatch));
        $next=time()+$delay;$retryState->writeNumber($next,time());$record([],$isUsable?'node_verified':'node_unavailable',$next,false);$dispatch->assertAvailable();return [];
    }
    $criteria=['market'=>'IT','q'=>'Natale','category'=>'aps','discount'=>0,'page'=>1,'browseNodeId'=>$node];
    $dispatch->assertAvailable();$res=$search($criteria);$dispatch->assertAvailable();
    $items=df_portal_collection_normalize_items((array)($res['items']??[]),$plan);$stored=false;
    if($items){
        $old=$read('primary');$keep=true;$dispatch->assertAvailable();
        if(is_array($old)&&($old['search_keyword']??null)==='Natale'&&($old['fetched_at']??0)>time()-3300){
            $kw=$read('keyword');$dispatch->assertAvailable();
            if((int)($kw['fetched_at']??0)<(int)$old['fetched_at']){$old['collection']='natale-keyword';$keep=$write('keyword',$old);$dispatch->assertAvailable();}
        }
        if($keep){$stored=$write('primary',['schema'=>3,'source'=>'creators-api','market'=>'IT','collection'=>'natale','fetched_at'=>time(),'items'=>$items,'browse_node_id'=>$node]);$dispatch->assertAvailable();}
        foreach($items as &$item)$item['_df_natale_origin']='node';unset($item);
    }
    $next=time()+df_portal_catalog_retry_delay($dispatch);$retryState->writeNumber($next,time());
    $record($items,$items?($stored?'snapshot_available':'snapshot_not_available'):'no_items',$next,true);$dispatch->assertAvailable();return $items;
}


/** Exact legacy envelope; no changes to the runtime selection. */
function df_portal_collection_snapshot_payload(string $slug,array $items,int $at,array $provenance=[]): string|false {
    return json_encode(['schema'=>3,'source'=>'creators-api','market'=>'IT','collection'=>$slug,'fetched_at'=>$at,'items'=>$items]+$provenance,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
