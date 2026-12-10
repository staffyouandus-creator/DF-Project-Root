<?php
declare(strict_types=1);
$root=realpath($argv[1]??'');
if($root===false||!is_file($root.'/app/modules/search-engine/services/CreatorsCredentials.php')||!is_file($root.'/app/config/ConfigLocator.php'))throw new RuntimeException('Creators vault patch ROOT invalid');
$copy=__DIR__.'/../../src/Database/CreatorsVaultRepository.php';
if(!is_file($copy))throw new RuntimeException('Creators vault repository source missing');
$target=$root.'/app/services/CreatorsVaultRepository.php';
if(!is_dir(dirname($target))&&!mkdir(dirname($target),0755,true)&&!is_dir(dirname($target)))throw new RuntimeException('Creators vault service directory unavailable');
if(!copy($copy,$target))throw new RuntimeException('Creators vault repository copy failed');
$path=$root.'/app/modules/search-engine/services/CreatorsCredentials.php';
$s=file_get_contents($path);
$replace=static function(string $old,string $new,int $expected=1)use(&$s):void{$n=substr_count($s,$old);if($n!==$expected)throw new RuntimeException('CreatorsCredentials anchor mismatch: '.$n);$s=str_replace($old,$new,$s);};
$replace("require_once dirname(__DIR__, 3) . '/config/ConfigLocator.php';",
"require_once dirname(__DIR__, 3) . '/config/ConfigLocator.php';\nrequire_once dirname(__DIR__, 3) . '/services/CreatorsVaultRepository.php';");
$oldLoad=<<<'OLD'
final class DF_CreatorsCredentials {
    public static function load(array $config): array {
OLD;
$newLoad=<<<'NEW'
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
            try{$repo=self::vault($config);$state=$repo->authorityStatus();}
            catch(Throwable $e){return self::emptyVault('mysql_vault_unavailable');}
            if($state['authority']==='mysql'){try{return self::fromVault($repo->resolveProfile('default'));}catch(Throwable $e){return self::emptyVault('invalid_mysql_vault');}}
        }
        return self::loadLegacy($config);
    }

    private static function loadLegacy(array $config): array {
NEW;
$replace($oldLoad,$newLoad);
$oldMarket=<<<'OLD'
    public static function loadForMarketplace(array $config, string $marketCode): array {
        $base = self::load($config);
OLD;
$newMarket=<<<'NEW'
    public static function loadForMarketplace(array $config, string $marketCode): array {
        $marketCode=strtoupper(trim($marketCode));
        if(!preg_match('/^[A-Z]{2}$/D',$marketCode))return self::load($config);
        if(!isset($config['_test_marketplace_credential_profiles'])&&!self::testBypass($config)){
            try{$repo=self::vault($config);$state=$repo->authorityStatus();}
            catch(Throwable $e){return self::emptyVault('mysql_vault_unavailable');}
            if($state['authority']==='mysql'){try{return self::fromVault($repo->resolveForMarketplace($marketCode));}catch(Throwable $e){return self::emptyVault('invalid_mysql_vault');}}
        }
        return self::loadForMarketplaceLegacy($config,$marketCode);
    }

    private static function loadForMarketplaceLegacy(array $config,string $marketCode): array {
        $base = self::loadLegacy($config);
NEW;
$replace($oldMarket,$newMarket);

$resolveAnchor=<<<'ANCHOR'
    public static function resolveMarketplace(array $config,array $base,array $profiles,string $marketCode): array {
ANCHOR;
$migrationMethod=<<<'METHOD'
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
        $required=array_map('strtoupper',(array)($config['require_marketplace_profiles']??[]));
        foreach($markets as $market){
            $resolved=self::resolveMarketplace($config,$base,$raw,$market);
            $mapped=$raw['marketplace_profiles'][$market]??null;
            if(($resolved['source']??'')==='invalid_marketplace_profile'){
                $target='disabled';
            }elseif($mapped===null||$mapped==='@default'){
                $target=in_array($market,$required,true)?'disabled':'default';
            }elseif(is_string($mapped)&&in_array($mapped,$allowed,true)){
                $target=$mapped;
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
        return ['profiles'=>$profiles,'marketplace_profiles'=>$routes,'expected_marketplaces'=>$expected,'source_files'=>['primary'=>is_file(DF_ConfigLocator::privatePath('creators.secrets.php')??''),'legacy'=>is_file(DF_ConfigLocator::privatePath('creators.marketplace.secrets.php')??'')]];
    }

METHOD;
$replace($resolveAnchor,$migrationMethod.$resolveAnchor);

if(file_put_contents($path,$s,LOCK_EX)===false)throw new RuntimeException('CreatorsCredentials write failed');
echo "PASS Creators credentials runtime now selects SQL authority without file fallback\n";
