#!/usr/bin/env python3
"""Read-only, local DealFinder ROOT persistence inventory.

Inspect eligible first-party PHP code only. Never open private configuration,
token/cache data, database dumps, uploads, lock contents or runtime payloads.
Report source paths and line numbers, not excerpts or values. This is triage,
not proof of writer coverage or database authority.
"""
import argparse, collections, json, pathlib, re, stat, zipfile
from build_cumulative_candidate import pathcheck, MAX_ENTRIES, MAX_BYTES, REQUIRED, SERVICES

MAX_SOURCE=2*1024*1024
MAX_SCAN=128*1024*1024
MAX_MATCHES=30000
DOMAINS={
    'newsletter':r'\b(?:df_newsletter_subscribers|df_newsletter_audit|DF_Newsletter\w*|Newsletter|AdminNewsletter\w*)\b',
    'browse_nodes':r'\b(?:DF_)?BrowseNodeRegistry\b|browse[-_]nodes',
    'marketplace_capabilities':r'\b(?:DF_)?MarketplaceCapabilityRegistry\b|marketplace[-_]capabilities',
    'public_comparator':r'\b(?:DF_)?PublicComparatorSources\b',
    'editorial_overrides':r'\b(?:DF_)?EditorialOverrides\b',
    'editorial_publications':r'\b(?:DF_)?EditorialPublications\b',
    'diagnostics':r'\b(?:DF_)?(?:PortalRuntimeDiagnostics|Diagnostics)\b',
    'runtime_protection':r'\b(?:DF_)?(?:ApiBudget|RequestRateLimiter|CircuitBreaker|FileCache|EcbFxRateService)\b',
    'writer_fence':r'\b(?:DF_)?(?:PortalWriterAdmission|PortalWriterBarrier|PortalMarketLockGuard)\b',
    'existing_operational_sql':r'\bdf_cache_operational_state\b',
    'existing_commercial_sql':r'\bdf_cache_snapshots\b',
}
WRITERS={
    'file_mutation':r'\b(?:file_put_contents|fwrite|ftruncate|rename|unlink|mkdir|rmdir|touch|copy|chmod)\s*\(',
    'file_open':r'\bfopen\s*\(',
    'lock':r'\b(?:flock|GET_LOCK|RELEASE_LOCK)\s*\(',
    'sql_mutation':r'\b(?:INSERT\s+INTO|UPDATE\s+[\x60\w]|DELETE\s+FROM|REPLACE\s+INTO|TRUNCATE\s+(?:TABLE\s+)?)',
    'sql_transaction':r'\b(?:beginTransaction|commit|rollBack)\s*\(',
}
PRIVATE=re.compile(r'(?i)(?:^|[/._-])(?:local|secrets?|private|credentials?|tokens?|sessions?|backup|uploads?|dumps?)(?:[/._-]|$)')
MUTABLE_DIRS={'cache','runtime','state','logs','log','uploads','sessions','backups','backup','private','secrets','vendor','node_modules'}
CODE_ROOTS=('app/','api/','cron/','admin/','search/','compare/','blog/','hub/','categorie/','collezioni/')
SAFE_CONFIG={'app/config/Config.php','app/config/portal.php','app/config/ConfigLocator.php'}

def eligible(path):
    if not path.endswith('.php') or PRIVATE.search(path):
        return False
    if any(p.startswith('.') or p.lower() in MUTABLE_DIRS for p in path.split('/')[:-1]):
        return False
    if path.startswith('app/config/') and path not in SAFE_CONFIG:
        return False
    return path=='index.php' or path.startswith(CODE_ROOTS)

def _scan(files, read, source_kind):
    if len(files)>MAX_ENTRIES or sum(size for size,_ in files.values())>MAX_BYTES:
        raise ValueError('ROOT inventory limit')
    if 'app/bootstrap.php' not in files:
        raise ValueError('ROOT bootstrap missing')
    missing=[p for p in REQUIRED if p not in files or files[p][0]==0]
    service_paths={s:[p for p,(size,_) in sorted(files.items()) if eligible(p) and p.rsplit('/',1)[-1]==s and size] for s in SERVICES}
    patterns={k:re.compile(v,re.I) for k,v in DOMAINS.items()}
    writers={k:re.compile(v,re.I) for k,v in WRITERS.items()}
    hits=collections.defaultdict(list)
    counts=collections.Counter()
    writer_counts=collections.Counter()
    total=0
    matches=0
    skipped=0
    unreadable=[]
    for path,(size,_) in sorted(files.items()):
        if not eligible(path):
            continue
        if size>MAX_SOURCE or total+size>MAX_SCAN:
            skipped+=1
            continue
        total+=size
        try:
            source=read(path).decode('utf-8-sig')
        except UnicodeDecodeError:
            unreadable.append(path)
            continue
        counts['php_scanned']+=1
        by_domain=collections.defaultdict(list)
        by_writer=collections.defaultdict(list)
        for line,source_line in enumerate(source.splitlines(),1):
            for key,pattern in patterns.items():
                if pattern.search(source_line):
                    by_domain[key].append(line)
                    matches+=1
            for key,pattern in writers.items():
                if pattern.search(source_line):
                    by_writer[key].append(line)
                    writer_counts[key]+=1
                    matches+=1
            if matches>MAX_MATCHES:
                raise ValueError('Static match limit exceeded')
        if by_writer:
            counts['php_with_writer_indicators']+=1
        for domain,lines in by_domain.items():
            hits[domain].append({'path':path,'reference_lines':lines,'writer_indicators':dict(by_writer)})
    data_counts={d:sum(p.startswith(d+'/') for p in files) for d in (
        'app/cache','app/modules/search-engine/cache','app/modules/search-engine/runtime')}
    return {
        'schema':1,
        'kind':'static-root-persistence-triage',
        'source_kind':source_kind,
        'release_certified':False,
        'database_authority_verified':False,
        'writer_coverage_verified':False,
        'read_private_config_files':False,
        'scan_scope':'eligible first-party PHP source only; private config and mutable payload contents excluded',
        'root_file_count':len(files),
        'missing_required_sources':missing,
        'service_paths':service_paths,
        'php_scanned':counts['php_scanned'],
        'php_with_writer_indicators':counts['php_with_writer_indicators'],
        'writer_indicator_line_counts':dict(writer_counts),
        'source_files_skipped_by_size':skipped,
        'non_utf8_sources':unreadable,
        'mutable_directory_counts':data_counts,
        'domain_file_counts':{k:len(hits[k]) for k in DOMAINS},
        'domains':{k:hits[k] for k in DOMAINS},
        'remaining_gates':['inspect reported source locations in context','verify existing SQL schema and authority on server',
                           'test all actual writers under admission fence','review dynamic calls and excluded sources','full ROOT QA']
    }

def inventory(source):
    source=pathlib.Path(source)
    if source.is_dir():
        root=source.resolve(strict=True)
        files={}
        folded=set()
        for p in root.rglob('*'):
            if p.is_symlink():
                raise ValueError('Symlink in ROOT directory')
            if not p.is_file():
                continue
            rel=p.relative_to(root).as_posix()
            pathcheck(rel)
            key=rel.casefold()
            if key in folded:
                raise ValueError('Duplicate ROOT path')
            folded.add(key)
            files[rel]=(p.stat().st_size,p)
        return _scan(files,lambda path:files[path][1].read_bytes(),'directory')
    with zipfile.ZipFile(source) as z:
        infos=z.infolist()
        if len(infos)>MAX_ENTRIES or sum(i.file_size for i in infos)>MAX_BYTES:
            raise ValueError('ROOT inventory limit')
        entries={}
        folded=set()
        for i in infos:
            p=i.filename.rstrip('/')
            pathcheck(p)
            mode=(i.external_attr>>16)&0o170000
            if (i.create_system==3 and mode not in (0,stat.S_IFREG,stat.S_IFDIR)) or i.flag_bits&1:
                raise ValueError('Unsafe ROOT entry')
            if p.casefold() in folded:
                raise ValueError('Duplicate ROOT path')
            folded.add(p.casefold())
            if not i.is_dir():
                entries[p]=i
        prefixes=[p[:-len('app/bootstrap.php')] for p in entries if p=='app/bootstrap.php' or p.endswith('/app/bootstrap.php')]
        if len(prefixes)!=1:
            raise ValueError('ROOT bootstrap missing or ambiguous')
        prefix=prefixes[0]
        if any(not p.startswith(prefix) for p in entries):
            raise ValueError('Files outside ROOT')
        files={p[len(prefix):]:(i.file_size,i) for p,i in entries.items()}
        return _scan(files,lambda path:z.read(files[path][1]),'zip')

if __name__=='__main__':
    p=argparse.ArgumentParser(description=__doc__)
    p.add_argument('source',type=pathlib.Path,help='Exact ROOT directory or sanitized ROOT ZIP')
    p.add_argument('--output',type=pathlib.Path,required=True)
    args=p.parse_args()
    report=inventory(args.source)
    with args.output.open('x',encoding='utf-8') as f:
        json.dump(report,f,indent=2)
        f.write('\n')
    print('ROOT inventory written locally; no private config read, deployment or database verification performed')
