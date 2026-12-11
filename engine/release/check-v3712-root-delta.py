#!/usr/bin/env python3
"""Verify exact allowed v3.7.12 ROOT delta against recovered production sources."""
import hashlib,json,pathlib,sys
MODIFIED={
 'app/config/release-manifest.php',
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
if mode=='capture':
 if manifest.exists():raise ValueError('Manifest already exists')
 manifest.write_text(json.dumps(actual,sort_keys=True),encoding='utf-8')
 print(f'Captured {len(actual)} recovered production ROOT files')
elif mode=='verify':
 before=json.loads(manifest.read_text(encoding='utf-8'))
 added=set(actual)-set(before);removed=set(before)-set(actual)
 changed={p for p in set(before)&set(actual) if before[p]!=actual[p]}
 if removed or added!=ADDED or changed!=MODIFIED:
  raise ValueError(f'ROOT delta outside reviewed allowlist: added={sorted(added)}, removed={sorted(removed)}, modified={sorted(changed)}')
 print(f'PASS exact ROOT allowlist: {len(changed)} modified, {len(added)} added, {len(removed)} removed, {len(before)-len(changed)} original files byte-identical')
else:raise ValueError('Unknown verification mode')
