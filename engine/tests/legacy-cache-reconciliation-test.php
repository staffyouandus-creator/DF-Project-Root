<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true')throw new RuntimeException('Disposable test only');
$src=$argv[1];$root=realpath($argv[2]);
if(!$root||basename($root)!=='df-reconcile-fixture'||!str_starts_with($root,realpath(getenv('RUNNER_TEMP')).'/'))throw new RuntimeException('Fixture invalid');
require $src.'/app/services/LegacyCacheReconciliation.php';
require $src.'/app/services/RuntimeSetupActions.php';
require $src.'/app/services/RuntimeAdminActions.php';
foreach(['app/config','app/cache','app/modules/search-engine/cache/creators','app/modules/search-engine/cache/suggestions'] as $d)mkdir($root.'/'.$d,0700,true);
$dir=$root.'/app/modules/search-engine/cache/creators';
$connect=static fn()=>new PDO('mysql:host=127.0.0.1;port=3306;dbname=dfreconcile','dfqa','dfqa-disposable-only',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_PERSISTENT=>false,PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$p=$connect();
if($p->query('SELECT DATABASE()')->fetchColumn()!=='dfreconcile'||(int)$p->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')->fetchColumn()!==0)throw new RuntimeException('Fresh database required');
foreach(['api-cache','runtime-authority'] as $name){
 $raw=file_get_contents(dirname(__DIR__).'/migrations/mysql/'.$name.'-candidate-NOT-FOR-DEPLOY.sql');
 foreach(explode(';',preg_replace('/^--.*$/m','',$raw)) as $stmt)if(trim($stmt)!=='')$p->exec($stmt);
}
$p->exec("INSERT INTO df_runtime_authority VALUES(1,1,'mysql',2)");
file_put_contents($root.'/app/config/'.DF_RuntimeAuthority::GUARD,DF_RuntimeAuthority::GUARD_BYTES);
touch($root.'/app/config/portal-writers.pause');touch($root.'/app/cache/portal-writer-barrier.lock');
$n=0;function ck($v,$msg){global $n;if(!$v)throw new RuntimeException($msg);$n++;}
function refused(Closure $f){try{$f();}catch(RuntimeException $e){ck(true,'refused');return;}throw new RuntimeException('Unexpected acceptance');}
$now=time();$old=$now-172800;
$files=[];foreach(['equal','newer','missing','conflict','older','recent'] as $k){
 $at=$k==='recent'?$now-10:$old;$expires=$k==='missing'?$old+10:$now+3600;
 $raw=json_encode(['expires_at'=>$expires,'value'=>1],JSON_THROW_ON_ERROR);
 $f=$dir.'/creators-search-'.hash('sha256',$k).'.json';file_put_contents($f,$raw);touch($f,$at);$files[$f]=$raw;
 if($k==='missing')continue;
 $stored=$at+($k==='newer'?1:($k==='older'?-1:0));
 $sql=json_encode(['expires_at'=>$expires,'value'=>in_array($k,['newer','conflict'],true)?2:1],JSON_THROW_ON_ERROR);
 $q=$p->prepare('INSERT INTO df_api_cache VALUES(?,?,?,?,?,?)');$q->execute(['creators-search',hash('sha256',$k,true),$stored,$expires,$sql,hash('sha256',$sql,true)]);$q->closeCursor();
}
$bad=$dir.'/creators-search-'.hash('sha256','bad').'.json';file_put_contents($bad,'invalid');touch($bad,$old);$files[$bad]='invalid';
$token=$dir.'/creators-token-'.hash('sha256','token').'.json';file_put_contents($token,'SYNTHETIC TOKEN');$files[$token]='SYNTHETIC TOKEN';
$lock=$dir.'/cache.lock';touch($lock);$files[$lock]='';
$unknown=$dir.'/unknown.json';file_put_contents($unknown,'unknown');$files[$unknown]='unknown';
$link=$dir.'/creators-search-'.hash('sha256','link').'.json';symlink(array_key_first($files),$link);
$a=new DF_RuntimeAuthority($root,$connect,static fn()=>false);
$s=new DF_LegacyCacheReconciliation($root,$p,$a);
refused(fn()=>$s->observe());
$auth=static fn(int $id):bool=>$id===1;
$coordinator=new DF_RuntimeImportCoordinator($p,$root,$auth,static fn()=>false,str_repeat('k',32));
$setup=new DF_RuntimeSetupActions($root,$connect,$auth,str_repeat('s',32));
$actor=1;$release=true;
$handler=new DF_RuntimeAdminActions($coordinator,$root,static function()use(&$actor):int{return $actor;},static fn($csrf)=>$csrf==='fixture-csrf',static fn($id,$password)=>$id===1&&$password==='fixture-password',static function()use(&$release):bool{return $release;},$setup);
$post=['phase'=>'preview','operation'=>'inspect-legacy-cache','csrf'=>'fixture-csrf'];
$actor=0;ck($handler->dispatch('POST',$post)['status']==='denied','Unauthenticated refused');$actor=1;
$release=false;ck($handler->dispatch('POST',$post)['status']==='denied','Release capability required');$release=true;
ck($handler->dispatch('GET',$post)['status']==='denied','POST required');
ck($handler->dispatch('POST',array_replace($post,['csrf'=>'invalid']))['status']==='denied','CSRF required');
$observation=$handler->dispatch('POST',$post);
ck($observation['status']==='preview'&&$observation['revision']===2&&$observation['reconciliation']['equal']['files']===1&&$observation['reconciliation']['newer_sql']['files']===1,'Actual Admin adapter observes');
ck(!isset($observation['token'])&&$observation['deletion_authorized']===false,'No execute capability');
ck($handler->dispatch('POST',array_replace($post,['phase'=>'execute','approval'=>str_repeat('a',64),'password'=>'fixture-password']))['status']==='denied','Execute refused');
ck($handler->dispatch('POST',$post+['path'=>'unknown'])['status']==='denied','Unexpected fields refused');
$brokenAuth=new DF_RuntimeAdminActions($coordinator,$root,static fn()=>throw new RuntimeException('SYNTHETIC PRIVATE ERROR'),static fn()=>true,static fn()=>true,static fn()=>true,$setup);
$unconfirmed=$brokenAuth->dispatch('POST',$post);
ck($unconfirmed['status']==='preview-unavailable'&&$unconfirmed['diagnostic']==='authorization_unconfirmed'&&!str_contains(json_encode($unconfirmed),'SYNTHETIC'),'Authentication failure not mislabelled as barrier failure');
DF_PortalWriterBarrier::withExclusive($root,function()use($s,$p,$files,$link){
 $r=$s->observe();$c=$r['counts'];
 ck($r['revision']===2&&$r['deletion_authorized']===false,'Observation only');
 ck($c['equal']['files']===1&&$c['newer_sql']['files']===1,'Identical and newer');
 ck($c['missing_sql']['files']===1&&$r['expired_local']===1,'Absent expired retained');
 ck($c['conflict']['files']===2&&$c['recent']['files']===1,'Conflict and recent');
 ck($c['invalid_local']['files']===2&&$c['protected']['files']===3,'Invalid and protected');
 ck(!str_contains(json_encode($r),'SYNTHETIC')&&!str_contains(json_encode($r),'creators-search-'),'No contents or paths');
 foreach($files as $path=>$raw)ck(file_get_contents($path)===$raw,'Original unchanged');
 ck(is_link($link),'Symlink untouched');
 ck((int)$p->query('SELECT COUNT(*) FROM df_api_cache')->fetchColumn()===5,'SQL rows unchanged');
 $p->exec("UPDATE df_api_cache SET payload_sha256=REPEAT('x',32)");
 refused(fn()=>$s->observe());
 $p->exec("UPDATE df_runtime_authority SET authority='legacy',revision=3");
 refused(fn()=>$s->observe());
});
echo "PASS $n read-only MySQL reconciliation assertions\n";
