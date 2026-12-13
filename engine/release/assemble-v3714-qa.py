#!/usr/bin/env python3
"""Assemble the cumulative v3.7.14 candidate from exact v3.7.13 sources.
Laboratory only; no live data, DDL, activation, packaging or deployment."""
import hashlib,json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3714_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
source=pathlib.Path(sys.argv[1]).resolve();work=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.exists() or work.name!='df-v3713-qa':
    raise ValueError('Fresh disposable workspace required (historical fixture name)')
def run(path,*args):
    subprocess.run([sys.executable,str(repo/path),*map(str,args)],check=True)
def inventory(root):
    rows={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():rows[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return rows
def digest(rows):
    return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
def swap(path,old,new):
    s=path.read_text(encoding='utf-8')
    if s.count(old)!=1:raise RuntimeError('Version anchor mismatch: '+path.name)
    path.write_text(s.replace(old,new,1),encoding='utf-8')
run('engine/release/assemble-v3713-qa.py',source,work)
root=work/'df-runtime-wiring-candidate';old=inventory(root)
assert len(old)==1522 and digest(old)=='93665f2e3e7f3be681c08991141055c458353b0924a696aa7c0c351f6221d0b6'
assert old==json.loads((work/'v3713-candidate-root.json').read_text())
shutil.copytree(root,work/'v3713-baseline')
run('engine/patches/v3714-public-page-cache-wiring.py',root)
run('engine/patches/v3714-public-page-admin-wiring.py',root)
swap(root/'app/config/release-manifest.php',"'version'=>'3.7.13'","'version'=>'3.7.14'")
swap(root/'app/modules/admin/AdminController.php',"$m['version']==='3.7.13'&&$m['channel']==='stable'","$m['version']==='3.7.14'&&$m['channel']==='stable'")
new=inventory(root)
modified={p for p in old if old[p]!=new.get(p)}
added=set(new)-set(old)
assert modified=={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','app/services/DiscoveryPersistence.php','app/modules/search-engine/services/PublicPagePriceFallback.php'}
assert added=={'app/services/SqlPublicPageCache.php','app/services/PublicPageCacheDrain.php','app/services/PublicPageCacheTransition.php'}
assert not set(old)-set(new) and len(new)==1525 and sum(p.endswith('.php') for p in new)==519
for name,rows in [('v3714-baseline',old),('v3714-candidate-root',new)]:
    (work/(name+'.json')).write_text(json.dumps(rows,sort_keys=True,indent=2)+'\n',encoding='utf-8')
report={'version':'3.7.14','baseline_version':'3.7.13','baseline_sha256':digest(old),'candidate_sha256':digest(new),'baseline_files':len(old),'candidate_files':len(new),'php_files':519,'modified':sorted(modified),'added':sorted(added),'removed':[],'synthetic_only':True,'release_certified':False,'production_deployed':False,'new_ddl':False,'public_page_templates_changed':False}
(work/'v3714-assembly.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
