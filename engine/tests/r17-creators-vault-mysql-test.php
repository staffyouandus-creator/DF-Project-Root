<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli' || getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES') throw new RuntimeException('Disposable MySQL opt-in required');
$root=realpath($argv[1]??'');
if($root===false||!is_file($root.'/app/modules/search-engine/services/CreatorsCredentials.php')||!is_file($root.'/app/services/CreatorsVaultRepository.php'))throw new RuntimeException('Creators runtime fixture missing');
require_once $root.'/app/services/CreatorsVaultRepository.php';
if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
require_once $root.'/app/modules/search-engine/services/CreatorsCredentials.php';
$pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
if ($pdo->query('SELECT DATABASE()')->fetchColumn()!=='df_r17_ci') throw new RuntimeException('Wrong disposable database');
$n=0;
function ck(bool $ok,string $label):void {global $n;if(!$ok)throw new RuntimeException('FAIL '.$label);$n++;}
function reject(callable $fn,string $label):void {try{$fn();}catch(Throwable $e){ck(true,$label);return;}throw new RuntimeException('Expected rejection: '.$label);}
$auth=static fn(string $action,int $actor):bool=>in_array($actor,[1,2],true);
$key=random_bytes(32);
$emptyRepo=new DF_CreatorsVaultRepository($pdo,$key,$auth);
ck(!$emptyRepo->schemaExists(),'missing vault schema keeps legacy authority');
putenv('DF_CREATORS_CLIENT_ID=fixture-env-client');
putenv('DF_CREATORS_CLIENT_SECRET=fixture-env-secret');
putenv('DF_CREATORS_CREDENTIAL_VERSION=3.2');
$legacyBefore=DF_CreatorsCredentials::load(['_test_creators_vault_repository'=>$emptyRepo]);
ck($legacyBefore['client_id']==='fixture-env-client'&&$legacyBefore['client_secret']==='fixture-env-secret'&&$legacyBefore['source']==='environment','runtime preserves file authority before SQL schema');
putenv('DF_CREATORS_CLIENT_ID');putenv('DF_CREATORS_CLIENT_SECRET');putenv('DF_CREATORS_CREDENTIAL_VERSION');
foreach (explode(';',file_get_contents(__DIR__.'/../migrations/mysql/r17-creators-vault-v1.sql')) as $statement) if (trim($statement)!=='') $pdo->exec($statement);
ck($emptyRepo->schemaExists(),'vault schema existence is detected');
$repo=new DF_CreatorsVaultRepository($pdo,$key,$auth);
$other=new DF_CreatorsVaultRepository(new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false]),$key,$auth);
$legacyProfiles=[
    'default'=>['credential_version'=>'3.2','client_id'=>'demo-client-default','client_secret'=>'demo-secret-default'],
    'shared'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
    'it'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
    'de'=>['credential_version'=>'3.2','client_id'=>'demo-client-de','client_secret'=>'demo-secret-de'],
    'fr'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
    'es'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
    'uk'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
    'nl'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
    'pl'=>['credential_version'=>'3.2','client_id'=>'','client_secret'=>''],
];
$legacyMappings=['IT'=>'default','DE'=>'de','FR'=>'fr','ES'=>'es','UK'=>'uk','NL'=>'nl','PL'=>'pl'];
reject(fn()=>$repo->importInitialSet($legacyProfiles,['IT'=>'default'],1),'incomplete marketplace map rejected before import');
$import=$repo->importInitialSet($legacyProfiles,$legacyMappings,1);
ck($import['profiles_imported']===9&&$import['marketplaces_imported']===7,'atomic import covers all profiles and marketplaces');
$default=$repo->profileStatus('default');$de=$repo->profileStatus('de');
ck($default['revision']===1&&$de['revision']===1,'first imported profile revisions');
ck($default['has_client_id']&&$default['has_client_secret'],'status reports presence only');
ck(!array_key_exists('client_id',$default)&&!array_key_exists('client_secret',$default),'Admin status never returns credentials');
ck(!array_key_exists('client_secret',$import['profiles']['default']),'migration summary never returns secrets');
$stored=$pdo->query("SELECT * FROM df_creators_vault_profiles WHERE profile_id='default'")->fetch();
$defaultEncryptedRow=$stored;
ck($stored['client_id_cipher']!=='demo-client-default'&&$stored['client_secret_cipher']!=='demo-secret-default','database stores ciphertext');
ck(strpos($stored['client_id_cipher'],'demo-client-default')===false&&strpos($stored['client_secret_cipher'],'demo-secret-default')===false,'plaintext absent from encrypted columns');
ck(strlen($stored['client_id_nonce'])===12&&strlen($stored['client_id_tag'])===16,'GCM nonce and tag sizes');
$authority=$repo->authorityStatus();
ck($authority['authority']==='file'&&$authority['revision']===0,'initial import does not silently change authority');
$repo->activateAuthority(0,1);
ck($repo->authorityStatus()['authority']==='mysql','explicit authority activation');
$repo->restoreFileAuthority(1,1,true);
ck($repo->authorityStatus()['authority']==='file','pristine file rollback is allowed');
$repo->activateAuthority(2,1);
reject(fn()=>$repo->activateAuthority(0,1),'stale authority transition rejected');

 // Hold the singleton row using a separate connection. All mutation paths
 // must wait/refuse rather than write while an authority transition is fenced.
$locker=new PDO('mysql:host=127.0.0.1;port=3306;dbname=df_r17_ci;charset=utf8mb4',getenv('DF_R17_MYSQL_USER'),getenv('DF_R17_MYSQL_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false]);
$pdo->exec('SET SESSION innodb_lock_wait_timeout=1');
$beforeLock=$repo->readProfileForServer('default');
$beforeRoutes=$repo->marketplaceAssignments();
$locker->beginTransaction();
$locker->query('SELECT singleton_id FROM df_creators_vault_schema WHERE singleton_id=1 FOR UPDATE')->closeCursor();
try{
    reject(fn()=>$repo->saveProfile('default','3.2',null,'lock-test',1,1),'profile writer waits for authority fence');
    reject(fn()=>$repo->saveProfileAndAssignment('default','3.2',null,'lock-test',1,'IT','de',1,1),'atomic writer waits for authority fence');
    reject(fn()=>$repo->assignMarketplace('IT','de',1,1),'route writer waits for authority fence');
}finally{$locker->rollBack();}
ck($repo->readProfileForServer('default')===$beforeLock&&$repo->marketplaceAssignments()===$beforeRoutes,'authority contention leaves profiles and routes unchanged');
ck(!$pdo->inTransaction(),'lock timeout rolls back transaction');
// The disabled profile did not exist in the imported nine profiles. Its first
// SQL revision must not be mistaken for an imported revision.
$created=$repo->saveProfile('disabled','3.2',null,null,0,1);
ck($created['revision']===1,'new SQL profile has revision one');
reject(fn()=>$repo->restoreFileAuthority(3,1,true),'rollback refuses new SQL profile even at revision one');
ck($repo->authorityStatus()['authority']==='mysql','refused rollback preserves SQL authority');

$runtimeDefault=DF_CreatorsCredentials::load(['_test_creators_vault_repository'=>$repo]);
$runtimeDe=DF_CreatorsCredentials::loadForMarketplace(['_test_creators_vault_repository'=>$repo],'DE');
$runtimeFr=DF_CreatorsCredentials::loadForMarketplace(['_test_creators_vault_repository'=>$repo],'FR');
ck($runtimeDefault['source']==='mysql_vault'&&$runtimeDefault['client_id']==='demo-client-default','runtime default reads SQL authority');
ck($runtimeDe['source']==='mysql_vault'&&$runtimeDe['client_secret']==='demo-secret-de','runtime marketplace reads SQL authority');
ck($runtimeFr['source']==='invalid_mysql_vault'&&$runtimeFr['client_secret']==='','runtime never falls back for incomplete SQL profile');
$legacyTest=DF_CreatorsCredentials::loadForMarketplace(['credential_version'=>'3.2','_test_marketplace_credential_profiles'=>['profiles'=>['de'=>['client_id'=>'test-id','client_secret'=>'test-secret','credential_version'=>'3.2']],'marketplace_profiles'=>['DE'=>'de']]],'DE');
ck($legacyTest['source']==='marketplace_private_file'&&$legacyTest['client_id']==='test-id','isolated pure-policy test seam remains available');
$it=$repo->resolveForMarketplace('IT');$deResolved=$other->resolveForMarketplace('DE');
ck($it['client_id']==='demo-client-default'&&$it['client_secret']==='demo-secret-default','IT resolves default profile');
ck($deResolved['client_id']==='demo-client-de'&&$deResolved['client_secret']==='demo-secret-de','DE resolves independent profile');
ck($it['credential_version']==='3.2'&&$it['revision']===1,'version and profile revision returned to server consumer');
ck($repo->resolveForMarketplace('FR')===null,'empty profile returns no credentials without file fallback');
reject(fn()=>$repo->importInitialSet($legacyProfiles,$legacyMappings,1),'repeated initial import cannot overwrite SQL');
reject(fn()=>$repo->saveProfile('xx','3.2','demo','demo',0,1),'unknown profile rejected');
reject(fn()=>$repo->saveProfile('default','bad','demo',null,1,1),'invalid credential version rejected');
reject(fn()=>$repo->assignMarketplace('US','default',0,1),'unknown marketplace rejected');
$denied=new DF_CreatorsVaultRepository($pdo,$key,static fn(string $action,int $actor):bool=>false);
reject(fn()=>$denied->saveProfile('default','3.2',null,'unauthorized',1,1),'repository enforces caller authorization');
$atomic=$repo->saveProfileAndAssignment('default','3.2',null,'demo-secret-default-v2',1,'IT','de',1,2);
ck($atomic['profile']['revision']===2&&$atomic['marketplace']['revision']===2,'profile and marketplace route commit atomically');
$resolvedDefault=$repo->resolveProfile('default');
ck($resolvedDefault['client_id']==='demo-client-default'&&$resolvedDefault['client_secret']==='demo-secret-default-v2','null preserves existing client ID in atomic mutation');
$beforeAtomic=$repo->readProfileForServer('default');
reject(fn()=>$repo->saveProfileAndAssignment('default','3.2',null,'must-rollback',2,'IT','default',1,2),'stale route aborts profile write');
$afterAtomic=$repo->readProfileForServer('default');
ck($afterAtomic===$beforeAtomic,'profile write rolled back with stale marketplace route');
$noop=$repo->saveProfile('default','3.2',null,null,2,2);
ck($noop['revision']===2,'no-op does not create revision');
reject(fn()=>$repo->saveProfile('default','3.2',null,'stale-write',1,2),'stale profile writer rejected');
$cleared=$repo->saveProfile('default','3.2','', '',2,2);
ck($cleared['revision']===3&&!$cleared['has_client_secret']&&!$cleared['has_client_id'],'empty string explicitly clears both credentials');
ck($repo->resolveProfile('default')===null,'cleared default profile has no OAuth credentials');
$runtimeCleared=DF_CreatorsCredentials::load(['_test_creators_vault_repository'=>$repo]);
ck($runtimeCleared['source']==='invalid_mysql_vault'&&$runtimeCleared['client_id']==='','runtime fails closed after SQL credential clear');
$runtimeMarket=DF_CreatorsCredentials::loadForMarketplace(['_test_creators_vault_repository'=>$repo],'IT');
ck($runtimeMarket['source']==='mysql_vault'&&$runtimeMarket['client_secret']==='demo-secret-de','runtime follows the atomic marketplace reassignment');
$wrongKey=new DF_CreatorsVaultRepository($pdo,random_bytes(32),$auth);
reject(fn()=>$wrongKey->resolveForMarketplace('DE'),'wrong external key fails authentication');
$deRow=$pdo->query("SELECT * FROM df_creators_vault_profiles WHERE profile_id='de'")->fetch();
$defaultRow=$defaultEncryptedRow;
$swap=$pdo->prepare("UPDATE df_creators_vault_profiles SET client_id_cipher=?,client_id_nonce=?,client_id_tag=?,client_secret_cipher=?,client_secret_nonce=?,client_secret_tag=? WHERE profile_id='de'");
$swap->execute([$defaultRow['client_id_cipher'],$defaultRow['client_id_nonce'],$defaultRow['client_id_tag'],$defaultRow['client_secret_cipher'],$defaultRow['client_secret_nonce'],$defaultRow['client_secret_tag']]);
reject(fn()=>$repo->resolveForMarketplace('DE'),'AAD prevents cross-profile ciphertext substitution');
$restore=$pdo->prepare("UPDATE df_creators_vault_profiles SET credential_version=?,client_id_cipher=?,client_id_nonce=?,client_id_tag=?,client_secret_cipher=?,client_secret_nonce=?,client_secret_tag=? WHERE profile_id='de'");
$restore->execute([$deRow['credential_version'],$deRow['client_id_cipher'],$deRow['client_id_nonce'],$deRow['client_id_tag'],$deRow['client_secret_cipher'],$deRow['client_secret_nonce'],$deRow['client_secret_tag']]);
$pdo->exec("UPDATE df_creators_vault_profiles SET credential_version='3.3' WHERE profile_id='de'");
reject(fn()=>$repo->resolveForMarketplace('DE'),'AAD binds credential schema version');
$restore->execute([$deRow['credential_version'],$deRow['client_id_cipher'],$deRow['client_id_nonce'],$deRow['client_id_tag'],$deRow['client_secret_cipher'],$deRow['client_secret_nonce'],$deRow['client_secret_tag']]);
$pdo->exec("UPDATE df_creators_vault_profiles SET client_secret_tag=REPEAT(CHAR(0),16) WHERE profile_id='de'");
reject(fn()=>$repo->resolveForMarketplace('DE'),'tampered GCM tag rejected');
$restore->execute([$deRow['credential_version'],$deRow['client_id_cipher'],$deRow['client_id_nonce'],$deRow['client_id_tag'],$deRow['client_secret_cipher'],$deRow['client_secret_nonce'],$deRow['client_secret_tag']]);
reject(fn()=>$repo->restoreFileAuthority(3,1,true),'file rollback blocked after SQL changes');
reject(fn()=>$repo->assignMarketplace('IT','shared',1,1),'stale marketplace mapping rejected');
$map=$pdo->query("SELECT profile_id,revision FROM df_creators_marketplace_profiles WHERE marketplace_code='IT'")->fetch();
ck($map['profile_id']==='de'&&(int)$map['revision']===2,'marketplace mapping uses CAS revision');
$repo->assignMarketplace('IT','de',2,2);
ck((int)$pdo->query("SELECT COUNT(*) FROM df_creators_marketplace_revisions WHERE marketplace_code='IT'")->fetchColumn()===2,'mapping history recorded');
$before=$pdo->query("SELECT revision,client_secret_cipher FROM df_creators_vault_profiles WHERE profile_id='de'")->fetch();
$pdo->exec("INSERT INTO df_creators_vault_profile_revisions(profile_id,revision,credential_version,client_id_cipher,client_id_nonce,client_id_tag,client_secret_cipher,client_secret_nonce,client_secret_tag,actor_id) SELECT profile_id,2,credential_version,client_id_cipher,client_id_nonce,client_id_tag,client_secret_cipher,client_secret_nonce,client_secret_tag,actor_id FROM df_creators_vault_profile_revisions WHERE profile_id='de' AND revision=1");
reject(fn()=>$repo->saveProfile('de','3.2',null,'transaction-rollback-secret',1,2),'revision-history failure rolls back profile update');
$after=$pdo->query("SELECT revision,client_secret_cipher FROM df_creators_vault_profiles WHERE profile_id='de'")->fetch();
ck($after===$before,'profile data unchanged after transaction rollback');
$audit=json_encode($pdo->query('SELECT action,changed_fields,profile_id,marketplace_code FROM df_creators_vault_audit')->fetchAll(),JSON_THROW_ON_ERROR);
ck(strpos($audit,'demo-secret-default')===false&&strpos($audit,'demo-secret-de')===false&&strpos($audit,'transaction-rollback-secret')===false,'audit excludes secret material');
$revisionRows=$pdo->query('SELECT client_id_cipher,client_secret_cipher FROM df_creators_vault_profile_revisions')->fetchAll();
foreach($revisionRows as $revisionRow) {
    ck(strpos((string)$revisionRow['client_id_cipher'],'demo-client-')===false,'revision client ID is encrypted');
    ck(strpos((string)$revisionRow['client_secret_cipher'],'demo-secret-')===false,'revision client secret is encrypted');
}
$pdo->exec('UPDATE df_creators_vault_schema SET schema_version=99 WHERE singleton_id=1');
reject(fn()=>$repo->profileStatus('de'),'unknown schema version fails closed');
$pdo->exec("UPDATE df_creators_vault_schema SET schema_version=1,authority='file',authority_revision=999,updated_by=1 WHERE singleton_id=1");
echo "PASS $n Creators vault MySQL assertions (AES-256-GCM, AAD, profile isolation, marketplace routing, CAS, audit redaction, atomic rollback)\\n";
