#!/usr/bin/env python3
"""Package the exact tested cumulative v3.7.15 delta.
No live authority change; installation requires documented live preflight."""
import hashlib,json,os,pathlib,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_PACKAGE_V3715')!='YES':
    raise SystemExit('Packaging permitted only in the gated disposable workflow')
work,ev,out=(pathlib.Path(p).resolve() for p in sys.argv[1:4])
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not all(p.is_relative_to(temp) for p in (work,ev,out)) or out.exists():raise ValueError('Invalid release workspace')
baseline=work/'v3714-baseline';root=work/'df-runtime-wiring-candidate'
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
modified={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminSettingsRenderer.php','app/modules/admin/CreatorsVaultAdmin.php','app/modules/search-engine/services/CreatorsCredentials.php','app/services/CreatorsVaultRepository.php','admin/index.php'}
added=set()
assert len(old)==1525 and digest(old)=='033fff15a17a6e6bcce5d3f3c4e773f0a767f0e23494caeb926296aa49302f5d'
assert len(new)==1525 and sum(p.endswith('.php') for p in new)==519
assert {p for p in old if old[p]!=new.get(p)}==modified and set(new)-set(old)==added and not set(old)-set(new)
assert old==load('v3715-baseline.json') and new==load('v3715-candidate-root.json')
assembly=load('v3715-assembly.json')
assert assembly['candidate_sha256']==digest(new) and assembly['baseline_sha256']==digest(old) and assembly['production_deployed'] is False
assert "'version'=>'3.7.15'" in (root/'app/config/release-manifest.php').read_text() and "'channel'=>'stable'" in (root/'app/config/release-manifest.php').read_text()
assert "$m['version']==='3.7.15'&&$m['channel']==='stable'" in (root/'app/modules/admin/AdminController.php').read_text()
php=load('v3715-php80-lint.json')
assert php['passed']==php['total']==519 and not php['failed'] and 80000<=php['php_version_id']<80100
cut=load('cutover-report.json')
assert cut['passed'] and all(p['passed'] for p in cut['phases']) and sum(p['assertions'] for p in cut['phases'])==83
admin=load('admin-http-report.json')
assert admin['passed'] and len(admin['checks'])>=42
assert all(x in admin['checks'] for x in ['Read-only downgrade eligibility refuses quiescing state','Actual protected Vault activation confirmed','Protected pristine rollback confirmed','Entire staged transition retained maintenance pause'])
vaultcut=load('v3715-vault-cutover-report.json')
assert vaultcut=={'passed':True,'checks':54,'production_changed':False,'synthetic_only':True}
keygen=load('v3715-keygen-report.json')
assert keygen=={'passed':True,'checks':5,'production_changed':False}
http=load('http-report.json');smoke=load('smoke-http-report.json');browser=load('browser-report.json')
for r in (http,smoke):
    assert r['versions']==r['footer_versions']==['3.7.14','3.7.15'] and r['server_errors_absent'] and r['product_detail_api_check']['passed']
    assert all(x['passed'] for x in r['sql_api_checks']) and r['sql_render_checks']==6
assert http['http_passed']==http['http_total']==http['sitemap_entries']==749
assert smoke['http_passed']==smoke['http_total']==18
assert browser['expected_footer_versions']==['3.7.14','3.7.15'] and browser['passed']==browser['total']==18
assert all(x['passed'] and x['dom_equal'] for x in browser['rows'])
vault=load('creators-vault-key-isolation.json')
assert vault['passed'] and len(vault['checks'])==8 and vault['production_changed'] is False
persistence=load('persistence-inventory.json')
assert persistence['root_file_count']==1525 and not persistence['missing_required_sources'] and not persistence['source_files_skipped_by_size'] and not persistence['non_utf8_sources']
assert persistence['read_private_config_files'] is False
# Dedicated cache and Newsletter reports come from independent, required CI jobs
# with the same checked-out commit. They contain only counts, no runtime data.
contracts=load('v3715-contracts-report.json')
assert contracts=={'cache':34,'drain':13,'transition':31,'newsletter':19,'production_changed':False}
# The historical Vault test output is additionally checked in the QA job.
roundtrip=load('v3715-vault-roundtrip-report.json')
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
patch=zipout('PATCH-ROOT-v3.7.15.zip',{p:(root/p).read_bytes() for p in modified|added})
rollback=zipout('ROLLBACK-ROOT-v3.7.15.zip',{p:(baseline/p).read_bytes() for p in modified})
manifest={'schema':1,'release':'v3.7.15','baseline_version':'v3.7.14','installation_requires_live_preflight':True,'production_deployed':False,'baseline_sha256':digest(old),'candidate_sha256':digest(new),'modified':sorted(modified),'added':sorted(added),'removed':[],'patch_files':[{'path':p,'sha256':new[p]} for p in sorted(modified|added)],'rollback_files':[{'path':p,'sha256':old[p]} for p in sorted(modified)],'delete_on_rollback':sorted(added),'database':{'ddl':False,'authority_changes_on_install':False},'application_versions':{'Portal':'v3.7.15','Blog':'v3.7.15','Search':'v4.3.16','Compare':'v4.3.16','Hub':'v9.4.0'},'qa':{'php80':519,'http':749,'browser':18,'runtime':83,'admin_http':len(admin['checks']),'vault_key':8,'vault_roundtrip':11,'vault_cutover':54,'keygen':5,**contracts},'zip':{'compression':'DEFLATE','zip64':False,'dos_compatible':True,'crc_verified':True}}
install="""# DealFinder v3.7.15 — patch cumulativa
## Fase A — aggiornamento applicativo
1. Backup ROOT v3.7.14, database e file privati. Verificare hash dei sette file da sostituire nel manifest. Non sovrascrivere dati o chiavi.
2. Arrestare cron e writer esterni, usare la pausa e la barriera di manutenzione esistenti.
3. Caricare esclusivamente PATCH-ROOT-v3.7.15.zip nella ROOT. Sette sostituzioni; nessun DDL, nessuna nuova chiave, nessuna attivazione automatica.
4. Verificare versioni, autorità e funzionamento. Vault 0/6 era il riscontro live precedente; non presumere che sia ancora così. Se non si procede alla migrazione, terminare la pausa dopo i controlli.
## Fase B — migrazione manuale separata Vault (solo dopo conferma installazione)
Seguire README-MIGRAZIONE-VAULT.md. Non eseguire il DDL se non si dispone di backup verificato e delle precondizioni. La migrazione non è necessaria per installare la patch. I token OAuth e le altre autorità SQL non vengono toccati.
"""
rollback_text="""# Ripristino v3.7.14
- Effettuare backup corrente e mantenere pausa/barriera; arrestare tutti i writer esterni.
- Se il Vault non è stato provisionato, verificare assenza delle sei tabelle. Se provisionato, richiedere autorità file e verifica della configurazione legacy, tramite pannello protetto. Se MySQL autorevole, NON ripristinare direttamente la v3.7.14: le nuove regole di routing e alias impliciti non sono compatibili con la precedente implementazione.
- L'eventuale ritorno file deve essere esplicitamente autorizzato nel pannello v3.7.15, solo se le revisioni sono pristine e il confronto identico. Dopo modifiche SQL o risultato non confermato, fermarsi: serve una procedura specifica di recupero, non ripristinare dati vecchi.
- Con precondizioni soddisfatte, ripristinare i sette file del ROLLBACK-ROOT-v3.7.15.zip; verificare hash e autorità prima di rilasciare la pausa.
- Nessun DROP TABLE, nessuna cancellazione di chiavi, repliche o marker. Uno schema importato ma non attivo rimane nel database; non riusare i vecchi comandi di attivazione.
"""
migration_text="""# Migrazione Creators Credentials Vault — operazione separata
Solo dopo installazione e verifica della v3.7.15. Non pubblicare credenziali, chiavi o screenshot dei valori. Nessuna procedura automatica in fase di deploy.
## 1. Preparazione
- Backup verificato di ROOT e database; conservare file legacy Creators e chiavi separatamente in luogo protetto.
- Controllare CHECK-SCHEMA.sql: il gruppo 12 deve essere ASSENTE (0/6) prima del DDL. Se PARZIALE o già presente, fermarsi e verificare lo stato; non ripetere il DDL.
- Verificare se esiste già una chiave dedicata nel file privato o nell'ambiente. Non sovrascrivere, non riutilizzare TOTP o password DB.
- Se assente, generare sul proprio PC con CREATE-VAULT-KEY.ps1 e Windows PowerShell, indicando una directory privata locale esistente, non condivisa né sincronizzata. Nessuna installazione di software. Non inviare il file in chat. Conservare una copia sicura separata prima di importare. Caricare esclusivamente il file privato generato nel percorso app/config/creators-vault-key.local.php tramite accesso autenticato. Verificare protezione HTTP della directory app e permessi; non caricare chiavi su GitHub.
## 2. Schema
- Arrestare cron e writer esterni, attivare pausa, verificare barriera drenata. Mantenere la stessa finestra durante DDL, importazione e verifica.
- Solo con tutte e sei le tabelle assenti, importare MIGRAZIONE-VAULT-SOLO-DOPO-PREFLIGHT.sql in phpMyAdmin sulla base my_dealfinder. Il DDL MySQL non è transazionale: a qualsiasi errore fermarsi e mantenere la pausa, non eseguire DROP o ripetere lo script.
- Ripetere CHECK-SCHEMA.sql; il gruppo 12 deve risultare COMPLETO. Il registro deve iniziare in autorità file (non mysql).
## 3. Importazione e attivazione
- Aprire /admin/index.php?section=settings&settings_preflight=1#df-creators-vault-migration con sessione Admin e MFA valida.
- Verificare schema, fonte e sette associazioni; importare cifrato con conferma writer arrestati, backup e password. L'autorità deve rimanere file.
- Ripetere la verifica senza togliere la pausa. Solo se l'equivalenza è confermata, usare la seconda azione Attiva autorità MySQL. Ripetere il preflight e verificare autorità mysql. Se non confermato, non forzare l'attivazione.
- Prima della riapertura, verificare preflight, chiave disponibile e associazioni; dopo riapertura effettuare un controllo reale dei servizi Creators nei marketplace autorizzati senza aumentare quote o attivare provider sperimentali. Conservare i file legacy e la chiave. Non ruotare la chiave né eliminare i file di recupero.
- Se l'importazione fallisce o una fonte è ambigua, interrompere: nessuna riscrittura manuale dei profili. Il rollback a file è consentito soltanto con revisione pristine e fonte identica.
"""
repo=pathlib.Path(__file__).resolve().parents[2]
files={patch.name:patch.read_bytes(),rollback.name:rollback.read_bytes(),'MANIFEST-ROOT-v3.7.15.json':(json.dumps(manifest,ensure_ascii=False,indent=2)+'\n').encode(),'README-INSTALLAZIONE.md':install.encode(),'README-ROLLBACK.md':rollback_text.encode(),'CHECK-SCHEMA.sql':(repo/'engine/tools/v3714-persistence-schema-check.sql').read_bytes(),'README-MIGRAZIONE-VAULT.md':migration_text.encode(),'MIGRAZIONE-VAULT-SOLO-DOPO-PREFLIGHT.sql':(repo/'engine/migrations/mysql/r17-creators-vault-v1.sql').read_bytes(),'CREATE-VAULT-KEY.ps1':(repo/'engine/tools/create-vault-key-local.ps1').read_bytes()}
for name in ['v3715-assembly.json','v3715-baseline.json','v3715-candidate-root.json','v3715-php80-lint.json','cutover-report.json','admin-http-report.json','http-report.json','smoke-http-report.json','browser-report.json','creators-vault-key-isolation.json','persistence-inventory.json','v3715-contracts-report.json','v3715-vault-roundtrip-report.json','v3715-vault-cutover-report.json','v3715-keygen-report.json']:
    files['QA/'+name]=(ev/name).read_bytes()
files['SHA256SUMS.txt']=''.join(sha(b)+'  '+p+'\n' for p,b in sorted(files.items())).encode()
kit=zipout('DealFinder-v3.7.15-KIT-RILASCIO.zip',files)
(out/'SHA256SUMS-ARTIFACTS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in (kit,patch,rollback)),encoding='utf-8')
print(json.dumps({'status':'PASS','release':'v3.7.15','patch_files':7,'rollback_files':7,'kit_sha256':sha(kit.read_bytes()),'production_deployed':False,'live_preflight_required':True}))
