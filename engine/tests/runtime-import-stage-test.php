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
    // Simulate ordinary SQL-authoritative writes after activation.
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=7');
    $newBudget=['day'=>gmdate('Y-m-d',$now),'day_count'=>9,'last_at'=>0,'updated_at'=>$now,'stats'=>['calls_consumed'=>9]];
    $budgetRaw=json_encode($newBudget,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    $stmt=$pdo->prepare("UPDATE df_cache_operational_state SET payload=?,payload_sha256=?,file_mtime=? WHERE kind='budget'");
    $stmt->execute([$budgetRaw,hash('sha256',$budgetRaw,true),$now]);$stmt->closeCursor();
    $pdo->exec("DELETE FROM df_api_cache WHERE namespace='autocomplete'");
    $pdo->exec("UPDATE df_runtime_circuit SET reason='',open_until=0,updated_at=$now WHERE scope='creators-circuit-it.json'");
    $previewRollback=$import->previewRollbackReconciliation(1,$gate);
    ck($previewRollback['revision']===4&&$previewRollback['closed_circuit_parity_blockers']===1&&!$previewRollback['authority_changed']&&!$previewRollback['filesystem_changed'],'Inverse preview reports closed-circuit semantic blocker');
    ck(!str_contains(json_encode($previewRollback),'synthetic')&&!str_contains(json_encode($previewRollback),$key),'Inverse preview discloses counts only');
    reject(fn()=>$import->previewRollbackReconciliation(2,$gate),'Inverse projection requires authorization');
    reject(fn()=>$import->previewRollbackReconciliation(1,$deny),'Inverse projection requires release gate');
    $p=$import->inspectRollbackProjection(1,$gate);
    $prefix='app/modules/search-engine/';
    ck(json_decode($p['files'][$prefix.'runtime/state/endpoint-rate-limit.json']['raw'],true)[$key]['count']===7,'SQL rate bucket projected without rehash or reset');
    ck($p['files'][$prefix.'runtime/state/creators-budget.json']['raw']===$budgetRaw,'Latest budget bytes preserved');
    ck(!isset($p['files'][$prefix.'runtime/state/creators-circuit-it.json']),'Closed circuit projected as absent, not a tombstone');
    ck(!isset($p['files'][$prefix.'cache/suggestions/autocomplete-'.hash('sha256','suggest').'.json']),'Deleted SQL cache not resurrected');
    ck(!isset($p['files'][$prefix.'cache/creators/creators-token-'.hash('sha256','token').'.json']),'Sensitive token not projected');
    ck(json_decode(file_get_contents($state.'/endpoint-rate-limit.json'),true)[$key]['count']===4,'Projection does not modify legacy files');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='mysql','Projection leaves SQL authority');
    $pdo->exec("UPDATE df_api_cache SET payload_sha256=REPEAT('x',32)");
    reject(fn()=>$import->inspectRollbackProjection(1,$gate),'Corrupt cache digest blocks inverse projection');
    $pdo->exec("UPDATE df_api_cache SET payload_sha256=UNHEX(SHA2(payload,256))");
    // Confirm an exact roundtrip on a second disposable ROOT only. A nonzero
    // clear timestamp is not representable and remains a release blocker.
    $pdo->exec("UPDATE df_runtime_circuit SET updated_at=0 WHERE scope='creators-circuit-it.json'");
    $p=$import->inspectRollbackProjection(1,$gate);
    ck($p['closed_circuit_parity_blockers']===0,'No unrepresentable circuit state in roundtrip fixture');
    $scratch=dirname(dirname(dirname(dirname($state)))).'/projection-fixture';
    foreach([$scratch.'/'.$prefix.'runtime/state',$scratch.'/'.$prefix.'cache/creators',$scratch.'/'.$prefix.'cache/suggestions',$scratch.'/app/cache'] as $dir)mkdir($dir,0700,true);
    foreach($p['files'] as $path=>$file){
        ck(file_put_contents($scratch.'/'.$path,$file['raw'])===strlen($file['raw'])&&touch($scratch.'/'.$path,$file['mtime']),'Projected fixture materialized');
    }
    $round=DF_RuntimeImportPlan::capture($scratch,time());
    ck($round['rows']['rate_bucket']===[['endpoint-rate-limit.json',$key,$now-10,7]],'Inverse rate roundtrip');
    ck(count($round['rows']['cache'])===1&&$round['rows']['cache'][0][0]==='creators-search'&&$round['rows']['cache'][0][2]===$now-1&&$round['rows']['cache'][0][3]===$now+100,'Inverse cache identity and TTL roundtrip');
    ck($round['rows']['shadow'][0][2]===hash('sha256',$p['files']['app/cache/portal-runtime-diagnostics.json']['raw']),'Diagnostic roundtrip');
    ck($round['rows']['shadow'][1][2]===hash('sha256',$budgetRaw),'Budget digest roundtrip');
    ck($round['tokens_excluded']===0,'No token replicated into fixture');
    // Publication requires a fresh snapshot and remains SQL-authoritative.
    $pub=$import->previewRollbackReconciliation(1,$gate);
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=8');
    reject(fn()=>$import->publishRollbackReconciliation(1,$pub['token'],$gate),'Stale SQL snapshot cannot publish');
    ck(json_decode(file_get_contents($state.'/endpoint-rate-limit.json'),true)[$key]['count']===4,'Stale approval never modifies files');
    $pub=$import->previewRollbackReconciliation(1,$gate);
    reject(fn()=>$import->publishRollbackReconciliation(1,$pub['token'],$deny),'Publication requires explicit release gate');
    $tokenFile=$creators.'/creators-token-'.hash('sha256','token').'.json';
    $tokenBefore=file_get_contents($tokenFile);$tokenInode=fileinode($tokenFile);
    $lock=$creators.'/request-coalescence.lock';file_put_contents($lock,'keep');
    $stale=dirname($creators).'/suggestions/autocomplete-'.hash('sha256','suggest').'.json';
    $evil=$creators.'/creators-search-'.hash('sha256','unexpected').'.json';
    symlink($tokenFile,$evil);
    reject(fn()=>$import->publishRollbackReconciliation(1,$pub['token'],$gate),'Symlink target rejected before publication');
    ck(json_decode(file_get_contents($state.'/endpoint-rate-limit.json'),true)[$key]['count']===4,'Preflight refusal leaves state unchanged');
    unlink($evil);
    // Force interrupted publication, then retry from a new preview.
    $calls=0;$interrupt=static function()use(&$calls):bool{return ++$calls<7;};
    reject(fn()=>$import->publishRollbackReconciliation(1,$pub['token'],$interrupt),'Interrupted publication does not report success');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='mysql','Interrupted publication retains SQL authority');
    $pub=$import->previewRollbackReconciliation(1,$gate);
    $published=$import->publishRollbackReconciliation(1,$pub['token'],$gate);
    ck($published['status']==='published'&&!$published['authority_changed'],'Publication separate from authority switch');
    ck(json_decode(file_get_contents($state.'/endpoint-rate-limit.json'),true)[$key]['count']===8,'Latest SQL counter published');
    ck(file_get_contents($state.'/creators-budget.json')===$budgetRaw,'Latest budget published');
    ck(!file_exists($stale)&&!file_exists($state.'/creators-circuit-it.json'),'Stale cache and closed circuit removed');
    clearstatcache(true,$tokenFile);
    ck(file_get_contents($tokenFile)===$tokenBefore&&fileinode($tokenFile)===$tokenInode&&file_get_contents($lock)==='keep','Token and coalescence lock untouched');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='mysql','Publication keeps SQL authority');
    // Real closed SQL timestamps remain present after rollback. An additional
    // closed custom scope has no legacy file representation either.
    $pdo->exec("UPDATE df_runtime_circuit SET updated_at=$now WHERE scope='creators-circuit-it.json'");
    $pdo->exec("INSERT INTO df_runtime_circuit VALUES('creators-circuit-custom.json','',0,$now)");
    $rollbackNow=$import->previewTransition(1,'legacy',$gate);
    $pdo->exec("UPDATE df_runtime_circuit SET reason='throttled',open_until=$now+120 WHERE scope='creators-circuit-it.json'");
    reject(fn()=>$import->transition(1,'legacy',$rollbackNow['token'],$gate),'Active SQL cooldown cannot be normalized away');
    $pdo->exec("UPDATE df_runtime_circuit SET reason='invalid',open_until=0 WHERE scope='creators-circuit-it.json'");
    reject(fn()=>$import->transition(1,'legacy',$rollbackNow['token'],$gate),'Corrupt closed reason cannot be normalized away');
    $pdo->exec("UPDATE df_runtime_circuit SET reason='',updated_at=$now+3600 WHERE scope='creators-circuit-it.json'");
    reject(fn()=>$import->transition(1,'legacy',$rollbackNow['token'],$gate),'Future closed timestamp refused');
    $pdo->exec("UPDATE df_runtime_circuit SET updated_at=$now WHERE scope='creators-circuit-it.json'");
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=9');
    reject(fn()=>$import->transition(1,'legacy',$rollbackNow['token'],$gate),'Changed budget protection still blocks rollback');
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=8');
    $done=$import->transition(1,'legacy',$rollbackNow['token'],$gate);
    ck($done['mode']==='legacy'&&$done['revision']===5&&$done['closed_circuit_metadata_preserved']===2,'Semantic parity rollback after publication');
    ck((int)$pdo->query("SELECT updated_at FROM df_runtime_circuit WHERE scope='creators-circuit-it.json'")->fetchColumn()===$now,'SQL close timestamp retained');
    $audit=json_decode($pdo->query("SELECT details_json FROM df_users_audit_log WHERE event_type='runtime.authority.rollback' ORDER BY id DESC LIMIT 1")->fetchColumn(),true,64,JSON_THROW_ON_ERROR);
    ck(count($audit['closed_circuit_metadata'])===2,'Unrepresentable metadata retained in audit');
    ck(!file_exists($state.'/creators-circuit-it.json'),'No invented legacy tombstone');
    $again=$import->previewTransition(1,'mysql',$gate);
    reject(fn()=>$import->transition(1,'mysql',$again['token'],$gate),'Reactivation remains exact and requires separate reconciliation');
    // Simulate fresh writes while legacy is authoritative.
    fixture($state.'/endpoint-rate-limit.json',[$key=>['window_start'=>$now-10,'count'=>11]],$now-1);
    $latestBudget=fixture($state.'/creators-budget.json',['day'=>gmdate('Y-m-d',$now),'day_count'=>12,'last_at'=>0,'updated_at'=>$now,'stats'=>['calls_consumed'=>12]],$now-1);
    $latestCache=fixture($creators.'/creators-search-'.hash('sha256','query').'.json',['expires_at'=>$now+300,'value'=>['items'=>['new legacy']]],$now-1);
    $receipt=$import->previewTransition(1,'mysql',$gate,false,true);
    ck($receipt['operation']==='reconcile-reactivate'&&$receipt['revision']===5,'Explicit reactivation approval');
    reject(fn()=>$import->transition(1,'mysql',$receipt['token'],$gate),'Reactivation token cannot authorize ordinary activation');
    reject(fn()=>$import->transition(1,'mysql',$again['token'],$gate,false,true),'Ordinary approval cannot replace retired SQL');
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=99');
    reject(fn()=>$import->transition(1,'mysql',$receipt['token'],$gate,false,true),'Unexplained retired SQL drift refuses replacement');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===99,'Retired SQL drift not overwritten');
    $pdo->exec('UPDATE df_runtime_rate_bucket SET requests=8');
    fixture($state.'/endpoint-rate-limit.json',[$key=>['window_start'=>$now-10,'count'=>12]],$now-1);
    reject(fn()=>$import->transition(1,'mysql',$receipt['token'],$gate,false,true),'Legacy write invalidates reactivation approval');
    $receipt=$import->previewTransition(1,'mysql',$gate,false,true);
    $calls=0;$revoked=static function()use(&$calls):bool{return ++$calls===1;};
    reject(fn()=>$import->transition(1,'mysql',$receipt['token'],$revoked,false,true),'Gate revocation rolls back reactivation replacements');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===8,'Failed reactivation retains retired data');
    ck($pdo->query("SELECT payload FROM df_cache_operational_state WHERE kind='budget'")->fetchColumn()===$budgetRaw,'Failed reactivation restores old shadow');
    ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='legacy','Failed reactivation leaves legacy authoritative');
    $res=$import->transition(1,'mysql',$receipt['token'],$gate,false,true);
    ck($res['mode']==='mysql'&&$res['revision']===6&&$res['reconciled_after_rollback'],'Reactivation transaction confirmed');
    ck((int)$pdo->query('SELECT requests FROM df_runtime_rate_bucket')->fetchColumn()===12,'Latest legacy protection preserved');
    ck($pdo->query("SELECT payload FROM df_cache_operational_state WHERE kind='budget'")->fetchColumn()===$latestBudget,'Latest legacy budget preserved');
    ck(json_decode($pdo->query("SELECT payload FROM df_api_cache WHERE namespace='creators-search'")->fetchColumn(),true)['value']['items']===['new legacy'],'Latest legacy cache preserved');
    ck((int)$pdo->query("SELECT COUNT(*) FROM df_runtime_circuit WHERE scope='creators-circuit-custom.json'")->fetchColumn()===0,'Retired custom circuit replaced by legacy inventory');
    reject(fn()=>$import->transition(1,'mysql',$receipt['token'],$gate,false,true),'Reactivation approval cannot replay');
 });
 // Existing Admin service seam, outside the earlier exclusive lease.
 require_once __DIR__.'/../src/Database/RuntimeAdminActions.php';
 $adminId=1;$release=true;$reauth=0;
 $admin=new DF_RuntimeAdminActions($import,$root,
    static function()use(&$adminId){return $adminId;},
    static fn($csrf)=>$csrf==='fixture-csrf',
    static function($actor,$password)use(&$reauth){$reauth++;return $actor===1&&$password==='fixture-password';},
    static function()use(&$release){return $release;}
 );
 $form=['phase'=>'preview','operation'=>'publish-rollback','csrf'=>'fixture-csrf'];
 ck($admin->dispatch('GET',$form)['status']==='denied','Admin action requires POST');
 ck($admin->dispatch('POST',array_replace($form,['csrf'=>'wrong']))['status']==='denied','Admin action requires CSRF');
 ck($admin->dispatch('POST',$form+['actor'=>1])['status']==='denied','Actor cannot be supplied by request');
 ck($admin->dispatch('POST',$form+['release'=>true])['status']==='denied','Release capability cannot be supplied by request');
 $adminId=0;ck($admin->dispatch('POST',$form)['status']==='denied','Unauthenticated actor refused');$adminId=1;
 $release=false;ck($admin->dispatch('POST',$form)['status']==='denied','Release gate denies preview');$release=true;
 $v=$admin->dispatch('POST',$form);
 ck($v['status']==='preview'&&$v['operation']==='publish-rollback'&&$v['revision']===6&&isset($v['token']),'Protected Admin rollback preview');
 ck(!str_contains(json_encode($v),'new legacy')&&!str_contains(json_encode($v),$key)&&$reauth===0,'Admin preview redacted and does not request password');
 $submit=['phase'=>'execute','operation'=>'publish-rollback','csrf'=>'fixture-csrf','approval'=>$v['token'],'password'=>'wrong'];
 ck($admin->dispatch('POST',$submit)['status']==='denied'&&$reauth===1,'Mutation requires reauthentication');
 $submit['password']='fixture-password';
 $bad=$admin->dispatch('POST',array_replace($submit,['operation'=>'rollback']));
 ck($bad['status']==='outcome-unconfirmed'&&!isset($bad['authority_changed']),'Wrong operation token refused without false success');
 $r=$admin->dispatch('POST',$submit);
 ck($r['status']==='published'&&$r['authority_changed']===false&&!str_contains(json_encode($r),'fixture-password'),'Admin publication succeeds with redacted result');
 ck($pdo->query('SELECT authority FROM df_runtime_authority')->fetchColumn()==='mysql','Admin publication retains SQL authority');
 $v=$admin->dispatch('POST',array_replace($form,['operation'=>'rollback']));
 $r=$admin->dispatch('POST',array_replace($submit,['operation'=>'rollback','approval'=>$v['token']]));
 ck($r['status']==='confirmed'&&$r['mode']==='legacy'&&$r['revision']===7,'Admin protected rollback confirmed');
 $v=$admin->dispatch('POST',array_replace($form,['operation'=>'reconcile-reactivate']));
 $r=$admin->dispatch('POST',array_replace($submit,['operation'=>'reconcile-reactivate','approval'=>$v['token']]));
 ck($r['status']==='confirmed'&&$r['mode']==='mysql'&&$r['revision']===8,'Admin protected reactivation confirmed');
 ck(is_file($root.'/app/config/portal-writers.pause'),'Admin does not remove existing maintenance pause');
 // Encrypted token cache: use synthetic credentials only, independent of
 // the five ordinary runtime tables and authority transition.
 require_once __DIR__.'/../src/Database/SqlCreatorsTokenCache.php';
 $ddl=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../migrations/mysql/creators-token-cache-candidate-NOT-FOR-DEPLOY.sql'));
 $pdo->exec(trim($ddl));
 $admitted=true;$master=str_repeat('T',32);$now=time();
 $cache=new DF_SqlCreatorsTokenCache($pdo,static function()use(&$admitted){return $admitted;},$master);
 $ns='creators-token';$identity='synthetic-key';$secret=['access_token'=>'synthetic-secret-never-live','token_type'=>'Bearer'];
 ck($cache->entry($ns,$identity,$now)===null,'Encrypted token miss');
 ck($cache->set($ns,$identity,$secret,30,$now),'Encrypted token write');
 $row=$pdo->query('SELECT * FROM df_creators_token_cache')->fetch(PDO::FETCH_ASSOC);
 ck(!str_contains($row['ciphertext'],$secret['access_token'])&&strlen($row['nonce'])===12&&strlen($row['auth_tag'])===16,'Token ciphertext and authenticated envelope');
 ck($row['key_hash']!==hash('sha256',$identity,true),'Token identity uses separate keyed hash');
 ck($cache->entry($ns,$identity,$now)===['value'=>$secret,'stored_at'=>$now],'Encrypted token read contract');
 ck($cache->entry($ns,$identity,$now+30)===null&&$cache->storedAt($ns,$identity,$now+30)===$now,'Expiry and original storedAt preserved');
 ck($cache->set($ns,$identity,$secret,30,$now),'Equal-second replacement');
 $row2=$pdo->query('SELECT * FROM df_creators_token_cache')->fetch(PDO::FETCH_ASSOC);
 ck($row2['nonce']!==$row['nonce']&&$row2['ciphertext']!==$row['ciphertext'],'Fresh nonce per write');
 ck($cache->set($ns,$identity,['access_token'=>'older'],30,$now-1)&&$cache->entry($ns,$identity,$now)['value']===$secret,'Late older write cannot replace token');
 reject(fn()=>$cache->set('creators-search',$identity,$secret,30,$now),'Token repository rejects other namespaces');
 ck(!$cache->set($ns,$identity,$secret,0,$now)&&!$cache->set($ns,$identity,str_repeat('x',65537),30,$now),'Token TTL and payload bounds');
 $admitted=false;reject(fn()=>$cache->entry($ns,$identity,$now),'Token read requires authority admission');reject(fn()=>$cache->delete($ns,$identity),'Token mutation requires authority admission');$admitted=true;
 $pdo->exec('UPDATE df_creators_token_cache SET expires_at=expires_at+1');
 reject(fn()=>$cache->entry($ns,$identity,$now),'Expiry metadata authentication');
 $pdo->exec('UPDATE df_creators_token_cache SET expires_at=expires_at-1');
 $pdo->exec('UPDATE df_creators_token_cache SET auth_tag=REPEAT(CHAR(0),16)');
 reject(fn()=>$cache->entry($ns,$identity,$now),'Tag tampering rejected');
 $cache->set($ns,$identity,$secret,30,$now);
 $cache->set($ns,'other-identity',['access_token'=>'different'],30,$now);
 $swap=$pdo->prepare('UPDATE df_creators_token_cache SET nonce=?,auth_tag=?,ciphertext=? WHERE key_hash<>?');
 $row=$pdo->prepare('SELECT * FROM df_creators_token_cache WHERE key_hash=?');
 $id=hash_hmac('sha256',$identity,hash_hkdf('sha256',$master,32,'DealFinder/CreatorsTokenCache/v1/identity'),true);
 $row->execute([$id]);$r=$row->fetch(PDO::FETCH_ASSOC);$row->closeCursor();
 $swap->execute([$r['nonce'],$r['auth_tag'],$r['ciphertext'],$id]);$swap->closeCursor();
 reject(fn()=>$cache->entry($ns,'other-identity',$now),'Ciphertext bound to identity');
 $cache->delete($ns,'other-identity');
 $cache->set($ns,'expired',$secret,1,$now-2);
 ck($cache->cleanupExpired(1,$now)===1&&$cache->entry($ns,'expired',$now)===null,'Bounded token cleanup');
 ck($cache->entry($ns,$identity,$now)['value']===$secret,'Cleanup keeps valid token');
 $cache->delete($ns,$identity);
 ck((int)$pdo->query('SELECT COUNT(*) FROM df_creators_token_cache')->fetchColumn()===0,'Token deletion confirmed');
 // Independent token authority lifecycle. Existing cache test table is
 // empty; simulate explicit new schema and permanent private guard.
 require_once __DIR__.'/../src/Database/CreatorsTokenAuthority.php';
 $pdo->exec('DROP TABLE df_creators_token_cache');
 $tokenMaster=$master;
 $ta=new DF_CreatorsTokenAuthority($root,static fn()=>$pdo,static function()use(&$admitted){return $admitted;},static function()use(&$tokenMaster){return $tokenMaster;});
 ck($ta->observe()==='legacy'&&$ta->repository()===null,'Confirmed unprovisioned token authority');
 ck(DF_CreatorsTokenAuthority::masterFromConfig(['totp_key_hex'=>bin2hex($master)])===$master,'Existing vault bootstrap master format');
 reject(fn()=>DF_CreatorsTokenAuthority::masterFromConfig(['totp_key_hex'=>'invalid']),'Invalid bootstrap key rejected');
 $pdo->exec(trim($ddl));
 $tokenDdl=preg_replace('/^--.*$/m','',file_get_contents(__DIR__.'/../migrations/mysql/creators-token-authority-candidate-NOT-FOR-DEPLOY.sql'));
 $pdo->exec(trim($tokenDdl));
 reject(fn()=>$ta->repository(),'Partial provisioning never falls back to files');
 $guard=$root.'/app/config/'.DF_CreatorsTokenAuthority::GUARD;
 file_put_contents($guard,DF_CreatorsTokenAuthority::GUARD_BYTES);chmod($guard,0600);
 reject(fn()=>$ta->observe(),'Uninitialized token ledger refuses fallback');
 reject(fn()=>$ta->initialize(1,static fn($a)=>$a===1,static fn()=>true),'Token provisioning requires exclusive fence');
 DF_PortalWriterBarrier::withExclusive($root,function()use($ta,$pdo){
    reject(fn()=>$ta->initialize(1,static fn($a)=>$a===1,static fn()=>false),'Token release capability required');
    $r=$ta->initialize(1,static fn($a)=>$a===1,static fn()=>true);
    ck($r['mode']==='mysql'&&$r['legacy_tokens_imported']===0,'Token authority separately activated without plaintext import');
    reject(fn()=>$ta->initialize(1,static fn($a)=>$a===1,static fn()=>true),'Token activation cannot replay');
 });
 ck($ta->observe()==='mysql','Token authority verified');
 $secured=$ta->repository();
 ck($secured!==null&&$secured->set($ns,$identity,$secret,30,$now),'Authority selected encrypted token repository');
 $pdo->exec("UPDATE df_runtime_authority SET authority='legacy'");
 ck($ta->observe()==='mysql'&&$secured->entry($ns,$identity,$now)['value']===$secret,'Ordinary rollback never re-enables token files');
 $pdo->exec("UPDATE df_runtime_authority SET authority='mysql'");
 $tokenMaster=str_repeat('X',32);
 reject(fn()=>$ta->repository(),'Changed bootstrap key refuses silent cache miss');
 reject(fn()=>$secured->entry($ns,$identity,$now),'Existing repository rejects changed master');
 $tokenMaster=$master;
 ck($secured->entry($ns,$identity,$now)['value']===$secret,'Restored bootstrap key reads original ciphertext');
 unlink($guard);reject(fn()=>$ta->repository(),'Missing permanent guard fails closed');
 file_put_contents($guard,DF_CreatorsTokenAuthority::GUARD_BYTES);chmod($guard,0600);
 $pdo->exec('DROP TABLE df_creators_token_authority');$pdo->exec('DROP TABLE df_creators_token_cache');unlink($guard);
 reject(fn()=>$ta->repository(),'Activation audit prevents fallback if tables and guard disappear');
 echo "PASS $n runtime stage coordinator assertions\n";
}finally{
 $server->exec('DROP DATABASE '.$db);
 $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
 foreach($it as $f){if($f->isDir())rmdir($f->getPathname());else unlink($f->getPathname());}rmdir($root);
}
