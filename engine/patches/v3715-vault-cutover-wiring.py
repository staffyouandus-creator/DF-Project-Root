#!/usr/bin/env python3
"""Vault cutover corrections on the exact delivered v3.7.14 ROOT, CI only."""
import hashlib,json,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3715_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve(strict=True)
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve(strict=True)
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise RuntimeError('Unexpected ROOT')
def inv():
    rows={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():rows[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return rows
def digest(rows):return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
before=inv()
assert len(before)==1525 and digest(before)=='033fff15a17a6e6bcce5d3f3c4e773f0a767f0e23494caeb926296aa49302f5d'
assert before==json.loads((root.parent/'v3714-candidate-root.json').read_text())
changed=set()
def edit(rel,changes):
    p=root/rel;s=p.read_text(encoding='utf-8')
    for old,new in changes:
        if s.count(old)!=1:raise RuntimeError('Anchor mismatch: '+rel+' '+old[:90])
        s=s.replace(old,new,1)
    p.write_text(s,encoding='utf-8');changed.add(rel)
    subprocess.run(['php','-l',str(p)],check=True)
cred='app/modules/search-engine/services/CreatorsCredentials.php'
edit(cred,[
("if($state['authority']==='mysql'){try{return self::fromVault($repo->resolveForMarketplace($marketCode));}catch(Throwable $e){return self::emptyVault('invalid_mysql_vault');}}",r"""if($state['authority']==='mysql'){
                try{
                    $row=$repo->resolveForMarketplace($marketCode);
                    $route=$row['route_profile_id']??null;
                    if(!is_string($route))return self::emptyVault('invalid_mysql_vault');
                    $required=array_map('strtoupper',(array)($config['require_marketplace_profiles']??[]));
                    if(($route==='implicit'&&in_array($marketCode,$required,true))||
                        (!empty($config['_df_portal_market_credentials'])&&$marketCode!=='IT'&&in_array($route,['default','implicit'],true)))
                        return self::emptyVault('invalid_marketplace_profile');
                    return self::fromVault($row);
                }catch(Throwable $e){return self::emptyVault('invalid_mysql_vault');}
            }"""),
("if(!in_array($id,$allowed,true))throw new RuntimeException('Unsupported Creators profile identifier');","if(!in_array($id,$allowed,true)||array_key_exists($id,$profiles))throw new RuntimeException('Unsupported or ambiguous Creators profile identifier');"),
("$allowed=['default','shared','it','de','fr','es','uk','nl','pl'];","$allowed=['shared','it','de','fr','es','uk','nl','pl'];\n        // A named legacy default profile is not the top-level default; refuse ambiguous migration.\n        foreach($raw['marketplace_profiles'] as $market=>$route)if(!in_array($market,['IT','DE','FR','ES','UK','NL','PL'],true))throw new RuntimeException('Unsupported Creators marketplace mapping');"),
("$resolved=self::resolveMarketplace($config,$base,$raw,$market);","// Preserve routing provenance independently of request-specific policy.\n            // Runtime applies required-profile and portal restrictions again in SQL mode.\n            $resolved=self::selectForMarketplace($base,$raw,$market);"),
("""}elseif($mapped===null||$mapped==='@default'){
                $target='default';""","""}elseif(!array_key_exists($market,$raw['marketplace_profiles'])){
                $target='implicit';
                if(!isset($profiles['implicit']))$profiles['implicit']=['credential_version'=>$defaultVersion,'client_id'=>null,'client_secret'=>null];
            }elseif($mapped==='@default'){
                $target='default';"""),
])
repo='app/services/CreatorsVaultRepository.php'
edit(repo,[
("private const PROFILES = ['default','shared','it','de','fr','es','uk','nl','pl','disabled'];","private const PROFILES = ['default','shared','it','de','fr','es','uk','nl','pl','disabled','implicit'];"),
("$profile=$assignments[$marketplace]['profile_id'];\n        $resolved=$this->resolveProfile($profile);","$profile=$assignments[$marketplace]['profile_id'];\n        // Implicit default is a route alias, not a second copy of credentials.\n        $resolved=$this->resolveProfile($profile==='implicit'?'default':$profile);"),
("return $resolved===null?null:['marketplace'=>$marketplace]+$resolved;","return $resolved===null?null:['marketplace'=>$marketplace,'route_profile_id'=>$profile]+$resolved;"),
])
admin='app/modules/admin/CreatorsVaultAdmin.php'
edit(admin,[
("private const PROFILES=['default','shared','it','de','fr','es','uk','nl','pl','disabled'];","private const PROFILES=['default','shared','it','de','fr','es','uk','nl','pl','disabled','implicit'];"),
# Import and activation are separate explicit actions: compare the source
# again before activating, not just the snapshot captured before import.
("$operation=$canImport?'import_activate':","$operation=$canImport?'import':"),
("['import_activate','activate','deactivate']","['import','activate','deactivate']"),
("if($operation==='import_activate'){","if($operation==='import'){"),
("""            $state=$this->repo->authorityStatus();
            $this->repo->activateAuthority($state['revision'],$actorId);
        }elseif($operation==='activate'){""","""            // Authority remains file; a separate fresh preview and confirmation
            // are mandatory before SQL becomes the source of credentials.
        }elseif($operation==='activate'){"""),
("Pronto per importazione e attivazione.","Pronto per importazione cifrata; l’autorità resta file fino a una seconda conferma."),
])
controller='app/modules/admin/AdminController.php'
edit(controller,[
("!in_array($_POST['action']??null,['authority_transition','runtime_authority_transition'],true)","!in_array($_POST['action']??null,['authority_transition','runtime_authority_transition','settings_creators_vault_authority'],true)"),
("$action=$this->input('action',32);","$action=$this->input('action',40);"),
("    private function settingsCreatorsVaultAuthority():void {\n        $this->store->locked(function():void{","    private function settingsCreatorsVaultAuthority():void {\n        if(!self::runtimeReleaseReady()){http_response_code(403);DF_AdminScreen::message('Accesso non disponibile','Verifica il rilascio amministrativo.');return;}\n        $this->store->locked(function():void{"),
("    private function creatorsVaultAdmin(): DF_CreatorsVaultAdmin {",r"""    private function creatorsVaultAuthority(): string {
        require_once dirname(__DIR__,2).'/services/CreatorsVaultRepository.php';
        $state=DF_CreatorsVaultRepository::inspectAuthority($this->pdo);
        if($state['schema']==='missing')return 'file';
        if($state['schema']!=='ready')throw new RuntimeException('Creators vault schema unavailable');
        return $state['authority'];
    }
    private function creatorsVaultAdmin(): DF_CreatorsVaultAdmin {"""),
("$kind==='creators'&&$this->creatorsVaultAdmin()->authorityStatus()['authority']==='mysql'","$kind==='creators'&&$this->creatorsVaultAuthority()==='mysql'"),
("try{$vault=$this->creatorsVaultAdmin();$authority=$vault->authorityStatus();if($authority['authority']==='mysql')$status['creators']=$vault->operationalStatus();}","try{if($this->creatorsVaultAuthority()==='mysql')$status['creators']=$this->creatorsVaultAdmin()->operationalStatus();}"),
("!in_array($op,['import_activate','activate','deactivate'],true)","!in_array($op,['import','activate','deactivate'],true)"),
("""                $this->creatorsVaultAdmin()->transition($op,$token,(int)$m['id'],DF_ConfigRegistry::load('search'));
                $result=$op==='deactivate'?'deactivated':'activated';""",r"""                // Match runtimeAuthorityTransition: establish the internal context only
                // after session/MFA, CSRF, release gate and password verification.
                if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
                $root=realpath(dirname(__DIR__,3))?:throw new RuntimeException('Root unavailable');
                if($this->input('confirm_vault_writers_stopped',1)!=='1')throw new RuntimeException('External writers not confirmed stopped');
                require_once dirname(__DIR__,2).'/services/PortalWriterBarrier.php';
                DF_PortalWriterBarrier::withExclusiveAdmin($root,function()use($root,$op,$token,$m):void{
                    DF_PortalWriterBarrier::assertExclusive($root);
                    $this->creatorsVaultAdmin()->transition($op,$token,(int)$m['id'],DF_ConfigRegistry::load('search'));
                });
                $result=match($op){'deactivate'=>'deactivated','import'=>'imported',default=>'activated'};"""),
("$m['version']==='3.7.14'&&$m['channel']==='stable'","$m['version']==='3.7.15'&&$m['channel']==='stable'"),
])
renderer='app/modules/admin/AdminSettingsRenderer.php'
edit(renderer,[
("['import_activate','activate','deactivate']","['import','activate','deactivate']"),
("'import_activate'=>'Importa e attiva MySQL'","'import'=>'Importa cifrato (autorità file)'"),
("'activated'=>'Vault MySQL attivato.',","'imported'=>'Importazione cifrata confermata. Autorità file invariata; ripeti la verifica prima di attivare.','activated'=>'Vault MySQL attivato.',"),
("""$e($confirm).'</label><label class="form-label mt-2">Password""","""$e($confirm).'</label><label class="form-check mt-2"><input type="checkbox" class="form-check-input" name="confirm_vault_writers_stopped" value="1" required> Confermo writer esterni arrestati e pausa di manutenzione attiva</label><label class="form-label mt-2">Password"""),
("La verifica è in sola lettura. Il comando richiede password, MFA e conferma.","La verifica è in sola lettura. Importazione e attivazione sono due operazioni distinte. I comandi richiedono password, MFA, conferma e barriera di manutenzione."),
])
edit('admin/index.php',[
("['authority_transition','runtime_authority_transition']","['authority_transition','runtime_authority_transition','settings_creators_vault_authority']"),
])
edit('app/config/release-manifest.php',[("'version'=>'3.7.14'","'version'=>'3.7.15'")])
after=inv()
assert set(before)==set(after)
assert {p for p in before if before[p]!=after[p]}==changed and len(changed)==7
(root.parent/'v3715-candidate-root.json').write_text(json.dumps(after,sort_keys=True,indent=2)+'\n')
(root.parent/'v3715-assembly.json').write_text(json.dumps({'baseline_sha256':digest(before),'candidate_sha256':digest(after),'modified':sorted(changed),'added':[],'removed':[],'production_deployed':False,'release_certified':False},indent=2)+'\n')
print('PASS exact v3.7.14 baseline; seven-file Vault hardening candidate, no DDL')
