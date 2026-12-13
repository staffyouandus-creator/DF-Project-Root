<?php
declare(strict_types=1);
if(getenv('GITHUB_ACTIONS')==='true'&&getenv('DF_V3717_DISPOSABLE')!=='YES')exit(2);
$sourceRoot=realpath($argv[1]??'');
if($sourceRoot===false||!is_file($sourceRoot.'/app/services/PortalWriterBarrier.php'))throw new RuntimeException('Candidate ROOT unavailable');
require_once $sourceRoot.'/app/services/PortalWriterBarrier.php';
define('DF_INTERNAL',true);
$checks=[];
function ck(bool $ok,string $label):void{global $checks;if(!$ok)throw new RuntimeException($label);$checks[]=$label;}
function fixture():string{$r=sys_get_temp_dir().'/df-v3717-barrier-'.bin2hex(random_bytes(8));mkdir($r.'/app',0770,true);mkdir($r.'/app/config',0770,true);mkdir($r.'/app/cache',0770,true);return $r;}
function marker(string $r):string{return $r.'/app/config/portal-writers.pause';}
function lockpath(string $r):string{return $r.'/app/cache/portal-writer-barrier.lock';}
function cleanup(string $r):void{
    if(!is_dir($r))return;
    $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($r,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach($it as $f){$p=$f->getPathname();if($f->isDir()&&!$f->isLink())@rmdir($p);else @unlink($p);}
    @rmdir($r);
}
$roots=[];
try{
    $r=fixture();$roots[]=$r;
    file_put_contents(lockpath($r),'');file_put_contents(marker($r),'maintenance');
    $before=lstat(lockpath($r));
    $s=DF_PortalWriterBarrier::adminStatus($r);
    ck($s['state']==='paused_drained'&&$s['can_resume']===true,'Regular pause marker reports drained and resumable');
    ck($s['marker_kind']==='regular'&&$s['barrier']==='drained','Marker and stable barrier classified independently');
    $held=fopen(lockpath($r),'rb');ck(is_resource($held)&&flock($held,LOCK_SH|LOCK_NB),'Synthetic cooperative reader acquired shared lock');
    $busy=DF_PortalWriterBarrier::adminStatus($r);
    ck($busy['state']==='paused_draining'&&$busy['can_resume']===false,'Active reader prevents release');
    $blocked=false;try{DF_PortalWriterBarrier::resumeAdmin($r);}catch(Throwable $e){$blocked=$e->getMessage()==='Writer barrier not drained';}
    ck($blocked&&is_file(marker($r)),'Release fails closed while reader is active');
    flock($held,LOCK_UN);fclose($held);
    $res=DF_PortalWriterBarrier::resumeAdmin($r);
    ck(($res['status']??null)==='resumed'&&!file_exists(marker($r)),'Explicit release removes only the regular pause marker');
    $after=lstat(lockpath($r));
    ck(is_array($after)&&$before['dev']===$after['dev']&&$before['ino']===$after['ino'],'Stable barrier lock inode preserved');
    ck(DF_PortalWriterBarrier::adminStatus($r)['state']==='open','Released barrier reports operational');
    $absent=false;try{DF_PortalWriterBarrier::resumeAdmin($r);}catch(Throwable $e){$absent=$e->getMessage()==='Pause marker absent';}
    ck($absent&&is_file(lockpath($r)),'Repeated release cannot delete lock or unrelated files');
    $r2=fixture();$roots[]=$r2;
    file_put_contents(lockpath($r2),'');file_put_contents($r2.'/app/config/marker-target','keep');
    symlink($r2.'/app/config/marker-target',marker($r2));
    $s=DF_PortalWriterBarrier::adminStatus($r2);
    ck($s['state']==='unsafe_marker'&&$s['can_resume']===false,'Symlink pause marker is classified unsafe');
    $blocked=false;try{DF_PortalWriterBarrier::resumeAdmin($r2);}catch(Throwable $e){$blocked=$e->getMessage()==='Pause marker unsafe';}
    ck($blocked&&is_link(marker($r2))&&file_get_contents($r2.'/app/config/marker-target')==='keep','Symlink marker and target are preserved');
    $r3=fixture();$roots[]=$r3;
    file_put_contents(lockpath($r3),'');mkdir(marker($r3));
    ck(DF_PortalWriterBarrier::adminStatus($r3)['state']==='unsafe_marker','Directory marker is classified unsafe');
    $blocked=false;try{DF_PortalWriterBarrier::resumeAdmin($r3);}catch(Throwable $e){$blocked=$e->getMessage()==='Pause marker unsafe';}
    ck($blocked&&is_dir(marker($r3)),'Directory marker is never removed');
    $r4=fixture();$roots[]=$r4;
    file_put_contents(lockpath($r4),'');file_put_contents(marker($r4),'maintenance');
    unlink(lockpath($r4));file_put_contents($r4.'/app/cache/lock-target','keep');symlink($r4.'/app/cache/lock-target',lockpath($r4));
    $s=DF_PortalWriterBarrier::adminStatus($r4);
    ck($s['state']==='paused_unavailable'&&$s['can_resume']===false,'Symlink lock blocks release');
    $blocked=false;try{DF_PortalWriterBarrier::resumeAdmin($r4);}catch(Throwable $e){$blocked=$e->getMessage()==='Stable barrier unavailable';}
    ck($blocked&&is_file(marker($r4))&&is_file($r4.'/app/cache/lock-target'),'Unsafe stable lock and pause marker are preserved');
    $r5=fixture();$roots[]=$r5;
    file_put_contents(marker($r5),'maintenance');
    ck(DF_PortalWriterBarrier::adminStatus($r5)['state']==='paused_unavailable','Missing stable lock is reported unavailable');
    $blocked=false;try{DF_PortalWriterBarrier::resumeAdmin($r5);}catch(Throwable $e){$blocked=$e->getMessage()==='Stable barrier unavailable';}
    ck($blocked&&is_file(marker($r5)),'Missing stable lock prevents marker release');
    $r6=fixture();$roots[]=$r6;
    file_put_contents(lockpath($r6),'');file_put_contents(marker($r6),'maintenance');
    $other=$r6.'/app/config/marker-hardlink';
    ck(link(marker($r6),$other),'Synthetic hard link created');
    ck(DF_PortalWriterBarrier::adminStatus($r6)['state']==='unsafe_marker','Multi-link marker is classified unsafe');
    $blocked=false;try{DF_PortalWriterBarrier::resumeAdmin($r6);}catch(Throwable $e){$blocked=$e->getMessage()==='Pause marker unsafe';}
    ck($blocked&&is_file(marker($r6))&&is_file($other),'Multi-link marker is never unlinked');
    $r7=sys_get_temp_dir().'/df-v3717-missing-'.bin2hex(random_bytes(8));$roots[]=$r7;mkdir($r7);
    ck(DF_PortalWriterBarrier::adminStatus($r7)['state']==='unavailable','Missing config directory reports unavailable');
    echo 'PASS '.count($checks).' writer barrier release assertions'.PHP_EOL;
    echo json_encode(['passed'=>true,'checks'=>count($checks),'production_changed'=>false,'synthetic_only'=>true],JSON_THROW_ON_ERROR).PHP_EOL;
}finally{foreach($roots as $r)cleanup($r);}
