#!/usr/bin/env python3
"""Build a disposable comparison between recovered v3.7.11 and v3.7.12."""
import hashlib,json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_FULL_ROOT_DISPOSABLE')!='YES':
 raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
src=pathlib.Path(sys.argv[1]).resolve(); work=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.exists():raise ValueError('Fresh fixture required')
def run(path,*args):
 subprocess.run([sys.executable,str(repo/path),*map(str,args)],check=True)
original=work.with_name(work.name+'-source')
run('engine/release/assemble-verified-root.py',src,original)
source=original/'df-runtime-wiring-candidate'
run('engine/patches/apply-v3711-production-recovery.py',source)
work.mkdir()
base=work/'baseline'; candidate=work/'df-runtime-wiring-candidate'
shutil.copytree(source,base);shutil.copytree(source,candidate)
manifest=work/'recovered-root.json'
run('engine/release/check-v3712-root-delta.py','capture',candidate,manifest)
run('engine/patches/apply-v3712-admin-inventory.py',candidate)
run('engine/patches/apply-v3712-version-alignment.py',candidate)
run('engine/release/check-v3712-root-delta.py','verify',candidate,manifest)
def inv(root):
 return {p.relative_to(root).as_posix():hashlib.sha256(p.read_bytes()).hexdigest() for p in sorted(root.rglob('*')) if p.is_file()}
old=inv(base);new=inv(candidate)
php={p:h for p,h in new.items() if p.endswith('.php')}
assert len(old)==1516 and len(new)==1519 and len(php)==513
report={'schema':1,'product':'DealFinder','target':'3.7.12','baseline':'3.7.11-recovered','synthetic_only':True,'release_certified':False,'baseline_files':len(old),'candidate_files':len(new),'modified':sorted(p for p in old if old[p]!=new[p]),'added':sorted(set(new)-set(old)),'php_lint':len(php)}
(work/'assembly.json').write_text(json.dumps(report,indent=2)+'\n')
(work/'php-source-manifest.json').write_text(json.dumps(php,sort_keys=True,indent=2)+'\n')
(work/'candidate-root.json').write_text(json.dumps(new,sort_keys=True)+'\n')
print(json.dumps(report))
