"""Loopback-only HTTP test against the actual candidate, with synthetic configuration.
Usage: python r17-http-smoke.py FULL_SANITIZED_ROOT PATCH_ROOT
No source credentials, production files, or remote endpoints are used.
"""
import contextlib, hashlib, http.client, json, os, pathlib, shutil, socket, subprocess, sys, tempfile, time
source=pathlib.Path(sys.argv[1]); patch=pathlib.Path(sys.argv[2]); n=0

def ck(cond,label):
    global n
    if not cond: raise AssertionError(label)
    n+=1

with tempfile.TemporaryDirectory(prefix='df-r17-http-') as tmp:
    root=pathlib.Path(tmp)
    paths=['app/data/portal-taxonomy.php','app/bootstrap.php','app/templates/script-assets.php','app/config/Config.php','app/config/ConfigLocator.php','app/config/site.php','app/config/portal.php','app/modules/search-engine/services/CreatorsCredentials.php','app/services/CreatorsVaultRepository.php','app/modules/search-engine/shared/AffiliateTags.php']
    paths.extend(str(p.relative_to(source)) for p in (source/'app/services').glob('Portal*.php'))
    # Settings authority is tested against disposable MySQL in r17-ci.sh; this HTTP smoke is deliberately file-mode only.
    # Provide a narrow fixture adapter so it never needs private admin.local.php credentials.
    (root/'app/services').mkdir(parents=True,exist_ok=True)
    (root/'app/services/SettingsRuntime.php').write_text("""<?php
declare(strict_types=1);
final class DF_SettingsRuntime {
    public static function supported(string $domain):bool { return in_array($domain,['offers','provider','forward'],true); }
    public static function mode(?PDO $pdo=null):string { return 'legacy'; }
    public static function active(string $domain,?PDO $pdo=null):bool { return false; }
    public static function cmsActive(?PDO $pdo=null):bool { return false; }
    public static function seoActive(?PDO $pdo=null):bool { return false; }
    public static function overrides(string $domain,array $legacy):array { return $legacy; }
    public static function cmsOverrides(string $domain):array { throw new LogicException('CMS SQL is outside the file-mode HTTP fixture'); }
    public static function seoOverrides():array { throw new LogicException('SEO SQL is outside the file-mode HTTP fixture'); }
}
""")
    for path in paths:
        dest=root/path;dest.parent.mkdir(parents=True,exist_ok=True);shutil.copyfile(source/path,dest)
    for p in patch.rglob('*.php'):
        dest=root/p.relative_to(patch);dest.parent.mkdir(parents=True,exist_ok=True);shutil.copyfile(p,dest)
    cfg=root/'app/config';cache=root/'app/cache';cache.mkdir()
    (cfg/'providers.php').write_text("<?php return ['mode'=>'hybrid','creators'=>['enabled'=>true,'features'=>['search'=>true],'budget'=>['enabled'=>true],'approved_marketplaces'=>['IT'],'eligible_marketplaces'=>['IT']]];")
    (cfg/'portal-offers.local.php').write_text("<?php return ['enabled'=>true,'approved_marketplaces'=>['IT'],'snapshot_storage'=>'mirror','max_homepage_products'=>50];")
    (cfg/'affiliate-tags.local.php').write_text("<?php return ['search'=>['IT'=>'fixture-test-21']];")
    (cfg/'creators.secrets.php').write_text("<?php return ['client_id'=>'SYNTHETIC_NOT_VALID','client_secret'=>'SYNTHETIC_NOT_VALID','credential_version'=>'3.2'];")
    key=cache/'portal-offers-v4-it.json';now=int(time.time()); item={'asin':'B000000001','title':'Synthetic fixture','image':'https://m.media-amazon.com/images/test.jpg','url':'https://www.amazon.it/dp/B000000001','price':'10 EUR','price_amount':10,'price_currency':'EUR','verified':True,'preview':False,'retrieved_at':now-1,'discount':'-20%','discount_pct':20,'internal_token':'not for response'}
    def snapshot(at): return json.dumps({'schema':4,'market':'IT','source':'creators-api','fetched_at':at,'items':[dict(item,retrieved_at=at)]})
    key.write_text(snapshot(now-1));
    category=cache/'portal-category-v2-it-elettronica.json';category.write_text(json.dumps({'schema':2,'market':'IT','category':'elettronica','source':'creators-api','fetched_at':now-1,'items':[dict(item,title='Synthetic category',discount='',discount_pct=0)]}))
    collection=cache/'portal-collection-v3-offerte-top.json';collection.write_text(json.dumps({'schema':3,'market':'IT','collection':'offerte-top','source':'creators-api','fetched_at':now-1,'items':[dict(item,title='Synthetic collection',discount='-25%',discount_pct=25)]}))
    (cache/'portal-category-v2-it-casa.json').write_text('{}')
    next_out=os.environ.get('DF_R17_NEXT_OUT')
    if next_out:
        export=pathlib.Path(next_out)
        assert (export/'index.html').is_file() and (export/'_next').is_dir()
        for p in export.iterdir():
            if p.name in ('app','api'):raise AssertionError('export overlaps PHP source')
            if p.is_dir():shutil.copytree(p,root/p.name)
            else:shutil.copyfile(p,root/p.name)

    with socket.socket() as sock:
        sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
    env={k:v for k,v in os.environ.items() if not k.startswith('DF_')};env['DF_R17_TEST_DIAGNOSTICS']='1';env['DF_R17_DISPOSABLE_MYSQL']='YES'
    log=tempfile.TemporaryFile()
    proc=subprocess.Popen(['php','-d','display_errors=0','-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail,exec,shell_exec,system,passthru,popen,proc_open','-S',f'127.0.0.1:{port}','-t',str(root)],stdout=log,stderr=log,env=env)
    try:
        for _ in range(50):
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):break
            except OSError:time.sleep(.1)
        def req(method='GET',query='market=IT'):
            c=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
            try:
                c.request(method,'/api/v1/home/offers.php?'+query);r=c.getresponse();return r.status,dict((k.lower(),v) for k,v in r.getheaders()),r.read()
            finally:c.close()
        def files():return {str(p.relative_to(root)):hashlib.sha256(p.read_bytes()).hexdigest() for p in root.rglob('*') if p.is_file()}
        before=files();status,h,b=req();
        if status!=200:
            log.flush();log.seek(0);print('PHP server diagnostic:\\n'+log.read().decode('utf-8','replace'));log.seek(0,2)
        ck(status==200,f'GET ready: HTTP {status}, body={b[:1200]!r}');data=json.loads(b);ck(data['status']=='ready' and data['count']==1,f'ready envelope body={b[:1200]!r}');ck('internal_token' not in b.decode(),'allowlist');ck(h.get('cache-control')=='no-store','no stale cache');ck(h.get('x-robots-tag')=='noindex, nofollow','no index');ck(h.get('x-content-type-options')=='nosniff','content type protection');ck(req('HEAD')[0]==200 and req('HEAD')[2]==b'','HEAD no body');ck(req('POST')[0]==405,'POST rejected');ck(req(query='market=US')[0]==400,'unsupported market');ck(req(query='market%5B%5D=IT')[0]==400,'array market rejected');ck(json.loads(req(query='market=DE')[2])['status']=='disabled','disabled distinct');ck(files()==before,'HTTP reads leave all fixture files unchanged');
        def catalog(query):
            c=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
            try:
                c.request('GET','/api/v1/catalog/snapshot.php?'+query);r=c.getresponse();return r.status,json.loads(r.read())
            finally:c.close()
        for query,want,count in [('market=IT&kind=category&slug=elettronica','ready',1),('market=IT&kind=collection&slug=offerte-top','ready',1),('market=IT&kind=category&slug=moda','empty',0),('market=IT&kind=category&slug=casa','unavailable',0),('market=DE&kind=category&slug=elettronica','disabled',0)]:
            status,payload=catalog(query);ck(status==(503 if want=='unavailable' else 200) and payload['status']==want and payload['count']==count and payload['scope']=='primary_snapshot',(query,status,payload))
        ck(files()==before,'catalog GET reads leave fixture unchanged')

        def detail(method='GET',query='market=IT&asin=B000000001'):
            c=http.client.HTTPConnection('127.0.0.1',port,timeout=5)
            try:
                c.request(method,'/api/v1/products/detail.php?'+query);r=c.getresponse();return r.status,dict((k.lower(),v) for k,v in r.getheaders()),r.read()
            finally:c.close()
        status,h,b=detail();payload=json.loads(b)
        ck(status==200 and payload['status']=='ready','Product Detail API ready')
        ck(payload['scope']=='primary_snapshot' and payload['canonical_id']=='asin:B000000001','Product Detail identity and honest scope')
        ck(payload['product']['title']=='Synthetic fixture' and payload['updated_at']>0,'Product identity comes from cached snapshot')
        ck(len(payload['offers'])==1 and payload['offers'][0]['price_amount']==10,'Current verified price projection')
        ck(payload['offers'][0]['discount_display']=='-20%' and payload['offers'][0]['discount_percent'] is None,'Display discount is not converted into an invented reference price')
        ck(payload['price_history']==[] and payload['coupons']==[] and payload['similar_products']==[],'Unavailable history, coupons and relationships remain empty')
        ck('internal_token' not in b.decode(),'Product Detail response allowlist')
        ck(h.get('cache-control')=='no-store' and h.get('x-robots-tag')=='noindex, nofollow' and h.get('x-content-type-options')=='nosniff','Product Detail response headers')
        head_status,_,head_body=detail(method='HEAD');ck(head_status==200 and head_body==b'','Product Detail HEAD no body')
        ck(detail(method='POST')[0]==405,'Product Detail rejects POST')
        ck(detail(query='market=US&asin=B000000001')[0]==400,'Product Detail rejects unsupported market')
        ck(detail(query='market=IT&asin=bad')[0]==400,'Product Detail rejects invalid ASIN')
        ck(detail(query='market=IT&asin%5B%5D=B000000001')[0]==400,'Product Detail rejects array ASIN')
        missing=json.loads(detail(query='market=IT&asin=B000000002')[2]);ck(missing['status']=='not_found','Product Detail not-found state')
        disabled=json.loads(detail(query='market=DE&asin=B000000001')[2]);ck(disabled['status']=='unavailable','Product Detail disabled market state')
        ck(files()==before,'Product Detail GET/HEAD leave all fixture files unchanged')
        if next_out:
            subprocess.run(['node',str(pathlib.Path(__file__).with_name('r17-next-browser-test.cjs')),f'http://127.0.0.1:{port}'],check=True,timeout=90,env=os.environ.copy())
            subprocess.run(['node',str(pathlib.Path(__file__).with_name('r17-catalog-render-browser-test.cjs')),f'http://127.0.0.1:{port}'],check=True,timeout=90,env=os.environ.copy())
            subprocess.run(['node',str(pathlib.Path(__file__).with_name('r17-product-render-browser-test.cjs')),f'http://127.0.0.1:{port}'],check=True,timeout=90,env=os.environ.copy())
            subprocess.run(['node',str(pathlib.Path(__file__).with_name('r17-product-detail-browser-test.cjs')),f'http://127.0.0.1:{port}'],check=True,timeout=90,env=os.environ.copy())
            ck(files()==before,'Next client leaves PHP fixture files unchanged')
        key.unlink();ck(json.loads(req()[2])['status']=='empty','confirmed missing');key.write_text(snapshot(now-3305));ck(json.loads(req()[2])['status']=='empty','expired distinct');key.write_text('{}');status,h,b=req();ck(status==503 and json.loads(b)['status']=='unavailable','corrupt distinct');key.write_text(snapshot(now-1));(cfg/'portal-authority-r16.json').write_text('{"invalid":true}');status,h,b=req();ck(status==503 and json.loads(b)['status']=='unavailable','invalid authority blocks file fallback');(cfg/'portal-authority-r16.json').write_text(json.dumps({'schema':1,'mode':'mysql','scope':'commercial','generation':'a'*32,'at':now,'actor':1}));status,h,b=req();ck(status==503 and json.loads(b)['status']=='unavailable','SQL unavailable despite good replica');
        print(f'PASS {n} actual PHP loopback HTTP assertions')
    finally:
        proc.terminate();proc.wait(timeout=5);log.close()
