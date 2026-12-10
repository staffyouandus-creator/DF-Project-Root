#!/usr/bin/env python3
"""Actual R17 R12 source overlay, applied AFTER runtime-admin-wiring. Candidate only."""
import hashlib,json,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve(); manifest=json.loads(pathlib.Path(sys.argv[2]).read_text())
if root.name!='df-runtime-wiring-candidate' or not root.is_dir():raise SystemExit('Explicit disposable ROOT required')
if manifest['version']!='3.7.11' or manifest['channel']!='rc' or manifest['rc_sequence']!=11 or len(set(manifest['components']))!=20:raise ValueError('Release manifest differs')
paths=['app/config/release-manifest.php','app/modules/admin/AdminSystem.php','app/modules/admin/AdminScreen.php','app/modules/admin/AdminCockpitRenderer.php','app/modules/admin/AdminSystemRenderer.php']
before=['fa5b7ac4f6ee25baad6c4cb295498a7c2eb484d3f902b3f4ccb85a6f8c44ae66','fb4441681d9286a4006446184d48c127ad83ba67a7fdd9634af3aaa139de28fd','1b031e9e5f02c18f100122b757695c5fe549d3160bb5710d5e1fa41b9b547dd5','de0c49052a9ae4b440571f602357de0a7f5fd1ec1bac9c5868a29f25f6f59135','6f5b9e2265f0caf3d3cffc1ee76bb906235dcd1df3c0354dca1c4f8105d5bc02']
after=['b833a794b5849efe1cda8e26ee3434ad92e3ef2b7212971e8f1a7a093ba1ce00','4f38382ccefae26f356ad3e30f68e2a4040657787c0e8b2b4c196f8f72cf1052','9b7486e6ce59262ea526983fb977771badfd2ceb8389a8563734d635c3b06a7b','8b081d5efede0d59a2f03ada1dd5c861f3bc33194d62c02fb1ea32e563e82d14','c315e0c1d0bfa45b2db9f381f0bf7d0b3558d7f9154a1a41f7a22663ece38bf9']
sha=lambda b:hashlib.sha256(b).hexdigest()
for p,h in zip(paths,before):
    f=root/p
    if not f.is_file() or f.is_symlink() or f.resolve()!=f or sha(f.read_bytes())!=h:raise ValueError('Source mismatch: '+p)
out={p:(root/p).read_bytes().decode() for p in paths}
def rep(p,a,b,n=1):
    s=out[p]
    if s.count(a)!=n:raise ValueError('Anchor mismatch: '+p)
    out[p]=s.replace(a,b)
def between(p,a,b,new):
    s=out[p]
    if s.count(a)!=1:raise ValueError('Anchor mismatch: '+p)
    start=s.index(a);end=s.index(b,start);out[p]=s[:start]+new+s[end:]
p=paths[0]
strings=',\n        '.join("'"+s.replace("'","\\'")+"'" for s in manifest['components'])
out[p]="<?php\ndeclare(strict_types=1);\nreturn [\n    'version'=>'3.7.11',\n    'channel'=>'rc',\n    'rc_sequence'=>11,\n    'components'=>[\n        "+strings+"\n    ]\n];\n"
p=paths[1]
between(p,'    public static function releaseManifest(): array {','    public static function report(array $member, PDO $pdo): array {','''    public static function releaseManifest(): array {
        $m=DF_ConfigRegistry::load('release');
        if(!is_array($m)||!is_string($m['version']??null)||!preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D',$m['version'])||!in_array($m['channel']??null,['rc','stable'],true)||!is_int($m['rc_sequence']??null)||$m['rc_sequence']<11||!is_array($m['components']??null)||count($m['components'])!==20||count(array_unique($m['components']))!==20)throw new RuntimeException('Registro DealFinder non valido');
        return $m;
    }
    public static function releaseLabel(): string {
        $m=self::releaseManifest();return 'v'.$m['version'].($m['channel']==='rc'?' (RC'.$m['rc_sequence'].')':'');
    }
    public static function applicationVersions(): array {return ['DealFinder'=>self::releaseLabel()];}
''')
rep(p,"'version'=>DF_ConfigRegistry::load('portal')['version'],'platform_release'=>$manifest['platform_release'],'release_status'=>$manifest['release_status']","'version'=>$manifest['version'],'release_label'=>self::releaseLabel()")
p=paths[2]
rep(p,"        $platformRelease=self::e((string)DF_ConfigRegistry::load('release')['platform_release']);\n        $releaseStatus=self::e((string)DF_ConfigRegistry::load('release')['release_status']);","        $releaseLabel=self::e(DF_AdminSystem::releaseLabel());")
rep(p,"'.$platformRelease.' · '.$releaseStatus.' · Portale v'.$version.'","'.$releaseLabel.'",2)
rep(p,"'.$platformRelease.' · '.$releaseStatus.'<br>Portale v'.$version.'","'.$releaseLabel.'")
between(p,"        $body.='<section class=\"card mt-3\"><div class=\"card-header\"><h2 class=\"card-title\">Versioni applicazioni —", "        self::shell('Panoramica generale',$body,$m);",'''        $body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Versione DealFinder</h2></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Prodotto</th><th>Versione</th></tr></thead><tbody><tr><th scope="row">DealFinder</th><td>'.self::e(DF_AdminSystem::releaseLabel()).'</td></tr></tbody></table></div></section>';
''')
p=paths[3];rep(p,'Versioni applicazioni','Versione DealFinder');rep(p,'Versioni locali dei componenti.','Versione unica del prodotto.')
rep(p,"        foreach(DF_AdminSystem::applicationVersions() as $name=>$row) {\n            $detail='FE '.$row['frontend_release'].' · BE '.$row['backend_release'].' · App '.$row['application_version'].' · '.$row['application_relation'];\n            $body.='<tr><th scope=\"row\">'.$e($name).'</th><td>'.$e($detail).'</td></tr>';\n        }","        foreach(DF_AdminSystem::applicationVersions() as $name=>$label) {\n            $body.='<tr><th scope=\"row\">'.$e($name).'</th><td>'.$e($label).'</td></tr>';\n        }")
p=paths[4];rep(p,"'Release piattaforma'=>$r['platform_release'],'Stato release'=>$r['release_status'],'Versione Portale'=>$r['version']","'Versione DealFinder'=>$r['release_label']");rep(p,'Versioni applicazioni: vedi Dashboard','Versione DealFinder: vedi Dashboard')
for p,h in zip(paths,after):
    if sha(out[p].encode())!=h or 'platform_release' in out[p] or 'release_status' in out[p]:raise ValueError('Output mismatch: '+p)
for p in paths:
    (root/p).write_bytes(out[p].encode());subprocess.run(['php','-l',str(root/p)],check=True)
print('PASS exact-source version overlay, five files, unified RC11 UI')
