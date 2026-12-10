#!/usr/bin/env python3
"""Extract an allowlisted, pinned historical source fixture for the budget audit.
Never include state, cache, local configuration, credentials or runtime data."""
import hashlib, json, pathlib, re, sys, tarfile
repo=pathlib.Path(__file__).resolve().parents[2]
archive=repo/'engine/tests/fixtures/r15-source-v3.7.10.6.tar.xz'
manifest=repo/'engine/tests/fixtures/r15-source-v3.7.10.6.sha256'
expected=manifest.read_text().split()[0]
if not re.fullmatch(r'[a-f0-9]{64}',expected) or hashlib.sha256(archive.read_bytes()).hexdigest()!=expected:
    raise SystemExit('Historical fixture SHA mismatch')
dest=pathlib.Path(sys.argv[1])
dest.mkdir(parents=True,exist_ok=False)
target='app/modules/search-engine/services/ApiBudget.php'
with tarfile.open(archive,'r:xz') as tar:
    entries=[m for m in tar.getmembers() if m.name.removeprefix('./')==target and m.isfile()]
    if len(entries)!=1 or entries[0].size>256000:
        raise SystemExit('Expected unique budget source')
    raw=tar.extractfile(entries[0]).read()
source=raw.decode('utf-8')
if '<?php' not in source or 'class DF_ApiBudget' not in source:
    raise SystemExit('Unexpected budget source')
# Source-only fixture, no configuration or raw state. Do not copy any other file.
(dest/'ApiBudget.php').write_bytes(raw)
methods=re.findall(r'(?m)^\s*(?:(?:public|private|protected|static|final)\s+)*function\s+([a-zA-Z_]\w*)\s*\(',source)
report={'fixture_sha256':expected,'source_sha256':hashlib.sha256(raw).hexdigest(),'source_path':target,'methods':methods,'flock_occurrences':len(re.findall(r'\bflock\s*\(',source)),'authority':'historical-file-source-only','production_verified':False}
(dest/'source-audit.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
