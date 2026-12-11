<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/ConfigLocator.php';
require_once dirname(__DIR__, 3) . '/services/CreatorsVaultRepository.php';

final class DF_CreatorsCredentials {
    private static ?DF_CreatorsVaultRepository $vaultRepository = null;

    private static function vault(array $config): DF_CreatorsVaultRepository {
        $test=$config['_test_creators_vault_repository']??null;
        if($test instanceof DF_CreatorsVaultRepository)return $test;
        if(self::$vaultRepository!==null)return self::$vaultRepository;
        require_once dirname(__DIR__,3).'/services/PortalRuntimeState.php';
        $adminPath=DF_ConfigLocator::privatePath('admin.local.php');
        $admin=$adminPath!==null&&is_file($adminPath)?require $adminPath:null;
        $hex=is_array($admin)?strtolower(trim((string)($admin['totp_key_hex']??''))):'';
        if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new RuntimeException('Creators vault key unavailable');
        $master=hex2bin($hex);if(!is_string($master)||strlen($master)!==32)throw new RuntimeException('Creators vault key unavailable');
        $key=hash_hkdf('sha256',$master,32,'DealFinder Creators Vault v1');
        return self::$vaultRepository=new DF_CreatorsVaultRepository(DF_PortalRuntimeConnection::open(),$key,static fn(string $action,int $actorId):bool=>false);
    }

    private static function testBypass(array $config): bool {
        return !isset($config['_test_creators_vault_repository'])
            && !isset($config['_test_marketplace_credential_profiles'])
            && in_array(PHP_SAPI,['cli','cli-server'],true)
            && getenv('DF_R17_DISPOSABLE_MYSQL')==='YES';
    }

    private static function emptyVault(string $source): array {
        return ['client_id'=>'','client_secret'=>'','credential_version'=>'','source'=>$source];
    }

    private static function fromVault(?array $row): array {
        if($row===null)return self::emptyVault('invalid_mysql_vault');
        return ['client_id'=>$row['client_id'],'client_secret'=>$row['client_secret'],'credential_version'=>$row['credential_version'],'source'=>'mysql_vault'];
    }

    public static function load(array $config): array {
        if(!isset($config['_test_marketplace_credential_profiles'])&&!self::testBypass($config)){
            try{$repo=self::vault($config);if(!$repo->schemaExists())return self::loadLegacy($config);$state=$repo->authorityStatus();}
            catch(Throwable $e){return self::emptyVault('mysql_vault_unavailable');}
            if($state['authority']==='mysql'){try{return self::fromVault($repo->resolveProfile('default'));}catch(Throwable $e){return self::emptyVault('invalid_mysql_vault');}}
        }
        return self::loadLegacy($config);
    }

    private static function loadLegacy(array $config): array {
        $clientId = trim((string)getenv('DF_CREATORS_CLIENT_ID'));
        $clientSecret = trim((string)getenv('DF_CREATORS_CLIENT_SECRET'));
        $version = trim((string)getenv('DF_CREATORS_CREDENTIAL_VERSION'));
        $source = ($clientId !== '' || $clientSecret !== '' || $version !== '') ? 'environment' : 'none';

        $secretsPath = DF_ConfigLocator::privatePath('creators.secrets.php');
        if (($clientId === '' || $clientSecret === '' || $version === '') && $secretsPath !== null && is_file($secretsPath)) {
            $secrets = require $secretsPath;
            if (is_array($secrets)) {
                if ($clientId === '') {
                    $clientId = trim((string)($secrets['client_id'] ?? ''));
                }
                if ($clientSecret === '') {
                    $clientSecret = trim((string)($secrets['client_secret'] ?? ''));
                }
                if ($version === '') {
                    $version = trim((string)($secrets['credential_version'] ?? ''));
                }
                $source = $source === 'environment' ? 'mixed' : 'private_file';
            }
        }

        if ($version === '') {
            $version = trim((string)($config['credential_version'] ?? '3.2'));
        }
        if (!in_array($version, ['3.1', '3.2', '3.3'], true)) {
            $version = '3.2';
        }

        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'credential_version' => $version,
            'source' => $source,
        ];
    }

    /**
     * Optional per-market credential profiles in canonical server-side file:
     *   app/config/creators.secrets.php; legacy marketplace file is supported.
     * A mapped market NEVER silently falls back to the default credential if
     * its selected profile is incomplete, missing or has an invalid version.
     */
    public static function loadForMarketplace(array $config, string $marketCode): array {
        $marketCode=strtoupper(trim($marketCode));
        if(!preg_match('/^[A-Z]{2}$/D',$marketCode))return self::load($config);
        if(!isset($config['_test_marketplace_credential_profiles'])&&!self::testBypass($config)){
            try{$repo=self::vault($config);if(!$repo->schemaExists())return self::loadForMarketplaceLegacy($config,$marketCode);$state=$repo->authorityStatus();}
            catch(Throwable $e){return self::emptyVault('mysql_vault_unavailable');}
            if($state['authority']==='mysql'){try{return self::fromVault($repo->resolveForMarketplace($marketCode));}catch(Throwable $e){return self::emptyVault('invalid_mysql_vault');}}
        }
        return self::loadForMarketplaceLegacy($config,$marketCode);
    }

    private static function loadForMarketplaceLegacy(array $config,string $marketCode): array {
        $base = self::loadLegacy($config);
        $marketCode = strtoupper(trim($marketCode));
        if (!preg_match('/^[A-Z]{2}$/D', $marketCode)) return $base;
        if (isset($config['_test_marketplace_credential_profiles'])) {
            $raw = $config['_test_marketplace_credential_profiles'];
        } else {
            // One canonical private file for default + marketplace profiles.
            // Existing installations with two secret files continue to work;
            // only migrate by explicit admin action after backing both up.
            $primaryPath = DF_ConfigLocator::privatePath('creators.secrets.php');
            $primary = $primaryPath !== null && is_file($primaryPath) ? (require $primaryPath) : [];
            $primary = is_array($primary) ? $primary : [];
            $legacyPath = DF_ConfigLocator::privatePath('creators.marketplace.secrets.php');
            $legacy = $legacyPath !== null && is_file($legacyPath) ? (require $legacyPath) : [];
            $legacy = is_array($legacy) ? $legacy : [];
            $raw = [
                'profiles' => array_replace(
                    (array)($legacy['profiles'] ?? []),
                    (array)($primary['profiles'] ?? [])
                ),
                'marketplace_profiles' => array_replace(
                    (array)($legacy['marketplace_profiles'] ?? []),
                    (array)($primary['marketplace_profiles'] ?? [])
                ),
            ];
        }
        return self::resolveMarketplace($config,$base,is_array($raw)?$raw:[],$marketCode);
    }

    /** Pure profile policy for explicit staging credentials; no file/env access. */
    /**
     * Server-only migration snapshot. Contains plaintext in memory and must never
     * be returned to HTML, JSON, logs or browser-visible diagnostics.
     */
    public static function legacySnapshotForMigration(array $config): array {
        $base=self::loadLegacy($config);
        $read=static function(string $name):array {
            $path=DF_ConfigLocator::privatePath($name);
            if($path===null||!is_file($path))return [];
            $value=require $path;
            if(!is_array($value))throw new RuntimeException('Invalid private Creators configuration');
            return $value;
        };
        $primary=$read('creators.secrets.php');
        $legacy=$read('creators.marketplace.secrets.php');
        $raw=[
            'profiles'=>array_replace((array)($legacy['profiles']??[]),(array)($primary['profiles']??[])),
            'marketplace_profiles'=>array_replace((array)($legacy['marketplace_profiles']??[]),(array)($primary['marketplace_profiles']??[])),
        ];
        $allowed=['default','shared','it','de','fr','es','uk','nl','pl'];
        $defaultVersion=in_array($base['credential_version']??null,['3.1','3.2','3.3'],true)?$base['credential_version']:'3.2';
        $profiles=['default'=>[
            'credential_version'=>$defaultVersion,
            'client_id'=>is_string($base['client_id']??null)&&$base['client_id']!==''?$base['client_id']:null,
            'client_secret'=>is_string($base['client_secret']??null)&&$base['client_secret']!==''?$base['client_secret']:null,
        ]];
        foreach($raw['profiles'] as $id=>$entry){
            if(!is_string($id)||!is_array($entry))throw new RuntimeException('Invalid Creators profile structure');
            $id=strtolower(trim($id));
            if(!in_array($id,$allowed,true))throw new RuntimeException('Unsupported Creators profile identifier');
            $version=trim((string)($entry['credential_version']??''));
            $validVersion=in_array($version,['3.1','3.2','3.3'],true);
            $profiles[$id]=[
                'credential_version'=>$validVersion?$version:$defaultVersion,
                'client_id'=>$validVersion&&is_string($entry['client_id']??null)&&trim($entry['client_id'])!==''?trim($entry['client_id']):null,
                'client_secret'=>$validVersion&&is_string($entry['client_secret']??null)&&trim($entry['client_secret'])!==''?trim($entry['client_secret']):null,
            ];
        }
        $routes=[];$expected=[];$markets=['IT','DE','FR','ES','UK','NL','PL'];
        foreach($markets as $market){
            $resolved=self::resolveMarketplace($config,$base,$raw,$market);
            $mapped=$raw['marketplace_profiles'][$market]??null;
            if(($resolved['source']??'')==='invalid_marketplace_profile'){
                $target='disabled';
            }elseif($mapped===null||$mapped==='@default'){
                $target='default';
            }elseif(is_string($mapped)&&in_array(strtolower(trim($mapped)),$allowed,true)){
                $target=strtolower(trim($mapped));
                if(!isset($profiles[$target]))$profiles[$target]=['credential_version'=>$defaultVersion,'client_id'=>null,'client_secret'=>null];
            }else{
                $target='disabled';
            }
            if($target==='disabled'&&!isset($profiles['disabled']))$profiles['disabled']=['credential_version'=>$defaultVersion,'client_id'=>null,'client_secret'=>null];
            $routes[$market]=$target;
            $expected[$market]=[
                'client_id'=>is_string($resolved['client_id']??null)?$resolved['client_id']:'',
                'client_secret'=>is_string($resolved['client_secret']??null)?$resolved['client_secret']:'',
                'credential_version'=>is_string($resolved['credential_version']??null)?$resolved['credential_version']:'',
                'source'=>(string)($resolved['source']??'invalid_marketplace_profile'),
            ];
        }
        return ['profiles'=>$profiles,'marketplace_profiles'=>$routes,'expected_marketplaces'=>$expected,'default_source'=>(string)($base['source']??'none'),'source_files'=>['primary'=>is_file(DF_ConfigLocator::privatePath('creators.secrets.php')??''),'legacy'=>is_file(DF_ConfigLocator::privatePath('creators.marketplace.secrets.php')??'')]];
    }
    public static function resolveMarketplace(array $config,array $base,array $profiles,string $marketCode): array {
        $marketCode=strtoupper(trim($marketCode));
        if(!preg_match('/^[A-Z]{2}$/D',$marketCode))return $base;
        $routing = is_array($profiles['marketplace_profiles'] ?? null) ? $profiles['marketplace_profiles'] : [];
        $required = array_map('strtoupper', (array)($config['require_marketplace_profiles'] ?? []));
        if (in_array($marketCode, $required, true) && !array_key_exists($marketCode, $routing)) {
            return ['client_id'=>'', 'client_secret'=>'', 'credential_version'=>'', 'source'=>'invalid_marketplace_profile'];
        }
        // A public portal request must use a country-specific route abroad.
        // IT keeps the historically configured common profile unless explicitly mapped.
        if (!empty($config['_df_portal_market_credentials']) && $marketCode!=='IT' &&
            (!array_key_exists($marketCode,$routing) || $routing[$marketCode]==='@default')) {
            return ['client_id'=>'','client_secret'=>'','credential_version'=>'','source'=>'invalid_marketplace_profile'];
        }
        return self::selectForMarketplace($base, $profiles, $marketCode);
    }

    /** Pure selector, permitting tests without creating or loading real secrets. */
    public static function selectForMarketplace(array $base, array $raw, string $marketCode): array {
        $routing = is_array($raw['marketplace_profiles'] ?? null) ? $raw['marketplace_profiles'] : [];
        if (!array_key_exists($marketCode, $routing)) return $base;
        $name = $routing[$marketCode];
        // Explicit route to the common profile; no implicit fallback on invalid named profiles.
        if ($name === '@default') return $base;
        $profiles = is_array($raw['profiles'] ?? null) ? $raw['profiles'] : [];
        $profile = is_string($name) && isset($profiles[$name]) && is_array($profiles[$name]) ? $profiles[$name] : [];
        $id = isset($profile['client_id']) && is_string($profile['client_id']) ? trim($profile['client_id']) : '';
        $secret = isset($profile['client_secret']) && is_string($profile['client_secret']) ? trim($profile['client_secret']) : '';
        $version = isset($profile['credential_version']) && is_string($profile['credential_version']) ? trim($profile['credential_version']) : '';
        if ($id === '' || $secret === '' || !in_array($version, ['3.1','3.2','3.3'], true)) {
            return ['client_id'=>'', 'client_secret'=>'', 'credential_version'=>'', 'source'=>'invalid_marketplace_profile'];
        }
        return ['client_id'=>$id, 'client_secret'=>$secret, 'credential_version'=>$version, 'source'=>'marketplace_private_file'];
    }

}
