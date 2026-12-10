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
            try{$repo=self::vault($config);if(!$repo->schemaExists())return self::loadLegacy($config);$state=$repo->authorityStatus();}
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
            try{$repo=self::vault($config);if(!$repo->schemaExists())return self::loadForMarketplaceLegacy($config,$marketCode);$state=$repo->authorityStatus();}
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

METHOD;
$replace($resolveAnchor,$migrationMethod.$resolveAnchor);

if(file_put_contents($path,$s,LOCK_EX)===false)throw new RuntimeException('CreatorsCredentials write failed');

$adminSource=__DIR__.'/../../src/Admin/CreatorsVaultAdmin.php';
if(!is_file($adminSource))throw new RuntimeException('Creators Admin service source missing');
$adminTarget=$root.'/app/modules/admin/CreatorsVaultAdmin.php';
if(!is_dir(dirname($adminTarget))&&!mkdir(dirname($adminTarget),0755,true)&&!is_dir(dirname($adminTarget)))throw new RuntimeException('Admin module directory unavailable');
if(!copy($adminSource,$adminTarget))throw new RuntimeException('Creators Admin service copy failed');

$controllerPath=$root.'/app/modules/admin/AdminController.php';
if(!is_file($controllerPath))throw new RuntimeException('AdminController missing');
$a=file_get_contents($controllerPath);
$arep=static function(string $old,string $new,int $expected=1)use(&$a):void{$n=substr_count($a,$old);if($n!==$expected)throw new RuntimeException('AdminController anchor mismatch: '.$n);$a=str_replace($old,$new,$a);};
$dispatchAnchor=<<<'ANCHOR'
            if ($action==='settings_cms_authority') { $this->settingsCmsAuthority();return; }
ANCHOR;
$dispatchNew=<<<'NEW'
            if ($action==='settings_creators_vault_authority') { $this->settingsCreatorsVaultAuthority();return; }
            if ($action==='settings_cms_authority') { $this->settingsCmsAuthority();return; }
NEW;
$arep($dispatchAnchor,$dispatchNew);
$helper=<<<'HELPER'
    private function creatorsVaultAdmin(): DF_CreatorsVaultAdmin {
        require_once __DIR__.'/CreatorsVaultAdmin.php';
        $authorize=function(string $action,int $actorId):bool{
            $member=$this->settingsCandidateMember();
            return $member!==null&&(int)$member['id']===$actorId
                &&DF_AdminOperationalConfig::allows($member,$_SESSION['df_admin_proof']??[],$this->config,time(),'creators')
                &&DF_AdminAccounts::epochMatches($this->pdo,$actorId,$this->auth->logoutEpoch());
        };
        return new DF_CreatorsVaultAdmin($this->pdo,$this->config['totp_key_hex'],$authorize);
    }

HELPER;
$operationalMethodAnchor=<<<'ANCHOR'
    private function operationalAction(bool $rollback): void {
ANCHOR;
$arep($operationalMethodAnchor,$helper.$operationalMethodAnchor);
$oldOperational=<<<'ANCHOR'
                if(in_array($kind,['tags','editorial'],true)&&DF_SettingsRuntime::cmsActive($this->pdo)){
ANCHOR;
$newOperational=<<<'NEW'
                if($kind==='creators'&&$this->creatorsVaultAdmin()->authorityStatus()['authority']==='mysql'){
                    if($rollback)throw new RuntimeException('Creators vault rollback requires an explicit authority transition');
                    if(!is_array($input))throw new InvalidArgumentException();
                    $this->creatorsVaultAdmin()->save($input,$this->input('revision',64),(int)$m['id']);
                }elseif(in_array($kind,['tags','editorial'],true)&&DF_SettingsRuntime::cmsActive($this->pdo)){
NEW;
$arep($oldOperational,$newOperational);
$authorityMethod=<<<'METHOD'
    private function settingsCreatorsVaultAuthority():void {
        $this->store->locked(function():void{
            $m=$this->settingsCandidateMember();
            if(!$m||!DF_AdminOperationalConfig::allows($m,$_SESSION['df_admin_proof']??[],$this->config,time(),'creators')){http_response_code(403);DF_AdminScreen::message('Accesso negato','La migrazione delle credenziali richiede amministratore e MFA valida.');return;}
            $op=$this->input('creators_vault_operation',32);$token=$this->input('creators_vault_token',64);
            if(!in_array($op,['import_activate','activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token)||$this->input('confirm_creators_vault',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('creators_vault_password',256));$m=$this->settingsCandidateMember();if(!$m)throw new InvalidArgumentException();
            try{
                $this->creatorsVaultAdmin()->transition($op,$token,(int)$m['id'],DF_ConfigRegistry::load('search'));
                $result=$op==='deactivate'?'deactivated':'activated';
            }catch(Throwable $e){$result='error';}
            $_SESSION['df_creators_vault_result']=$result;
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-creators-vault-migration',true,303);
        });
    }
METHOD;
$arep("    private function settingsCmsAuthority():void {",$authorityMethod."\n    private function settingsCmsAuthority():void {");
$showAnchor=<<<'ANCHOR'
                if($section==='settings'&&$status!==null&&in_array('offers',$allowedKinds,true)&&in_array('provider',$allowedKinds,true)&&DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){
ANCHOR;
$showOverride=<<<'SHOW'
                if($section==='settings'&&$status!==null&&in_array('creators',$allowedKinds,true)){
                    try{$vault=$this->creatorsVaultAdmin();$authority=$vault->authorityStatus();if($authority['authority']==='mysql')$status['creators']=$vault->operationalStatus();}
                    catch(Throwable $e){$status['creators']=['ready'=>false,'authority'=>'unavailable','revision'=>'','rollback'=>false];}
                }
SHOW;
$arep($showAnchor,$showOverride."\n".$showAnchor);
$heroMarker=<<<'ANCHOR'
                            $status['_hero_campaign_migration']['result']=$_SESSION['df_hero_campaign_authority_result']??null;unset($_SESSION['df_hero_campaign_authority_result']);
ANCHOR;
$preflight=<<<'PREFLIGHT'
                        if(in_array('creators',$allowedKinds,true)){
                            try{$status['_creators_vault_migration']=$this->store->locked(fn()=>$this->creatorsVaultAdmin()->preview(DF_ConfigRegistry::load('search')));}
                            catch(Throwable $e){$status['_creators_vault_migration']=['requested'=>true,'schema'=>'unavailable','authority'=>'unavailable','profiles'=>[],'marketplaces'=>[],'operation'=>null,'token'=>'','reason'=>'Verifica del vault non disponibile.','source_files'=>[]];}
                            $status['_creators_vault_migration']['result']=$_SESSION['df_creators_vault_result']??null;unset($_SESSION['df_creators_vault_result']);
                        }
PREFLIGHT;
$arep($heroMarker,$heroMarker."\n".$preflight);
if(file_put_contents($controllerPath,$a,LOCK_EX)===false)throw new RuntimeException('AdminController write failed');

$rendererPath=$root.'/app/modules/admin/AdminSettingsRenderer.php';
if(!is_file($rendererPath))throw new RuntimeException('AdminSettingsRenderer missing');
$v=file_get_contents($rendererPath);
$vrep=static function(string $old,string $new,int $expected=1)use(&$v):void{$n=substr_count($v,$old);if($n!==$expected)throw new RuntimeException('AdminSettingsRenderer anchor mismatch: '.$n);$v=str_replace($old,$new,$v);};
$rendererAnchor=<<<'ANCHOR'
        if($section==='settings'&&isset($operational['_hero_campaign_migration']))$body.=$this->heroCampaignPanel($operational['_hero_campaign_migration']);
ANCHOR;
$rendererNew=<<<'NEW'
        if($section==='settings'&&isset($operational['_hero_campaign_migration']))$body.=$this->heroCampaignPanel($operational['_hero_campaign_migration']);
        if($section==='settings'&&isset($operational['_creators_vault_migration']))$body.=$this->creatorsVaultPanel($operational['_creators_vault_migration']);
NEW;
$vrep($rendererAnchor,$rendererNew);
$panel=<<<'PANEL'
    private function creatorsVaultPanel(array $report):string {
        $e=$this->helpers['e'];$requested=($report['requested']??false)===true;
        $schema=['missing'=>'Non installato','partial'=>'Parziale','incompatible'=>'Incompatibile','ready'=>'Verificato','unavailable'=>'Non disponibile'][$report['schema']??'']??'Non verificato';
        $authority=['mysql'=>'MySQL autorevole','file'=>'File autorevoli','unavailable'=>'Non disponibile'][$report['authority']??'unavailable']??'Non disponibile';
        $out='<section class="card mb-3 df-report-action-panel" id="df-creators-vault-migration"><div class="card-header"><h2 class="card-title">Creators API — Vault credenziali MySQL</h2></div><div class="card-body"><div class="df-report-action-grid"><div class="df-report-action-data"><p class="text-secondary mb-2">Migrazione delle credenziali OAuth e delle associazioni marketplace dal file privato al vault MySQL. Le credenziali non vengono mai mostrate in questa schermata.</p>';
        if($requested){
            $out.='<p><strong>Schema:</strong> '.$e($schema).' · <strong>Autorità:</strong> '.$e($authority).'</p>';
            $files=$report['source_files']??[];
            $out.='<p class="small text-secondary">Sorgente predefinita: '.$e((string)($report['default_source']??'non verificata')).' · creators.secrets.php: '.(!empty($files['primary'])?'presente':'assente').' · creators.marketplace.secrets.php: '.(!empty($files['legacy'])?'presente':'assente').'</p>';
            if(!empty($report['profiles'])){
                $out.='<div class="table-responsive"><table class="table table-sm table-vcenter"><thead><tr><th>Profilo</th><th>Versione</th><th>Client ID</th><th>Client Secret</th><th>Revisione SQL</th></tr></thead><tbody>';
                foreach($report['profiles'] as $name=>$row)$out.='<tr><th>'.$e((string)$name).'</th><td>'.$e((string)($row['credential_version']??'—')).'</td><td>'.(!empty($row['has_client_id'])?'Presente':'Assente').'</td><td>'.(!empty($row['has_client_secret'])?'Presente':'Assente').'</td><td>'.$e((string)($row['revision']??0)).'</td></tr>';
                $out.='</tbody></table></div>';
            }
            if(!empty($report['marketplaces'])){
                $out.='<div class="table-responsive"><table class="table table-sm table-vcenter"><thead><tr><th>Marketplace</th><th>Profilo associato</th><th>Revisione</th></tr></thead><tbody>';
                foreach($report['marketplaces'] as $market=>$row)$out.='<tr><th>'.$e((string)$market).'</th><td>'.$e((string)($row['profile_id']??'—')).'</td><td>'.$e((string)($row['revision']??0)).'</td></tr>';
                $out.='</tbody></table></div>';
            }
            if(!empty($report['reason']))$out.='<p class="small text-secondary mb-0">'.$e((string)$report['reason']).'</p>';
            if(isset($report['result']))$out.='<p role="status"><strong>'.$e(['activated'=>'Vault MySQL attivato.','deactivated'=>'Autorità file ripristinata; i file legacy sono rimasti invariati.','error'=>'Operazione non confermata: ripeti la verifica prima di riprovare.'][$report['result']]??'').'</strong></p>';
        }
        $out.='</div><aside class="df-report-action-side"><a class="btn btn-outline-primary" href="/admin/index.php?section=settings&amp;settings_preflight=1#df-creators-vault-migration">'.($requested?'Ripeti verifica':'Verifica vault Creators').'</a>';
        $operation=$report['operation']??null;$token=$report['token']??'';
        if($requested&&in_array($operation,['import_activate','activate','deactivate'],true)&&is_string($token)&&preg_match('/^[a-f0-9]{64}$/D',$token)){
            $label=['import_activate'=>'Importa e attiva MySQL','activate'=>'Attiva autorità MySQL','deactivate'=>'Ripristina autorità file'][$operation];
            $confirm=$operation==='deactivate'?'Confermo il ripristino ai file legacy invariati':'Confermo backup e passaggio esplicito al vault MySQL';
            $fields='<input type="hidden" name="creators_vault_operation" value="'.$e($operation).'"><input type="hidden" name="creators_vault_token" value="'.$e($token).'"><label class="form-check mt-2"><input type="checkbox" class="form-check-input" name="confirm_creators_vault" value="1" required> '.$e($confirm).'</label><label class="form-label mt-2">Password<input class="form-control" type="password" name="creators_vault_password" autocomplete="current-password" required></label>';
            $out.='<div class="mt-3">'.$this->settingsPost('creators_vault_authority',$fields,$label,'btn-primary').'</div>';
        }else{
            $out.='<p class="small text-secondary mt-2">La verifica è in sola lettura. Il comando richiede password, MFA e conferma. Se lo schema non è presente, importa prima il file SQL incluso nel pacchetto di rilascio.</p>';
        }
        $out.='<p class="small text-secondary mt-2">Cifratura AES-256-GCM con chiave derivata tramite HKDF-SHA256 dal segreto amministrativo privato in admin.local.php. Includere il file nei backup e non ruotare il segreto mentre il vault è attivo senza una procedura di ricifratura. I file legacy non vengono cancellati; il rollback a file è bloccato dopo modifiche SQL.</p>';
        return $out.'</aside></div></div></section>';
    }

PANEL;
$cmsAnchor=<<<'ANCHOR'
    private function cmsPanel(array $report):string {
ANCHOR;
$vrep($cmsAnchor,$panel.$cmsAnchor);
if(file_put_contents($rendererPath,$v,LOCK_EX)===false)throw new RuntimeException('AdminSettingsRenderer write failed');
echo "PASS Creators credentials runtime now selects SQL authority without file fallback\n";
