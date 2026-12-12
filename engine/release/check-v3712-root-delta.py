#!/usr/bin/env python3
"""Verify exact allowed v3.7.12 ROOT delta against recovered production sources."""
import hashlib,json,pathlib,sys
MODIFIED={
 'app/config/release-manifest.php',
 'app/config/portal.php',
 'app/modules/admin/AdminSystem.php',
 'app/modules/admin/AdminController.php',
 'app/modules/admin/AdminScreen.php',
 'app/modules/admin/AdminCockpitRenderer.php',
 'app/modules/admin/AdminSettingsRenderer.php',
 'app/services/RuntimeSetupActions.php',
 'app/services/RuntimeAdminActions.php',
 'admin/assets/ui/admin-compact-v37080.js',
}
ADDED={
 'app/services/FilesystemInventory.php',
 'app/services/LegacyCacheReconciliation.php',
 'app/modules/admin/AdminThrottleNotice.php',
}
mode,root,manifest=sys.argv[1:]
root=pathlib.Path(root).resolve()
manifest=pathlib.Path(manifest).resolve()
if root.name!='df-runtime-wiring-candidate' or root in manifest.parents or not root.is_dir():
 raise SystemExit('Invalid disposable ROOT or manifest location')
def scan():
 out={}
 for f in sorted(root.rglob('*')):
  if f.is_symlink():raise ValueError('Unexpected ROOT link')
  if f.is_dir():continue
  if not f.is_file():raise ValueError('Unexpected ROOT entry')
  out[f.relative_to(root).as_posix()]=hashlib.sha256(f.read_bytes()).hexdigest()
 return out
actual=scan()
def digest(rows):
 return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode('utf-8')).hexdigest()
RECOVERED='4f839cec9cb6c1896cb3bb7fc89823697cee46d3309905e4a29f67efaf0f4411'
DELIVERED='4d46d2df39ad7386a05d37b69ec37fd49dadf78a361c19100f98ee8bb8c8293b'
if mode=='capture':
 if len(actual)!=1516 or digest(actual)!=RECOVERED:raise ValueError('Recovered baseline digest mismatch')
 if manifest.exists():raise ValueError('Manifest already exists')
 manifest.write_text(json.dumps(actual,sort_keys=True),encoding='utf-8')
 print(f'Captured {len(actual)} recovered production ROOT files')
elif mode=='verify':
 before=json.loads(manifest.read_text(encoding='utf-8'))
 added=set(actual)-set(before);removed=set(before)-set(actual)
 changed={p for p in set(before)&set(actual) if before[p]!=actual[p]}
 if removed or added!=ADDED or changed!=MODIFIED:
  raise ValueError(f'ROOT delta outside reviewed allowlist: added={sorted(added)}, removed={sorted(removed)}, modified={sorted(changed)}')
 if len(before)!=1516 or digest(before)!=RECOVERED or len(actual)!=1519 or digest(actual)!=DELIVERED:
  raise ValueError('Exact delivered ROOT digest mismatch')
 print(f'PASS exact ROOT allowlist: {len(changed)} modified, {len(added)} added, {len(removed)} removed, {len(before)-len(changed)} original files byte-identical')
else:raise ValueError('Unknown verification mode')
