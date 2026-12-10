#!/usr/bin/env python3
"""Verify the four reviewed baseline parts and materialize code/assets only.
Does not run PHP, use secrets, or deploy. Run from repository root."""
import hashlib,json,pathlib,re,stat,zipfile,tempfile,shutil
m=json.loads(pathlib.Path('baseline-inbox/ROOT-MANIFEST.json').read_text())
root=pathlib.Path('root')
if root.exists():raise SystemExit('Existing ROOT must not be overwritten')
def sha(b):return hashlib.sha256(b).hexdigest()
files={};fold=set();total=0
for part in m['parts']:
    name=part['name']
    if not re.fullmatch(r'ROOT-(?:SORGENTI|ASSET-[1-3])\.zip',name):raise ValueError('Invalid part')
    p=pathlib.Path('baseline-inbox')/name
    if not p.is_file() or p.is_symlink() or p.stat().st_size!=part['size'] or sha(p.read_bytes())!=part['sha256']:raise ValueError('Part verification failed: '+name)
    with zipfile.ZipFile(p) as z:
        if len(z.infolist())!=part['files'] or z.testzip() is not None:raise ValueError('Part count/CRC invalid')
        for i in z.infolist():
            n=i.filename;pp=n.split('/')
            if i.is_dir() or n.startswith('/') or '\\' in n or ':' in n or any(not x or x in ('.','..') or x.lower()=='.git' or x.lower() in {'cache','runtime','logs','log','sessions','uploads','private','secrets','backup','backups'} for x in pp) or n.casefold() in fold or re.search(r'(?i)(?:^|/)(?:\.env(?:\..*)?|\.htpasswd|\.ftpquota|[^/]*\.local\.[^/]+|[^/]*\.secrets\.[^/]+|\.df-[^/]+)$',n):raise ValueError('Unsafe or private input path')
            if i.flag_bits&1 or (i.create_system==3 and (i.external_attr>>16)&0o170000 not in (0,stat.S_IFREG)):raise ValueError('Unsafe file type')
            total+=i.file_size
            if total>200*1024*1024 or i.file_size>25*1024*1024:raise ValueError('Archive size limit')
            files[n]=z.read(i);fold.add(n.casefold())
inv=''.join(sha(v)+'  '+p+'\n' for p,v in sorted(files.items())).encode()
if len(files)!=m['included_files'] or sha(inv)!=m['inventory_sha256']:raise ValueError('ROOT inventory hash mismatch')
if not {'index.php','app/bootstrap.php','app/modules/admin/AdminController.php','app/modules/search-engine/services/FileCache.php'}<=set(files):raise ValueError('Core source absent')
with tempfile.TemporaryDirectory(dir='.') as tmp:
    staging=pathlib.Path(tmp)/'root';staging.mkdir()
    for path,raw in files.items():
        p=staging/path;p.parent.mkdir(parents=True,exist_ok=True);p.write_bytes(raw)
    shutil.move(str(staging),root)
pathlib.Path('baseline-inbox/ROOT-SHA256SUMS.txt').write_bytes(inv)
print('Verified and extracted',len(files),'source and asset files; no production deployment')
