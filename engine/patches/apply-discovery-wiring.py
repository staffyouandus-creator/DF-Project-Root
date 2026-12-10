#!/usr/bin/env python3
"""Actual-source residual overlay. Isolated candidate only."""
import base64,hashlib,json,pathlib,subprocess,sys,zlib
here=pathlib.Path(__file__).resolve().parent
root=pathlib.Path(sys.argv[1]).resolve()
if not root.is_dir() or root.name!='df-residual-candidate':
    raise SystemExit('Explicit disposable candidate directory required')
m=json.loads((here/'discovery-wiring.json').read_text())
raw=zlib.decompress(base64.b64decode((here/'discovery-wiring.patch.zlib.b64').read_text().strip(),validate=True))
sha=lambda b:hashlib.sha256(b).hexdigest()
if sha(raw)!=m['patch_sha256']:raise SystemExit('Discovery overlay digest mismatch')
for row in m['files']:
    p=root/row['path']
    if not p.is_file() or p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!=row['before']:
        raise SystemExit('Discovery source mismatch: '+row['path'])
subprocess.run(['patch','--batch','--forward','-p1'],input=raw,cwd=root,check=True)
for row in m['files']:
    p=root/row['path']
    if sha(p.read_bytes())!=row['after']:raise SystemExit('Discovery output mismatch')
    subprocess.run(['php','-l',str(p)],check=True)
print('PASS exact ROOT discovery/comparator wiring, candidate only')
