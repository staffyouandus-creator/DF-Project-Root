#!/usr/bin/env python3
"""Lab-only Admin binding for the v3.7.14 public-page cache transition."""
import hashlib,json,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3714_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve(strict=True)
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve(strict=True)
repo=pathlib.Path(__file__).resolve().parents[2]
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise RuntimeError('Unexpected disposable ROOT')
def digest(rows):
    return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
def inv():
    rows={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():rows[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return rows
before=inv()
report=json.loads((root.parent/'v3714-public-page-overlay.json').read_text())
baseline=json.loads((root.parent/'v3713-candidate-root.json').read_text())
assert len(before)==1523 and digest(before)==report['candidate_sha256']
assert len(baseline)==1522 and digest(baseline)=='93665f2e3e7f3be681c08991141055c458353b0924a696aa7c0c351f6221d0b6'
assert {p for p in baseline if before.get(p)!=baseline[p]}=={'app/services/DiscoveryPersistence.php','app/modules/search-engine/services/PublicPagePriceFallback.php'}
assert set(before)-set(baseline)=={'app/services/SqlPublicPageCache.php'}
def swap(s,old,new,label):
    if s.count(old)!=1:raise RuntimeError('Unexpected anchor: '+label)
    return s.replace(old,new,1)
controller='app/modules/admin/AdminController.php'
screen='app/modules/admin/AdminScreen.php'
s=(root/controller).read_text(encoding='utf-8')
s=swap(s,"            $coordinator=new DF_RuntimeImportCoordinator($this->pdo,$root,$auth,static fn()=>false,hash_hkdf('sha256',$key,32,'DealFinder Runtime Admin Approval v1'));",r'''            $publicOp=$this->input('runtime_operation',32);
            if(in_array($publicOp,['public-page-activate','public-page-quiesce','public-page-confirm-rollback','public-page-verify-rollback'],true)){
                // Reuse the existing authenticated transition entry and lock order.
                // No new public endpoint, bypass or authority flag.
                $this->publicPageCacheTransition($root,$actor,$gate,$key,$publicOp,(int)$m['id']);
                return;
            }
            $coordinator=new DF_RuntimeImportCoordinator($this->pdo,$root,$auth,static fn()=>false,hash_hkdf('sha256',$key,32,'DealFinder Runtime Admin Approval v1'));''','existing protected controller entry')
s=swap(s,'    private function settingsCandidateMember():?array {',r'''    private function publicPageCacheTransition(string $root,Closure $actor,Closure $gate,string $key,string $publicOp,int $id):void {
        $phase=$this->input('runtime_phase',8);
        if(!in_array($phase,['preview','execute'],true)||!DF_AdminSecurity::csrfValid($_POST['csrf']??null)||$actor()!==$id||!$gate())throw new InvalidArgumentException();
        if($publicOp==='public-page-verify-rollback'&&$phase!=='preview')throw new InvalidArgumentException();
        $approval=$phase==='execute'?$this->input('runtime_approval',64):null;
        $password=$this->input('runtime_password',256);
        $this->auth->reconfirmOwnPassword($password);
        if($actor()!==$id||!$gate())throw new RuntimeException('Cache transition denied');
        require_once dirname(__DIR__,2).'/services/DiscoveryPersistence.php';
        require_once dirname(__DIR__,2).'/services/SqlPublicPageCache.php';
        require_once dirname(__DIR__,2).'/services/PublicPageCacheDrain.php';
        require_once dirname(__DIR__,2).'/services/PublicPageCacheTransition.php';
        $op=substr($publicOp,12);
        $connect=static fn()=>DF_PortalRuntimeConnection::open();
        $discovery=new DF_DiscoveryPersistence($root,$connect,static fn()=>false);
        // Discovery observation uses its own nonpersistent connection; the
        // transition and its audit use a separate connection to the same DB.
        $tx=new DF_PublicPageCacheTransition($root,$connect(),fn(int $candidate):bool=>$candidate===$id&&$actor()===$id&&$gate(),fn():string=>$discovery->observe(),static fn():int=>time(),hash_hkdf('sha256',$key,32,'DealFinder Public Page Cache Approval v1'));
        try{
            $result=DF_PortalWriterBarrier::withExclusiveAdmin($root,fn():array=>$phase==='preview'?$tx->preview($id,$op):$tx->execute($id,$op,$approval));
            $result=['status'=>$phase==='preview'?'preview':'confirmed','operation'=>$publicOp]+array_intersect_key($result,array_flip(['revision','mode','not_before','legacy','approval','version_rollback_ready']));
        }catch(Throwable $e){
            // A failed commit/readback is not proof of no mutation.
            $result=['status'=>$phase==='preview'?'preview-unavailable':'outcome-unconfirmed','operation'=>$publicOp];
        }
        $_SESSION['df_runtime_transition_result']=['actor'=>$id,'result'=>$result];
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&runtime_maintenance=1&public_page_cache=1',true,303);
    }
    private function settingsCandidateMember():?array {''','dedicated transition handler')
s=swap(s,'                    DF_AdminScreen::runtimeMaintenance($m,self::runtimeReleaseReady(),$result);return;',r'''                    if(($_GET['public_page_cache']??null)==='1'){
                        DF_AdminScreen::publicPageCacheMaintenance($m,self::runtimeReleaseReady(),$result);return;
                    }
                    DF_AdminScreen::runtimeMaintenance($m,self::runtimeReleaseReady(),$result);return;''','protected maintenance view')
v=(root/screen).read_text(encoding='utf-8')
anchor="        if(!$ready)$body.='<p class=\"alert alert-secondary\">Operazioni sospese: rilascio non ancora certificato.</p>';"
v=swap(v,anchor,anchor+r'''
        if($ready)$body.='<p><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1&amp;public_page_cache=1">Cache fallback commerciale MySQL</a></p>';''','maintenance navigation')
v=swap(v,'    public static function apiCache(array $m,array $r): void {',r'''    public static function publicPageCacheMaintenance(array $m,bool $ready,array $result):void {
        $ops=['public-page-activate'=>'Attiva cache SQL','public-page-quiesce'=>'Sospendi il solo fallback per rollback','public-page-confirm-rollback'=>'Conferma idoneità rollback','public-page-verify-rollback'=>'Verifica attuale idoneità (sola lettura)'];
        $modes=['unprovisioned'=>'Non attivata','mysql'=>'MySQL','quiescing'=>'In attesa di scadenza','legacy_rollback_ready'=>'Rollback sorgenti idoneo'];
        $body='<section class="card"><div class="card-header"><h2 class="card-title">Cache fallback commerciale MySQL</h2></div><div class="card-body"><div class="df-cache-operation-grid"><div class="df-cache-operation-data"><p>Non attiva il provider commerciale. Le operazioni richiedono la pausa di manutenzione e l’arresto dei writer esterni. Nessun file viene cancellato.</p><p>Prima di ripristinare la versione precedente, sospendi il fallback, attendi la scadenza completa e conferma l’idoneità. Non rimuovere la pausa durante il ripristino dei sorgenti.</p>';
        $op=$result['operation']??null;
        $status=$result['status']??null;
        $valid=is_string($op)&&isset($ops[$op]);
        if(!$ready)$body.='<p class="alert alert-secondary">Operazioni sospese: rilascio non certificato.</p>';
        if($valid&&in_array($status,['preview','confirmed'],true)){
            $body.='<p><strong>'.self::e($status==='preview'?'Anteprima confermata':'Transizione confermata').'</strong> · '.self::e($ops[$op]).'</p>';
            if(isset($modes[$result['mode']??'']))$body.='<p>Autorità: '.self::e($modes[$result['mode']]).' · Revisione: '.(int)($result['revision']??0).'</p>';
            if($op==='public-page-verify-rollback'&&($result['version_rollback_ready']??null)===true)$body.='<p class="alert alert-secondary">Idoneità verificata in sola lettura. Mantieni la pausa e arrestati i writer esterni durante il ripristino.</p>';
            if(is_int($result['not_before']??null))$body.='<p>Non prima di: '.self::e(gmdate('Y-m-d H:i:s',$result['not_before'])).' UTC</p>';
            if(is_array($result['legacy']??null))$body.='<p>File legacy: '.(int)($result['legacy']['files']??0).' · Ancora validi: '.(int)($result['legacy']['fresh']??0).'</p>';
        }elseif($valid&&in_array($status,['preview-unavailable','outcome-unconfirmed'],true)){
            $body.='<p class="alert alert-warning">Operazione non confermata. Verifica autorità, pausa, autorizzazione e scadenze prima di riprovare.</p>';
        }
        $body.='</div><div class="df-cache-operation-actions">';
        if($ready){
            $fields='<input type="hidden" name="runtime_phase" value="preview"><label class="form-label" for="df-public-page-op">Operazione</label><select class="form-select mb-3" id="df-public-page-op" name="runtime_operation">';
            foreach($ops as $value=>$label)$fields.='<option value="'.self::e($value).'">'.self::e($label).'</option>';
            $fields.='</select><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="runtime_external_stopped" value="1" required> Writer esterni arrestati</label>'.self::field('runtime_password','Password amministrativa','password','current-password',256);
            $body.=self::form('runtime_authority_transition',$fields,'Verifica anteprima');
            if($valid&&$status==='preview'&&is_string($result['approval']??null)&&preg_match('/^[a-f0-9]{64}$/D',$result['approval'])){
                $fields='<input type="hidden" name="runtime_phase" value="execute"><input type="hidden" name="runtime_operation" value="'.self::e($op).'"><input type="hidden" name="runtime_approval" value="'.self::e($result['approval']).'"><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="runtime_external_stopped" value="1" required> Confermo writer esterni arrestati</label>'.self::field('runtime_password','Conferma password','password','current-password',256);
                $body.=self::form('runtime_authority_transition',$fields,'Conferma transizione');
            }
        }
        $body.='</div></div><p class="mt-3"><a class="btn btn-outline-secondary" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Torna alla manutenzione runtime</a></p></div></section>';
        self::shell('API & Cache Dashboard',$body,$m,'api-cache');
    }
    public static function apiCache(array $m,array $r): void {''','new protected Admin view')
updates={controller:s.encode(),screen:v.encode()}
for name in ['PublicPageCacheDrain','PublicPageCacheTransition']:
    rel='app/services/'+name+'.php'
    if (root/rel).exists():raise RuntimeError('Unexpected service')
    updates[rel]=(repo/'engine/src/Database'/f'{name}.php').read_bytes()
for p,b in updates.items():
    (root/p).write_bytes(b)
    subprocess.run(['php','-l',str(root/p)],check=True)
after=inv()
assert {p for p in before if before[p]!=after.get(p)}=={controller,screen}
assert set(after)-set(before)=={'app/services/PublicPageCacheDrain.php','app/services/PublicPageCacheTransition.php'} and not set(before)-set(after)
(root.parent/'v3714-public-page-admin-overlay.json').write_text(json.dumps({'baseline_sha256':digest(before),'candidate_sha256':digest(after),'modified':[controller,screen],'added':['app/services/PublicPageCacheDrain.php','app/services/PublicPageCacheTransition.php'],'production_deployed':False,'release_certified':False},indent=2)+'\n')
print('PASS protected cache Admin overlay: existing route, two modified files, two new services')
