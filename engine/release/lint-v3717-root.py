#!/usr/bin/env python3
"""PHP 8.0 syntax gate for the exact v3.7.17 candidate ROOT."""
import json,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3717_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise ValueError('Invalid candidate')
files=sorted(p for p in root.rglob('*.php') if p.is_file() and not p.is_symlink())
if len(files)!=522:raise ValueError('Expected exactly 522 PHP files')
version=subprocess.check_output(['php','-r','echo PHP_VERSION_ID;'],text=True).strip()
if not version.isdigit() or not 80000<=int(version)<80100:raise ValueError('PHP 8.0 required')
failed=[]
for p in files:
    result=subprocess.run(['php','-l',str(p)],stdout=subprocess.PIPE,stderr=subprocess.STDOUT,text=True)
    if result.returncode:failed.append({'path':p.relative_to(root).as_posix(),'output':result.stdout[-1000:]})
report={'total':len(files),'passed':len(files)-len(failed),'failed':failed,'php_version_id':int(version),'candidate':'3.7.17','synthetic_only':True}
(root.parent/'v3717-php80-lint.json').write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print(json.dumps(report));assert not failed
