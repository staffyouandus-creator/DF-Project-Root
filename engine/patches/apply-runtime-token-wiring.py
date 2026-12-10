#!/usr/bin/env python3
"""Candidate post-overlay FileCache binding. Only disposable ROOT, never deploy."""
import hashlib,json,pathlib,subprocess,sys
here=pathlib.Path(__file__).resolve().parent
root=pathlib.Path(sys.argv[1]).resolve()
if not root.is_dir() or root.name!='df-runtime-wiring-candidate':
    raise SystemExit('Explicit disposable candidate directory required')
manifest=json.loads((here/'runtime-consumer-wiring.json').read_text())
relative='app/modules/search-engine/services/FileCache.php'
p=root/relative
expected=next(r['after'] for r in manifest['files'] if r['path']==relative)
raw=p.read_bytes()
if p.is_symlink() or p.resolve()!=p or hashlib.sha256(raw).hexdigest()!=expected:
    raise SystemExit('Cumulative FileCache source mismatch')
s=raw.decode('utf-8')
def replace(old,new):
    global s
    if s.count(old)!=1:raise SystemExit('Token overlay anchor mismatch')
    s=s.replace(old,new,1)
replace('    private ?DF_SqlApiCache $sql;','    private ?DF_SqlApiCache $sql;\n    private ?DF_SqlCreatorsTokenCache $tokens;')
replace("""        if($sql===null){
            require_once dirname(__DIR__,3).'/services/RuntimeSqlAccess.php';
            $access=DF_RuntimeSqlAccess::forPath('cache',$directory);
            $sql=$access?->cache();
        }
        $this->sql = $sql;""","""        require_once dirname(__DIR__,3).'/services/RuntimeSqlAccess.php';
        $access=DF_RuntimeSqlAccess::forPath('cache',$directory);
        if($sql===null)$sql=$access?->cache();
        $this->tokens=$access?->tokensForCachePath($directory);
        $this->sql = $sql;""")
for sig,call in [
('public function entry(string $namespace, string $key): ?array {','return $this->tokens->entry($namespace, $key, time());'),
('public function set(string $namespace, string $key, $value, int $ttl): bool {','return $this->tokens->set($namespace, $key, $value, $ttl, time());'),
('public function storedAt(string $namespace, string $key): ?int {','return $this->tokens->storedAt($namespace, $key, time());'),
('public function delete(string $namespace, string $key): void {','$this->tokens->delete($namespace, $key); return;')]:
    replace(sig,sig+"\n        if ($this->tokens !== null && $namespace === 'creators-token') { "+call+" }")
replace('        $removedSql = $this->sql === null ? 0 : $this->sql->cleanupIfDue($maxFiles, $intervalSeconds, time());',
'''        $removedSql = $this->sql === null ? 0 : $this->sql->cleanupIfDue($maxFiles, $intervalSeconds, time());
        if ($this->tokens !== null) $removedSql += $this->tokens->cleanupExpired($maxFiles, time());''')
replace("            if ($this->sql !== null && !str_starts_with($name, 'creators-token-')) continue;",
"""            if ($this->tokens !== null && str_starts_with($name, 'creators-token-')) continue;
            if ($this->sql !== null && !str_starts_with($name, 'creators-token-')) continue;""")
replace("            $at = (int)$stat['mtime'];", """            $at = (int)$stat['mtime'];
            // Restored ordinary cache can carry an parity-checked logical
            // timestamp. Older envelopes still use the same-inode physical mtime.
            if ($namespace !== 'creators-token' && is_array($data) && array_key_exists('stored_at',$data)) {
                if (!is_int($data['stored_at']) || !is_int($data['expires_at']??null) || $data['stored_at'] >= $data['expires_at']) return null;
                $at = $data['stored_at'];
            }""")
replace("""        $path = $this->path($namespace, $key);
        clearstatcache(true, $path);
        $time = @filemtime($path);
        return $time !== false && $time > 0 && $time <= time() ? (int)$time : null;""", """        $path = $this->path($namespace, $key);
        if ($namespace !== 'creators-token') {
            $fp=@fopen($path,'rb');if(!$fp)return null;
            try {
                $st=fstat($fp);if(!$st)return null;$time=(int)$st['mtime'];
                if($st['size']<=4194304){
                    $raw=stream_get_contents($fp,4194305);$data=is_string($raw)&&strlen($raw)<=4194304?json_decode($raw,true):null;
                    if(is_array($data)&&array_key_exists('stored_at',$data)){
                        if(!is_int($data['stored_at'])||!is_int($data['expires_at']??null)||$data['stored_at']>=$data['expires_at'])return null;
                        $time=$data['stored_at'];
                    }
                }
                return $time>0&&$time<=time()?$time:null;
            }finally{fclose($fp);}
        }
        clearstatcache(true, $path);
        $time = @filemtime($path);
        return $time !== false && $time > 0 && $time <= time() ? (int)$time : null;""")
# lint before replacing candidate source; preserve exact bytes of other files
import tempfile,os
with tempfile.NamedTemporaryFile(dir=p.parent,suffix='.php',delete=False) as tmp:
    tmp.write(s.encode('utf-8'));name=tmp.name
try:
    subprocess.run(['php','-l',name],check=True)
    if hashlib.sha256(pathlib.Path(name).read_bytes()).hexdigest()!='160d65d52ebbd3fa18549637671ea844602bc60faee38a9634b9fbe5ec2e6cde':
        raise SystemExit('Actual FileCache token overlay output mismatch')
    os.replace(name,p)
finally:
    if os.path.exists(name):os.unlink(name)
print(json.dumps({'path':relative,'before':expected,'after':hashlib.sha256(p.read_bytes()).hexdigest(),'deployable':False}))
