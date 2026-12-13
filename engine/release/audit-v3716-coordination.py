#!/usr/bin/env python3
"""Static lock census of the exact sanitized release; no live files or payloads."""
import hashlib,json,os,pathlib,re,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3716_DISPOSABLE')!='YES':raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
assert root.is_relative_to(temp) and root.name=='df-runtime-wiring-candidate'
expected=json.loads((root.parent/'v3715-candidate-root.json').read_text())
actual={}
for p in root.rglob('*'):
    if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
    if p.is_file():actual[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
assert actual==expected and len(actual)==1525
assert hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(actual.items())).encode()).hexdigest()=='c79d557d35cecf10b0216346d2131c021c62aed75a37a0121a1cf69a7bc2c3da'
patterns={
 'cache_acquire':r'\b(?:acquireLock|lockPath)\s*\(',
 'cache_release':r'\breleaseLock\s*\(',
 'flock':r'\bflock\s*\(',
 'mysql_named_lock':r'\b(?:GET_LOCK|RELEASE_LOCK|IS_USED_LOCK|IS_FREE_LOCK|RELEASE_ALL_LOCKS)\s*\(',
 'writer_fence':r'\bDF_PortalWriter(?:Barrier|Admission)::',
 'business_lock_owner':r'\bDF_PortalBusinessLockOwner::',
 'coordination_name':r'\.(?:lock|gate|retry)\b|\.cleanup-state|\.mutation-state',
 'unlink':r'\bunlink\s*\('
}
report={'baseline':'3.7.15','source_hash':hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(actual.items())).encode()).hexdigest(),'static_only':True,'live_deletion_authorized':False,'files':[]}
for name in sorted(actual):
    if not name.endswith('.php') or not name.startswith(('app/','admin/','api/','cron/')):continue
    if '/vendor/' in name or '/config/' in name:continue
    # Output only source path, line numbers and matching categories, never line text.
    if not re.fullmatch(r'[A-Za-z0-9_./-]+',name):continue
    src=(root/name).read_text(encoding='utf-8',errors='strict')
    hits={k:[i for i,line in enumerate(src.splitlines(),1) if re.search(pat,line,re.I)] for k,pat in patterns.items()}
    if not any(hits[k] for k in patterns if k!='unlink'):continue
    report['files'].append({'path':name,'sha256':actual[name],'hits':{k:v for k,v in hits.items() if v}})
report['counts']={k:sum(len(f['hits'].get(k,[])) for f in report['files']) for k in patterns}
# Preserve the exact FileCache method signatures for the next design stage;
# paths and call-site counts are not proof that all runtime consumers are fenced.
assert any(f['path']=='app/modules/search-engine/services/FileCache.php' for f in report['files'])
(root.parent/'v3716-coordination-census.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps({'files':len(report['files']),'counts':report['counts'],'deletion_authorized':False}))
