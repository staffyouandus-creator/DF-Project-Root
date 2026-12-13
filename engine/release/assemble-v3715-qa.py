#!/usr/bin/env python3
"""Reconstruct the exact delivered v3.7.14 ROOT and the v3.7.15 candidate."""
import hashlib,json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3715_DISPOSABLE')!='YES':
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
run('engine/release/assemble-v3714-qa.py',source,work)
root=work/'df-runtime-wiring-candidate';old=inventory(root)
assert old==json.loads((work/'v3714-candidate-root.json').read_text())
assert len(old)==1525 and digest(old)=='033fff15a17a6e6bcce5d3f3c4e773f0a767f0e23494caeb926296aa49302f5d'
shutil.copytree(root,work/'v3714-baseline')
run('engine/patches/v3715-vault-cutover-wiring.py',root)
new=inventory(root)
assert new==json.loads((work/'v3715-candidate-root.json').read_text())
changed={p for p in old if old[p]!=new.get(p)}
expected={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminSettingsRenderer.php','app/modules/admin/CreatorsVaultAdmin.php','app/modules/search-engine/services/CreatorsCredentials.php','app/services/CreatorsVaultRepository.php','admin/index.php'}
assert changed==expected and set(old)==set(new) and sum(p.endswith('.php') for p in new)==519
(work/'v3715-baseline.json').write_text(json.dumps(old,sort_keys=True,indent=2)+'\n')
report=json.loads((work/'v3715-assembly.json').read_text())
assert report['baseline_sha256']==digest(old) and report['candidate_sha256']==digest(new)
report.update(version='3.7.15',baseline_version='3.7.14',baseline_files=1525,candidate_files=1525,php_files=519,synthetic_only=True,new_ddl=False,public_page_templates_changed=False)
(work/'v3715-assembly.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
