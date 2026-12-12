#!/usr/bin/env python3
"""Verify a cumulative source-only package, not an authorized production release."""
import hashlib,json,os,pathlib,re,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_PACKAGE_VERIFICATION')!='YES':
 raise SystemExit('CI verification only')
repo=pathlib.Path(__file__).resolve().parents[2]
work,evidence,out=map(lambda p:pathlib.Path(p).resolve(),sys.argv[1:])
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not all(p.is_relative_to(temp) for p in (work,evidence,out)) or out.exists():raise ValueError('Invalid package fixture')
base=work/'baseline';root=work/'df-runtime-wiring-candidate'
sha=lambda raw:hashlib.sha256(raw).hexdigest()
def inv(root):
 result={}
 for p in root.rglob('*'):
  if p.is_symlink():raise ValueError('Source symlink')
  if p.is_file():result[p.relative_to(root).as_posix()]=sha(p.read_bytes())
 return result
def load(path):return json.loads(path.read_text())
def digest(rows):return sha(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode())
old,new=inv(base),inv(root)
assert len(old)==1516 and len(new)==1519 and len([p for p in new if p.endswith('.php')])==513
modified={p for p in old if old[p]!=new.get(p)}
added=set(new)-set(old)
assert not set(old)-set(new) and len(modified)==10 and len(added)==3
assert 'app/config/release-manifest.php' in modified
assert digest(old)=='4f839cec9cb6c1896cb3bb7fc89823697cee46d3309905e4a29f67efaf0f4411'
assert digest(new)=='4d46d2df39ad7386a05d37b69ec37fd49dadf78a361c19100f98ee8bb8c8293b'
for suite in ('public-parity','runtime-authorities'):
 folder=evidence/('v3712-qa-'+suite)
 assert load(folder/'candidate-root.json')==new
 assert load(folder/'recovered-root.json')==old
 l=load(folder/'php80-lint.json')
 assert l['total']==l['passed']==513 and not l['failed'] and 80000<=l['php_version_id']<80100
 assert load(folder/'assembly.json')==load(work/'assembly.json')
public=evidence/'v3712-qa-public-parity';runtime=evidence/'v3712-qa-runtime-authorities'
http=load(public/'http-report.json')
assert http['http_passed']==http['http_total']==http['sitemap_entries']==749 and http['server_errors_absent'] and http['sql_render_checks']==6
smoke=load(public/'smoke-http-report.json')
assert smoke['http_passed']==smoke['http_total']==18 and smoke['server_errors_absent'] and smoke['sql_render_checks']==6 and len(smoke['sql_api_checks'])==3 and all(x['passed'] for x in smoke['sql_api_checks'])
browser=load(public/'browser-report.json')
assert browser['passed']==browser['total']==18 and all(x['passed'] and x['dom_equal'] for x in browser['rows'])
cut=load(runtime/'cutover-report.json')
assert cut['passed'] and all(x['passed'] for x in cut['phases']) and sum(x['assertions'] for x in cut['phases'])==83
auth=load(runtime/'admin-http-report.json')
assert auth['passed'] and auth['actual_php_auth'] and len(auth['checks'])==21
manifest=(root/'app/config/release-manifest.php').read_text()
assert "'version'=>'3.7.12'" in manifest and "'channel'=>'stable'" in manifest
patch={p:(root/p).read_bytes() for p in sorted(modified|added)}
restore={p:(base/p).read_bytes() for p in sorted(modified)}
# Pure in-memory mapping proof, never touch a deployed filesystem.
assert {**old,**{p:sha(raw) for p,raw in patch.items()}}==new
reverted={**new,**{p:sha(raw) for p,raw in restore.items()}}
assert {p:h for p,h in reverted.items() if p not in added}==old
out.mkdir()
def write_json(name,value):(out/name).write_text(json.dumps(value,ensure_ascii=False,indent=2)+'\n',encoding='utf-8')
def zipout(name,files):
 dest=out/name
 with zipfile.ZipFile(dest,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=6,allowZip64=False) as z:
  for path,raw in sorted(files.items()):
   q=pathlib.PurePosixPath(path)
   assert not q.is_absolute() and '..' not in q.parts and '\\' not in path
   i=zipfile.ZipInfo(path,(2026,12,11,0,0,0));i.create_system=0;i.external_attr=0x20;i.compress_type=zipfile.ZIP_DEFLATED
   z.writestr(i,raw,compress_type=zipfile.ZIP_DEFLATED,compresslevel=6)
 with zipfile.ZipFile(dest) as z:
  assert z.testzip() is None and z.namelist()==sorted(files)
  for info in z.infolist():
   assert info.create_system==0 and info.compress_type==zipfile.ZIP_DEFLATED and not info.extra and z.read(info)==files[info.filename]
 return dest
zipout('PATCH-ROOT-NON-INSTALLARE.zip',patch)
zipout('RIPRISTINO-SORGENTI-v3.7.11.zip',restore)
write_json('BASELINE-SHA256.json',{'files':[{'path':p,'sha256':h} for p,h in sorted(old.items())],'must_be_absent':sorted(added)})
write_json('MANIFEST-VERIFICA.json',{'version':'3.7.12','installazione_autorizzata':False,'baseline':'3.7.11-recovered','commit':os.environ['GITHUB_SHA'],'run_id':os.environ['GITHUB_RUN_ID'],'baseline_sha256':digest(old),'candidate_sha256':digest(new),'modified':sorted(modified),'added':sorted(added),'removed':[],'changes':[{'path':p,'before':old.get(p),'after':new[p]} for p in sorted(patch)],'rollback_restores':sorted(restore),'rollback_new_files_not_referenced':sorted(added),'new_ddl':False,'filesystem_cleanup':False,'new_next_catalog_public':False,'production_verified':False})
# Reuse the read-only Windows baseline verification script from the prior kit.
legacy=(repo/'engine/release/package-stable-release.py').read_text()
match=re.search(r'(?ms)^ps=r"""(.*?)^"""',legacy)
if not match:raise ValueError('Windows verifier anchor missing')
(out/'VERIFICA-BASELINE.ps1').write_text(match.group(1),encoding='utf-8-sig')
(out/'PREFLIGHT-POSTCHECK.sql').write_bytes((repo/'engine/release/v3712-preflight.sql').read_bytes())
(out/'REQUISITI-AGGIORNAMENTO.md').write_bytes((repo/'engine/release/v3712-upgrade-requirements.md').read_bytes())
(out/'LEGGIMI-PRIMA.txt').write_text(
 'DealFinder v3.7.12 - KIT DI VERIFICA, NON INSTALLARE\n'
 'Generato da QA sintetica. Nessuna autorizzazione al deploy.\n'
 '13 file sorgente: 10 sostituzioni e 3 aggiunte. Nessun DDL e nessuna modifica ai dati.\n'
 'La pulizia automatica dei residui non è implementata. I nuovi filtri Next.js sono solo nel sorgente di sviluppo.\n'
 'Il ripristino contiene i 10 sorgenti originali della v3.7.11 recuperata, non quelli pre-DDL.\n'
 'Non alterare marker, lock, configurazioni private, tabelle o dati. I 3 nuovi file non sono referenziati dopo il ripristino dei sorgenti.\n'
 'Richiesta ulteriore verifica del perimetro e del backup di produzione prima di un rilascio autorizzato.\n',encoding='utf-8')
for name,obj in [('QA-HTTP.json',http),('QA-BROWSER.json',browser),('QA-CUTOVER.json',cut),('QA-ADMIN.json',auth)]:
 write_json(name,obj)
(out/'SHA256SUMS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in sorted(out.iterdir()) if p.is_file()),encoding='utf-8')
dest=zipout('DealFinder-v3.7.12-KIT-VERIFICA.zip',{p.name:p.read_bytes() for p in out.iterdir() if p.is_file()})
print('PASS verification-only package:',len(patch),'source files,',len(restore),'restore files, CRC and DOS DEFLATE, SHA256',sha(dest.read_bytes()))
