<?php
declare(strict_types=1);
require_once __DIR__.'/PortalSnapshotReader.php';
/** Shared snapshot address and read boundary. Legacy selection is unchanged.
 * Strict API exposes the primary cached sample, not the full rendered page.
 */
final class DF_PortalCatalogQuery {
    public static function categoryPath(string $market,string $slug): string {
        return DF_ROOT.'/app/cache/portal-category-v2-'.strtolower($market).'-'.$slug.'.json';
    }
    public static function collectionPath(string $slug): string {
        return DF_ROOT.'/app/cache/portal-collection-v3-'.$slug.'.json';
    }
    public static function categoryLegacy(string $market,string $slug): array {
        return df_portal_category_cached_entry($market,$slug,DF_PortalSnapshotReader::read(self::categoryPath($market,$slug)));
    }
    public static function collectionLegacy(string $slug): array {
        return df_portal_collection_cached_entry($slug,DF_PortalSnapshotReader::read(self::collectionPath($slug)));
    }
    public static function thematicMatches(?array $entry,string $kind,string $slug,array $query): bool {
        return is_array($entry)&&($entry['search_keyword']??null)===$query['q']&&($entry['search_page']??null)===$query['page']&&($entry['thematic_kind']??null)===$kind&&($entry['thematic_slug']??null)===$slug;
    }
    public static function validRoute(string $kind,string $slug): bool {
        if(strlen($slug)>100||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$slug))return false;
        if($kind==='collection')return df_portal_collection_by_slug($slug)!==null;
        if($kind==='category')foreach(df_portal_amazon_categories('') as $c)if(($c['slug']??null)===$slug)return true;
        return false;
    }
    private static function observe(string $path,int $now): ?array {
        $entry=DF_PortalSnapshotStorage::instance()->observeReadOnly($path,$now);
        if($entry!==null&&count($entry['items'])>100)throw new UnexpectedValueException('Snapshot item limit');
        return $entry;
    }
    public static function publicResponse(string $kind,string $slug,string $market): array {
        require_once __DIR__.'/PortalHomeOffersReadModel.php';
        if(!self::validRoute($kind,$slug)||!in_array($market,['IT','DE','FR','ES','UK','NL','PL'],true))throw new InvalidArgumentException('Invalid catalog route');
        $now=time();$root=DF_PortalAuthorityMode::root();$before=DF_PortalAuthorityMode::read($root);
        if($before==='invalid')throw new RuntimeException('Authority unavailable');
        $enabled=df_portal_offers_api_enabled($market);$items=[];
        if($enabled&&$kind==='category') {
            $items=df_portal_category_cached_entry($market,$slug,self::observe(self::categoryPath($market,$slug),$now));
        }elseif($enabled&&$market==='IT') {
            $enabled=!empty(df_portal_collection_search_plan($slug)['supported']);
            if($enabled)$items=df_portal_collection_cached_entry($slug,self::observe(self::collectionPath($slug),$now));
        }elseif($enabled){
            require_once __DIR__.'/PortalThematicAlternatives.php';
            $plan=df_portal_international_collection_plan($slug,$market,true);$enabled=(bool)$plan;
            if($enabled){
                if(count($plan['queries'])>24)throw new RuntimeException('Query limit');
                foreach($plan['queries'] as $query){
                    $key=df_portal_thematic_cache_key('collection-primary',$slug,$query);
                    $entry=self::observe(self::categoryPath($market,$key),$now);
                    if(!self::thematicMatches($entry,'collection-primary',$slug,$query))continue;
                    $items=array_merge($items,df_portal_category_cached_entry($market,$key,$entry));
                }
                // The existing filter uses a cached ECB snapshot with a no-op fetcher.
                $items=df_portal_thematic_filter($items,$plan,$market);
            }
        }
        $payload=DF_PortalHomeOffersReadModel::build($market,$enabled?($items?'ready':'empty'):'disabled',$items,$now,50,true);
        if(DF_PortalAuthorityMode::read($root)!==$before)throw new RuntimeException('Authority changed');
        return ['kind'=>$kind,'slug'=>$slug,'scope'=>'primary_snapshot']+$payload;
    }
}
