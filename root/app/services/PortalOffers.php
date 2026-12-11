<?php
declare(strict_types=1);

/**
 * Homepage DealFinder: SOLO offerte reali da Creators API autorizzata.
 * Nessuno scraping e nessuna richiesta API di default; mai mescolare dati
 * di marketplace diversi o usare fotografie simulate per prodotti ufficiali.
 */
/** Homepage marketplace opt-in is checked against private provider configuration,
 *  the storefront-specific Partner Tag and valid OAuth credentials. Authorization
 *  ultimately remains controlled by Amazon's response, not by these switches.
 */
require_once __DIR__ . '/PortalOfferPolicy.php';
require_once __DIR__ . '/PortalOfferValidation.php';
require_once __DIR__ . '/PortalSnapshotReader.php';
require_once __DIR__ . '/PortalHomeOffersQuery.php';
require_once __DIR__ . '/PortalCatalogRecovery.php';
require_once __DIR__ . '/PortalMarketLockGuard.php';
require_once __DIR__ . '/PortalBusinessLockOwner.php';
require_once __DIR__ . '/PortalStateMutation.php';

function df_portal_offers_api_enabled(string $market): bool {
    $market = strtoupper(trim($market));
    if (!in_array($market, ['IT', 'DE', 'FR', 'ES', 'UK', 'NL', 'PL'], true)) return false;
    $cfg = df_portal_refresh_settings();
    if (empty($cfg['enabled'])) return false;
    if (!defined('DF_INTERNAL')) define('DF_INTERNAL', true);
    $config = DF_ConfigRegistry::load('providers');
    $creators = df_portal_creator_options(false);
    $includes = static function ($codes) use ($market): bool {
        return is_array($codes) && in_array($market, array_map('strtoupper', array_filter($codes, 'is_string')), true);
    };
    $switchesAllow = in_array(strtolower((string)$config['mode']), ['hybrid', 'api'], true)
        && !empty($creators['enabled']) && !empty($creators['features']['search'])
        && !empty($creators['budget']['enabled'])
        && $includes($cfg['approved_marketplaces'] ?? [])
        && $includes($creators['approved_marketplaces'] ?? [])
        && $includes($creators['eligible_marketplaces'] ?? [])
        && !$includes($creators['blocked_marketplaces'] ?? []);
    if (!$switchesAllow) return false;
    // Do not serve cached product content if the corresponding marketplace's
    // affiliate identity or dedicated Creators credentials were removed.
    require_once dirname(__DIR__) . '/modules/search-engine/shared/AffiliateTags.php';
    require_once dirname(__DIR__) . '/modules/search-engine/services/CreatorsCredentials.php';
    $tags = df_affiliate_tags_for_module('search');
    if (empty($tags[$market])) return false;
    $credentials = DF_CreatorsCredentials::loadForMarketplace($creators, $market);
    return !empty($credentials['client_id']) && !empty($credentials['client_secret']);
}

function df_portal_refresh_query_limit(string $setting, int $legacyDefault, int $max): int {
    return df_portal_refresh_query_limit_from_settings(df_portal_refresh_settings(),$setting,$legacyDefault,$max);
}
function df_portal_refresh_query_limit_from_settings(array $settings,string $setting,int $legacyDefault,int $max): int {
    if (!empty($settings['economy_mode'] ?? true)) return 1;
    return max(1, min($max, (int)($settings[$setting] ?? $legacyDefault)));
}

/** HEAD and explicitly marked speculative requests may read cache, never refresh. */
function df_portal_refresh_is_requested(): bool {
    if(class_exists('DF_PortalWriterBarrier',false)&&!DF_PortalWriterBarrier::allowed())return false;
    if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') return false;
    foreach (['HTTP_SEC_PURPOSE','HTTP_PURPOSE','HTTP_X_PURPOSE','HTTP_X_MOZ'] as $name) {
        if (preg_match('/prefetch|prerender|preview/i', (string)($_SERVER[$name] ?? ''))) return false;
    }
    return true;
}

/** Request-local guard: alternatives may only use an unclaimed refresh slot. */
function df_portal_refresh_slot_used(string $market, bool $mark=false): bool {
    static $used=[];
    if ($mark) $used[$market]=true;
    return isset($used[$market]);
}

/** Serialize portal refreshes per marketplace and space attempts across routes.
 * Fail closed if disk/lock is unavailable. A blocked slot does NOT consume the
 * per-page retry window. Existing provider budget/rate/circuit limits still apply.
 */
function df_portal_with_refresh_slot(string $market, callable $refresh, ?callable $readAvailable = null,array $route=[],?callable $beforeAdmission=null, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if (!df_portal_refresh_is_requested() || !in_array($market, ['IT','DE','FR','ES','UK','NL','PL'], true)) return [];
    $gate=static function(string $reason,?int $next=null)use($route,$market, $dispatch):void{if(count($route)===2)df_portal_catalog_gate($route[0],$route[1],$market,$reason,$next, dispatch:$dispatch);};
    if(df_portal_refresh_slot_used($market)){$gate('request_slot_used');return [];}
    $settings = df_portal_refresh_settings();
    $interval = max(0, min(900, (int)($settings['min_market_refresh_interval_seconds'] ?? 15)));
    $path = DF_ROOT . '/app/cache/portal-refresh-' . strtolower($market) . '.lock';
    $routePath=DF_PortalBusinessLockOwner::routePath(dirname($path),$market,$route);
    if($routePath===null||!DF_PortalBusinessLockOwner::ownsPath($routePath)){$gate('route_lock_unavailable');return [];}
    $owns=static fn()=>DF_PortalBusinessLockOwner::ownsPath($routePath);
    $handle = DF_PortalBusinessLockOwner::open($path);
    if ($handle === false) {$gate('market_storage_unavailable');return [];}
    $guard=$dispatch->routeGuard();
    try {
        if (!DF_PortalBusinessLockOwner::acquire($handle,$path)) {$gate('market_lock_busy');return [];}
        if(!$guard->acquire($handle,$path)){$gate('market_sql_guard_unavailable');return [];}
        if($dispatch->usesRouteSql())$dispatch->beginRouteSql($routePath,$handle,$path,$guard);
        // A related snapshot may have appeared since the caller's first read.
        // Reuse it under the market lock, before consuming the refresh slot.
        if ($readAvailable !== null) {
            $available = $readAvailable();
            if ($available) return $available;
        }
        if(!DF_PortalSnapshotStorage::instance()->canRefresh()){$gate('snapshot_storage_unavailable');return [];}
        // Optional state revalidation after lock/guard and snapshot probe, before fairness/stamp.
        if($beforeAdmission!==null && $beforeAdmission()!==true)return [];
        if(!$owns()||!DF_PortalBusinessLockOwner::confirmed($handle,$path)||!$guard->confirmForRefresh($handle)){$gate('market_sql_guard_unavailable');return [];}
        return df_portal_admit_owned_refresh($dispatch,$path,$route,$interval,
            static fn()=>$dispatch->usesRouteSql()?$dispatch->routeStampRead($path):DF_PortalRuntimeState::stampRead($handle),
            static fn(int $now)=>$owns()&&DF_PortalBusinessLockOwner::confirmed($handle,$path)&&$guard->confirmForRefresh($handle)&&($dispatch->usesRouteSql()?$dispatch->routeStampWrite($path,$now):DF_PortalRuntimeState::stampWrite($handle,$path,(string)$now)),
            static fn()=>df_portal_refresh_slot_used($market,true),$gate,static function()use($handle,$path,$refresh,$owns,$guard):array{
                if(!$owns()||!DF_PortalBusinessLockOwner::confirmed($handle,$path)||!$guard->confirmForRefresh($handle))return [];
                return $refresh();
            });
    } catch (DF_PortalSqlStateException $e) {
        // Never repeat the callback or fall back to another state source.
        if($dispatch->usesRouteSql()){$dispatch->fail($e);throw $e;}
        error_log('DealFinder commercial state not confirmed');return [];
    } finally {
        if($dispatch->usesRouteSql())$dispatch->endRouteSql();
        $guard->release($handle);
        DF_PortalBusinessLockOwner::close($handle);
    }
}

/** Common admission after caller-owned locks, snapshot probe and retry
 * revalidation. Does not acquire any route/market lock. Legacy mark/gate order
 * is unchanged; SQL fixture supplies CAS stamp callbacks instead of file IO. */
function df_portal_admit_owned_refresh(DF_PortalCommercialStateDispatch $dispatch,string $path,array $route,int $interval,callable $readStamp,callable $writeStamp,callable $mark,callable $gate,callable $refresh): array {
    $dispatch->assertOwnedRefresh();
    if(!$dispatch->pageSlotAvailable())return [];
    $last=$readStamp();$now=time();
    if(count($route)===2){
        $turn=$dispatch->structured($path.'.fair.json')->fairTurn($route[0].':'.$route[1],$last,$now,$interval);
        if($turn['reason']!==null){$gate($turn['reason'],$turn['next']);return [];}
    }elseif($last>0&&$last<=$now&&$now-$last<$interval)return [];
    if($writeStamp($now)!==true)return [];
    $mark();$gate('refresh_admitted');$dispatch->assertAvailable();
    return $refresh();
}

/** Shared Homepage retry/provider/finalization path. SQL errors must propagate
 * to the owner; legacy retains its existing catch and empty-result semantics. */
function df_portal_homepage_retry_work(DF_PortalStateMutation $retryState,DF_PortalCommercialStateDispatch $dispatch,callable $provider,callable $record): array {
    $retryState->assertForDispatch($dispatch);
    $now=time();if(!$retryState->reserveNumber($now,$now+1800))return [];
    df_portal_catalog_trace_reset();
    try{
        $dispatch->assertAvailable();$items=$provider();$dispatch->assertAvailable();
        $next=time()+df_portal_catalog_retry_delay($dispatch);$retryState->writeNumber($next,time());
        $record($items,$next);$dispatch->assertAvailable();return $items;
    }catch(Throwable $err){
        if($dispatch->isIsolatedSql()){$dispatch->fail($err);throw $err;}
        error_log('DealFinder homepage offers refresh failed');return [];
    }
}


/** Frontend cap, distinct from Amazon's per-request maximum of ten. */
function df_portal_offers_max_items(): int {
    $cfg = df_portal_refresh_settings();
    return max(1, min(50, (int)($cfg['max_homepage_products'] ?? 50)));
}

function df_portal_offers_cache_file(string $market): string {
    return DF_PortalHomeOffersQuery::cachePath($market);
}

/**
 * Read only snapshots of authorized items. Expire after <= 55 minutes;
 * do not present outdated prices when a refresh fails.
 */
// Legacy, already verified snapshots may lack a numeric currency field. New
// snapshots always carry it, and an explicitly incompatible currency is rejected.
function df_portal_cached_currency_matches(array $item,string $market): bool {
    if(!array_key_exists('price_currency',$item))return true;
    return ($item['price_currency']??null)===(['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','NL'=>'EUR','UK'=>'GBP','PL'=>'PLN'][$market]??null);
}
function df_portal_offers_cached(string $market): array {
    return DF_PortalHomeOffersQuery::legacy($market);
}
/** Same commercial validator for storage-bound staging and legacy readers. */
function df_portal_offers_cached_entry(string $market,?array $entry): array {
    if (!is_array($entry) || ($entry['schema'] ?? null) !== 4 || (string)($entry['market'] ?? '') !== $market
        || (string)($entry['source'] ?? '') !== 'creators-api') return [];
    $fetched = (int)($entry['fetched_at'] ?? 0);
    if ($fetched <= 0 || $fetched > time() || time() - $fetched > 3300) return [];
    $items = (array)($entry['items'] ?? []);
    $items = array_values(array_filter($items, static function($item) use($market): bool {
        if (!is_array($item)) return false;
        $observed = (int)($item['retrieved_at'] ?? 0);
        return !empty($item['verified']) && empty($item['preview'])
            && preg_match('/^[A-Z0-9]{10}$/D', (string)($item['asin'] ?? '')) === 1
            && $observed > 0 && $observed <= time() && time() - $observed <= 3300
            && df_portal_offers_valid_url((string)($item['url'] ?? ''), $market)
            && df_portal_cached_currency_matches($item,$market)
            && df_portal_offers_valid_image((string)($item['image'] ?? ''))
            && trim((string)($item['title'] ?? '')) !== ''
            && trim((string)($item['price'] ?? '')) !== ''
            && preg_match('/^-[1-9][0-9]?%$/D', (string)($item['discount'] ?? '')) === 1;
    }));
    return array_slice($items, 0, df_portal_offers_max_items());
}

/** Pick distinct, spaced-out categories. A different window sees different themes.
 * The sampling window follows the 55-minute freshness ceiling, and costs no API calls.
 */
function df_portal_offers_choose_themes(array $themes, int $limit, int $now): array {
    $themes = array_values(array_filter($themes, 'is_string'));
    $count = count($themes);
    if ($count === 0 || $limit <= 0) return [];
    $limit = min($count, $limit);
    $window = intdiv(max(0, $now), 3300);
    $offset = $window % $count;
    $chosen = [];
    $used = [];
    for ($i = 0; $i < $limit; $i++) {
        // Spread queries evenly over the whole taxonomy; do not always start with one theme.
        $index = ($offset + intdiv($i * $count, $limit)) % $count;
        if (isset($used[$index])) continue;
        $chosen[] = $themes[$index];
        $used[$index] = true;
    }
    return $chosen;
}

/** Most discounted first among observed items; optionally ensure category variety.
 * If there are fewer categories than slots, fill remaining positions by discount.
 * This is NOT a global Amazon-wide ranking or a verified historical-price low.
 */
function df_portal_offers_rank_candidates(array $candidates, int $limit = 10, int $maxPerTheme = 4): array {
    $limit = max(0, min(50, $limit));
    if (!$limit) return [];
    usort($candidates, static function ($a, $b): int {
        $left = (int)($a['discount_pct'] ?? 0);
        $right = (int)($b['discount_pct'] ?? 0);
        return ($right <=> $left) ?: strcmp((string)($a['asin'] ?? ''), (string)($b['asin'] ?? ''));
    });
    $maxPerTheme = max(1, min(50, $maxPerTheme));
    $themes = array_unique(array_map(static fn($item) => (string)($item['selection_theme'] ?? ''), $candidates));
    $allowDiversityCap = count($themes) > 1;
    $selected = [];
    $countByTheme = [];
    $used = [];
    foreach ($candidates as $candidate) {
        $asin = (string)($candidate['asin'] ?? '');
        $theme = (string)($candidate['selection_theme'] ?? '');
        if ($asin === '' || isset($used[$asin])) continue;
        if ($allowDiversityCap && ($countByTheme[$theme] ?? 0) >= $maxPerTheme) continue;
        $used[$asin] = true;
        $selected[] = $candidate;
        $countByTheme[$theme] = ($countByTheme[$theme] ?? 0) + 1;
        if (count($selected) >= $limit) break;
    }
    if (count($selected) < $limit) {
        foreach ($candidates as $candidate) {
            $asin = (string)($candidate['asin'] ?? '');
            if ($asin === '' || isset($used[$asin])) continue;
            $selected[] = $candidate;
            $used[$asin] = true;
            if (count($selected) >= $limit) break;
        }
    }
    // Final display order is always descending by actual Amazon savings percent.
    usort($selected, static fn($a, $b) => ((int)($b['discount_pct'] ?? 0) <=> (int)($a['discount_pct'] ?? 0))
        ?: strcmp((string)($a['asin'] ?? ''), (string)($b['asin'] ?? '')));
    foreach ($selected as $i => &$item) $item['rank'] = $i + 1;
    unset($item);
    return $selected;
}

/** Refresh only with explicit opt-in, existing Search budget/circuit breaker and local credentials. */
function df_portal_offers_refresh(string $market): array {
    if (!df_portal_offers_api_enabled($market)) return [];
    require_once dirname(__DIR__) . '/modules/search-engine/shared/AffiliateTags.php';
    require_once dirname(__DIR__) . '/modules/search-engine/providers/CreatorsApiProvider.php';
    $creators = df_portal_homepage_provider_options(df_portal_creator_options(false));
    $markets = df_affiliate_market_catalog('search');
    if (empty($markets[$market]['tag'])) return [];
    $provider = new DF_CreatorsApiProvider($creators, $markets);
    $items=df_portal_offers_refresh_items($market,$creators,df_portal_refresh_settings(),static fn(array $criteria)=>df_portal_catalog_search($provider,$criteria));
    // Save API data only when verified results exist; do not store product image binaries.
    if ($items) {
        $path = df_portal_offers_cache_file($market);
        if (is_dir(dirname($path)) && is_writable(dirname($path))) {
            $payload = df_portal_offers_snapshot_payload($market,$items,time());
            if (is_string($payload)) DF_PortalSnapshotStorage::instance()->write($path,$payload,'df-offers-',time());
        }
    }
    return $items;
}

/** Same resource list for legacy and isolated refresh. */
function df_portal_homepage_provider_options(array $creators): array {
    $creators['_df_application']='Homepage';
    // Add only documented SearchItems resources to the existing homepage calls.
    $creators['search']['resources']=array_values(array_unique(array_merge((array)($creators['search']['resources']??['images.primary.medium','itemInfo.title','offersV2.listings.price']),['itemInfo.byLineInfo','offersV2.listings.availability','offersV2.listings.condition','offersV2.listings.dealDetails','offersV2.listings.merchantInfo','offersV2.listings.type'])));
    return $creators;
}
/** Provider result selection only: publication belongs to the caller. */
function df_portal_offers_refresh_items(string $market,array $creators,array $portalCfg,callable $search): array {
    $expectedCurrency=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','NL'=>'EUR','UK'=>'GBP','PL'=>'PLN'][$market];
    // SearchItems is a keyword search, NOT an Amazon-wide top-discounts feed.
    // Sample independent product themes, rotate them over refresh windows,
    // compare every eligible API item, and select by verified discount percent.
    $queriesByMarket = [
        'IT' => ['elettronica', 'casa e cucina', 'sport fitness', 'cura personale',
                 'giocattoli', 'informatica', 'fai da te', 'moda',
                 'elettrodomestici', 'auto accessori', 'animali domestici', 'ufficio'],
        'DE' => ['Elektronik', 'Haushalt Küche', 'Sport Fitness', 'Körperpflege',
                 'Spielzeug', 'Computer Zubehör', 'Heimwerken', 'Mode',
                 'Haushaltsgeräte', 'Auto Zubehör', 'Tierbedarf', 'Büro'],
        'FR' => ['électronique', 'maison cuisine', 'sport fitness', 'soins beauté',
                 'jouets', 'informatique', 'bricolage', 'mode',
                 'électroménager', 'accessoires voiture', 'animaux', 'bureau'],
        'ES' => ['electrónica', 'hogar cocina', 'deporte fitness', 'cuidado personal',
                 'juguetes', 'informática', 'bricolaje', 'moda',
                 'electrodomésticos', 'accesorios coche', 'mascotas', 'oficina'],
        'UK' => ['electronics', 'home kitchen', 'sports fitness', 'personal care',
                 'toys', 'computer accessories', 'DIY tools', 'fashion',
                 'appliances', 'car accessories', 'pet supplies', 'office'],
        'NL' => ['elektronica', 'huis keuken', 'sport fitness', 'persoonlijke verzorging',
                 'speelgoed', 'computer accessoires', 'gereedschap', 'mode',
                 'huishoudapparaten', 'auto accessoires', 'huisdieren', 'kantoor'],
        'PL' => ['elektronika', 'dom kuchnia', 'sport fitness', 'pielęgnacja',
                 'zabawki', 'komputer akcesoria', 'narzędzia', 'moda',
                 'AGD', 'akcesoria samochodowe', 'artykuły dla zwierząt', 'biuro'],
    ];
    $themes = $queriesByMarket[$market] ?? [];
    if (!$themes) return [];
    // Respect operator's hard API-call limit. Recommended: 3, only if quota allows.
    $maxQueries = df_portal_refresh_query_limit_from_settings($portalCfg,'max_queries_per_refresh',2,6);
    $minSaving = max(1, min(99, (int)($portalCfg['min_saving_percent'] ?? 20)));
    $maxPerTheme = max(1, min(10, (int)($portalCfg['max_products_per_theme'] ?? 4)));
    $selectedThemes = df_portal_offers_choose_themes($themes, $maxQueries, time());
    $candidates = [];
    foreach ($selectedThemes as $themeIndex => $q) {
        $result = $search([
            'market' => $market, 'q' => $q, 'category' => 'aps',
            'discount' => $minSaving, 'page' => 1,
        ]);
        if (empty($result['ok'])) break; // Respect provider circuit breaker and budget.
        foreach ((array)($result['items'] ?? []) as $item) {
            if (!is_array($item)) continue;
            $asin = strtoupper(trim((string)($item['asin'] ?? '')));
            $title = trim((string)($item['title'] ?? ''));
            $url = (string)($item['url'] ?? '');
            $image = (string)($item['image'] ?? '');
            $saving = (int)($item['saving_percent'] ?? 0);
            $price = (array)($item['price'] ?? []);
            $observed = strtotime((string)($price['retrievedAt'] ?? ''));
            if(strtoupper((string)($price['currency']??''))!==$expectedCurrency||!is_numeric($price['amount']??null)||!is_finite((float)$price['amount'])||(float)$price['amount']<=0)continue;
            if (preg_match('/^[A-Z0-9]{10}$/D', $asin) !== 1
                || $title === '' || !df_portal_offers_valid_url($url, $market)
                || !df_portal_offers_valid_image($image)
                || $saving < $minSaving || $saving > 99
                || trim((string)($price['display'] ?? '')) === '' || $observed === false
                || $observed > time() || time() - $observed > 3300) continue;
            $candidate = [
                'id' => $asin, 'asin' => $asin,
                'title' => $title, 'image' => $image, 'image_alt' => $title,
                'url' => $url, 'query' => $title,
                'store' => ucfirst(preg_replace('/^www\./', '', (string)($creators['marketplace'][$market]['domain'] ?? 'amazon.' . strtolower($market)))),
                'store_key' => 'amazon', 'preview' => false, 'verified' => true,
                'retrieved_at' => $observed,
                'discount' => '-' . $saving . '%', 'discount_pct' => $saving,
                'selection_theme' => $q,
                'price' => (string)$price['display'],'price_amount'=>(float)$price['amount'],'price_currency'=>$expectedCurrency,
                'old_price' => (string)($item['old_price'] ?? ''),
                'deal_badge' => (string)($item['deal_badge'] ?? ''),
                'brand'=>(string)($item['brand']??''),'condition'=>(string)($item['condition']??''),
                'unit_price'=>(string)($price['unitPrice']['display']??''),'saving_display'=>(string)($item['saving_display']??''),
                'saving_basis_label'=>(string)($item['saving_basis_label']??''),'availability_message'=>(string)($item['availability_message']??''),'availability_type'=>(string)($item['availability_type']??''),
                'deal_access_type'=>(string)($item['deal_access_type']??''),'offer_type'=>(string)($item['offer_type']??''),'deal_end_at'=>(int)($item['deal_end_at']??0),'deal_claimed'=>$item['deal_claimed']??null,
                'merchant' => (string)($item['merchant'] ?? ''),
                'review_rating' => (float)($item['review_rating'] ?? 0),
                'review_count' => (int)($item['review_count'] ?? 0),
                'review_link' => df_portal_offers_valid_review_url((string)($item['customerReviews']['link'] ?? ''), $market)
                    ? (string)$item['customerReviews']['link'] : '',
            ];
            // Repeated ASINs do not take multiple carousel positions.
            if (!isset($candidates[$asin]) || $saving > (int)$candidates[$asin]['discount_pct']) {
                $candidates[$asin] = $candidate;
            }
        }
    }
    $items = df_portal_offers_rank_candidates(array_values($candidates), max(1,min(50,(int)($portalCfg['max_homepage_products']??50))), $maxPerTheme);
    return $items;
}

/** Byte-identical envelope builder, shared with the staging writer. */
function df_portal_offers_snapshot_payload(string $market,array $items,int $at): string|false {
    return json_encode(['schema'=>4,'market'=>$market,'source'=>'creators-api','fetched_at'=>$at,'items'=>$items],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
}

function df_portal_offers_load(string $market, array $candidates, ?DF_PortalCommercialStateDispatch $dispatch=null): array {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    $market = strtoupper($market);
    // $candidates retained in the signature for compatibility; never display them.
    $items = [];
    if (df_portal_offers_api_enabled($market)) {
        $items = df_portal_offers_cached($market);
        if (!$items && df_portal_refresh_is_requested()) {
            $cache = df_portal_offers_cache_file($market);
            $lock = $cache . '.lock';
            if (is_dir(dirname($lock)) && is_writable(dirname($lock))) {
                $handle = DF_PortalBusinessLockOwner::open($lock);
                if ($handle !== false) {
                    try {
                        if (DF_PortalBusinessLockOwner::acquire($handle,$lock)) {
                            // Avoid frequent refresh attempts if upstream isn't available.
                            $retryFile = $cache . '.retry';
                            $retryState = $dispatch->mutation($retryFile);
                            $retryAt = $retryState->readNumber();
                            $items = df_portal_offers_cached($market);
                            if(!$items&&time()<$retryAt)df_portal_catalog_gate('homepage','offers',$market,'route_retry',$retryAt, dispatch:$dispatch);
                            if (!$items && time() >= $retryAt) {
                                $items = df_portal_with_refresh_slot($market, static function () use($market, $retryState, $dispatch): array {
                                    return df_portal_homepage_retry_work($retryState,$dispatch,static fn()=>df_portal_offers_refresh($market),static function(array $items,int $next)use($market,$dispatch):void{
                                        df_portal_catalog_record('homepage','offers',$market,count($items),$items?(df_portal_offers_cached($market)?'snapshot_available':'snapshot_not_available'):'no_items',$next,df_portal_offers_cache_file($market), dispatch:$dispatch);
                                    });
                                },null,['homepage','offers'],static fn()=>$retryState->readyForSlot(time()), dispatch:$dispatch);
                            }
                        }
                    } catch (DF_PortalSqlStateException $e) {error_log('DealFinder commercial state not confirmed');}
                    finally {DF_PortalBusinessLockOwner::close($handle);}
                }
            }
        }
    }
    // Product cards must always correspond to a real authorized Amazon API response.
    // Never pad to ten with generated images, placeholder discounts or sample ASINs.
    return [
        'items' => array_slice($items, 0, df_portal_offers_max_items()),
        'official_count' => count($items),
        'market' => $market,
        'updated_at' => count($items) ? (int)($items[0]['retrieved_at'] ?? time()) : null,
    ];
}
