#!/usr/bin/env python3
"""Cumulative authenticated Admin regression plus controlled v3.7.17 writer-barrier release."""
import os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3717_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
work=pathlib.Path(sys.argv[1]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.name!='df-v3713-qa':
    raise RuntimeError('Unexpected disposable workspace')
here=pathlib.Path(__file__).parent
source=(here/'test-v3716-residual-admin-http.py').read_text(encoding='utf-8')
needle="        ck(True,'Durable intent and outcome audit pair verified')\n"
addition=r"""
        # Final controlled release: all preceding migration/retirement checks are complete.
        lock_path=root/'app/cache/portal-writer-barrier.lock'
        ck(lock_path.is_file() and pause.is_file(),'Pause marker and stable lock present before release')
        lock_before=lock_path.stat()
        status,_,body=c.request(maintenance)
        ck(status==200 and 'Stato barriera writer' in body and 'Pausa attiva · writer drenati' in body,'Admin exposes drained writer barrier and reason')
        release_forms=[f for f in Forms(body).forms
            if f['inputs'].get('action',('',None))[1]=='runtime_authority_transition'
            and f['inputs'].get('runtime_operation',('',None))[1]=='resume-writers']
        ck(len(release_forms)==1,'Explicit resume control rendered only for drained regular marker')
        release={k:v for k,(t,v) in release_forms[0]['inputs'].items() if t=='hidden'}
        release['runtime_password']=password
        status,_,_=c.request(entry,release)
        ck(status not in (303,) and pause.is_file(),'Missing explicit release confirmation is rejected')
        status,_,body=c.request(maintenance)
        release_forms=[f for f in Forms(body).forms
            if f['inputs'].get('action',('',None))[1]=='runtime_authority_transition'
            and f['inputs'].get('runtime_operation',('',None))[1]=='resume-writers']
        ck(len(release_forms)==1,'Release form remains available after rejected confirmation')
        release={k:v for k,(t,v) in release_forms[0]['inputs'].items() if t=='hidden'}
        release['runtime_password']=password
        release['runtime_pause_release_confirmed']='1'
        ck(c.request(entry,dict(release,csrf='invalid'))[0]==403 and pause.is_file(),'Writer release rejects invalid CSRF')
        ck(c.request(entry,dict(release,runtime_phase='preview'))[0]!=303 and pause.is_file(),'Writer release rejects non-execute phase')
        status,_,body=c.request(maintenance)
        fresh=[f for f in Forms(body).forms if f['inputs'].get('runtime_operation',('',None))[1]=='resume-writers']
        ck(len(fresh)==1,'Writer release form remains after denied phase')
        release={k:v for k,(t,v) in fresh[0]['inputs'].items() if t=='hidden'}
        release.update(runtime_password=password,runtime_pause_release_confirmed='1')
        status,location,_=c.request(entry,release)
        ck(status==303 and not pause.exists(),'Authenticated release removes only pause marker')
        lock_after=lock_path.stat()
        ck(lock_path.is_file() and lock_before.st_dev==lock_after.st_dev and lock_before.st_ino==lock_after.st_ino,'Admin release preserves stable lock inode')
        status,_,body=c.request(location or maintenance)
        ck(status==200 and 'Operatività aperta' in body and 'Barriera rilasciata' in body,'Admin reports successful release and open state')
        status,_,body=c.request(maintenance)
        generic_forms=[f for f in Forms(body).forms if f['inputs'].get('action',('',None))[1]=='runtime_authority_transition']
        ck(len(generic_forms)>=1,'Generic runtime form remains available after release')
        replay={k:v for k,(t,v) in generic_forms[0]['inputs'].items() if t=='hidden'}
        replay.update(runtime_phase='execute',runtime_operation='resume-writers',runtime_pause_release_confirmed='1',runtime_password=password)
        status,location,_=c.request(entry,replay)
        ck(status==303 and not pause.exists() and lock_path.is_file(),'Repeated release cannot delete any other file')
        status,_,body=c.request(location or maintenance)
        ck(status==200 and 'Pausa non rilasciata' in body and 'già assente' in body,'Repeated release is explicitly reported as blocked')
        helper=work/'writer-barrier-audit-check.php'
        helper.write_text("<?php\nif(getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3717_DISPOSABLE')!=='YES')exit(2);\n$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);\nif($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||$p->query('SELECT CURRENT_USER()')->fetchColumn()!=='dfqa@%')exit(3);\n$r=$p->query(\"SELECT event_type,details_json FROM df_users_audit_log WHERE event_type IN ('runtime.writer_barrier.resume.intent','runtime.writer_barrier.resume.outcome') ORDER BY id\")->fetchAll(PDO::FETCH_ASSOC);\nif(count($r)!==4||$r[0]['event_type']!=='runtime.writer_barrier.resume.intent'||$r[1]['event_type']!=='runtime.writer_barrier.resume.outcome'||$r[2]['event_type']!=='runtime.writer_barrier.resume.intent'||$r[3]['event_type']!=='runtime.writer_barrier.resume.outcome')exit(4);\n$a=json_decode($r[0]['details_json'],true);$b=json_decode($r[1]['details_json'],true);$c=json_decode($r[2]['details_json'],true);$d=json_decode($r[3]['details_json'],true);\nif($a['operation_id']!==$b['operation_id']||$b['status']!=='resumed'||$c['operation_id']!==$d['operation_id']||$d['status']!=='blocked'||$d['reason']!=='marker_absent')exit(5);\n")
        subprocess.run(['php',str(helper)],check=True);helper.unlink()
        ck(True,'Durable intent/outcome audit and harmless repeat verified')
"""
if source.count(needle)!=1:
    raise RuntimeError('Unexpected v3.7.16 Admin test anchor')
source=source.replace(needle,needle+addition,1)
runner=work/'test-v3717-admin-http-wrapper.py'
runner.write_text(source,encoding='utf-8')
support=['test-v3712-admin-http.py','test-v3714-public-page-admin-http.py','test-v3715-admin-vault-http.py']
copies=[]
for name in support:
    base=here/name
    if not base.is_file():raise RuntimeError('Base Admin HTTP test missing: '+name)
    copy=work/name
    shutil.copy2(base,copy)
    copies.append(copy)
try:
    subprocess.run([sys.executable,str(runner),str(work)],check=True)
finally:
    for copy in copies:copy.unlink(missing_ok=True)
