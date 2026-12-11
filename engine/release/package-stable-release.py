#!/usr/bin/env python3
"""Build a distributable stable kit only from exact ROOT and successful same-run QA evidence."""
import hashlib,json,os,pathlib,subprocess,sys,zipfile
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_RELEASE_GATES_PASSED')!='YES':raise SystemExit('Release package job only')
repo=pathlib.Path(__file__).resolve().parents[2]
work=pathlib.Path(sys.argv[1]).resolve();evidence=pathlib.Path(sys.argv[2]).resolve();out=pathlib.Path(sys.argv[3]).resolve()
base=work/'baseline';root=work/'df-runtime-wiring-candidate'
sha=lambda b:hashlib.sha256(b).hexdigest()
def inv(r):
    files={}
    for p in r.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected source symlink')
        if p.is_file():files[p.relative_to(r).as_posix()]=sha(p.read_bytes())
    return files
def digest(rows):return sha(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode())
def load(folder,name):return json.loads((evidence/folder/name).read_text())
full='dealfinder-v3.7.11-full-root-qa';smoke='dealfinder-v3.7.11-full-root-smoke';cut='dealfinder-v3.7.11-cutover-report'
old=inv(base);new=inv(root);delta={p:h for p,h in new.items() if old.get(p)!=h}
expected='f3b89863be8fba94120e5c6533baf7596a11fe9255f928bd6d013b6696d69a2d'
assert len(old)==1501 and len(new)==1516 and len(delta)==38 and not old.keys()-new.keys()
assert digest(old)=='0e85b85a465d86f80e03faae3a967d9f80e71a31746111b212f4244d83314ea8' and digest(new)==expected
assert digest(delta)=='90150328c274138e3223ec6fad0285b7e785486a2262a02065ff002439bcaf7f'
for f in [full,smoke,cut]:
    a=load(f,'assembly.json');assert a['candidate_digest']==expected and a['channel']=='stable' and a['delta_files']==38
http=load(full,'http-report.json');assert http['http_passed']==http['http_total']==749 and http['server_errors_absent'] and http['sql_render_checks']==6 and http['sitemap_entries']==749
h=load(smoke,'smoke-http-report.json');assert h['http_passed']==h['http_total']==18 and h['server_errors_absent'] and h['sql_render_checks']==6 and all(x['passed'] for x in h['sql_api_checks'])
b=load(smoke,'browser-report.json');assert b['passed']==b['total']==18 and all(x['passed'] and x['dom_equal'] for x in b['rows'])
for f in [full,cut]:
    l=load(f,'php80-lint.json');assert l['total']==l['passed']==510 and not l['failed'] and not l['source_drift'] and l['candidate_digest']==expected and 80000<=l['php_version_id']<80100
c=load(cut,'cutover-report.json');assert c['passed'] and [x['phase'] for x in c['phases']]==['activate','mysql-consumers','rollback','legacy-consumers','reactivate','reactivated'] and all(x['passed'] for x in c['phases']) and sum(x['assertions'] for x in c['phases'])==83
out.mkdir(parents=True,exist_ok=False)
def j(name,obj):(out/name).write_text(json.dumps(obj,indent=2,ensure_ascii=False)+'\n',encoding='utf-8')
def zipout(name,files):
    p=out/name
    with zipfile.ZipFile(p,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=6,allowZip64=False) as z:
        for path,raw in sorted(files.items()):
            q=pathlib.PurePosixPath(path);assert not q.is_absolute() and '..' not in q.parts and '\\' not in path
            i=zipfile.ZipInfo(path,(2026,12,11,0,0,0));i.create_system=0;i.external_attr=0x20;i.compress_type=zipfile.ZIP_DEFLATED
            z.writestr(i,raw,compress_type=zipfile.ZIP_DEFLATED,compresslevel=6)
    with zipfile.ZipFile(p) as z:
        assert z.testzip() is None and len(z.infolist())==len(files)
        assert all(z.read(path)==raw for path,raw in files.items())
    return p
patch={p:(root/p).read_bytes() for p in delta}
rollback={p:(base/p).read_bytes() for p in delta if p in old}
added=sorted(set(delta)-set(old))
assert len(added)==15 and len(rollback)==23
assert {**old,**{p:sha(v) for p,v in patch.items()}}==new
restored={**new,**{p:sha(v) for p,v in rollback.items()}}
for p in added:del restored[p]
assert restored==old
zipout('DealFinder-v3.7.11-PATCH-ROOT.zip',patch)
zipout('DealFinder-v3.7.11-ROLLBACK-ROOT-PRE-DDL.zip',rollback)
markers={'app/config/.df-runtime-sql-ledger':b'DF_RUNTIME_SQL_V1\n','app/config/.df-creators-token-sql':b'DF_CREATORS_TOKEN_SQL_V1\n','app/config/.df-discovery-sql':b'DF_DISCOVERY_SQL_V1\n'}
zipout('MARKER-ROOT-SOLO-DOPO-DDL.zip',markers)
j('BASELINE-SHA256.json',{'files':[{'path':p,'sha256':h} for p,h in sorted(old.items())],'must_be_absent':added+sorted(markers)})
j('REVIEW-MANIFEST.json',{'version':'3.7.11','channel':'stable','baseline_digest':digest(old),'candidate_digest':digest(new),'delta_digest':digest(delta),'changes':[{'path':p,'before':old.get(p),'after':delta[p]} for p in sorted(delta)]})
j('REPORT-RILASCIO.json',{'version':'3.7.11','git_commit':os.environ['GITHUB_SHA'],'github_run_id':os.environ['GITHUB_RUN_ID'],'gates':'all four same-run workflow jobs succeeded','candidate_digest':expected,'files':38,'php80':510,'http':749,'browser':18,'browser_exact_pixels':b.get('exact_pixels'),'cutover_assertions':89,'stable_capability_assertions':4,'sql_activation':'explicit maintenance only, not executed on production','rollback_scope':'code before DDL only; use operational rollback after activation','remove_on_rollback':added,'production_verified':False})
for folder,name,dest in [(full,'http-report.json','QA-HTTP.json'),(smoke,'browser-report.json','QA-BROWSER.json'),(cut,'cutover-report.json','QA-CUTOVER.json'),(cut,'php80-lint.json','QA-PHP80.json')]:
    j(dest,load(folder,name))
migrations=['runtime-protection','api-cache','runtime-authority','creators-token-cache','creators-token-authority','discovery-registry','public-comparator']
ddl='-- DealFinder v3.7.11. Eseguire SOLO dopo preflight Admin positivo e con pausa writer attiva.\n-- DDL MySQL non atomico nel suo complesso. Al primo errore fermarsi; non ripetere o cancellare tabelle.\n'
for name in migrations:
    raw=(repo/'engine/migrations/mysql'/f'{name}-candidate-NOT-FOR-DEPLOY.sql').read_text()
    ddl+='\n'+'\n'.join(line for line in raw.splitlines() if not line.startswith('--'))+'\n'
ddl+="\nINSERT INTO df_runtime_authority (id,schema_version,authority,revision) VALUES (1,1,'legacy',1);\n"
assert ddl.count('CREATE TABLE ')==12 and 'DROP TABLE' not in ddl.upper()
(out/'PREPARAZIONE-SQL-SOLO-DOPO-PREFLIGHT.sql').write_text(ddl,encoding='utf-8')
tables=['df_runtime_authority','df_runtime_rate_scope','df_runtime_rate_bucket','df_runtime_circuit','df_api_cache','df_api_cache_maintenance','df_creators_token_authority','df_creators_token_cache','df_discovery_registry','df_public_comparator_cache','df_public_comparator_event_state','df_public_comparator_events']
quoted=','.join("'"+t+"'" for t in tables)
pre=f"""-- SOLA LETTURA. Selezionare my_dealfinder in phpMyAdmin.
SELECT CASE WHEN DATABASE()='my_dealfinder' THEN 'PASS' ELSE 'BLOCK' END AS database_atteso,
VERSION() AS versione_mysql,
CASE WHEN (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' AND ENGINE='InnoDB' AND TABLE_NAME IN ('df_cache_snapshots','df_cache_operational_state','df_users_audit_log'))=3 THEN 'PASS' ELSE 'BLOCK' END AS tabelle_esistenti,
CASE WHEN (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ({quoted}))=0 THEN 'PASS' ELSE 'BLOCK' END AS nuove_tabelle_assenti,
CASE WHEN (SELECT COUNT(*) FROM df_users_audit_log WHERE event_type IN ('runtime.authority.activate','runtime.token.authority.activate','runtime.discovery.authority.activate'))=0 THEN 'PASS' ELSE 'BLOCK' END AS attivazioni_assenti;
"""
(out/'PRECHECK.sql').write_text(pre,encoding='utf-8')
post=f"""-- SOLA LETTURA, DOPO le tre attivazioni Admin, durante la pausa.
SELECT CASE WHEN (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB' AND TABLE_TYPE='BASE TABLE' AND TABLE_NAME IN ({quoted}))=12 THEN 'PASS' ELSE 'BLOCK' END AS tabelle_verificate;
SELECT id,schema_version,authority,revision FROM df_runtime_authority;
SELECT COUNT(*) AS token_authority_rows FROM df_creators_token_authority;
SELECT COUNT(*) AS discovery_domains FROM df_discovery_registry;
SELECT event_type,COUNT(*) AS eventi FROM df_users_audit_log WHERE event_type IN ('runtime.authority.activate','runtime.token.authority.activate','runtime.discovery.authority.activate','runtime.token.legacy.invalidate') GROUP BY event_type ORDER BY event_type;
"""
(out/'POSTCHECK.sql').write_text(post,encoding='utf-8')
# Read-only Windows verification; no site paths or private data extracted.
ps=r"""param([string]$BackupZip)
$ErrorActionPreference='Stop'
if (-not $BackupZip) {$BackupZip=Read-Host 'Percorso ZIP backup fresco'}
Add-Type -AssemblyName System.IO.Compression.FileSystem
$m=Get-Content -Raw -LiteralPath (Join-Path $PSScriptRoot 'BASELINE-SHA256.json') | ConvertFrom-Json
$z=[System.IO.Compression.ZipFile]::OpenRead((Resolve-Path -LiteralPath $BackupZip).Path)
try {
 $entries=New-Object 'System.Collections.Generic.Dictionary[string,System.IO.Compression.ZipArchiveEntry]' ([System.StringComparer]::Ordinal)
 foreach($e in $z.Entries){if($e.FullName.EndsWith('/')){continue};if($entries.ContainsKey($e.FullName)){throw 'Percorso ZIP duplicato'};$entries.Add($e.FullName,$e)}
 $roots=@($entries.Keys | Where-Object {$_ -eq 'app/bootstrap.php' -or $_.EndsWith('/app/bootstrap.php')})
 if($roots.Count -ne 1){throw 'ROOT non univoca'}
 $prefix=$roots[0].Substring(0,$roots[0].Length-'app/bootstrap.php'.Length)
 $bad=0
 foreach($row in $m.files){
  $n=$prefix+[string]$row.path
  if(-not $entries.ContainsKey($n)){Write-Host ('MANCANTE: '+$row.path);$bad++;continue}
  $s=$entries[$n].Open();try{$h=(Get-FileHash -InputStream $s -Algorithm SHA256).Hash.ToLowerInvariant()}finally{$s.Dispose()}
  if($h -ne [string]$row.sha256){Write-Host ('DIVERSO: '+$row.path);$bad++}
 }
 foreach($n in $m.must_be_absent){if($entries.ContainsKey($prefix+$n)){Write-Host ('PRESENTE INASPETTATAMENTE: '+$n);$bad++}}
 if($bad){Write-Host ('BLOCK: '+$bad+' anomalie');exit 1}
 Write-Host ('PASS: '+$m.files.Count+' sorgenti/asset identici; restano i controlli live')
}finally{$z.Dispose()}
"""
(out/'VERIFICA-BASELINE.ps1').write_text(ps,encoding='utf-8-sig')
readme=(repo/'engine/release/v3711-installation-guide.md').read_bytes()
(out/'LEGGIMI-PRIMA.md').write_bytes(readme)
(out/'SHA256SUMS.txt').write_text(''.join(sha(p.read_bytes())+'  '+p.name+'\n' for p in sorted(out.iterdir()) if p.is_file()),encoding='utf-8')
files={p.name:p.read_bytes() for p in out.iterdir() if p.is_file()}
p=zipout('DealFinder-v3.7.11-KIT-RILASCIO.zip',files)
print('PASS stable release kit',sha(p.read_bytes()),p.stat().st_size)
