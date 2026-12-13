<?php
declare(strict_types=1);
// Only the disposable service and reconstructed ROOT in this CI workflow.
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3715_DISPOSABLE')!=='YES')throw new RuntimeException('CI only');
$root=realpath($argv[1]??'');$temp=realpath(getenv('RUNNER_TEMP')?:'');
if(!$root||!$temp||!str_starts_with($root,$temp.'/')||basename($root)!=='df-runtime-wiring-candidate')throw new RuntimeException('Fixture ROOT required');
define('DF_INTERNAL',true);define('DF_ROOT',$root);
require_once $root.'/app/modules/admin/CreatorsVaultAdmin.php';
require_once $root.'/app/services/CreatorsVaultRepository.php';
require_once $root.'/app/services/CreatorsVaultKeyProvider.php';
require_once $root.'/app/modules/search-engine/services/CreatorsCredentials.php';
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_AUTOCOMMIT=>true]);
if($pdo->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||$pdo->query('SELECT CURRENT_USER()')->fetchColumn()!=='dfqa@%')throw new RuntimeException('Fixture DB required');
if(DF_CreatorsVaultRepository::inspectAuthority($pdo)['schema']!=='missing')throw new RuntimeException('Vault must be absent');
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException('FAIL '.$label);$n++;}
function rejected(callable $f,string $label):void{try{$f();}catch(Throwable){ck(true,$label);return;}ck(false,$label);}
function resetVault():void{$r=new ReflectionProperty(DF_CreatorsCredentials::class,'vaultRepository');$r->setAccessible(true);$r->setValue(null,null);}
$envs=['DF_CREATORS_VAULT_KEY_HEX','DF_CREATORS_CLIENT_ID','DF_CREATORS_CLIENT_SECRET','DF_CREATORS_CREDENTIAL_VERSION','DF_R17_CREATORS_VAULT_TEST_BYPASS'];
foreach($envs as $env)if(getenv($env)!==false)throw new RuntimeException('Unexpected fixture environment');
$cfg=$root.'/app/config/';$paths=[$cfg.'creators.secrets.php',$cfg.'creators.marketplace.secrets.php',$cfg.'creators-vault-key.local.php'];
foreach($paths as $p)if(file_exists($p)||is_link($p))throw new RuntimeException('Unexpected private fixture');
function putFixture(string $p,array $v):void{if(file_put_contents($p,"<?php\nreturn ".var_export($v,true).";\n",LOCK_EX)===false)throw new RuntimeException('Fixture write failed');}
$key=bin2hex(random_bytes(32));$id='SYNTHETIC_'.bin2hex(random_bytes(8));$secret='SYNTHETIC_'.bin2hex(random_bytes(16));$de='SYNTHETIC_'.bin2hex(random_bytes(16));
$primary=['client_id'=>$id,'client_secret'=>$secret,'credential_version'=>'3.2','profiles'=>['de'=>['client_id'=>$id,'client_secret'=>$de,'credential_version'=>'3.3']],'marketplace_profiles'=>['DE'=>'de','FR'=>'@default','PL'=>'missing']];
$config=['credential_version'=>'3.2','_test_creators_vault_pdo'=>$pdo];
$contexts=[[],['require_marketplace_profiles'=>['NL','FR']],['_df_portal_market_credentials'=>true],['_df_portal_market_credentials'=>true,'require_marketplace_profiles'=>['IT']]];
$markets=['IT','DE','FR','ES','UK','NL','PL'];
$auth=true;$schemaCreated=false;
try{
    putFixture($paths[0],$primary);putFixture($paths[1],['profiles'=>[],'marketplace_profiles'=>[]]);putFixture($paths[2],['key_hex'=>$key]);
    $admin=new DF_CreatorsVaultAdmin($pdo,$key,function(string $action,int $actor)use(&$auth):bool{return $auth&&$actor===1;});
    ck($admin->schemaStatus()['schema']==='missing','Schema missing');
    ck(($admin->preview($config)['operation']??null)===null,'Missing schema cannot import');
    $sql=file_get_contents(dirname(__DIR__,2).'/engine/migrations/mysql/r17-creators-vault-v1.sql');$schemaCreated=true;
    foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $stmt)if(trim($stmt)!=='')$pdo->exec($stmt);
    ck($admin->schemaStatus()['schema']==='ready','Exact six-table schema');
    ck($admin->authorityStatus()['authority']==='file','Initial file authority');
    $bad=$primary;$bad['profiles']['default']=['client_id'=>$id,'client_secret'=>$de,'credential_version'=>'3.2'];putFixture($paths[0],$bad);
    ck(($admin->preview($config)['operation']??null)===null,'Ambiguous named default blocked');
    $bad=$primary;$bad['marketplace_profiles']['ZZ']='@default';putFixture($paths[0],$bad);
    ck(($admin->preview($config)['operation']??null)===null,'Unsupported marketplace blocked');
    putFixture($paths[0],$primary);
    $expected=[];
    foreach($contexts as $i=>$context)foreach($markets as $market){
        $r=DF_CreatorsCredentials::loadForMarketplace($context+$config,$market);
        $expected[$i][$market]=array_intersect_key($r,array_flip(['client_id','client_secret','credential_version']));
    }
    $preview=$admin->preview($config);
    ck($preview['operation']==='import'&&$preview['profile_count']===4&&$preview['marketplace_count']===7,'Import-only preview and implicit alias');
    $serialized=json_encode($preview,JSON_THROW_ON_ERROR);
    ck(!str_contains($serialized,$secret)&&!str_contains($serialized,$id)&&!str_contains($serialized,$de)&&!str_contains($serialized,$key),'Preview redacted');
    rejected(fn()=>$admin->transition('activate',$preview['token'],1,$config),'Cannot skip import');
    $auth=false;rejected(fn()=>$admin->transition('import',$preview['token'],1,$config),'Authorization revoked');$auth=true;
    $result=$admin->transition('import',$preview['token'],1,$config);
    ck($result['authority']==='file'&&$result['revision']===0,'Import leaves file authoritative');
    ck(DF_CreatorsCredentials::load($config)['source']==='private_file','Runtime still file');
    rejected(fn()=>$admin->transition('import',$preview['token'],1,$config),'Import replay refused');
    $next=$admin->preview($config);ck($next['operation']==='activate','Independent activation preview');
    $bad=$primary;$bad['client_secret']='SYNTHETIC_'.bin2hex(random_bytes(16));putFixture($paths[0],$bad);
    rejected(fn()=>$admin->transition('activate',$next['token'],1,$config),'Source changed after approval');
    ck($admin->authorityStatus()['authority']==='file','Source divergence does not activate');
    putFixture($paths[0],$primary);
    $next=$admin->preview($config);$result=$admin->transition('activate',$next['token'],1,$config);
    ck($result['authority']==='mysql'&&$result['revision']===1,'Activation separate revision');
    resetVault();
    foreach($contexts as $i=>$context)foreach($markets as $market){
        $r=DF_CreatorsCredentials::loadForMarketplace($context+$config,$market);
        $actual=array_intersect_key($r,array_flip(['client_id','client_secret','credential_version']));
        ck($actual===$expected[$i][$market],'Legacy/SQL credential policy parity '.$i.' '.$market);
    }
    $repo=new DF_CreatorsVaultRepository($pdo,hash_hkdf('sha256',hex2bin($key),32,'DealFinder Creators Vault v1'),static fn($action,$actor)=>$actor===1);
    ck($repo->marketplaceAssignments()['NL']['profile_id']==='implicit'&&$repo->marketplaceAssignments()['FR']['profile_id']==='default','Implicit versus explicit route recorded');
    ck($repo->readProfileForServer('implicit')['client_secret']===null,'No copied secret in alias');
    $undo=$admin->preview($config);ck($undo['operation']==='deactivate','Pristine file rollback available');
    ck($admin->transition('deactivate',$undo['token'],1,$config)['authority']==='file','Safe rollback without file overwrite');
    resetVault();ck(DF_CreatorsCredentials::load($config)['source']==='private_file','Legacy restored');
    $activate=$admin->preview($config);ck($activate['operation']==='activate','Reactivation after clean rollback');
    $admin->transition('activate',$activate['token'],1,$config);
    $replacement='SYNTHETIC_'.bin2hex(random_bytes(16));$profile=$repo->profileStatus('default');
    $repo->saveProfile('default','3.2',null,$replacement,$profile['revision'],1);resetVault();
    ck(DF_CreatorsCredentials::loadForMarketplace($config,'NL')['client_secret']===$replacement,'Implicit alias tracks default update');
    ck(DF_CreatorsCredentials::loadForMarketplace($config+['_df_portal_market_credentials'=>true],'NL')['client_secret']==='','Foreign portal remains restricted');
    ck(($admin->preview($config)['operation']??null)===null,'Rollback prohibited after SQL edit');
    $report=['passed'=>true,'checks'=>$n,'production_changed'=>false,'synthetic_only'=>true];
    file_put_contents($root.'/../v3715-vault-cutover-report.json',json_encode($report,JSON_THROW_ON_ERROR)."\n");
    echo "PASS $n separate Vault migration and runtime policy assertions\n";
}finally{
    resetVault();
    // Only the fresh disposable fixture database, never a production migration.
    if($schemaCreated)foreach(['df_creators_marketplace_revisions','df_creators_vault_profile_revisions','df_creators_vault_audit','df_creators_marketplace_profiles','df_creators_vault_profiles','df_creators_vault_schema'] as $table)$pdo->exec('DROP TABLE IF EXISTS '.$table);
    foreach($paths as $p)if(is_file($p))unlink($p);
}
