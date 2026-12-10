<?php
declare(strict_types=1);
if(getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
$root=realpath($argv[1]??'');
if($root===false)throw new RuntimeException('ROOT missing');
foreach([
    $root.'/app/services/CreatorsVaultRepository.php',
    $root.'/app/modules/search-engine/services/CreatorsCredentials.php',
    $root.'/app/modules/admin/CreatorsVaultAdmin.php',
    $root.'/app/modules/admin/AdminOperationalConfig.php',
] as $file)if(!is_file($file))throw new RuntimeException('Admin vault fixture missing');
if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
require_once $root.'/app/services/CreatorsVaultRepository.php';
require_once $root.'/app/modules/search-engine/services/CreatorsCredentials.php';
require_once $root.'/app/modules/admin/AdminOperationalConfig.php';
require_once $root.'/app/modules/admin/CreatorsVaultAdmin.php';
function avck(bool $ok,string $label):void{if(!$ok)throw new RuntimeException('FAIL Creators Admin vault: '.$label);echo "PASS Creators Admin vault: ".$label."\n";}
function avreject(callable $fn,string $label):void{try{$fn();}catch(Throwable $e){avck(true,$label);return;}throw new RuntimeException('FAIL Creators Admin vault: '.$label);}
$user=getenv('DF_R17_MYSQL_USER')?:'root';$password=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$bootstrap=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false]);
$bootstrap->exec('DROP DATABASE IF EXISTS df_creators_admin_ci');
$bootstrap->exec('CREATE DATABASE df_creators_admin_ci CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci');
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_creators_admin_ci;charset=utf8mb4',$user,$password,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$sql=file_get_contents(__DIR__.'/r17-creators-vault-schema.sql');
$sql=preg_replace('/^\\s*--.*$/m','',$sql)??$sql;
foreach(preg_split('/;\\s*(?:\\r?\\n|$)/',$sql) as $statement){$statement=trim($statement);if($statement!==''&&!str_starts_with($statement,'--'))$pdo->exec($statement);}
avck((int)$pdo->query('SELECT COUNT(*) FROM df_creators_vault_schema')->fetchColumn()===1,'isolated vault schema fixture ready');
$primaryPath=DF_ConfigLocator::privatePath('creators.secrets.php');
$legacyPath=DF_ConfigLocator::privatePath('creators.marketplace.secrets.php');
if($primaryPath===null||$legacyPath===null)throw new RuntimeException('Private Creators paths unavailable');
$originals=[];
foreach([$primaryPath,$legacyPath] as $p)$originals[$p]=is_file($p)?file_get_contents($p):null;
try{
    if(!is_dir(dirname($primaryPath))&&!mkdir(dirname($primaryPath),0700,true)&&!is_dir(dirname($primaryPath)))throw new RuntimeException('Private config directory unavailable');
    $primary=[
        'client_id'=>'migration-default-id',
        'client_secret'=>'migration-default-secret',
        'credential_version'=>'3.2',
        'profiles'=>['de'=>['client_id'=>'migration-de-id','client_secret'=>'migration-de-secret','credential_version'=>'3.2']],
        'marketplace_profiles'=>['DE'=>'de','FR'=>'@default'],
    ];
    $legacy=['profiles'=>[],'marketplace_profiles'=>[]];
    file_put_contents($primaryPath,"<?php\nreturn ".var_export($primary,true).";\n",LOCK_EX);
    file_put_contents($legacyPath,"<?php\nreturn ".var_export($legacy,true).";\n",LOCK_EX);
    $master=random_bytes(32);$key=hash_hkdf('sha256',$master,32,'DealFinder Creators Vault v1');
    $authorize=static fn(string $action,int $actorId):bool=>true;
    $admin=new DF_CreatorsVaultAdmin($pdo,bin2hex($master),$authorize);
    $searchConfig=['credential_version'=>'3.2','_df_portal_market_credentials'=>true];
    $preview=$admin->preview($searchConfig);
    avck($preview['schema']==='ready'&&$preview['authority']==='file','preflight reports schema and file authority');
    avck($preview['operation']==='import_activate'&&$preview['can_import']===true,'preflight permits explicit import and activation');
    avck($preview['profile_count']===3&&$preview['marketplace_count']===7,'preflight resolves default, regional and disabled profiles');
    $encoded=json_encode($preview,JSON_THROW_ON_ERROR);
    avck(!str_contains($encoded,'migration-default-secret')&&!str_contains($encoded,'migration-de-secret'),'preflight redacts every credential');
    $activated=$admin->transition('import_activate',$preview['token'],7,$searchConfig);
    avck($activated['authority']==='mysql'&&$activated['revision']===1,'Admin transition imports and activates SQL authority');
    $runtimeRepo=new DF_CreatorsVaultRepository($pdo,$key,static fn(string $action,int $actorId):bool=>false);
    $it=DF_CreatorsCredentials::loadForMarketplace(['_test_creators_vault_repository'=>$runtimeRepo],'IT');
    $de=DF_CreatorsCredentials::loadForMarketplace(['_test_creators_vault_repository'=>$runtimeRepo],'DE');
    $fr=DF_CreatorsCredentials::loadForMarketplace(['_test_creators_vault_repository'=>$runtimeRepo],'FR');
    avck($it['source']==='mysql_vault'&&$it['client_secret']==='migration-default-secret','runtime IT reads default SQL credentials');
    avck($de['source']==='mysql_vault'&&$de['client_secret']==='migration-de-secret','runtime DE reads regional SQL credentials');
    avck($fr['source']==='invalid_mysql_vault'&&$fr['client_secret']==='','required @default market remains fail-closed');
    $status=$admin->operationalStatus();
    avck($status['authority']==='mysql'&&preg_match('/^[a-f0-9]{64}$/D',$status['revision'])===1,'Admin status exposes signed revision only');
    $saved=$admin->save(['profile'=>'de','client_id'=>'','client_secret'=>'migration-de-secret-v2','version'=>'3.2','market'=>'IT'],$status['revision'],7);
    avck($saved['profile']['revision']===2&&$saved['marketplace']['profile_id']==='de'&&$saved['marketplace']['revision']===2,'Admin save commits credentials and marketplace route atomically');
    $it2=$runtimeRepo->resolveForMarketplace('IT');
    avck($it2!==null&&$it2['client_secret']==='migration-de-secret-v2','SQL runtime sees the committed route and credential');
    avreject(fn()=>$admin->save(['profile'=>'de','client_id'=>'','client_secret'=>'stale-secret','version'=>'3.2','market'=>'IT'],$status['revision'],7),'stale Admin form token rejected');
    $after=$admin->preview($searchConfig);
    avck($after['authority']==='mysql'&&$after['can_deactivate']===false&&$after['operation']===null,'file rollback is blocked after SQL edits');
}finally{
    foreach($originals as $p=>$value){if($value===null){if(is_file($p))@unlink($p);}else file_put_contents($p,$value,LOCK_EX);}
    $bootstrap->exec('DROP DATABASE IF EXISTS df_creators_admin_ci');
}
