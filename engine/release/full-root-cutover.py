#!/usr/bin/env python3
"""Run real consumers in fresh PHP processes; isolated MySQL over local socket."""
import contextlib,json,os,pathlib,select,socket,socketserver,subprocess,sys,tempfile,threading
if os.getenv('GITHUB_ACTIONS')!='true' or os.getenv('DF_FULL_ROOT_DISPOSABLE')!='YES':raise SystemExit('CI only')
work=pathlib.Path(sys.argv[1]).resolve(); temp=pathlib.Path(os.environ['RUNNER_TEMP']).resolve()
if not work.is_relative_to(temp):raise RuntimeError('Invalid work directory')
root=work/'df-runtime-wiring-candidate'; cfg=root/'app/config'
if not root.is_dir() or not (work/'assembly.json').is_file():raise RuntimeError('Verified assembly required')
if (cfg/'admin.local.php').exists():raise RuntimeError('Unexpected private fixture config')
(cfg/'admin.local.php').write_text("<?php return ['database'=>['host'=>'localhost','name'=>'my_dealfinder','user'=>'dfqa','password'=>'dfqa-disposable-only'],'totp_key_hex'=>'"+'a'*64+"'];")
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
report={'schema':1,'synthetic_database':True,'actual_candidate':True,'phases':[],'certified_live':False}
try:
    with contextlib.ExitStack() as stack:
        sock=str(pathlib.Path(stack.enter_context(tempfile.TemporaryDirectory(prefix='dfcut-')))/'mysql.sock')
        proxy=Proxy(sock,Handler);stack.callback(proxy.server_close);threading.Thread(target=proxy.serve_forever,daemon=True).start();stack.callback(proxy.shutdown)
        for phase in ['activate','mysql-consumers','rollback','legacy-consumers','reactivate','reactivated']:
            args=['php','-d',f'pdo_mysql.default_socket={sock}','-d','allow_url_fopen=0','-d','disable_functions=curl_exec,curl_multi_exec,fsockopen,pfsockopen,stream_socket_client,mail,exec,shell_exec,system,passthru,popen,proc_open',str(pathlib.Path(__file__).with_name('full-root-cutover.php')),str(root),phase]
            r=subprocess.run(args,capture_output=True,text=True,timeout=60)
            print(r.stdout,flush=True)
            if r.returncode:
                print(r.stderr,flush=True);raise RuntimeError('Cutover phase failed: '+phase)
            report['phases'].append(json.loads(r.stdout.strip().splitlines()[-1]))
    report['passed']=True
finally:
    (work/'cutover-report.json').write_text(json.dumps(report,indent=2)+'\n')
