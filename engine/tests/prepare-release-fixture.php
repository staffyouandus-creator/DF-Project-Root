<?php
declare(strict_types=1);
/**
 * CI-only supplement for the deliberately reduced R17 source fixture.
 * These values are test sentinels, never copied into a production patch.
 */
$root=realpath($argv[1]??'');
if($root===false||!is_file($root.'/app/config/Config.php'))throw new RuntimeException('Invalid release fixture root');
$fixtures=[
    'app/config/portal.php'=>"<?php".PHP_EOL."declare(strict_types=1);".PHP_EOL."return ['version'=>'3.7.10.6','base_url'=>'https://dealfinder.invalid','default_lang'=>'it'];".PHP_EOL,
    'app/config/site.php'=>"<?php".PHP_EOL."declare(strict_types=1);".PHP_EOL."return ['version'=>'9.4.0','base_url'=>'https://dealfinder.invalid'];".PHP_EOL,
];
foreach($fixtures as $relative=>$content){
    $path=$root.'/'.$relative;
    if(is_file($path))continue;
    if(!is_dir(dirname($path))&&!mkdir(dirname($path),0755,true)&&!is_dir(dirname($path)))throw new RuntimeException('Cannot create fixture directory');
    if(file_put_contents($path,$content,LOCK_EX)===false)throw new RuntimeException('Cannot create test-only config');
}
echo "PASS DealFinder v3.7.11 reduced-root config fixture prepared (test-only; never package)\n";
