<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
$root=realpath($argv[1]??'');
if(!$root||basename($root)!=='df-budget-actual-root')throw new RuntimeException('Disposable actual-source fixture required');
require $root.'/app/services/PortalSqlOperationalStateRepository.php';
if(!is_dir($root.'/app/cache'))mkdir($root.'/app/cache',0700,true);
if(!DF_PortalWriterAdmission::admitCli($root))throw new RuntimeException('Writer admission missing');
$user=getenv('DF_R17_MYSQL_USER')?:'root';$password=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$user,$password,$o);
$db='df_actual_budget_'.bin2hex(random_bytes(6));$server->exec('CREATE DATABASE '.$db);
$n=0;function ck($v,$label){global $n;if(!$v)throw new RuntimeException($label);$n++;}
function reject(Closure $f,string $reason):void{try{$f();}catch(DF_PortalSqlStateException $e){ck($e->reason===$reason,'Unexpected failure: '.$e->reason);return;}throw new RuntimeException('Unexpected acceptance for '.$reason);}
try{
 $connect=static fn()=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db,$user,$password,$o);
 $p=$connect();$p->exec('CREATE TABLE df_cache_operational_state(state_key VARBINARY(255) PRIMARY KEY,kind VARCHAR(16) NOT NULL,payload MEDIUMBLOB NOT NULL,payload_sha256 BINARY(32) NOT NULL,file_mtime BIGINT UNSIGNED NOT NULL,copied_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB');
 $key='search:creators-budget.json';$now=time();$raw=json_encode(['day'=>gmdate('Y-m-d'),'day_count'=>0,'last_at'=>0,'updated_at'=>$now,'stats'=>[]],JSON_THROW_ON_ERROR);
 $gate=true;$admit=static function()use(&$gate){return $gate;};
 $new=static fn()=>new DF_PortalSqlOperationalStateRepository($connect,null,$admit);
 $a=$new();
 $grant=static function(DF_PortalSqlStateValue $v):array{$s=json_decode($v->payload,true,64,JSON_THROW_ON_ERROR);$s['day_count']++;$s['last_at']=microtime(true);$s['updated_at']=time();return [json_encode($s,JSON_THROW_ON_ERROR),['ok'=>true,'used_today'=>$s['day_count']]];};
 reject(fn()=>$a->mutateBudget($grant),'unavailable');
 ck((int)$p->query('SELECT COUNT(*) FROM df_cache_operational_state')->fetchColumn()===0,'No unimported budget created');
 $q=$p->prepare('INSERT INTO df_cache_operational_state VALUES(?,?,?,?,?,?)');$q->execute([$key,'budget',$raw,hash('sha256',$raw,true),$now,$now]);$q->closeCursor();
 $a=$new();$b=$new();
 ck($a->mutateBudget($grant)['used_today']===1&&$b->mutateBudget($grant)['used_today']===2,'Separate connections consume exact cumulative counts');
 $before=$a->read($key);
 ck($a->mutateBudget(static fn($v)=>[null,['ok'=>false]])===['ok'=>false]&&$a->read($key)->equals($before),'Denied decision preserves bytes');
 reject(fn()=>$a->mutateBudget(static fn($v)=>[null,['ok'=>true]]),'invalid_payload');
 $a=$new();$q=$p->prepare('SELECT GET_LOCK(?,0)');$lock=DF_PortalOperationalStateMigration::sqlLockName($key);$q->execute([$lock]);ck((string)$q->fetchColumn()==='1','Existing advisory lock');$q->closeCursor();
 try{reject(fn()=>$a->mutateBudget($grant),'busy');}finally{$q=$p->prepare('SELECT RELEASE_LOCK(?)');$q->execute([$lock]);$q->closeCursor();}
 ck($a->read($key)->equals($before),'Contention no change');
 $gate=false;reject(fn()=>$a->mutateBudget($grant),'readonly');$gate=true;
 reject(static function()use($a,&$gate,$grant){return $a->mutateBudget(static function($v)use(&$gate,$grant){$gate=false;return $grant($v);});},'paused');$gate=true;
 ck($b->read($key)->equals($before),'Revoked authority rolls back transaction');
 reject(fn()=>$b->compareAndSet($key,$before,$raw,$now,$now),'readonly');
 ck($b->mutateBudget($grant)['used_today']===3,'Normal write still succeeds');
 $p->exec("UPDATE df_cache_operational_state SET payload_sha256=REPEAT('x',32)");
 reject(fn()=>$b->mutateBudget($grant),'corrupt');
 echo "PASS $n actual ROOT budget repository MySQL assertions\n";
}finally{$server->exec('DROP DATABASE '.$db);}
