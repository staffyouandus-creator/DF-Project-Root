#!/usr/bin/env python3
"""Actual Admin entry + real barrier routing, synthetic denied authentication.
No real session or authentication bypass; the test gate always denies."""
import pathlib,shutil,subprocess,sys,tempfile
root=pathlib.Path(sys.argv[1]).resolve()
with tempfile.TemporaryDirectory(prefix='df-admin-entry-') as tmp:
    t=pathlib.Path(tmp)
    for p in ['admin','app/services','app/modules/admin','app/config','app/cache']:(t/p).mkdir(parents=True,exist_ok=True)
    for p in ['admin/index.php','app/services/PortalWriterBarrier.php']:shutil.copyfile(root/p,t/p)
    (t/'app/config/portal-writers.pause').touch();(t/'app/cache/portal-writer-barrier.lock').touch()
    (t/'app/modules/admin/AdminSecurity.php').write_text("""<?php
final class DF_AdminSecurity {
    public static function configuration():array {return [];}
    public static function allowed($c,$s,$at):bool {echo 'AUTH_GATE_REACHED\\n';return false;}
}
final class DF_AdminAccessDiagnostics {
    public static function configure(...$x):void{}
    public static function mark(...$x):void{}
    public static function report(...$x):void{}
}
""")
    cases=[("'runtime_authority_transition'",True),("'authority_transition'",True),("'login'",False),("'runtime_authority_transition_extra'",False),("['runtime_authority_transition']",False),("null",False)]
    for action,reach in cases:
        script="<?php $_SERVER['REQUEST_METHOD']='POST';$_POST['action']="+action+";require "+repr(str(t/'admin/index.php'))+";echo 'STATUS='.http_response_code();"
        p=t/'run.php';p.write_text(script)
        r=subprocess.run(['php',str(p)],capture_output=True,text=True,check=True)
        assert ('AUTH_GATE_REACHED' in r.stdout)==reach and 'STATUS=503' in r.stdout,(action,r.stdout,r.stderr)
    print('PASS 6 actual Admin entry admission/authentication refusal checks')
