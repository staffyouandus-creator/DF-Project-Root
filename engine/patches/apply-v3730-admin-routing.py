#!/usr/bin/env python3
"""Apply the cumulative v3.7.30 stable Admin routing/version cleanup."""
import hashlib
import pathlib
import subprocess
import sys

root = pathlib.Path(sys.argv[1]).resolve()
if root.name != "df-runtime-wiring-candidate" or not root.is_dir():
    raise SystemExit("Explicit disposable df-runtime-wiring-candidate ROOT required")

sha = lambda raw: hashlib.sha256(raw).hexdigest()

def replace_file(relative, expected_before, expected_after, transform):
    path = root / relative
    if path.is_symlink() or not path.is_file() or path.resolve() != path:
        raise SystemExit(f"Unsafe or missing source: {relative}")
    raw = path.read_bytes()
    current = sha(raw)
    if current == expected_after:
        print(f"ALREADY_APPLIED {relative}")
        return
    if current != expected_before:
        raise SystemExit(f"Source mismatch for {relative}: {current}")
    updated = transform(raw)
    if sha(updated) != expected_after:
        raise SystemExit(f"Output mismatch for {relative}: {sha(updated)}")
    path.write_bytes(updated)
    subprocess.run(["php", "-l", str(path)], check=True)
    print(f"PATCHED {relative}")

def release_manifest(raw):
    a = b"    'version'=>'3.7.29',"
    b = b"    'version'=>'3.7.30',"
    rc = b"    'rc_sequence'=>12,\n"
    if raw.count(a) != 1 or raw.count(rc) != 1:
        raise SystemExit("Release manifest anchor mismatch")
    return raw.replace(a, b).replace(rc, b"")

def admin_system(raw):
    a = b"""        if(!is_array($m)||!is_string($m['version']??null)||!preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D',$m['version'])||!in_array($m['channel']??null,['rc','stable'],true)||!is_int($m['rc_sequence']??null)||$m['rc_sequence']<11||!is_array($m['components']??null)||count($m['components'])!==21||count(array_unique($m['components']))!==21)throw new RuntimeException('Registro DealFinder non valido');"""
    b = b"""        if(!is_array($m)||!is_string($m['version']??null)||!preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D',$m['version'])||!in_array($m['channel']??null,['rc','stable'],true)||!is_array($m['components']??null)||count($m['components'])!==21||count(array_unique($m['components']))!==21)throw new RuntimeException('Registro DealFinder non valido');
        if($m['channel']==='rc'&&(!is_int($m['rc_sequence']??null)||$m['rc_sequence']<11))throw new RuntimeException('Registro DealFinder non valido');"""
    if raw.count(a) != 1:
        raise SystemExit("AdminSystem release validation anchor mismatch")
    return raw.replace(a, b)

def admin_controller(raw):
    old_redirect = b"""    private function redirect(): void {
        $target=DF_AdminSecurity::ENTRY;
        if($this->config['mode']!=='setup'&&self::maintenancePaused()&&self::runtimeReleaseReady())$target.='?section=api-cache&dataset=real&runtime_maintenance=1';
        header('Location: '.$target,true,303);
    }"""
    new_redirect = b"""    private function redirect(): void {
        // Authentication and logout return to the normal Admin entry point.
        // Maintenance remains an explicit, protected API & cache destination.
        header('Location: '.DF_AdminSecurity::ENTRY,true,303);
    }"""
    old_dashboard = b"""            // The ordinary cockpit observes all authorities; provisioning is
            // intentionally fail-closed until activation. Route to the
            // existing protected maintenance screen instead during the pause.
            if($section==='dashboard'&&self::maintenancePaused()&&self::runtimeReleaseReady()){$this->redirect();return;}
"""
    new_dashboard = b"""            // Keep the read-only cockpit reachable while writers are paused.
            // The maintenance screen is opened explicitly from API & cache.
"""
    if raw.count(old_redirect) != 1 or raw.count(old_dashboard) != 1:
        raise SystemExit("AdminController routing anchor mismatch")
    return raw.replace(old_redirect, new_redirect).replace(old_dashboard, new_dashboard)

replace_file(
    "app/config/release-manifest.php",
    "d6ad15a7b8827ddbeff2ce57f9630ac4b9200b3a2e4588ee89116c3ad3e7b02d",
    "026f5b4b7d90f7b3d525b855049ecdd48b13afa5668992b25395e13b4cbbff01",
    release_manifest,
)
replace_file(
    "app/modules/admin/AdminController.php",
    "24f63ad2c0c4812b9e21e1839a8cbe77e544c28b58e5d7e5c1de8b032bdf5f49",
    "3f8b0e71f5421e680e777341825c5b56d71a886cc2d94b5edb923f4d470ec3a3",
    admin_controller,
)
replace_file(
    "app/modules/admin/AdminSystem.php",
    "5de576187be710e718201d70609e7e16f966197ab179d9a76113d202fd80a7e8",
    "aba85280b1a2b6da9adb14d7ff3117902f489c37b145e684d7724fe8cfe9645e",
    admin_system,
)
print("PASS v3.7.30 cumulative Admin routing patch")
