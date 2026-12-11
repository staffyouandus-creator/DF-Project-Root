#!/usr/bin/env python3
"""Lint exact reviewed candidate PHP bytes before fixture mutation."""
import hashlib,json,pathlib,subprocess,sys
work=pathlib.Path(sys.argv[1]).resolve()
root=work/'df-runtime-wiring-candidate'
manifest=json.loads((work/'php-source-manifest.json').read_text())
version=int(subprocess.check_output(['php','-r','echo PHP_VERSION_ID;'],text=True))
assert 80000<=version<80100,version
assert len(manifest)==513
fail=[]
for name,expected in manifest.items():
 p=root/name
 if not p.is_file() or p.is_symlink() or p.resolve()!=p or hashlib.sha256(p.read_bytes()).hexdigest()!=expected:
  fail.append(name);continue
 if subprocess.run(['php','-l',str(p)],capture_output=True).returncode:fail.append(name)
report={'total':len(manifest),'passed':len(manifest)-len(fail),'failed':fail,'php_version_id':version}
(work/'php80-lint.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
assert not fail
