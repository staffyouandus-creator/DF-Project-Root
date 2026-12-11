#!/usr/bin/env python3
"""Reproduce the exact version-only overlay included in the delivered v3.7.12 kit.
Apply AFTER assemble-v3712-qa.py, to the hash-verified disposable candidate.
No production access or database mutations.
"""
import hashlib,pathlib,subprocess,sys
root=pathlib.Path(sys.argv[1]).resolve()
if root.name!='df-runtime-wiring-candidate' or not root.is_dir():
 raise SystemExit('Explicit disposable candidate required')
sha=lambda raw:hashlib.sha256(raw).hexdigest()
expected={
 'app/config/portal.php':('7d82346728bb7093efcec0b0d3db78461ce38e08d5df15fc029ed20ea9f5495e','8600c86babba9e30f7921afcfe81617414a53b17648f9d1ec655b4cb4035ddbd'),
 'app/modules/admin/AdminSystem.php':('4f38382ccefae26f356ad3e30f68e2a4040657787c0e8b2b4c196f8f72cf1052','28cd83d243435853ea2027630f41906a651852db28a156c1f5d27f6d1639b2ea'),
 'app/modules/admin/AdminCockpitRenderer.php':('009f9062c992247230b397ffd2b82f0f1d28775158dce6e4bdb4e0d0aef50c93','ed20f433e7dd6f58f385d82c06b4fedf84db3a88fde5c7fe988b52c916f5c4b9'),
}
src={}
for p,(before,after) in expected.items():
 f=root/p
 if f.is_symlink() or f.resolve()!=f or sha(f.read_bytes())!=before:raise ValueError('Unexpected source '+p)
 src[p]=f.read_bytes().decode('utf-8')
def rep(p,a,b):
 if src[p].count(a)!=1:raise ValueError('Anchor mismatch '+p)
 src[p]=src[p].replace(a,b)
p='app/config/portal.php'
rep(p,"/**\n * Versione del solo portale, mostrata nell'interfaccia e usata per il rilascio.\n * [TECNICO] Aggiornare a ogni release del portale; non modificare qui le\n * versioni indipendenti di Hub (site.php) e Search (search.php).\n */\nreturn ['version' => '3.7.10.6',", """ /** Versione Portal/Blog: unica fonte, il manifest distribuito. */
$release = require __DIR__.'/release-manifest.php';
$version = $release['version'] ?? null;
if (!is_string($version) || !preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D', $version)) {
    throw new RuntimeException('Versione DealFinder non valida');
}
return ['version' => $version,""".lstrip())
p='app/modules/admin/AdminSystem.php'
rep(p,"    public static function applicationVersions(): array {return ['DealFinder'=>self::releaseLabel()];}", """    /** Versioni applicative locali: Portal e Blog ereditano il manifest;
     * Compare condivide il motore Search, Hub conserva la versione autonoma. */
    public static function applicationVersions(): array {
        $label=static fn($v)=>is_string($v)&&preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+(?:\\.[0-9]+)?$/D',$v)?'v'.$v:'N/D';
        $portal=$label(DF_ConfigRegistry::load('portal')['version']??null);
        $search=$label(DF_ConfigRegistry::load('search')['version']??null);
        $hub=$label(DF_ConfigRegistry::load('site')['version']??null);
        return ['Portal'=>$portal,'Blog'=>$portal,'Search'=>$search,'Compare'=>$search,'Hub'=>$hub];
    }""")
p='app/modules/admin/AdminCockpitRenderer.php'
rep(p,"        $body.='</div></div>';\n        return $body;", """        $body.='<section class="card df-cockpit-card is-panel"><div class="card-body"><div class="df-cockpit-head"><h2>Versioni applicazioni</h2>'.$icon('history').'</div><p class="df-cockpit-detail small">Versioni locali installate.</p><div class="table-responsive"><table class="table table-sm table-vcenter mb-0 df-cockpit-table"><thead><tr><th>Applicazione</th><th>Versione</th></tr></thead><tbody>';
        foreach(DF_AdminSystem::applicationVersions() as $name=>$version){
            $body.='<tr><th scope="row">'.$e($name).'</th><td>'.$e($version).'</td></tr>';
        }
        $body.='</tbody></table></div></div></section>';
        $body.='</div></div>';
        return $body;""")
for p,s in src.items():
 if sha(s.encode('utf-8'))!=expected[p][1]:raise ValueError('Delivered output mismatch '+p)
for p,s in src.items():
 f=root/p;f.write_bytes(s.encode('utf-8'));subprocess.run(['php','-l',str(f)],check=True)
print('PASS exact delivered version alignment overlay')
