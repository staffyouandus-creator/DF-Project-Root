#!/usr/bin/env python3
"""Lint precisely the assembled, hash-pinned PHP sources, not HTTP fixture files."""
import hashlib,json,pathlib,subprocess,sys
work=pathlib.Path(sys.argv[1]).resolve()
candidate=work/'df-runtime-wiring-candidate'
assert candidate.is_dir() and not candidate.is_symlink()
report=json.loads((work/'assembly.json').read_text())
raw=(work/'php-source-manifest.json').read_bytes()
assert hashlib.sha256(raw).hexdigest()==report['php_source_manifest_sha256']
files=json.loads(raw)
assert len(files)==510==report['php_lint']
version=int(subprocess.check_output(['php','-r','echo PHP_VERSION_ID;'],text=True))
assert 80000<=version<80100,version
failed=[]; drift=[]
for name,expected in sorted(files.items()):
    rel=pathlib.PurePosixPath(name)
    assert not rel.is_absolute() and '..' not in rel.parts and name.endswith('.php')
    path=candidate.joinpath(*rel.parts)
    if not path.is_file() or path.is_symlink() or path.resolve()!=path or hashlib.sha256(path.read_bytes()).hexdigest()!=expected:
        drift.append(name)
        continue
    if subprocess.run(['php','-l',str(path)],capture_output=True).returncode:
        failed.append(name)
result={'total':len(files),'passed':len(files)-len(failed)-len(drift),'failed':failed,'source_drift':drift,'php_version_id':version,'candidate_digest':report['candidate_digest']}
(work/'php80-lint.json').write_text(json.dumps(result,indent=2)+'\n')
print(json.dumps(result))
assert not failed and not drift,result
