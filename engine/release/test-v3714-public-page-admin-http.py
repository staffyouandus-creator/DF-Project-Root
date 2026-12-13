#!/usr/bin/env python3
"""Extend the existing real Admin HTTP QA for the lab-only cache transition."""
import os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3714_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
work=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.name!='df-v3713-qa' or not (work/'v3714-public-page-admin-overlay.json').is_file():raise RuntimeError('Unexpected fixture')
base=pathlib.Path(__file__).with_name('test-v3712-admin-http.py').read_text(encoding='utf-8')
anchor="        report['passed']=True\n"
extension=r'''        public_cache=maintenance+'&public_page_cache=1'
        status,_,body=c.request(maintenance)
        ck(status==200 and 'Cache fallback commerciale MySQL' in body,'Protected cache maintenance link')
        anonymous=Client(port)
        status,_,body=anonymous.request(public_cache)
        ck(status==200 and 'Cache fallback commerciale MySQL</h2>' not in body,'Anonymous cache transition view denied')
        def cache_form(op,phase='preview',override=None):
            status,_,body=c.request(public_cache)
            ck(status==200 and 'Cache fallback commerciale MySQL</h2>' in body,'Authenticated cache transition view')
            forms=[f for f in Forms(body).forms if f['inputs'].get('action',('',None))[1]=='runtime_authority_transition' and f['inputs'].get('runtime_phase',('',None))[1]==phase]
            if len(forms)!=1:raise RuntimeError('Cache transition form missing or ambiguous: '+phase)
            f=forms[0];values={k:v for k,(t,v) in f['inputs'].items() if t=='hidden'}
            values.update(runtime_operation=op,runtime_external_stopped='1',runtime_password=password)
            if override:values.update(override)
            return values
        # The result lives in a one-use session slot; consume it once and use
        # the execute form returned by that very GET, never reload the token.
        def post_view(values):
            status,loc,body=c.request(entry,values)
            if status==303 and loc and loc.startswith(entry):status,_,body=c.request(loc)
            return status,body
        def confirm_form(body,op):
            fs=[f for f in Forms(body).forms if f['inputs'].get('runtime_phase',('',None))[1]=='execute']
            ck(len(fs)==1,'Opaque execute approval rendered')
            values={k:v for k,(t,v) in fs[0]['inputs'].items() if t=='hidden'}
            ck(values.get('runtime_operation')==op and re.fullmatch('[a-f0-9]{64}',values.get('runtime_approval','')) is not None,'Approval bound to selected operation')
            values.update(runtime_external_stopped='1',runtime_password=password)
            return values
        values=cache_form('public-page-activate')
        ck(c.request(entry,dict(values,csrf='invalid'))[0]==403,'Cache action CSRF rejected')
        ck(c.request(entry,dict(values,runtime_external_stopped='0'))[0]!=303,'External writer confirmation required')
        status,body=post_view(values)
        ck(status==200 and 'Anteprima confermata' in body and 'Non attivata' in body,'Real protected activation preview')
        execute=confirm_form(body,'public-page-activate')
        status,body=post_view(dict(execute,runtime_approval='0'*64))
        ck(status==200 and 'Operazione non confermata' in body,'Invalid approval rejected')
        status,body=post_view(execute)
        ck(status==200 and 'Transizione confermata' in body and 'Revisione: 1' in body,'Real protected activation')
        status,body=post_view(execute)
        ck(status==200 and 'Operazione non confermata' in body,'Replayed approval rejected')
        status,body=post_view(cache_form('public-page-quiesce'))
        ck(status==200 and 'Anteprima confermata' in body,'Real quiescence preview')
        status,body=post_view(confirm_form(body,'public-page-quiesce'))
        ck(status==200 and 'Transizione confermata' in body and 'In attesa di scadenza' in body and 'Revisione: 2' in body,'Real protected quiescence')
        status,body=post_view(cache_form('public-page-confirm-rollback'))
        ck(status==200 and 'Operazione non confermata' in body,'Premature rollback rejected')
        status,body=post_view(cache_form('public-page-verify-rollback'))
        ck(status==200 and 'Operazione non confermata' in body,'Read-only downgrade eligibility refuses quiescing state')
        ck(pause.is_file() and (root/'app/cache/portal-writer-barrier.lock').is_file(),'Transition did not release maintenance fence')
'''
if base.count(anchor)!=1:raise RuntimeError('Admin test anchor mismatch')
# Keep fixture runner in the original work directory; __file__ not used by base.
runner=work/'test-public-page-admin-http.py'
runner.write_text(base.replace(anchor,extension+anchor,1),encoding='utf-8')
subprocess.run([sys.executable,str(runner),str(work)],check=True)
