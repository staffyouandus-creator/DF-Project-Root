#!/usr/bin/env python3
"""Check the real Admin release capability on PHP 8.0, fail closed for RC/invalid manifest."""
import hashlib,json,os,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_FULL_ROOT_DISPOSABLE')!='YES' or root.name!='df-runtime-wiring-candidate':raise SystemExit('Disposable CI only')
p=root/'app/config/release-manifest.php';raw=p.read_bytes()
assert hashlib.sha256(raw).hexdigest()=='69aba703063d4d818080af8e1c85a9dfd63b14ef96c1761b9af1eb9fcea05a77'
code=r"""require $argv[1].'/app/config/Config.php';require $argv[1].'/app/modules/admin/AdminController.php';$r=new ReflectionMethod(DF_AdminController::class,'runtimeReleaseReady');$r->setAccessible(true);echo json_encode(['ready'=>$r->invoke(null),'php'=>PHP_VERSION_ID],JSON_THROW_ON_ERROR);"""
try:
    for payload,expected in [(raw,True),(raw.replace(b"'channel'=>'stable'",b"'channel'=>'rc'"),False),(raw.replace(b"'version'=>'3.7.11'",b"'version'=>'3.7.12'"),False),(raw.replace(b"'channel'=>'stable'",b"'channel'=>'invalid'"),False)]:
        p.write_bytes(payload)
        r=json.loads(subprocess.check_output(['php','-r',code,str(root)],text=True))
        assert r['ready'] is expected and 80000<=r['php']<80100,r
finally:p.write_bytes(raw)
assert p.read_bytes()==raw
print('PASS 4 actual stable-release capability checks')
