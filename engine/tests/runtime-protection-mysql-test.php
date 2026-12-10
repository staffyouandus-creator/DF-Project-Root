<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
require __DIR__.'/../src/Database/SqlRequestProtection.php';
$u=getenv('DF_R17_MYSQL_USER')?:'root';$p=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$u,$p,$o);
$db='df_protection_'.bin2hex(random_bytes(6));$server->exec('CREATE DATABASE '.$db);
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function reject(Closure $f,string $label):void{try{$f();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException('Unexpected acceptance '.$label);}
try{
 $dsn='mysql:host=127.0.0.1;port=3306;dbname='.$db;
 $a=new PDO($dsn,$u,$p,$o);$b=new PDO($dsn,$u,$p,$o);
 $b->exec('SET SESSION innodb_lock_wait_timeout=1');
 $sql=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../migrations/mysql/runtime-protection-candidate-NOT-FOR-DEPLOY.sql'));
 foreach(explode(';',$sql) as $s)if(trim($s)!=='')$a->exec($s);
 $r=new DF_SqlRequestProtection($a,static fn()=>true);
 $other=new DF_SqlRequestProtection($b,static fn()=>true);
 $rate='endpoint-rate-limit.json';$circuit='creators-circuit-it.json';$now=1796800000;
 reject(fn()=>$r->check($rate,'client',2,60,2,$now),'unimported limiter refuses automatic initialization');
 reject(fn()=>$r->status($circuit,$now),'unimported circuit refuses automatic initialization');
 $q=$a->prepare('INSERT INTO df_runtime_rate_scope VALUES (?)');$q->execute([$rate]);
 $q=$a->prepare('INSERT INTO df_runtime_circuit VALUES (?, ?,0,0)');$q->execute([$circuit,'']);
 ck($r->check($rate,'client',2,60,2,$now)===['ok'=>true,'remaining'=>1],'first token');
 ck($other->check($rate,'client',2,60,2,$now)===['ok'=>true,'remaining'=>0],'second connection counts same bucket');
 ck($r->check($rate,'client',2,60,2,$now+10)===['ok'=>false,'retry_after'=>50,'reason'=>'endpoint_rate_limit'],'exact retry window');
 ck($r->check($rate,'second',2,60,2,$now)['ok'],'second client');
 ck($other->check($rate,'third',2,60,2,$now)===['ok'=>false,'retry_after'=>60,'reason'=>'rate_capacity'],'capacity cannot evict active client');
 ck($r->check($rate,'client',2,60,2,$now+60)===['ok'=>true,'remaining'=>1],'window rolls over');
 ck($r->check($rate,'third',2,60,2,$now+121)['ok'],'expired bucket releases capacity');
 ck((int)$a->query('SELECT COUNT(*) FROM df_runtime_rate_bucket')->fetchColumn()===2,'bounded buckets');
 $a->beginTransaction();$a->query('SELECT scope FROM df_runtime_rate_scope FOR UPDATE')->closeCursor();
 try{reject(fn()=>$other->check($rate,'third',2,60,2,$now+121),'scope lock serializes independent connections');}
 finally{$a->rollBack();}
 ck(!$b->inTransaction(),'lock timeout rolled back');
 $deny=new DF_SqlRequestProtection($b,static fn()=>false);
 reject(fn()=>$deny->check($rate,'third',2,60,2,$now+121),'writer admission required');
 ck($r->status($circuit,$now)===['open'=>false,'reason'=>''],'initialized closed circuit');
 ck($r->diagnosticStatus($circuit,$now)===['state'=>'missing','retry_after'=>null],'Admin observes initial absence');
 $r->open($circuit,'throttled',30,$now);
 ck($other->status($circuit,$now+10)===['open'=>true,'reason'=>'throttled','retry_after'=>20],'cross connection cooldown');
 ck($r->status($circuit,$now+30)===['open'=>false,'reason'=>''],'expiry is read only');
 ck($r->diagnosticStatus($circuit,$now+30)===['state'=>'expired','retry_after'=>0,'reason'=>'throttled'],'Admin observes expired cooldown');
 ck((int)$a->query('SELECT COUNT(*) FROM df_runtime_circuit')->fetchColumn()===1,'expiry does not remove state');
 $other->open($circuit,'network_error',60,$now+31);
 ck($r->status($circuit,$now+32)['retry_after']===59,'new cooldown preserved');
 $r->clear($circuit,$now+33);ck(!$other->status($circuit,$now+33)['open'],'explicit clear');
 reject(fn()=>$deny->open($circuit,'throttled',30,$now+33),'circuit mutation requires admission');
 reject(fn()=>$r->open($circuit,'arbitrary',30,$now+33),'unrecognized reason rejected');
 $a->exec("UPDATE df_runtime_circuit SET reason='bad',open_until=1796801000 WHERE scope='creators-circuit-it.json'");
 reject(fn()=>$r->status($circuit,$now+33),'corrupt state never interpreted as closed');
 echo "PASS $n SQL runtime protection assertions\n";
}finally{$server->exec('DROP DATABASE '.$db);}
