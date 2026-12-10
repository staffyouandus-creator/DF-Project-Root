<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
require __DIR__.'/../src/Database/RuntimeSqlAccess.php';
require __DIR__.'/../src/Database/SqlApiCache.php';
require __DIR__.'/../src/Database/SqlRequestProtection.php';
require __DIR__.'/../src/Database/SqlDiagnosticCounter.php';
$u=getenv('DF_R17_MYSQL_USER')?:'root';$p=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$u,$p,$o);
$db='df_runtime_mode_'.bin2hex(random_bytes(6));$server->exec('CREATE DATABASE '.$db);
$root=sys_get_temp_dir().'/df-runtime-mode-'.bin2hex(random_bytes(6));mkdir($root.'/app/config',0700,true);
$guard=$root.'/app/config/'.DF_RuntimeAuthority::GUARD;
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function reject(Closure $f,string $label):void{try{$f();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException('Unexpected acceptance '.$label);}
try{
 $connect=static fn()=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db,$u,$p,$o);
 $pdo=$connect();$pdo->exec('CREATE TABLE df_users_audit_log(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_type VARCHAR(128)) ENGINE=InnoDB');
 $admitted=true;
 $new=static function()use($root,$connect,&$admitted){return new DF_RuntimeAuthority($root,$connect,static function()use(&$admitted){return $admitted;});};
 ck($new()->observe()===['mode'=>'legacy','revision'=>0],'Confirmed unprovisioned baseline');
 $legacy=$new();$factory=new DF_RuntimeSqlAccess($legacy,$connect);
 ck($factory->budget()===null&&$factory->cache()===null&&$factory->protection()===null&&$factory->diagnostics()===null,'Legacy factory creates no SQL writers');
 $admitted=false;reject(fn()=>$legacy->selected(),'Cached mode still requires writer admission');$admitted=true;
 file_put_contents($guard,DF_RuntimeAuthority::GUARD_BYTES);
 reject(fn()=>$new()->observe(),'Guard without SQL ledger refuses fallback');
 $sql=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../migrations/mysql/runtime-authority-candidate-NOT-FOR-DEPLOY.sql'));$pdo->exec($sql);
 reject(fn()=>$new()->observe(),'Empty ledger refuses fallback');
 $pdo->exec("INSERT INTO df_runtime_authority VALUES(1,1,'legacy',1)");
 ck($new()->selected()===['mode'=>'legacy','revision'=>1],'Explicit SQL legacy authority');
 $pdo->exec("UPDATE df_runtime_authority SET authority='mysql',revision=2");
 $active=$new();ck($active->mysql(),'Explicit SQL authority');
 $factory=new DF_RuntimeSqlAccess($active,$connect);
 ck($factory->cache() instanceof DF_SqlApiCache&&$factory->protection() instanceof DF_SqlRequestProtection&&$factory->diagnostics() instanceof DF_SqlDiagnosticCounter,'SQL factory constructs existing repositories');
 ck($factory->cache()===$factory->cache(),'Request-local repository identity');
 unlink($guard);reject(fn()=>$new()->observe(),'Removed guard with SQL ledger refuses fallback');
 file_put_contents($guard,'bad');reject(fn()=>$new()->observe(),'Invalid guard refuses fallback');
 file_put_contents($guard,DF_RuntimeAuthority::GUARD_BYTES);
 $pdo->exec("INSERT INTO df_runtime_authority VALUES(2,1,'legacy',1)");reject(fn()=>$new()->observe(),'Multiple ledger rows rejected');
 $pdo->exec('DELETE FROM df_runtime_authority WHERE id=2');
 $pdo->exec("UPDATE df_runtime_authority SET schema_version=2");reject(fn()=>$new()->observe(),'Unknown schema rejected');
 $pdo->exec('DROP TABLE df_runtime_authority');reject(fn()=>$new()->observe(),'Missing provisioned ledger rejected');
 unlink($guard);$pdo->exec("INSERT INTO df_users_audit_log(event_type) VALUES('runtime.authority.activate')");reject(fn()=>$new()->observe(),'Prior activation audit prevents unprovisioned fallback');
 $broken=new DF_RuntimeAuthority($root,static fn()=>throw new RuntimeException('SQL offline'),static fn()=>true);
 reject(fn()=>$broken->observe(),'SQL unavailable is never legacy');
 echo "PASS $n runtime authority selector assertions\n";
}finally{
 $server->exec('DROP DATABASE '.$db);
 if(is_file($guard))unlink($guard);rmdir($root.'/app/config');rmdir($root.'/app');rmdir($root);
}
