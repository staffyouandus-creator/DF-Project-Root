<?php
declare(strict_types=1);
/** Source-only audit of Creators integration points. Never reads local secret/config files. */
$root=realpath($argv[1]??'');
if($root===false)throw new RuntimeException('Invalid audit root');
$wanted=['CreatorsCredentials.php','AdminScreen.php','AdminOperationalConfig.php','ConfigLocator.php','AdminDependencies.php'];
$hits=[];
$it2=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS));
foreach($it2 as $file){
    if(!$file->isFile())continue;
    $name=$file->getFilename();
    if(stripos($name,'Creators')===false || preg_match('/secrets|local/i',$name))continue;
    echo 'CREATORS SOURCE '.$file->getPathname().PHP_EOL;
    $lines=file($file->getPathname(),FILE_IGNORE_NEW_LINES);$printed=0;
    foreach($lines as $i=>$line)if(preg_match('/class |function |creators\\.secrets|marketplace_profiles|credential_version|client_id|client_secret|token_endpoint|refresh_token|access_token/i',$line)){
        echo ($i+1).': '.trim($line).PHP_EOL;
        if(++$printed>=100){echo 'TRUNCATED'.PHP_EOL;break;}
    }
}
$adminConfig=$root.'/app/modules/admin/AdminOperationalConfig.php';
if(is_file($adminConfig)){
    echo 'ADMIN OPERATIONAL CONFIG — CREATORS PROFILE AND STATUS'.PHP_EOL;
    $lines=file($adminConfig,FILE_IGNORE_NEW_LINES);
    foreach([[1,25],[90,125],[225,255]] as [$from,$to])for($i=$from-1;$i<min($to,count($lines));$i++)echo ($i+1).': '.$lines[$i].PHP_EOL;
}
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
