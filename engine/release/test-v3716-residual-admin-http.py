#!/usr/bin/env python3
"""Actual authenticated Admin HTTP regression with disposable fixture cache."""
import ast,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3716_DISPOSABLE')!='YES':raise SystemExit('Disposable CI only')
work=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.name!='df-v3713-qa' or not (work/'v3716-admin-overlay.json').is_file():raise RuntimeError('Unexpected fixture')
here=pathlib.Path(__file__).parent
base=(here/'test-v3712-admin-http.py').read_text(encoding='utf-8')
def literal(path,name):
    tree=ast.parse((here/path).read_text(encoding='utf-8'))
    vals=[ast.literal_eval(node.value) for node in tree.body if isinstance(node,ast.Assign) and any(isinstance(t,ast.Name) and t.id==name for t in node.targets)]
    if len(vals)!=1 or not isinstance(vals[0],str):raise RuntimeError('Unexpected fixture extension')
    return vals[0]
vault=literal('test-v3715-admin-vault-http.py','addition')
cache=literal('test-v3714-public-page-admin-http.py','extension')
anchor="        ck(c.form('logout')[0] in (200,303),'Normal session logout')\n"
end="        report['passed']=True\n"
extension=r'''        import hashlib
        residual=maintenance+'&legacy_residuals=1'
        status,_,body=c.request(maintenance)
        ck(status==200 and 'Residui legacy e pulizia controllata' in body,'Residual maintenance navigation')
        status,_,body=anonymous.request(residual)
        ck(status==200 and 'Residui legacy e pulizia controllata</h2>' not in body,'Anonymous residual view denied')
        def residual_preview(op):
            status,_,body=c.request(residual)
            title_present='Residui legacy e pulizia controllata</h2>' in body
            ck(status==200 and title_present,f'Authenticated residual view status={status} title_present={title_present} body_length={len(body)}')
            f=Forms(body).action('runtime_authority_transition')
            values={k:v for k,(t,v) in f['inputs'].items() if t=='hidden'}
            values.update(runtime_operation=op,runtime_external_stopped='1',runtime_password=password)
            return values
        values=residual_preview('inspect-legacy-state')
        ck(c.request(entry,dict(values,csrf='invalid'))[0]==403,'Residual CSRF denied')
        ck(c.request(entry,dict(values,runtime_external_stopped='0'))[0]!=303,'Residual writer confirmation required')
        status,body=post_view(values)
        ck(status==200 and 'Riconciliazione stati completata' in body and 'Nessuna cancellazione eseguita o autorizzata' in body,'Actual state reconciliation read-only')
        d=root/'app/modules/search-engine/cache/creators'
        d.mkdir(parents=True,exist_ok=True)
        suffix=hashlib.sha256(b'v3716-http-synthetic-only').hexdigest()
        candidate=d/('creators-search-'+suffix+'.json')
        lock=d/(candidate.name+'.lock')
        ck(not candidate.exists() and not lock.exists(),'Fresh retirement fixture')
        old=int(time.time())-3*86400
        candidate.write_text(json.dumps({'expires_at':old+60,'value':{'synthetic':True},'stored_at':old}))
        os.utime(candidate,(old,old));lock.write_text('SYNTHETIC_PROTECTED')
        values=residual_preview('retire-expired-cache')
        status,body=post_view(values)
        ck(status==200 and 'Anteprima pulizia verificata' in body and candidate.is_file(),'Actual read-only retirement preview')
        ck(suffix not in body and 'SYNTHETIC_PROTECTED' not in body,'Retirement preview redacted')
        execute=confirm_form(body,'retire-expired-cache')
        execute['runtime_backup_confirmed']='1'
        status,_,_=c.request(entry,dict(execute,runtime_backup_confirmed='0'))
        ck(status!=303 and candidate.is_file(),'Missing backup confirmation blocked')
        status,_,_=c.request(entry,execute)
        ck(status!=303 and candidate.is_file(),'Consumed approval cannot be reused')
        # A fresh preview and explicit confirmation are required.
        status,body=post_view(residual_preview('retire-expired-cache'))
        execute=confirm_form(body,'retire-expired-cache')
        execute['runtime_backup_confirmed']='1'
        status,body=post_view(execute)
        ck(status==200 and 'Pulizia confermata' in body and not candidate.exists(),'Actual retirement confirmed')
        ck(lock.read_text()=='SYNTHETIC_PROTECTED' and pause.is_file(),'Lock and pause unchanged')
        status,_,_=c.request(entry,execute)
        ck(status!=303,'Retirement replay blocked')
        helper=work/'retirement-audit-check.php'
        helper.write_text("""<?php
if(getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3716_DISPOSABLE')!=='YES')exit(2);
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||$p->query('SELECT CURRENT_USER()')->fetchColumn()!=='dfqa@%')exit(3);
$r=$p->query("SELECT event_type,details_json FROM df_users_audit_log WHERE event_type IN ('runtime.cache.retire.intent','runtime.cache.retire.outcome') ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
if(count($r)!==2||$r[0]['event_type']!=='runtime.cache.retire.intent'||$r[1]['event_type']!=='runtime.cache.retire.outcome')exit(4);
$a=json_decode($r[0]['details_json'],true);$b=json_decode($r[1]['details_json'],true);
if($a['operation_id']!==$b['operation_id']||$b['status']!=='confirmed'||$b['removed']<1)exit(5);
""")
        subprocess.run(['php',str(helper)],check=True);helper.unlink()
        ck(True,'Durable intent and outcome audit pair verified')
'''
if base.count(anchor)!=1 or base.count(end)!=1:raise RuntimeError('Unexpected base anchors')
runner=work/'test-v3716-residual-admin-http.py'
runner.write_text(base.replace(anchor,vault+anchor,1).replace(end,cache+extension+end,1),encoding='utf-8')
subprocess.run([sys.executable,str(runner),str(work)],check=True)
