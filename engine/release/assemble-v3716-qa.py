#!/usr/bin/env python3
"""Reconstruct the exact delivered v3.7.15 ROOT and the v3.7.16 candidate."""
import hashlib,json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3716_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
source=pathlib.Path(sys.argv[1]).resolve();work=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.exists() or work.name!='df-v3713-qa':
    raise RuntimeError('Fresh disposable workspace required')
def run(path,*args):subprocess.run([sys.executable,str(repo/path),*map(str,args)],check=True)
def inventory(root):
    out={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():out[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return out
def digest(rows):return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
run('engine/release/assemble-v3715-qa.py',source,work)
root=work/'df-runtime-wiring-candidate';old=inventory(root)
assert old==json.loads((work/'v3715-candidate-root.json').read_text())
assert len(old)==1525 and digest(old)=='c79d557d35cecf10b0216346d2131c021c62aed75a37a0121a1cf69a7bc2c3da'
shutil.copytree(root,work/'v3715-baseline')
run('engine/patches/v3716-residual-admin-wiring.py',root)
run('engine/patches/v3716-cache-lock-wiring.py',root)
new=inventory(root)
assert new==json.loads((work/'v3716-candidate-root.json').read_text())
changed={p for p in old if old[p]!=new.get(p)}
expected={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','app/modules/search-engine/services/FileCache.php'}
added={'app/services/ExpiredLegacyCacheRetirement.php','app/services/LegacyStateReconciliation.php','app/services/CacheLockPool.php'}
assert changed==expected and set(new)-set(old)==added and not set(old)-set(new)
assert len(new)==1528 and sum(p.endswith('.php') for p in new)==522
(work/'v3716-baseline.json').write_text(json.dumps(old,sort_keys=True,indent=2)+'\n')
report={'version':'3.7.16','baseline_version':'3.7.15','baseline_sha256':digest(old),'candidate_sha256':digest(new),'baseline_files':1525,'candidate_files':1528,'php_files':522,'modified':sorted(changed),'added':sorted(added),'removed':[],'synthetic_only':True,'new_ddl':False,'public_page_templates_changed':False,'production_deployed':False,'release_certified':False}
(work/'v3716-assembly.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
