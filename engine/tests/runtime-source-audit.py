#!/usr/bin/env python3
"""Recover only allowlisted PHP runtime sources from verified laboratory fixtures."""
import hashlib, json, pathlib, re, sys, tarfile
repo=pathlib.Path(__file__).resolve().parents[2]
fixtures=repo/'engine/tests/fixtures'
temp=pathlib.Path(sys.argv[1])
dest=pathlib.Path(sys.argv[2])
dest.mkdir(parents=True,exist_ok=False)
names={'RequestRateLimiter.php','CircuitBreaker.php','FileCache.php','EcbFxRateService.php'}
prefixes=('app/modules/search-engine/services/','app/modules/search-engine/shared/','app/services/')
archives=[
 ('historical',fixtures/'r15-source-v3.7.10.6.tar.xz',(fixtures/'r15-source-v3.7.10.6.sha256').read_text().split()[0]),
 ('operational',temp/'r17-source.tar.xz','1d64fe1f648ac75e95d85f1166019ef19b0ebd31ec80748b19a8d2839a4f2030'),
 ('http',temp/'r17-http-source.tar.xz',(fixtures/'r17-http-source.sha256').read_text().split()[0]),
]
report={'production_verified':False,'archives':[],'missing':[]}
found=set()
for tag,archive,expected in archives:
    if not re.fullmatch(r'[a-f0-9]{64}',expected) or hashlib.sha256(archive.read_bytes()).hexdigest()!=expected:
        raise SystemExit('Fixture checksum mismatch: '+tag)
    entry={'fixture':tag,'sha256':expected,'sources':[]}
    with tarfile.open(archive,'r:xz') as tar:
        seen=set()
        for member in tar.getmembers():
            path=member.name.removeprefix('./')
            name=pathlib.PurePosixPath(path).name
            if name not in names or not path.startswith(prefixes):
                continue
            if not member.isfile() or path in seen or '..' in pathlib.PurePosixPath(path).parts or member.size>256000:
                raise SystemExit('Unsafe or ambiguous source member')
            seen.add(path)
            raw=tar.extractfile(member).read()
            source=raw.decode('utf-8')
            if not source.startswith('<?php') or not re.search(r'\bclass\s+(?:DF_)?'+re.escape(name[:-4])+r'\b',source):
                raise SystemExit('Unexpected source: '+name)
            digest=hashlib.sha256(raw).hexdigest()
            filename=tag+'-'+digest[:12]+'-'+name
            (dest/filename).write_bytes(raw)
            methods=re.findall(r'(?m)^\s*(?:(?:public|private|protected|static|final)\s+)*function\s+([a-zA-Z_]\w*)\s*\(',source)
            entry['sources'].append({'path':path,'file':filename,'sha256':digest,'methods':methods})
            found.add(name)
    report['archives'].append(entry)
report['missing']=sorted(names-found)
(dest/'runtime-source-audit.json').write_text(json.dumps(report,indent=2)+'\n')
print(json.dumps(report))
