#!/usr/bin/env python3
"""Exercise actual Admin Vault actions with normal login and TOTP.
All keys/credentials are randomly generated fixtures. Never print them."""
import ast,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3715_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
work=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.name!='df-v3713-qa' or not (work/'v3715-assembly.json').is_file():raise RuntimeError('Unexpected fixture')
base=pathlib.Path(__file__).with_name('test-v3712-admin-http.py').read_text(encoding='utf-8')
repo=pathlib.Path(__file__).resolve().parents[2]
anchor="        ck(c.form('logout')[0] in (200,303),'Normal session logout')\n"
addition=r'''        # Vault has no schema or dedicated key before this test.
        vaultpath=entry+'?section=settings&settings_preflight=1'
        fixture_paths=[cfg/'creators.secrets.php',cfg/'creators.marketplace.secrets.php',cfg/'creators-vault-key.local.php']
        ck(all(not p.exists() and not p.is_symlink() for p in fixture_paths),'No existing Vault private fixture')
        master=secrets.token_hex(32);clientid='SYNTHETIC_'+secrets.token_hex(8);clientsecret='SYNTHETIC_'+secrets.token_hex(16)
        fixture_paths[0].write_text("<?php return ['client_id'=>'"+clientid+"','client_secret'=>'"+clientsecret+"','credential_version'=>'3.2'];")
        fixture_paths[1].write_text("<?php return ['profiles'=>[],'marketplace_profiles'=>[]];")
        fixture_paths[2].write_text("<?php return ['key_hex'=>'"+master+"'];")
        for p in fixture_paths:p.chmod(0o600)
        status,_,body=c.request(vaultpath)
        ck(status==200 and 'Creators API — Vault credenziali MySQL' in body and 'Non installato' in body,'Authenticated Vault missing-schema preview')
        ck(all(x not in body for x in (master,clientid,clientsecret)),'No plaintext in missing-schema response')
        # Manual DDL simulated against the dedicated CI DB. No live migration.
        helper=work/'vault-ddl-fixture.php'
        helper.write_text("""<?php
if(getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3715_DISPOSABLE')!=='YES')exit(2);
$p=new PDO('mysql:host=127.0.0.1;port=3306;dbname=my_dealfinder;charset=utf8mb4','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
if($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||$p->query('SELECT CURRENT_USER()')->fetchColumn()!=='dfqa@%')exit(3);
if((int)$p->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'df_creators_vault_%'")->fetchColumn()!==0)exit(4);
$sql=file_get_contents($argv[1]);foreach(explode(';',preg_replace('/^--.*$/m','',$sql)) as $stmt)if(trim($stmt)!=='')$p->exec($stmt);
""")
        subprocess.run(['php',str(helper),str(pathlib.Path.cwd()/'engine/migrations/mysql/r17-creators-vault-v1.sql')],check=True)
        helper.unlink()
        def vault_form(op):
            status,_,body=c.request(vaultpath)
            ck(status==200 and 'Creators API — Vault credenziali MySQL' in body,'Authenticated Vault preflight')
            ck(all(x not in body for x in (master,clientid,clientsecret)),'Vault preflight redacted')
            f=Forms(body).action('settings_creators_vault_authority')
            values={k:v for k,(t,v) in f['inputs'].items() if t=='hidden'}
            ck(values.get('creators_vault_operation')==op,'Expected staged Vault operation: '+op)
            values.update(confirm_creators_vault='1',confirm_vault_writers_stopped='1',creators_vault_password=password)
            return values
        # The real preview is obtained before the operator places the site
        # in maintenance. Holding the confirmed form does not hold a lock.
        first=vault_form('import')
        ck(c.request(entry,dict(first,csrf='invalid'))[0]==403,'Vault CSRF rejection')
        status,_,_=c.request(entry,first)
        ck(status==303,'Open-site migration attempt returns protected outcome')
        # An action without the exclusive fence cannot import.
        first=vault_form('import')
        vpause=cfg/'portal-writers.pause'
        ck(not vpause.exists(),'No pre-existing pause')
        vpause.touch(exist_ok=False)
        status,_,_=c.request(entry,dict(first,confirm_vault_writers_stopped='0'))
        ck(status==303,'Missing external writer confirmation refused')
        ck(vpause.is_file(),'Pause not removed by refusal')
        status,_,_=c.request(entry,first)
        ck(status==303,'Protected import request')
        ck(vpause.is_file(),'Pause preserved by import')
        # Separate preview while the same maintenance window is retained.
        # The authenticated GET is read-only; it must not need to reopen the portal.
        # Separate preview after import: still file authority, exact readback.
        second=vault_form('activate')
        status,_,body=c.request(vaultpath)
        ck(status==200 and 'File autorevoli' in body,'Authority remains file after import')
        second=vault_form('activate')
        ck(vpause.is_file(),'Pause retained during activation preview')
        status,_,_=c.request(entry,dict(second,creators_vault_token='0'*64))
        ck(status==303,'Invalid activation token handled safely')
        status,_,_=c.request(entry,second)
        ck(status==303,'Protected activation request')
        ck(vpause.is_file(),'Activation preserves maintenance barrier')
        status,_,body=c.request(vaultpath)
        ck(status==200 and 'Vault MySQL attivato.' in body and 'MySQL autorevole' in body,'Actual protected Vault activation confirmed')
        ck(all(x not in body for x in (master,clientid,clientsecret)),'Active Vault response redacted')
        third=vault_form('deactivate')
        ck(vpause.is_file(),'Pause retained during rollback preview')
        status,_,_=c.request(entry,third)
        ck(status==303 and vpause.is_file(),'Protected pristine rollback request')
        status,_,body=c.request(vaultpath)
        ck(status==200 and 'Autorità file ripristinata' in body and 'File autorevoli' in body,'Protected pristine rollback confirmed')
        ck(vpause.is_file(),'Entire staged transition retained maintenance pause')
        vpause.unlink()
        # Retain no private fixture in published artifacts; database belongs
        # to this ephemeral job and is destroyed automatically.
        for p in fixture_paths:p.unlink()
'''
if base.count(anchor)!=1:raise RuntimeError('Admin test anchor mismatch')
runner=work/'test-v3715-admin-vault-http.py'
# Include the already certified v3.7.14 cache transition regression in
# the same authenticated session, after the base maintenance tests.
# Parse the literal only; do not execute or import the historical wrapper.
legacy=ast.parse(pathlib.Path(__file__).with_name('test-v3714-public-page-admin-http.py').read_text(encoding='utf-8'))
extensions=[ast.literal_eval(node.value) for node in legacy.body if isinstance(node,ast.Assign) and any(isinstance(t,ast.Name) and t.id=='extension' for t in node.targets)]
end="        report['passed']=True\n"
if len(extensions)!=1 or not isinstance(extensions[0],str) or base.count(end)!=1:raise RuntimeError('Cache regression anchor mismatch')
runner.write_text(base.replace(anchor,addition+anchor,1).replace(end,extensions[0]+end,1),encoding='utf-8')
subprocess.run([sys.executable,str(runner),str(work)],check=True)
