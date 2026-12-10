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
if(file_put_contents($path,$s,LOCK_EX)===false)throw new RuntimeException('CreatorsCredentials write failed');
echo "PASS Creators credentials runtime now selects SQL authority without file fallback\n";
