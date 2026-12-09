<?php
declare(strict_types=1);
require_once __DIR__.'/PortalSnapshotReader.php';

/** Shared homepage read boundary for PHP rendering and the R17 API.
 * No refresh, lock admission, provider calls or network transport here.
 * Legacy keeps request-local caching and its established product-card policy;
 * the public API uses a strict, non-mutating observation and an allowlist.
 */
final class DF_PortalHomeOffersQuery {
    public static function cachePath(string $market): string {
        return DF_ROOT . '/app/cache/portal-offers-v4-' . strtolower($market) . '.json';
    }
    public static function legacy(string $market): array {
        return df_portal_offers_cached_entry($market, DF_PortalSnapshotReader::read(self::cachePath($market)));
    }
    public static function publicResponse(string $market): array {
        require_once __DIR__.'/PortalHomeOffersReadModel.php';
        $now=time();
        $root=DF_PortalAuthorityMode::root();
        $before=DF_PortalAuthorityMode::read($root);
        if($before==='invalid')throw new RuntimeException('Authority unavailable');
        $enabled=df_portal_offers_api_enabled($market);
        $entry=$enabled?DF_PortalSnapshotStorage::instance()->observeReadOnly(self::cachePath($market),$now):null;
        $payload=DF_PortalHomeOffersReadModel::build($market,$enabled?($entry===null?'empty':'ready'):'disabled',$entry['items']??[],$now,df_portal_offers_max_items());
        if(DF_PortalAuthorityMode::read($root)!==$before)throw new RuntimeException('Authority changed');
        return $payload;
    }
}
