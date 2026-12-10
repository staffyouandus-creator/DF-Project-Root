<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
require __DIR__.'/../src/Database/SqlDiagnosticCounter.php';
$opts=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false];
$user=getenv('DF_R17_MYSQL_USER')?:'root';$pass=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$db='df_diag_ci_'.bin2hex(random_bytes(6));
$server=new PDO('mysql:host=127.0.0.1;port=3306',$user,$pass,$opts);
$server->exec('CREATE DATABASE '.$db);
$n=0;
function ck(bool $ok,string $label):void{global $n;if(!$ok)throw new RuntimeException($label);$n++;}
function refused(callable $fn,string $label):void{try{$fn();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException($label);}
try{
 $connect=static fn()=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db,$user,$pass,$opts);
 $p=$connect();$q=$connect();
 $p->exec('CREATE TABLE df_cache_operational_state(state_key VARBINARY(255) PRIMARY KEY,kind VARCHAR(16) NOT NULL,payload MEDIUMBLOB NOT NULL,payload_sha256 BINARY(32) NOT NULL,file_mtime BIGINT UNSIGNED NOT NULL,copied_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB');
 $a=new DF_SqlDiagnosticCounter($p);$b=new DF_SqlDiagnosticCounter($q);$now=time();
 $batch=['guard_acquired'=>['count'=>2,'at'=>$now]];
 $p->exec("INSERT INTO df_cache_operational_state VALUES ('search:creators-budget.json','budget','{}',UNHEX(SHA2('{}',256)),1,1)");
 $r=$a->append($batch,$now);ck($r['events']['guard_acquired']['count']===2,'first batch');
 $r=$b->append(['guard_acquired'=>['count'=>3,'at'=>$now+1],'snapshot_write_ok:IT'=>['count'=>1,'at'=>$now+1]],$now+1);
 ck($r['events']['guard_acquired']['count']===5&&$r['events']['snapshot_write_ok:IT']['count']===1,'cross connection accumulation');
 ck($r['since']===$now&&$r['updated']===$now+1,'history preserved');
 $lock='df_os_'.substr(hash('sha256','my_dealfinder:'.DF_SqlDiagnosticCounter::KEY),0,56);
 $s=$p->prepare('SELECT GET_LOCK(?,0)');$s->execute([$lock]);ck((string)$s->fetchColumn()==='1','external fence');$s->closeCursor();
 refused(fn()=>$b->append($batch,$now+2),'contended batch refused');
 $s=$p->prepare('SELECT RELEASE_LOCK(?)');$s->execute([$lock]);$s->closeCursor();
 ck($b->append($batch,$now+2)['events']['guard_acquired']['count']===7,'busy connection reusable');
 refused(fn()=>$a->append(['unknown'=>['count'=>1,'at'=>$now]],$now),'unknown event refused');
 $r=DF_SqlDiagnosticCounter::merge(['schema'=>1,'since'=>$now,'updated'=>$now,'events'=>['guard_acquired'=>['count'=>999999999999,'at'=>$now]]],$batch,$now);
 ck($r['events']['guard_acquired']['count']===1000000000000,'bounded counter');
 $row=$p->query('SELECT payload,payload_sha256 FROM df_cache_operational_state WHERE kind=\'diagnostics\'')->fetch(PDO::FETCH_ASSOC);
 ck(hash_equals(hash('sha256',$row['payload'],true),$row['payload_sha256']),'stored hash');
 ck($p->query("SELECT payload FROM df_cache_operational_state WHERE kind='budget'")->fetchColumn()==='{}','budget row remains unchanged');
 $p->exec("UPDATE df_cache_operational_state SET payload='{}' WHERE kind='diagnostics'");
 refused(fn()=>$a->append($batch,$now+3),'corrupt history refused');
 ck($p->query('SELECT payload FROM df_cache_operational_state WHERE kind=\'diagnostics\'')->fetchColumn()==='{}','corrupt history not overwritten');
 refused(fn()=>$a->append($batch,$now+3),'poisoned connection cannot retry');
 echo "PASS $n SQL diagnostic batch assertions; isolated candidate, no authority change\n";
}finally{$server->exec('DROP DATABASE '.$db);}
