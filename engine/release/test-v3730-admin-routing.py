#!/usr/bin/env python3
"""Focused QA for DealFinder v3.7.30 Admin routing and stable release metadata."""
from pathlib import Path
import re
import shutil
import subprocess
import sys
import tempfile

root = Path(sys.argv[1]).resolve()
files = [
    "app/config/release-manifest.php",
    "app/modules/admin/AdminController.php",
    "app/modules/admin/AdminSystem.php",
]
for relative in files:
    result = subprocess.run(["php", "-l", str(root / relative)], capture_output=True, text=True)
    if result.returncode:
        raise SystemExit(result.stdout + result.stderr)

controller = (root / "app/modules/admin/AdminController.php").read_text(encoding="utf-8")
admin_system = (root / "app/modules/admin/AdminSystem.php").read_text(encoding="utf-8")
manifest = (root / "app/config/release-manifest.php").read_text(encoding="utf-8")

def check(condition, message):
    if not condition:
        raise SystemExit("FAIL: " + message)

redirect = re.search(r"private function redirect\(\): void \{(.*?)\n    \}", controller, re.S)
check(redirect is not None, "redirect method exists")
check("DF_AdminSecurity::ENTRY" in redirect.group(1), "redirect targets normal Admin entry")
check("api-cache" not in redirect.group(1), "generic redirect does not hijack to API & cache")
check("runtime_maintenance" not in redirect.group(1), "generic redirect does not force maintenance mode")
check("if($section==='dashboard'&&" not in controller, "no forced Dashboard-to-maintenance redirect")
check("$section=$_GET['section']??'dashboard';" in controller, "Dashboard remains default authenticated section")
check("DF_AdminScreen::dashboard(" in controller, "normal Dashboard renderer remains wired")

check("private static function maintenancePaused():bool" in controller, "pause marker detection retained")
check("self::maintenancePaused()" in controller, "pause detection remains in authentication/maintenance flow")
check("if(($_GET['runtime_maintenance']??null)==='1')" in controller, "explicit maintenance route retained")
maintenance = controller.find("if(($_GET['runtime_maintenance']??null)==='1')")
check(maintenance >= 0 and "$this->cacheStateMember()" in controller[maintenance:maintenance + 700],
      "maintenance route remains protected by privileged actor/MFA checks")

check("'version'=>'3.7.30'" in manifest, "manifest version is v3.7.30")
check("'channel'=>'stable'" in manifest, "manifest channel remains stable")
check("rc_sequence" not in manifest, "stable manifest no longer contains rc_sequence")
check("$m['channel']==='rc'&&(!is_int($m['rc_sequence']??null)||$m['rc_sequence']<11)" in admin_system,
      "RC sequence remains required only for RC channel")
check("count($m['components'])!==21" in admin_system, "all 21 release components remain validated")

with tempfile.TemporaryDirectory(prefix="df-v3730-manifest-") as tmp:
    temp = Path(tmp)
    shutil.copyfile(root / "app/modules/admin/AdminSystem.php", temp / "AdminSystem.php")
    (temp / "AdminSecurity.php").write_text(
        "<?php final class DF_AdminSecurity { public static function permits($r,$c): bool { return true; } }\n",
        encoding="utf-8",
    )
    harness = r"""<?php
declare(strict_types=1);
final class DF_ConfigRegistry {
    public static array $release = [];
    public static function load(string $section): array {
        return $section === 'release' ? self::$release : [];
    }
}
require __DIR__.'/AdminSystem.php';
$components = array_map(static fn($i) => 'component'.$i, range(1,21));
DF_ConfigRegistry::$release = ['version'=>'3.7.30','channel'=>'stable','components'=>$components];
if (DF_AdminSystem::releaseLabel() !== 'v3.7.30') throw new RuntimeException('stable label mismatch');
if (array_key_exists('rc_sequence', DF_AdminSystem::releaseManifest())) throw new RuntimeException('stable rc_sequence present');
DF_ConfigRegistry::$release = ['version'=>'3.7.30','channel'=>'rc','rc_sequence'=>12,'components'=>$components];
if (DF_AdminSystem::releaseLabel() !== 'v3.7.30 (RC12)') throw new RuntimeException('RC label mismatch');
DF_ConfigRegistry::$release = ['version'=>'3.7.30','channel'=>'rc','components'=>$components];
try {
    DF_AdminSystem::releaseManifest();
    throw new RuntimeException('missing RC sequence accepted');
} catch (RuntimeException $e) {
    if ($e->getMessage() === 'missing RC sequence accepted') throw $e;
}
echo "PASS stable manifest without rc_sequence; RC sequence validation preserved\n";
"""
    (temp / "test.php").write_text(harness, encoding="utf-8")
    result = subprocess.run(["php", str(temp / "test.php")], capture_output=True, text=True)
    if result.returncode:
        raise SystemExit(result.stdout + result.stderr)

print("PASS v3.7.30 focused QA: PHP lint 3/3; Admin routing; protected maintenance route; stable/RC manifest")
