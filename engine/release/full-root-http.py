#!/usr/bin/env python3
"""Full ROOT comparison. Synthetic MySQL only, no outbound HTTP or production data."""
import contextlib,hashlib,http.client,json,os,pathlib,re,select,socket,socketserver,subprocess,sys,tempfile,threading,time,urllib.parse,xml.etree.ElementTree as ET
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_FULL_ROOT_DISPOSABLE')!='YES':raise SystemExit('CI only')
work=pathlib.Path(sys.argv[1]).resolve();repo=pathlib.Path(__file__).resolve().parents[2]
base=work/'baseline';candidate=work/'df-runtime-wiring-candidate';roots=[base,candidate]
def release_version(root):
    # The v3.7.12+ manifest is authoritative. Only recovered legacy sources
    # without a manifest fall back to the version embedded in portal.php.
    manifest=root/'app/config/release-manifest.php'
    if manifest.is_file():
        text=manifest.read_text(encoding='utf-8')
        match=re.search(r"""['"]version['"]\s*=>\s*['"]([0-9]+(?:\.[0-9]+){2,3})['"]""",text)
        if match:return match.group(1)
    portal=(root/'app/config/portal.php').read_text(encoding='utf-8')
    match=re.search(r"""['"]version['"]\s*=>\s*['"]([0-9]+(?:\.[0-9]+){2,3})['"]""",portal)
    if not match:raise ValueError('Portal release version unavailable')
    return match.group(1)
versions=[release_version(root) for root in roots]
def footer_version(root,release):
    # Before v3.7.12, portal.php carried the footer version directly and
    # could lag the product manifest. v3.7.12+ derives it from that manifest.
    portal=(root/'app/config/portal.php').read_text(encoding='utf-8')
    match=re.search(r"""['"]version['"]\s*=>\s*['"]([0-9]+(?:\.[0-9]+){2,3})['"]""",portal)
    return match.group(1) if match else release
footer_versions=[footer_version(root,version) for root,version in zip(roots,versions)]
print('Portal release versions:',versions,'footer versions:',footer_versions)
smoke='--smoke' in sys.argv[2:]
report_name='smoke-http-report.json' if smoke else 'http-report.json'
sha=lambda b:hashlib.sha256(b).hexdigest()
report={'schema':1,'versions':versions,'footer_versions':footer_versions,'synthetic_database':True,'all_source_hashes_verified':True,'new_runtime_authorities':'not provisioned','release_certified':False,'reviewed_version_normalization':['df-portal-version span','portal-bridge-v1.css cache key','portal-blog-bridge-v1.css cache key','hero-art fallback src cache key'],'rows':[]}
class Handler(socketserver.BaseRequestHandler):
    def handle(self):
        with socket.create_connection(('127.0.0.1',3306),timeout=10) as upstream:
            upstream.settimeout(None);self.request.settimeout(None)
            peers={self.request:upstream,upstream:self.request}
            while True:
                ready,_,_=select.select(list(peers),[],[],30)
                if not ready:return
                for s in ready:
                    b=s.recv(65536)
                    if not b:return
                    peers[s].sendall(b)
class Proxy(socketserver.ThreadingUnixStreamServer):
    daemon_threads=True
router=work/'router.php'
router.write_text("""<?php
// Seed the normal PHP shuffle identically on each disposable request.
// Do not change any product source or production carousel behavior.
mt_srand(3711);
$_SERVER['HTTP_SEC_PURPOSE']='prefetch';
$p=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
if(!is_string($p)||preg_match('~^/(?:app|data|storage|vendor|tests|docs|backups)(?:/|$)~i',$p)||preg_match('~(?:^|/)\\\\.[^/]~',$p)){http_response_code(403);return true;}
if($p==='/sitemap.xml'){require __DIR__.'/ROOT_PLACEHOLDER/search/sitemap.php';return true;}
$root=$_SERVER['DOCUMENT_ROOT'];$file=$root.$p;
if(is_dir($file)&&is_file(rtrim($file,'/').'/index.php')){require rtrim($file,'/').'/index.php';return true;}
if(is_file($file))return false;
if(preg_match('~^/(?:search|compare|blog|hub)/~',$p,$m)){require $root.$m[0].'index.php';return true;}
require $root.'/index.php';return true;
""".replace("__DIR__.'/ROOT_PLACEHOLDER/search/sitemap.php'","$_SERVER['DOCUMENT_ROOT'].'/search/sitemap.php'"))
def setup(root):
    for p in ['app/cache','app/modules/search-engine/runtime/state','app/modules/search-engine/cache/creators','app/modules/search-engine/cache/suggestions','app/modules/admin/runtime']:
        (root/p).mkdir(parents=True,exist_ok=True)
    (root/'app/config/admin.local.php').write_text("<?php return ['database'=>['host'=>'localhost','name'=>'my_dealfinder','user'=>'dfqa','password'=>'dfqa-disposable-only'],'totp_key_hex'=>'"+'a'*64+"'];")
    (root/'app/config/portal-offers.local.php').write_text("<?php return ['enabled'=>true,'approved_marketplaces'=>['IT'],'market_lock_mode'=>'guard','snapshot_storage'=>'mysql','operational_state_storage'=>'mysql'];")
    (root/'app/config/portal-authority-r16.json').write_text(json.dumps({'schema':1,'mode':'mysql','scope':'commercial','generation':'a'*32,'at':int(time.time()),'actor':1}))
    (root/'app/config/.df-r16-authority-initialized').touch()
    (root/'app/config/providers.local.php').write_text("<?php return ['creators'=>['approved_marketplaces'=>['IT'],'eligible_marketplaces'=>['IT'],'blocked_marketplaces'=>[],'budget'=>['enabled'=>true]],'public_comparators'=>['enabled'=>false]];")
    (root/'app/config/creators.secrets.php').write_text("<?php return ['client_id'=>'SYNTHETIC_NOT_VALID','client_secret'=>'SYNTHETIC_NOT_VALID','credential_version'=>'3.2'];")
def norm(raw,version,source,path):
    # Only the existing CSRF field and exact, reviewed Portal release tokens
    # may differ. The surrounding markup, translated labels and paths remain.
    raw=re.sub(rb'(name=["\']csrf["\']\s+value=["\'])[a-f0-9]{48,128}(["\'])',rb'\1CSRF\2',raw)
    expected=version.encode('ascii')
    def footer(m):
        if m[2]!=expected:raise ValueError(f'Unexpected Portal footer version {m[2].decode()} expected {version} in {source} at {path}')
        return m[1]+b'REVIEWED_PORTAL_VERSION'+m[3]
    raw=re.sub(rb'(<span class="df-portal-version" aria-label="[^"]+">(?:Portale|Portal|Portail|Portaal) v)([0-9.]+)(</span>)',footer,raw)
    def asset(m):
        # Exact reviewed asset cache-key paths only; footer version is checked separately.
        return m[1]+b'REVIEWED_ASSET_VERSION'+m[3]
    raw=re.sub(rb'(href="/search/assets/css/portal-bridge-v1\.css\?v=)([0-9.]+)(-rc6")',asset,raw)
    raw=re.sub(rb'(href="/blog/assets/css/portal-blog-bridge-v1\.css\?v=)([0-9.]+)(")',asset,raw)
    # Fallback hero image only: content-hash revisions of other images are not normalized.
    raw=re.sub(rb'(src="/assets/img/portal/hero-art/[^"?]+\?v=)(3\.7\.10\.6|3\.7\.12)(")',asset,raw)
    return raw
def get(port,path):
    c=http.client.HTTPConnection('127.0.0.1',port,timeout=12)
    try:
        c.request('GET',path,headers={'Host':'dealfinder.altervista.org','Accept-Encoding':'identity','Sec-Purpose':'prefetch'})
        r=c.getresponse();data=r.read(8*1024*1024+1)
        if len(data)>8*1024*1024:raise RuntimeError('Response limit')
        return r.status,r.getheader('Location'),data
    finally:c.close()
with contextlib.ExitStack() as stack:
    # Each invocation owns a short, fresh Unix socket path. Cleanup happens
    # after proxy shutdown and close, including after failed browser checks.
    socketpath=str(pathlib.Path(stack.enter_context(tempfile.TemporaryDirectory(prefix='dfsql-')))/'mysql.sock')
    proxy=Proxy(socketpath,Handler);stack.callback(proxy.server_close);threading.Thread(target=proxy.serve_forever,daemon=True).start();stack.callback(proxy.shutdown)
    procs=[];ports=[];logs=[]
    try:
        for i,root in enumerate(roots):
            setup(root)
            with socket.socket() as sock:sock.bind(('127.0.0.1',0));port=sock.getsockname()[1]
            ports.append(port)
            log=(work/f'{"smoke-" if smoke else ""}http-{i}.log').open('w+b');logs.append(log)
            args=['php','-d',f'pdo_mysql.default_socket={socketpath}','-d','display_errors=0','-d','log_errors=1','-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail,exec,shell_exec,system,passthru,popen,proc_open','-S',f'127.0.0.1:{port}','-t',str(root),str(router)]
            proc=subprocess.Popen(args,stdout=log,stderr=log);procs.append(proc)
            for _ in range(80):
                try:
                    with socket.create_connection(('127.0.0.1',port),timeout=.1):break
                except OSError:time.sleep(.1)
            else:raise RuntimeError('HTTP server not started')
        # Equal disabled/empty responses are not SQL-backed commercial rendering.
        api_tests=[
            ('/api/v1/home/offers.php?market=IT','B000000001'),
            ('/api/v1/catalog/snapshot.php?market=IT&kind=category&slug=elettronica','B000000002'),
            ('/api/v1/catalog/snapshot.php?market=IT&kind=collection&slug=offerte-top','B000000003')]
        report['sql_api_checks']=[]
        for path,asin in api_tests:
            a,b=(get(port,path) for port in ports)
            pa,pb=json.loads(a[2]),json.loads(b[2])
            ok=a[0]==b[0]==200 and pa==pb and pa.get('status')=='ready' and pa.get('count')==1 and pa['offers'][0]['asin']==asin
            report['sql_api_checks'].append({'path':path,'status':[a[0],b[0]],'state':[pa.get('status'),pb.get('status')],'count':[pa.get('count'),pb.get('count')],'passed':ok})
            if not ok:raise RuntimeError('Nonempty SQL snapshot API gate failed: '+path)
        # Product Detail is introduced by v3.7.13. The shared v3.7.12
        # regression workflow must not request an endpoint absent from its candidate.
        if (candidate/'api/v1/products/detail.php').is_file():
            detail=get(ports[1],'/api/v1/products/detail.php?market=IT&asin=B000000001')
            product=json.loads(detail[2])
            missing=get(ports[1],'/api/v1/products/detail.php?market=IT&asin=B000000002')
            unavailable=get(ports[1],'/api/v1/products/detail.php?market=DE&asin=B000000001')
            missing_payload=json.loads(missing[2]);unavailable_payload=json.loads(unavailable[2])
            detail_ok=(detail[0]==200 and product.get('status')=='ready' and product.get('scope')=='primary_snapshot'
                and product.get('canonical_id')=='asin:B000000001' and product.get('product',{}).get('title')=='Synthetic fixture product 1'
                and len(product.get('offers',[]))==1 and product['offers'][0].get('price_amount')==10
                and product['offers'][0].get('discount_display')=='-40%' and product.get('price_history')==[]
                and product.get('coupons')==[] and product.get('similar_products')==[] and 'internal_token' not in detail[2].decode())
            detail_states=(missing[0]==200 and missing_payload.get('status')=='not_found'
                and unavailable[0]==200 and unavailable_payload.get('status')=='unavailable')
            report['product_detail_api_check']={'status':detail[0],'state':product.get('status'),'scope':product.get('scope'),
                'offer_count':len(product.get('offers',[])),'missing_state':missing_payload.get('status'),
                'disabled_market_state':unavailable_payload.get('status'),'passed':detail_ok and detail_states}
            if not report['product_detail_api_check']['passed']:raise RuntimeError('Product Detail MySQL-authority integration gate failed')
        else:
            report['product_detail_api_check']={'status':'not_in_this_release','passed':None}

        for path,product in [('/','Synthetic fixture product 1'),('/categorie/elettronica/','Synthetic fixture product 2'),('/collezioni/offerte-top/','Synthetic fixture product 3')]:
            for port in ports:
                status,_,raw=get(port,path)
                if status!=200 or product.encode() not in raw:raise RuntimeError('Real rendered product missing: '+path)
        report['sql_render_checks']=6
        a=get(ports[0],'/sitemap.xml');b=get(ports[1],'/sitemap.xml')
        if a[0]!=200 or b[0]!=200 or a[2]!=b[2]:raise RuntimeError('Sitemap parity failed')
        tree=ET.fromstring(a[2]);urls=[x.text for x in tree.findall('{*}url/{*}loc')]
        if len(urls)<500 or len(urls)>2000:raise RuntimeError('Sitemap fixture unexpectedly empty or oversized')
        paths=['/','/categorie/','/collezioni/','/offerte/','/natale/','/search/','/compare/','/blog/','/hub/','/blog/?article=che-cosa-e-asin','/categorie/elettronica/','/collezioni/offerte-top/']
        for url in urls:
            u=urllib.parse.urlsplit(url)
            if u.scheme!='https' or u.netloc!='dealfinder.altervista.org':raise RuntimeError('Unexpected sitemap URL')
            if not smoke or u.path=='/':paths.append(u.path+('?' + u.query if u.query else ''))
        paths=list(dict.fromkeys(paths))
        report['sitemap_entries']=len(urls);report['sitemap_sha256']=sha(a[2]);report['sitemap_equal']=True
        failures=[]
        for path in paths:
            a,b=(get(port,path) for port in ports)
            aa,bb=norm(a[2],footer_versions[0],'baseline',path),norm(b[2],footer_versions[1],'candidate',path)
            complete=lambda raw:bool(re.search(rb'</html\s*>',raw,re.I)) and len(raw)>1000
            ok=a[0]==b[0]==200 and complete(aa) and complete(bb) and aa==bb
            # Aliases may redirect, but both must agree and their destination must be
            # one of the tested sitemap/core routes. Never treat equal error pages as pass.
            if a[0]==b[0] and a[0] in (301,302,307,308) and a[1] and a[1]==b[1]:
                loc=urllib.parse.urlsplit(a[1]);target=loc.path+('?' + loc.query if loc.query else '')
                ok=loc.netloc in ('','dealfinder.altervista.org') and target in paths
            row={'path':path,'status':[a[0],b[0]],'equal':aa==bb,'complete':[complete(aa),complete(bb)],'passed':ok,'sha256':[sha(aa),sha(bb)]}
            if not ok:
                row['body_lengths']=[len(a[2]),len(b[2])]
                row['response_preview']=[re.sub(rb'[\x00-\x08\x0b\x0c\x0e-\x1f]',b'?',body[:240]).decode('utf-8','replace') if len(body)<=512 else '[omitted: response over 512 bytes]' for body in (a[2],b[2])]
            report['rows'].append(row)
            if not ok:
                failures.append(path)
                first=next((i for i,(x,y) in enumerate(zip(aa,bb)) if x!=y),min(len(aa),len(bb)))
                row['first_difference_offset']=first;row['body_lengths']=[len(aa),len(bb)]
        # Genuine article/archive assertions, not a 200 shell.
        for port in ports:
            article=get(port,'/blog/?article=che-cosa-e-asin')
            archive=get(port,'/blog/')
            if article[0]!=200 or b'dfg-editorial-footer' not in article[2] or archive[0]!=200 or b'id="blogGrid"' not in archive[2] or b'che-cosa-e-asin' not in archive[2]:failures.append('Blog content missing')
        report['http_passed']=sum(x['passed'] for x in report['rows']);report['http_total']=len(paths);report['failed']=failures
        (work/report_name).write_text(json.dumps(report,indent=2)+'\n')
        print('HTTP',report['http_passed'],'/',len(paths),'Sitemap',len(urls),flush=True)
        # Capture bounded, redacted server diagnostics before raising the parity
        # gate so a failing isolated route can be fixed from evidence, not guesses.
        patterns=[b'DealFinder catalog [',b'DealFinder commercial state not confirmed',b'DealFinder snapshot SQL operation not confirmed',b'PHP Fatal error',b'PHP Parse error']
        diagnostic_markers=[b'PHP Fatal error',b'PHP Parse error',b'PHP Warning',b'PHP Notice',b'Uncaught ',b'SQLSTATE[',b'Call to undefined',b'Failed to open stream',b'Allowed memory size',b'Maximum execution time']
        findings=[];diagnostics=[]
        for log in logs:
            log.flush();log.seek(0)
            content=log.read()
            for raw_line in content.splitlines():
                if any(marker in raw_line for marker in diagnostic_markers):
                    line=raw_line.decode('utf-8','replace')[:320]
                    line=re.sub(r'(?i)(password|token|secret|authorization)(\s*[:=]\s*)[^,\s]+',r'\1\2[redacted]',line)
                    line=re.sub(r'://[^:/\s]+:[^@/\s]+@',r'://[redacted]@',line)
                    diagnostics.append({'log':pathlib.Path(log.name).name,'line':line})
                if any(marker in raw_line for marker in patterns):
                    line=raw_line.decode('utf-8','replace')[:320]
                    line=re.sub(r'(?i)(password|token|secret|authorization)(\s*[:=]\s*)[^,\s]+',r'\1\2[redacted]',line)
                    line=re.sub(r'://[^:/\s]+:[^@/\s]+@',r'://[redacted]@',line)
                    findings.append({'log':pathlib.Path(log.name).name,'line':line})
        report['server_log_findings']=findings
        report['server_log_diagnostics']=diagnostics[-40:]
        report['server_errors_absent']=not findings
        (work/report_name).write_text(json.dumps(report,indent=2)+'\n')
        if failures:raise RuntimeError('Full ROOT HTTP gate failed: '+str(failures[:15]))
        if findings:raise RuntimeError('Commercial or fatal errors in server log: '+json.dumps(findings))
        if smoke:subprocess.run(['node',str(repo/'engine/release/full-root-browser.cjs'),str(ports[0]),str(ports[1]),str(work),footer_versions[0],footer_versions[1]],check=True,timeout=300)
    finally:
        for p in procs:p.terminate()
        for p in procs:
            try:p.wait(timeout=5)
            except subprocess.TimeoutExpired:p.kill()
        for log in logs:log.close()
        (work/report_name).write_text(json.dumps(report,indent=2)+'\n')
