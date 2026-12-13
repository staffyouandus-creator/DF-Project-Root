#!/usr/bin/env python3
"""Exact lab overlay for bounded new Creators cache coalescing locks."""
import hashlib,json,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3716_DISPOSABLE')!='YES':raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve();temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
repo=pathlib.Path(__file__).resolve().parents[2]
assert root.is_relative_to(temp) and root.name=='df-runtime-wiring-candidate'
def inv():
    result={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():result[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return result
def digest(r):return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(r.items())).encode()).hexdigest()
before=inv()
assert before==json.loads((root.parent/'v3716-candidate-root.json').read_text())
assert len(before)==1527
file='app/modules/search-engine/services/FileCache.php';service='app/services/CacheLockPool.php'
s=(root/file).read_text(encoding='utf-8')
anchor="    public function acquireLock(string $namespace, string $key, int $waitMs = 2000) {\n        $path = $this->lockPath($namespace, $key);"
assert s.count(anchor)==1
s=s.replace(anchor,r"""    public function acquireLock(string $namespace, string $key, int $waitMs = 2000) {
        // Only canonical Creators SQL-backed namespaces select the new pool.
        // Legacy paths and unrelated namespaces retain their historical behavior.
        $root=realpath(dirname(__DIR__,4));
        $dir=realpath($this->directory);
        if($root!==false&&$dir===$root.'/app/modules/search-engine/cache/creators'
            &&($namespace==='creators-token'?$this->tokens!==null:$this->sql!==null)){
            require_once $root.'/app/services/CacheLockPool.php';
            if(DF_CacheLockPool::slot($namespace,$key)!==null){
                // No fallback to old per-key locks after selecting the new pool.
                return DF_CacheLockPool::acquire($dir,$namespace,$key,$waitMs,static fn()=>DF_PortalWriterAdmission::allowed());
            }
        }
        $path = $this->lockPath($namespace, $key);""",1)
assert not (root/service).exists()
(root/file).write_text(s,encoding='utf-8')
(root/service).write_bytes((repo/'engine/src/Database/CacheLockPool.php').read_bytes())
for p in (file,service):subprocess.run(['php','-l',str(root/p)],check=True)
after=inv()
assert {p for p in before if before[p]!=after.get(p)}=={file}
assert set(after)-set(before)=={service} and not set(before)-set(after)
(root.parent/'v3716-candidate-root.json').write_text(json.dumps(after,sort_keys=True,indent=2)+'\n')
(root.parent/'v3716-lock-overlay.json').write_text(json.dumps({'baseline_sha256':digest(before),'candidate_sha256':digest(after),'modified':[file],'added':[service],'production_deployed':False,'release_certified':False},indent=2)+'\n')
print('PASS exact bounded cache lock pool overlay; no old locks removed')
