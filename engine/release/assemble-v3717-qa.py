#!/usr/bin/env python3
"""Assemble the exact tested v3.7.16 ROOT and apply the cumulative v3.7.17 overlay."""
import hashlib,json,os,pathlib,shutil,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3717_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
repo=pathlib.Path(__file__).resolve().parents[2]
source=pathlib.Path(sys.argv[1]).resolve()
work=pathlib.Path(sys.argv[2]).resolve()
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp) or work.exists() or work.name!='df-v3713-qa':
    raise RuntimeError('Fresh disposable workspace required')
def run(path,*args):
    subprocess.run([sys.executable,str(repo/path),*map(str,args)],check=True)
def inventory(root):
    out={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():out[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return out
def digest(rows):
    return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
run('engine/release/assemble-v3716-qa.py',source,work)
root=work/'df-runtime-wiring-candidate'
old=inventory(root)
expected_old=json.loads((work/'v3716-candidate-root.json').read_text(encoding='utf-8'))
assert old==expected_old and len(old)==1528
baseline_sha=digest(old)
assert baseline_sha=='7b091094b222b312d12a6a45ba39d8aa473289e88e4beb681468f78b5bd85bdd'
shutil.copytree(root,work/'v3716-baseline')
run('engine/patches/v3717-writer-barrier.py',root)
new=inventory(root)
changed={p for p in old if old[p]!=new.get(p)}
expected={'app/config/release-manifest.php','app/modules/admin/AdminController.php','app/modules/admin/AdminScreen.php','app/services/PortalWriterBarrier.php'}
assert changed==expected and set(new)==set(old)
# Exact isolation: adjacent Admin views must remain byte-identical.
screen='app/modules/admin/AdminScreen.php'
before=(work/'v3716-baseline'/screen).read_text(encoding='utf-8')
after=(root/screen).read_text(encoding='utf-8')
def method(src,name):
    start=src.index('    public static function '+name+'(')
    end=src.index('\n    }',start)+len('\n    }')
    return src[start:end]
for name in ('legacyResidualMaintenance','publicPageCacheMaintenance','filesystemInventory','apiCache'):
    assert method(before,name)==method(after,name), 'Unexpected regression in Admin '+name
assert method(after,'runtimeMaintenance').count('self::writerBarrierResumeForm($barrier,$ready)')==1
assert len(new)==1528 and sum(p.endswith('.php') for p in new)==522
assert "'version'=>'3.7.17'" in (root/'app/config/release-manifest.php').read_text(encoding='utf-8')
assert "$m['version']==='3.7.17'&&$m['channel']==='stable'" in (root/'app/modules/admin/AdminController.php').read_text(encoding='utf-8')
(work/'v3717-baseline.json').write_text(json.dumps(old,sort_keys=True,indent=2)+'\n',encoding='utf-8')
(work/'v3717-candidate-root.json').write_text(json.dumps(new,sort_keys=True,indent=2)+'\n',encoding='utf-8')
report={'version':'3.7.17','baseline_version':'3.7.16','baseline_sha256':baseline_sha,'candidate_sha256':digest(new),'baseline_files':len(old),'candidate_files':len(new),'php_files':sum(p.endswith('.php') for p in new),'modified':sorted(changed),'added':[],'removed':[],'synthetic_only':True,'new_ddl':False,'public_page_templates_changed':False,'production_deployed':False,'release_certified':False}
(work/'v3717-assembly.json').write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print(json.dumps(report,ensure_ascii=False))
