#!/usr/bin/env python3
"""Recreate the reviewed 36-file candidate from the pinned complete sanitized ROOT."""
import hashlib,json,pathlib,shutil,subprocess,sys
repo=pathlib.Path(__file__).resolve().parents[2]
src=pathlib.Path(sys.argv[1]).resolve(); work=pathlib.Path(sys.argv[2]).resolve()
sha=lambda b:hashlib.sha256(b).hexdigest()
def inv(root):
    files={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected source symlink')
        if p.is_file():files[p.relative_to(root).as_posix()]=sha(p.read_bytes())
    return files
def digest(rows):return sha(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode())
old=inv(src)
assert len(old)==1501 and digest(old)=='0e85b85a465d86f80e03faae3a967d9f80e71a31746111b212f4244d83314ea8','Pinned full ROOT inventory differs'
work.mkdir(parents=True,exist_ok=False)
base=work/'baseline'; candidate=work/'df-runtime-wiring-candidate'
shutil.copytree(src,base);shutil.copytree(src,candidate)
def apply(name,root,*args):
    subprocess.run([sys.executable,str(repo/'engine/patches'/name),str(root),*map(str,args)],check=True)
for p in ['apply-runtime-consumer-wiring.py','apply-runtime-token-wiring.py','apply-runtime-admin-wiring.py']:
    apply(p,candidate)
apply('apply-actual-release-wiring.py',candidate,repo/'engine/release/manifest.json')
residual=work/'df-residual-candidate';candidate.rename(residual)
apply('apply-discovery-wiring.py',residual);residual.rename(candidate)
apply('apply-actual-budget-wiring.py',candidate)
apply('apply-php80-compatibility.py',candidate)
apply('apply-actual-admin-entry-wiring.py',candidate)
services=['CreatorsTokenAuthority','DiscoveryPersistence','RuntimeAdminActions','RuntimeImportCoordinator','RuntimeImportPlan','RuntimeRollbackProjection','RuntimeRollbackPublisher','RuntimeSqlAccess','SqlApiCache','SqlCreatorsTokenCache','SqlDiagnosticCounter','SqlDiscoveryRegistry','SqlPublicComparator','SqlRequestProtection']
for name in services:
    dest=candidate/'app/services'/f'{name}.php'
    if dest.exists():raise RuntimeError('Unexpected existing service')
    shutil.copyfile(repo/'engine/src/Database'/f'{name}.php',dest)
new=inv(candidate);delta={p:h for p,h in new.items() if old.get(p)!=h}
assert not old.keys()-new.keys() and len(new)==1515 and len(delta)==36
assert digest(new)=='fe49515d29077d5f7280722beaddb59f1a33c0f38a5f1312cdc2b8c4cbba8de1','Candidate differs from the reviewed corrected inventory'
assert digest(delta)=='9b7a6a94a9c4354a33dab792b32e2585ede532a622a8c8325d9c9271a4a5d679','Reviewed delta differs'
assert all((p.startswith('app/') or p=='admin/index.php') and p.endswith('.php') for p in delta)
for p in sorted(candidate.rglob('*.php')):
    subprocess.run(['php','-l',str(p)],check=True,stdout=subprocess.DEVNULL)
assert 'private static function runtimeReleaseReady():bool {return false;}' in (candidate/'app/modules/admin/AdminController.php').read_text()
report={'schema':1,'baseline_commit':'21dc1b1b9596dd6ff0f3f438f457835ee01bdb74','baseline_files':len(old),'candidate_files':len(new),'delta_files':len(delta),'baseline_digest':digest(old),'candidate_digest':digest(new),'delta_digest':digest(delta),'php_lint':len(list(candidate.rglob('*.php'))),'new_sql_authority_activation':False,'release_certified':False}
(work/'assembly.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
