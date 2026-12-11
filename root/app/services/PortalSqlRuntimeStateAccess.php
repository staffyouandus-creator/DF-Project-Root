<?php
declare(strict_types=1);
require_once __DIR__.'/PortalSqlOperationalStateRepository.php';
/** B2b staging-only typed access. No factory, no configuration switch and no file fallback.
 * Callers must retain the observation token and hold the appropriate business locks.
 * Not a scheduler, a lock manager, an automatic retry or a production cutover. */
final class DF_PortalSqlRuntimeStateAccess {
    public function __construct(private DF_PortalSqlOperationalStateRepository $repository) {}
    private static function format(string $key): string {
        $kind=DF_PortalOperationalStateMigration::kind($key);
        if($kind===null)throw new DF_PortalSqlStateException('invalid_key');
        if($kind==='retry')return preg_match('/^portal-category-v2-(it|uk|de|fr|es|nl|pl)-alt-/', $key)?'json':'number';
        return in_array($kind,['market_stamp','keyword'],true)?'number':'json';
    }
    private static function requireFormat(string $key,string $format): void {
        if(self::format($key)!==$format)throw new DF_PortalSqlStateException('invalid_type');
    }
    /** Null token/value is confirmed absence, not zero or an unavailable DB. */
    public function observeNumber(string $key): array {
        self::requireFormat($key,'number');$v=$this->repository->read($key);
        if($v===null)return ['token'=>null,'value'=>null];
        if(!preg_match('/^[0-9]{1,12}$/D',$v->payload))throw new DF_PortalSqlStateException('invalid_type');
        return ['token'=>$v,'value'=>(int)$v->payload];
    }
    public function observeJson(string $key): array {
        self::requireFormat($key,'json');$v=$this->repository->read($key);
        if($v===null)return ['token'=>null,'value'=>null];
        $decoded=json_decode($v->payload,true,64);
        if(!is_array($decoded))throw new DF_PortalSqlStateException('invalid_type');
        return ['token'=>$v,'value'=>$decoded];
    }
    public function setNumber(string $key,?DF_PortalSqlStateValue $expected,int $number,int $now): DF_PortalSqlStateValue {
        self::requireFormat($key,'number');
        if($number<0)throw new DF_PortalSqlStateException('invalid_payload');
        return $this->repository->compareAndSet($key,$expected,(string)$number,$now,$now);
    }
    public function setJson(string $key,?DF_PortalSqlStateValue $expected,array $value,int $now): DF_PortalSqlStateValue {
        self::requireFormat($key,'json');$raw=json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        if(!is_string($raw))throw new DF_PortalSqlStateException('invalid_payload');
        return $this->repository->compareAndSet($key,$expected,$raw,$now,$now);
    }
    /** Consume only the observed generation, after the legacy business outcome. */
    public function consumeKeyword(DF_PortalSqlStateValue $expected): void {
        $this->repository->consumeKeyword($expected);
    }
}
