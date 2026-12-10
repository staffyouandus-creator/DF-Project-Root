<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('DF_R17_DISPOSABLE_MYSQL')!=='YES')throw new RuntimeException('Disposable MySQL required');
$actual=realpath($argv[1]??'');
if(!$actual||basename($actual)!=='r17-root')throw new RuntimeException('Fixture required');
require $actual.'/app/services/PortalOperationalStateMigration.php';
require __DIR__.'/../src/Database/RuntimeImportCoordinator.php';
$u=getenv('DF_R17_MYSQL_USER')?:'root';$p=getenv('DF_R17_MYSQL_PASSWORD')?:'root';
$o=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC];
$server=new PDO('mysql:host=127.0.0.1;port=3306',$u,$p,$o);
$db='df_runtime_stage_'.bin2hex(random_bytes(6));$server->exec('CREATE DATABASE '.$db);
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function reject(Closure $f,string $label):void{try{$f();}catch(Throwable){ck(true,$label);return;}throw new RuntimeException('Unexpected acceptance '.$label);}
$root=sys_get_temp_dir().'/df-runtime-stage-'.bin2hex(random_bytes(6));
$now=time();$base=$root.'/app/modules/search-engine';$state=$base.'/runtime/state';$creators=$base.'/cache/creators';$suggestions=$base.'/cache/suggestions';$portal=$root.'/app/cache';
foreach([$state,$creators,$suggestions,$portal,$root.'/app/config'] as $d)mkdir($d,0700,true);
function fixture(string $path,array $data,int $at):string{$raw=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);file_put_contents($path,$raw);touch($path,$at);return $raw;}
try{
 $pdo=new PDO('mysql:host=127.0.0.1;port=3306;dbname='.$db,$u,$p,$o);
 foreach(['runtime-protection-candidate-NOT-FOR-DEPLOY.sql','api-cache-candidate-NOT-FOR-DEPLOY.sql','runtime-authority-candidate-NOT-FOR-DEPLOY.sql'] as $name){
  $sql=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../migrations/mysql/'.$name));foreach(explode(';',$sql) as $s)if(trim($s)!=='')$pdo->exec($s);
 }
 $pdo->exec('CREATE TABLE df_cache_operational_state(state_key VARBINARY(255) PRIMARY KEY,kind VARCHAR(16) NOT NULL,payload MEDIUMBLOB NOT NULL,payload_sha256 BINARY(32) NOT NULL,file_mtime BIGINT UNSIGNED NOT NULL,copied_at BIGINT UNSIGNED NOT NULL) ENGINE=InnoDB');
 $pdo->exec('CREATE TABLE df_users_audit_log(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED,event_at INT UNSIGNED,event_type VARCHAR(128),details_json TEXT) ENGINE=InnoDB');
 require_once __DIR__.'/../src/Database/RuntimeSqlAccess.php';
 $pdo->exec("INSERT INTO df_runtime_authority VALUES(1,1,'legacy',1)");
 file_put_contents($root.'/app/config/'.DF_RuntimeAuthority::GUARD,DF_RuntimeAuthority::GUARD_BYTES);
 $budget=fixture($state.'/creators-budget.json',['day'=>gmdate('Y-m-d',$now),'day_count'=>3,'last_at'=>0,'updated_at'=>$now,'stats'=>['calls_consumed'=>3]],$now-1);
 $diag=fixture($portal.'/portal-runtime-diagnostics.json',['schema'=>1,'since'=>$now-10,'updated'=>$now,'events'=>['guard_acquired'=>['count'=>3,'at'=>$now]]],$now-1);
 $key=hash('sha256','synthetic client');
 fixture($state.'/endpoint-rate-limit.json',[$key=>['window_start'=>$now-10,'count'=>3]],$now-1);
 fixture($state.'/creators-circuit-it.json',['reason'=>'throttled','open_until'=>$now+45,'updated_at'=>$now-1],$now-1);
 fixture($creators.'/creators-search-'.hash('sha256','query').'.json',['expires_at'=>$now+100,'value'=>['items'=>['synthetic']]],$now-1);
 fixture($suggestions.'/autocomplete-'.hash('sha256','suggest').'.json',['expires_at'=>$now+50,'value'=>['synthetic suggestion']],$now-1);
 // Token contents intentionally invalid JSON. Import must never read them.
 file_put_contents($creators.'/creators-token-'.hash('sha256','token').'.json','NOT JSON -- excluded');
 $q=$pdo->prepare('INSERT INTO df_cache_operational_state VALUES(?,?,?,?,?,?)');
 foreach([['search:creators-budget.json','budget',$budget],['portal-runtime-diagnostics.json','diagnostics',$diag]] as [$k,$kind,$raw])$q->execute([$k,$kind,$raw,hash('sha256',$raw,true),$now-1,$now]);$q->closeCursor();
 $import=new DF_RuntimeImportCoordinator($pdo,$root,static fn($actor)=>$actor===1,static fn()=>true,str_repeat('k',32));
 $preview=$import->preview(1);ck($preview['counts']['rate_scope']===6&&$preview['counts']['rate_bucket']===1&&$preview['counts']['circuit']===8&&$preview['counts']['cache']===2&&$preview['tokens_excluded']===1,'Actual source layout inventory');
 ck(!str_contains(json_encode($preview),'synthetic suggestion')&&!str_contains(json_encode($preview),$key),'Preview does not disclose payload or client hash');
 reject(fn()=>$import->stage(1,$preview['token']),'Exclusive fence required');
 reject(fn()=>$import->preview(2),'Actor authorization required');
 touch($portal.'/portal-writer-barrier.lock');touch($root.'/app/config/portal-writers.pause');
 DF_PortalWriterBarrier::withExclusive($root,function()use($import,$preview,$pdo,$state,$now,$key,$creators,$db){
    reject(fn()=>$import->stage(1,str_repeat('0',64)),'Stale approval refused');
    $pdo->exec("UPDATE df_cache_operational_state SET payload_sha256=REPEAT('x',32) WHERE kind='budget'");
    reject(fn()=>$import->stage(1,$preview['token']),'Shadow mismatch blocks import');
    ck((int)$pdo->query('SELECT COUNT(*) FROM df_runtime_rate_scope')->fetchColumn()===0,'No partial staging');
    $pdo->exec("UPDATE df_cache_operational_state SET payload_sha256=UNHEX(SHA2(payload,256)) WHERE kind='budget'");
    $result=$import->stage(1,$preview['token']);ck($result['status']==='staged'&&!$result['authority_changed'],'Stage without authority change');
    ck($pdo->query('SELECT HEX(client_hash) FROM df_runtime_rate_bucket')->fetchColumn()===strtoupper($key),'Original client hash not rehashed');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===3,'Existing count preserved');
    ck((int)$pdo->query("SELECT COUNT(*) FROM df_api_cache WHERE namespace='autocomplete'")->fetchColumn()===1,'Autocomplete imported');
    ck($import->stage(1,$preview['token'])['status']==='identical','Exact staging idempotent');
    ck((int)$pdo->query('SELECT COUNT(*) FROM df_users_audit_log')->fetchColumn()===1,'Audit once');
    $gate=static fn()=>true;$deny=static fn()=>false;
    reject(fn()=>$import->previewTransition(1,'mysql',$deny),'Release gate required');
    $activate=$import->previewTransition(1,'mysql',$gate);
    reject(fn()=>$import->transition(1,'mysql',str_repeat('0',64),$gate),'Invalid activation token');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='legacy','Activation refusal keeps legacy');
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=4');
    reject(fn()=>$import->transition(1,'mysql',$activate['token'],$gate),'Divergent stage cannot activate');
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=3');
    $res=$import->transition(1,'mysql',$activate['token'],$gate);
    ck($res['mode']==='mysql'&&$res['revision']===2&&$res['authority_changed'],'Exact parity activation confirmed');
    $rollback=$import->previewTransition(1,'legacy',$gate);
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=4');
    reject(fn()=>$import->transition(1,'legacy',$rollback['token'],$gate),'Post-activation updates prevent stale rollback');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='mysql','Rejected rollback retains SQL authority');
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=3');
    $res=$import->transition(1,'legacy',$rollback['token'],$gate);
    ck($res['mode']==='legacy'&&$res['revision']===3,'Exact parity rollback confirmed');
    reject(fn()=>$import->transition(1,'mysql',$activate['token'],$gate),'Old approval cannot replay after revision increment');
    ck((int)$pdo->query("SELECT COUNT(*) FROM df_users_audit_log WHERE event_type LIKE 'runtime.authority.%'")->fetchColumn()===2,'Authority audit commits with ledger');
    fixture($state.'/endpoint-rate-limit.json',[$key=>['window_start'=>$now-10,'count'=>4]],$now-1);
    reject(fn()=>$import->stage(1,$preview['token']),'Changed source invalidates approval');
    reject(fn()=>$import->stage(1,$import->preview(1)['token']),'Existing differing stage never overwritten');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===3,'Prior staged state preserved');
    // Combined import and activation is allowed only from empty or exact staging.
    $combined=$import->previewTransition(1,'mysql',$gate,true);
    ck($combined['operation']==='stage-activate','Explicit combined operation');
    reject(fn()=>$import->transition(1,'mysql',$combined['token'],$gate,true),'Combined activation refuses divergent staging');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===3,'Divergent staging unchanged');
    // Test-only reset of the disposable DB, not a production reconciliation path.
    foreach(['df_runtime_rate_bucket','df_runtime_rate_scope','df_runtime_circuit','df_api_cache','df_api_cache_maintenance'] as $table)$pdo->exec('DELETE FROM '.$table);
    $plain=$import->previewTransition(1,'mysql',$gate);
    reject(fn()=>$import->transition(1,'mysql',$plain['token'],$gate,true),'Ordinary approval cannot authorize combined staging');
    reject(fn()=>$import->transition(1,'mysql',$combined['token'],$gate),'Combined approval cannot authorize different operation');
    reject(fn()=>$import->transition(1,'mysql',$plain['token'],$gate),'Ordinary activation still refuses empty staging');
    $calls=0;$revoked=static function()use(&$calls):bool{return ++$calls===1;};
    reject(fn()=>$import->transition(1,'mysql',$combined['token'],$revoked,true),'Revoked gate rolls back in-transaction staging');
    ck((int)$pdo->query('SELECT COUNT(*) FROM df_runtime_rate_scope')->fetchColumn()===0,'Failed activation leaves staging empty');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='legacy','Failed combined activation retains legacy');
    ck((int)$pdo->query("SELECT COUNT(*) FROM df_users_audit_log WHERE event_type LIKE 'runtime.authority.%'")->fetchColumn()===2,'No audit for failed combined activation');
    $pdo->exec('UPDATE df_runtime_authority SET revision=999999999999999999');
    reject(fn()=>$import->previewTransition(1,'mysql',$gate,true),'Exhausted revision must not issue approval');
    $pdo->exec('UPDATE df_runtime_authority SET revision=3');
    $result=$import->transition(1,'mysql',$combined['token'],$gate,true);
    ck($result['mode']==='mysql'&&$result['revision']===4&&$result['staged_during_activation']===true,'Atomic stage and activation confirmed');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===4,'Latest legacy count preserved at cutover');
    reject(fn()=>$import->previewTransition(1,'legacy',$gate,true),'Combined staging cannot authorize rollback');
 });
 echo "PASS $n runtime stage coordinator assertions\n";
}finally{
 $server->exec('DROP DATABASE '.$db);
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
 foreach($it as $f){if($f->isDir())rmdir($f->getPathname());else unlink($f->getPathname());}rmdir($root);
}
