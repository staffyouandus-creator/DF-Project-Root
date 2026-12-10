<?php
declare(strict_types=1);
$root=realpath($argv[1]??'');
if($root===false||!is_file($root.'/app/config/Config.php')||!is_file($root.'/app/config/portal.php')){fwrite(STDERR,"DealFinder v3.7.11: ROOT non valida\n");exit(2);}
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

$releasePath=dirname(__DIR__,2).'/release/manifest.json';
if(!is_file($releasePath))throw new RuntimeException('Manifest DealFinder mancante');
$releaseData=json_decode((string)file_get_contents($releasePath),true,16,JSON_THROW_ON_ERROR);
$components=$releaseData['components']??null;
if(!is_array($releaseData)||!is_string($releaseData['version']??null)||!preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D',$releaseData['version'])||!in_array($releaseData['channel']??null,['rc','stable'],true)||!is_int($releaseData['rc_sequence']??null)||$releaseData['rc_sequence']<11||!is_array($components)||count($components)!==20||count(array_unique($components))!==20)throw new RuntimeException('Manifest DealFinder non valido');
foreach($components as $component)if(!is_string($component)||$component==='')throw new RuntimeException('Componente release non valido');
$manifest="<?php\ndeclare(strict_types=1);\nreturn ".var_export($releaseData,true).";\n";
$write('app/config/release-manifest.php',$manifest);
$replace('app/config/Config.php',"        'portal' => 'portal.php',\n","        'portal' => 'portal.php',\n        'release' => 'release-manifest.php',\n");

$methods=<<<'PHP'
    public static function releaseManifest(): array {
        $manifest=DF_ConfigRegistry::load('release');
        if(!is_array($manifest)||!is_string($manifest['version']??null)||!preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D',$manifest['version'])||!in_array($manifest['channel']??null,['rc','stable'],true)||!is_int($manifest['rc_sequence']??null)||$manifest['rc_sequence']<11||!is_array($manifest['components']??null)||count($manifest['components'])!==20||count(array_unique($manifest['components']))!==20)throw new RuntimeException('Registro DealFinder non valido');
        self::formatReleaseLabel($manifest);
        return $manifest;
    }
    public static function formatReleaseLabel(array $manifest): string {
        $version=$manifest['version']??null;$channel=$manifest['channel']??null;$sequence=$manifest['rc_sequence']??null;
        if(!is_string($version)||!preg_match('/^[0-9]+\\.[0-9]+\\.[0-9]+$/D',$version)||!is_int($sequence)||$sequence<11)throw new RuntimeException('Versione DealFinder non valida');
        if($channel==='rc')return 'v'.$version.' (RC'.$sequence.')';
        if($channel==='stable')return 'v'.$version;
        throw new RuntimeException('Canale DealFinder non valido');
    }
    public static function releaseLabel(): string { return self::formatReleaseLabel(self::releaseManifest()); }
    public static function applicationVersions(): array { return ['DealFinder'=>self::releaseLabel()]; }

PHP;
$admin=$root.'/app/modules/admin/AdminSystem.php';
if(!is_file($admin)){
 $fallbackReport=<<<'PHP'
    public static function report(array $member, PDO $pdo): array {
        $manifest=self::releaseManifest();
        return ['version'=>$manifest['version'],'release_label'=>self::releaseLabel()];
    }
PHP;
 $write('app/modules/admin/AdminSystem.php',"<?php\ndeclare(strict_types=1);\nfinal class DF_AdminSystem {\n".$methods.$fallbackReport."}\n");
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
        return ['version'=>$manifest['version'],'release_label'=>self::releaseLabel(),
NEW;
 if(substr_count($s,$oldReport)!==1)throw new RuntimeException('AdminSystem report anchor non univoco');$s=str_replace($oldReport,$newReport,$s);
 file_put_contents($admin,$s,LOCK_EX);
}
$replace('app/modules/admin/AdminScreen.php',
 '$version=self::e((string)DF_ConfigRegistry::load(\'portal\')[\'version\']);',
 '$version=self::e((string)DF_ConfigRegistry::load(\'portal\')[\'version\']);'."\n        ".'$releaseLabel=self::e(DF_AdminSystem::releaseLabel());');
$oldHeader=<<<'OLD'
DealFinder Administration · v'.$version.' · '.$environment
OLD;
$newHeader=<<<'NEW'
DealFinder Administration · '.$releaseLabel.' · '.$environment
NEW;
$replace('app/modules/admin/AdminScreen.php',$oldHeader,$newHeader,2);
$oldFooter=<<<'OLD'
<small>v'.$version.'</small>
OLD;
$newFooter=<<<'NEW'
<small>'.$releaseLabel.'</small>
NEW;
$replace('app/modules/admin/AdminScreen.php',$oldFooter,$newFooter);
$oldTable=<<<'OLD'
$body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Versioni applicazioni</h2></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Applicazione</th><th>Versione</th><th>Origine</th></tr></thead><tbody>';
        foreach(DF_AdminSystem::applicationVersions() as $name=>[$v,$source])$body.='<tr><th scope="row">'.self::e($name).'</th><td>'.self::e($v).'</td><td class="text-secondary small">'.self::e($source).'</td></tr>';
        $body.='</tbody></table></div></section>';
OLD;
$newTable=<<<'NEW'
$body.='<section class="card mt-3"><div class="card-header"><h2 class="card-title">Versione DealFinder</h2></div><div class="table-responsive"><table class="table card-table table-vcenter"><thead><tr><th>Prodotto</th><th>Versione</th></tr></thead><tbody><tr><th scope="row">DealFinder</th><td>'.self::e($releaseLabel).'</td></tr></tbody></table></div></section>';
NEW;
$replace('app/modules/admin/AdminScreen.php',$oldTable,$newTable);
$oldCockpit=<<<'OLD'
        foreach(DF_AdminSystem::applicationVersions() as $name=>[$v,$source]) {
            $body.='<tr><th scope="row">'.$e($name).'</th><td>'.$e($v).'<div class="small text-secondary">'.$e($source).'</div></td></tr>';
        }
OLD;
$newCockpit=<<<'NEW'
        foreach(DF_AdminSystem::applicationVersions() as $name=>$version) {
            $body.='<tr><th scope="row">'.$e($name).'</th><td>'.$e($version).'</td></tr>';
        }
NEW;
$optional('app/modules/admin/AdminCockpitRenderer.php',$oldCockpit,$newCockpit);
foreach([
 ['app/modules/search-engine/helpers.php',"?? '2.9.5'","?? '3.7.10.6'",1],
 ['app/modules/search-engine/helpers.php',"// between portal releases while the historic Search version stayed at 4.3.14;","// The independent Search version is sourced from app/config/search.php; the Portal version is separate.",1],
 ['blog/index.php',"?? '2.9.22'","?? '3.7.10.6'",1],
 ['compare/index.php',"?? '2.9.18'","?? '3.7.10.6'",1],
 ['compare/index.php',"2.9.23-root-rc3","v3711",2],
 ['404.php',"?? '3.2.0'","?? '3.7.10.6'",1],
 ['app/templates/hero-visuals.php',"?? '3.2.4'","?? '3.7.10.6'",1],
 ['search/assets/js/app.js',"BOOT.version||'4.1.24'","BOOT.version||'4.3.16'",1],
 ['compare/assets/js/compare.js',"DealFinder v4.1.24","DealFinder Compare v4.3.16",1],
 ['hub/assets/js/store-media-v9.1.0.js',"{version:'9.0'}","{version:'9.4.0'}",1],
 ['app/modules/hub/data/extensions.php',"DealFinder v9.0 server-side data","DealFinder Hub v9.4.0 server-side data",1],
 ['app/config/comparison-sources.php',"SINTESI — Interruttori delle fonti sperimentali di confronto prezzi (v4.1.33).","SINTESI — Interruttori delle fonti sperimentali di confronto prezzi, condivisi con Search/Compare 4.3.16.",1],
] as [$rel,$old,$new,$count])$optional($rel,$old,$new,$count);
echo "PASS DealFinder v3.7.11 RC11 version alignment overlay applied to ROOT\n";
