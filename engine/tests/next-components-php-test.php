<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli')throw new RuntimeException('CLI only');
$dir=realpath($argv[1]??'');
if(!$dir||!is_file($dir.'/qa-loader.php'))throw new RuntimeException('Package fixture missing');
require $dir.'/qa-loader.php';
$models=json_decode(file_get_contents($argv[2]),true,32,JSON_THROW_ON_ERROR);
$path=$dir.'/collection-index-v1.json';
$raw=file_get_contents($path);
$bundle=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
try{
    foreach($models as $lang=>$model){
        $groups=$model['groups'];
        $html=df_portal_catalog_collection_compiled($groups);
        ck(is_string($html)&&hash('sha256',$html)===$model['legacy_html_sha256'],'PHP loader exact legacy parity '.$lang);
        $groups[0]['label'].=' changed';
        ck(df_portal_catalog_collection_compiled($groups)===null,'Changed source falls back '.$lang);
    }
    file_put_contents($path,$raw.' ');
    ck(df_portal_catalog_collection_compiled($models['it']['groups'])===null,'Tampered bundle falls back');
    file_put_contents($path,str_repeat('x',262145));
    ck(df_portal_catalog_collection_compiled($models['it']['groups'])===null,'Oversized bundle falls back');
    unlink($path);
    ck(df_portal_catalog_collection_compiled($models['it']['groups'])===null,'Missing bundle falls back');
}finally{file_put_contents($path,$raw);}
echo "PASS $n collection PHP integration and safe fallback assertions\n";
