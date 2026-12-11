#!/usr/bin/env python3
"""Deterministic final release metadata/capability transform on the verified disposable ROOT."""
import hashlib,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if root.name!='df-runtime-wiring-candidate' or not root.is_dir():raise SystemExit('Explicit disposable ROOT required')
sha=lambda b:hashlib.sha256(b).hexdigest()
files={
'app/config/release-manifest.php':('b833a794b5849efe1cda8e26ee3434ad92e3ef2b7212971e8f1a7a093ba1ce00','69aba703063d4d818080af8e1c85a9dfd63b14ef96c1761b9af1eb9fcea05a77',b"'channel'=>'rc'",b"'channel'=>'stable'"),
'app/modules/admin/AdminController.php':('ea457635f0a07ecfb000d28c1d3778461c2cff69051a4303c4eeb49f84598f42','0e026bf088c847d8b0efbfb8c9c48e5a743083da246eb91cab1ce4193e6cecd8',b'''    /** Candidate release capability: enable only in a reviewed stable ROOT. */
    private static function runtimeReleaseReady():bool {return false;}''',b'''    /** Stable source capability only; actor, MFA, CSRF, password and
     * exclusive maintenance authorization are checked separately. */
    private static function runtimeReleaseReady():bool {
        try{$m=DF_AdminSystem::releaseManifest();return $m['version']==='3.7.11'&&$m['channel']==='stable';}
        catch(Throwable $e){return false;}
    }''')}
for rel,(before,after,a,b) in files.items():
    p=root/rel
    if not p.is_file() or p.is_symlink() or p.resolve()!=p or sha(p.read_bytes())!=before:raise ValueError('Promotion source mismatch: '+rel)
    raw=p.read_bytes()
    if raw.count(a)!=1:raise ValueError('Promotion anchor mismatch')
    out=raw.replace(a,b)
    if sha(out)!=after:raise ValueError('Promotion output mismatch')
    p.write_bytes(out);subprocess.run(['php','-l',str(p)],check=True)
print('PASS exact final release metadata and Admin capability transform; no DDL')
