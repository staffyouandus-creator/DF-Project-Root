#!/usr/bin/env python3
"""Verify the narrow Gitleaks allowlist against the exact historical manifest."""
import hashlib
import io
import json
import pathlib
import re
import subprocess
import tempfile
import zipfile

ROOT = pathlib.Path(__file__).resolve().parents[2]
ZIP_COMMIT = "a3cb373088328c7e996da21dd6b815ad4124281f"
ROOT_COMMIT = "21dc1b1b9596dd6ff0f3f438f457835ee01bdb74"
ZIP_PATH = "baseline-inbox/ROOT-SORGENTI.zip"
ZIP_MEMBER = "app/modules/admin/dependency-integrity.json"
ROOT_PATH = "root/app/modules/admin/dependency-integrity.json"
LINES = [60, 62, 64, 66, 69, 74, 75, 82, 87, 118, 139, 140]
OVERLAY_COMMIT = "d764830608a08f8431fb7c2f2019a5b587fa23ef"
OVERLAY_PATH = "engine/patches/v3713-creators-vault-key-isolation.py"
OVERLAY_LINE = 13

def git_show(spec, output=None):
    if output is None:
        return subprocess.check_output(["git", "show", spec], cwd=ROOT)
    with output.open("wb") as stream:
        subprocess.run(["git", "show", spec], cwd=ROOT, stdout=stream, check=True)
    return None

def verify_digest_lines(raw):
    text = raw.decode("utf-8")
    rows = text.splitlines()
    for number in LINES:
        if number > len(rows) or not re.fullmatch(r'\s*"[^"]+"\s*:\s*"[a-f0-9]{64}",?\s*', rows[number - 1]):
            raise AssertionError("Reviewed manifest line is no longer a SHA-256 digest")
    data = json.loads(text)
    if not isinstance(data.get("sha256"), dict) or not data["sha256"]:
        raise AssertionError("Dependency integrity manifest schema changed")
    if not all(isinstance(v, str) and re.fullmatch(r"[a-f0-9]{64}", v) for v in data["sha256"].values()):
        raise AssertionError("Dependency integrity digest map changed")
    return hashlib.sha256(raw).hexdigest()

def main():
    allow_path = ROOT / ".gitleaksignore"
    actual = [line.strip() for line in allow_path.read_text(encoding="utf-8").splitlines()
              if line.strip() and not line.lstrip().startswith("#")]
    expected = {
        f"{ZIP_COMMIT}:{ZIP_PATH}!{ZIP_MEMBER}:generic-api-key:{n}" for n in LINES
    } | {
        f"{ROOT_COMMIT}:{ROOT_PATH}:generic-api-key:{n}" for n in LINES
    }
    overlay_fingerprint = f"{OVERLAY_COMMIT}:{OVERLAY_PATH}:generic-api-key:{OVERLAY_LINE}"
    expected.add(overlay_fingerprint)
    if len(actual) != 25 or set(actual) != expected:
        raise AssertionError("Gitleaks allowlist is not the exact 25 reviewed fingerprints")
    overlay = git_show(f"{OVERLAY_COMMIT}:{OVERLAY_PATH}").decode("utf-8").splitlines()
    line = overlay[OVERLAY_LINE - 1]
    if not re.fullmatch(r'\\s*"app/modules/search-engine/services/CreatorsCredentials\\.php"\\s*:\\s*"[a-f0-9]{64}",\\s*', line):
        raise AssertionError("Pinned overlay hash is no longer an exact source SHA-256")

    root_raw = git_show(f"{ROOT_COMMIT}:{ROOT_PATH}")
    root_sha = verify_digest_lines(root_raw)
    with tempfile.TemporaryDirectory(prefix="df-gitleaks-allowlist-") as tmp:
        archive_path = pathlib.Path(tmp) / "root-sorgenti.zip"
        git_show(f"{ZIP_COMMIT}:{ZIP_PATH}", archive_path)
        with zipfile.ZipFile(archive_path) as archive:
            zip_raw = archive.read(ZIP_MEMBER)
    if zip_raw != root_raw:
        raise AssertionError("Archived and extracted integrity manifests differ")
    zip_sha = verify_digest_lines(zip_raw)
    if zip_sha != root_sha:
        raise AssertionError("Integrity manifest digests differ")
    print("PASS 25 exact false-positive fingerprints: 24 manifest SHA-256 entries and one pinned source SHA-256")

if __name__ == "__main__":
    main()
