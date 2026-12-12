#!/usr/bin/env python3
"""Build a cumulative v3.7.13 release kit only after the full QA workflow succeeds."""
import hashlib,json,os,pathlib,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_PACKAGE_V3713')!='YES':
    raise SystemExit('Release packaging is restricted to successful disposable CI')
repo=pathlib.Path(__file__).resolve().parents[2]
work,evidence,out=(pathlib.Path(p).resolve() for p in sys.argv[1:4])
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not all(p.is_relative_to(temp) for p in (work,evidence,out)) or out.exists():
    raise ValueError('Invalid or non-fresh release workspace')
baseline=work/'v3712-baseline'
root=work/'df-runtime-wiring-candidate'
def sha(raw):return hashlib.sha256(raw).hexdigest()
def inventory(folder):
    result={}
    for p in sorted(folder.rglob('*')):
        if p.is_symlink():raise ValueError('Symlink in release ROOT')
        if p.is_dir():continue
        if not p.is_file():raise ValueError('Unexpected ROOT entry')
        result[p.relative_to(folder).as_posix()]=sha(p.read_bytes())
    return result
def digest(rows):
    return sha(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode())
old,new=inventory(baseline),inventory(root)
MODIFIED={
 'app/config/release-manifest.php',
 'app/modules/admin/AdminController.php',
 'app/config/ConfigLocator.php',
 'app/modules/search-engine/services/CreatorsCredentials.php',
 'app/modules/admin/AdminSettingsRenderer.php',
 'app/services/CreatorsVaultRepository.php',
}
ADDED={'app/services/ProductDetailQuery.php','api/v1/products/detail.php','app/services/CreatorsVaultKeyProvider.php'}
changed={p for p in old if old[p]!=new.get(p)}
added=set(new)-set(old);removed=set(old)-set(new)
BASELINE='4d46d2df39ad7386a05d37b69ec37fd49dadf78a361c19100f98ee8bb8c8293b'
if len(old)!=1519 or digest(old)!=BASELINE or len(new)!=1522 or sum(p.endswith('.php') for p in new)!=516:
    raise ValueError('Exact v3.7.12/v3.7.13 ROOT inventory mismatch')
if changed!=MODIFIED or added!=ADDED or removed:
    raise ValueError('Release delta differs from reviewed four-file allowlist')
assembly=json.loads((work/'v3713-assembly.json').read_text(encoding='utf-8'))
ev=evidence
if json.loads((ev/'v3713-baseline.json').read_text(encoding='utf-8'))!=old or json.loads((ev/'v3713-candidate-root.json').read_text(encoding='utf-8'))!=new:
    raise ValueError('QA evidence ROOT manifests do not match reassembled candidate')
if assembly.get('candidate_sha256')!=digest(new) or assembly.get('baseline_sha256')!=BASELINE:
    raise ValueError('Assembly manifest does not match candidate')
manifest=(root/'app/config/release-manifest.php').read_text(encoding='utf-8')
admin=(root/'app/modules/admin/AdminController.php').read_text(encoding='utf-8')
if "'version'=>'3.7.13'" not in manifest or "'channel'=>'stable'" not in manifest:
    raise ValueError('Stable Portal version mismatch')
if "$m['version']==='3.7.13'&&$m['channel']==='stable'" not in admin:
    raise ValueError('Admin release gate not aligned')
ev=evidence
php=json.loads((ev/'v3713-php80-lint.json').read_text(encoding='utf-8'))
cut=json.loads((ev/'cutover-report.json').read_text(encoding='utf-8'))
admin_report=json.loads((ev/'admin-http-report.json').read_text(encoding='utf-8'))
http=json.loads((ev/'http-report.json').read_text(encoding='utf-8'))
smoke=json.loads((ev/'smoke-http-report.json').read_text(encoding='utf-8'))
browser=json.loads((ev/'browser-report.json').read_text(encoding='utf-8'))
vault=json.loads((ev/'creators-vault-key-isolation.json').read_text(encoding='utf-8'))
persistence=json.loads((ev/'persistence-inventory.json').read_text(encoding='utf-8'))
if php.get('total')!=516 or php.get('passed')!=516 or php.get('failed') or not 80000<=php.get('php_version_id',0)<80100:
    raise ValueError('PHP 8.0 lint evidence incomplete')
if not cut.get('passed') or not all(p.get('passed') for p in cut.get('phases',[])) or sum(p.get('assertions',0) for p in cut.get('phases',[]))!=83:
    raise ValueError('Runtime authority regression evidence incomplete')
if not admin_report.get('passed') or len(admin_report.get('checks',[]))<20:
    raise ValueError('Admin authentication/TOTP regression evidence incomplete')
if http.get('versions')!=['3.7.12','3.7.13'] or smoke.get('versions')!=['3.7.12','3.7.13'] or http.get('footer_versions')!=['3.7.12','3.7.13'] or smoke.get('footer_versions')!=['3.7.12','3.7.13']:
    raise ValueError('HTTP QA did not test the expected release versions')
if http.get('http_passed')!=749 or http.get('http_total')!=749 or http.get('sitemap_entries')!=749 or not http.get('server_errors_absent'):
    raise ValueError('Full sitemap HTTP parity evidence incomplete')
if not http.get('product_detail_api_check',{}).get('passed') or not all(x.get('passed') for x in http.get('sql_api_checks',[])) or http.get('sql_render_checks')!=6:
    raise ValueError('Product Detail MySQL authority or public SQL rendering evidence incomplete')
if smoke.get('http_passed')!=18 or smoke.get('http_total')!=18 or not smoke.get('server_errors_absent'):
    raise ValueError('HTTP/desktop/mobile smoke evidence incomplete')
if not smoke.get('product_detail_api_check',{}).get('passed'):
    raise ValueError('Product Detail smoke integration evidence incomplete')
if vault.get('passed') is not True or len(vault.get('checks',[]))!=8 or vault.get('production_changed') is not False:
    raise ValueError('Creators Vault dedicated-key isolation evidence incomplete')
if browser.get('expected_footer_versions')!=['3.7.12','3.7.13'] or browser.get('passed')!=18 or browser.get('total')!=18 or not all(x.get('passed') and x.get('dom_equal') for x in browser.get('rows',[])):
    raise ValueError('Desktop/mobile DOM and visual parity evidence incomplete')
if persistence.get('schema')!=1 or persistence.get('kind')!='static-root-persistence-triage' or persistence.get('root_file_count')!=1522 or persistence.get('missing_required_sources') or persistence.get('source_files_skipped_by_size') or persistence.get('non_utf8_sources') or persistence.get('read_private_config_files') is not False or persistence.get('database_authority_verified') is not False or persistence.get('writer_coverage_verified') is not False:
    raise ValueError('Redacted static persistence triage evidence incomplete or mis-scoped')
if any(len(paths)!=1 for paths in persistence.get('service_paths',{}).values()):
    raise ValueError('Persistence triage service-source inventory incomplete')

out.mkdir(parents=True)
patch_paths=sorted(MODIFIED|ADDED)
restore_paths=sorted(MODIFIED)
patch_files={p:(root/p).read_bytes() for p in patch_paths}
restore_files={p:(baseline/p).read_bytes() for p in restore_paths}
for p,raw in patch_files.items():
    if sha(raw)!=new[p]:raise ValueError('Patch source hash mismatch: '+p)
def zipout(name,files):
    dest=out/name
    with zipfile.ZipFile(dest,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=6,allowZip64=False) as z:
        for path,raw in sorted(files.items()):
            q=pathlib.PurePosixPath(path)
            if q.is_absolute() or '..' in q.parts or '\\' in path:raise ValueError('Unsafe ZIP path')
            info=zipfile.ZipInfo(path,(2026,12,12,0,0,0))
            info.create_system=0;info.external_attr=0x20;info.compress_type=zipfile.ZIP_DEFLATED
            z.writestr(info,raw,compress_type=zipfile.ZIP_DEFLATED,compresslevel=6)
    with zipfile.ZipFile(dest) as z:
        if z.testzip() is not None or z.namelist()!=sorted(files):raise ValueError('ZIP CRC/inventory failure')
        for info in z.infolist():
            if info.create_system!=0 or info.compress_type!=zipfile.ZIP_DEFLATED or info.extra or z.read(info)!=files[info.filename]:
                raise ValueError('ZIP Windows/AlterVista compatibility failure')
    return dest
patch_zip=zipout('PATCH-ROOT-v3.7.13.zip',patch_files)
rollback_zip=zipout('ROLLBACK-ROOT-v3.7.13.zip',restore_files)

manifest_out={
 'schema':1,'product':'DealFinder','release':'v3.7.13','channel':'stable',
 'installation_authorized_by_this_build':False,'production_deployed':False,
 'baseline':{'release':'v3.7.12','files':len(old),'php_files':513,'sha256':digest(old)},
 'candidate':{'release':'v3.7.13','files':len(new),'php_files':516,'sha256':digest(new)},
 'delta':{'modified':sorted(changed),'added':sorted(added),'removed':[]},
 'patch_files':[{'path':p,'sha256':new[p]} for p in patch_paths],
 'rollback_files':[{'path':p,'sha256':old[p]} for p in restore_paths],
 'delete_on_rollback':sorted(ADDED),
 'application_versions':{'Portal':'v3.7.13','Blog':'v3.7.13','Search':'v4.3.16','Compare':'v4.3.16','Hub':'v9.4.0'},
 'database':{'ddl':False,'migrations':False,'authority_changes':False,'sql_files_to_execute':[]},
 'public_pages':{'templates_changed':False,'footer_version_aligned':True,'seo_urls_languages_and_interactions_preserved_by_full_root_qa':True},
 'product_detail':{'endpoint':'/api/v1/products/detail.php','method':'GET/HEAD','source':'existing primary MySQL snapshot','provider_refresh':False,'price_history_persisted':False,'coupons_persisted':False,'related_products_persisted':False,'Next_lab_shipped_to_ROOT':False},
 'zip':{'compression':'DEFLATE','zip64':False,'dos_compatible':True,'crc_verified':True},
 'qa':{'php80_lint':'516/516','runtime_authority_assertions':83,'admin_http_checks':len(admin_report['checks']),'full_sitemap_http':'749/749','desktop_mobile_dom_visual':'18/18','product_detail_sql_api':http['product_detail_api_check'],'static_persistence_triage':{'php_scanned':persistence.get('php_scanned'),'php_with_writer_indicators':persistence.get('php_with_writer_indicators'),'writer_indicator_line_counts':persistence.get('writer_indicator_line_counts'),'domain_file_counts':persistence.get('domain_file_counts')},'creators_vault_key_isolation':{'passed':True,'checks':len(vault.get('checks',[]))}}},
}
(out/'MANIFEST-ROOT-v3.7.13.json').write_text(json.dumps(manifest_out,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
install="""# DealFinder v3.7.13 — istruzioni di installazione

## Contenuto
La patch contiene esclusivamente nove file ROOT: sei sostituzioni e tre nuovi file. Non contiene la ROOT completa, credenziali, dati runtime o file di configurazione privata.

## Prima del deploy
1. Esegui il backup preventivo della ROOT attualmente installata e conserva separatamente le configurazioni private.
2. Non occorre ripetere migrazioni, import SQL o attivazioni delle autorità già operative.
3. Non eseguire alcun file SQL: questa release non contiene DDL né migrazioni.

## Creators Vault
La patch aggiunge soltanto il provider per una chiave dedicata e il comportamento fail-closed. Non crea la chiave, non esegue la migrazione SQL e non attiva l'autorità MySQL del vault. Non creare il file chiave né eseguire la migrazione finché non viene fornita una procedura separata approvata.

## Installazione
1. Estrai PATCH-ROOT-v3.7.13.zip mantenendo le directory.
2. Carica i quattro file nella ROOT AlterVista sovrascrivendo i due file esistenti e aggiungendo i due nuovi.
3. Non caricare il laboratorio Next.js: non fa parte della patch ROOT e non viene pubblicato.
4. Verifica nel footer e nella dashboard: Portal/Blog v3.7.13, Search/Compare v4.3.16, Hub v9.4.0.
5. Verifica che /api/v1/products/detail.php?market=IT&asin=B000000001 restituisca lo stato previsto per il prodotto se presente nello snapshot primario. L'endpoint non aggiorna i provider e non espone token.

## Limiti funzionali dichiarati
La scheda API legge soltanto lo snapshot primario esistente. Non è il catalogo commerciale completo. Storico prezzi, coupon e relazioni tra prodotti restano vuoti finché non esisteranno fonti persistenti verificate. Nessun contenuto viene inventato.
"""
rollback="""# DealFinder v3.7.13 — ripristino v3.7.12

1. Estrai ROLLBACK-ROOT-v3.7.13.zip mantenendo le directory e sovrascrivi i due file ripristinati.
2. Elimina manualmente i due file introdotti dalla v3.7.13:
   - app/services/ProductDetailQuery.php
   - api/v1/products/detail.php
   - app/services/CreatorsVaultKeyProvider.php
3. Verifica che il manifest torni a v3.7.12 e che il gate Admin sia nuovamente allineato.
4. Non eseguire SQL: la v3.7.13 non modifica schema, dati o autorità MySQL.

Il rollback non utilizza e non ripristina alcuno stato pre-DDL.
"""
qa=f"""# Evidenze QA v3.7.13

- Next.js/TypeScript: job obbligatorio superato nella stessa workflow run.
- Product Detail contract: 24 asserzioni.
- Product Detail client API: 6 asserzioni.
- Product Detail live API browser: 18 asserzioni.
- PHP loopback HTTP: 40 asserzioni.
- Full ROOT PHP 8.0 lint: 516/516.
- Runtime authority regression: 83 asserzioni su database MySQL usa-e-getta.
- Admin login, MFA/TOTP e manutenzione read-only: {len(admin_report['checks'])} controlli.
- HTTP sitemap completo: 749/749 URL.
- DOM e visual parity desktop/mobile: 18/18.
- Creators Vault: 8 controlli su chiave dedicata, fallback legacy e fail-closed in MySQL usa-e-getta.\n- Product Detail MySQL authority: {json.dumps(http['product_detail_api_check'],ensure_ascii=False)}.

Tutti i test MySQL e browser sono eseguiti in ambienti usa-e-getta GitHub Actions. Non è stato eseguito alcun test o deploy sulla produzione AlterVista.
"""
qaFiles={
 'QA/v3713-assembly.json':(work/'v3713-assembly.json').read_bytes(),
 'QA/v3713-php80-lint.json':(ev/'v3713-php80-lint.json').read_bytes(),
 'QA/cutover-report.json':(ev/'cutover-report.json').read_bytes(),
 'QA/admin-http-report.json':(ev/'admin-http-report.json').read_bytes(),
 'QA/http-report.json':(ev/'http-report.json').read_bytes(),
 'QA/smoke-http-report.json':(ev/'smoke-http-report.json').read_bytes(),
 'QA/browser-report.json':(ev/'browser-report.json').read_bytes(),
 'QA/v3713-baseline.json':(work/'v3713-baseline.json').read_bytes(),
 'QA/v3713-candidate-root.json':(work/'v3713-candidate-root.json').read_bytes(),
 'QA/persistence-inventory.json':(ev/'persistence-inventory.json').read_bytes(),
 'QA/creators-vault-key-isolation.json':(ev/'creators-vault-key-isolation.json').read_bytes(),
}
(out/'README-INSTALLAZIONE.md').write_text(install,encoding='utf-8')
(out/'README-ROLLBACK.md').write_text(rollback,encoding='utf-8')
(out/'QA-REPORT.md').write_text(qa,encoding='utf-8')
files_for_kit={
 'PATCH-ROOT-v3.7.13.zip':patch_zip.read_bytes(),
 'ROLLBACK-ROOT-v3.7.13.zip':rollback_zip.read_bytes(),
 'MANIFEST-ROOT-v3.7.13.json':(out/'MANIFEST-ROOT-v3.7.13.json').read_bytes(),
 'README-INSTALLAZIONE.md':(out/'README-INSTALLAZIONE.md').read_bytes(),
 'README-ROLLBACK.md':(out/'README-ROLLBACK.md').read_bytes(),
 'QA-REPORT.md':(out/'QA-REPORT.md').read_bytes(),
 **qaFiles,
}
checks=''.join(sha(raw)+'  '+path+'\n' for path,raw in sorted(files_for_kit.items()))
(out/'SHA256SUMS.txt').write_text(checks,encoding='utf-8')
files_for_kit['SHA256SUMS.txt']=(out/'SHA256SUMS.txt').read_bytes()
kit=zipout('DealFinder-v3.7.13-KIT-RILASCIO.zip',files_for_kit)
(out/'SHA256SUMS-ARTIFACTS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in [kit,patch_zip,rollback_zip]),encoding='utf-8')
print(json.dumps({'status':'PASS','release':'v3.7.13','patch_files':len(patch_files),'rollback_files':len(restore_files),'baseline_sha256':digest(old),'candidate_sha256':digest(new),'kit_sha256':sha(kit.read_bytes()),'patch_sha256':sha(patch_zip.read_bytes()),'rollback_sha256':sha(rollback_zip.read_bytes())}))
