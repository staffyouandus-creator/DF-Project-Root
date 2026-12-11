#!/usr/bin/env python3
"""Admin-only v3.7.12 source integration, starting with exact production recovery ROOT."""
import hashlib,pathlib,re,shutil,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
repo=pathlib.Path(__file__).resolve().parents[2]
if root.name!='df-runtime-wiring-candidate':raise SystemExit('Disposable assembled ROOT required')
expected={
'app/config/release-manifest.php':'69aba703063d4d818080af8e1c85a9dfd63b14ef96c1761b9af1eb9fcea05a77',
'app/services/RuntimeSetupActions.php':'4afa2a0977c38588532bc478c245093c1239b79eb71a0b5ac39caccc4948c819',
'app/services/RuntimeAdminActions.php':'e12c7aa329ce3e8c1930ff29ef77ef6d43f91b22e35b5d2e0d754669d450e789',
'app/modules/admin/AdminController.php':'2c65b9b25ae299bef5242ffe681da03d26b49fc3b0f526845437ee3aa365c204',
'app/modules/admin/AdminScreen.php':'4240c9df950622d3b81b0e1200b6bdf4601163e29ef35fb0b5f0d4d55a11db47',
'app/modules/admin/AdminCockpitRenderer.php':'8b081d5efede0d59a2f03ada1dd5c861f3bc33194d62c02fb1ea32e563e82d14',
'app/modules/admin/AdminSettingsRenderer.php':'fc79a024f4c871db2d5098088939d74b4ce496796777f0e59615f8e750bddd4e',
'admin/assets/ui/admin-compact-v37080.js':'621ae3a24ff5507883f0d6d07eef2b24dca548345f3acc039b4f07709c39f6f0'}
src={}
for p,h in expected.items():
 f=root/p
 if f.is_symlink() or f.resolve()!=f or hashlib.sha256(f.read_bytes()).hexdigest()!=h:raise ValueError('Source mismatch: '+p)
 src[p]=f.read_bytes().decode('utf-8')
def rep(p,a,b):
 if src[p].count(a)!=1:raise ValueError('Anchor mismatch: '+p)
 src[p]=src[p].replace(a,b)
p='app/modules/admin/AdminController.php'
rep(p,"                if(($_GET['runtime_maintenance']??null)==='1'){",'''                if(($_GET['filesystem_inventory']??null)==='1'){
                    if(!$this->cacheStateMember()){http_response_code(403);DF_AdminScreen::message('Accesso negato','Richiede amministratore e MFA recente.');return;}
                    require_once dirname(__DIR__,2).'/services/FilesystemInventory.php';
                    try{$inventory=DF_FilesystemInventory::scan(realpath(dirname(__DIR__,3))?:throw new RuntimeException());}
                    catch(Throwable $e){$inventory=['complete'=>false,'files'=>0,'bytes'=>0,'categories'=>[]];}
                    DF_AdminScreen::filesystemInventory($m,$inventory);return;
                }
                if(($_GET['runtime_maintenance']??null)==='1'){''')
p='app/modules/admin/AdminScreen.php'
rep(p,'admin-compact-v37080.js?v=375','admin-compact-v37080.js?v=3712')
rep(p,'    public static function apiCache(array $m,array $r): void {','''    public static function filesystemInventory(array $m,array $r):void {
        $body='<section class="card mb-3"><div class="card-header"><h2 class="card-title">Manutenzione filesystem</h2></div><div class="card-body"><div class="df-cache-operation-grid"><div class="df-cache-operation-data"><p>Inventario di sola lettura. Nessuna autorizzazione alla cancellazione.</p><p>'.(!empty($r['complete'])?'Rilevazione completata':'Rilevazione incompleta: nessuna conclusione sulla pulizia').'</p><p>File regolari: '.(int)$r['files'].' · Byte: '.(int)$r['bytes'].'</p><div class="table-responsive"><table class="table table-vcenter"><thead><tr><th>Tipo</th><th>Elementi</th><th>Byte</th></tr></thead><tbody>';
        foreach(['ordinary_legacy_cache'=>'Cache API legacy (da riconciliare)','legacy_runtime_state'=>'Stati runtime legacy (da riconciliare)','legacy_discovery_state'=>'Registry legacy (da riconciliare)','token_files_protected'=>'Token locali protetti','coordination_protected'=>'Lock, retry, gate e marker protetti','other_protected'=>'Altri file conservati','unsafe_entries'=>'Identità non sicure / directory'] as $k=>$label){
            $row=$r['categories'][$k]??null;
            if(is_array($row))$body.='<tr><th>'.self::e($label).'</th><td>'.(int)$row['files'].'</td><td>'.(int)$row['bytes'].'</td></tr>';
        }
        $body.='</tbody></table></div></div><div class="df-cache-operation-actions"><a class="btn btn-outline-primary" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Aggiorna inventario</a><p class="small text-secondary mt-2">La classificazione non dimostra equivalenza SQL. Nessuna pulizia automatica attiva.</p></div></div><a class="btn btn-outline-secondary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real">Torna al dashboard</a></div></section>';
        self::shell('API & Cache Dashboard',$body,$m,'api-cache');
    }
    public static function apiCache(array $m,array $r): void {''')
rep(p,'Autorità runtime MySQL</a></div></div>','Autorità runtime MySQL</a> <a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div></div>')
p='app/modules/admin/AdminCockpitRenderer.php'
s=src[p];start=s.index('        $body.=\'<section class="card df-cockpit-card is-panel"><div class="card-body"><div class="df-cockpit-head"><h2>Versione DealFinder</h2>')
end=s.index("        $body.='</div></div>';",start)
src[p]=s[:start]+s[end:]
p='admin/assets/ui/admin-compact-v37080.js'
rep(p,"  main.classList.add('df80-compact','df81-workspace');","  main.classList.add('df80-compact','df81-workspace');\n  // Dashboard is a single cockpit, not a tabbed workspace.\n  if(section==='dashboard')return;")
p='app/modules/admin/AdminSettingsRenderer.php'
rep(p,"        if($section==='settings'&&isset($operational['_sql_settings_migration']))","        if($section==='settings')$body.=$this->operationalSettings($operational,$kinds,$section);\n        if($section==='settings'&&isset($operational['_sql_settings_migration']))")
rep(p,"        }else $body.=$this->operationalSettings($operational,$kinds,$section);","        }elseif($section!=='settings')$body.=$this->operationalSettings($operational,$kinds,$section);")
p='app/services/RuntimeSetupActions.php'
rep(p,"'purge-legacy-tokens'];","'purge-legacy-tokens','inspect-legacy-cache'];")
rep(p,"        if($op==='preflight-runtime')return",'''        if($op==='inspect-legacy-cache'){
            require_once __DIR__.'/LegacyCacheReconciliation.php';
            $a=new DF_RuntimeAuthority($this->root,$this->connect,static fn()=>false);
            $observation=new DF_LegacyCacheReconciliation($this->root,$this->pdo(),$a);
            try{$r=$observation->observe();}
            catch(Throwable $e){return ['status'=>'preview-unavailable','operation'=>$op,'diagnostic'=>'reconciliation_unconfirmed'];}
            $this->guard($actor,$gate);
            return ['status'=>'preview','operation'=>$op,'revision'=>$r['revision'],'reconciliation'=>$r['counts'],'expired_local'=>$r['expired_local'],'deletion_authorized'=>false];
        }
        if($op==='preflight-runtime')return''')
rep(p,"    public function execute(string $op,int $actor,string $approval,Closure $gate):array{","    public function execute(string $op,int $actor,string $approval,Closure $gate):array{\n        if($op==='inspect-legacy-cache')throw new LogicException('Read-only operation');")
p='app/services/RuntimeAdminActions.php'
rep(p,"        try{\n            $actor=($this->currentAdmin)();","        $barrierAttempted=false;\n        try{\n            $actor=($this->currentAdmin)();")
rep(p,"            return $http?DF_PortalWriterBarrier::withExclusiveAdmin($this->root,$work):DF_PortalWriterBarrier::withExclusive($this->root,$work);","            $barrierAttempted=true;\n            return $http?DF_PortalWriterBarrier::withExclusiveAdmin($this->root,$work):DF_PortalWriterBarrier::withExclusive($this->root,$work);")
rep(p,"        // The real ROOT has a distinct authenticated HTTP exclusive entry point.","        if($op==='inspect-legacy-cache'&&$phase!=='preview')return self::denied();\n        // The real ROOT has a distinct authenticated HTTP exclusive entry point.")
rep(p,"            return ['status'=>$phase==='preview'?'preview-unavailable':'outcome-unconfirmed','operation'=>$op,'requires_fresh_observation'=>true];",'''            if($op==='inspect-legacy-cache'){
                $diagnostic=$barrierAttempted?'reconciliation_unconfirmed':'authorization_unconfirmed';
                try{if($barrierAttempted){$state=DF_PortalWriterBarrier::status($this->root);$diagnostic=match($state){'open','open_unverified'=>'pause_required','draining'=>'writers_draining','unavailable'=>'barrier_unavailable',default=>'reconciliation_unconfirmed'};}}catch(Throwable $ignored){}
                return ['status'=>'preview-unavailable','operation'=>$op,'diagnostic'=>$diagnostic,'requires_fresh_observation'=>true];
            }
            return ['status'=>$phase==='preview'?'preview-unavailable':'outcome-unconfirmed','operation'=>$op,'requires_fresh_observation'=>true];''')
p='app/modules/admin/AdminScreen.php'
rep(p,"'preflight-runtime'=>'Verifica preparazione SQL',","'preflight-runtime'=>'Verifica preparazione SQL','inspect-legacy-cache'=>'Riconcilia cache legacy (sola lettura)',")
rep(p,"        if(!$ready)$body.='<p class=\"alert alert-secondary\">Operazioni sospese: rilascio non ancora certificato.</p>';","""        if(!$ready)$body.='<p class="alert alert-secondary">Operazioni sospese: rilascio non ancora certificato.</p>';
        if(($result['operation']??null)==='inspect-legacy-cache'){
            $messages=['authorization_unconfirmed'=>'Autorizzazione non confermata: verifica sessione e credenziali senza ripetere tentativi inutili.','pause_required'=>'Attiva la pausa di manutenzione prima della riconciliazione.','writers_draining'=>'La barriera segnala writer ancora in corso.','barrier_unavailable'=>'Barriera di manutenzione non disponibile.','reconciliation_unconfirmed'=>'Riconciliazione non confermata: verificare autorità SQL, integrità e limiti di ispezione.'];
            if(isset($messages[$result['diagnostic']??'']))$body.='<p class="alert alert-warning">'.self::e($messages[$result['diagnostic']]).'</p>';
            if(($result['status']??null)==='preview'&&($result['deletion_authorized']??null)===false&&is_array($result['reconciliation']??null)){
                $body.='<p><strong>Riconciliazione di sola lettura</strong> &mdash; nessuna cancellazione eseguita o autorizzata.</p><div class="table-responsive"><table class="table table-vcenter"><thead><tr><th>Classificazione</th><th>File</th><th>Byte osservati</th></tr></thead><tbody>';
                foreach(['equal'=>'SQL identico','newer_sql'=>'SQL più recente','missing_sql'=>'Record SQL assente','conflict'=>'Divergenza','recent'=>'File recenti','invalid_local'=>'File non validi','protected'=>'Esclusi e protetti'] as $k=>$label){
                    $r=$result['reconciliation'][$k]??null;
                    if(is_array($r)&&is_int($r['files']??null)&&is_int($r['bytes']??null))$body.='<tr><th>'.self::e($label).'</th><td>'.(int)$r['files'].'</td><td>'.(int)$r['bytes'].'</td></tr>';
                }
                $body.='</tbody></table></div><p>File locali scaduti osservati: '.(int)($result['expired_local']??0).'. Le dimensioni dei file esclusi non vengono rilevate dalla riconciliazione.</p>';
            }
        }""")
rep(p,"Aggiorna inventario</a><p class=\"small text-secondary mt-2\">","Aggiorna inventario</a><p class=\"mt-2\"><a class=\"btn btn-outline-primary btn-sm\" href=\"/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1\">Riconciliazione SQL</a></p><p class=\"small text-secondary mt-2\">Per la riconciliazione usa la manutenzione protetta, con pausa e writer esterni sospesi. ")
p='app/modules/admin/AdminController.php'
rep(p,"            DF_AdminScreen::message('Accesso temporaneamente sospeso',$retry===null?'Attendi prima di riprovare.':'Attendi almeno '.$retry.' secondi prima di riprovare.');",'''            require_once __DIR__.'/AdminThrottleNotice.php';
            $notice=DF_AdminThrottleNotice::describe($_POST['action']??null,$retry,$_SESSION['df_admin_pending']??null,time(),self::maintenancePaused());
            DF_AdminScreen::throttleNotice($notice);''')
p='app/modules/admin/AdminScreen.php'
rep(p,'    public static function mfaRecoveryError(string $reason): void {','''    public static function throttleNotice(array $notice):void {
        $body='<div class="alert alert-warning" role="alert">'.self::e($notice['message']).'</div><a class="btn btn-outline-secondary" href="'.self::e($notice['return']).'">'.self::e($notice['label']).'</a>';
        self::shell($notice['title'],$body);
    }
    public static function mfaRecoveryError(string $reason): void {''')
# Release identity only. Existing authenticated authority gates remain unchanged.
p='app/config/release-manifest.php'
rep(p,"'version'=>'3.7.11'","'version'=>'3.7.12'")
p='app/modules/admin/AdminController.php'
rep(p,"$m['version']==='3.7.11'&&$m['channel']==='stable'","$m['version']==='3.7.12'&&$m['channel']==='stable'")
for p,s in src.items():
 f=root/p;f.write_bytes(s.encode('utf-8'))
 if p.endswith('.php'):subprocess.run(['php','-l',str(f)],check=True)
 else:subprocess.run(['node','--check',str(f)],check=True)
dest=root/'app/services/FilesystemInventory.php'
if dest.exists():raise ValueError('Unexpected inventory service')
shutil.copyfile(repo/'engine/src/Database/FilesystemInventory.php',dest)
subprocess.run(['php','-l',str(dest)],check=True)
dest=root/'app/services/LegacyCacheReconciliation.php'
if dest.exists():raise ValueError('Unexpected reconciliation service')
shutil.copyfile(repo/'engine/src/Database/LegacyCacheReconciliation.php',dest)
subprocess.run(['php','-l',str(dest)],check=True)
dest=root/'app/modules/admin/AdminThrottleNotice.php'
if dest.exists():raise ValueError('Unexpected notice service')
shutil.copyfile(repo/'engine/src/Admin/AdminThrottleNotice.php',dest)
subprocess.run(['php','-l',str(dest)],check=True)
print('PASS inventory, Admin layout, read-only reconciliation and throttle notice overlay')
