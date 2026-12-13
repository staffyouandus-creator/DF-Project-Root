#!/usr/bin/env python3
"""Lab-only v3.7.14 fallback wiring; never use on the deployed ROOT."""
import hashlib,json,os,pathlib,subprocess,sys
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_V3714_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve(strict=True)
temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve(strict=True)
repo=pathlib.Path(__file__).resolve().parents[2]
if not root.is_relative_to(temp) or root.name!='df-runtime-wiring-candidate':
    raise RuntimeError('Unexpected disposable ROOT')
def digest(rows):
    return hashlib.sha256(''.join(f'{h}  {p}\n' for p,h in sorted(rows.items())).encode()).hexdigest()
def inventory():
    rows={}
    for p in root.rglob('*'):
        if p.is_symlink():raise RuntimeError('Unexpected ROOT link')
        if p.is_file():rows[p.relative_to(root).as_posix()]=hashlib.sha256(p.read_bytes()).hexdigest()
    return rows
before=inventory()
if len(before)!=1522 or digest(before)!='93665f2e3e7f3be681c08991141055c458353b0924a696aa7c0c351f6221d0b6':
    raise RuntimeError('Exact v3.7.13 baseline required')
def swap(source,old,new,label):
    if source.count(old)!=1:raise RuntimeError('Unexpected anchor: '+label)
    return source.replace(old,new,1)
discovery='app/services/DiscoveryPersistence.php'
fallback='app/modules/search-engine/services/PublicPagePriceFallback.php'
new='app/services/SqlPublicPageCache.php'
s=(root/discovery).read_text(encoding='utf-8')
s=swap(s,"'public_comparator'=>'public-comparators'];","'public_comparator'=>'public-comparators','public_page_fallback'=>'public-pages'];",'canonical discovery path')
s=swap(s,'    private ?DF_SqlPublicComparator $comparator=null;','    private ?DF_SqlPublicComparator $comparator=null;\n    private ?DF_SqlPublicPageCache $publicPageCache=null;','factory property')
s=swap(s,'    private function snapshot():array{',r'''    /** Independent discovery cache, with readiness verified before any read/write. */
    public function publicPageCache():DF_SqlPublicPageCache{
        if(!$this->selected())throw new RuntimeException('Discovery SQL not selected');
        require_once __DIR__.'/SqlPublicPageCache.php';
        return $this->publicPageCache??=new DF_SqlPublicPageCache($this->pdo(),fn()=>$this->selected());
    }
    private function snapshot():array{''','factory method')
f=(root/fallback).read_text(encoding='utf-8')
f=swap(f,'final class DF_PublicPagePriceFallback {',r'''final class DF_PublicPageCacheUnavailable extends RuntimeException {}
final class DF_PublicPagePriceFallback {
    private bool $cacheSelected=false;
    private ?DF_SqlPublicPageCache $sqlCache=null;
    /** Lazy selection: disabled providers and complete official offers never
     * need this cache. Legacy files are selected only by the explicit factory. */
    private function selectCache():void{
        if($this->cacheSelected)return;
        require_once dirname(__DIR__,3).'/services/DiscoveryPersistence.php';
        $factory=DF_DiscoveryPersistence::forPath('public_page_fallback',$this->cacheDir);
        $this->sqlCache=$factory===null?null:$factory->publicPageCache();
        $this->cacheSelected=true;
    }''','fallback class')
f=swap(f,'    private function load(string $key,int $ttl):?array {',r'''    private function load(string $key,int $ttl):?array {
        try{
            $this->selectCache();
            if($this->sqlCache!==null)return $this->sqlCache->load($key,$ttl,$this->now);
        }catch(Throwable $e){throw new DF_PublicPageCacheUnavailable('Public page cache unavailable',0,$e);}''','SQL read')
f=swap(f,'    private function save(string $key,array $data):void {',r'''    private function save(string $key,array $data):void {
        try{
            $this->selectCache();
            if($this->sqlCache!==null){$this->sqlCache->save($key,$data,$this->now);return;}
        }catch(Throwable $e){throw new DF_PublicPageCacheUnavailable('Public page cache unavailable',0,$e);}''','SQL write')
f=swap(f,"        if(!$this->enabled()||empty($output['countries']))return $output;","        if(!$this->enabled()||empty($output['countries']))return $output;\n        $original=$output;\n        try{",'optional provider start')
f=swap(f,'        unset($row);\n        return $output;\n    }\n}',r'''        unset($row);
        return $output;
        }catch(DF_PublicPageCacheUnavailable $e){
            // Preserve all higher-priority providers; do not make further
            // upstream requests or read a legacy cache on an SQL error.
            return $original;
        }
    }
}''','optional provider fail closed')
if (root/new).exists():raise RuntimeError('Unexpected new source')
# Check the complete overlay before writing any file; this tree is disposable.
updates={discovery:s.encode('utf-8'),fallback:f.encode('utf-8'),new:(repo/'engine/src/Database/SqlPublicPageCache.php').read_bytes()}
for rel,raw in updates.items():
    (root/rel).write_bytes(raw)
    subprocess.run(['php','-l',str(root/rel)],check=True)
after=inventory()
modified={p for p in before if before[p]!=after.get(p)}
added=set(after)-set(before)
if modified!={discovery,fallback} or added!={new} or set(before)-set(after):
    raise RuntimeError('Overlay escaped exact file allowlist')
report={'version':'3.7.14','baseline_sha256':digest(before),'candidate_sha256':digest(after),
        'modified':sorted(modified),'added':sorted(added),'removed':[],
        'runtime_wiring_lab_only':True,'public_templates_changed':False,'new_ddl':False,
        'production_deployed':False,'release_certified':False}
(root.parent/'v3714-public-page-overlay.json').write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print('PASS exact v3.7.13 baseline; two modified runtime files, one new adapter; laboratory only')
