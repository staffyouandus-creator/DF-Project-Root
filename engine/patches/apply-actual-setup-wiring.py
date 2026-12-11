#!/usr/bin/env python3
"""Actual-source protected SQL setup overlay, disposable candidate only."""
import base64,hashlib,json,pathlib,subprocess,sys,zlib
here=pathlib.Path(__file__).resolve().parent
root=pathlib.Path(sys.argv[1]).resolve()
if not root.is_dir() or root.name!='df-runtime-wiring-candidate':raise SystemExit('Explicit disposable ROOT required')
m=json.loads((here/'actual-setup-wiring.json').read_text())
raw=zlib.decompress(base64.b64decode((here/'actual-setup-wiring.patch.zlib.b64').read_text().strip(),validate=True))
sha=lambda b:hashlib.sha256(b).hexdigest()
if sha(raw)!=m['patch_sha256']:raise ValueError('Setup overlay digest mismatch')
for r in m['files']:
    p=root/r['path']
    if p.is_symlink() or p.resolve()!=p:raise ValueError('Unexpected setup path')
    if r['before'] is None:
        if p.exists():raise ValueError('Unexpected setup service')
    elif not p.is_file() or sha(p.read_bytes())!=r['before']:raise ValueError('Setup source mismatch: '+r['path'])
subprocess.run(['patch','--batch','--forward','--fuzz=0','-p1'],input=raw,cwd=root,check=True)
for r in m['files']:
    p=root/r['path']
    if not p.is_file() or sha(p.read_bytes())!=r['after']:raise ValueError('Setup output mismatch: '+r['path'])
    subprocess.run(['php','-l',str(p)],check=True)
print('PASS exact ROOT protected setup wiring')
