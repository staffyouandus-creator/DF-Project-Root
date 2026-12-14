#!/usr/bin/env python3
"""Assemble the exact stable v3.7.17 ROOT and apply the cumulative v3.7.18 Admin UI overlay."""
import hashlib,json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3718_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
source=pathlib.Path(sys.argv[1]).resolve()
work=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.exists() or work.name!='df-v3713-qa':
    raise RuntimeError('Fresh disposable workspace required')
def run(path,*args):
    subprocess.run([sys.executable,str(repo/path),*map(str,args)],check=True)
def inventory(root):
    out={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():out[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return out
def digest(rows):
    return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
run('engine/release/assemble-v3717-qa.py',source,work)
root=work/'df-runtime-wiring-candidate'
old=inventory(root)
expected_old=json.loads((work/'v3717-candidate-root.json').read_text(encoding='utf-8'))
assert old==expected_old and len(old)==1528
baseline_sha=digest(old)
assert baseline_sha=='e9f43866dbe692579a1c91c97eeb463f5169e8fc2585d47d0af65798ac88542d'
v3717=json.loads((work/'v3717-assembly.json').read_text(encoding='utf-8'))
assert v3717['candidate_sha256']==baseline_sha and v3717['version']=='3.7.17'
shutil.copytree(root,work/'v3717-baseline')
run('engine/patches/v3718-admin-ui.py',root)
new=inventory(root)
changed={p for p in old if old[p]!=new.get(p)}
expected_changed={
    'app/config/release-manifest.php',
    'app/modules/admin/AdminController.php',
    'app/modules/admin/AdminScreen.php',
    'admin/assets/ui/admin-compact-v37080.js',
}
expected_added={'admin/assets/ui/admin-standardization-v3718.css'}
assert changed==expected_changed and set(new)-set(old)==expected_added and not set(old)-set(new)
assert len(new)==1529 and sum(p.endswith('.php') for p in new)==522
assert "'version'=>'3.7.18'" in (root/'app/config/release-manifest.php').read_text(encoding='utf-8')
assert "$m['version']==='3.7.18'&&$m['channel']==='stable'" in (root/'app/modules/admin/AdminController.php').read_text(encoding='utf-8')
# All public routes, templates, APIs, and data services are byte-identical.
for path in old:
    if path.startswith(('search/','compare/','blog/','hub/','categorie/','collezioni/','api/','app/modules/search-engine/','app/services/')):
        assert old[path]==new[path], 'Unexpected public/API/service change: '+path
(work/'v3718-baseline.json').write_text(json.dumps(old,sort_keys=True,indent=2)+'\n',encoding='utf-8')
(work/'v3718-candidate-root.json').write_text(json.dumps(new,sort_keys=True,indent=2)+'\n',encoding='utf-8')
report={
    'version':'3.7.18',
    'baseline_version':'3.7.17',
    'baseline_sha256':baseline_sha,
    'candidate_sha256':digest(new),
    'baseline_files':len(old),
    'candidate_files':len(new),
    'php_files':sum(p.endswith('.php') for p in new),
    'modified':sorted(changed),
    'added':sorted(expected_added),
    'removed':[],
    'synthetic_only':True,
    'new_ddl':False,
    'database_authority_changed':False,
    'public_page_templates_changed':False,
    'public_routes_and_services_byte_identical':True,
    'production_deployed':False,
    'release_certified':False
}
(work/'v3718-assembly.json').write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print(json.dumps(report,ensure_ascii=False))
