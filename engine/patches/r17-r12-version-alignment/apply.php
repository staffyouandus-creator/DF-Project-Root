<?php
declare(strict_types=1);
$root=realpath($argv[1]??'');
if($root===false||!is_file($root.'/app/config/Config.php')||!is_file($root.'/app/config/portal.php')){fwrite(STDERR,"R17 R12: ROOT non valida\n");exit(2);}
$replace=static function(string $rel,string $old,string $new,int $expected=1)use($root):void{
 $p=$root.'/'.$rel;if(!is_file($p))throw new RuntimeException('File assente: '.$rel);
 $s=file_get_contents($p);$n=substr_count($s,$old);if($n!==$expected)throw new RuntimeException('Anchor non univoco '.$rel.': '.$n);
 if(file_put_contents($p,str_replace($old,$new,$s),LOCK_EX)===false)throw new RuntimeException('Scrittura fallita: '.$rel);
};
$optional=static function(string $rel,string $old,string $new,int $expected=1)use($root,$replace):void{
 if(!is_file($root.'/'.$rel)){echo 'SKIP fixture ridotto: '.$rel.PHP_EOL;return;}$replace($rel,$old,$new,$expected);
};
$write=static function(string $rel,string $content)use($root):void{
 $p=$root.'/'.$rel;if(file_exists($p))throw new RuntimeException('File già presente: '.$rel);
 if(!is_dir(dirname($p))&&!mkdir(dirname($p),0755,true)&&!is_dir(dirname($p)))throw new RuntimeException('Directory non creabile');
 if(file_put_contents($p,$content,LOCK_EX)===false)throw new RuntimeException('Creazione fallita: '.$rel);
};

$entries=[
 'Portal'=>['portal','independent','PHP SSR; React ProductCard progressivo; Next.js non pubblicato.','Versione autonoma Portale.'],
 'Search'=>['search','independent','Renderer PHP e asset Search; Next.js solo laboratorio.','Motore Search autonomo.'],
 'Compare'=>['search','shared','Renderer PHP e compare.js; UI condivisa con Search.','Versione applicativa condivisa con Search.'],
 'Hub'=>['site','independent','Renderer PHP e asset Hub; Next.js non pubblicato.','Versione autonoma Hub; schema catalogo separato.'],
 'Blog'=>['portal','inherited','PHP SSR + isola React article-navigation R17 R11; fallback PHP.','CMS Blog SQL autorevole; versione ereditata dal Portale.'],
 'Administration Center'=>['portal','inherited','Interfaccia Admin PHP; matrice FE/BE allineata.','Backend Admin e sicurezza; eredita Portale.'],
 'Amazon Forward'=>['portal','inherited','Pagina transizione PHP; nessun bundle autonomo.','Modulo inoltro; eredita Portale.'],
 'CMS Partner Tag'=>['portal','inherited','Gestione Admin condivisa.','MySQL autorevole; eredita Portale.'],
 'CMS Personalizzazione'=>['portal','inherited','Gestione Admin condivisa.','MySQL autorevole; eredita Portale.'],
 'CMS Metadati SEO'=>['portal','inherited','Gestione Admin SEO.','MySQL autorevole; eredita Portale.'],
 'CMS Catalogo HERO'=>['portal','inherited','Creatività pubbliche e Admin; media su filesystem.','Catalogo campagne MySQL autorevole; media immutabili.'],
 'API & Cache'=>['portal','inherited','Dashboard operativa nell’Admin condiviso.','Servizi API/cache e stati SQL per domini migrati.'],
 'Newsletter'=>['portal','inherited','Form pubblici e gestione Admin.','Eredita Portale; connessione dati privata.'],
 'Creators API e credenziali'=>['search','shared','Configurazione Admin; nessun bundle autonomo.','Servizio Search; schema credenziali 3.2 non è release; vault SQL cifrato da sviluppare.'],
 'Dynamic Promotion Studio'=>['portal','inherited','Componente UI Admin 2.2; non è release piattaforma.','Persistenza e servizi Portale.'],
 'Offerte e catalogo'=>['portal','inherited','Renderer PHP e componenti React progressivi.','Servizi commerciali e repository SQL.'],
 'Categorie e Collezioni'=>['portal','inherited','PHP e React progressivo; Next.js non live.','Read model e servizi Portale.'],
 'React ProductCard'=>['portal','inherited','Bundle React ProductCard R17; React 19.2.1 è versione libreria.','Dati e bootstrap PHP same-origin.'],
 'React Blog Navigation'=>['portal','inherited','Bundle React R17 R11, handoff DOM esatto e fallback PHP.','Payload JSON allowlist generato da PHP.'],
 'Hub — catalogo estensioni browser'=>['site','inherited','Ogni estensione conserva la propria versione publisher.','Eredita Hub; schema catalogo 8.3 distinto dal semver.'],
];
$extensions=[];
foreach($entries as $name=>$e)$extensions[$name]=[
 'frontend_release'=>'R17 R12','backend_release'=>'R17 R12',
 'application_source'=>$e[0],'application_relation'=>$e[1],
 'frontend_note'=>$e[2],'backend_note'=>$e[3]
];
$manifest="<?php\ndeclare(strict_types=1);\nreturn ".var_export([
 'platform_release'=>'R17 R12','release_status'=>'Release Candidate','release_line'=>'R17','release_number'=>12,'extensions'=>$extensions
],true).";\n";
$write('app/config/release-manifest.php',$manifest);
$replace('app/config/Config.php',"        'portal' => 'portal.php',\n","        'portal' => 'portal.php',\n        'release' => 'release-manifest.php',\n");

$methods=<<<'PHP'
    public static function releaseManifest(): array {
        $manifest=DF_ConfigRegistry::load('release');
        if(!is_array($manifest)||!is_string($manifest['platform_release']??null)||!in_array($manifest['release_status']??null,['Development','Alpha','Beta','Release Candidate','Stable'],true)||!is_array($manifest['extensions']??null))throw new RuntimeException('Registro release non valido');
        return $manifest;
    }
    public static function applicationVersions(): array {
        $manifest=self::releaseManifest();
        $sources=[
            'portal'=>['version'=>DF_ConfigRegistry::load('portal')['version']??null,'label'=>'Portale'],
            'search'=>['version'=>DF_ConfigRegistry::load('search')['version']??null,'label'=>'Search'],
            'site'=>['version'=>DF_ConfigRegistry::load('site')['version']??null,'label'=>'Hub'],
        ];
        $clean=static fn($v)=>is_string($v)&&preg_match('/^[0-9]+\.[0-9]+\.[0-9]+(?:\.[0-9]+)?$/D',$v)?$v:'N/D';
        $platform=$manifest['platform_release'];$rows=[];
        foreach($manifest['extensions'] as $name=>$spec){
            $front=$spec['frontend_release']??null;$back=$spec['backend_release']??null;$source=$spec['application_source']??null;$relation=$spec['application_relation']??null;
            if($front!==$platform||$back!==$platform||!isset($sources[$source])||!in_array($relation,['independent','shared','inherited'],true))throw new RuntimeException('Versionamento non allineato: '.$name);
            $rows[$name]=[
                'frontend_release'=>$front,'backend_release'=>$back,
                'application_version'=>$clean($sources[$source]['version']),
                'application_relation'=>match($relation){'independent'=>'autonoma','shared'=>'condivisa con '.$sources[$source]['label'],default=>'ereditata da '.$sources[$source]['label']},
                'frontend_note'=>(string)($spec['frontend_note']??''),'backend_note'=>(string)($spec['backend_note']??'')
            ];
        }
        return $rows;
    }

PHP;
$admin=$root.'/app/modules/admin/AdminSystem.php';
if(!is_file($admin)){
 $write('app/modules/admin/AdminSystem.php',"<?php\ndeclare(strict_types=1);\nfinal class DF_AdminSystem {\n".$methods."}\n");
}else{
 $s=file_get_contents($admin);
 $old="foreach (['portal','admin','site','search','ui'";$new="foreach (['portal','release','admin','site','search','ui'";
 if(substr_count($s,$old)!==1)throw new RuntimeException('AdminSystem config anchor non univoco');$s=str_replace($old,$new,$s);
 $start="    public static function applicationVersions(): array {";$end='    public static function report(array $member, PDO $pdo): array {';
 $a=strpos($s,$start);$b=$a===false?false:strpos($s,$end,$a);if($a===false||$b===false)throw new RuntimeException('AdminSystem method anchor missing');
 $s=substr_replace($s,$methods,$a,$b-$a);
 $oldReport=<<<'OLD'
$free=function_exists("disk_free_space")?@disk_free_space($root):false;$total=function_exists("disk_total_space")?@disk_total_space($root):false;
        return ['version'=>DF_ConfigRegistry::load('portal')['version'],
OLD;
 $newReport=<<<'NEW'
$free=function_exists("disk_free_space")?@disk_free_space($root):false;$total=function_exists("disk_total_space")?@disk_total_space($root):false;
        $manifest=self::releaseManifest();
        return ['version'=>DF_ConfigRegistry::load('portal')['version'],'platform_release'=>$manifest['platform_release'],'release_status'=>$manifest['release_status'],
NEW;
 if(substr_count($s,$oldReport)!==1)throw new RuntimeException('AdminSystem report anchor non univoco');$s=str_replace($oldReport,$newReport,$s);
 file_put_contents($admin,$s,LOCK_EX);
}
$replace('app/modules/admin/AdminScreen.php',
 '$version=self::e((string)DF_ConfigRegistry::load(\'portal\')[\'version\']);',
 '$version=self::e((string)DF_ConfigRegistry::load(\'portal\')[\'version\']);'."\n        ".'$platformRelease=self::e((string)DF_ConfigRegistry::load(\'release\')[\'platform_release\']);'."\n        ".'$releaseStatus=self::e((string)DF_ConfigRegistry::load(\'release\')[\'release_status\']);');
$oldHeader=<<<'OLD'
DealFinder Administration · v'.$version.' · '.$environment
OLD;
$newHeader=<<<'NEW'
DealFinder Administration · '.$platformRelease.' · '.$releaseStatus.' · Portale v'.$version.' · '.$environment
NEW;
$replace('app/modules/admin/AdminScreen.php',$oldHeader,$newHeader,2);
$oldFooter=<<<'OLD'
<small>v'.$version.'</small>
OLD;
$newFooter=<<<'NEW'
<small>'.$platformRelease.' · '.$releaseStatus.'<br>Portale v'.$version.'</small>
NEW;
$replace('app/modules/admin/AdminScreen.php',$oldFooter,$newFooter);
$oldTable=<<<'OLD'
$body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Versioni applicazioni</h2></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Applicazione</th><th>Versione</th><th>Origine</th></tr></thead><tbody>';
        foreach(DF_AdminSystem::applicationVersions() as $name=>[$v,$source])$body.='<tr><th scope="row">'.self::e($name).'</th><td>'.self::e($v).'</td><td class="text-secondary small">'.self::e($source).'</td></tr>';
        $body.='</tbody></table></div></section>';
OLD;
$newTable=<<<'NEW'
$body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Versioni applicazioni — '.$platformRelease.' · '.$releaseStatus.'</h2></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Estensione</th><th>Frontend</th><th>Backend</th><th>Versione applicativa</th><th>Relazione e componenti</th></tr></thead><tbody>';
        foreach(DF_AdminSystem::applicationVersions() as $name=>$row) {
            $details=$row['application_relation'].' · FE: '.$row['frontend_note'].' · BE: '.$row['backend_note'];
            $body.='<tr><th scope="row">'.self::e($name).'</th><td>'.self::e($row['frontend_release']).'</td><td>'.self::e($row['backend_release']).'</td><td>'.self::e($row['application_version']).'</td><td class="text-secondary small">'.self::e($details).'</td></tr>';
        }
        $body.='</tbody></table></div><p class="card-footer text-secondary small mb-0">La release di piattaforma è comune; le versioni applicative autonome o ereditate restano distinte. Le versioni di librerie, schemi e asset restano separate.</p></section>';
NEW;
$replace('app/modules/admin/AdminScreen.php',$oldTable,$newTable);
$oldCockpit=<<<'OLD'
        foreach(DF_AdminSystem::applicationVersions() as $name=>[$v,$source]) {
            $body.='<tr><th scope="row">'.$e($name).'</th><td>'.$e($v).'<div class="small text-secondary">'.$e($source).'</div></td></tr>';
        }
OLD;
$newCockpit=<<<'NEW'
        foreach(DF_AdminSystem::applicationVersions() as $name=>$row) {
            $detail='FE '.$row['frontend_release'].' · BE '.$row['backend_release'].' · App '.$row['application_version'].' · '.$row['application_relation'];
            $body.='<tr><th scope="row">'.$e($name).'</th><td>'.$e($detail).'</td></tr>';
        }
NEW;
$optional('app/modules/admin/AdminCockpitRenderer.php',$oldCockpit,$newCockpit);
$optional('app/modules/admin/AdminSystemRenderer.php',
"foreach(['Versione portale'=>\$r['version'],'PHP'=>\$r['php'],'MySQL'=>\$r['mysql']??'N/D','OPcache'=>\$r['opcache']?'Attiva':'Non rilevata'] as \$label=>\$value)",
"foreach(['Release piattaforma'=>\$r['platform_release'],'Stato release'=>\$r['release_status'],'Versione Portale'=>\$r['version'],'PHP'=>\$r['php'],'MySQL'=>\$r['mysql']??'N/D','OPcache'=>\$r['opcache']?'Attiva':'Non rilevata'] as \$label=>\$value)");
foreach([
 ['app/modules/search-engine/helpers.php',"?? '2.9.5'","?? '3.7.10.6'",1],
 ['app/modules/search-engine/helpers.php',"// between portal releases while the historic Search version stayed at 4.3.14;","// The independent Search version is sourced from app/config/search.php; the Portal version is separate.",1],
 ['blog/index.php',"?? '2.9.22'","?? '3.7.10.6'",1],
 ['compare/index.php',"?? '2.9.18'","?? '3.7.10.6'",1],
 ['compare/index.php',"2.9.23-root-rc3","r17r12",2],
 ['404.php',"?? '3.2.0'","?? '3.7.10.6'",1],
 ['app/templates/hero-visuals.php',"?? '3.2.4'","?? '3.7.10.6'",1],
 ['search/assets/js/app.js',"BOOT.version||'4.1.24'","BOOT.version||'4.3.16'",1],
 ['compare/assets/js/compare.js',"DealFinder v4.1.24","DealFinder Compare v4.3.16",1],
 ['hub/assets/js/store-media-v9.1.0.js',"{version:'9.0'}","{version:'9.4.0'}",1],
 ['app/modules/hub/data/extensions.php',"DealFinder v9.0 server-side data","DealFinder Hub v9.4.0 server-side data",1],
 ['app/config/comparison-sources.php',"SINTESI — Interruttori delle fonti sperimentali di confronto prezzi (v4.1.33).","SINTESI — Interruttori delle fonti sperimentali di confronto prezzi, condivisi con Search/Compare 4.3.16.",1],
] as [$rel,$old,$new,$count])$optional($rel,$old,$new,$count);
echo "PASS R17 R12 version alignment overlay applied to ROOT\n";
