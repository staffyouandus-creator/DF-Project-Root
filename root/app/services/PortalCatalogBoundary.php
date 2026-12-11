<?php
declare(strict_types=1);
require_once __DIR__.'/PortalThematicAlternatives.php';

/** Explicit web catalog boundary. Only legacy commercial entry points are used.
 * No backend selection, scoped SQL dispatcher, additional lock or cache pass.
 * Preserve ordering and each existing recoverable-error boundary. */
/** Catalog reads must not interrupt the HTML document if a recoverable PHP error
 * escapes a provider/cache/lock operation. Keep failures distinct in server logs;
 * never include exception messages, request payloads, URLs or credentials. */
function df_portal_catalog_read_safely(string $stage, callable $read, array $fallback = []): array {
    try {
        return $read();
    } catch (Throwable $error) {
        if (function_exists('error_log')) {
            error_log('DealFinder catalog [' . $stage . '] ' . get_class($error)
                . ' at ' . basename($error->getFile()) . ':' . $error->getLine());
        }
        return $fallback;
    }
}

/** Collect the actual keyword results for this page, with existing verified
 * snapshots as a bounded fallback. No user-supplied query or extra refresh slot. */
function df_portal_catalog_collection_alternative_items(string $slug,array $excludeAsins=[],array $additional=[]): array {
    $alternatives=df_portal_catalog_read_safely('collection.alternatives',static fn():array=>df_portal_collection_alternatives($slug,$excludeAsins));
    $existing=$alternatives['items']??[];
    if ($slug==='natale' && df_portal_offers_api_enabled('IT')) $existing=array_merge($existing,$additional,df_portal_catalog_read_safely('natale.keyword.alternatives',static fn():array=>df_portal_natale_keyword_items()));
    return df_portal_catalog_read_safely('collection.thematic',static fn():array=>df_portal_thematic_alternatives('collection',$slug,'IT',count($excludeAsins),$excludeAsins,$existing),$alternatives['items']??[]);
}
function df_portal_catalog_natale_selection(string $market): array {
        if($market==='IT'){
        df_portal_catalog_read_safely('natale.thematic.preflight',static function():array{df_portal_thematic_preflight('collection','natale','IT');return [];});
        $products=df_portal_catalog_read_safely('natale.primary',static fn():array=>df_portal_collection_offers('natale'));
        $keywordItems=[];
        if(df_portal_offers_api_enabled('IT')) {
            $keywordItems=df_portal_catalog_read_safely('natale.keyword.cached',static fn():array=>df_portal_natale_keyword_items());
            // Include the just-returned result even if the snapshot write failed.
            if (($products[0]['_df_natale_origin']??'')==='keyword') $keywordItems=df_portal_collection_merge_items($products,$keywordItems);
            if (!$products || ($products[0]['_df_natale_origin']??'')==='keyword') $products=$keywordItems;
        }
        $nodeItems=df_portal_catalog_read_safely('natale.node.opportunity',static fn():array=>df_portal_natale_node_opportunity($products));
        if($nodeItems)$products=$nodeItems;
        $products=df_portal_natale_primary_items($products);
        $alternatives=df_portal_catalog_collection_alternative_items('natale',array_column($products,'asin'),$keywordItems);
        // If only the dedicated thematic query succeeded, use those verified
        // keyword results as the main fallback too, without duplicating cards.
        if (!$products && $alternatives) {
            $promoted=array_slice($alternatives,0,min(5,max(1,count($alternatives)-1)));
            foreach($promoted as &$product) $product['_df_natale_origin']='keyword';
            unset($product);
            $products=$promoted;
            $alternatives=df_portal_catalog_exclude_asins($alternatives,array_column($products,'asin'));
        }
        }else{
            $selection=df_portal_catalog_read_safely('natale.international',static fn()=>df_portal_international_collection_load('natale',$market));
            $products=$selection['products']??[];$alternatives=$selection['alternatives']??[];
        }
    return ['products'=>$products,'alternatives'=>$alternatives];
}

function df_portal_catalog_collection_selection(string $slug,string $market): array {
        if($market==='IT'){
            df_portal_catalog_read_safely('collection.thematic.preflight',static function()use($slug):array{df_portal_thematic_preflight('collection',$slug,'IT');return [];});
            $products = df_portal_catalog_read_safely('collection.primary', static fn(): array => df_portal_collection_offers($slug));
        }else{
            $selection=df_portal_catalog_read_safely('collection.international',static fn()=>df_portal_international_collection_load($slug,$market));
            $products=$selection['products']??[];
        }
    if($market==='IT')return ['products'=>$products];
    return $selection;
}

function df_portal_catalog_offers_selection_alternatives(string $market,array $products): array {
        $alternatives=df_portal_catalog_read_safely('offers.alternatives',static fn():array=>df_portal_catalog_general_alternatives($market,array_column($products,'asin')));
        $alternatives=df_portal_catalog_read_safely('offers.thematic',static fn():array=>df_portal_thematic_alternatives('offers','offers',$market,count($products),array_column($products,'asin'),$alternatives),$alternatives);
    return $alternatives;
}

function df_portal_catalog_category_selection_alternatives(string $market,string $slug,array $products): array {
        $alternatives=df_portal_catalog_read_safely('category.alternatives', static fn(): array => df_portal_catalog_category_alternatives($market,$slug,array_column($products,'asin')));
        $alternatives=df_portal_catalog_read_safely('category.thematic',static fn():array=>df_portal_thematic_alternatives('category',$slug,$market,count($products),array_column($products,'asin'),$alternatives),$alternatives);
    return $alternatives;
}

function df_portal_catalog_category_selection(string $market,string $slug): array {
        df_portal_catalog_read_safely('category.thematic.preflight',static function()use($market,$slug):array{df_portal_thematic_preflight('category',$slug,$market);return [];});
        $products = df_portal_catalog_read_safely('category.primary', static fn(): array => df_portal_category_offers($market, $slug));
    return $products;
}

function df_portal_catalog_home_selection(string $view,string $market,array $candidates): array {
    $emptyOffers = ['items'=>[], 'official_count'=>0];
    $snapshotOffers = $view === 'offerte' ? df_portal_catalog_read_safely('offers.snapshots', static fn(): array => df_portal_catalog_offers_from_snapshots($market)) : [];
    if($view==='offerte'&&!$snapshotOffers)df_portal_catalog_read_safely('offers.thematic.preflight',static function()use($market):array{df_portal_thematic_preflight('offers','offers',$market);return [];});
    $offerData = $snapshotOffers ? ['items'=>$snapshotOffers, 'official_count'=>count($snapshotOffers)] : (($view === 'home' || $view === 'offerte') ? df_portal_catalog_read_safely('home.offers', static fn(): array => df_portal_offers_load($market, $candidates), $emptyOffers) : $emptyOffers);
    $products = (array)$offerData['items'];
    if ($view === 'home' && !$products) {
        $products=df_portal_catalog_read_safely('home.snapshots', static fn(): array => df_portal_catalog_offers_from_snapshots($market));
        $offerData['items']=$products; $offerData['official_count']=count($products);
    }
    return ['offerData'=>$offerData,'products'=>$products];
}
