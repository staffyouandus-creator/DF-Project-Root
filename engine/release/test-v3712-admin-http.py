#!/usr/bin/env python3
"""Normal Admin enrollment/login/TOTP and read-only maintenance HTTP regression.
Disposable CI only. Local server supplies the trusted CGI transport/Basic identity;
PHP-Auth, session cookies, CSRF, MFA and application permissions are the real code.
Never connects to production or prints credentials, recovery codes, cookies or HTML.
"""
import base64,contextlib,hashlib,hmac,http.client,json,os,pathlib,re,secrets,select,socket,socketserver,struct,subprocess,sys,tempfile,threading,time,urllib.parse
from html.parser import HTMLParser
from http.cookies import SimpleCookie
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_FULL_ROOT_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
work=pathlib.Path(sys.argv[1]).resolve();tmp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
root=work/'df-runtime-wiring-candidate';cfg=root/'app/config'
if not work.is_relative_to(tmp) or work.name not in ('df-v3712-qa','df-v3713-qa') or not root.is_dir():
    raise ValueError('Invalid fixture')
assert json.loads((work/'cutover-report.json').read_text())['passed'] is True
assert json.loads((work/'assembly.json').read_text())['synthetic_only'] is True
local=cfg/'admin.local.php'
expected="<?php return ['database'=>['host'=>'localhost','name'=>'my_dealfinder','user'=>'dfqa','password'=>'dfqa-disposable-only'],'totp_key_hex'=>'"+'a'*64+"'];"
if local.read_text()!=expected or local.is_symlink():raise RuntimeError('Unexpected fixture configuration')
host='dealfinder.altervista.org';entry='/admin/index.php'
token=secrets.token_hex(32);password=secrets.token_urlsafe(32);email='df-fixture@example.invalid'
config={'host':host,'mode':'setup','access_until':int(time.time())+1800,'basic_user':'dfFixture','mfa_policy':'required','totp_key_hex':'a'*64,'setup_email':email,'setup_token_sha256':hashlib.sha256(token.encode()).hexdigest(),'database':{'host':'localhost','name':'my_dealfinder','user':'dfqa','password':'dfqa-disposable-only'},'operational_api_read':True,'operational_config_writes':True,'permanent_verified':True}
def write_config():
    local.write_text("<?php return json_decode('"+json.dumps(config,separators=(',',':'))+"',true,512,JSON_THROW_ON_ERROR);")
write_config()
# Only the server-side trusted transport context is synthetic. No test header
# can supply or alter the authenticated CGI identity.
router=work/'admin-http-router.php'
router.write_text("""<?php
if (($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1'){http_response_code(403);return true;}
$p=parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH);
if(!in_array($p,['/admin/','/admin/index.php'],true)){http_response_code(404);return true;}
$_SERVER['HTTPS']='on';$_SERVER['REMOTE_USER']='dfFixture';$_SERVER['AUTH_TYPE']='Basic';
require $_SERVER['DOCUMENT_ROOT'].'/admin/index.php';
return true;
""")
class Handler(socketserver.BaseRequestHandler):
    def handle(self):
        with socket.create_connection(('127.0.0.1',3306),timeout=10) as upstream:
            upstream.settimeout(None);self.request.settimeout(None);peers={self.request:upstream,upstream:self.request}
            while True:
                ready,_,_=select.select(list(peers),[],[],30)
                if not ready:return
                for s in ready:
                    b=s.recv(65536)
                    if not b:return
                    peers[s].sendall(b)
class Proxy(socketserver.ThreadingUnixStreamServer):
    daemon_threads=True
class Forms(HTMLParser):
    def __init__(self,body):
        super().__init__(convert_charrefs=True);self.forms=[];self.form=None;self.sel=None
        self.feed(body)
    def handle_starttag(self,tag,attrs):
        a=dict(attrs)
        if tag=='form':
            self.form={'inputs':{},'selects':{},'buttons':[]};self.forms.append(self.form)
        if self.form is None:return
        if tag=='input' and a.get('name'):
            self.form['inputs'][a['name']]=(a.get('type','text'),a.get('value',''))
        elif tag=='select' and a.get('name'):
            self.sel=a['name'];self.form['selects'][self.sel]=[]
        elif tag=='option' and self.sel is not None:
            self.form['selects'][self.sel].append(a.get('value',''))
        elif tag=='button':
            self.form['buttons'].append((a.get('name',''),a.get('value','')))
    def handle_endtag(self,tag):
        if tag=='form':self.form=None
        elif tag=='select':self.sel=None
    def action(self,name):
        matches=[f for f in self.forms if f['inputs'].get('action',('',None))[1]==name]
        if not matches:raise RuntimeError('Expected form absent: '+name)
        return matches[0]
class Client:
    def __init__(self,port):self.port=port;self.cookies={}
    def request(self,path=entry,fields=None,origin=None,canonical=True):
        headers={'Host':host if canonical else 'invalid.example','Accept-Encoding':'identity'}
        if self.cookies:headers['Cookie']='; '.join(k+'='+v for k,v in self.cookies.items())
        data=None
        if fields is not None:
            data=urllib.parse.urlencode(fields);headers['Content-Type']='application/x-www-form-urlencoded'
            headers['Origin']='https://'+host if origin is None else origin
        c=http.client.HTTPConnection('127.0.0.1',self.port,timeout=30)
        try:
            c.request('POST' if fields is not None else 'GET',path,body=data,headers=headers)
            r=c.getresponse();raw=r.read(8*1024*1024+1)
            if len(raw)>8*1024*1024:raise RuntimeError('Response limit')
            for k,v in r.getheaders():
                if k.lower()=='set-cookie':
                    cookie=SimpleCookie();cookie.load(v)
                    for name,m in cookie.items():
                        if m.value:self.cookies[name]=m.value
                        else:self.cookies.pop(name,None)
            return r.status,r.getheader('Location'),raw.decode('utf-8','replace')
        finally:c.close()
    def form(self,action,path=entry,**fields):
        status,_,body=self.request(path)
        if status!=200:raise RuntimeError('GET form failed: '+action+' status '+str(status))
        f=Forms(body).action(action);values={k:v for k,(t,v) in f['inputs'].items() if t=='hidden'}
        values.update(fields);return self.request(entry,values)
def totp(seed,step=None):
    key=base64.b32decode(seed+'='*((-len(seed))%8),casefold=False)
    at=int(time.time())//30 if step is None else step
    data=hmac.new(key,struct.pack('>Q',at),hashlib.sha1).digest()
    off=data[-1]&15
    return str((struct.unpack('>I',data[off:off+4])[0]&0x7fffffff)%1000000).zfill(6)
def fresh_step(previous):
    # Only for a normal fresh TOTP in this disposable test.
    deadline=time.monotonic()+35
    while int(time.time())//30<=previous or int(time.time())%30>25:
        if time.monotonic()>deadline:raise RuntimeError('Fixture TOTP time unavailable')
        time.sleep(.25)
    return int(time.time())//30
checks=[]
def ck(ok,label):
    if not ok:raise RuntimeError(label)
    checks.append(label)
report={'synthetic_database':True,'trusted_cgi_simulated':True,'actual_php_auth':True,'passed':False,'checks':checks}
try:
    with contextlib.ExitStack() as stack:
        sock=str(pathlib.Path(stack.enter_context(tempfile.TemporaryDirectory(prefix='dfadmsql-')))/'mysql.sock')
        proxy=Proxy(sock,Handler);stack.callback(proxy.server_close);threading.Thread(target=proxy.serve_forever,daemon=True).start();stack.callback(proxy.shutdown)
        with socket.socket() as s:s.bind(('127.0.0.1',0));port=s.getsockname()[1]
        args=['php','-d','opcache.enable_cli=0','-d',f'pdo_mysql.default_socket={sock}','-d','display_errors=0','-d','log_errors=1','-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail,exec,shell_exec,system,passthru,popen,proc_open','-S',f'127.0.0.1:{port}','-t',str(root),str(router)]
        # Keep server output private; never publish session or credential material.
        log=stack.enter_context((work/'admin-http-private.log').open('w+b'))
        proc=subprocess.Popen(args,stdout=log,stderr=log)
        def stop():
            proc.terminate()
            try:proc.wait(timeout=5)
            except subprocess.TimeoutExpired:proc.kill()
        stack.callback(stop)
        for _ in range(80):
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):break
            except OSError:time.sleep(.1)
        else:raise RuntimeError('Local PHP server unavailable')
        c=Client(port)
        ck(c.request(canonical=False)[0]==503,'Noncanonical host refused')
        ck(c.form('setup',setup_token=token,password=password)[0]==303,'Real first-account provisioning')
        ck(c.form('totp_prepare')[0]==303,'Real TOTP preparation')
        status,_,body=c.request()
        seed=re.search(r'<code>([A-Z2-7]{16,128})</code>',body)
        ck(status==200 and seed is not None,'Enrollment form')
        secret=seed.group(1)
        step=fresh_step(-1)
        status,_,body=c.form('totp_enable',code=totp(secret,step))
        ck(status==200 and 'TOTP configurato' in body,'Real TOTP enrollment and session closure')
        config.update(mode='permanent',access_until=0)
        # Restart the disposable PHP server after the explicit configuration
        # mode transition: do not rely on process-local file/accelerator state.
        # No auth state, database counters or session files are altered.
        write_config()
        stop()
        proc=subprocess.Popen(args,stdout=log,stderr=log)
        for _ in range(80):
            try:
                with socket.create_connection(('127.0.0.1',port),timeout=.1):break
            except OSError:time.sleep(.1)
        else:raise RuntimeError('Local PHP server unavailable after mode transition')
        c=Client(port)
        inventory=entry+'?section=api-cache&dataset=real&filesystem_inventory=1'
        maintenance=entry+'?section=api-cache&dataset=real&runtime_maintenance=1'
        status,loc,body=c.request(inventory)
        flags={'http_status':status,'login_screen':'Accesso amministrativo' in body,'inventory_visible':'Manutenzione filesystem</h2>' in body,'setup_screen':'Configurazione iniziale' in body,'mfa_screen':'Verifica a due fattori' in body,'redirect_present':loc is not None}
        report['anonymous_inventory_observation']=flags
        ck(status==200 and not flags['inventory_visible'] and flags['login_screen'],'Unauthenticated inventory not exposed: '+json.dumps(flags,sort_keys=True))
        ck(c.form('login',email=email,password=password)[0]==303,'Real password login')
        status,_,body=c.request()
        ck(status==200 and 'Verifica a due fattori' in body,'Real pending MFA challenge')
        step=fresh_step(step)
        ck(c.form('mfa',factor='totp',code=totp(secret,step))[0]==303,'Real successful TOTP')
        status,_,body=c.request()
        manifest=(root/'app/config/release-manifest.php').read_text(encoding='utf-8')
        match=re.search(r"'version'\s*=>\s*'([0-9]+\.[0-9]+\.[0-9]+)'",manifest)
        if not match:raise RuntimeError('Portal release manifest version unavailable')
        portal_version='v'+match.group(1)
        versions={'Portal':portal_version,'Blog':portal_version,'Search':'v4.3.16','Compare':'v4.3.16','Hub':'v9.4.0'}
        ck(status==200 and portal_version in body and 'Stato operativo e autorizzazioni' in body and '<h2>Versione DealFinder</h2>' not in body and '<h2>Versioni applicazioni</h2>' in body and all(f'<tr><th scope="row">{app}</th><td>{version}</td></tr>' in body for app,version in versions.items()),'Authenticated single-screen cockpit and exact five app versions')
        status,_,body=c.request(inventory)
        ck(status==200 and 'Manutenzione filesystem</h2>' in body and 'File regolari:' in body,'Authenticated metadata inventory')
        ck(c.form('logout')[0] in (200,303),'Normal session logout')
        # Reproduce the migration login sequence, in the disposable ROOT only.
        pause=cfg/'portal-writers.pause'
        ck(not pause.exists(),'Fixture not paused before test')
        pause.touch(exist_ok=False)
        c=Client(port)
        ck(c.form('login',email=email,password=password)[0]==303,'Real password login during writer pause')
        step=fresh_step(step)
        ck(c.form('mfa',factor='totp',code=totp(secret,step))[0]==303,'Real TOTP during writer pause')
        status,loc,_=c.request()
        ck(status==303 and loc and 'runtime_maintenance=1' in loc,'Paused dashboard safely redirects')
        status,_,body=c.request(maintenance)
        ck(status==200 and 'Riconcilia cache legacy (sola lettura)' in body,'Maintenance operation present')
        f=Forms(body).action('runtime_authority_transition')
        values={k:v for k,(t,v) in f['inputs'].items() if t=='hidden'}
        for name,(typ,value) in f['inputs'].items():
            if typ=='password':values[name]=password
            elif typ=='checkbox':values[name]=value or 'on'
        choices=[name for name,options in f['selects'].items() if 'inspect-legacy-cache' in options]
        ck(len(choices)==1,'Read-only operation choice')
        values[choices[0]]='inspect-legacy-cache'
        for name,value in f['buttons']:
            if name and value=='preview':values[name]=value
        ck(c.request(entry,dict(values,csrf='invalid'))[0]==403,'CSRF rejection under pause')
        status,loc,body=c.request(entry,values)
        if status==303 and loc and loc.startswith(entry):status,_,body=c.request(loc)
        ck(status==200 and 'Riconciliazione di sola lettura' in body and 'nessuna cancellazione eseguita o autorizzata' in body,'Real authorized reconciliation')
        ck(pause.is_file() and (root/'app/cache/portal-writer-barrier.lock').is_file(),'Maintenance fence preserved')
        report['passed']=True
finally:
    (work/'admin-http-report.json').write_text(json.dumps(report,indent=2)+'\n')
print(f'PASS {len(checks)} actual Admin HTTP enrollment, MFA and read-only maintenance assertions')
