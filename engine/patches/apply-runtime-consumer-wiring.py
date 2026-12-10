#!/usr/bin/env python3
"""Apply cumulative actual-source consumer overlay to a disposable ROOT only."""
import base64,hashlib,json,pathlib,subprocess,sys,zlib
here=pathlib.Path(__file__).resolve().parent
root=pathlib.Path(sys.argv[1]).resolve()
if not root.is_dir() or root.name!='df-runtime-wiring-candidate':
    raise SystemExit('Explicit disposable candidate directory required')
manifest=json.loads((here/'runtime-consumer-wiring.json').read_text())
raw=zlib.decompress(base64.b64decode((here/'runtime-consumer-wiring.patch.zlib.b64').read_text().strip(),validate=True))
def sha(b):return hashlib.sha256(b).hexdigest()
if sha(raw)!=manifest['patch_sha256']:raise SystemExit('Overlay digest mismatch')
for row in manifest['files']:
    p=root/row['path']
    if not p.is_file() or p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!=row['before']:
        raise SystemExit('Actual source mismatch: '+row['path'])
subprocess.run(['patch','--batch','--forward','-p1'],input=raw,cwd=root,check=True)
for row in manifest['files']:
    if sha((root/row['path']).read_bytes())!=row['after']:raise SystemExit('Overlay output mismatch')
print('PASS exact ROOT runtime consumer overlay (not deployable by itself)')
