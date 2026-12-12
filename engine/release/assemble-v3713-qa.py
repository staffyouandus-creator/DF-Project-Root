#!/usr/bin/env python3
"""Rebuild exact v3.7.12 ROOT, then apply the v3.7.13 Product Detail overlay."""
import json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_FULL_ROOT_DISPOSABLE')!='YES' or os.getenv('DF_V3713_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
source=pathlib.Path(sys.argv[1]).resolve();work=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.exists():raise ValueError('Fresh disposable work directory required')
def run(path,*args):subprocess.run([sys.executable,str(repo/path),*map(str,args)],check=True)
run('engine/release/assemble-v3712-qa.py',source,work)
root=work/'df-runtime-wiring-candidate'
# assemble-v3712-qa already integrates apply-v3712-version-alignment.py and
# checks the exact delivered 13-file v3.7.12 delta before returning.
shutil.copytree(root,work/'v3712-baseline')
run('engine/patches/apply-v3713-product-detail.py',root)
run('engine/patches/v3713-creators-vault-key-isolation.py',root)
run('engine/release/check-v3713-root-delta.py',root,work/'v3713-baseline.json')
rows=json.loads((work/'v3713-candidate-root.json').read_text(encoding='utf-8'))
php={p:h for p,h in rows.items() if p.endswith('.php')}
(work/'v3713-php-source-manifest.json').write_text(json.dumps(php,sort_keys=True,indent=2)+'\n',encoding='utf-8')
report=json.loads((work/'v3713-assembly.json').read_text(encoding='utf-8'))
report['synthetic_only']=True;report['release_certified']=False
(work/'v3713-assembly.json').write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print(json.dumps(report))
