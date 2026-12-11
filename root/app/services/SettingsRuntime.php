<?php
declare(strict_types=1);
/** R6: the SQL migration ledger is the sole authority selector. Version 2 is
 * the R5 staged schema; version 3 is the same schema with SQL ownership.
 * Missing, malformed or inaccessible ledger is never a legacy fallback.
 * Installation requires R5 schema ready. No new runtime configuration file. */
final class DF_SettingsRuntime {
    public const DOMAINS=['offers','provider','forward'];
    public const LEGACY_KEY='r17-r5-settings-v2';
    public const MYSQL_KEY='r17-r6-settings-v3';
    public const CMS_KEY='r17-r7-cms-v4';
    public const SEO_KEY='r17-r8-seo-v5';
    private static ?PDO $reader=null;
    private static ?string $requestMode=null;
    private static function reader():PDO {
        require_once __DIR__.'/PortalRuntimeState.php';
        return self::$reader??=DF_PortalRuntimeConnection::open();
    }
    public static function supported(string $domain):bool{return in_array($domain,self::DOMAINS,true);}
    private static function state(?PDO $pdo=null):string {
        if($pdo===null)return self::$requestMode??=self::state(self::reader());
        $q=$pdo->query('SELECT migration_key,schema_version FROM df_settings_schema_version ORDER BY migration_key LIMIT 2');
        if($q===false)throw new RuntimeException('Settings authority unavailable');
        try{$rows=$q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(count($rows)!==1)throw new RuntimeException('Settings authority invalid');
        $key=$rows[0]['migration_key']??null;$version=(int)($rows[0]['schema_version']??0);
        if($key===self::LEGACY_KEY&&$version===2)return 'legacy';
        if($key===self::MYSQL_KEY&&$version===3)return 'mysql';
        if($key===self::CMS_KEY&&$version===4)return 'cms';
        if($key===self::SEO_KEY&&$version===5)return 'cms-seo';
        throw new RuntimeException('Settings authority invalid');
    }
    public static function mode(?PDO $pdo=null):string {return self::state($pdo)==='legacy'?'legacy':'mysql';}
    public static function cmsActive(?PDO $pdo=null):bool {return in_array(self::state($pdo),['cms','cms-seo'],true);}
    public static function seoActive(?PDO $pdo=null):bool {return self::state($pdo)==='cms-seo';}
    public static function seoOverrides():array {
        if(!self::seoActive())throw new LogicException('SEO SQL not active');
        require_once __DIR__.'/SeoSettingsRepository.php';
        static $cache=null;
        return $cache??=(new DF_SeoSettingsRepository(self::reader(),static fn()=>false))->readActive();
    }
    public static function cmsOverrides(string $domain):array {
        if(!self::cmsActive())throw new LogicException('CMS not active');
        require_once __DIR__.'/CmsSettingsRepository.php';
        static $cache=[];
        if(!array_key_exists($domain,$cache)){
            $row=(new DF_CmsSettingsRepository(self::reader(),static fn()=>false))->read($domain);
            if($row['revision']<1)throw new RuntimeException('CMS settings missing');
            $cache[$domain]=$row['data'];
        }
        return $cache[$domain];
    }
    public static function active(string $domain,?PDO $pdo=null):bool {
        return self::supported($domain)&&self::mode($pdo)==='mysql';
    }
    public static function service(PDO $pdo,Closure $authorize):DF_SettingsDomainService {
        require_once __DIR__.'/SettingsDomainService.php';
        return new DF_SettingsDomainService(new DF_SettingsRepository($pdo,$authorize));
    }
    public static function overrides(string $domain,array $legacy):array {
        if(!self::active($domain))return $legacy;
        // Independent request-local reader, no Admin transaction or filesystem fallback.
        static $service=null;
        $service??=self::service(self::reader(),static fn()=>false);
        return $service->snapshot($domain,$legacy)['local'];
    }
}
