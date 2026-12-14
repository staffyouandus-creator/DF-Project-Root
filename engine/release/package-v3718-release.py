#!/usr/bin/env python3
"""Package the exact tested cumulative v3.7.18 Admin UI delta.
No live authority change; installation requires documented live preflight."""
import hashlib,json,os,pathlib,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_PACKAGE_V3718')!='YES':
    raise SystemExit('Packaging permitted only in the gated disposable workflow')
work,ev,out=(pathlib.Path(p).resolve() for p in sys.argv[1:4])
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not all(p.is_relative_to(temp) for p in (work,ev,out)) or out.exists():raise ValueError('Invalid release workspace')
baseline=work/'v3717-baseline';root=work/'df-runtime-wiring-candidate'
def sha(b):return hashlib.sha256(b).hexdigest()
def inv(root):
    rows={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():rows[p.relative_to(root).as_posix()]=sha(p.read_bytes())
    return rows
def digest(rows):return sha(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode())
def load(name):return json.loads((ev/name).read_text(encoding='utf-8'))
old,new=inv(baseline),inv(root)
modified={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','admin/assets/ui/admin-compact-v37080.js'}
added={'admin/assets/ui/admin-standardization-v3718.css'}
assert len(old)==1528 and digest(old)=='e9f43866dbe692579a1c91c97eeb463f5169e8fc2585d47d0af65798ac88542d'
assert len(new)==1529 and sum(p.endswith('.php') for p in new)==522
assert {p for p in old if old[p]!=new.get(p)}==modified and set(new)-set(old)==added and not set(old)-set(new)
assert old==load('v3718-baseline.json') and new==load('v3718-candidate-root.json')
assembly=load('v3718-assembly.json')
assert assembly['candidate_sha256']==digest(new) and assembly['baseline_sha256']==digest(old) and assembly['production_deployed'] is False
assert "'version'=>'3.7.18'" in (root/'app/config/release-manifest.php').read_text() and "'channel'=>'stable'" in (root/'app/config/release-manifest.php').read_text()
assert "$m['version']==='3.7.18'&&$m['channel']==='stable'" in (root/'app/modules/admin/AdminController.php').read_text()
php=load('v3718-php80-lint.json')
assert php['candidate']=='3.7.18' and php['passed']==php['total']==522 and not php['failed'] and 80000<=php['php_version_id']<80100
cut=load('cutover-report.json')
assert cut['passed'] and all(p['passed'] for p in cut['phases']) and sum(p['assertions'] for p in cut['phases'])==83
admin=load('admin-http-report.json')
assert admin['passed'] and len(admin['checks'])>=99
assert all(x in admin['checks'] for x in ['Read-only downgrade eligibility refuses quiescing state','Actual protected Vault activation confirmed','Protected pristine rollback confirmed','Entire staged transition retained maintenance pause'])
vaultcut=load('v3715-vault-cutover-report.json')
assert vaultcut=={'passed':True,'checks':54,'production_changed':False,'synthetic_only':True}
keygen=load('v3716-keygen-report.json')
assert keygen=={'passed':True,'checks':5,'production_changed':False}
http=load('http-report.json');smoke=load('smoke-http-report.json');browser=load('browser-report.json')
for r in (http,smoke):
    assert r['versions']==r['footer_versions']==['3.7.16','3.7.18'] and r['server_errors_absent'] and r['product_detail_api_check']['passed']
    assert all(x['passed'] for x in r['sql_api_checks']) and r['sql_render_checks']==6
assert http['http_passed']==http['http_total']==http['sitemap_entries']==749
assert smoke['http_passed']==smoke['http_total']==18
assert browser['expected_footer_versions']==['3.7.16','3.7.18'] and browser['passed']==browser['total']==18
assert all(x['passed'] and x['dom_equal'] for x in browser['rows'])
vault=load('creators-vault-key-isolation.json')
assert vault['passed'] and len(vault['checks'])==8 and vault['production_changed'] is False
persistence=load('persistence-inventory.json')
assert persistence['root_file_count']==1529 and not persistence['missing_required_sources'] and not persistence['source_files_skipped_by_size'] and not persistence['non_utf8_sources']
assert persistence['read_private_config_files'] is False
# Dedicated cache and Newsletter reports come from independent, required CI jobs
# with the same checked-out commit. They contain only counts, no runtime data.
contracts=load('v3716-contracts-report.json')
assert contracts=={'cache':34,'drain':13,'transition':31,'newsletter':19,'production_changed':False}
# The historical Vault test output is additionally checked in the QA job.
roundtrip=load('v3716-vault-roundtrip-report.json')
assert roundtrip=={'roundtrip_checks':11,'production_changed':False}
retire=load('v3716-retirement-report.json')
state=load('v3716-state-report.json')
pool=load('v3716-lock-pool-report.json')
writer=load('v3717-writer-barrier-report.json')
layout=load('v3718-admin-layout-report.json')
assert retire=={'passed':True,'checks':29,'production_changed':False,'synthetic_only':True}
assert state=={'passed':True,'checks':22,'production_changed':False,'synthetic_only':True}
assert pool=={'passed':True,'checks':19,'catalog_slots':1024,'token_slots':64,'production_changed':False,'synthetic_only':True}
assert all(x in admin['checks'] for x in ['Actual state reconciliation read-only','Actual retirement confirmed','Lock and pause unchanged','Durable intent and outcome audit pair verified','Admin exposes drained writer barrier and reason','Explicit resume control rendered only for drained regular marker','Missing explicit release confirmation is rejected','Authenticated release removes only pause marker','Admin release preserves stable lock inode','Admin reports successful release and open state','Repeated release cannot delete any other file','Repeated release is explicitly reported as blocked','Durable intent/outcome audit and harmless repeat verified'])
assert writer=={'passed':True,'checks':21,'production_changed':False,'synthetic_only':True}
assert layout['passed'] is True and layout['checks']==26 and layout['production_changed'] is False and layout['synthetic_only'] is True
out.mkdir()
def zipout(name,files):
    target=out/name
    with zipfile.ZipFile(target,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=6,allowZip64=False) as z:
        for path,raw in sorted(files.items()):
            q=pathlib.PurePosixPath(path)
            if q.is_absolute() or '..' in q.parts or '\\' in path:raise ValueError('Unsafe ZIP path')
            info=zipfile.ZipInfo(path,(2026,12,13,0,0,0))
            info.create_system=0;info.external_attr=0x20;info.compress_type=zipfile.ZIP_DEFLATED
            z.writestr(info,raw,compress_type=zipfile.ZIP_DEFLATED,compresslevel=6)
    with zipfile.ZipFile(target) as z:
        assert z.testzip() is None and z.namelist()==sorted(files)
        for i in z.infolist():
            assert i.create_system==0 and i.compress_type==zipfile.ZIP_DEFLATED and not i.extra and z.read(i)==files[i.filename]
    return target
patch=zipout('PATCH-ROOT-v3.7.18.zip',{p:(root/p).read_bytes() for p in modified|added})
rollback=zipout('ROLLBACK-ROOT-v3.7.18.zip',{p:(baseline/p).read_bytes() for p in modified})
manifest={'schema':1,'release':'v3.7.18','baseline_version':'v3.7.17','installation_requires_live_preflight':False,'production_deployed':False,'baseline_sha256':digest(old),'candidate_sha256':digest(new),'modified':sorted(modified),'added':sorted(added),'removed':[],'patch_files':[{'path':p,'sha256':new[p]} for p in sorted(modified|added)],'rollback_files':[{'path':p,'sha256':old[p]} for p in sorted(modified)],'delete_on_rollback':sorted(added),'database':{'ddl':False,'authority_changes_on_install':False},'application_versions':{'Portal':'v3.7.18','Blog':'v3.7.18','Search':'v4.3.16','Compare':'v4.3.16','Hub':'v9.4.0'},'qa':{'php80':522,'http':749,'browser':18,'runtime':83,'admin_http':len(admin['checks']),'vault_key':8,'vault_roundtrip':11,'vault_cutover':54,'keygen':5,'retirement':29,'state_reconciliation':22,'bounded_lock_pool':pool['checks'],'writer_barrier':writer['checks'],'admin_layout':layout['checks'],**contracts},'zip':{'compression':'DEFLATE','zip64':False,'dos_compatible':True,'crc_verified':True}}
install="""# DealFinder v3.7.18 — patch cumulativa Admin
1. Esegui un backup dei file ROOT correnti. Questa release modifica soltanto l'interfaccia amministrativa e il relativo gate di versione; non richiede backup o interventi sul database, ma conserva comunque il normale backup applicativo.
2. Estrai PATCH-ROOT-v3.7.18.zip nella ROOT di DealFinder, mantenendo i percorsi. La patch contiene quattro sostituzioni e un nuovo foglio di stile Admin.
3. Per ridurre al minimo la finestra di disallineamento, carica prima il nuovo file admin/assets/ui/admin-standardization-v3718.css; poi sostituisci AdminScreen.php, AdminController.php e admin-compact-v37080.js; carica release-manifest.php per ultimo.
4. Non serve sospendere cron o writer esterni: non vengono modificati i servizi pubblici, i writer, le cache runtime o i repository. Non eseguire SQL, DDL, migrazioni o cambi di autorità.
5. Ricarica l'Admin Center con aggiornamento completo del browser. Verifica: dashboard con i due pannelli affiancati; API & Cache con i due strumenti nella navbar; Configurazioni con toolbar flottante; footer v3.7.18. Controlla inoltre che homepage, Blog, Search, Compare e Hub continuino a funzionare.
6. Se una verifica UI non riesce, non modificare database o marker: usa il kit di rollback dedicato.
"""
rollback_text="""# Ripristino v3.7.17
- Ripristina i quattro file del ROLLBACK-ROOT-v3.7.18.zip nei rispettivi percorsi.
- Rimuovi esclusivamente il nuovo file admin/assets/ui/admin-standardization-v3718.css, introdotto dalla v3.7.18 e non presente nella v3.7.17.
- Non ripristinare database, non eseguire DDL e non modificare autorità MySQL, Vault, marker, lock o file operativi: questa release non li modifica.
- Ricarica completamente l'Admin Center e verifica il footer v3.7.17 e il normale funzionamento delle pagine pubbliche.
"""
repo=pathlib.Path(__file__).resolve().parents[2]
files={patch.name:patch.read_bytes(),rollback.name:rollback.read_bytes(),'MANIFEST-ROOT-v3.7.18.json':(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n').encode(),'README-INSTALLAZIONE.md':install.encode(),'README-ROLLBACK.md':rollback_text.encode()}
for name in ['v3718-assembly.json','v3718-baseline.json','v3718-candidate-root.json','v3718-php80-lint.json','v3718-admin-layout-report.json','v3717-assembly.json','v3717-baseline.json','v3717-candidate-root.json','v3717-writer-barrier-report.json','v3716-assembly.json','v3716-baseline.json','v3716-candidate-root.json','cutover-report.json','admin-http-report.json','http-report.json','smoke-http-report.json','browser-report.json','creators-vault-key-isolation.json','persistence-inventory.json','v3716-contracts-report.json','v3716-vault-roundtrip-report.json','v3715-vault-cutover-report.json','v3716-keygen-report.json','v3716-retirement-report.json','v3716-state-report.json','v3716-lock-pool-report.json']:
    files['QA/'+name]=(ev/name).read_bytes()
files['SHA256SUMS.txt']=''.join(sha(b)+'  '+p+'\n' for p,b in sorted(files.items())).encode()
kit=zipout('DealFinder-v3.7.18-KIT-RILASCIO.zip',files)
(out/'SHA256SUMS-ARTIFACTS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in (kit,patch,rollback)),encoding='utf-8')
print(json.dumps({'status':'PASS','release':'v3.7.18','patch_files':5,'rollback_files':4,'rollback_delete_files':1,'kit_sha256':sha(kit.read_bytes()),'production_deployed':False,'live_preflight_required':False}))

repo=pathlib.Path(__file__).resolve().parents[2]
files={patch.name:patch.read_bytes(),rollback.name:rollback.read_bytes(),'MANIFEST-ROOT-v3.7.17.json':(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n').encode(),'README-INSTALLAZIONE.md':install.encode(),'README-ROLLBACK.md':rollback_text.encode(),'CHECK-SCHEMA.sql':(repo/'engine/tools/v3714-persistence-schema-check.sql').read_bytes()}
for name in ['v3717-assembly.json','v3717-baseline.json','v3717-candidate-root.json','v3717-php80-lint.json','v3717-writer-barrier-report.json','v3716-assembly.json','v3716-baseline.json','v3716-candidate-root.json','cutover-report.json','admin-http-report.json','http-report.json','smoke-http-report.json','browser-report.json','creators-vault-key-isolation.json','persistence-inventory.json','v3716-contracts-report.json','v3716-vault-roundtrip-report.json','v3715-vault-cutover-report.json','v3716-keygen-report.json','v3716-retirement-report.json','v3716-state-report.json','v3716-lock-pool-report.json']:
    files['QA/'+name]=(ev/name).read_bytes()
files['SHA256SUMS.txt']=''.join(sha(b)+'  '+p+'\n' for p,b in sorted(files.items())).encode()
kit=zipout('DealFinder-v3.7.18-KIT-RILASCIO.zip',files)
(out/'SHA256SUMS-ARTIFACTS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in (kit,patch,rollback)),encoding='utf-8')
print(json.dumps({'status':'PASS','release':'v3.7.18','patch_files':5,'rollback_files':4,'rollback_delete_files':1,'kit_sha256':sha(kit.read_bytes()),'production_deployed':False,'live_preflight_required':False}))
