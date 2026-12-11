#!/usr/bin/env python3
"""Bring reviewed stable code to the exact production recovery overlay. No live access."""
import hashlib,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if root.name!='df-runtime-wiring-candidate':raise SystemExit('Disposable assembled ROOT required')
sha=lambda b:hashlib.sha256(b).hexdigest()
files={
'admin/index.php':('5aa62c2428166f23c98d08e5319812a5aafeebec7206c3ec8c0df8af1db531db','8d6917363bc640c125dc835750e314955ae2b0c3d6865c7b06a0bebdc3c3e32b'),
'app/modules/admin/AdminController.php':('0e026bf088c847d8b0efbfb8c9c48e5a743083da246eb91cab1ce4193e6cecd8','2c65b9b25ae299bef5242ffe681da03d26b49fc3b0f526845437ee3aa365c204')}
for rel,(before,after) in files.items():
 p=root/rel
 if p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!=before:raise ValueError('Recovery input mismatch: '+rel)
raw=(pathlib.Path(__file__).with_name('v3711-production-recovery.patch')).read_bytes()
if sha(raw)!='fd0382301c2e356ad7abba5ef32035af3cd3f7213b78ba013673da6261702ea6':raise ValueError('Recovery patch digest')
subprocess.run(['patch','--batch','--forward','--fuzz=0','-p1'],input=raw,cwd=root,check=True)
for rel,(_,after) in files.items():
 p=root/rel
 if sha(p.read_bytes())!=after:raise ValueError('Recovery output mismatch: '+rel)
 subprocess.run(['php','-l',str(p)],check=True)
print('PASS exact production recovery source overlay')
