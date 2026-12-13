#!/usr/bin/env python3
"""Package the exact tested cumulative v3.7.16 delta.
No live authority change; installation requires documented live preflight."""
import hashlib,json,os,pathlib,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_PACKAGE_V3716')!='YES':
    raise SystemExit('Packaging permitted only in the gated disposable workflow')
work,ev,out=(pathlib.Path(p).resolve() for p in sys.argv[1:4])
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not all(p.is_relative_to(temp) for p in (work,ev,out)) or out.exists():raise ValueError('Invalid release workspace')
baseline=work/'v3715-baseline';root=work/'df-runtime-wiring-candidate'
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
modified={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','app/modules/search-engine/services/FileCache.php'}
added={'app/services/ExpiredLegacyCacheRetirement.php','app/services/LegacyStateReconciliation.php','app/services/CacheLockPool.php'}
assert len(old)==1525 and digest(old)=='c79d557d35cecf10b0216346d2131c021c62aed75a37a0121a1cf69a7bc2c3da'
assert len(new)==1528 and sum(p.endswith('.php') for p in new)==522
assert {p for p in old if old[p]!=new.get(p)}==modified and set(new)-set(old)==added and not set(old)-set(new)
assert old==load('v3716-baseline.json') and new==load('v3716-candidate-root.json')
assembly=load('v3716-assembly.json')
assert assembly['candidate_sha256']==digest(new) and assembly['baseline_sha256']==digest(old) and assembly['production_deployed'] is False
assert "'version'=>'3.7.16'" in (root/'app/config/release-manifest.php').read_text() and "'channel'=>'stable'" in (root/'app/config/release-manifest.php').read_text()
assert "$m['version']==='3.7.16'&&$m['channel']==='stable'" in (root/'app/modules/admin/AdminController.php').read_text()
php=load('v3716-php80-lint.json')
assert php['candidate']=='3.7.16' and php['passed']==php['total']==522 and not php['failed'] and 80000<=php['php_version_id']<80100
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
    assert r['versions']==r['footer_versions']==['3.7.15','3.7.16'] and r['server_errors_absent'] and r['product_detail_api_check']['passed']
    assert all(x['passed'] for x in r['sql_api_checks']) and r['sql_render_checks']==6
assert http['http_passed']==http['http_total']==http['sitemap_entries']==749
assert smoke['http_passed']==smoke['http_total']==18
assert browser['expected_footer_versions']==['3.7.15','3.7.16'] and browser['passed']==browser['total']==18
assert all(x['passed'] and x['dom_equal'] for x in browser['rows'])
vault=load('creators-vault-key-isolation.json')
assert vault['passed'] and len(vault['checks'])==8 and vault['production_changed'] is False
persistence=load('persistence-inventory.json')
assert persistence['root_file_count']==1528 and not persistence['missing_required_sources'] and not persistence['source_files_skipped_by_size'] and not persistence['non_utf8_sources']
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
assert retire=={'passed':True,'checks':29,'production_changed':False,'synthetic_only':True}
assert state=={'passed':True,'checks':22,'production_changed':False,'synthetic_only':True}
assert pool=={'passed':True,'checks':19,'catalog_slots':1024,'token_slots':64,'production_changed':False,'synthetic_only':True}
assert all(x in admin['checks'] for x in ['Actual state reconciliation read-only','Actual retirement confirmed','Lock and pause unchanged','Durable intent and outcome audit pair verified'])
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
patch=zipout('PATCH-ROOT-v3.7.16.zip',{p:(root/p).read_bytes() for p in modified|added})
rollback=zipout('ROLLBACK-ROOT-v3.7.16.zip',{p:(baseline/p).read_bytes() for p in modified})
manifest={'schema':1,'release':'v3.7.16','baseline_version':'v3.7.15','installation_requires_live_preflight':True,'production_deployed':False,'baseline_sha256':digest(old),'candidate_sha256':digest(new),'modified':sorted(modified),'added':sorted(added),'removed':[],'patch_files':[{'path':p,'sha256':new[p]} for p in sorted(modified|added)],'rollback_files':[{'path':p,'sha256':old[p]} for p in sorted(modified)],'delete_on_rollback':sorted(added),'database':{'ddl':False,'authority_changes_on_install':False},'application_versions':{'Portal':'v3.7.16','Blog':'v3.7.16','Search':'v4.3.16','Compare':'v4.3.16','Hub':'v9.4.0'},'qa':{'php80':522,'http':749,'browser':18,'runtime':83,'admin_http':len(admin['checks']),'vault_key':8,'vault_roundtrip':11,'vault_cutover':54,'keygen':5,'retirement':29,'state_reconciliation':22,'bounded_lock_pool':pool['checks'],**contracts},'zip':{'compression':'DEFLATE','zip64':False,'dos_compatible':True,'crc_verified':True}}
install="""# DealFinder v3.7.16 — patch cumulativa
1. Backup aggiornato di ROOT e database, incluse chiavi private e sorgenti legacy. Verificare hash dei quattro file da sostituire, e assenza dei tre nuovi percorsi.
2. Arrestare cron/writer esterni, creare la pausa app/config/portal-writers.pause e verificare barriera drenata dalla manutenzione protetta. Non sostituire sorgenti mentre richieste vecchie sono ancora in corso: cambia il meccanismo dei lock cache Creators. Nessuna sessione FTP/SSH concorrente.
3. Caricare esclusivamente PATCH-ROOT-v3.7.16.zip nella ROOT. Quattro sostituzioni e tre nuovi servizi. Nessuna migrazione DDL, nessuna modifica automatica alle autorità, alle quote o alla chiave Vault. Non reinstallare lo schema Vault.
4. Verificare versioni e autorità dal pannello. In API e cache > Manutenzione runtime > Residui legacy e pulizia controllata, eseguire riconciliazione stati e registry (sola lettura). Conservare tutti i residui di stato, i lock e le copie di recupero. Non confondere differenza da SQL con perdita di dati.
5. La seconda azione è solo anteprima per cache ordinarie scadute da almeno 24 ore (assenza SQL, identità valida, massimo 100 file per lotto). Controllare i conteggi, confermare backup e cancellazione esplicita solo se appropriato. Nessuna azione automatica, nessun ripristino di vecchie cache scadute. Esito parziale o incerto: nuova osservazione, non replay.
6. Rimuovere soltanto il marker di pausa creato per questa manutenzione; verificare Search, Compare, API/cache e marketplace, quindi riattivare cron. Controllare eventuale contesa dei lock: il pool ha 1024 slot catalogo e 64 OAuth, distinti, per i soli namespace Creators SQL-backed. Richieste con hash collidente condividono uno slot e possono attendere o restituire cache_lock_busy. Non sono stati cancellati vecchi lock; la riduzione del numero futuro non implica eliminazione di tutti i 5203 residui.
"""
rollback_text="""# Ripristino v3.7.15
- Backup corrente, arresto writer esterni, pausa e barriera drenata; non fare downgrade con richieste concorrenti vecchie/nuove.
- Ripristinare i quattro file del ROLLBACK-ROOT-v3.7.16.zip e rimuovere soltanto i tre nuovi sorgenti elencati nel manifest dopo verifica degli hash. Non rimuovere i file di lock del pool né i vecchi lock; non alterare i marker o le chiavi.
- Il Vault v3.7.15 e tutte le autorità SQL restano invariati. Nessun DDL, nessuna disattivazione Vault e nessun ripristino indiscriminato del database. I record audit di pulizia restano; le cache scadute eventualmente già cancellate non vengono ricreate.
- Verificare autorità, versione e servizio prima di rilasciare la pausa e riattivare i writer.
"""
repo=pathlib.Path(__file__).resolve().parents[2]
files={patch.name:patch.read_bytes(),rollback.name:rollback.read_bytes(),'MANIFEST-ROOT-v3.7.16.json':(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n').encode(),'README-INSTALLAZIONE.md':install.encode(),'README-ROLLBACK.md':rollback_text.encode(),'CHECK-SCHEMA.sql':(repo/'engine/tools/v3714-persistence-schema-check.sql').read_bytes()}
for name in ['v3716-assembly.json','v3716-baseline.json','v3716-candidate-root.json','v3716-php80-lint.json','cutover-report.json','admin-http-report.json','http-report.json','smoke-http-report.json','browser-report.json','creators-vault-key-isolation.json','persistence-inventory.json','v3716-contracts-report.json','v3716-vault-roundtrip-report.json','v3715-vault-cutover-report.json','v3716-keygen-report.json','v3716-retirement-report.json','v3716-state-report.json','v3716-lock-pool-report.json']:
    files['QA/'+name]=(ev/name).read_bytes()
files['SHA256SUMS.txt']=''.join(sha(b)+'  '+p+'\n' for p,b in sorted(files.items())).encode()
kit=zipout('DealFinder-v3.7.16-KIT-RILASCIO.zip',files)
(out/'SHA256SUMS-ARTIFACTS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in (kit,patch,rollback)),encoding='utf-8')
print(json.dumps({'status':'PASS','release':'v3.7.16','patch_files':7,'rollback_files':4,'kit_sha256':sha(kit.read_bytes()),'production_deployed':False,'live_preflight_required':True}))
