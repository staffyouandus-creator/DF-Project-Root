<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
require __DIR__.'/../src/Database/SqlApiCache.php';
$u=getenv('DF_R17_MYSQL_USER')?:'root';$p=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$u,$p,$o);
$db='df_api_cache_ci_'.bin2hex(random_bytes(6));$server->exec('CREATE DATABASE '.$db);
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function reject(Closure $f,string $label):void{try{$f();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException('Unexpected acceptance '.$label);}
try{
 $dsn='mysql:host=127.0.0.1;port=3306;dbname='.$db;
 $a=new PDO($dsn,$u,$p,$o);$b=new PDO($dsn,$u,$p,$o);
 $sql=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../migrations/mysql/api-cache-candidate-NOT-FOR-DEPLOY.sql'));
 foreach(explode(';',$sql) as $s)if(trim($s)!=='')$a->exec($s);
 $r=new DF_SqlApiCache($a,static fn()=>true);$other=new DF_SqlApiCache($b,static fn()=>true);$deny=new DF_SqlApiCache($b,static fn()=>false);
 $now=1796800000;$ns='creators-search';
 ck($r->entry($ns,'x',$now)===null,'Empty read');
 reject(fn()=>$r->cleanupIfDue(10,300,$now),'Missing maintenance state refuses initialization');
 $a->exec('INSERT INTO df_api_cache_maintenance VALUES(1,0)');
 ck(!$r->set($ns,'x',true,0,$now),'Disabled TTL');
 ck($r->set($ns,'x',['items'=>['synthetic']],10,$now),'Write');
 ck($other->entry($ns,'x',$now+1)===['value'=>['items'=>['synthetic']],'stored_at'=>$now],'Cross connection read');
 ck($r->entry($ns,'x',$now+10)===null&&$r->storedAt($ns,'x',$now+10)===$now,'Expiry and generation metadata');
 ck($other->set($ns,'x','newer',60,$now+11),'New generation');
 ck($r->set($ns,'x','older',60,$now+9),'Late write handled');
 ck($other->entry($ns,'x',$now+12)['value']==='newer','Newer generation retained');
 ck($r->set($ns,'x','same second',60,$now+11)&&$r->entry($ns,'x',$now+12)['value']==='same second','Legacy equal timestamp semantics');
 ck($r->set('creators-search-empty','x',true,5,$now)&&$r->entry('creators-search-empty','x',$now)['value']===true,'Namespace isolation');
 ck($r->set('ecb-eur-rates','daily',['date'=>'2026-12-09','rates'=>['EUR'=>1,'GBP'=>0.85],'fetched_at'=>$now],518400,$now),'ECB cache envelope');
 reject(fn()=>$r->set('creators-token','x',['access_token'=>'synthetic'],60,$now),'Tokens excluded');
 reject(fn()=>$r->set($ns,'x',['nested'=>['client_secret'=>'synthetic']],60,$now),'Sensitive field rejected');
 reject(fn()=>$deny->set($ns,'x','blocked',60,$now),'Writer admission');
 reject(fn()=>$deny->delete($ns,'x'),'Delete admission');
 ck(!$r->set($ns,'huge',str_repeat('x',4194304),60,$now),'Size bound');
 ck($r->cleanupIfDue(1,300,$now+6)===1,'Bounded expiry cleanup');
 ck($other->cleanupIfDue(100,300,$now+7)===0,'Shared maintenance cadence');
 ck($r->entry($ns,'x',$now+12)['value']==='same second','Live record survives cleanup');
 $a->exec("UPDATE df_api_cache SET payload_sha256=REPEAT('x',32) WHERE namespace='creators-search'");
 reject(fn()=>$r->entry($ns,'x',$now+12),'Corruption not silently interpreted as cache miss');
 $r->delete($ns,'x');ck($other->entry($ns,'x',$now+12)===null,'Explicit deletion');
 echo "PASS $n API cache SQL assertions\n";
}finally{$server->exec('DROP DATABASE '.$db);}
