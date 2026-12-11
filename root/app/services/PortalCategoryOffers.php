<?php
declare(strict_types=1);
/**
 * Per-category, on-demand official SearchItems sample. A category page never
 * scrapes Amazon or reuses another marketplace's cache. One API search per
 * cache miss, subject to the normal Creators budget and circuit breaker.
 */
require_once __DIR__ . '/PortalOffers.php';
require_once __DIR__ . '/PortalCatalogQuery.php';

function df_portal_category_search_term(string $market, string $slug): string {
    $terms = [
        'elettronica' => ['IT'=>'elettronica offerte','DE'=>'Elektronik Angebote','FR'=>'électronique promotions','ES'=>'electrónica ofertas','UK'=>'electronics deals','NL'=>'elektronica aanbieding','PL'=>'elektronika promocje'],
        'moda' => ['IT'=>'moda abbigliamento','DE'=>'Mode Kleidung','FR'=>'mode vêtements','ES'=>'moda ropa','UK'=>'fashion clothing','NL'=>'mode kleding','PL'=>'moda odzież'],
        'casa' => ['IT'=>'casa arredamento','DE'=>'Wohnzimmer Einrichtung','FR'=>'maison décoration','ES'=>'hogar decoración','UK'=>'home decor','NL'=>'huis decoratie','PL'=>'dom dekoracje'],
        'cucina' => ['IT'=>'cucina elettrodomestici','DE'=>'Küche Küchengeräte','FR'=>'cuisine appareils','ES'=>'cocina electrodomésticos','UK'=>'kitchen appliances','NL'=>'keuken apparaten','PL'=>'kuchnia AGD'],
        'sport' => ['IT'=>'sport fitness','DE'=>'Sport Fitness','FR'=>'sport fitness','ES'=>'deporte fitness','UK'=>'sports fitness','NL'=>'sport fitness','PL'=>'sport fitness'],
        'giocattoli' => ['IT'=>'giocattoli bambini','DE'=>'Spielzeug Kinder','FR'=>'jouets enfants','ES'=>'juguetes niños','UK'=>'toys kids','NL'=>'speelgoed kinderen','PL'=>'zabawki dzieci'],
        'gaming' => ['IT'=>'gaming accessori videogiochi','DE'=>'Gaming Zubehör','FR'=>'gaming accessoires','ES'=>'gaming accesorios','UK'=>'gaming accessories','NL'=>'gaming accessoires','PL'=>'gaming akcesoria'],
        'bellezza' => ['IT'=>'bellezza cura persona','DE'=>'Schönheit Körperpflege','FR'=>'beauté soin','ES'=>'belleza cuidado personal','UK'=>'beauty personal care','NL'=>'schoonheid verzorging','PL'=>'uroda pielęgnacja'],
    ];
    if (isset($terms[$slug][$market])) return (string)$terms[$slug][$market];
    if (!in_array($market, ['IT','DE','FR','ES','UK','NL','PL'], true)) return '';
    // For new Amazon.it departments use conservative keywords only, never assume
    // that its SearchIndex is valid in all seven locale catalogues.
    require_once dirname(__DIR__) . '/data/portal-taxonomy.php';
    foreach (df_portal_amazon_categories('') as $category) {
        if ((string)($category['slug'] ?? '') === $slug) {
            if($market==='IT')return (string)$category['keywords'];
            require_once dirname(__DIR__).'/i18n/portal-controller.php';
            return df_portal_catalog_text((string)$category['label'],df_portal_market_lang($market));
        }
    }
    return '';
}

function df_portal_category_cache(string $market, string $slug): string {
    return DF_PortalCatalogQuery::categoryPath($market,$slug);
}

function df_portal_category_read_cache(string $market, string $slug): array {
    return DF_PortalCatalogQuery::categoryLegacy($market,$slug);
}

function df_portal_category_cached_entry(string $market,string $slug,?array $entry): array {
    if (!is_array($entry) || ($entry['schema'] ?? null) !== 2 || ($entry['source'] ?? '') !== 'creators-api' || ($entry['market'] ?? null) !== $market || ($entry['category'] ?? null) !== $slug) return [];
    $observed = (int)($entry['fetched_at'] ?? 0);
    if ($observed <= 0 || $observed > time() || time() - $observed > 3300) return [];
    $items = (array)($entry['items'] ?? []);
    return array_values(array_filter($items, static function ($i) use ($market): bool {
        if (!is_array($i)) return false;
        $at = (int)($i['retrieved_at'] ?? 0);
        return !empty($i['verified']) && empty($i['preview'])
            && $at > 0 && $at <= time() && time() - $at <= 3300
            && preg_match('/^[A-Z0-9]{10}$/D', (string)($i['asin'] ?? '')) === 1
            && trim((string)($i['title'] ?? '')) !== ''
            && trim((string)($i['price'] ?? '')) !== ''
            && df_portal_offers_valid_url((string)($i['url'] ?? ''), $market)
            && df_portal_cached_currency_matches($i,$market)
            && df_portal_offers_valid_image((string)($i['image'] ?? ''));
    }));
}

/** Normalize authentic product information without requiring a discount.
 * Pure for offline testability; image and detailPageURL are never synthesized.
 */
function df_portal_category_normalize_items(array $results, string $market): array {
    $items = [];
    $seen = [];
    foreach ($results as $item) {
        if (!is_array($item)) continue;
        $asin = strtoupper(trim((string)($item['asin'] ?? '')));
        $title = trim((string)($item['title'] ?? ''));
        $image = (string)($item['image'] ?? '');
        $url = (string)($item['url'] ?? '');
        $price = (array)($item['price'] ?? []);
        $at = strtotime((string)($price['retrievedAt'] ?? ''));
        $discount = (int)($item['saving_percent'] ?? 0);
        if (preg_match('/^[A-Z0-9]{10}$/D', $asin) !== 1 || isset($seen[$asin]) || $title === ''
            || $at === false || $at > time() || time() - $at > 3300
            || $discount < 0 || $discount > 99 || trim((string)($price['display'] ?? '')) === ''
            || !df_portal_offers_valid_url($url, $market) || !df_portal_offers_valid_image($image)) continue;
        $seen[$asin] = true;
        $reviewUrl = (string)($item['customerReviews']['link'] ?? '');
        $items[] = [
            'rank'=>count($items)+1, 'id'=>$asin, 'asin'=>$asin, 'verified'=>true,'preview'=>false,
            'title'=>$title, 'image'=>$image, 'image_alt'=>$title, 'url'=>$url,
            'discount'=>$discount > 0 ? '-'.$discount.'%' : '', 'discount_pct'=>$discount,
            'price'=>(string)$price['display'], 'price_amount'=>is_numeric($price['amount']??null)?(float)$price['amount']:null,'price_currency'=>strtoupper((string)($price['currency']??'')), 'offer_type'=>(string)($item['offer_type']??''),'deal_access_type'=>(string)($item['deal_access_type']??''), 'old_price'=>(string)($item['old_price'] ?? ''),
            'brand'=>(string)($item['brand']??''),'condition'=>(string)($item['condition']??''),
            'unit_price'=>(string)($price['unitPrice']['display']??''),'saving_display'=>(string)($item['saving_display']??''),
            'saving_basis_label'=>(string)($item['saving_basis_label']??''),'availability_message'=>(string)($item['availability_message']??''),'availability_type'=>(string)($item['availability_type']??''),
            'deal_end_at'=>(int)($item['deal_end_at']??0),'deal_claimed'=>$item['deal_claimed']??null,
            'merchant'=>(string)($item['merchant'] ?? ''), 'deal_badge'=>(string)($item['deal_badge'] ?? ''),
            'review_rating'=>(float)($item['review_rating'] ?? 0), 'review_count'=>(int)($item['review_count'] ?? 0),
            'review_link'=>df_portal_offers_valid_review_url($reviewUrl, $market) ? $reviewUrl : '',
            'retrieved_at'=>$at,
        ];
    }
    usort($items, static fn($a,$b) => ((int)$b['discount_pct'] <=> (int)$a['discount_pct']) ?: strcmp($a['asin'],$b['asin']));
    foreach ($items as $idx=>&$item) $item['rank']=$idx+1;
    unset($item);
    return $items;
}

function df_portal_category_refresh(string $market, string $slug): array {
    if (!df_portal_offers_api_enabled($market)) return [];
    $term = df_portal_category_search_term($market, $slug);
    if ($term === '') return [];
    require_once dirname(__DIR__) . '/modules/search-engine/shared/AffiliateTags.php';
    require_once dirname(__DIR__) . '/modules/search-engine/providers/CreatorsApiProvider.php';
    $creators = df_portal_creator_options(false);
    $creators['_df_application']='Categorie';
    $markets = df_affiliate_market_catalog('search');
    if (empty($markets[$market]['tag'])) return [];
    // Categories are product departments, not 'only discounted' collections.
    // Display verified products with genuine prices even if no saving is supplied.
    // Economy mode: one page; optional legacy mode allows 1..5 within API quotas.
    $maxQueries = df_portal_refresh_query_limit('max_category_queries_per_refresh', 3, 5);
    $provider = new DF_CreatorsApiProvider($creators, $markets);
    $items=df_portal_category_refresh_items($market,$slug,$creators,$maxQueries,static fn(array $criteria)=>df_portal_catalog_search($provider,$criteria));
    $path = df_portal_category_cache($market, $slug);
    if ($items && is_dir(dirname($path)) && is_writable(dirname($path))) {
        $payload = df_portal_category_snapshot_payload($market,$slug,$items,time());
        if (is_string($payload)) DF_PortalSnapshotStorage::instance()->write($path,$payload,'df-cat-',time());
    }
    return $items;
}

/** Provider result selection only: publication belongs to the caller. */
function df_portal_category_refresh_items(string $market,string $slug,array $creators,int $maxQueries,callable $search): array {
    $term=df_portal_category_search_term($market,$slug);if($term==='')return [];
    // Apply the exact Amazon.it SearchIndex only when it is already mapped
    // by the configured provider. Other locales retain the safe 'All' mapping.
    $categoryAlias = 'aps';
    require_once dirname(__DIR__) . '/data/portal-taxonomy.php';
    foreach (df_portal_amazon_categories('') as $category) {
        if ((string)($category['slug'] ?? '') !== $slug) continue;
        $officialIndex = (string)($category['amazon_index'] ?? '');
        $availableIndexes = (array)($creators['search_indexes'][$market] ?? []);
        $matched = array_search($officialIndex, $availableIndexes, true);
        if (is_string($matched) && $matched !== '') $categoryAlias = $matched;
        break;
    }
    $results = [];
    for ($page = 1; $page <= $maxQueries; $page++) {
        $result = $search(['market'=>$market,'q'=>$term,'category'=>$categoryAlias,'discount'=>0,'page'=>$page]);
        if (empty($result['ok'])) break; // Respect existing provider quotas and circuit breaker.
        $current = (array)($result['items'] ?? []);
        if (!$current) break;
        foreach ($current as $record) $results[] = $record;
        if (count($current) < 10) break;
    }
    require_once dirname(__DIR__).'/i18n/portal-controller.php';
    $currency=df_portal_market_currency($market);
    $results=array_values(array_filter($results,static function($item)use($currency):bool{
        $p=is_array($item)?(array)($item['price']??[]):[];$amount=$p['amount']??null;
        return is_numeric($amount)&&is_finite((float)$amount)&&(float)$amount>0&&strtoupper((string)($p['currency']??''))===$currency;
    }));
    $items = df_portal_category_normalize_items($results, $market);
    return $items;
}

function df_portal_category_offers(string $market, string $slug, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if (!df_portal_offers_api_enabled($market) || df_portal_category_search_term($market, $slug) === '') return [];
    $items = df_portal_category_read_cache($market, $slug);
    if ($items) return $items;
    if (!df_portal_refresh_is_requested()) return [];
    $cache = df_portal_category_cache($market, $slug);
    if (!is_dir(dirname($cache)) || !is_writable(dirname($cache))) return [];
    $handle = DF_PortalBusinessLockOwner::open($cache.'.lock');
    if ($handle === false) return [];
    try {
        if (!DF_PortalBusinessLockOwner::acquire($handle,$cache.'.lock')) return [];
        $items = df_portal_category_read_cache($market, $slug);
        if ($items) return $items;
        $retry = $cache.'.retry';
        $retryState = $dispatch->mutation($retry);
        $next = $retryState->readNumber();
        if (time() < $next) {df_portal_catalog_gate('category-main',$slug,$market,'route_retry',$next, dispatch:$dispatch);return [];}
        return df_portal_with_refresh_slot($market, static function () use($market, $slug, $retryState, $dispatch): array {
            return df_portal_category_retry_work($retryState,$dispatch,
                static fn()=>df_portal_category_refresh($market,$slug),
                static function(array $items,int $next)use($market,$slug,$dispatch):void{
                    df_portal_catalog_record('category-main',$slug,$market,count($items),$items?(df_portal_category_read_cache($market,$slug)?'snapshot_available':'snapshot_not_available'):'no_items',$next,df_portal_category_cache($market,$slug), dispatch:$dispatch);
                });
        },null,['category-main',$slug],static fn()=>$retryState->readyForSlot(time()), dispatch:$dispatch);
    } catch (DF_PortalSqlStateException $e) {error_log('DealFinder commercial state not confirmed');return [];} finally {
        DF_PortalBusinessLockOwner::close($handle);
    }
}

/** Shared actual category retry path. SQL fixture failures propagate, legacy catches as before. */
function df_portal_category_retry_work(DF_PortalStateMutation $retryState,DF_PortalCommercialStateDispatch $dispatch,callable $provider,callable $record): array {
    $retryState->assertForDispatch($dispatch);
    $now=time();if(!$retryState->reserveNumber($now,$now+1800))return [];
    df_portal_catalog_trace_reset();
    try{
        $dispatch->assertAvailable();$items=$provider();$dispatch->assertAvailable();
        $next=time()+df_portal_catalog_retry_delay($dispatch);$retryState->writeNumber($next,time());
        $record($items,$next);$dispatch->assertAvailable();return $items;
    }catch(Throwable $e){if($dispatch->isIsolatedSql()){$dispatch->fail($e);throw $e;}error_log('DealFinder category refresh failed');return [];}
}


/** Exact legacy envelope. */
function df_portal_category_snapshot_payload(string $market,string $slug,array $items,int $at): string|false {
    return json_encode(['schema'=>2,'source'=>'creators-api','market'=>$market,'category'=>$slug,'fetched_at'=>$at,'items'=>$items], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}
