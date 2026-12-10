<?php
declare(strict_types=1);
/** Laboratory only: exercise the existing CAS repository with the real
 * operational-state budget validator, without enabling a runtime writer. */
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
$root=realpath($argv[1]??'');
$temp=realpath(getenv('RUNNER_TEMP')?:sys_get_temp_dir());
if($root===false||$temp===false||!str_starts_with($root,$temp.DIRECTORY_SEPARATOR)||basename($root)!=='r17-root')throw new RuntimeException('Isolated CI ROOT required');
$path=$root.'/app/services/PortalSqlOperationalStateRepository.php';
$original=file_get_contents($path);
if(!is_string($original))throw new RuntimeException('Repository missing');
$anchor="if(in_array(\$kind,['budget','diagnostics'],true))throw new DF_PortalSqlStateException('readonly');";
if(substr_count($original,$anchor)!==1)throw new RuntimeException('Unexpected repository revision');
$testSource=str_replace($anchor,"if(\$kind==='diagnostics'||(\$kind==='budget'&&(!defined('DF_BUDGET_SQL_LAB')||DF_BUDGET_SQL_LAB!==true||PHP_SAPI!=='cli')))throw new DF_PortalSqlStateException('readonly');",$original);
define('DF_BUDGET_SQL_LAB',true);
$labPath=$root.'/app/services/.budget-cas-fixture.php';
if(file_exists($labPath)||is_link($labPath))throw new RuntimeException('Fixture collision');
if(file_put_contents($labPath,$testSource,LOCK_EX)!==strlen($testSource))throw new RuntimeException('Fixture write failed');
register_shutdown_function(static fn()=>@unlink($labPath));
$cmd='python3 '.escapeshellarg(__DIR__.'/extend-budget-atomic-repository.py').' '.escapeshellarg($labPath);
passthru($cmd,$exit);if($exit!==0)throw new RuntimeException('Atomic budget overlay failed');
require $labPath;
if(!is_dir($root.'/app/cache'))mkdir($root.'/app/cache',0700,true);
if(!DF_PortalWriterAdmission::admitCli($root))throw new RuntimeException('Writer admission missing');
$user=getenv('DF_R17_MYSQL_USER')?:'root';$password=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$user,$password,$options);
$db='df_budget_ci_'.bin2hex(random_bytes(6));
$server->exec('CREATE DATABASE '.$db);
$n=0;
function ck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);$n++;}
function reject(callable $fn,string $reason):void{try{$fn();}catch(DF_PortalSqlStateException $e){ck($e->reason===$reason,'Expected '.$reason.' got '.$e->reason);return;}throw new RuntimeException('Missing refusal '.$reason);}
try{
 $connect=static fn()=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db,$user,$password,$options);
 $p=$connect();$p->exec('CREATE TABLE df_cache_operational_state(state_key VARBINARY(255) PRIMARY KEY,kind VARCHAR(16) NOT NULL,payload MEDIUMBLOB NOT NULL,payload_sha256 BINARY(32) NOT NULL,file_mtime BIGINT UNSIGNED NOT NULL,copied_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB');
 $a=new DF_PortalSqlOperationalStateRepository($connect);
 $b=new DF_PortalSqlOperationalStateRepository($connect,null,static fn()=>true);
 $key='search:creators-budget.json';$now=time();
 $data=['day'=>gmdate('Y-m-d',$now),'day_count'=>320,'last_at'=>(float)$now-1.25,'updated_at'=>$now,'stats'=>['calls_consumed'=>320,'calls_succeeded'=>317,'calls_failed'=>3,'operations'=>['search'=>['calls_consumed'=>306],'comparison'=>['calls_consumed'=>14]]],'group_fingerprint'=>'synthetic','group_usage'=>['test'=>320],'group_hold_until'=>0,'history'=>[]];
 $encode=static fn(array $v):string=>json_encode($v,JSON_THROW_ON_ERROR|JSON_PRESERVE_ZERO_FRACTION);
 $raw=$encode($data);
 ck(DF_PortalOperationalStateMigration::valid($key,'budget',$raw),'Legacy budget envelope accepted');
 ck($a->read($key)===null,'Confirmed missing is not silently initialized');
 // Seed explicitly, representing the independently verified shadow import.
 $q=$p->prepare('INSERT INTO df_cache_operational_state VALUES (?,?,?,?,?,?)');
 $q->execute([$key,'budget',$raw,hash('sha256',$raw,true),$now,$now]);$q->closeCursor();
 $old=$a->read($key);$stale=$b->read($key);
 ck($old!==null&&$old->payload===$raw&&$stale->equals($old),'Seed recovered byte for byte');
 $data['day_count']++;$data['stats']['calls_consumed']++;$data['stats']['operations']['search']['calls_consumed']++;$data['group_usage']['test']++;$data['last_at']=(float)$now+0.125;$data['updated_at']=$now;
 $saved=$a->compareAndSet($key,$old,$encode($data),$now,$now);
 ck(json_decode($saved->payload,true,64,JSON_THROW_ON_ERROR)===$data,'All nested budget fields preserved');
 reject(fn()=>$b->compareAndSet($key,$stale,$raw,$now,$now),'conflict');
 ck($b->read($key)->equals($saved),'Stale writer cannot overwrite counters');
 reject(fn()=>$a->compareAndSet($key,null,$raw,$now,$now),'conflict');
 $lock=DF_PortalOperationalStateMigration::sqlLockName($key);
 $q=$p->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);ck((string)$q->fetchColumn()==='1','Existing per-key lock acquired');$q->closeCursor();
 reject(fn()=>$b->compareAndSet($key,$saved,$raw,$now,$now),'busy');
 $q=$p->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();
 ck($b->read($key)->equals($saved),'Contention leaves budget unchanged');
 $invalid=$data;$invalid['stats']['access_token']='synthetic-forbidden';
 reject(fn()=>$a->compareAndSet($key,$saved,$encode($invalid),$now,$now),'invalid_payload');
 $invalid=$data;$invalid['day_count']=-1;
 reject(fn()=>$a->compareAndSet($key,$saved,$encode($invalid),$now,$now),'invalid_payload');
 $invalid=$data;$invalid['day']='2026-02-30';
 reject(fn()=>$a->compareAndSet($key,$saved,$encode($invalid),$now,$now),'invalid_payload');
 reject(fn()=>$a->compareAndSet('portal-runtime-diagnostics.json',null,'{}',$now,$now),'readonly');
 // A live-capability-free repository cannot mutate the budget.
 reject(fn()=>$a->mutateBudget(static fn($v)=>[null,true]),'readonly');
 $called=0;
 $q=$p->prepare('SELECT GET_LOCK(?,0)');$q->execute([$lock]);$q->closeCursor();
 try{reject(fn()=>$b->mutateBudget(function($v)use(&$called){$called++;return [null,true];}),'busy');}
 finally{$q=$p->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
 ck($called===0,'Contended transition never evaluated');
 $before=$b->read($key);
 ck($b->mutateBudget(static fn($v)=>[null,'no-op'])==='no-op'&&$b->read($key)->equals($before),'Read-only decision keeps generation unchanged');
 $cap=false;$gated=new DF_PortalSqlOperationalStateRepository($connect,null,static function()use(&$cap){return $cap;});
 reject(fn()=>$gated->mutateBudget(static fn($v)=>[null,true]),'readonly');
 ck($b->read($key)->equals($before),'Rejected authority leaves budget unchanged');
 require __DIR__."/budget-policy-parity.php";
 $p->exec("UPDATE df_cache_operational_state SET payload='{}' WHERE kind='budget'");
 reject(fn()=>$a->read($key),'corrupt');
 reject(fn()=>$a->read($key),'unavailable');
 ck($p->query("SELECT payload FROM df_cache_operational_state WHERE kind='budget'")->fetchColumn()==='{}','Corrupt budget not reset');
 ck(hash_equals(hash('sha256',$original),hash_file('sha256',$path)),'Actual runtime repository not modified');
 echo "PASS $n budget CAS laboratory assertions; no live authority or runtime change\n";
}finally{$server->exec('DROP DATABASE '.$db);@unlink($labPath);}
