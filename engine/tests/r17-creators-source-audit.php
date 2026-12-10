<?php
declare(strict_types=1);
/** Source-only audit of Creators integration points. Never reads local secret/config files. */
$root=realpath($argv[1]??'');
if($root===false)throw new RuntimeException('Invalid audit root');
$wanted=['CreatorsCredentials.php','AdminScreen.php','AdminOperationalConfig.php','ConfigLocator.php','AdminDependencies.php'];
$hits=[];
$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($it as $file){
    if(!$file->isFile()||!in_array($file->getFilename(),$wanted,true))continue;
    $path=$file->getPathname();$rel=substr($path,strlen($root)+1);
    echo 'SOURCE '.$rel.PHP_EOL;
    $lines=file($path,FILE_IGNORE_NEW_LINES);
    $printed=0;
    foreach($lines as $i=>$line){
        if(preg_match('/CreatorsCredentials|creators\\.secrets|marketplace_profiles|credential_version|client_id|client_secret|Creators API|Creators API|function .*credential|function .*Credential|function .*creators|function .*Creators|vault|token_endpoint/i',$line)){
            echo ($i+1).': '.trim($line).PHP_EOL;
            if(++$printed>=90){echo 'TRUNCATED'.PHP_EOL;break;}
        }
    }
    $hits[]=$rel;
}
echo 'PASS source audit files='.count($hits).PHP_EOL;
