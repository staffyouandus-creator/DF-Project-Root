#!/usr/bin/env python3
"""Build a cumulative *candidate* delta from two complete DealFinder source ZIPs.
Never deploy, apply DDL, inspect live MySQL, or declare release certification.
Inputs must be sanitized exact baseline and reviewed candidate copies.
"""
import argparse, hashlib, json, pathlib, re, stat, zipfile

MAX_BYTES=2*1024**3
MAX_ENTRIES=100000
MAX_CHANGED=500
MAX_ENTRY=8*1024**2
REQUIRED=('index.php','app/bootstrap.php','app/config/Config.php',
          'app/config/portal.php','app/templates/portal-catalog.php',
          'app/templates/script-assets.php','app/services/PortalRuntimeDiagnostics.php',
          'app/services/PortalSqlOperationalStateRepository.php',
          'app/services/PortalDatabaseCacheRepository.php',
          'app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php',
          'app/modules/search-engine/services/ApiBudget.php')
SERVICES=('RequestRateLimiter.php','CircuitBreaker.php','FileCache.php',
          'EcbFxRateService.php','Newsletter.php','AdminNewsletterOperational.php',
          'AdminNewsletterImport.php')
ROUTES=('search','compare','blog','hub','categorie','collezioni','admin')
HEX=re.compile(r'[a-f0-9]{64}\Z')
SAFE_CONFIG={'app/config/Config.php','app/config/portal.php','app/config/release-manifest.php'}
SAFE_ASSETS={'assets/js/portal-product-react-r17.js','assets/js/portal-blog-react-r17.js'}
SAFE_FRAGMENTS={'app/templates/category-grid-v1.json','app/templates/collection-index-v1.json'}

def sha(raw):return hashlib.sha256(raw).hexdigest()

def filehash(path):
    h=hashlib.sha256()
    with path.open('rb') as f:
        for chunk in iter(lambda:f.read(1024*1024),b''):h.update(chunk)
    return h.hexdigest()

def pathcheck(p):
    parts=p.split('/')
    if not p or len(p)>512 or '\\' in p or p.startswith('/') or ':' in p or any(x in ('','.','..') or x.endswith(('.', ' ')) or x.split('.')[0].upper() in {'CON','PRN','AUX','NUL',*[f'COM{i}' for i in range(1,10)],*[f'LPT{i}' for i in range(1,10)]} for x in parts) or any(ord(c)<32 or c in '<>"|?*' for c in p):
        raise ValueError('Unsafe ZIP path')

def allowed(path):
    # Fail closed: only code and specific immutable build outputs may be packaged.
    # This is not a content-based secret detector; independent source review remains mandatory.
    pathcheck(path)
    if any(p.startswith('.') for p in path.split('/')) or re.search(r'(?i)(?:^|[/._-])(?:local|secrets?|credentials?|private|cache|runtime|state|logs?|backup|uploads?|tokens?|sessions?)(?:[/._-]|$)',path):
        # PortalRuntimeState.php is a source file, not a mutable runtime directory.
        return False
    if path in SAFE_CONFIG|SAFE_ASSETS|SAFE_FRAGMENTS:return True
    return path.endswith('.php') and path.startswith(('app/services/','app/modules/admin/','app/modules/search-engine/services/','app/templates/','api/v1/'))

def inventory(z):
    infos=z.infolist()
    if len(infos)>MAX_ENTRIES or sum(i.file_size for i in infos)>MAX_BYTES:raise ValueError('Archive limit')
    found={};fold=set()
    for i in infos:
        p=i.filename.rstrip('/')
        pathcheck(p)
        mode=(i.external_attr>>16)&0o170000
        if i.create_system==3 and mode not in (0,stat.S_IFREG,stat.S_IFDIR):raise ValueError('Non-regular ZIP entry')
        if i.flag_bits&1:raise ValueError('Encrypted ZIP entry')
        if p.casefold() in fold:raise ValueError('Duplicate ZIP entry')
        fold.add(p.casefold())
        if not i.is_dir():found[p]=i
    prefixes=[p[:-len('app/bootstrap.php')] for p in found if p=='app/bootstrap.php' or p.endswith('/app/bootstrap.php')]
    if len(prefixes)!=1:raise ValueError('Incomplete or ambiguous ROOT')
    prefix=prefixes[0]
    if any(not p.startswith(prefix) for p in found):raise ValueError('Files outside ROOT')
    files={p[len(prefix):]:i for p,i in found.items()}
    if any(p not in files or files[p].file_size==0 for p in REQUIRED):raise ValueError('Required ROOT sources missing')
    for s in SERVICES:
        if sum(1 for p,i in files.items() if p.startswith('app/') and p.rsplit('/',1)[-1]==s and i.file_size)>1:raise ValueError('Ambiguous runtime source')
        if not any(p.startswith('app/') and p.rsplit('/',1)[-1]==s and i.file_size for p,i in files.items()):raise ValueError('Runtime source missing')
    # Actual AlterVista ROOT dispatches categorie and collezioni via index.php
    # and the Apache fallback rather than physical directories. This is only
    # static source evidence, never certification of HTTP route availability.
    for r in ROUTES:
        if any(p.startswith(r+'/') and p.endswith(('.php','.html')) and i.file_size for p,i in files.items()):continue
        if r not in ('categorie','collezioni') or '.htaccess' not in files:raise ValueError('Public route evidence missing')
        if files['index.php'].file_size>MAX_ENTRY or files['.htaccess'].file_size>MAX_ENTRY:raise ValueError('Router source limit')
        router=z.read(files['index.php']);apache=z.read(files['.htaccess'])
        if b'categorie|collezioni' not in router or b'RewriteRule ^ index.php [L,QSA]' not in apache:raise ValueError('Virtual public route evidence missing')
    if not any(not p.startswith('app/') and p.endswith('.css') and i.file_size for p,i in files.items()):raise ValueError('Public CSS missing')
    hashes={}
    for p,i in sorted(files.items()):
        h=hashlib.sha256()
        with z.open(i) as f:
            for chunk in iter(lambda:f.read(1024*1024),b''):h.update(chunk)
        hashes[p]=h.hexdigest()
    return files,hashes

def writezip(path,files):
    with zipfile.ZipFile(path,'x',zipfile.ZIP_DEFLATED,allowZip64=False) as z:
        for name,raw in sorted(files.items()):
            info=zipfile.ZipInfo(name,(2026,1,1,0,0,0))
            info.create_system=0;info.external_attr=0x20
            z.writestr(info,raw,compress_type=zipfile.ZIP_DEFLATED,compresslevel=6)
    with zipfile.ZipFile(path) as z:
        if z.testzip() is not None or z.namelist()!=sorted(files):raise ValueError('ZIP verification failed')
        for i in z.infolist():
            if i.create_system!=0 or i.extra or i.compress_type!=zipfile.ZIP_DEFLATED or z.read(i)!=files[i.filename]:raise ValueError('ZIP bytes or compatibility mismatch')

def build(baseline,candidate,approval,out):
    if set(approval)!= {'schema','version','baseline_sha256','candidate_sha256','changes'} or approval['schema']!=1 or not re.fullmatch(r'\d+\.\d+\.\d+',approval['version']):raise ValueError('Invalid review manifest')
    if filehash(baseline)!=approval['baseline_sha256'] or filehash(candidate)!=approval['candidate_sha256']:raise ValueError('Archive digest mismatch')
    rows=approval['changes']
    if not isinstance(rows,list) or not 1<=len(rows)<=MAX_CHANGED:raise ValueError('Invalid change count')
    reviewed={}
    for row in rows:
        if set(row)!= {'path','before','after'} or not isinstance(row['path'],str) or not allowed(row['path']) or row['path'] in reviewed or not isinstance(row['after'],str) or not HEX.fullmatch(row['after']) or (row['before'] is not None and (not isinstance(row['before'],str) or not HEX.fullmatch(row['before']))) or row['before']==row['after']:raise ValueError('Unapproved or unsafe changed file')
        reviewed[row['path']]=(row['before'],row['after'])
    patch={};rollback={}
    with zipfile.ZipFile(baseline) as old,zipfile.ZipFile(candidate) as new:
        oi,oh=inventory(old);ni,nh=inventory(new)
        if set(oh)-set(nh):raise ValueError('Deletion not supported')
        actual={p:(oh.get(p),nh[p]) for p in nh if oh.get(p)!=nh[p]}
        if actual!=reviewed:raise ValueError('Reviewed and actual changes differ')
        for p,(before,after) in sorted(actual.items()):
            if ni[p].file_size>MAX_ENTRY or (before is not None and oi[p].file_size>MAX_ENTRY):raise ValueError('Changed file exceeds limit')
            patch[p]=new.read(ni[p])
            if sha(patch[p])!=after:raise ValueError('Candidate payload digest mismatch')
            if before is not None:
                rollback[p]=old.read(oi[p])
                if sha(rollback[p])!=before:raise ValueError('Rollback payload digest mismatch')
        # Verify exact hash-level round trip across every ROOT file. Added files
        # are listed for explicit removal on rollback; no automated delete script.
        restored=dict(nh)
        for p,(before,_) in actual.items():
            if before is None:del restored[p]
            else:restored[p]=sha(rollback[p])
        if restored!=oh:raise ValueError('Rollback not identical to baseline')
    out.mkdir(parents=True,exist_ok=False)
    version=approval['version']
    p=out/f'DealFinder-v{version}-CANDIDATE-PATCH-ROOT-NON-INSTALLARE.zip'
    r=out/f'DealFinder-v{version}-CANDIDATE-ROLLBACK-ROOT-NON-INSTALLARE.zip'
    writezip(p,patch);writezip(r,rollback)
    report={'schema':1,'version':version,'release_certified':False,'deployment_authorized':False,
        'baseline_sha256':approval['baseline_sha256'],'candidate_sha256':approval['candidate_sha256'],
        'changed_files':len(actual),'baseline_file_count':len(oh),'candidate_file_count':len(nh),
        'rollback_exact_hash_roundtrip':True,'remove_on_rollback':[x for x in sorted(actual) if actual[x][0] is None],
        'remaining_gates':['source and secret review','PHP/MySQL/Next/browser/HTTP full ROOT QA','all-public-route SEO and visual parity','explicit installation approval'],
        'archives':{p.name:filehash(p),r.name:filehash(r)}}
    (out/'CANDIDATE-REPORT.json').write_text(json.dumps(report,indent=2)+'\n')
    (out/'SHA256SUMS.txt').write_text(''.join(d+'  '+n+'\n' for n,d in sorted(report['archives'].items())))
    return report

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('baseline',type=pathlib.Path);parser.add_argument('candidate',type=pathlib.Path)
    parser.add_argument('review',type=pathlib.Path);parser.add_argument('output',type=pathlib.Path)
    args=parser.parse_args()
    print(json.dumps(build(args.baseline,args.candidate,json.loads(args.review.read_text()),args.output),indent=2))
