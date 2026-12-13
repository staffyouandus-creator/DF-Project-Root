#!/usr/bin/env python3
"""Package the exact tested cumulative v3.7.14 delta.
No live authority change; installation requires documented live preflight."""
import hashlib,json,os,pathlib,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_PACKAGE_V3714')!='YES':
    raise SystemExit('Packaging permitted only in the gated disposable workflow')
work,ev,out=(pathlib.Path(p).resolve() for p in sys.argv[1:4])
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not all(p.is_relative_to(temp) for p in (work,ev,out)) or out.exists():raise ValueError('Invalid release workspace')
baseline=work/'v3713-baseline';root=work/'df-runtime-wiring-candidate'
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
modified={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','app/services/DiscoveryPersistence.php','app/modules/search-engine/services/PublicPagePriceFallback.php'}
added={'app/services/SqlPublicPageCache.php','app/services/PublicPageCacheDrain.php','app/services/PublicPageCacheTransition.php'}
assert len(old)==1522 and digest(old)=='93665f2e3e7f3be681c08991141055c458353b0924a696aa7c0c351f6221d0b6'
assert len(new)==1525 and sum(p.endswith('.php') for p in new)==519
assert {p for p in old if old[p]!=new.get(p)}==modified and set(new)-set(old)==added and not set(old)-set(new)
assert old==load('v3714-baseline.json') and new==load('v3714-candidate-root.json')
assembly=load('v3714-assembly.json')
assert assembly['candidate_sha256']==digest(new) and assembly['baseline_sha256']==digest(old) and assembly['production_deployed'] is False
assert "'version'=>'3.7.14'" in (root/'app/config/release-manifest.php').read_text() and "'channel'=>'stable'" in (root/'app/config/release-manifest.php').read_text()
assert "$m['version']==='3.7.14'&&$m['channel']==='stable'" in (root/'app/modules/admin/AdminController.php').read_text()
php=load('v3714-php80-lint.json')
assert php['passed']==php['total']==519 and not php['failed'] and 80000<=php['php_version_id']<80100
cut=load('cutover-report.json')
assert cut['passed'] and all(p['passed'] for p in cut['phases']) and sum(p['assertions'] for p in cut['phases'])==83
admin=load('admin-http-report.json')
assert admin['passed'] and len(admin['checks'])>=42
assert any('Read-only downgrade eligibility' in x for x in admin['checks'])
http=load('http-report.json');smoke=load('smoke-http-report.json');browser=load('browser-report.json')
for r in (http,smoke):
    assert r['versions']==r['footer_versions']==['3.7.13','3.7.14'] and r['server_errors_absent'] and r['product_detail_api_check']['passed']
    assert all(x['passed'] for x in r['sql_api_checks']) and r['sql_render_checks']==6
assert http['http_passed']==http['http_total']==http['sitemap_entries']==749
assert smoke['http_passed']==smoke['http_total']==18
assert browser['expected_footer_versions']==['3.7.13','3.7.14'] and browser['passed']==browser['total']==18
assert all(x['passed'] and x['dom_equal'] for x in browser['rows'])
vault=load('creators-vault-key-isolation.json')
assert vault['passed'] and len(vault['checks'])==8 and vault['production_changed'] is False
persistence=load('persistence-inventory.json')
assert persistence['root_file_count']==1525 and not persistence['missing_required_sources'] and not persistence['source_files_skipped_by_size'] and not persistence['non_utf8_sources']
assert persistence['read_private_config_files'] is False
# Dedicated cache and Newsletter reports come from independent, required CI jobs
# with the same checked-out commit. They contain only counts, no runtime data.
contracts=load('v3714-contracts-report.json')
assert contracts=={'cache':34,'drain':13,'transition':31,'newsletter':19,'production_changed':False}
# The historical Vault test output is additionally checked in the QA job.
roundtrip=load('v3714-vault-roundtrip-report.json')
assert roundtrip=={'roundtrip_checks':11,'production_changed':False}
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
patch=zipout('PATCH-ROOT-v3.7.14.zip',{p:(root/p).read_bytes() for p in modified|added})
rollback=zipout('ROLLBACK-ROOT-v3.7.14.zip',{p:(baseline/p).read_bytes() for p in modified})
manifest={'schema':1,'release':'v3.7.14','baseline_version':'v3.7.13','installation_requires_live_preflight':True,'production_deployed':False,'baseline_sha256':digest(old),'candidate_sha256':digest(new),'modified':sorted(modified),'added':sorted(added),'removed':[],'patch_files':[{'path':p,'sha256':new[p]} for p in sorted(modified|added)],'rollback_files':[{'path':p,'sha256':old[p]} for p in sorted(modified)],'delete_on_rollback':sorted(added),'database':{'ddl':False,'authority_changes_on_install':False},'application_versions':{'Portal':'v3.7.14','Blog':'v3.7.14','Search':'v4.3.16','Compare':'v4.3.16','Hub':'v9.4.0'},'qa':{'php80':519,'http':749,'browser':18,'runtime':83,'admin_http':len(admin['checks']),'vault_key':8,'vault_roundtrip':11,**contracts},'zip':{'compression':'DEFLATE','zip64':False,'dos_compatible':True,'crc_verified':True}}
install="""# DealFinder v3.7.14 — patch cumulativa
## Prima di installare (obbligatorio)
- Backup ROOT v3.7.13 e database. Conservare separatamente tutte le configurazioni private e le chiavi. Non ripristinare dati SQL obsoleti.
- Controllare la baseline dei cinque file da sostituire tramite le impronte del manifest di rollback. I tre nuovi file non devono già esistere con contenuto differente.
- Controllare in app/config/comparison-sources.php che public_page_fallback_enabled sia esattamente false. Questo interruttore prevale sulle impostazioni locali. Se true o non verificabile, NON installare questa patch con il fallback attivo: pianificare una finestra di manutenzione e un passaggio autorizzato. Non cambiare interruttori o autorità implicitamente.
- Eseguire la query di sola lettura CHECK-SCHEMA.sql in phpMyAdmin sulla base DealFinder. Verificare autorità operative nel pannello Admin. Non eseguire DDL o import a fronte di uno schema parziale; il Vault può essere assente o in autorità file.
- Durante la finestra di manutenzione arrestare cron e writer esterni; usare la pausa e la barriera esistenti, senza rimuovere lock o marker.
## Installazione
Caricare soltanto PATCH-ROOT-v3.7.14.zip nella ROOT, mantenendo le directory: cinque sostituzioni e tre nuovi file. Nessuna tabella, dato, chiave o configurazione privata viene modificata. Non caricare la ROOT completa o il laboratorio Next.js.
Verificare Portal/Blog v3.7.14, Search/Compare v4.3.16, Hub v9.4.0 e navigazione pubblica; controllare dashboard e autorità esistenti. Il fallback commerciale deve rimanere disattivato: la nuova cache SQL si attiva separatamente nel percorso API & Cache Dashboard > manutenzione runtime > Cache fallback commerciale MySQL, con anteprima, password, MFA, CSRF, barriera esclusiva e cache legacy drenata. Non attivare il provider commerciale tramite questa procedura.
Il Vault e Newsletter non ricevono modifiche applicative da questa patch. Il Vault non viene attivato. Le prove sono su MySQL isolato, non certificano la configurazione reale di AlterVista.
La cache SQL temporanea usa scadenze esistenti; i file legacy protetti non vengono cancellati automaticamente.
"""
rollback_text="""# Ripristino v3.7.13 — non eseguire alla cieca
1. Conservare backup attuale, fermare writer esterni e usare la pausa di manutenzione esistente. Non eliminare lock, marker, chiavi o repliche.
2. Se la nuova cache non è mai stata attivata, verificare che il record di readiness sia assente e che non esista audit di attivazione; confermare il fallback disattivato. Se la cache è stata attivata, usare la funzione Admin «Sospendi il solo fallback per rollback», attendere la scadenza indicata (86401 secondi, senza tenere l'intero sito in pausa durante l'attesa), poi «Conferma idoneità rollback». Prima del ripristino ripetere «Verifica attuale idoneità (sola lettura)» in manutenzione, con writer esterni arrestati. Non procedere con stato non confermato, errore SQL o cache legacy ancora valide.
3. Conservare la pausa durante il ripristino; sovrascrivere i cinque file del ROLLBACK-ROOT-v3.7.14.zip, verificare hash e rimuovere esclusivamente i tre sorgenti aggiunti elencati nel manifest. Il record di readiness resta nel database; non ripristinare il DB a un'istantanea vecchia e non eseguire SQL di cancellazione.
4. Verificare versioni, autorità e funzionalità; rilasciare la pausa soltanto dopo le verifiche.
Il codice v3.7.13 non conosce il nuovo record SQL. Un ripristino manuale effettuato al di fuori della procedura non può essere impedito dalla patch. In caso di dubbio interrompere il rollback, non forzare l'autorità.
"""
repo=pathlib.Path(__file__).resolve().parents[2]
files={patch.name:patch.read_bytes(),rollback.name:rollback.read_bytes(),'MANIFEST-ROOT-v3.7.14.json':(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n').encode(),'README-INSTALLAZIONE.md':install.encode(),'README-ROLLBACK.md':rollback_text.encode(),'CHECK-SCHEMA.sql':(repo/'engine/tools/v3714-persistence-schema-check.sql').read_bytes()}
for name in ['v3714-assembly.json','v3714-baseline.json','v3714-candidate-root.json','v3714-php80-lint.json','cutover-report.json','admin-http-report.json','http-report.json','smoke-http-report.json','browser-report.json','creators-vault-key-isolation.json','persistence-inventory.json','v3714-contracts-report.json','v3714-vault-roundtrip-report.json']:
    files['QA/'+name]=(ev/name).read_bytes()
files['SHA256SUMS.txt']=''.join(sha(b)+'  '+p+'\n' for p,b in sorted(files.items())).encode()
kit=zipout('DealFinder-v3.7.14-KIT-RILASCIO.zip',files)
(out/'SHA256SUMS-ARTIFACTS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in (kit,patch,rollback)),encoding='utf-8')
print(json.dumps({'status':'PASS','release':'v3.7.14','patch_files':8,'rollback_files':5,'kit_sha256':sha(kit.read_bytes()),'production_deployed':False,'live_preflight_required':True}))
