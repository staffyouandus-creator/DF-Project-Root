<?php
declare(strict_types=1);
$root=realpath($argv[1]);require_once $root.'/app/services/PortalSnapshotStorage.php';
$dir=sys_get_temp_dir().'/df-snapshot-list-'.bin2hex(random_bytes(6));mkdir($dir,0700);$path=$dir.'/portal-offers-v4-it.json';$now=time();
$storage=new DF_PortalSnapshotStorage($dir,'file',static fn()=>throw new RuntimeException('Unexpected DB'));
$n=0;
try{
 foreach([[[],true],[[['asin'=>'SYNTHETIC']],true],[[2=>['asin'=>'SYNTHETIC']],false],[['x'=>['asin'=>'SYNTHETIC']],false],[[1=>'x',0=>'y'],false]] as [$items,$ok]){
  $raw=json_encode(['source'=>'creators-api','schema'=>4,'market'=>'IT','items'=>$items,'fetched_at'=>$now],JSON_THROW_ON_ERROR);file_put_contents($path,$raw);
  try{$value=$storage->observeReadOnly($path,$now);if(!$ok||$value['items']!==$items)throw new RuntimeException('Snapshot list accepted unexpectedly');}
  catch(UnexpectedValueException $e){if($ok)throw $e;}
  $n++;
 }
 echo "PASS $n snapshot list contract assertions on PHP ".PHP_VERSION."\n";
}finally{@unlink($path);rmdir($dir);}
