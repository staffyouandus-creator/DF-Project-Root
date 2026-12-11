#!/usr/bin/env python3
"""Exact PHP 8.0 first-class callable compatibility, candidate only."""
import hashlib,pathlib,re,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if root.name!='df-runtime-wiring-candidate' or not root.is_dir():raise SystemExit('Explicit disposable ROOT required')
sha=lambda b:hashlib.sha256(b).hexdigest()
files={
'app/services/PortalCatalogRecovery.php':('9b51d90879dfa78c6f30adc5c195ee8a4a06461c0dc51e33149fc07cd076c0a8','2431075417cc1a597c75b2ccb23c06b9aa34bdaf9bca97753ffede31513ac8bc',1),
'app/services/PortalCollections.php':('f3861df94178b40f3621faf7558f12cd040c08033f8ec8db8b21322a9c621048','3b8f16b993eab4dc249d4adb8b12313a3d9813692e1516a560157630b35e09b3',10)}
for rel,(before,after,count) in files.items():
    p=root/rel
    if not p.is_file() or p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!=before:raise ValueError('Callable source mismatch: '+rel)
    raw=p.read_bytes()
    if len(re.findall(rb'\(\.\.\.\)',raw))!=count:raise ValueError('Callable inventory mismatch')
    out=raw.replace(b'$providers[$key]->cachedSearch(...)',b"Closure::fromCallable([$providers[$key],'cachedSearch'])")
    out=re.sub(rb'\b(df_portal_[a-z_]+)\(\.\.\.\)',rb"Closure::fromCallable('\1')",out)
    if sha(out)!=after:raise ValueError('Callable output mismatch')
    p.write_bytes(out);subprocess.run(['php','-l',str(p)],check=True)
print('PASS exact PHP 8.0 callable compatibility (11 expressions, two files)')
