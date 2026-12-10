#!/usr/bin/env python3
"""Assemble tested public-rendering assets, never a deployment ROOT.
The full live template baseline and all-page parity are independent release gates."""
import base64, hashlib, json, pathlib, re, sys, zipfile

repo=pathlib.Path(__file__).resolve().parents[2]
temp=pathlib.Path(sys.argv[1])
dest=pathlib.Path(sys.argv[2])
dest.mkdir(parents=True,exist_ok=False)
release=json.loads((repo/'engine/release/manifest.json').read_text())
version=release['version']
rc=release['rc_sequence']
if not re.fullmatch(r'\d+\.\d+\.\d+',version) or release['channel']!='rc' or type(rc) is not int or rc<1:
    raise SystemExit('Invalid candidate manifest')
def sha(raw):return hashlib.sha256(raw).hexdigest()
files={}
entries=[]
def add(name,raw,role):
    if name in files or not re.fullmatch(r'[A-Za-z0-9._/-]+',name) or '..' in pathlib.PurePosixPath(name).parts or name.startswith('/'):
        raise ValueError('Unsafe artifact path')
    if not raw or len(raw)>2500000:raise ValueError('Artifact size')
    files[name]=raw
    entries.append({'path':name,'role':role,'bytes':len(raw),'sha256':sha(raw)})
def fragment(filename,renderer,limit):
    raw=(temp/filename).read_bytes()
    if len(raw)>262144:raise ValueError('PHP fragment reader size gate')
    data=json.loads(raw)
    if set(data)!= {'schema','renderer','fragments'} or data['schema']!=1 or data['renderer']!=renderer or len(data['fragments'])!=7:raise ValueError('Invalid fragment contract')
    for key,item in data['fragments'].items():
        if not re.fullmatch(r'[a-f0-9]{64}',key) or set(item)!= {'html','sha256'} or not isinstance(item['html'],str) or not item['html'].startswith('<div class="') or len(item['html'])>limit or sha(item['html'].encode())!=item['sha256']:
            raise ValueError('Invalid fragment identity')
    add('fragments/'+filename,raw,'Next static export, PHP golden-byte parity')
    return raw
cat=fragment('category-grid-v1.json','next-static-category-grid-v1',50000)
coll=fragment('collection-index-v1.json','next-static-collection-index-v1',50000)
for base,name in [('r17-product-runtime','portal-product-react-r17.js'),('r17-blog-navigation','portal-blog-react-r17.js')]:
    source=temp/base/'artifact'
    raw=(source/name).read_bytes()
    checksum=(source/'SHA256SUMS.txt').read_text().strip()
    if checksum!=sha(raw)+'  '+name:raise ValueError('Browser asset checksum mismatch')
    sri='sha256-'+base64.b64encode(hashlib.sha256(raw).digest()).decode()
    if base=='r17-blog-navigation' and (source/'SRI.txt').read_text().strip()!=sri:raise ValueError('Browser asset SRI mismatch')
    add('browser/'+name,raw,'Standalone React runtime, browser QA')
    entries[-1]['sri']=sri
# Preserve the existing source overlay, substituting only the checked build hash.
patch=(repo/'engine/patches/r17-collection-index-candidate.patch').read_text()
pattern=r"hash_equals\('[a-f0-9]{64}',hash\('sha256',\$raw\)\)"
if len(re.findall(pattern,patch))!=1:raise ValueError('Collection overlay hash anchor changed')
patch=re.sub(pattern,lambda _: "hash_equals('"+sha(coll)+"',hash('sha256',$raw))",patch)
add('integration/collection-index-candidate.patch',patch.encode(),'Template candidate; requires exact live baseline and manual QA')
# Keep only the real, isolated reusable function for its executable contract test.
lines=[line[1:] for line in patch.splitlines() if line.startswith('+') and not line.startswith('+++')]
source='\n'.join(lines)
a=source.index('function df_portal_catalog_collection_compiled(')
b=source.index('function df_portal_catalog_collection_model(',a)
loader='<?php\ndeclare(strict_types=1);\n'+source[a:b]
(dest/'qa-loader.php').write_text(loader,encoding='utf-8')
(dest/'collection-index-v1.json').write_bytes(coll)
manifest={'version':version,'channel':'rc','rc_sequence':rc,'deployable':False,'scope':'frontend-components-only','required_gates':['exact-full-production-root','template-and-script-order-integration','all-public-route-SEO-and-visual-parity','approved-cumulative-patch-and-rollback'],'files':entries}
files['MANIFEST.json']=(json.dumps(manifest,ensure_ascii=False,indent=2,sort_keys=True)+'\n').encode()
files['LEGGIMI.txt']=('DealFinder v'+version+' (RC'+str(rc)+') — COMPONENTI NEXT/REACT VERIFICATI\nNON CARICARE SU ALTERVISTA. Non è una PATCH ROOT.\nContiene solo frammenti, bundle e overlay di integrazione candidati. Nessun dato, credenziale, configurazione privata, pagina demo o intero export Next.\nLa ROOT completa e il collaudo di tutte le pagine pubbliche sono necessari per la promozione.\n').encode()
files['SHA256SUMS.txt']=''.join(sha(raw)+'  '+name+'\n' for name,raw in sorted(files.items())).encode()
zip_path=dest/f'DealFinder-v{version}-RC{rc}-Next-Componenti-NON-INSTALLARE.zip'
with zipfile.ZipFile(zip_path,'w',compression=zipfile.ZIP_DEFLATED,compresslevel=6,allowZip64=False) as z:
    for name,raw in sorted(files.items()):
        info=zipfile.ZipInfo(name,(2026,1,1,0,0,0))
        info.create_system=0
        info.external_attr=0x20
        info.compress_type=zipfile.ZIP_DEFLATED
        z.writestr(info,raw,compress_type=zipfile.ZIP_DEFLATED,compresslevel=6)
with zipfile.ZipFile(zip_path) as z:
    if z.testzip() is not None or z.namelist()!=sorted(files):raise ValueError('ZIP CRC or path mismatch')
    for info in z.infolist():
        if info.create_system!=0 or info.compress_type!=zipfile.ZIP_DEFLATED or info.extra or z.read(info)!=files[info.filename]:raise ValueError('ZIP compatibility or data mismatch')
(dest/(zip_path.name+'.sha256')).write_text(sha(zip_path.read_bytes())+'  '+zip_path.name+'\n')
print('PASS unified Next component package: '+str(len(entries))+' verified components; Windows/DOS DEFLATE, CRC, SHA256, non-deployable')
