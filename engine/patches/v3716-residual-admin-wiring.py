#!/usr/bin/env python3
"""Protected residual maintenance overlay on exact delivered 3.7.15 ROOT."""
import hashlib,json,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3716_DISPOSABLE')!='YES':raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
repo=pathlib.Path(__file__).resolve().parents[2]
assert root.is_relative_to(temp) and root.name=='df-runtime-wiring-candidate'
def inv():
    result={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():result[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return result
def digest(r):return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(r.items())).encode()).hexdigest()
before=inv()
assert len(before)==1525 and digest(before)=='c79d557d35cecf10b0216346d2131c021c62aed75a37a0121a1cf69a7bc2c3da'
def swap(s,a,b):
    if s.count(a)!=1:raise RuntimeError('Unexpected source anchor')
    return s.replace(a,b,1)
controller='app/modules/admin/AdminController.php'
screen='app/modules/admin/AdminScreen.php'
s=(root/controller).read_text(encoding='utf-8')
s=swap(s,"            $publicOp=$this->input('runtime_operation',32);",r"""            $publicOp=$this->input('runtime_operation',32);
            if(in_array($publicOp,['inspect-legacy-state','retire-expired-cache'],true)){
                $this->legacyResidualMaintenance($root,$actor,$gate,$key,$publicOp,(int)$m['id']);
                return;
            }""")
s=swap(s,'    private function publicPageCacheTransition(',r"""    private function legacyResidualMaintenance(string $root,Closure $actor,Closure $gate,string $key,string $op,int $id):void {
        $phase=$this->input('runtime_phase',8);
        if(!in_array($phase,['preview','execute'],true)||($op==='inspect-legacy-state'&&$phase!=='preview')||!DF_AdminSecurity::csrfValid($_POST['csrf']??null)||$actor()!==$id||!$gate())throw new InvalidArgumentException();
        $this->auth->reconfirmOwnPassword($this->input('runtime_password',256));
        if($actor()!==$id||!$gate())throw new RuntimeException('Residual maintenance denied');
        $pending=$_SESSION['df_legacy_retirement_pending']??null;
        unset($_SESSION['df_legacy_retirement_pending']);
        $approval=null;$until=0;
        if($phase==='execute'){
            if($this->input('runtime_backup_confirmed',1)!=='1'||!is_array($pending)||($pending['actor']??null)!==$id||!is_int($pending['until']??null)||$pending['until']<time()||!is_string($pending['approval']??null))throw new InvalidArgumentException();
            $approval=$this->input('runtime_approval',64);$until=$pending['until'];
            if(!hash_equals($pending['approval'],$approval))throw new InvalidArgumentException();
        }
        try{
            $result=DF_PortalWriterBarrier::withExclusiveAdmin($root,function()use($root,$actor,$gate,$key,$op,$id,$phase,$approval,$until):array{
                $pdo=DF_PortalRuntimeConnection::open();
                $auth=fn(int $candidate):bool=>$candidate===$id&&$actor()===$id&&$gate();
                if($op==='inspect-legacy-state'){
                    require_once dirname(__DIR__,2).'/services/LegacyStateReconciliation.php';
                    return (new DF_LegacyStateReconciliation($root,$pdo,$auth))->observe($id);
                }
                require_once dirname(__DIR__,2).'/services/ExpiredLegacyCacheRetirement.php';
                $tx=new DF_ExpiredLegacyCacheRetirement($root,$pdo,$auth,hash_hkdf('sha256',$key,32,'DealFinder Expired Cache Retirement Approval v1'));
                if($phase==='preview')return $tx->preview($id);
                // Durable intent precedes all file mutations. A missing outcome
                // is an unconfirmed operation, never permission to replay.
                $audit=static function(string $event,array $details)use($pdo,$id):void{
                    $q=$pdo->prepare('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)');
                    if(!$q->execute([$id,time(),$event,json_encode($details,JSON_THROW_ON_ERROR)])||$q->rowCount()!==1)throw new RuntimeException('Retirement audit unavailable');
                    $q->closeCursor();
                };
                if(!$auth($id))throw new RuntimeException('Retirement denied');
                $operationId=bin2hex(random_bytes(16));
                $audit('runtime.cache.retire.intent',['operation_id'=>$operationId]);
                try{$r=$tx->execute($id,$until,$approval);}
                catch(Throwable){$r=['status'=>'outcome-unconfirmed','requires_fresh_observation'=>true];}
                $audit('runtime.cache.retire.outcome',['operation_id'=>$operationId]+$r);
                return $r;
            });
            if($op==='retire-expired-cache'&&$phase==='preview'&&is_string($result['approval']??null)&&is_int($result['valid_until']??null)){
                $_SESSION['df_legacy_retirement_pending']=['actor'=>$id,'until'=>$result['valid_until'],'approval'=>$result['approval']];
            }
        }catch(Throwable){$result=['status'=>$phase==='preview'?'preview-unavailable':'outcome-unconfirmed'];}
        $_SESSION['df_runtime_transition_result']=['actor'=>$id,'result'=>['operation'=>$op]+$result];
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&runtime_maintenance=1&legacy_residuals=1',true,303);
    }
    private function publicPageCacheTransition(""")
s=swap(s,"                    if(($_GET['public_page_cache']??null)==='1'){",r"""                    if(($_GET['legacy_residuals']??null)==='1'){
                        DF_AdminScreen::legacyResidualMaintenance($m,self::runtimeReleaseReady(),$result);return;
                    }
                    if(($_GET['public_page_cache']??null)==='1'){""")
s=swap(s,"$m['version']==='3.7.15'&&$m['channel']==='stable'","$m['version']==='3.7.16'&&$m['channel']==='stable'")
v=(root/screen).read_text(encoding='utf-8')
anchor="        if($ready)$body.='<p><a class=\"btn btn-outline-primary btn-sm\" href=\"/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1&amp;public_page_cache=1\">Cache fallback commerciale MySQL</a></p>';"
v=swap(v,anchor,anchor+r"""
        if($ready)$body.='<p><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1&amp;legacy_residuals=1">Residui legacy e pulizia controllata</a></p>';""")
v=swap(v,'    public static function publicPageCacheMaintenance(',r"""    public static function legacyResidualMaintenance(array $m,bool $ready,array $result):void {
        $body='<section class="card"><div class="card-header"><h2 class="card-title">Residui legacy e pulizia controllata</h2></div><div class="card-body"><div class="df-cache-operation-grid"><div class="df-cache-operation-data"><p>Richiede pausa attiva e writer esterni arrestati. Nessun lock, token, marker, stato o registry viene cancellato. La pulizia riguarda soltanto cache ordinaria scaduta da almeno 24 ore con record SQL assente.</p>';
        $op=$result['operation']??null;$status=$result['status']??null;
        if($op==='inspect-legacy-state'&&$status==='observed'){
            $body.='<p><strong>'.(!empty($result['complete'])?'Riconciliazione stati completata':'Riconciliazione incompleta').'</strong> · File: '.(int)($result['files']??0).' · Revisione: '.(int)($result['revision']??0).'</p><div class="table-responsive"><table class="table table-vcenter"><thead><tr><th>File di stato</th><th>Tipo</th><th>Esito</th><th>Byte</th></tr></thead><tbody>';
            $labels=['equal'=>'SQL identico','different_sql_authoritative'=>'Differente, SQL autorevole','missing_sql'=>'Record SQL assente','unconfirmed'=>'Non verificato'];
            foreach($result['rows']??[] as $name=>$r)$body.='<tr><th>'.self::e($name).'</th><td>'.self::e($r['kind']).'</td><td>'.self::e($labels[$r['status']]??'Non verificato').'</td><td>'.(int)$r['bytes'].'</td></tr>';
            $body.='</tbody></table></div><p>Nessuna cancellazione eseguita o autorizzata.</p>';
        }elseif($op==='retire-expired-cache'&&$status==='preview'){
            $body.='<p><strong>Anteprima pulizia verificata</strong> · Ammissibili: '.(int)$result['eligible'].' · Lotto: '.(int)$result['batch_files'].' · Byte: '.(int)$result['batch_bytes'].' · Conservati: '.(int)$result['retained'].' · Protetti: '.(int)$result['protected'].'</p><p>Nessun file ancora cancellato. Conferma valida per cinque minuti.</p>';
        }elseif($op==='retire-expired-cache'&&$status==='confirmed'){
            $body.='<p><strong>Pulizia confermata</strong> · File rimossi: '.(int)$result['removed'].' · Byte: '.(int)$result['bytes'].'</p><p>Ripeti una nuova anteprima per eventuali residui.</p>';
        }elseif(in_array($status,['partial_or_unconfirmed','preview-unavailable','outcome-unconfirmed'],true)){
            $body.='<p class="alert alert-warning">Operazione non confermata o parziale. Ripeti la verifica; nessuna ripetizione automatica.</p>';
        }
        $body.='</div><div class="df-cache-operation-actions">';
        if($ready){
            $fields='<input type="hidden" name="runtime_phase" value="preview"><label class="form-label">Operazione</label><select class="form-select mb-3" name="runtime_operation"><option value="inspect-legacy-state">Riconcilia stati e registry (sola lettura)</option><option value="retire-expired-cache">Anteprima pulizia cache scadute</option></select><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="runtime_external_stopped" value="1" required> Writer esterni arrestati e pausa attiva</label>'.self::field('runtime_password','Password amministrativa','password','current-password',256);
            $body.=self::form('runtime_authority_transition',$fields,'Verifica anteprima');
            if($op==='retire-expired-cache'&&$status==='preview'&&is_string($result['approval']??null)&&preg_match('/^[a-f0-9]{64}$/D',$result['approval'])&&($result['valid_until']??0)>=time()){
                $fields='<input type="hidden" name="runtime_phase" value="execute"><input type="hidden" name="runtime_operation" value="retire-expired-cache"><input type="hidden" name="runtime_approval" value="'.self::e($result['approval']).'"><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="runtime_external_stopped" value="1" required> Writer esterni arrestati e pausa attiva</label><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="runtime_backup_confirmed" value="1" required> Confermo backup e cancellazione del solo lotto di cache scadute</label>'.self::field('runtime_password','Conferma password','password','current-password',256);
                $body.=self::form('runtime_authority_transition',$fields,'Conferma pulizia cache scadute');
            }
        }
        $body.='</div></div><p class="mt-3"><a class="btn btn-outline-secondary" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Torna alla manutenzione runtime</a></p></div></section>';
        self::shell('API & Cache Dashboard',$body,$m,'api-cache');
    }
    public static function publicPageCacheMaintenance(""")
manifest='app/config/release-manifest.php'
m=swap((root/manifest).read_text(encoding='utf-8'),"'version'=>'3.7.15'","'version'=>'3.7.16'")
updates={controller:s.encode(),screen:v.encode(),manifest:m.encode()}
for name in ['ExpiredLegacyCacheRetirement','LegacyStateReconciliation']:
    rel='app/services/'+name+'.php'
    assert not (root/rel).exists()
    updates[rel]=(repo/'engine/src/Database'/f'{name}.php').read_bytes()
for p,b in updates.items():
    (root/p).write_bytes(b)
    subprocess.run(['php','-l',str(root/p)],check=True)
after=inv()
assert {p for p in before if before[p]!=after.get(p)}=={controller,screen,manifest}
assert set(after)-set(before)=={'app/services/ExpiredLegacyCacheRetirement.php','app/services/LegacyStateReconciliation.php'} and not set(before)-set(after)
(root.parent/'v3716-candidate-root.json').write_text(json.dumps(after,sort_keys=True,indent=2)+'\n')
(root.parent/'v3716-admin-overlay.json').write_text(json.dumps({'baseline_sha256':digest(before),'candidate_sha256':digest(after),'modified':[controller,screen,manifest],'added':['app/services/ExpiredLegacyCacheRetirement.php','app/services/LegacyStateReconciliation.php'],'production_deployed':False,'release_certified':False},indent=2)+'\n')
print('PASS exact residual maintenance Admin overlay; no DDL')
