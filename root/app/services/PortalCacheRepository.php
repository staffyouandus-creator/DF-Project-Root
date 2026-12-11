<?php
declare(strict_types=1);
/** Internal storage contract only. Existing commercial readers and writers are unchanged.
 * Payload is opaque to storage; callers must still validate each commercial item. */
interface DF_PortalCacheRepository {
    public function read(string $key,int $now): ?DF_PortalCacheSnapshot;
}
final class DF_PortalCacheSnapshot {
    public const MAX_BYTES=4194304;
    public const MAX_AGE=3300;
    private function __construct(public readonly string $key,public readonly string $kind,public readonly string $market,public readonly int $fetchedAt,public readonly string $payload) {}
    public static function identity(string $key): ?array {
        if(strlen($key)>255)return null;
        if(preg_match('/^portal-offers-v4-(it|uk|de|fr|es|nl|pl)\.json$/D',$key,$m))return ['homepage',strtoupper($m[1]),4,null];
        if(preg_match('/^portal-category-v2-(it|uk|de|fr|es|nl|pl)-([a-z0-9]+(?:-[a-z0-9]+)*)\.json$/D',$key,$m))return [str_starts_with($m[2],'alt-')?'alternatives':'categories',strtoupper($m[1]),2,$m[2]];
        if(preg_match('/^portal-collection-v3-([a-z0-9]+(?:-[a-z0-9]+)*)\.json$/D',$key,$m))return ['collections','IT',3,$m[1]];
        return null;
    }
    public static function parse(string $key,string $payload,int $now): ?self {
        $id=self::identity($key);if($id===null||$payload===''||strlen($payload)>self::MAX_BYTES||$now<=0)return null;
        $d=json_decode($payload,true,128);if(!is_array($d)||($d['source']??null)!=='creators-api'||($d['schema']??null)!==$id[2]||($d['market']??null)!==$id[1]||!is_array($d['items']??null))return null;
        if($id[0]!=='homepage'&&($d[$id[0]==='collections'?'collection':'category']??null)!==$id[3])return null;
        $at=$d['fetched_at']??null;if(!is_int($at)||$at<=0||$at>$now||$now-$at>self::MAX_AGE)return null;
        return new self($key,$id[0],$id[1],$at,$payload);
    }
    public function expiresAt(): int {return $this->fetchedAt+self::MAX_AGE;}
    public function checksum(): string {return hash('sha256',$this->payload,true);}
}
