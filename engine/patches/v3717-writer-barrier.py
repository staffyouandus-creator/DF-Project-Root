#!/usr/bin/env python3
"""Apply the cumulative v3.7.17 controlled writer-barrier release overlay."""
import os,pathlib,sys

if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3717_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise RuntimeError('Invalid disposable candidate ROOT')

def read(path):
    p=root/path
    if not p.is_file() or p.is_symlink():raise RuntimeError('Required regular source missing: '+path)
    return p.read_text(encoding='utf-8')
def write(path,content):
    (root/path).write_text(content,encoding='utf-8',newline='\n')
def replace_once(text,old,new,label):
    n=text.count(old)
    if n!=1:raise RuntimeError(f'{label}: expected one anchor, found {n}')
    return text.replace(old,new,1)

manifest=read('app/config/release-manifest.php')
if "'version'=>'3.7.16'" not in manifest or "'channel'=>'stable'" not in manifest:
    raise RuntimeError('Expected stable v3.7.16 baseline')

path='app/services/PortalWriterBarrier.php'
s=read(path)
needle='    /** Read-only observation of the cooperative barrier, no lock file creation. */\n    public static function status(string $root): string {'
insert="""    /** Read-only Admin status. Never creates or removes a marker or lock. */
    public static function adminStatus(string $root): array {
        $canonical=realpath($root);
        if($canonical===false)return ['state'=>'unavailable','marker_present'=>false,'marker_kind'=>'unavailable','barrier'=>'unavailable','can_resume'=>false,'reason'=>'root_unavailable'];
        $config=$canonical.'/app/config';
        if(!is_dir($config)||is_link($config)||!is_readable($config))return ['state'=>'unavailable','marker_present'=>false,'marker_kind'=>'unavailable','barrier'=>'unavailable','can_resume'=>false,'reason'=>'config_unavailable'];
        $marker=$config.'/'.self::MARKER;
        clearstatcache(true,$marker);
        $st=@lstat($marker);
        $present=is_array($st);
        $kind='absent';
        if($present){
            $type=((int)($st['mode']??0))&0170000;
            $kind=$type===0100000&&($st['nlink']??0)===1?'regular':($type===0120000?'symlink':'unsafe');
        }
        $barrier=self::status($canonical);
        if(in_array($kind,['symlink','unsafe'],true))$state='unsafe_marker';
        elseif($kind==='regular')$state=$barrier==='drained'?(is_writable($config)?'paused_drained':'paused_unavailable'):($barrier==='draining'?'paused_draining':'paused_unavailable');
        else $state=$barrier==='open'?'open':'open_unverified';
        $reasons=[
            'paused_drained'=>'Pausa attiva; la barriera stabile è drenata e il rilascio controllato è disponibile.',
            'paused_draining'=>'Pausa attiva; richieste cooperative ancora in corso. Attendere e aggiornare lo stato.',
            'paused_unavailable'=>'Pausa attiva; lock stabile o permessi della directory non verificabili. Rilascio bloccato.',
            'unsafe_marker'=>'Il marker non è un file regolare a collegamento singolo. Nessuna rimozione consentita.',
            'open'=>'Operatività aperta; nessun marker di pausa presente.',
            'open_unverified'=>'Marker assente, ma il lock stabile non è verificabile in sola lettura.',
            'unavailable'=>'Directory di configurazione o ROOT non disponibile.',
        ];
        return [
            'state'=>$state,
            'marker_present'=>$present,
            'marker_kind'=>$kind,
            'barrier'=>$barrier,
            'can_resume'=>$state==='paused_drained'&&$kind==='regular'&&is_writable($config),
            'reason'=>$reasons[$state]??'Stato non verificabile.',
        ];
    }
    /** Explicit Admin-only release of the maintenance marker.
     * Requires an existing regular single-link marker and the existing stable
     * barrier lock. It never removes/replaces the lock inode or any other file.
     * Authentication, CSRF, MFA, password reconfirmation and durable intent
     * audit must be completed by the Admin controller before this call. */
    public static function resumeAdmin(string $root): array {
        if(!defined('DF_INTERNAL')||DF_INTERNAL!==true)throw new RuntimeException('Internal transition context required');
        $canonical=realpath($root);
        if($canonical===false||self::$allowed!==null||self::$exclusive!==null)throw new RuntimeException('Exclusive maintenance unavailable');
        $config=$canonical.'/app/config';
        if(!is_dir($config)||is_link($config)||!is_readable($config)||!is_writable($config))throw new RuntimeException('Configuration directory unavailable');
        $marker=$config.'/'.self::MARKER;
        clearstatcache(true,$marker);
        $initial=@lstat($marker);
        if(!$initial)throw new RuntimeException('Pause marker absent');
        $type=((int)($initial['mode']??0))&0170000;
        if($type!==0100000||($initial['nlink']??0)!==1)throw new RuntimeException('Pause marker unsafe');
        $fp=self::open($canonical,false);
        if(!$fp)throw new RuntimeException('Stable barrier unavailable');
        try {
            if(!flock($fp,LOCK_EX|LOCK_NB))throw new RuntimeException('Writer barrier not drained');
            if(!self::sameLock($canonical,$fp)||!self::paused($canonical))throw new RuntimeException('Writer barrier not drained');
            clearstatcache(true,$marker);
            $current=@lstat($marker);
            if(!$current||(((int)($current['mode']??0))&0170000)!==0100000||($current['nlink']??0)!==1
                ||$current['dev']!==$initial['dev']||$current['ino']!==$initial['ino'])
                throw new RuntimeException('Pause marker changed');
            if(!@unlink($marker))throw new RuntimeException('Pause marker release failed');
            clearstatcache(true,$marker);
            if(self::paused($canonical)||!self::sameLock($canonical,$fp))throw new RuntimeException('Pause marker release unconfirmed');
            return ['status'=>'resumed'];
        } finally {
            fclose($fp);
        }
    }
"""
s=replace_once(s,needle,insert+needle,'PortalWriterBarrier insertion')
write(path,s)

path='app/modules/admin/AdminApiCacheOperational.php'
s=read(path)
s=replace_once(s,"        $root=dirname(__DIR__,2);\n","        $root=dirname(__DIR__,2);\n        require_once $root.'/services/PortalWriterBarrier.php';\n",'Admin API barrier include')
s=replace_once(s,"        $report=DF_ApiCacheSnapshotReader::snapshot($state,$root.'/cache',$provider,true,$balancer->accounting(),$aliases);\n","        $report=DF_ApiCacheSnapshotReader::snapshot($state,$root.'/cache',$provider,true,$balancer->accounting(),$aliases);\n        $report['writer_barrier']=DF_PortalWriterBarrier::adminStatus(dirname($root));\n",'Admin API barrier status')
write(path,s)

path='app/modules/admin/AdminController.php'
s=read(path)
gate_old="return $m['version']==='3.7.16'&&$m['channel']==='stable';"
gate_new="return $m['version']==='3.7.17'&&$m['channel']==='stable';"
if s.count(gate_old)==1:s=s.replace(gate_old,gate_new,1)
elif s.count(gate_new)!=1:raise RuntimeError('Admin stable release gate: unexpected source version')
old="""            if($this->input('runtime_external_stopped',1)!=='1')throw new InvalidArgumentException();
            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            require_once dirname(__DIR__,2).'/services/PortalOperationalStateMigration.php';
            require_once dirname(__DIR__,2).'/services/RuntimeAdminActions.php';
            require_once dirname(__DIR__,2).'/services/RuntimeSetupActions.php';
            require_once dirname(__DIR__,2).'/services/PortalRuntimeState.php';
            $root=realpath(dirname(__DIR__,3));if($root===false)throw new RuntimeException();
            $actor=function():int{$m=$this->cacheStateMember();return $m?(int)$m['id']:0;};
"""
new="""            if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
            $root=realpath(dirname(__DIR__,3));if($root===false)throw new RuntimeException();
            $publicOp=$this->input('runtime_operation',32);
            if($publicOp==='resume-writers'){
                $this->resumeWriterBarrier($root,(int)$m['id']);
                return;
            }
            if($this->input('runtime_external_stopped',1)!=='1')throw new InvalidArgumentException();
            require_once dirname(__DIR__,2).'/services/PortalOperationalStateMigration.php';
            require_once dirname(__DIR__,2).'/services/RuntimeAdminActions.php';
            require_once dirname(__DIR__,2).'/services/RuntimeSetupActions.php';
            require_once dirname(__DIR__,2).'/services/PortalRuntimeState.php';
            $actor=function():int{$m=$this->cacheStateMember();return $m?(int)$m['id']:0;};
"""
s=replace_once(s,old,new,'Admin transition dispatch')
s=replace_once(s,"            $publicOp=$this->input('runtime_operation',32);\n            if(in_array($publicOp,['inspect-legacy-state','retire-expired-cache'],true)){","            if(in_array($publicOp,['inspect-legacy-state','retire-expired-cache'],true)){",'Admin transition operation reuse')
needle="    private function legacyResidualMaintenance(string $root,Closure $actor,Closure $gate,string $key,string $op,int $id):void {\n"
method="""    private function resumeWriterBarrier(string $root,int $id):void {
        if($this->input('runtime_pause_release_confirmed',1)!=='1')throw new InvalidArgumentException();
        $this->auth->reconfirmOwnPassword($this->input('runtime_password',256));
        $m=$this->cacheStateMember();
        if(!$m||(int)$m['id']!==$id||!self::runtimeReleaseReady())throw new RuntimeException('Writer release denied');
        if(isset($_SESSION['df_legacy_retirement_pending']))throw new RuntimeException('Pending maintenance approval');
        require_once dirname(__DIR__,2).'/services/PortalWriterBarrier.php';
        $operationId=bin2hex(random_bytes(16));
        $audit=function(string $event,array $details)use($id):void{
            $q=$this->pdo->prepare('INSERT INTO df_users_audit_log(user_id,event_at,event_type,details_json) VALUES(?,?,?,?)');
            if(!$q->execute([$id,time(),$event,json_encode($details,JSON_THROW_ON_ERROR)])||$q->rowCount()!==1)throw new RuntimeException('Writer barrier audit unavailable');
            $q->closeCursor();
        };
        // Durable intent must exist before the marker can be removed.
        $audit('runtime.writer_barrier.resume.intent',['operation_id'=>$operationId]);
        try{
            DF_PortalWriterBarrier::resumeAdmin($root);
            $outcome=['status'=>'resumed','reason'=>''];
        }catch(Throwable $e){
            $reason=match($e->getMessage()){
                'Writer barrier not drained'=>'writers_draining',
                'Pause marker absent'=>'marker_absent',
                'Pause marker unsafe'=>'marker_unsafe',
                'Pause marker changed'=>'marker_changed',
                'Stable barrier unavailable'=>'barrier_unavailable',
                'Configuration directory unavailable'=>'config_unavailable',
                'Exclusive maintenance unavailable'=>'barrier_unavailable',
                default=>'release_failed',
            };
            $outcome=['status'=>'blocked','reason'=>$reason];
        }
        try{$audit('runtime.writer_barrier.resume.outcome',['operation_id'=>$operationId]+$outcome);}
        catch(Throwable){$outcome=['status'=>'outcome-unconfirmed','reason'=>'audit_unavailable'];}
        $_SESSION['df_runtime_transition_result']=['actor'=>$id,'result'=>['operation'=>'resume-writers']+$outcome];
        header('Location: '.DF_AdminSecurity::ENTRY.'?section=api-cache&dataset=real&runtime_maintenance=1',true,303);
    }
"""
s=replace_once(s,needle,method+needle,'Admin writer release method')
old="""                    if(($_GET['public_page_cache']??null)==='1'){
                        DF_AdminScreen::publicPageCacheMaintenance($m,self::runtimeReleaseReady(),$result);return;
                    }
                    DF_AdminScreen::runtimeMaintenance($m,self::runtimeReleaseReady(),$result);return;
"""
new="""                    if(($_GET['public_page_cache']??null)==='1'){
                        DF_AdminScreen::publicPageCacheMaintenance($m,self::runtimeReleaseReady(),$result);return;
                    }
                    require_once dirname(__DIR__,2).'/services/PortalWriterBarrier.php';
                    $barrier=DF_PortalWriterBarrier::adminStatus(realpath(dirname(__DIR__,3))?:dirname(__DIR__,3));
                    DF_AdminScreen::runtimeMaintenance($m,self::runtimeReleaseReady(),$result,$barrier);return;
"""
s=replace_once(s,old,new,'Admin runtime status wiring')
write(path,s)

path='app/modules/admin/AdminScreen.php'
s=read(path)
needle='    /** Existing API & Cache dashboard maintenance view, independent of paused readers. */\n    public static function runtimeMaintenance(array $m,bool $ready,array $result):void {\n'
helper="""    private static function writerBarrierPanel(array $barrier,bool $ready=false,bool $allowResume=false):string {
        $states=[
            'paused_drained'=>['Pausa attiva · writer drenati','success'],
            'paused_draining'=>['Pausa attiva · richieste in corso','warning'],
            'paused_unavailable'=>['Pausa attiva · barriera non verificabile','danger'],
            'unsafe_marker'=>['Marker non sicuro · rilascio bloccato','danger'],
            'open'=>['Operatività aperta','success'],
            'open_unverified'=>['Operatività non verificata','warning'],
            'unavailable'=>['Stato non disponibile','danger'],
        ];
        $state=(string)($barrier['state']??'unavailable');
        [$label,$tone]=$states[$state]??$states['unavailable'];
        $body='<section class="card mb-3"><div class="card-header"><h2 class="card-title">Stato barriera writer</h2></div><div class="card-body">';
        $body.='<p><span class="badge bg-'.self::e($tone).'">'.self::e($label).'</span></p>';
        $body.='<p class="small text-secondary">'.self::e((string)($barrier['reason']??'Stato non verificabile.')).'</p><p class="small text-secondary">La barriera copre soltanto i componenti cooperativi: cron e writer esterni non cooperativi devono restare sospesi durante la manutenzione. Il lock stabile non viene mai rimosso.</p>';
        if($allowResume&&$ready&&($barrier['can_resume']??false)===true){
            $fields='<input type="hidden" name="runtime_phase" value="execute"><input type="hidden" name="runtime_operation" value="resume-writers"><label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="runtime_pause_release_confirmed" value="1" required> Confermo che backup e verifiche sono conclusi, non ci sono writer esterni in esecuzione e autorizzo la riapertura.</label>'.self::field('runtime_password','Conferma password amministrativa','password','current-password',256);
            $body.=self::form('runtime_authority_transition',$fields,'Ripristina operatività');
        }elseif($state==='paused_draining'){
            $body.='<p class="alert alert-warning mb-0">Non rilasciare la pausa: attendi il completamento delle richieste e aggiorna questa schermata.</p>';
        }elseif($state==='unsafe_marker'||$state==='paused_unavailable'||$state==='open_unverified'||$state==='unavailable'){
            $body.='<p class="alert alert-warning mb-0">Nessuna azione automatica. È necessaria una verifica amministrativa prima di modificare il filesystem.</p>';
        }
        $body.='<p class="mt-2 mb-0"><a class="btn btn-outline-secondary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Aggiorna stato</a></p>';
        return $body.'</div></section>';
    }
    /** Existing API & Cache dashboard maintenance view, independent of paused readers. */
    public static function runtimeMaintenance(array $m,bool $ready,array $result,array $barrier=[]):void {
"""
s=replace_once(s,needle,helper,'Admin screen helper')
s=replace_once(s,"$states=['preview'=>'Anteprima verificata','confirmed'=>'Operazione confermata','published'=>'Pubblicazione verificata','denied'=>'Operazione negata','preview-unavailable'=>'Anteprima non disponibile','outcome-unconfirmed'=>'Esito non confermato: verifica prima di ripetere'];","$states=['preview'=>'Anteprima verificata','confirmed'=>'Operazione confermata','published'=>'Pubblicazione verificata','denied'=>'Operazione negata','preview-unavailable'=>'Anteprima non disponibile','outcome-unconfirmed'=>'Esito non confermato: verifica prima di ripetere','resumed'=>'Barriera rilasciata: operatività ripristinata','blocked'=>'Pausa non rilasciata: verifica la motivazione'];",'Admin result labels')
old="""        $body='<section class="card mb-3"><div class="card-body"><h2 class="card-title">Autorità runtime MySQL</h2><div class="df-cache-operation-grid"><div class="df-cache-operation-data"><p>'.self::e($status).'</p><p class="small text-secondary">La pausa dei writer deve restare attiva fino alla verifica. I token cifrati non tornano al filesystem.</p>';
"""
new="""        $body=self::writerBarrierPanel($barrier,$ready,false);
        $body.='<section class="card mb-3"><div class="card-body"><h2 class="card-title">Autorità runtime MySQL</h2><div class="df-cache-operation-grid"><div class="df-cache-operation-data"><p>'.self::e($status).'</p><p class="small text-secondary">La pausa resta attiva fino al completamento delle verifiche. Il rilascio controllato rimuove soltanto il marker; il lock stabile viene conservato.</p>';
"""
s=replace_once(s,old,new,'Admin runtime status panel')
old="""        if(isset($result['revision'])&&is_int($result['revision']))$body.='<p>Revisione: '.(int)$result['revision'].'</p>';
"""
new="""        if(($result['operation']??null)==='resume-writers'){
            $reasons=['writers_draining'=>'Sono presenti richieste cooperative ancora attive.','marker_absent'=>'Il marker di pausa è già assente.','marker_unsafe'=>'Il marker non è un file regolare a collegamento singolo.','marker_changed'=>'Il marker è cambiato durante la verifica.','barrier_unavailable'=>'Il lock stabile non è disponibile o non è verificabile.','config_unavailable'=>'La directory di configurazione non è sicura o disponibile.','release_failed'=>'Il rilascio non è stato completato.','audit_unavailable'=>'Il rilascio può essere avvenuto, ma l’esito audit non è confermato.'];
            if(isset($reasons[$result['reason']??'']))$body.='<p class="alert alert-warning">'.self::e($reasons[$result['reason']]).'</p>';
            if(($result['status']??null)==='resumed')$body.='<p class="alert alert-success">Il marker è stato rimosso sotto lock esclusivo. Il file portal-writer-barrier.lock è stato conservato. Riattiva i writer esterni soltanto dopo aver verificato Search e Compare.</p>';
        }
        if(isset($result['revision'])&&is_int($result['revision']))$body.='<p>Revisione: '.(int)$result['revision'].'</p>';
"""
s=replace_once(s,old,new,'Admin result explanation')
resume_helper="    private static function writerBarrierResumeForm(array $barrier,bool $ready):string {\n        if(!$ready||($barrier['can_resume']??false)!==true)return '';\n        $fields='<input type=\"hidden\" name=\"runtime_phase\" value=\"execute\"><input type=\"hidden\" name=\"runtime_operation\" value=\"resume-writers\"><label class=\"form-check mb-3\"><input class=\"form-check-input\" type=\"checkbox\" name=\"runtime_pause_release_confirmed\" value=\"1\" required> Confermo che backup e verifiche sono conclusi, non ci sono writer esterni in esecuzione e autorizzo la riapertura.</label>'.self::field('runtime_password','Conferma password amministrativa','password','current-password',256);\n        return '<section class=\"card mb-3\"><div class=\"card-header\"><h2 class=\"card-title\">Ripristino operatività</h2></div><div class=\"card-body\">'.self::form('runtime_authority_transition',$fields,'Ripristina operatività').'</div></section>';\n    }\n"
needle="    /** Existing API & Cache dashboard maintenance view, independent of paused readers. */\n"
s=replace_once(s,needle,resume_helper+needle,'Admin writer resume form helper')
start=s.index('public static function runtimeMaintenance(')
end=s.index('public static function filesystemInventory(',start)
segment=s[start:end]
old="""        $body.='</div></div><a class="btn btn-outline-secondary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real">Torna al dashboard</a></div></section>';
        self::shell('API & Cache Dashboard',$body,$m,'api-cache');
"""
new="""        $body.='</div></div><a class="btn btn-outline-secondary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real">Torna al dashboard</a></div></section>';
        $body.=self::writerBarrierResumeForm($barrier,$ready);
        self::shell('API & Cache Dashboard',$body,$m,'api-cache');
"""
if segment.count(old)!=1:raise RuntimeError('Runtime maintenance resume placement anchor mismatch')
segment=segment.replace(old,new,1)
s=s[:start]+segment+s[end]
old="""        $body=self::apiCacheRenderer()->apiCache($m,$r);
        if(($r['runtime_maintenance_allowed']??false)===true)$body.='<div class="card mb-3"><div class="card-body"><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a> <a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div></div>';
"""
new="""        $body='';
        if(is_array($r['writer_barrier']??null))$body.=self::writerBarrierPanel($r['writer_barrier'],false,false);
        $body.=self::apiCacheRenderer()->apiCache($m,$r);
        if(($r['runtime_maintenance_allowed']??false)===true)$body.='<div class="card mb-3"><div class="card-body"><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a> <a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div></div>';
"""
s=replace_once(s,old,new,'Admin API cache dashboard panel')
write(path,s)

path='app/config/release-manifest.php'
s=read(path)
s=replace_once(s,"'version'=>'3.7.16'","'version'=>'3.7.17'",'Release version')
write(path,s)

print('PASS v3.7.17 writer barrier overlay applied')
