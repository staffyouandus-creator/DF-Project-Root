<?php
declare(strict_types=1);
/** Included only by the disposable full-ROOT mysql-consumers phase. */
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_V3716_DISPOSABLE')!=='YES'||getenv('DF_V3716_LOCK_QA')!=='YES'||!defined('DF_ROOT')||!DF_PortalWriterBarrier::isAdmitted())throw new RuntimeException('Disposable admitted fixture required');
(function(DF_FileCache $cache,string $dir,string $root):void{
    require_once $root.'/app/services/CacheLockPool.php';
    $n=0;
    $ck=static function(bool $ok,string $label)use(&$n):void{if(!$ok)throw new RuntimeException('Lock pool QA: '.$label);$n++;};
    $slot=static fn(string $ns,string $key):?string=>DF_CacheLockPool::slot($ns,$key);
    $ns='creators-search';$key='v3716-lock-fixture-a';$tokenKey='v3716-lock-token-fixture';
    $name=$slot($ns,$key);
    $old=$dir.'/'.$ns.'-'.hash('sha256',$key).'.json.lock';
    $ck(!file_exists($old),'Fresh per-key fixture');
    file_put_contents($old,'SYNTHETIC_OLD_LOCK_PRESERVED');
    $hash=hash_file('sha256',$old);
    $a=$cache->acquireLock($ns,$key,0);
    $ck(is_resource($a)&&is_file($dir.'/'.$name),'Actual FileCache selects bounded pool');
    $inode=fileinode($dir.'/'.$name);
    $ck($cache->acquireLock($ns,$key,0)===null,'Same key contention is not bypassed');
    $other=null;$collision=null;
    for($i=0;$i<50000&&($other===null||$collision===null);$i++){
        $k='v3716-candidate-'.$i;
        if($slot($ns,$k)===$name)$collision??=$k;else $other??=$k;
    }
    $ck($other!==null&&$collision!==null,'Fixture collision and distinct slot');
    $ck($cache->acquireLock($ns,$collision,0)===null,'Hash collision serializes safely');
    $b=$cache->acquireLock($ns,$other,0);
    $ck(is_resource($b),'Different slot can progress');
    $t=$cache->acquireLock('creators-token',$tokenKey,0);
    $ck(is_resource($t)&&$slot('creators-token',$tokenKey)!==$name,'Nested OAuth lock independent');
    $ck($cache->acquireLock('creators-token',$tokenKey,0)===null,'OAuth same key protected');
    $cache->releaseLock($t);$cache->releaseLock($b);$cache->releaseLock($a);
    $a=$cache->acquireLock($ns,$collision,0);
    $ck(is_resource($a)&&fileinode($dir.'/'.$name)===$inode,'Stable inode reused');
    $cache->releaseLock($a);
    $ck(hash_file('sha256',$old)===$hash,'Legacy lock never changed or removed');
    $ck(!file_exists($dir.'/'.$ns.'-'.hash('sha256',$collision).'.json.lock'),'No new per-key lock for collision');
    $ck(!file_exists($dir.'/creators-token-'.hash('sha256',$tokenKey).'.json.lock'),'No new per-key token lock');
    $groups=[[],[]];
    for($i=0;$i<20000;$i++){
        $groups[0][$slot('creators-search','key-'.$i)]=true;
        $groups[1][$slot('creators-token','key-'.$i)]=true;
    }
    $ck(count($groups[0])===1024&&count($groups[1])===64&&!array_intersect_key($groups[0],$groups[1]),'Fixed disjoint namespace cardinality');
    $ck($slot('unknown','fixture')===null,'Unknown namespace excluded');
    $scratch=dirname($root).'/v3716-lock-identity-fixture';mkdir($scratch,0700);
    $admit=static fn()=>true;
    $p=$scratch.'/'.$name;
    $ck(DF_CacheLockPool::acquire($scratch,$ns,$key,0,static fn()=>false)===null&&!file_exists($p),'Denied admission creates no lock');
    $target=$scratch.'/target';file_put_contents($target,'SYNTHETIC');
    symlink($target,$p);
    $ck(DF_CacheLockPool::acquire($scratch,$ns,$key,0,$admit)===null&&is_link($p)&&file_get_contents($target)==='SYNTHETIC','Symlink rejected');
    unlink($p);link($target,$p);
    $ck(DF_CacheLockPool::acquire($scratch,$ns,$key,0,$admit)===null,'Hardlink rejected');unlink($p);
    file_put_contents($p,'SYNTHETIC_NONEMPTY');
    $ck(DF_CacheLockPool::acquire($scratch,$ns,$key,0,$admit)===null&&file_get_contents($p)==='SYNTHETIC_NONEMPTY','State-bearing file not treated as mutex');
    $ck(is_file($root.'/app/cache/portal-writer-barrier.lock'),'Global barrier retained');
    $report=['passed'=>true,'checks'=>$n,'catalog_slots'=>1024,'token_slots'=>64,'production_changed'=>false,'synthetic_only'=>true];
    file_put_contents(dirname($root).'/v3716-lock-pool-report.json',json_encode($report,JSON_THROW_ON_ERROR)."\n");
    echo "PASS $n bounded lock pool assertions; actual FileCache, synthetic only\n";
})($cache,$creators,$root);
