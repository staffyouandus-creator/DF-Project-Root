<?php
declare(strict_types=1);
$root=realpath($argv[1]??'');
if($root===false)throw new RuntimeException('ROOT test non disponibile');
define('DF_INTERNAL',true);
require_once $root.'/app/config/Config.php';
require_once $root.'/app/modules/admin/AdminSystem.php';
$checks=0;
$check=static function(bool $ok,string $label)use(&$checks):void{if(!$ok)throw new RuntimeException('FAIL '.$label);$checks++;};
$manifest=DF_AdminSystem::releaseManifest();$platform=$manifest['platform_release']??null;
$check($platform==='R17 R12 RC1','platform release carries the single RC1 suffix');
$check(!array_key_exists('release_status',$manifest),'no additional release-status field is introduced');
$rows=DF_AdminSystem::applicationVersions();$check(count($rows)===20,'20 first-party extensions registered');
foreach($rows as $name=>$row){
 $check(($row['frontend_release']??null)===$platform,'frontend aligned: '.$name);
 $check(($row['backend_release']??null)===$platform,'backend aligned: '.$name);
 $check(is_string($row['application_version']??null)&&$row['application_version']!=='','application version present: '.$name);
 $check(is_string($row['application_relation']??null)&&$row['application_relation']!=='','application relation present: '.$name);
}
$check($rows['Portal']['application_version']==='3.7.10.6','Portal semver preserved');
$check($rows['Search']['application_version']==='4.3.16','Search semver preserved');
$check($rows['Compare']['application_version']==='4.3.16','Compare shares Search semver');
$check($rows['Hub']['application_version']==='9.4.0','Hub semver preserved');
$check($rows['Blog']['application_version']==='3.7.10.6','Blog inherits Portal');
$check($rows['CMS Catalogo HERO']['backend_release']===$platform,'HERO aligned');
$check($rows['React Blog Navigation']['frontend_release']===$platform,'Blog React aligned');
$check($rows['Creators API e credenziali']['application_version']==='4.3.16','Creators inherits Search');
$screen=file_get_contents($root.'/app/modules/admin/AdminScreen.php');
$check(str_contains($screen,'<th>Frontend</th><th>Backend</th>'),'Admin dashboard exposes FE/BE');
$check(str_contains($screen,'platformRelease'),'Admin shell displays platform release');
$check(str_contains($screen,'platformRelease')&&!str_contains($screen,'releaseStatus'),'Admin shell uses the existing release label without a separate status field');
$cockpitPath=$root.'/app/modules/admin/AdminCockpitRenderer.php';
if(is_file($cockpitPath)){$cockpit=file_get_contents($cockpitPath);$check(str_contains($cockpit,"'frontend_release'")&&str_contains($cockpit,"'backend_release'"),'Admin cockpit exposes FE/BE');}
$systemPath=$root.'/app/modules/admin/AdminSystemRenderer.php';
if(is_file($systemPath)){$system=file_get_contents($systemPath);$check(!str_contains($system,"'Stato release'"),'System diagnostics does not add a separate release-status field');}
$optional=[
 ['search/assets/js/app.js',"BOOT.version||'4.3.16'"],
 ['compare/assets/js/compare.js','DealFinder Compare v4.3.16'],
 ['hub/assets/js/store-media-v9.1.0.js',"{version:'9.4.0'}"],
 ['compare/index.php','r17r12'],
 ['blog/index.php',"?? '3.7.10.6'"],
 ['app/modules/search-engine/helpers.php',"?? '3.7.10.6'"],
 ['app/modules/hub/data/extensions.php',"schemaVersion' => '8.3'"],
 ['app/modules/hub/data/extensions.php','DealFinder Hub v9.4.0 server-side data'],
];
foreach($optional as [$rel,$needle])if(is_file($root.'/'.$rel))$check(str_contains(file_get_contents($root.'/'.$rel),$needle),'fallback/version marker: '.$rel);
echo 'PASS '.$checks.' R17 R12 release-alignment assertions across '.count($rows).' first-party extensions'.PHP_EOL;
