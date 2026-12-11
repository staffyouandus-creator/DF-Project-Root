<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAuthGateway.php';
require_once __DIR__.'/AdminStore.php';
require_once __DIR__.'/AdminSecurity.php';
require_once __DIR__.'/AdminScreen.php';
require_once dirname(__DIR__,2).'/services/PortalWriterAdmission.php';
/** Authenticated operational modules; hosting staging gate is independent. */
final class DF_AdminController {
    private DF_AdminStore $store;
    private DF_AdminAuthGateway $auth;
    private DF_AdminSeedCipher $cipher;
    public function __construct(private array $config, private PDO $pdo) {
        $this->store = new DF_AdminStore($pdo);
        $this->cipher = new DF_AdminSeedCipher($config['totp_key_hex']);
        $this->auth = new DF_AdminAuthGateway($pdo,$this->cipher);
        // PHP-Auth può impostare proprie intestazioni: ripristinare quelle restrittive.
        DF_AdminSecurity::headers();
    }
    private function redirect(): void { header('Location: '.DF_AdminSecurity::ENTRY,true,303); }
    private function input(string $key, int $limit): string {
        $v=$_POST[$key]??null;
        if (!is_string($v)||strlen($v)>$limit) throw new InvalidArgumentException('Input non valido');
        return $v;
    }
    private function reset(): void { $this->auth->logout(); }
    private function currentMember(): ?array {
        $id=$this->auth->userId();
        return $id===null ? null : $this->store->member($id);
    }
    private function validSetup(): bool {
        $m=$this->currentMember();
        return $m!==null && $m['role']==='administrator' && strcasecmp($m['email'],$this->config['setup_email'])===0
            && !$this->auth->hasTotp() && $this->store->countUsers()===1
            && ($_SESSION['df_setup_id']??null)===(int)$m['id']
            && ($_SESSION['df_setup_digest']??null)===$this->config['setup_token_sha256']
            && ($_SESSION['df_setup_context']??null)===$this->context()
            && (int)($_SESSION['df_setup_until']??0)>time();
    }
    private function context(): string { return hash('sha256', json_encode([
        $this->config['host'],$this->config['mode'],$this->config['access_until'],$this->config['database']['name'],
        $this->config['basic_user'],hash('sha256',$this->config['totp_key_hex']),DF_AdminSecurity::mfaPolicy($this->config),$this->config['setup_email']??'',($this->config['operational_config_writes']??false)===true,($this->config['operational_newsletter']??false)===true,($this->config['operational_api_read']??false)===true,($this->config['permanent_verified']??false)===true,($this->config['legacy_runtime_risk_accepted']??false)===true,($this->config['legacy_runtime_security_verified']??false)===true,($this->config['annual_session_enabled']??false)===true,($this->config['annual_critical_mfa_enabled']??false)===true
    ],JSON_THROW_ON_ERROR)); }
    private function grant(array $m,string $factor): void {
        $issued=time();DF_AdminSecurity::rotate($issued);
        unset($_SESSION['df_admin_catalog_view_since'],$_SESSION['df_admin_newsletter_demo'],$_SESSION['df_admin_datasets'],$_SESSION['df_admin_settings_demo'],$_SESSION['df_admin_advanced_settings_demo'],$_SESSION['df_admin_blog_demo'],$_SESSION['df_newsletter_import_result']);
        unset($_SESSION[DF_AdminCacheStateJob::KEY]);
        unset($_SESSION[DF_AdminMfaRecovery::KEY],$_SESSION['df_blog_draft_saved'],$_SESSION['df_cache_import_cursor'],$_SESSION['df_cache_import_notice']);
        unset($_SESSION[DF_AdminSeoTraffic::SESSION],$_SESSION['df_seo_traffic_attempt'],$_SESSION['df_seo_traffic_notice'],$_SESSION[DF_AdminSearchConsole::SESSION],$_SESSION['df_gsc_attempt']);
        unset($_SESSION['df_admin_pending'],$_SESSION['df_admin_pending_context'],$_SESSION['df_setup_id'],$_SESSION['df_setup_context'],$_SESSION['df_setup_digest'],$_SESSION['df_setup_until'],$_SESSION['df_setup_seed']);
        $_SESSION['df_admin_proof']=['id'=>(int)$m['id'],'issued'=>$issued,'last'=>time(),'context'=>$this->context(),'factor'=>$factor];
    }
    private function proofMember(): ?array {
        $m=$this->currentMember();
        if (!$m) return null;
        $proof=$_SESSION['df_admin_proof']??[];
        if (!is_array($proof)||($proof['context']??null)!==$this->context()||!DF_AdminSecurity::fresh($proof,time(),(int)$m['id'])) return null;
        // Explicit authoritative revocation check on every privileged route, even read-only.
        if (!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())) return null;
        if (($proof['factor']??null)==='totp' && $this->store->totpOnly((int)$m['id']) && $this->auth->hasTotp()) return $m;
        return null;
    }
    public function run(): void {
        $method=$_SERVER['REQUEST_METHOD']??'';
        if ($method==='HEAD') return;
        if ($method==='GET') { $this->show(); return; }
        if ($method!=='POST') { http_response_code(405); header('Allow: GET, HEAD, POST'); return; }
        if (($_POST['action']??null)!=='authority_transition'&&!DF_PortalWriterAdmission::allowed()) { http_response_code(503); DF_AdminScreen::message('Servizio temporaneamente non disponibile','Le operazioni amministrative sono momentaneamente sospese. Riprova più tardi.'); return; }
        if (!DF_AdminSecurity::csrfValid($_POST['csrf']??null)) { DF_AdminAccessDiagnostics::mark('csrf.rejected'); DF_AdminAccessDiagnostics::report('csrf_denied',403); http_response_code(403); DF_AdminScreen::message('Richiesta non valida','Ricarica la pagina e riprova.');return; }
        try {
            $action=$this->input('action',32);
            if ($action==='login') DF_AdminAccessDiagnostics::mark('action.login');
            elseif ($action==='mfa') DF_AdminAccessDiagnostics::mark('action.mfa');
            else DF_AdminAccessDiagnostics::mark('action.other');
            if ($action==='hero_campaign_delete') { $this->deleteHeroCampaign();return; }
            if ($action==='hero_campaign_save'||$action==='hero_campaign_toggle') { $this->saveHeroCampaign($action==='hero_campaign_toggle');return; }
            if ($action==='cache_snapshot_import') { $this->importCacheSnapshots();return; }
            if ($action==='cache_state_import') { $this->importCacheStates();return; }
            if ($action==='authority_transition') { $this->authorityTransition();return; }
            if ($action==='config_shadow_sync') { $this->syncConfigShadow();return; }
            if ($action==='settings_sql_candidate') { $this->candidateSqlSettings();return; }
            if ($action==='settings_sql_authority') { $this->settingsSqlAuthority();return; }
            if ($action==='settings_creators_vault_authority') { $this->settingsCreatorsVaultAuthority();return; }
            if ($action==='settings_cms_authority') { $this->settingsCmsAuthority();return; }
            if ($action==='settings_blog_archive_authority') { $this->settingsBlogArchiveAuthority();return; }
            if ($action==='settings_hero_campaign_authority') { $this->settingsHeroCampaignAuthority();return; }
            if ($action==='settings_seo_authority') { $this->settingsSeoAuthority();return; }
            if ($action==='cache_state_job') { $this->cacheStateJob();return; }
            if ($action==='cache_lock_probe') { $this->cacheLockProbe();return; }
            if ($action==='log_purge') { $this->purgeLogs();return; }
            if ($action==='mfa_stepup') { $this->stepUp();return; }
            if ($action==='logout') { $this->reset(); $this->redirect();return; }
            if ($action==='blog_article_update'||$action==='blog_article_restore') { $this->store->locked(fn()=>$this->blogArticleUpdate($action==='blog_article_restore'));return; }
            if ($action==='blog_draft_publish'||$action==='blog_draft_cancel') { $this->store->locked(fn()=>$this->blogDraftPublication($action==='blog_draft_cancel'));return; }
            if ($action==='blog_draft_save') { $this->store->locked(fn()=>$this->blogDraftSave());return; }
            if (str_starts_with($action,'blog_')) { http_response_code(403);DF_AdminScreen::message('Accesso negato','Pubblicazione e azioni editoriali non autorizzate: usa la redazione per le bozze.');return; }
            if (str_starts_with($action,'security_')) { $this->securityAction(substr($action,9));return; }
            if (in_array($action,['seo_gsc_refresh','seo_gsc_sitemaps','seo_gsc_inspect'],true)) { $this->gscAction($action);return; }
            if ($action==='seo_traffic_refresh') { $this->seoTrafficRefresh();return; }
            if ($action==='seo_reports_clear') { $this->clearSeoReports();return; }
            if (in_array($action,['seo_save','seo_reset'],true)) { $this->seoSave($action==='seo_reset');return; }
            if ($action==='seo_preview') { $this->seoPreview();return; }
            if (in_array($action,['settings_operational','settings_operational_rollback'],true)) { $this->operationalAction($action==='settings_operational_rollback');return; }
            if (str_starts_with($action,'settings_')) { http_response_code(410);DF_AdminScreen::message('Funzione rimossa','Usa le impostazioni operative.');return; }
            if (str_starts_with($action,'newsletter_real_')) { $this->newsletterRealAction(substr($action,16));return; }
            if (str_starts_with($action,'newsletter_')) { http_response_code(410);DF_AdminScreen::message('Funzione rimossa','Usa la newsletter operativa.');return; }
            // Serializza le mutazioni auth, inclusa la verifica OTP, anche fra sessioni diverse.
            $this->store->locked(function() use ($action): void {
                if ($this->config['mode']==='setup') { $this->setup($action); return; }
                $this->login($action);
            });
        } catch (\Delight\Auth\TooManyRequestsException $e) {
            DF_AdminAccessDiagnostics::report('throttled',429,$e);
            $retry=DF_AdminAccessDiagnostics::retryAfter($e);
            http_response_code(429);
            if ($retry!==null) header('Retry-After: '.$retry);
            DF_AdminScreen::message('Accesso temporaneamente sospeso',$retry===null?'Attendi prima di riprovare.':'Attendi almeno '.$retry.' secondi prima di riprovare.');
        } catch (DF_AdminMfaRecoveryRejected $e) {
            DF_AdminAccessDiagnostics::report('mfa_recovery_rejected',400,$e);
            http_response_code(400);DF_AdminScreen::mfaRecoveryError($e->reason);
        } catch (\Delight\Auth\AuthException | InvalidArgumentException $e) {
            DF_AdminAccessDiagnostics::report('auth_rejected',400,$e);
            http_response_code(400); DF_AdminScreen::message('Operazione non riuscita','Verifica i dati o riavvia la procedura.');
        }
    }
    private function setup(string $action): void {
        if ($action==='setup') {
            if ($this->auth->userId()!==null || $this->auth->waitingForSecondFactor()) throw new InvalidArgumentException();
            $token=$this->input('setup_token',64); $password=$this->input('password',256);
            if (!DF_AdminSecurity::tokenValid($token,$this->config['setup_token_sha256']) || strlen($password)<16 || trim($password)!==$password || str_contains($password,"\0")) throw new InvalidArgumentException();
            // Token ad alta entropia e configurazione privata a scadenza. Mai in URL, log o sessione.
            $this->store->provision($this->config['setup_email'],$password);
            try { $this->auth->login($this->config['setup_email'],$password); }
            catch (\Delight\Auth\SecondFactorRequiredException $e) { $this->reset(); throw new InvalidArgumentException(); }
            $m=$this->currentMember();
            if (!$m || $m['role']!=='administrator' || $this->auth->hasTotp() || $this->store->countUsers()!==1 || strcasecmp($m['email'],$this->config['setup_email'])!==0) { $this->reset();throw new InvalidArgumentException(); }
            DF_AdminSecurity::rotate();
            $_SESSION['df_setup_id']=(int)$m['id']; $_SESSION['df_setup_context']=$this->context(); $_SESSION['df_setup_digest']=$this->config['setup_token_sha256']; $_SESSION['df_setup_until']=min(time()+600,$this->config['access_until']);
            $this->redirect(); return;
        }
        if (!$this->validSetup()) throw new InvalidArgumentException();
        if ($action==='totp_prepare') {
            $data=$this->auth->prepareTotp();
            $_SESSION['df_setup_seed']=$this->cipher->encrypt($data[1],(int)$this->auth->userId(),'session');
            $this->redirect();return;
        }
        if ($action==='totp_enable') {
            $code=$this->input('code',6);
            if (!isset($_SESSION['df_setup_seed']) || !preg_match('/^[0-9]{6}$/D',$code)) throw new InvalidArgumentException();
            $recovery=$this->auth->enableTotp($code);
            // Nessuna sessione privilegiata dopo l'enrollment; nuovo login con entrambi i fattori.
            $this->reset(); DF_AdminScreen::enrolled($recovery);return;
        }
        throw new InvalidArgumentException();
    }
    private function login(string $action): void {
        if ($action==='login') {
            if ($this->auth->userId()!==null || $this->auth->waitingForSecondFactor()) throw new InvalidArgumentException();
            unset($_SESSION['df_admin_pending'],$_SESSION['df_admin_proof']);
            $email=$this->input('email',249);$password=$this->input('password',256);
            DF_AdminAccessDiagnostics::mark('login.password');
            try { $this->auth->login($email,$password); }
            catch (\Delight\Auth\SecondFactorRequiredException $e) {
                DF_AdminAccessDiagnostics::mark('login.factor_required');
                if (!$e->hasTotpOption() || $e->hasSmsOption() || $e->hasEmailOption()) { $this->reset();throw new InvalidArgumentException(); }
                DF_AdminSecurity::rotate();$_SESSION['df_admin_pending']=time();$_SESSION['df_admin_pending_context']=$this->context();$this->redirect();return;
            }
            $this->reset(); throw new InvalidArgumentException();
        }
        if ($action==='mfa') {
            DF_AdminAccessDiagnostics::mark('mfa.pending_context');
            $pending=$_SESSION['df_admin_pending']??null;
            if (($_SESSION['df_admin_pending_context']??null)!==$this->context()||!is_int($pending)||$pending>time()||time()-$pending>=300||!$this->auth->waitingForSecondFactor()) throw new InvalidArgumentException();
            $factor=$this->input('factor',16);
            if (!in_array($factor,['totp','recovery'],true)) throw new InvalidArgumentException();
            $code=$factor==='recovery' ? DF_AdminMfaRecovery::normalizeRecovery($this->input('recovery_code',64)) : trim($this->input('code',64));
            DF_AdminAccessDiagnostics::mark($factor==='recovery'?'mfa.factor_recovery':'mfa.factor_totp');
            if ($factor==='recovery' ? !DF_AdminMfaRecovery::validRecovery($code) : !preg_match('/^[0-9]{6}$/D',$code)) {
                DF_AdminAccessDiagnostics::report('mfa_format_rejected',400);
                http_response_code(400);DF_AdminScreen::mfa('Formato del codice non valido. Nessun codice consumato.');return;
            }
            DF_AdminAccessDiagnostics::mark('mfa.library_verify');
            try {$this->auth->secondFactor($code,$factor);}
            catch (\Delight\Auth\InvalidOneTimePasswordException $e) {
                DF_AdminAccessDiagnostics::report($factor==='recovery'?'mfa_recovery_code_rejected':'mfa_totp_rejected',400,$e);
                http_response_code(400);DF_AdminScreen::mfa($factor==='recovery'?'Codice di recupero non riconosciuto o non più disponibile. Non usare altri codici senza controllare.':'Codice autenticatore non riconosciuto.');return;
            }
            DF_AdminAccessDiagnostics::mark('mfa.library_verified');
            DF_AdminAccessDiagnostics::mark('mfa.member_lookup');
            $m=$this->currentMember();
            DF_AdminAccessDiagnostics::mark('mfa.member_policy');
            if (!$m || !$this->auth->hasTotp() || !$this->store->totpOnly((int)$m['id']) || !DF_AdminSecurity::permits($m['role'],'dashboard.read')) { $this->reset();throw new InvalidArgumentException(); }
            DF_AdminAccessDiagnostics::mark('mfa.grant');
            $this->grant($m,'totp');
            // Optional maintenance only after an administrator's successful authenticator login,
            // inside the existing auth lock. Never block authentication on maintenance failure.
            if($factor==='totp'&&($m['role']??null)==='administrator'){
                try{if(DF_AdminDatabaseMaintenance::automaticEnabled())DF_AdminDatabaseMaintenance::purge($this->pdo,(int)$m['id'],time());}
                catch(Throwable $e){DF_AdminAccessDiagnostics::mark('db.maintenance_failed');}
                try{if(DF_AdminDatabaseMaintenance::automaticEnabled()){require_once dirname(__DIR__,2).'/services/PortalCacheMigration.php';DF_PortalCacheMigration::purgeOnLogin($this->pdo);}}
                catch(Throwable $e){DF_AdminAccessDiagnostics::mark('db.cache_maintenance_failed');}
            }
            DF_AdminAccessDiagnostics::mark('mfa.granted');
            $this->redirect();return;
        }
        throw new InvalidArgumentException();
    }
    public static function isPassiveApiRead(array $query): bool {
        return ($query['section']??null)==='api-cache'&&($query['dataset']??null)==='real'&&($query['auto']??null)==='1'&&($query['passive']??null)==='1';
    }
    private function staleSensitive(?array $m,string $section): bool {
        $p=$_SESSION['df_admin_proof']??[];$n=time();
        if(!$m||($m['role']??null)!=='administrator'||!DF_AdminAccounts::verified($m,$p,$this->config,$n)||DF_AdminAccounts::canManage($m,$p,$this->config,$n))return false;
        DF_AdminScreen::sessionIndicator($m,$p,$this->config,$n);http_response_code(403);
        DF_AdminScreen::stepUp($m,$section,'Autorizzazione sensibile scaduta. Nessuna modifica applicata: dopo il rinnovo, riapri il modulo e ripeti l’operazione.');return true;
    }
    private function stepUp(): void {
        $return=DF_AdminMfaStepUp::returnSection($_POST['return_section']??null);
        $this->store->locked(function() use($return): void {
            $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];$now=time();
            if(!$m||($m['role']??null)!=='administrator'||!DF_AdminAccounts::verified($m,$proof,$this->config,$now)){http_response_code(403);DF_AdminScreen::message('Sessione non valida','Accedi nuovamente.');return;}
            DF_AdminScreen::sessionIndicator($m,$proof,$this->config,$now);
            $epoch=$this->auth->logoutEpoch();if(!is_int($epoch)){http_response_code(403);DF_AdminScreen::message('Sessione non valida','Accedi nuovamente.');return;}
            try {
                $this->auth->throttleStepUp();
                if(!DF_AdminMfaStepUp::verify($this->pdo,$this->cipher,(int)$m['id'],$epoch,$this->input('code',6),$proof,$this->config)){
                    http_response_code(400);DF_AdminScreen::stepUp($m,$return,'Codice non valido o già utilizzato. Attendi un nuovo codice nell’app.');return;
                }
                $renewed=DF_AdminSecurity::renewedProof($proof,$this->config,time(),(int)$m['id']);
                DF_AdminSecurity::rotate();unset($_SESSION[DF_AdminMfaRecovery::KEY]);$_SESSION['df_admin_proof']=$renewed;
                header('Location: '.DF_AdminSecurity::ENTRY.'?section='.$return,true,303);
            } catch(\Delight\Auth\TooManyRequestsException $e){throw $e;}
            catch(Throwable $e){DF_AdminAccessDiagnostics::report('stepup_failed',400,$e);http_response_code(400);DF_AdminScreen::stepUp($m,$return,'Verifica non completata. Attendi un nuovo codice e riprova; se persiste, accedi nuovamente.');}
        });
    }
    private function newsletterRealAction(string $action): void {
        $this->store->locked(function() use ($action): void {
            $m=$this->proofMember();
            if(!$m||!DF_AdminNewsletterOperational::allowsAction($m,$_SESSION['df_admin_proof']??[],$this->config,time(),$action)||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){http_response_code(403);DF_AdminScreen::message('Operazione non autorizzata','Richiede abilitazione e sessione MFA valida.');return;}
            if(!in_array($action,['export','unsubscribe','delete','import'],true)||($action==='delete'&&($_POST['confirm_delete']??null)!=='1'))throw new InvalidArgumentException();
            // Newsletter only: existing fresh TOTP proof + role + revocation + CSRF/Origin, no repeated password.
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            try {
                if($action==='import') {
                    if(($_POST['confirm_consent']??null)!=='1')throw new InvalidArgumentException('Conferma consenso necessaria');
                    $file=$_FILES['newsletter_csv']??null;
                    if(!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name']))throw new InvalidArgumentException('File CSV mancante o non valido');
                    $data=DF_AdminNewsletterImport::parseFile($file['tmp_name'],time());
                    $result=DF_AdminNewsletterImport::execute(DF_Newsletter::connection(),$data,(int)$m['id']);
                    $_SESSION['df_newsletter_import_result']=$result;
                    $csv=null;
                } else {
                    $scope=$_POST['scope']??null;
                    $ids=$_POST['ids']??null;
                    $raw=$_POST['expected_count']??null;
                    $expected=null;
                    if($scope==='all'||$scope==='filtered') {
                        if(!is_string($raw)||!preg_match('/^[1-9][0-9]{0,3}$/D',$raw)||(int)$raw>DF_AdminNewsletterOperational::MAX_BATCH)throw new InvalidArgumentException('Numero record non valido');
                        $expected=(int)$raw;
                    }
                    $csv=DF_AdminNewsletterOperational::execute(DF_Newsletter::connection(),$action,$scope,$ids,DF_AdminNewsletterSupport::filters($_POST),(int)$m['id'],$expected);
                }
            } catch(DF_AdminNewsletterImportError $e) {http_response_code(400);DF_AdminScreen::message('Importazione non riuscita',$e->getMessage());return;}
            catch(Throwable $e){http_response_code(400);DF_AdminScreen::message('Operazione newsletter non riuscita','Controlla schema, selezione e connessione. Nessun dettaglio riservato esposto.');return;}
            DF_AdminSecurity::headers();
            if($csv!==null){header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="dealfinder-newsletter.csv"');echo $csv;return;}
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=newsletter&dataset=real',true,303);
        });
    }
    /** No legacy demo GET can cause a real data read. */
    public static function datasetStatus(array $query): int {
        if(array_key_exists('scenario',$query))return 410;
        if(!array_key_exists('dataset',$query)||$query['dataset']==='real')return 200;
        return $query['dataset']==='demo'?410:400;
    }
    private function deleteHeroCampaign(): void {
        $this->store->locked(function(): void {
            $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];
            if(!$m||!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'editorial')||($_POST['confirm']??null)!=='1'){http_response_code(403);DF_AdminScreen::message('Operazione non autorizzata','Serve una sessione MFA valida e conferma esplicita.');return;}
            $input=$_POST['campaign']??null;$selected='';
            try {
                if(!is_array($input)||!DF_HeroCampaigns::validId($input['id']??null)||!is_string($input['revision']??null))throw new InvalidArgumentException();
                $selected=$input['id'];DF_HeroCampaigns::delete($selected,$input['revision'],null,(int)$m['id'],$this->pdo);
                $_SESSION['df_admin_proof']['last']=time();$selected='';
                $_SESSION['df_hero_campaign_notice']='Creatività eliminata definitivamente.';
                error_log('DealFinder hero campaign deleted account '.(int)$m['id']);
            }catch(Throwable $e){$_SESSION['df_hero_campaign_notice']='Eliminazione non completata. Ricarica la pagina e verifica la revisione e i permessi.';}
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=promotions&creative='.($selected!==''?rawurlencode($selected):'new').'#df-hero-campaigns',true,303);
        });
    }
    private function saveHeroCampaign(bool $toggle=false): void {
        $this->store->locked(function() use ($toggle): void {
            $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];
            if(!$m||!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'editorial')||($_POST['confirm']??null)!=='1'){http_response_code(403);DF_AdminScreen::message('Operazione non autorizzata','Serve una sessione MFA valida e conferma esplicita.');return;}
            try{
                if(!is_array($_POST['campaign']??null)||!is_array($_FILES['campaign_image']??[]))throw new InvalidArgumentException();
                if($toggle){$input=$_POST['campaign'];if(!is_string($input['id']??null)||!is_string($input['revision']??null)||!in_array($input['enabled']??null,['0','1'],true))throw new InvalidArgumentException();DF_HeroCampaigns::setEnabled($input['id'],$input['revision'],$input['enabled']==='1',null,(int)$m['id'],$this->pdo);$savedId=$input['id'];}else $savedId=DF_HeroCampaigns::save($_POST['campaign'],$_FILES['campaign_image']??[],DF_AdminEditorialTranslation::translator($this->config),null,(int)$m['id'],$this->pdo);
                $_SESSION['df_admin_proof']['last']=time();
                $_SESSION['df_hero_campaign_notice']=$toggle?($input['enabled']==='1'?'Creatività attivata.':'Creatività disattivata.'): 'Creatività salvata.';
                error_log('DealFinder hero campaign saved account '.(int)$m['id']);
            }catch(Throwable $e){$_SESSION['df_hero_campaign_notice']=$toggle?'Cambio stato non completato. Verifica revisione, media, permessi e limite delle creatività attive.':'Salvataggio non completato. Controlla formato e dimensioni del contenuto multimediale, campi, traduzioni, revisione e permessi di scrittura. Nessuna modifica al catalogo precedente.';}
            $selected=$savedId??($_POST['campaign']['id']??'');
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=promotions'.(DF_HeroCampaigns::validId($selected)?'&creative='.rawurlencode($selected):'').'#df-hero-campaigns',true,303);
        });
    }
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
    private function operationalAction(bool $rollback): void {
        $this->store->locked(function() use ($rollback): void {
            $m=$this->proofMember();
            $kind=$this->input('kind',16);
            if(!$m||!DF_AdminOperationalConfig::allows($m,$_SESSION['df_admin_proof']??[],$this->config,time(),$kind)||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){http_response_code(403);DF_AdminScreen::message('Operazione non autorizzata','Serve una sessione MFA valida e l’abilitazione operativa.');return;}
            if(!isset(DF_AdminOperationalConfig::FILES[$kind])||($_POST['confirm']??null)!=='1')throw new InvalidArgumentException();
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            try{$input=$_POST['operational']??null;
                if($kind==='creators'&&$this->creatorsVaultAdmin()->authorityStatus()['authority']==='mysql'){
                    if($rollback)throw new RuntimeException('Creators vault rollback requires an explicit authority transition');
                    if(!is_array($input))throw new InvalidArgumentException();
                    $this->creatorsVaultAdmin()->save($input,$this->input('revision',64),(int)$m['id']);
                }elseif(in_array($kind,['tags','editorial'],true)&&DF_SettingsRuntime::cmsActive($this->pdo)){
                    require_once dirname(__DIR__,2).'/services/CmsSettingsRepository.php';
                    $repo=new DF_CmsSettingsRepository($this->pdo,function(int $actor)use($kind):bool{$member=$this->proofMember();return $member&&(int)$member['id']===$actor&&DF_AdminOperationalConfig::allows($member,$_SESSION['df_admin_proof']??[],$this->config,time(),$kind)&&DF_AdminAccounts::epochMatches($this->pdo,$actor,$this->auth->logoutEpoch());});
                    $created=[];
                    $repo->save($kind,(int)$m['id'],$this->input('revision',64),$this->config['totp_key_hex'],function(array $old)use($repo,$kind,$rollback,$input,&$created){
                        if($rollback){if($old['revision']<=1)throw new InvalidArgumentException('Configurazione cambiata');return $repo->read($kind,$old['revision']-1)['data'];}
                        $nextInput=$input;
                        if($kind==='editorial'&&is_array($_FILES['operational_upload_images']??null)){if(!is_array($nextInput))throw new InvalidArgumentException();$nextInput=DF_Personalization::absorbEditorialUploads($nextInput,$_FILES['operational_upload_images'],$created);}
                        // Retain uploaded binary on ambiguous commit: deleting it might break a committed revision.
                        return DF_AdminOperationalConfig::change($kind,$old['data'],$nextInput,$kind==='editorial'?DF_AdminEditorialTranslation::translator($this->config):null);
                    });
                }elseif(DF_SettingsRuntime::active($kind,$this->pdo)){
                    $svc=DF_SettingsRuntime::service($this->pdo,function(string $domain,int $actor)use($kind):bool{$member=$this->proofMember();return $domain===$kind&&$member&&(int)$member['id']===$actor&&DF_AdminOperationalConfig::allows($member,$_SESSION['df_admin_proof']??[],$this->config,time(),$domain)&&DF_AdminAccounts::epochMatches($this->pdo,$actor,$this->auth->logoutEpoch());});
                    $legacy=DF_AdminOperationalConfig::settingsSource($kind);$rev=$this->input('revision',64);$hex=$this->config['totp_key_hex'];
                    if($rollback)$svc->restorePrevious($kind,$legacy,$rev,$hex,(int)$m['id']);else $svc->save($kind,$legacy,$rev,$input,$hex,(int)$m['id']);
                }else DF_AdminOperationalConfig::commit(dirname(__DIR__,2).'/config',$kind,$this->input('revision',64),$input,$this->config['totp_key_hex'],$rollback,$kind==='editorial'&&!$rollback?DF_AdminEditorialTranslation::translator($this->config):null,$kind==='editorial'&&!$rollback&&is_array($_FILES['operational_upload_images']??null)?$_FILES['operational_upload_images']:[]);
            }
            catch(Throwable $e){http_response_code(400);DF_AdminScreen::message('Configurazione non applicata',match($e->getMessage()){'Configurazione cambiata','Ricaricare la selezione'=>'Configurazione aggiornata nel frattempo: ricarica il pannello prima di riprovare.','File canonico non disponibile'=>'Verifica disponibilità e permessi del file di configurazione.','Upload immagine non valido','Immagine già utilizzata in un’altra creatività','Upload richiede GD con WebP e Fileinfo'=>'Controlla il file immagine, i requisiti del server e l’eventuale duplicazione della creatività.','Opzione grafica non valida','Sorgente HERO-04 non valida','Testo non valido'=>'Un campo contiene un valore non valido. Ricarica il pannello e verifica il valore selezionato.','Traduzione non configurata','Traduzione non disponibile o incompleta','Traduzione incompleta','Quote di traduzione esaurite o non disponibili'=>'Traduzione non completata: verifica provider e quote. Il salvataggio è stato annullato.',default=>'Verifica i valori, la disponibilità dell’archivio indicato nella scheda e la revisione. Ricarica prima di riprovare: il salvataggio potrebbe non essere confermato. Nessun dettaglio riservato viene mostrato.'});return;}
            $_SESSION['df_admin_proof']['last']=time();
            // The authoritative save (SQL or file) has completed. Diagnostic mirror
            // failure must not be reported as a failed save or change authority.
            if(in_array($kind,['offers','provider'],true)){
                try{
                    require_once dirname(__DIR__,2).'/services/PortalOperationalConfigShadow.php';
                    $result=(new DF_PortalOperationalConfigShadow($this->pdo))->copyLive($kind,static fn()=>DF_AdminOperationalConfig::effectiveProjectionSource($kind));
                    if(!in_array($result,['confirmed','identical'],true))error_log('DealFinder configuration shadow not confirmed');
                }catch(Throwable $e){error_log('DealFinder configuration shadow not confirmed');}
            }
            error_log('DealFinder administrative configuration '.($rollback?'rollback':'update').' '.$kind.' account '.(int)$m['id']);
            DF_AdminSecurity::headers();header('Location: '.DF_AdminSecurity::ENTRY.'?section='.(['editorial'=>'promotions'][$kind]??'settings'),true,303);
        });
    }
    private function blogArticleUpdate(bool $restore): void {
        $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];$now=time();
        if(!$m||!DF_AdminBlogEditor::allowed($m,$proof,$this->config['mode'])){http_response_code(403);DF_AdminScreen::message('Accesso negato','Serve una sessione TOTP valida e il permesso di pubblicazione.');return;}
        try {
            if(($_POST['confirm_update']??null)!=='1')throw new InvalidArgumentException();
            $a=DF_AdminBlogEditor::article($_POST['slug']??null,$_POST['lang']??null);
            $raw=$_POST['article']??[];if(!is_array($raw))throw new InvalidArgumentException();
            DF_EditorialOverrides::write(DF_EditorialOverrides::directory(),$a['key'],$a['base'],$raw,$this->input('revision',64),(int)$m['id'],$restore);
        }catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Aggiornamento non applicato','Controlla i campi e la conferma, oppure riapri l’articolo se la revisione è cambiata.');return;}
        catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Archivio editoriale non disponibile','Verifica disponibilità e integrità del repository editoriale attivo. Nessun fallback ai file.');return;}
        $_SESSION['df_admin_proof']['last']=$now;error_log('DealFinder editorial '.($restore?'restore':'update').' account '.(int)$m['id'].' '.$a['key']);
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=blog&edit_article='.rawurlencode($a['slug']).'&lang='.rawurlencode($a['lang']).'&updated=1',true,303);
    }
    private function blogDraftPublication(bool $cancel): void {
        $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];$now=time();
        if(!$m||!DF_AdminBlogEditor::allowed($m,$proof,$this->config['mode'])){http_response_code(403);DF_AdminScreen::message('Accesso negato','Serve una sessione TOTP valida e il permesso di pubblicazione.');return;}
        try {
            if(($_POST['confirm_publication']??null)!=='1')throw new InvalidArgumentException();
            $slug=DF_AdminBlogSupport::slug($_POST['slug']??null);$rev=$this->input('revision',32);$lang=DF_AdminBlogSupport::lang($_POST['lang']??'it');if($cancel&&$lang!=='it')throw new InvalidArgumentException();
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            require_once dirname(__DIR__).'/search-engine/shared/EditorialPublications.php';
            if($cancel)DF_EditorialPublications::cancel(DF_EditorialPublications::directory(),$slug,$rev,(int)$m['id']);
            else {
                $drafts=DF_AdminBlogDrafts::read(DF_AdminBlogDrafts::directory());$draft=$drafts[$slug.'|'.$lang]??null;if(!$draft)throw new InvalidArgumentException();
                $reserved=(static function(string $file):array {$dfEditorialIncludeFuture=true;$dfEditorialBaseOnly=true;$dfEditorialSkipNew=true;return require $file;})(dirname(__DIR__).'/search-engine/content/all-guides.php');
                $editions=(static function(string $file):array {$dfEditorialBaseOnly=true;$dfEditorialSkipNew=true;return require $file;})(dirname(__DIR__).'/search-engine/content/blog-translations.php');
                foreach($editions as $items)foreach($items as $key=>$item)$reserved[$key]=true;
                if($lang==='it')DF_EditorialPublications::publish(DF_EditorialPublications::directory(),$draft,$rev,$this->input('publish_date',10),$this->input('category',16),(int)$m['id'],$reserved,isset($_POST['image'])?$this->input('image',80):'amazon-confronto');
                else DF_EditorialPublications::publishTranslation(DF_EditorialPublications::directory(),$draft,$rev,$this->input('publish_date',10),(int)$m['id'],$reserved);
            }
        }catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Operazione non applicata','Controlla stato, data, slug e revisione della bozza; una pubblicazione già visibile non può essere annullata qui.');return;}
        catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Archivio non disponibile','Verifica disponibilità e integrità del repository editoriale attivo.');return;}
        $_SESSION['df_admin_proof']['last']=$now;error_log('DealFinder editorial '.($cancel?'cancel':'publish').' account '.(int)$m['id'].' '.$slug);
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=blog&workspace=1&slug='.rawurlencode($slug).'&lang='.rawurlencode($lang),true,303);
    }
    private function blogDraftSave(): void {
        $m=$this->proofMember();
        if(!$m||!DF_AdminBlogDrafts::allows($m,$_SESSION['df_admin_proof']??[],$this->config['mode'])){http_response_code(403);DF_AdminScreen::message('Accesso negato','La redazione richiede MFA e permessi editoriali.');return;}
        try {
            $raw=$_POST['draft']??null;if(!is_array($raw))throw new InvalidArgumentException();
            $row=DF_AdminBlogDrafts::save(DF_AdminBlogDrafts::directory(),$raw,$this->input('revision',32),(int)$m['id']);
        }catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Bozza non salvata','Controlla i campi o ricarica la bozza: identificativo già presente o revisione non aggiornata.');return;}
        catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Archivio bozze non disponibile','Verifica disponibilità e integrità del repository editoriale attivo. Nessun fallback ai file. Nessuna pubblicazione effettuata.');return;}
        $_SESSION['df_admin_proof']['last']=time();$_SESSION['df_blog_draft_saved']=$row['revision'];
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=blog&workspace=1&slug='.rawurlencode($row['slug']).'&lang='.rawurlencode($row['lang']),true,303);
    }
    private function gscView(array $m,?string $id=null): ?array {
        if(!DF_AdminSearchConsole::allowed($m,$_SESSION['df_admin_proof']??[],$this->config['mode']))return null;
        $s=$_SESSION[DF_AdminSearchConsole::SESSION]??[];$configured=DF_AdminSearchConsole::configured();
        return ['configured'=>$configured,'report'=>$configured?($s['report']??null):null,'sitemaps'=>$configured?($s['sitemaps']??null):null,'inspection'=>$configured&&$id!==null&&($s['inspection']['id']??null)===$id?$s['inspection']:null,'notice'=>$s['notice']??''];
    }
    private function gscAction(string $action): void {
        $m=DF_AdminSecurity::operationalMode($this->config['mode'])?$this->proofMember():null;
        if(!$m||!DF_AdminSearchConsole::allowed($m,$_SESSION['df_admin_proof']??[],$this->config['mode'])){http_response_code(403);DF_AdminScreen::message('Accesso negato','Operazione non autorizzata.');return;}
        $inventory=DF_AdminSeoInventory::current()['rows'];$id=null;$row=null;$days='28';
        if($action==='seo_gsc_inspect'){$id=$this->input('id',25);$row=DF_AdminSeoInventory::detail($inventory,$id);}
        if($action==='seo_gsc_refresh'){$days=$this->input('days',2);DF_AdminSearchConsole::period($days);}
        $now=time();$s=$_SESSION[DF_AdminSearchConsole::SESSION]??[];
        if($now-(int)($_SESSION['df_gsc_attempt']??0)<60){$s['notice']='Attendi almeno 60 secondi tra le letture Search Console.';}
        else{$_SESSION['df_gsc_attempt']=$now;
            try {
                if($action==='seo_gsc_refresh'){$s['report']=DF_AdminSearchConsole::fetch($inventory,$days);$partial=false;foreach(['previous','date','page','query','country','device'] as $k)if($s['report'][$k]===null)$partial=true;$s['notice']=$partial?'Rendimento aggiornato parzialmente. Le sezioni non acquisite mostrano N/D.':'Rendimento Google aggiornato.';}
                elseif($action==='seo_gsc_sitemaps'){$s['sitemaps']=['at'=>gmdate('Y-m-d H:i:s'),'rows'=>DF_AdminSearchConsole::sitemaps()];$s['notice']='Sitemap Google aggiornate.';}
                else{$s['inspection']=['id'=>$id,'at'=>gmdate('Y-m-d H:i:s'),'data'=>DF_AdminSearchConsole::inspect($row['url'])];$s['notice']='Controllo URL aggiornato.';}
            }catch(Throwable $e){if($action==='seo_gsc_refresh')unset($s['report']);elseif($action==='seo_gsc_sitemaps')unset($s['sitemaps']);else unset($s['inspection']);$s['notice']='Lettura Google non riuscita. Verifica configurazione, permessi e connessione hosting.';}
        }
        $_SESSION[DF_AdminSearchConsole::SESSION]=$s;$_SESSION['df_admin_proof']['last']=time();
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=seo'.($id!==null?'&id='.rawurlencode($id):($action==='seo_gsc_sitemaps'?'#seo-sitemaps':'#seo-gsc')),true,303);
    }
    private function clearSeoReports(): void {
        $m=DF_AdminSecurity::operationalMode($this->config['mode'])?$this->proofMember():null;
        if(!$m||!DF_AdminSearchConsole::allowed($m,$_SESSION['df_admin_proof']??[],$this->config['mode'])||($_POST['confirm_clear']??null)!=='1'){http_response_code(403);DF_AdminScreen::message('Operazione non autorizzata','Conferma e sessione MFA richieste.');return;}
        unset($_SESSION[DF_AdminSeoTraffic::SESSION],$_SESSION[DF_AdminSearchConsole::SESSION]);
        $_SESSION['df_seo_traffic_notice']='Copie locali dei report azzerate. Dati Google e limiti di aggiornamento invariati.';
        $_SESSION['df_admin_proof']['last']=time();header('Location: '.DF_AdminSecurity::ENTRY.'?section=seo#seo-ga4',true,303);
    }
    private function seoTrafficRefresh(): void {
        $m=DF_AdminSecurity::operationalMode($this->config['mode'])?$this->proofMember():null;
        if(!$m||($m['role']??null)!=='administrator'||($_SESSION['df_admin_proof']['factor']??null)!=='totp'||!DF_AdminSeoInventory::allows($m)){http_response_code(403);DF_AdminScreen::message('Accesso negato','Operazione non autorizzata.');return;}
        $now=time();
        if($now-(int)($_SESSION['df_seo_traffic_attempt']??0)<60){$_SESSION['df_seo_traffic_notice']='Attendi almeno 60 secondi tra gli aggiornamenti.';}
        else{$_SESSION['df_seo_traffic_attempt']=$now;try{$_SESSION[DF_AdminSeoTraffic::SESSION]=DF_AdminSeoTraffic::fetch(DF_AdminSeoInventory::current()['rows']);$_SESSION['df_seo_traffic_notice']='Dati Google Analytics aggiornati.';}catch(Throwable $e){unset($_SESSION[DF_AdminSeoTraffic::SESSION]);$_SESSION['df_seo_traffic_notice']='Aggiornamento non riuscito. Verifica configurazione, permessi Google e connessione hosting.';}}
        $_SESSION['df_admin_proof']['last']=time();header('Location: '.DF_AdminSecurity::ENTRY.'?section=seo#seo-ga4',true,303);
    }
    private function seoSave(bool $reset): void {
        $this->store->locked(fn()=>$this->seoSaveLocked($reset));
    }
    private function seoSaveLocked(bool $reset): void {
        $m=$this->proofMember();$now=time();
        if(!$m||!DF_AdminSeoInventory::mayWrite($m,$_SESSION['df_admin_proof']??[],$this->config,$now,true)){http_response_code(403);DF_AdminScreen::message('Accesso negato','Riaccedi con TOTP per modificare i metadati pubblici.');return;}
        try{$id=$this->input('id',25);$s=DF_AdminSeoInventory::current();$r=DF_AdminSeoInventory::detail($s['rows'],$id);
            if(!DF_AdminSeoInventory::mayWrite($m,$_SESSION['df_admin_proof']??[],$this->config,$now,DF_AdminSeoInventory::articleUrl($r['url']))){http_response_code(403);DF_AdminScreen::message('Accesso negato','Serve una sessione MFA valida e il permesso SEO.');return;}
            if(!($s['metadata_available']??false)||!DF_AdminSeoInventory::editable($r)||($_POST['confirm_seo']??null)!=='1'||$this->input('url',2048)!==$r['url'])throw new InvalidArgumentException();
            if(DF_SeoMetadataOverrides::authority($this->pdo)==='mysql'){
                require_once dirname(__DIR__,2).'/services/SeoSettingsRepository.php';
                $repo=new DF_SeoSettingsRepository($this->pdo,function(int $actor):bool{$member=$this->proofMember();return $member!==null&&(int)$member['id']===$actor&&DF_AdminSeoInventory::mayWrite($member,$_SESSION['df_admin_proof']??[],$this->config,time(),true);});
                $repo->save($r['url'],$_POST,$this->input('revision',32),(int)$m['id'],$reset);
            }else DF_SeoMetadataOverrides::write(DF_SeoMetadataOverrides::directory(),$r['url'],$_POST,$this->input('revision',32),(int)$m['id'],$reset);
        }catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Metadati non aggiornati','Verifica i campi, la conferma e la revisione corrente.');return;}
        catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Archivio SEO non disponibile','Verifica l’autorità SEO, la connessione MySQL e lo stato dell’archivio nel preflight.');return;}
        $_SESSION['df_admin_proof']['last']=$now;error_log('DealFinder SEO '.($reset?'reset':'save').' account '.(int)$m['id'].' '.hash('sha256',$r['url']));
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=seo&id='.rawurlencode($id),true,303);
    }
    private function seoPreview(): void {
        $m=DF_AdminSecurity::operationalMode($this->config['mode'])?$this->proofMember():null;
        if(!$m||!DF_AdminSeoInventory::allows($m,'read')||!DF_AdminSeoInventory::allows($m,'edit')){http_response_code(403);DF_AdminScreen::message('Accesso negato','Operazione non autorizzata.');return;}
        $snapshot=DF_AdminSeoInventory::current();$preview=DF_AdminSeoInventory::preview($snapshot['rows'],$_POST);
        $_SESSION['df_admin_proof']['last']=time();
        DF_AdminScreen::seoDetail($m,$snapshot,$preview['row'],(string)$_POST['id'],$preview['values'],$this->gscView($m,(string)$_POST['id']),DF_AdminSeoInventory::mayWrite($m,$_SESSION['df_admin_proof']??[],$this->config,time(),DF_AdminSeoInventory::articleUrl($preview['row']['url']))&&($snapshot['metadata_available']??false));
    }
    private function importCacheSnapshots(): void {
        $this->store->locked(function():void {
            $m=$this->proofMember();$now=time();
            if(!$m||!DF_AdminLogMaintenance::allowed($m,$_SESSION['df_admin_proof']??[],$this->config,$now,'api-cache')||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){
                if($this->staleSensitive($m,'api-cache'))return;
                http_response_code(403);DF_AdminScreen::message('Migrazione non autorizzata','Richiede amministratore e MFA recente.');return;
            }
            if($this->input('confirm_snapshot_import',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('snapshot_password',256));
            if(!DF_AdminLogMaintenance::allowed($m,$_SESSION['df_admin_proof']??[],$this->config,time(),'api-cache')||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch()))throw new InvalidArgumentException();
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            require_once dirname(__DIR__,2).'/services/PortalCacheMigration.php';
            require_once dirname(__DIR__,2).'/services/PortalSnapshotStorage.php';
            if(!in_array(DF_PortalSnapshotStorage::instance()->mode(),['file','mirror'],true))throw new InvalidArgumentException('Importazione legacy non consentita');
            $cursor=$_SESSION['df_cache_import_cursor']??'';if(!is_string($cursor))$cursor='';
            try {
                $r=DF_PortalCacheMigration::run($this->pdo,dirname(__DIR__,2).'/cache',(int)$m['id'],$cursor);
                $_SESSION['df_cache_import_notice']=$r;
                if($r['state']==='complete'||$r['state']==='partial')$_SESSION['df_cache_import_cursor']=$r['cursor'];
            }catch(Throwable $e){$_SESSION['df_cache_import_notice']=['state'=>'error'];}
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&cache_inventory=1#df-cache-maintenance',true,303);
        });
    }
    /** The ONLY Admin action exempt from shared writer admission. The controller
     * validates the same strong proof as SQL migration before the EX lease. */
    /** Fixed diagnostic codes only; never expose or store exception text. */
    private static function authorityFailureCode(Throwable $e):string {
        $codes=[
            'Exclusive maintenance unavailable'=>'barrier_unavailable','Stable barrier unavailable'=>'barrier_lock','Writer barrier not drained'=>'barrier_busy','Exclusive maintenance lease lost'=>'barrier_lost',
            'Internal transition context required'=>'internal_context','Transition authorization expired'=>'authorization_expired','Invalid transition context'=>'transition_context','Transition configuration unavailable'=>'configuration','Authority sentinel invalid'=>'sentinel_invalid','Authority readback unconfirmed'=>'authority_readback',
            'Rollback metadata unconfirmed'=>'rollback_metadata','Replica destination unavailable'=>'replica_destination','Replica path invalid'=>'replica_path',
            'R16 replica create'=>'replica_create','R16 replica permissions'=>'replica_permissions','R16 replica write'=>'replica_write','R16 replica timestamp'=>'replica_timestamp','R16 replica sync'=>'replica_sync','R16 replica staging'=>'replica_staging','R16 replica generation'=>'replica_generation','R16 replica publish'=>'replica_publish','R16 replica readback'=>'replica_readback',
            'Residual archive not authorized'=>'residual_authorization','Residual archive operation not confirmed'=>'residual_archive','Residual outcome unconfirmed; archive retained'=>'residual_commit','Residual lock release unconfirmed'=>'residual_release','Replica repair not authorized'=>'repair_authorization','Replica schema unavailable'=>'repair_schema','Unresolved file-only operational state'=>'repair_file_only',
        ];
        if($e instanceof RuntimeException&&isset($codes[$e->getMessage()]))return $codes[$e->getMessage()];
        return $e instanceof PDOException?'pdo':($e instanceof Error?'php_error':'unclassified');
    }
    /** Exercise the exact publication primitive on synthetic private files.
     * Host mtime is natural; no historical physical timestamp is requested. */
    private static function timestampCompatibility(string $root):array {
        DF_PortalWriterBarrier::assertExclusive($root);
        $report=['ready'=>false,'policy'=>'logical','config'=>[],'cache'=>[]];
        foreach(['config','cache'] as $scope){
            $dir=$root.'/app/'.$scope;$name='df-r16-replica-probe-'.bin2hex(random_bytes(16)).'.tmp';$path=$dir.'/'.$name;
            $report[$scope]=['create'=>'not_run','replace'=>'not_run','cleanup'=>'not_run'];$owned=null;
            try{
                DF_PortalWriterBarrier::assertExclusive($root);
                DF_PortalSqlFileReplica::replace($dir,$name,'R16 initial',time()-120);
                clearstatcache(true,$path);$owned=@lstat($path);$report[$scope]['create']='ok';
                DF_PortalSqlFileReplica::replace($dir,$name,'R16 replacement',time()-240);
                clearstatcache(true,$path);$owned=@lstat($path);$report[$scope]['replace']='ok';
            }catch(Throwable $e){$phase=$report[$scope]['create']==='ok'?'replace':'create';$report[$scope][$phase]='failed';$report[$scope]['failure']=self::authorityFailureCode($e);}
            finally{
                clearstatcache(true,$path);$s=@lstat($path);
                if($s===false)$report[$scope]['cleanup']='ok';
                elseif(is_array($owned)&&$s['dev']===$owned['dev']&&$s['ino']===$owned['ino']&&($s['mode']&0170000)===0100000&&$s['nlink']===1)$report[$scope]['cleanup']=@unlink($path)?'ok':'failed';
                else $report[$scope]['cleanup']='failed';
            }
            DF_PortalWriterBarrier::assertExclusive($root);
        }
        $report['ready']=count(array_filter($report['config'],static fn($s)=>$s==='ok'))===3&&count(array_filter($report['cache'],static fn($s)=>$s==='ok'))===3;
        return $report;
    }
    private function authorityTransition():void {
        $this->store->locked(function():void {
            $m=$this->cacheStateMember();
            if(!$m){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA recente.');return;}
            $op=$this->input('authority_operation',16);
            if(!in_array($op,['inspect','archive','activate','rollback','repair'],true)||$this->input('authority_confirm',3)!=='R16'||$this->input('authority_external_stopped',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('authority_password',256));
            $m=$this->cacheStateMember();if(!$m)throw new InvalidArgumentException();
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            require_once dirname(__DIR__,2).'/services/PortalAuthorityTransition.php';
            $root=dirname(__DIR__,3);$actor=(int)$m['id'];
            try{
                $result=DF_PortalWriterBarrier::withExclusiveAdmin($root,function()use($root,$actor,$op){
                    $current=$this->cacheStateMember();if(!$current||(int)$current['id']!==$actor)throw new RuntimeException('Transition authorization expired');
                    if($op==='inspect'||$op==='activate'){
                        $probe=self::timestampCompatibility($root);
                        if($op==='inspect'||!$probe['ready'])return ['state'=>$op==='inspect'?'inspected':'blocked','mode'=>DF_PortalAuthorityMode::read($root),'report'=>DF_PortalAuthorityPreflight::inspect($this->pdo,$root,time()),'timestamp_probe'=>$probe];
                    }
                    return match($op){
                        'archive'=>DF_PortalAuthorityTransition::archiveResiduals($this->pdo,$root,$actor),
                        'activate'=>DF_PortalAuthorityTransition::change($this->pdo,$root,$actor,'mysql'),
                        'rollback'=>DF_PortalAuthorityTransition::change($this->pdo,$root,$actor,'legacy'),
                        'repair'=>DF_PortalAuthorityTransition::repairReplica($this->pdo,$root,$actor),
                    };
                });
                // No payloads or paths are stored in the session.
                $_SESSION['df_authority_transition_result']=$result;
            }catch(Throwable $e){
                $_SESSION['df_authority_transition_result']=['state'=>'error','operation'=>$op,'failure_code'=>self::authorityFailureCode($e)];
            }
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&operational_reconcile=1#df-operational-reconciliation',true,303);
        });
    }
    private function settingsCandidateMember():?array {
        $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];
        if(!$m||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch()))return null;
        foreach(['offers','provider','forward'] as $kind)if(!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),$kind))return null;
        return $m;
    }
    private function settingsCandidateCoordinator():DF_SettingsMigrationCoordinator {
        require_once dirname(__DIR__,2).'/services/SettingsMigrationCoordinator.php';
        return new DF_SettingsMigrationCoordinator($this->pdo,function(string $domain,int $actor):bool{$m=$this->settingsCandidateMember();return $m!==null&&(int)$m['id']===$actor;},$this->config['totp_key_hex']);
    }
    private function candidateSqlSettings():void {
        $this->store->locked(function():void {
            if(!$this->settingsCandidateMember()){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA valida.');return;}
            $op=$this->input('candidate_operation',16);$domain=$this->input('candidate_domain',16);
            if(!in_array($op,['prepare','import','reconcile'],true)||$this->input('confirm_candidate',1)!=='1'||(in_array($op,['import','reconcile'],true)&&!in_array($domain,['offers','provider','forward'],true)))throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('candidate_password',256));
            $m=$this->settingsCandidateMember();if(!$m)throw new InvalidArgumentException();
            require_once __DIR__.'/AdminSettingsProvision.php';
            $read=static fn(string $kind)=>DF_AdminOperationalConfig::settingsSource($kind);
            try {
                if(DF_SettingsRuntime::mode($this->pdo)!=='legacy')throw new LogicException('Settings authority already active');
                if($op==='prepare'){DF_AdminSettingsProvision::prepare($this->pdo,$read);$result='prepared';}
                else{
                    DF_AdminSettingsProvision::assertSafe($this->pdo);
                    $token=$this->input('candidate_token',64);if(!preg_match('/^[a-f0-9]{64}$/D',$token))throw new InvalidArgumentException();
                    $coordinator=$this->settingsCandidateCoordinator();
                    if($op==='reconcile')$coordinator->reconcileApproved($domain,(int)$m['id'],$read,$token);else $coordinator->initializeApproved($domain,(int)$m['id'],$read,$token);$result='imported';
                }
            }catch(Throwable $e){$result='error';}
            $_SESSION['df_settings_candidate_result']=$result;
            error_log('DealFinder candidate settings '.$op.' '.$result.' account '.(int)$m['id']);
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-sql-settings-migration',true,303);
        });
    }
    private function settingsSqlAuthority():void {
        $this->store->locked(function():void {
            $m=$this->settingsCandidateMember();if(!$m){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA valida.');return;}
            $operation=$this->input('authority_operation',16);$token=$this->input('authority_token',64);
            if(!in_array($operation,['activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token)||$this->input('confirm_authority',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('authority_password',256));$m=$this->settingsCandidateMember();if(!$m)throw new InvalidArgumentException();
            require_once dirname(__DIR__,2).'/services/SettingsAuthority.php';
            try{
                $service=new DF_SettingsAuthority($this->pdo,function(int $actor):bool{$member=$this->settingsCandidateMember();return $member!==null&&(int)$member['id']===$actor;},$this->config['totp_key_hex']);
                $service->transition($operation,(int)$m['id'],$token,static fn(string $kind)=>DF_AdminOperationalConfig::settingsSource($kind),fn(string $kind,array $map)=>DF_AdminOperationalConfig::stageRollbackMap($kind,$map,$this->pdo));
                $result=$operation==='activate'?'activated':'deactivated';
            }catch(Throwable $e){$result='authority_error';}
            $_SESSION['df_settings_candidate_result']=$result;
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-sql-settings-migration',true,303);
        });
    }
    private function cmsMember():?array {
        $m=$this->settingsCandidateMember();if(!$m)return null;
        foreach(['tags','editorial'] as $kind)if(!DF_AdminOperationalConfig::allows($m,$_SESSION['df_admin_proof']??[],$this->config,time(),$kind))return null;
        return $m;
    }
    private function cmsRepository():DF_CmsSettingsRepository {
        require_once dirname(__DIR__,2).'/services/CmsSettingsRepository.php';
        return new DF_CmsSettingsRepository($this->pdo,function(int $actor):bool{$m=$this->cmsMember();return $m!==null&&(int)$m['id']===$actor;});
    }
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
    private function settingsCmsAuthority():void {
        $this->store->locked(function():void{
            $m=$this->cmsMember();if(!$m){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA valida.');return;}
            $op=$this->input('cms_operation',16);$token=$this->input('cms_token',64);
            if(!in_array($op,['activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token)||$this->input('confirm_cms',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('cms_password',256));$m=$this->cmsMember();if(!$m)throw new InvalidArgumentException();
            try{
                $this->cmsRepository()->transition($op,(int)$m['id'],$this->config['totp_key_hex'],$token,static fn(string $kind)=>DF_AdminOperationalConfig::settingsSource($kind),fn(string $kind,array $data)=>DF_AdminOperationalConfig::stageRollbackMap($kind,$data,$this->pdo));
                $result=$op==='activate'?'activated':'deactivated';
            }catch(Throwable $e){$result='error';}
            $_SESSION['df_cms_authority_result']=$result;
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-cms-settings-migration',true,303);
        });
    }
    private function seoAuthorityMember():?array {
        $m=$this->cmsMember();if(!$m||!DF_AdminSeoInventory::mayWrite($m,$_SESSION['df_admin_proof']??[],$this->config,time(),true))return null;return $m;
    }
    private function seoRepository():DF_SeoSettingsRepository {
        require_once dirname(__DIR__,2).'/services/SeoSettingsRepository.php';
        return new DF_SeoSettingsRepository($this->pdo,function(int $actor):bool{$m=$this->seoAuthorityMember();return $m!==null&&(int)$m['id']===$actor;});
    }
    private function settingsSeoAuthority():void {
        $this->store->locked(function():void{
            $m=$this->seoAuthorityMember();if(!$m){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA valida.');return;}
            $op=$this->input('seo_authority_operation',16);$token=$this->input('seo_authority_token',64);
            if(!in_array($op,['activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token)||$this->input('confirm_seo_authority',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('seo_authority_password',256));$m=$this->seoAuthorityMember();if(!$m)throw new InvalidArgumentException();
            try{
                $this->seoRepository()->transition($op,(int)$m['id'],$this->config['totp_key_hex'],$token,static fn()=>DF_SeoMetadataOverrides::readLegacy(DF_SeoMetadataOverrides::directory()),fn(array $data)=>DF_SeoMetadataOverrides::stageRollback($this->pdo,$data));
                $result=$op==='activate'?'activated':'deactivated';
            }catch(Throwable $e){$result='error';}
            $_SESSION['df_seo_authority_result']=$result;
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-seo-settings-migration',true,303);
        });
    }
    private function blogArchiveMember():?array {return $this->cmsMember();}
    private function blogArchiveRepository():DF_BlogArchiveRepository {
        require_once dirname(__DIR__,2).'/services/BlogArchiveRuntime.php';
        return DF_BlogArchiveRuntime::adminRepository($this->pdo,function(int $actor):bool{$m=$this->blogArchiveMember();return $m!==null&&(int)$m['id']===$actor;});
    }
    private function blogArchiveFiles():array {
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        require_once __DIR__.'/AdminBlogDrafts.php';require_once dirname(__DIR__).'/search-engine/shared/EditorialPublications.php';
        return ['drafts'=>DF_AdminBlogDrafts::readFile(DF_AdminBlogDrafts::directory()),'updates'=>DF_EditorialOverrides::readFile(DF_EditorialOverrides::directory()),'publications'=>DF_EditorialPublications::readFile(DF_EditorialPublications::directory())];
    }
    private function settingsBlogArchiveAuthority():void {
        $this->store->locked(function():void {
            $m=$this->blogArchiveMember();if(!$m){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA valida.');return;}
            $op=$this->input('blog_archive_operation',16);$token=$this->input('blog_archive_token',64);
            if(!in_array($op,['activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token)||$this->input('confirm_blog_archive',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('blog_archive_password',256));$m=$this->blogArchiveMember();if(!$m)throw new InvalidArgumentException();
            try{if($op==='activate'){require_once __DIR__.'/AdminSettingsProvision.php';DF_AdminSettingsProvision::assertSafe($this->pdo);}require_once dirname(__DIR__,2).'/services/BlogArchiveFiles.php';$this->blogArchiveRepository()->transition($op,(int)$m['id'],$this->config['totp_key_hex'],$token,fn()=>$this->blogArchiveFiles(),static fn(array $archives)=>DF_BlogArchiveFiles::stage($archives));$result=$op==='activate'?'activated':'deactivated';}
            catch(Throwable $e){$result='error';error_log('DealFinder Blog authority transition failed: '.get_class($e));}
            $_SESSION['df_blog_archive_authority_result']=$result;header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-blog-archive-migration',true,303);
        });
    }
    private function heroCampaignFiles():array {
        require_once dirname(__DIR__,2).'/config/HeroCampaigns.php';
        return DF_HeroCampaigns::readFile();
    }
    private function settingsHeroCampaignAuthority():void {
        $this->store->locked(function():void {
            $m=$this->cmsMember();if(!$m){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA valida.');return;}
            $op=$this->input('hero_campaign_operation',16);$token=$this->input('hero_campaign_token',64);
            if(!in_array($op,['activate','deactivate'],true)||!preg_match('/^[a-f0-9]{64}$/D',$token)||$this->input('confirm_hero_campaign',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('hero_campaign_password',256));$m=$this->cmsMember();if(!$m)throw new InvalidArgumentException();
            try{
                require_once dirname(__DIR__,2).'/services/HeroCampaignRuntime.php';
                DF_HeroCampaignRuntime::transition($this->pdo,$op,(int)$m['id'],$this->config['totp_key_hex'],$token,fn()=>$this->heroCampaignFiles(),static fn(array $rows)=>DF_HeroCampaigns::stageFile($rows));
                $result=$op==='activate'?'activated':'deactivated';
            }catch(Throwable $e){$result='error';error_log('DealFinder Hero campaign authority transition failed: '.get_class($e));}
            $_SESSION['df_hero_campaign_authority_result']=$result;
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings&settings_preflight=1#df-hero-campaign-migration',true,303);
        });
    }
    private function syncConfigShadow():void {
        $this->store->locked(function():void {
            $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];
            if(!$m||!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'offers')||!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'provider')||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA recente.');return;}
            if($this->input('confirm_config_shadow',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('config_shadow_password',256));
            $m=$this->proofMember();$proof=$_SESSION['df_admin_proof']??[];
            if(!$m||!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'offers')||!DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'provider')||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch()))throw new InvalidArgumentException();
            require_once dirname(__DIR__,2).'/services/PortalOperationalConfigShadow.php';
            $repo=new DF_PortalOperationalConfigShadow($this->pdo);$results=[];
            foreach(['offers','provider'] as $kind)$results[$kind]=$repo->copyLive($kind,static fn()=>DF_AdminOperationalConfig::effectiveProjectionSource($kind));
            // Fixed status vocabulary only; no source values or SQL payloads in the session.
            $_SESSION['df_config_shadow_result']=$results;
            header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&operational_reconcile=1#df-operational-reconciliation',true,303);
        });
    }
    private function cacheStateMember(): ?array {
        $m=$this->proofMember();$now=time();
        return $m&&DF_AdminLogMaintenance::allowed($m,$_SESSION['df_admin_proof']??[],$this->config,$now,'api-cache')&&DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())?$m:null;
    }
    private function cacheStateRedirect(): void {
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&cache_inventory=1#df-cache-maintenance',true,303);
    }
    private function importCacheStates(): void {
        $this->store->locked(function():void {
            $m=$this->cacheStateMember();
            if(!$m){if($this->staleSensitive($this->proofMember(),'api-cache'))return;http_response_code(403);DF_AdminScreen::message('Migrazione non autorizzata','Richiede amministratore e MFA recente.');return;}
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            require_once dirname(__DIR__,2).'/services/PortalMarketLockGuard.php';
            require_once dirname(__DIR__,2).'/services/PortalRuntimeState.php';
            if(!DF_PortalOperationalStateMigration::canImport(DF_PortalRuntimeState::configuredMode(),DF_PortalMarketLockGuard::configuredMode())){http_response_code(409);DF_AdminScreen::message('Migrazione sospesa','Richiede modalità file oppure mirror con guardia SQL attiva.');return;}
            if($this->input('confirm_state_import',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('state_password',256));
            if(!$this->cacheStateMember())throw new InvalidArgumentException();
            require_once dirname(__DIR__,2).'/services/PortalOperationalStateMigration.php';
            if(DF_PortalOperationalStateMigration::schema($this->pdo)['state']!=='ready'){http_response_code(503);DF_AdminScreen::message('Schema non disponibile','Nessun job avviato.');return;}
            $epoch=$this->auth->logoutEpoch();if(!is_int($epoch))throw new InvalidArgumentException();
            $_SESSION[DF_AdminCacheStateJob::KEY]=DF_AdminCacheStateJob::authorize($_SESSION[DF_AdminCacheStateJob::KEY]??null,(int)$m['id'],$epoch,session_id(),time(),DF_AdminSecurity::recentUntil($_SESSION['df_admin_proof'],$this->config));
            $this->cacheStateRedirect();
        });
    }
    private function cacheStateJob(): void {
        header('Content-Type: application/json; charset=UTF-8');
        $reply=static function(int $code,array $body):void{http_response_code($code);echo json_encode($body,JSON_THROW_ON_ERROR);};
        try{
            $result=$this->store->locked(function():array {
                $m=$this->cacheStateMember();$key=DF_AdminCacheStateJob::KEY;$j=$_SESSION[$key]??null;$epoch=$this->auth->logoutEpoch();
                if(!$m||!is_int($epoch)||!DF_AdminCacheStateJob::valid($j,(int)$m['id'],$epoch,session_id(),time(),$_POST['job_token']??null))return [403,['error'=>'Autorizzazione scaduta o non valida.']];
                $op=$this->input('job_op',12);
                if($op==='cancel'){unset($_SESSION[$key]);return [200,['status'=>'cancelled','notice'=>'Job revocato. Copie SQL già confermate conservate.']];}
                if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
                require_once dirname(__DIR__,2).'/services/PortalMarketLockGuard.php';
                require_once dirname(__DIR__,2).'/services/PortalRuntimeState.php';
                if(!DF_PortalOperationalStateMigration::canImport(DF_PortalRuntimeState::configuredMode(),DF_PortalMarketLockGuard::configuredMode()))return [409,['error'=>'Modalità non consentita: richiede file oppure mirror con guardia SQL; revocare il job.']];
                if($op==='pause'||$op==='resume')$j=DF_AdminCacheStateJob::control($j,$op);
                elseif($op==='step'){
                    require_once dirname(__DIR__,2).'/services/PortalOperationalStateMigration.php';$dir=dirname(__DIR__,2).'/cache';
                    if($j['status']==='running'){
                        try{$j=DF_AdminCacheStateJob::advance($j,DF_PortalOperationalStateMigration::run($this->pdo,$dir,(int)$m['id'],$j['cursor']));}
                        catch(Throwable $e){$j['status']='paused';$j['notice']='Lotto non confermato; verifica schema e permessi prima di riprendere.';}
                    }elseif($j['status']==='scanned')$j=DF_AdminCacheStateJob::finish($j,DF_PortalOperationalStateMigration::compare($this->pdo,$dir));
                    else throw new InvalidArgumentException();
                }else throw new InvalidArgumentException();
                $_SESSION[$key]=$j;return [200,DF_AdminCacheStateJob::publicView($j)];
            });
            $reply($result[0],$result[1]);
        }catch(InvalidArgumentException $e){$reply(400,['error'=>'Comando non valido o job non attivo.']);}
        catch(Throwable $e){$reply(503,['error'=>'Job non confermato. Ricarica il pannello per verificare lo stato.']);}
    }
    private function cacheLockProbe(): void {
        $this->store->locked(function():void {
            $m=$this->cacheStateMember();if(!$m){http_response_code(403);DF_AdminScreen::message('Test non autorizzato','Richiede amministratore e MFA recente.');return;}
            if($this->input('confirm_lock_probe',1)!=='1')throw new InvalidArgumentException();
            $this->auth->reconfirmOwnPassword($this->input('lock_password',256));
            if(!$this->cacheStateMember())throw new InvalidArgumentException();
            require_once dirname(__DIR__,2).'/services/PortalMysqlLockProbe.php';
            $_SESSION['df_cache_lock_probe_v3710']=DF_PortalMysqlLockProbe::run(fn()=>DF_AdminStore::connect($this->config))+['at'=>gmdate('c')];
            $this->cacheStateRedirect();
        });
    }
    private function purgeLogs(): void {
        $this->store->locked(function():void {
            $m=$this->proofMember();$scope=$this->input('log_scope',16);$now=time();
            if(!$m||!DF_AdminLogMaintenance::allowed($m,$_SESSION['df_admin_proof']??[],$this->config,$now,$scope)||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){
                if(in_array($scope,['security','newsletter','api-cache','api-catalog'],true)&&$this->staleSensitive($m,$scope==='api-catalog'?'api-cache':$scope))return;
                http_response_code(403);DF_AdminScreen::message('Pulizia non autorizzata','Richiede amministratore e MFA recente.');return;
            }
            if(($_POST['confirm_purge']??null)!=='1')throw new InvalidArgumentException();
            $days=DF_AdminLogMaintenance::period($_POST['log_period']??null);$id=(int)$m['id'];
            $this->auth->reconfirmOwnPassword($this->input('log_password',256));
            if(!DF_AdminLogMaintenance::allowed($m,$_SESSION['df_admin_proof']??[],$this->config,time(),$scope))throw new InvalidArgumentException();
            try{
                if($scope==='api-catalog'){
                    if($days!==0)throw new InvalidArgumentException();
                    DF_AdminLogMaintenance::marker($this->pdo,$id,'audit.purge.catalog.view_reset',0,time());
                    $_SESSION['df_admin_catalog_view_since']=time();$n=0;
                }elseif($scope==='api-cache'){
                    DF_AdminLogMaintenance::marker($this->pdo,$id,'audit.purge.api.start',0,time());
                    $n=DF_AdminLogMaintenance::purgeDiagnostics(dirname(__DIR__).'/search-engine/runtime/diagnostics',$days,time());
                    DF_AdminLogMaintenance::marker($this->pdo,$id,'audit.purge.api.finish',$n,time());
                }else{
                    if($scope==='newsletter'){
                        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
                        if(!DF_AdminLogMaintenance::sameDatabase($this->pdo,DF_Newsletter::connection()))throw new RuntimeException('Database separati');
                    }
                    $n=DF_AdminLogMaintenance::purgeDatabase($this->pdo,$scope,$id,$days,time());
                }
            }catch(Throwable $e){http_response_code(400);DF_AdminScreen::message('Pulizia non completata','Verifica schema, permessi e registro. Per la diagnostica file è possibile una pulizia parziale. Nessun contatore API è stato azzerato.');return;}
            $_SESSION['df_admin_proof']['last']=time();$_SESSION['df_log_purge_notice']=['scope'=>$scope,'count'=>$n];
            header('Location: '.DF_AdminSecurity::ENTRY.'?section='.($scope==='api-catalog'?'api-cache':$scope).($scope==='api-catalog'?'#df-log-maintenance-catalog':'#df-log-maintenance'),true,303);
        });
    }
    private function securityAction(string $action): void {
        // Outer guard validates HTTPS, Basic, Origin and expiry; run() validates CSRF.
        $this->store->locked(function() use ($action): void {
            $m=DF_AdminSecurity::operationalMode($this->config['mode'])?$this->proofMember():null;
            if (!$m || !DF_AdminAccounts::canManage($m,$_SESSION['df_admin_proof']??[],$this->config,time())
                || !DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())) {
                if(in_array($action,['mfa_prepare','mfa_confirm','mfa_cancel'],true)){
                    DF_AdminAccessDiagnostics::mark('mfa.recovery_authorization_denied');
                    DF_AdminAccessDiagnostics::report('mfa_recovery_denied',403);
                    http_response_code(403);DF_AdminScreen::mfaRecoveryError('expired');return;
                }
                if($this->staleSensitive($m,'security'))return;http_response_code(403);DF_AdminScreen::message('Operazione non autorizzata','Accedi nuovamente con il secondo fattore.');return;
            }
            if (in_array($action,['mfa_prepare','mfa_confirm','mfa_cancel'],true)) {
                DF_AdminAccessDiagnostics::mark('mfa.recovery_'.$action);
                if(!DF_AdminMfaRecovery::allows($m,$_SESSION['df_admin_proof'],$this->config,time()))DF_AdminMfaRecovery::reject('account');
                $id=(int)$m['id'];$epoch=$this->auth->logoutEpoch();
                if(!is_int($epoch)||!$this->store->totpOnly($id))DF_AdminMfaRecovery::reject('factor');
                if($action==='mfa_cancel'){unset($_SESSION[DF_AdminMfaRecovery::KEY]);header('Location: '.DF_AdminSecurity::ENTRY.'?section=security',true,303);return;}
                $this->auth->throttleMfaRecovery($action==='mfa_prepare'?'prepare':'confirm');
                DF_AdminAccessDiagnostics::mark('mfa.recovery_password');
                try {$this->auth->reconfirmOwnPassword($this->input('mfa_password',256));}
                catch(\Delight\Auth\InvalidPasswordException $e){DF_AdminMfaRecovery::reject('password');}
                DF_AdminAccessDiagnostics::mark('mfa.recovery_password_ok');
                if($action==='mfa_prepare'){
                    unset($_SESSION[DF_AdminMfaRecovery::KEY]);
                    if(!DF_AdminMfaRecovery::preflight($this->pdo))DF_AdminMfaRecovery::reject('db_engine');
                    if(DF_AdminMfaRecovery::remaining($this->pdo,$id)<1)DF_AdminMfaRecovery::reject('no_codes');
                    $_SESSION[DF_AdminMfaRecovery::KEY]=DF_AdminMfaRecovery::prepare($this->cipher,$id,$epoch,$this->context(),time());
                    header('Location: '.DF_AdminSecurity::ENTRY.'?section=security',true,303);return;
                }
                $pending=$_SESSION[DF_AdminMfaRecovery::KEY]??null;
                if(!DF_AdminMfaRecovery::validPending($pending,$id,$epoch,$this->context(),time()))DF_AdminMfaRecovery::reject('pending');
                DF_AdminAccessDiagnostics::mark('mfa.recovery_pending_ok');
                $seed=$this->cipher->decrypt($pending['seed'],$id,'session');
                $codes=DF_AdminMfaRecovery::replace($this->pdo,$this->cipher,$id,$epoch,$seed,$this->input('mfa_recovery',64),$this->input('mfa_new_code',6),time(),DF_AdminMfaRecovery::deadline($_SESSION['df_admin_proof'],$this->config,$pending));
                // The transaction has revoked every old session. Close this session without a further DB write.
                DF_AdminSecurity::clear();DF_AdminSecurity::headers();DF_AdminScreen::mfaRecovered($codes);return;
            }
            if($action==='database_cleanup'){
                if(($m['role']??null)!=='administrator'||$this->input('confirm_database_cleanup',1)!=='1')throw new InvalidArgumentException();
                $this->auth->reconfirmOwnPassword($this->input('database_password',256));
                if(!DF_AdminAccounts::canManage($m,$_SESSION['df_admin_proof']??[],$this->config,time())||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch()))throw new InvalidArgumentException();
                try{$result=DF_AdminDatabaseMaintenance::purge($this->pdo,(int)$m['id'],time());}
                catch(Throwable $e){http_response_code(400);DF_AdminScreen::message('Manutenzione non completata','Verifica schema e permessi MySQL.');return;}
                $_SESSION['df_database_cleanup_notice']=$result;
                header('Location: '.DF_AdminSecurity::ENTRY.'?section=security#security-database',true,303);return;
            }
            if($action==='email'){
                if($m['role']!=='administrator'||$this->input('confirm_email_change',1)!=='1')throw new InvalidArgumentException();
                $this->auth->reconfirmOwnPassword($this->input('email_password',256));
                $epoch=$this->auth->logoutEpoch();if(!is_int($epoch))throw new InvalidArgumentException();
                DF_AdminAccounts::changeOwnEmail($this->pdo,(int)$m['id'],$epoch,$m['email'],$this->input('new_email',249),$this->input('confirm_email',249));
                DF_AdminSecurity::clear();DF_AdminSecurity::headers();DF_AdminScreen::message('Email aggiornata','Accedi con la nuova email, la stessa password e Google Authenticator. Tutte le sessioni precedenti sono revocate.');return;
            }
            if (!in_array($action,['password','revoke'],true)) throw new InvalidArgumentException();
            $old=$this->input($action==='revoke'?'revoke_password':'current_password',256);
            if ($action==='password') {
                $new=$this->input('new_password',256);$confirm=$this->input('confirm_password',256);
                if (!DF_AdminAccounts::validPassword($new,$confirm,$old)) throw new InvalidArgumentException();
                // PHP-Auth validates the old password, updates its hash, and revokes other sessions.
                $this->auth->changeOwnPassword($old,$new);
                $this->reset();
            } else $this->auth->revokeOwnSessions($old);
            DF_AdminSecurity::headers();
            DF_AdminScreen::message('Operazione completata','Accedi nuovamente. Le sessioni del tuo account sono state revocate.');
        });
    }
    private function show(): void {
        if ($this->config['mode']==='setup') {
            if ($this->validSetup()) { DF_AdminScreen::enroll(isset($_SESSION['df_setup_seed']) ? $this->cipher->decrypt($_SESSION['df_setup_seed'],(int)$this->auth->userId(),'session') : null);return; }
            if ($this->auth->userId()!==null || $this->auth->waitingForSecondFactor()) { $this->reset();$this->redirect();return; }
            DF_AdminScreen::setup();return;
        }
        $m=$this->proofMember();
        if ($m && DF_AdminSecurity::permits($m['role'],'dashboard.read')) {
            $section=$_GET['section']??'dashboard';
            unset($_SESSION['df_admin_datasets'],$_SESSION['df_admin_newsletter_demo'],$_SESSION['df_admin_settings_demo'],$_SESSION['df_admin_advanced_settings_demo'],$_SESSION['df_admin_blog_demo']);
            // Polling does not renew the application idle deadline.
            if(!self::isPassiveApiRead($_GET))$_SESSION['df_admin_proof']['last']=time();
            DF_AdminScreen::sessionIndicator($m,$_SESSION['df_admin_proof'],$this->config,time());
            if ($section==='mfa-renew') {
                if(($m['role']??null)!=='administrator'||!DF_AdminAccounts::verified($m,$_SESSION['df_admin_proof'],$this->config,time())){http_response_code(403);DF_AdminScreen::message('Accesso negato','Operazione non autorizzata.');return;}
                DF_AdminScreen::stepUp($m,DF_AdminMfaStepUp::returnSection($_GET['return']??null));return;
            }
            if ($section==='newsletter') {
                $status=self::datasetStatus($_GET);if($status!==200){http_response_code($status);DF_AdminScreen::message('Vista non disponibile','La modalità dimostrativa è stata rimossa. Apri il modulo dal menu.');return;}
                if (!DF_AdminSecurity::permits($m['role'],'newsletter.read')) { http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return; }
                try { $f=DF_AdminNewsletterSupport::filters($_GET); } catch (InvalidArgumentException $e) { http_response_code(400);DF_AdminScreen::message('Filtri non validi','Ritorna al pannello.');return; }
                $real=DF_AdminNewsletterOperational::allows($m,$_SESSION['df_admin_proof'],$this->config,time());
                if(!$real||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){http_response_code(403);DF_AdminScreen::message('Accesso negato','La newsletter reale richiede opt-in e MFA.');return;}
                if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
                try {$report=DF_AdminNewsletterOperational::report(DF_Newsletter::connection(),$f);}
                catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Newsletter reale non disponibile','Verifica la migrazione del registro e la connessione newsletter.');return;}
                DF_AdminScreen::newsletterReal($m,$report,$f,DF_AdminNewsletterOperational::allows($m,$_SESSION['df_admin_proof'],$this->config,time(),true),$_SESSION['df_newsletter_import_result']??null,DF_AdminNewsletterOperational::allowsAction($m,$_SESSION['df_admin_proof'],$this->config,time(),'import'));unset($_SESSION['df_newsletter_import_result']);return;
            }
            if ($section==='blog') {
                if(!DF_AdminBlogOverview::allows($m)){http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return;}
                $draftsAllowed=DF_AdminBlogDrafts::allows($m,$_SESSION['df_admin_proof']??[],$this->config['mode']);
                $editorAllowed=DF_AdminBlogEditor::allowed($m,$_SESSION['df_admin_proof']??[],$this->config['mode']);
                if(array_key_exists('edit_article',$_GET)){
                    if(!$editorAllowed){http_response_code(403);DF_AdminScreen::message('Accesso negato','L’editor richiede MFA e permesso di pubblicazione.');return;}
                    try{$a=DF_AdminBlogEditor::article($_GET['edit_article'],$_GET['lang']??'it');$proof=$_SESSION['df_admin_proof'];DF_AdminScreen::blogArticleEditor($m,$a,true,isset($_GET['updated']));}
                    catch(InvalidArgumentException $e){http_response_code(404);DF_AdminScreen::message('Articolo non disponibile','Ritorna al calendario.');}
                    catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Archivio editoriale non disponibile','Verifica l’autorità attiva e ripeti il preflight MySQL.');}return;
                }
                if(array_key_exists('workspace',$_GET)){
                    if(!$draftsAllowed){http_response_code(403);DF_AdminScreen::message('Accesso negato','La redazione richiede MFA e permessi editoriali.');return;}
                    try{$drafts=DF_AdminBlogDrafts::read(DF_AdminBlogDrafts::directory());$row=null;if(isset($_GET['slug'])||isset($_GET['lang'])){$key=DF_AdminBlogDrafts::key($_GET['slug']??null,$_GET['lang']??null);if(!isset($drafts[$key]))throw new InvalidArgumentException();$row=$drafts[$key];}$notice=$row!==null&&($_SESSION['df_blog_draft_saved']??null)===$row['revision']?'Bozza salvata sul server.':'';unset($_SESSION['df_blog_draft_saved']);if($editorAllowed){if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);require_once dirname(__DIR__).'/search-engine/shared/EditorialPublications.php';}DF_AdminScreen::blogDrafts($m,$drafts,$row,$notice,$editorAllowed,$editorAllowed?DF_EditorialPublications::read(DF_EditorialPublications::directory()):[]);}
                    catch(InvalidArgumentException $e){http_response_code(404);DF_AdminScreen::message('Bozza non disponibile','Ritorna al calendario.');}
                    catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Archivio bozze non disponibile','Verifica l’autorità attiva e ripeti il preflight MySQL.');}return;
                }
                if (array_key_exists('preview',$_GET)) {
                    try {DF_AdminScreen::blogPreview($m,DF_AdminBlogOverview::preview($m,$_GET['preview']));} catch(InvalidArgumentException $e){http_response_code(404);DF_AdminScreen::message('Anteprima non disponibile','Articolo non programmato o non disponibile.');}
                    return;
                }
                try {$filters=DF_AdminBlogOverview::filters($_GET);}catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Filtri non validi','Ritorna al pannello.');return;}
                DF_AdminScreen::blogOverview($m,DF_AdminBlogOverview::rows(),$filters,$draftsAllowed,$editorAllowed);return;
            }
            if ($section==='seo') {
                if(!DF_AdminSeoInventory::allows($m)){http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return;}
                $snapshot=DF_AdminSeoInventory::current();
                try {if(isset($_GET['id'])){$row=DF_AdminSeoInventory::detail($snapshot['rows'],$_GET['id']);DF_AdminScreen::seoDetail($m,$snapshot,$row,$_GET['id'],null,$this->gscView($m,$_GET['id']),DF_AdminSeoInventory::mayWrite($m,$_SESSION['df_admin_proof']??[],$this->config,time(),DF_AdminSeoInventory::articleUrl($row['url']))&&($snapshot['metadata_available']??false));}else{DF_AdminScreen::seo($m,$snapshot,DF_AdminSeoInventory::filters($_GET),($m['role']??null)==='administrator'&&($_SESSION['df_admin_proof']['factor']??null)==='totp'?['configured'=>DF_AdminSeoTraffic::configured(),'report'=>$_SESSION[DF_AdminSeoTraffic::SESSION]??null,'notice'=>$_SESSION['df_seo_traffic_notice']??'']:null,$this->gscView($m));}}catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Parametri non validi','Ritorna al pannello.');}
                return;
            }
            if ($section==='security') {
                if(!DF_AdminAccounts::allows($m)){http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return;}
                try {$accountPage=DF_AdminAccounts::page($_GET['account_page']??null);$auditPage=DF_AdminAccounts::page($_GET['audit_page']??null);}
                catch(InvalidArgumentException $e){http_response_code(400);DF_AdminScreen::message('Pagina non valida','Ritorna al pannello.');return;}
                $report=DF_AdminAccounts::report($this->pdo,$m,$_SESSION['df_admin_proof'],$this->config,time(),$accountPage,$auditPage);
                $recovery=null;
                if(($m['role']??null)==='administrator'&&$report['verified']&&$this->store->totpOnly((int)$m['id'])){
                    $id=(int)$m['id'];$epoch=$this->auth->logoutEpoch();$pending=$_SESSION[DF_AdminMfaRecovery::KEY]??null;
                    $recovery=['remaining'=>DF_AdminMfaRecovery::remaining($this->pdo,$id),'seed'=>null,'preflight'=>DF_AdminMfaRecovery::preflight($this->pdo),'seconds'=>0];
                    if(DF_AdminMfaRecovery::allows($m,$_SESSION['df_admin_proof'],$this->config,time())){
                        if(is_int($epoch)&&DF_AdminMfaRecovery::validPending($pending,$id,$epoch,$this->context(),time())&&$recovery['preflight']){
                            $recovery['seed']=$this->cipher->decrypt($pending['seed'],$id,'session');
                        }else{unset($_SESSION[DF_AdminMfaRecovery::KEY]);$pending=null;}
                        $recovery['seconds']=max(0,DF_AdminMfaRecovery::deadline($_SESSION['df_admin_proof'],$this->config,is_array($pending)?$pending:null)-time());
                    }else unset($_SESSION[DF_AdminMfaRecovery::KEY]);
                }else unset($_SESSION[DF_AdminMfaRecovery::KEY]);
                if(($m['role']??null)==='administrator'){
                    try{$report['database_maintenance']=DF_AdminDatabaseMaintenance::preview($this->pdo,time());$report['database_maintenance']['automatic']=DF_AdminDatabaseMaintenance::automaticEnabled();}
                    catch(Throwable $e){$report['database_maintenance']=['ready'=>false,'tables'=>[],'otp'=>null,'throttling'=>null,'automatic'=>false];}
                }
                DF_AdminScreen::security($m,$report,$recovery);return;
            }
            if ($section==='system') {
                if(!DF_AdminSystem::allows($m)){http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return;}
                DF_AdminScreen::system($m,DF_AdminSystem::report($m,$this->pdo));return;
            }
            if (in_array($section,['settings','promotions','offers'],true)) {
                if (!DF_AdminSecurity::permits($m['role'],'settings.read')) { http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return; }
                $proof=$_SESSION['df_admin_proof'];$now=time();$allowedKinds=[];
                foreach(DF_AdminScreen::configurationKinds($section) as $kind)if(DF_AdminOperationalConfig::allows($m,$proof,$this->config,$now,$kind))$allowedKinds[]=$kind;
                if($section==='offers'){header('Location: '.DF_AdminSecurity::ENTRY.'?section=settings',true,303);return;}
                if($section==='promotions'&&in_array('editorial',$allowedKinds,true))DF_AdminSecurity::headers(true);
                $status=($this->config['operational_config_writes']??false)===true&&($m['role']??null)==='administrator'&&DF_AdminAccounts::verified($m,$proof,$this->config,$now)?DF_AdminOperationalConfig::status(dirname(__DIR__,2).'/config',$this->config['totp_key_hex'],$allowedKinds):null;
                if($status!==null&&$section==='settings'){
                    try{if(DF_SettingsRuntime::mode($this->pdo)==='mysql')foreach(DF_SettingsRuntime::DOMAINS as $kind)if(in_array($kind,$allowedKinds,true))$status[$kind]=DF_AdminOperationalConfig::sqlStatus($this->pdo,$kind,$this->config['totp_key_hex']);}
                    catch(Throwable $e){foreach(DF_SettingsRuntime::DOMAINS as $kind)if(in_array($kind,$allowedKinds,true))$status[$kind]=['ready'=>false,'authority'=>'unavailable','revision'=>'','rollback'=>false];}
                }
                if($status!==null){
                    try{if(DF_SettingsRuntime::cmsActive($this->pdo)){
                        require_once dirname(__DIR__,2).'/services/CmsSettingsRepository.php';
                        $cms=new DF_CmsSettingsRepository($this->pdo,static fn()=>false);
                        foreach(['tags','editorial'] as $kind)if(in_array($kind,$allowedKinds,true)){
                            $state=$cms->read($kind);if($state['revision']<1)throw new RuntimeException('CMS settings missing');
                            $status[$kind]=['ready'=>true,'authority'=>'mysql','revision'=>DF_CmsSettingsRepository::token($kind,$state,$this->config['totp_key_hex']),'rollback'=>$state['revision']>1,'prefill'=>DF_AdminOperationalConfig::prefill($kind,$state['data']),'display'=>[]];
                        }
                    }}catch(Throwable $e){foreach(['tags','editorial'] as $kind)if(in_array($kind,$allowedKinds,true))$status[$kind]=['ready'=>false,'authority'=>'unavailable','revision'=>'','rollback'=>false];}
                }
                if($section==='settings'&&$status!==null&&in_array('creators',$allowedKinds,true)){
                    try{$vault=$this->creatorsVaultAdmin();$authority=$vault->authorityStatus();if($authority['authority']==='mysql')$status['creators']=$vault->operationalStatus();}
                    catch(Throwable $e){$status['creators']=['ready'=>false,'authority'=>'unavailable','revision'=>'','rollback'=>false];}
                }
                if($section==='settings'&&$status!==null&&in_array('offers',$allowedKinds,true)&&in_array('provider',$allowedKinds,true)&&DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){
                    $status['_sql_settings_migration']=['requested'=>false];
                    if(($_GET['settings_preflight']??null)==='1'){
                        require_once __DIR__.'/AdminSettingsProvision.php';
                        $source=static fn(string $kind)=>DF_AdminOperationalConfig::settingsSource($kind);
                        $report=DF_AdminSettingsMigration::report($this->pdo,$source,['offers','provider','forward']);
                        $report['plans']=[];$report['can_prepare']=false;$report['authority_plan']=null;
                        if($this->settingsCandidateMember()){
                            // R6 requires the R5 schema; no automatic DDL. Import remains available in legacy mode.
                            if($report['schema']==='ready')try{
                                DF_AdminSettingsProvision::assertSafe($this->pdo);
                                if(($report['authority']??null)==='legacy'){$coordinator=$this->settingsCandidateCoordinator();foreach(DF_SettingsRuntime::DOMAINS as $domain)try{$state=$report['domains'][$domain]['sql']??null;if(in_array($state,['uninitialized','different'],true))$report['plans'][$domain]=$coordinator->preview($domain,(int)$m['id'],$source,$state==='different'?'reconcile':'initialize');}catch(Throwable $e){}}
                                require_once dirname(__DIR__,2).'/services/SettingsAuthority.php';
                                $authority=new DF_SettingsAuthority($this->pdo,function(int $actor):bool{$member=$this->settingsCandidateMember();return $member!==null&&(int)$member['id']===$actor;},$this->config['totp_key_hex']);
                                $report['authority_plan']=$authority->preview((int)$m['id'],$source);
                            }catch(Throwable $e){}
                        }
                        $report['result']=$_SESSION['df_settings_candidate_result']??null;unset($_SESSION['df_settings_candidate_result']);
                        $status['_sql_settings_migration']=['requested'=>true]+$report;
                        if($this->cmsMember()){
                            try{$status['_cms_settings_migration']=$this->store->locked(fn()=>$this->cmsRepository()->preview((int)$m['id'],$this->config['totp_key_hex'],static fn(string $kind)=>DF_AdminOperationalConfig::settingsSource($kind)));}
                            catch(Throwable $e){$status['_cms_settings_migration']=['schema'=>'unavailable'];}
                            $status['_cms_settings_migration']['result']=$_SESSION['df_cms_authority_result']??null;unset($_SESSION['df_cms_authority_result']);
                        }
                        if($this->seoAuthorityMember()){
                            try{$status['_seo_settings_migration']=$this->store->locked(fn()=>$this->seoRepository()->preview((int)$m['id'],$this->config['totp_key_hex'],static fn()=>DF_SeoMetadataOverrides::readLegacy(DF_SeoMetadataOverrides::directory())));}
                            catch(Throwable $e){$status['_seo_settings_migration']=['schema'=>'unavailable'];}
                            $status['_seo_settings_migration']['result']=$_SESSION['df_seo_authority_result']??null;unset($_SESSION['df_seo_authority_result']);
                        }
                        $blogMember=$this->blogArchiveMember();if($blogMember){
                            try{$status['_blog_archive_migration']=$this->store->locked(fn()=>$this->blogArchiveRepository()->preview((int)$blogMember['id'],$this->config['totp_key_hex'],fn()=>$this->blogArchiveFiles()));}
                            catch(Throwable $e){$status['_blog_archive_migration']=['schema'=>'unavailable','mode'=>'unavailable','operation'=>'blocked','domains'=>[]];}
                            $status['_blog_archive_migration']['requested']=true;$status['_blog_archive_migration']['result']=$_SESSION['df_blog_archive_authority_result']??null;unset($_SESSION['df_blog_archive_authority_result']);
                        }
                        if($this->cmsMember()){
                            try{require_once dirname(__DIR__,2).'/services/HeroCampaignRuntime.php';$status['_hero_campaign_migration']=$this->store->locked(fn()=>DF_HeroCampaignRuntime::preview($this->pdo,(int)$m['id'],$this->config['totp_key_hex'],fn()=>$this->heroCampaignFiles()));}
                            catch(Throwable $e){$status['_hero_campaign_migration']=['schema'=>'unavailable','mode'=>'unavailable','operation'=>'blocked','file_count'=>0,'sql_count'=>0,'comparison'=>'unavailable'];}
                            $status['_hero_campaign_migration']['result']=$_SESSION['df_hero_campaign_authority_result']??null;unset($_SESSION['df_hero_campaign_authority_result']);
                        if(in_array('creators',$allowedKinds,true)){
                            try{$status['_creators_vault_migration']=$this->store->locked(fn()=>$this->creatorsVaultAdmin()->preview(DF_ConfigRegistry::load('search')));}
                            catch(Throwable $e){$status['_creators_vault_migration']=['requested'=>true,'schema'=>'unavailable','authority'=>'unavailable','profiles'=>[],'marketplaces'=>[],'operation'=>null,'token'=>'','reason'=>'Verifica del vault non disponibile.','source_files'=>[]];}
                            $status['_creators_vault_migration']['result']=$_SESSION['df_creators_vault_result']??null;unset($_SESSION['df_creators_vault_result']);
                        }
                        }
                    }
                }
                if($section==='promotions'&&$status!==null){
                    $status['editorial']['translation_ready']=DF_AdminEditorialTranslation::ready($this->config);
                    if(in_array('editorial',$allowedKinds,true))$status['editorial']['custom_campaigns_allowed']=true;
                    if(in_array('editorial',$allowedKinds,true)&&!empty($status['editorial']['ready']))$status['editorial']['translation_usage']=DF_AdminEditorialTranslation::usageReport($this->config,dirname(__DIR__,2).'/config',null,$now);
                }
                DF_AdminScreen::settings($m,$status,$section);return;
            }
            if ($section==='api-cache') {
                $status=self::datasetStatus($_GET);if($status!==200){http_response_code($status);DF_AdminScreen::message('Vista non disponibile','La modalità dimostrativa è stata rimossa. Apri il modulo dal menu.');return;}
                if (!DF_AdminApiCacheSupport::allows($m)) { http_response_code(403);DF_AdminScreen::message('Accesso negato','Modulo non autorizzato.');return; }
                $real=DF_AdminApiCacheOperational::allows($m,$_SESSION['df_admin_proof'],$this->config,time());
                if(!$real||!DF_AdminAccounts::epochMatches($this->pdo,(int)$m['id'],$this->auth->logoutEpoch())){http_response_code(403);DF_AdminScreen::message('Accesso negato','Le statistiche reali richiedono opt-in e MFA.');return;}
                try {$report=DF_AdminApiCacheOperational::report($m,$_SESSION['df_admin_proof'],$this->config,time(),($_GET['cache_inventory']??null)==='1'&&($_GET['auto']??null)!=='1',$this->pdo,($_GET['operational_reconcile']??null)==='1'&&($_GET['auto']??null)!=='1'&&($_GET['passive']??null)!=='1');}catch(Throwable $e){http_response_code(503);DF_AdminScreen::message('Statistiche reali non disponibili','Verifica la disponibilità di MySQL, la configurazione e gli archivi di stato ancora in uso.');return;}
                if(isset($report['operational_reconciliation'])){
                    $proof=$_SESSION['df_admin_proof']??[];
                    $report['operational_reconciliation']['config_sync_allowed']=DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'offers')&&DF_AdminOperationalConfig::allows($m,$proof,$this->config,time(),'provider');
                    $report['operational_reconciliation']['authority_allowed']=$this->cacheStateMember()!==null;
                    $report['operational_reconciliation']['authority_result']=$_SESSION['df_authority_transition_result']??null;
                    unset($_SESSION['df_authority_transition_result']);
                    $report['operational_reconciliation']['config_sync_result']=$_SESSION['df_config_shadow_result']??null;
                    unset($_SESSION['df_config_shadow_result']);
                }
                if(isset($report['cache_inventory'])){
                    $report['cache_inventory']['migration_allowed']=DF_AdminLogMaintenance::allowed($m,$_SESSION['df_admin_proof']??[],$this->config,time(),'api-cache');
                    $report['cache_inventory']['migration_notice']=$_SESSION['df_cache_import_notice']??null;
                    unset($_SESSION['df_cache_import_notice']);
                    $report['cache_inventory']['state_notice']=$_SESSION['df_cache_state_import_notice']??null;
                    unset($_SESSION['df_cache_state_import_notice']);
                    $job=$_SESSION[DF_AdminCacheStateJob::KEY]??null;$epoch=$this->auth->logoutEpoch();
                    if($report['cache_inventory']['migration_allowed']&&is_int($epoch)&&DF_AdminCacheStateJob::valid($job,(int)$m['id'],$epoch,session_id(),time(),$job['token']??null)){
                        $report['cache_inventory']['state_job']=DF_AdminCacheStateJob::publicView($job)+['token'=>$job['token']];
                    }
                    $report['cache_inventory']['lock_probe']=$_SESSION['df_cache_lock_probe_v3710']??null;
                    if(isset($report['cache_inventory']['state_job']))DF_AdminSecurity::headers(false,true);

                }
                DF_AdminScreen::apiCache($m,$report);return;
            }
            if ($section!=='dashboard') { http_response_code(404);DF_AdminScreen::message('Modulo non disponibile','Ritorna al pannello.');return; }
            $proof=$_SESSION['df_admin_proof'];$now=time();
            require_once __DIR__.'/AdminCockpit.php';
            $readiness=DF_AdminReadiness::report($m,$proof,$this->config,$now);
            $cockpit=DF_AdminCockpit::collect($m,$proof,$this->config,$now,$this->pdo);
            DF_AdminScreen::dashboard($m,false,DF_AdminNewsletterOperational::allows($m,$proof,$this->config,$now),$readiness,$cockpit);return;
        }
        if ($this->auth->userId()!==null || isset($_SESSION['df_admin_proof'])) { $this->reset();$this->redirect();return; }
        $pending=$_SESSION['df_admin_pending']??null;
        if ($this->auth->waitingForSecondFactor() && ($_SESSION['df_admin_pending_context']??null)===$this->context() && is_int($pending) && $pending<=time() && time()-$pending<300) { DF_AdminScreen::mfa();return; }
        if (isset($_SESSION['df_admin_pending']) || $this->auth->waitingForSecondFactor()) { $this->reset();$this->redirect();return; }
        DF_AdminScreen::login();
    }
}
