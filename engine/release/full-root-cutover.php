<?php
declare(strict_types=1);
/** Full ROOT installed-consumer rehearsal. Synthetic CI only. No live credentials. */
if(PHP_SAPI!=='cli'||getenv('GITHUB_ACTIONS')!=='true'||getenv('DF_FULL_ROOT_DISPOSABLE')!=='YES')throw new RuntimeException('Disposable CI only');
$root=realpath($argv[1]??'');$temp=realpath(getenv('RUNNER_TEMP')?:'');$phase=$argv[2]??'';
if(!$root||!$temp||!str_starts_with($root,$temp.'/')||basename($root)!=='df-runtime-wiring-candidate')throw new RuntimeException('Invalid fixture ROOT');
define('DF_ROOT',$root);define('DF_INTERNAL',true);
$svc=$root.'/app/services';$search=$root.'/app/modules/search-engine';$state=$search.'/runtime/state';$creators=$search.'/cache/creators';$suggestions=$search.'/cache/suggestions';$portal=$root.'/app/cache';$cfg=$root.'/app/config';
require_once $cfg.'/Config.php';
require_once $svc.'/PortalRuntimeState.php';
require_once $svc.'/RuntimeAdminActions.php';
require_once $svc.'/RuntimeSetupActions.php';
require_once $svc.'/RuntimeSqlAccess.php';
require_once $svc.'/DiscoveryPersistence.php';
require_once $svc.'/CreatorsTokenAuthority.php';
require_once $svc.'/PortalRuntimeDiagnostics.php';
foreach(['ApiBudget','RequestRateLimiter','CircuitBreaker','FileCache','EcbFxRateService','BrowseNodeRegistry','MarketplaceCapabilityRegistry','PublicComparatorSources'] as $name)require_once $search.'/services/'.$name.'.php';
$connect=static fn()=>DF_PortalRuntimeConnection::open();
$p=$connect();
if($p->query('SELECT DATABASE()')->fetchColumn()!=='my_dealfinder'||$p->query('SELECT CURRENT_USER()')->fetchColumn()!=='dfqa@%')throw new RuntimeException('Unexpected fixture connection');
$n=0;function ck(bool $b,string $label):void{global $n;if(!$b)throw new RuntimeException($label);$n++;}
function put(string $path,array $value,int $at):string{$raw=json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);if(file_put_contents($path,$raw)!==strlen($raw)||!touch($path,$at))throw new RuntimeException('Fixture creation failed');return $raw;}
function hashOrAbsent(string $path):?string{return is_file($path)?hash_file('sha256',$path):null;}
$now=time();$key='full-root-client';$hash=hash('sha256',$key);$budgetPath=$state.'/creators-budget.json';$diagPath=$portal.'/portal-runtime-diagnostics.json';$ratePath=$state.'/endpoint-rate-limit.json';$circuitPath=$state.'/creators-circuit-it.json';$nodePath=$state.'/creators-browse-nodes.json';$capPath=$state.'/creators-capabilities.json';$fxPath=$state.'/ecb-eur-rates.json';$tokenPath=$creators.'/creators-token-'.hash('sha256','full-root-token').'.json';$cachePath=$creators.'/creators-search-'.hash('sha256','initial-query').'.json';$newCachePath=$creators.'/creators-search-'.hash('sha256','new-query').'.json';$pause=$cfg.'/portal-writers.pause';
$authorize=static fn(int $actor):bool=>$actor===1;
$gate=static fn():bool=>true;
$authority=new DF_RuntimeAuthority($root,$connect,static fn()=>false);
$token=new DF_CreatorsTokenAuthority($root,$connect,static fn()=>DF_PortalWriterAdmission::allowed(),static fn()=>DF_CreatorsTokenAuthority::bootstrapMaster());
$discovery=new DF_DiscoveryPersistence($root,$connect,static fn()=>DF_PortalWriterAdmission::allowed());
$coordinator=new DF_RuntimeImportCoordinator($p,$root,$authorize,static fn()=>$authority->observe()['mode']==='legacy',str_repeat('k',32));
// The deployed adapter is exercised with synthetic CLI callbacks, not with a
// bypass of the live HTTP release gate or an assertion of real session/MFA QA.
$setup=new DF_RuntimeSetupActions($root,$connect,$authorize,str_repeat('s',32));
$admin=new DF_RuntimeAdminActions($coordinator,$root,static fn()=>1,static fn($s)=>$s==='fixture-csrf',static fn($actor,$password)=>$actor===1&&$password==='fixture-password',$gate,$setup);
$transition=static function(string $op)use($admin):array{
    $post=['phase'=>'preview','operation'=>$op,'csrf'=>'fixture-csrf'];
    $preview=$admin->dispatch('POST',$post);
    ck($preview['status']==='preview'&&preg_match('/^[a-f0-9]{64}$/D',$preview['token']??'')===1,'Actual Admin preview: '.$op);
    $execute=['phase'=>'execute','operation'=>$op,'csrf'=>'fixture-csrf','approval'=>$preview['token'],'password'=>'bad-password'];
    ck($admin->dispatch('POST',$execute)['status']==='denied','Actual Admin password gate: '.$op);
    $execute['password']='fixture-password';
    $done=$admin->dispatch('POST',$execute);
    ck(!in_array($done['status']??'',['denied','outcome-unconfirmed','preview-unavailable',''],true),'Actual Admin execute: '.$op);
    return $done;
};
if($phase==='activate'){
    ck($authority->observe()['mode']==='legacy'&&$token->observe()==='legacy'&&$discovery->observe()==='legacy','No implicit provision');
    foreach([$state,$creators,$suggestions,$portal] as $dir)if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Fixture dir');
    $b=put($budgetPath,['day'=>gmdate('Y-m-d',$now),'day_count'=>3,'last_at'=>0,'updated_at'=>$now,'stats'=>['calls_consumed'=>3]],$now-1);
    $d=put($diagPath,['schema'=>1,'since'=>$now-10,'updated'=>$now,'events'=>['guard_acquired'=>['count'=>3,'at'=>$now]]],$now-1);
    put($ratePath,[$hash=>['window_start'=>$now-10,'count'=>3]],$now-1);
    put($circuitPath,['reason'=>'throttled','open_until'=>$now+3600,'updated_at'=>$now-1],$now-1);
    put($cachePath,['expires_at'=>$now+3600,'value'=>['items'=>['synthetic']]],$now-1);
    put($fxPath,['date'=>gmdate('Y-m-d',$now),'fetched_at'=>$now-1,'rates'=>['EUR'=>1,'GBP'=>0.85,'USD'=>1.1,'CAD'=>1.5,'JPY'=>160,'CHF'=>0.9,'NOK'=>11,'SEK'=>11,'PLN'=>4.3,'DKK'=>7.4]],$now-1);
    put($nodePath,['version'=>1,'markets'=>['IT'=>['123'=>['id'=>'123','display_name'=>'Synthetic original node','context_free_name'=>'','is_root'=>true,'state'=>'verified','source'=>'get_browse_nodes','checked_at'=>$now-1,'expires_at'=>$now+3600]]],'updated_at'=>$now],$now-1);
    if(file_put_contents($tokenPath,'SYNTHETIC INVALID OLD TOKEN')===false)throw new RuntimeException('Fixture token');
    ck(!file_exists($capPath),'Capabilities intentionally absent');
    $q=$p->prepare('INSERT INTO df_cache_operational_state(state_key,kind,payload,payload_sha256,file_mtime,copied_at) VALUES(?,?,?,?,?,?)');
    foreach([['search:creators-budget.json','budget',$b],['portal-runtime-diagnostics.json','diagnostics',$d]] as [$k,$kind,$raw])$q->execute([$k,$kind,$raw,hash('sha256',$raw,true),$now-1,$now]);$q->closeCursor();
    touch($portal.'/portal-writer-barrier.lock');touch($pause);
    $pre=$admin->dispatch('POST',['phase'=>'preview','operation'=>'preflight-runtime','csrf'=>'fixture-csrf']);
    ck($pre['status']==='preview'&&!isset($pre['token'])&&$pre['counts']['browse_nodes']===1&&$pre['counts']['tokens_excluded']===1&&$pre['counts']['rate_scope']===6,'Actual read-only setup preflight');
    ck($admin->dispatch('POST',['phase'=>'execute','operation'=>'preflight-runtime','csrf'=>'fixture-csrf','password'=>'fixture-password','approval'=>str_repeat('a',64)])['status']==='outcome-unconfirmed','Preflight cannot execute a mutation');
    // Only the fresh isolated DB, under the exclusive existing barrier.
    DF_PortalWriterBarrier::withExclusive($root,function()use($p,$cfg,$root){
        foreach(['runtime-protection-candidate-NOT-FOR-DEPLOY.sql','api-cache-candidate-NOT-FOR-DEPLOY.sql','runtime-authority-candidate-NOT-FOR-DEPLOY.sql','creators-token-cache-candidate-NOT-FOR-DEPLOY.sql','creators-token-authority-candidate-NOT-FOR-DEPLOY.sql','discovery-registry-candidate-NOT-FOR-DEPLOY.sql','public-comparator-candidate-NOT-FOR-DEPLOY.sql'] as $name){
            $raw=file_get_contents(dirname(__DIR__).'/migrations/mysql/'.$name);if(!is_string($raw))throw new RuntimeException('Fixture DDL missing');
            foreach(explode(';',preg_replace('/^--.*$/m','',$raw)) as $stmt)if(trim($stmt)!=='')$p->exec($stmt);
        }
        $p->exec("INSERT INTO df_runtime_authority VALUES(1,1,'legacy',1)");
        foreach([DF_RuntimeAuthority::GUARD=>DF_RuntimeAuthority::GUARD_BYTES,DF_CreatorsTokenAuthority::GUARD=>DF_CreatorsTokenAuthority::GUARD_BYTES,DF_DiscoveryPersistence::GUARD=>DF_DiscoveryPersistence::GUARD_BYTES] as $name=>$raw){
            $path=$cfg.'/'.$name;if(file_exists($path)||file_put_contents($path,$raw)!==strlen($raw))throw new RuntimeException('Fixture sentinel');chmod($path,0600);
        }
    });
    ck($transition('stage-activate')['mode']==='mysql','Runtime import/activation');
    ck($transition('activate-tokens')['mode']==='mysql','Actual Admin token activation');
    ck($token->observe()==='mysql'&&(int)$p->query('SELECT COUNT(*) FROM df_creators_token_cache')->fetchColumn()===0,'Token activated with zero imported plaintext');
    $plan=$admin->dispatch('POST',['phase'=>'preview','operation'=>'activate-discovery','csrf'=>'fixture-csrf']);
    ck($plan['status']==='preview'&&$plan['counts']['browse_nodes']===1&&$plan['counts']['capabilities']===0,'Actual discovery source preview');
    ck($transition('activate-discovery')['mode']==='mysql','Actual Admin discovery activation');
    unlink($pause);
}elseif($phase==='mysql-consumers'||$phase==='legacy-consumers'||$phase==='reactivated'){
    $isSql=$phase!=='legacy-consumers';ck($authority->observe()['mode']===($isSql?'mysql':'legacy'),'Expected actual authority');
    ck(DF_PortalWriterAdmission::admitCli($root),'Real shared writer admission');
    $budget=new DF_ApiBudget($budgetPath,['enabled'=>true,'max_tps'=>100,'max_tpd'=>500,'daily_safety_margin'=>1.0]);
    $rate=new DF_RequestRateLimiter($ratePath,5,3600);
    $circuit=new DF_CircuitBreaker($circuitPath);
    $cache=new DF_FileCache($creators);
    $auto=new DF_FileCache($suggestions);
    $nodes=new DF_BrowseNodeRegistry($nodePath);
    $caps=new DF_MarketplaceCapabilityRegistry($capPath);
    $fx=new DF_EcbFxRateService($fxPath,static fn()=>throw new RuntimeException('Network forbidden'));
    $managed=[$budgetPath,$diagPath,$ratePath,$circuitPath,$cachePath,$newCachePath,$nodePath,$capPath,$fxPath,$tokenPath];
    $before=array_map('hashOrAbsent',$managed);
    ck($fx->rates()['rates']['GBP']===0.85,'Actual FX cache consumer');
    ck($cache->get('creators-search','initial-query')===['items'=>['synthetic']],'Actual imported cache consumer');
    if($phase==='mysql-consumers'){
        if(getenv('DF_V3716_LOCK_QA')==='YES')require __DIR__.'/test-v3716-lock-pool.php';
        ck($budget->status()['used_today']===3,'Imported quota');ck($budget->tryConsume('search','IT')['ok']===true,'Real ApiBudget consumes through SQL');$budget->recordOutcome(true,'search','IT');ck($budget->status()['used_today']===4,'Quota persisted');
        ck($rate->check($key)['remaining']===1,'Real rate consumes imported bucket');
        ck($circuit->status()['open']===true,'Imported cooldown');$circuit->clear();ck($circuit->status()['open']===false,'Real circuit clear');
        ck($cache->set('creators-search','new-query',['items'=>['new synthetic']],3600),'Real ordinary cache write');ck($auto->set('autocomplete','full-root',['synthetic suggestion'],3600),'Real autocomplete write');
        ck($cache->get('creators-token','full-root-token')===null,'No plaintext token fallback');ck($cache->set('creators-token','full-root-token',['token'=>'SYNTHETIC_FRESH_TOKEN'],3600),'Real encrypted token write');
        ck($cache->get('creators-token','full-root-token')===['token'=>'SYNTHETIC_FRESH_TOKEN'],'Encrypted token readback');
        ck($nodes->get('IT','123')['state']==='verified','Imported node');
        $nodes->recordVerified('IT',[['id'=>'124','display_name'=>'Synthetic new node','is_root'=>false]]);ck($nodes->get('IT','124')['state']==='verified','Real registry write');
        $caps->recordFailure('IT',['status'=>400,'amazon_reason'=>'InvalidPartnerTag']);ck($caps->decision('IT')['ok']===false,'Real capability cooldown');
        ck(DF_PortalRuntimeDiagnostics::persist($portal,['guard_acquired'=>['count'=>1,'at'=>time()]]),'Real diagnostic write');
        ck(DF_PortalRuntimeDiagnostics::read($portal)['data']['events']['guard_acquired']['count']===4,'Real diagnostic readback');
        $repository=DF_DiscoveryPersistence::forPath('public_comparator',$state.'/public-comparators')->comparator();
        // Match the request-local comparator clock to the cache write time.
        // Future-dated responses must continue to be rejected by the product.
        $cmpNow=time();
        $repository->store('page:komparzon:B000000001',['offers'=>['IT'=>['amount'=>12.5,'currency'=>'EUR','time'=>$cmpNow,'timestampBasis'=>'source_observed']]],$cmpNow);
        $cmp=new DF_PublicComparatorSources(['enabled'=>true,'sources'=>['komparzon'=>true]],['IT'=>true],static fn()=>throw new RuntimeException('Network forbidden'),null,$cmpNow);
        $output=['ok'=>true,'countries'=>[['market'=>'IT','items'=>['B000000001'=>['title'=>'Synthetic','amountEur'=>null]]]]];
        ck($cmp->enrich($output,['B000000001'])['countries'][0]['items']['B000000001']['amountEur']===12.5,'Real comparator consumes SQL cache without network');
        ck(array_map('hashOrAbsent',$managed)===$before,'No legacy managed file changes under SQL authority');
        ck((int)$p->query("SELECT COUNT(*) FROM df_creators_token_cache")->fetchColumn()===1,'Token SQL row only');
        ck((int)$p->query("SELECT COUNT(*) FROM df_creators_token_cache WHERE LOCATE('SYNTHETIC_FRESH_TOKEN',ciphertext)>0")->fetchColumn()===0,'No plaintext token in ciphertext');
    }else{
        ck($budget->status()['used_today']===4,'Latest quota retained after transition');
        ck($cache->get('creators-search','new-query')===['items'=>['new synthetic']],'Latest ordinary cache retained');
        ck($auto->get('autocomplete','full-root')===['synthetic suggestion'],'Latest autocomplete retained');
        ck($circuit->status()['open']===false,'Closed circuit retained');
        ck($cache->get('creators-token','full-root-token')===['token'=>'SYNTHETIC_FRESH_TOKEN'],'Token authority independent');
        ck($nodes->get('IT','124')['state']==='verified'&&$caps->decision('IT')['ok']===false,'Discovery remains SQL after runtime rollback');
        ck(DF_PortalRuntimeDiagnostics::read($portal)['data']['events']['guard_acquired']['count']===4,'Diagnostic retained');
    }
}elseif($phase==='rollback'){
    ck($authority->observe()['mode']==='mysql','Rollback source authority');touch($pause);
    $purge=$transition('purge-legacy-tokens');
    ck($purge['removed']===1&&$purge['provider_revocation']===false&&!file_exists($tokenPath),'Actual Admin old plaintext token invalidation');
    ck(($transition('publish-rollback')['status']??'')==='published','Actual Admin inverse publication');
    ck($authority->observe()['mode']==='mysql','Publication alone does not switch authority');
    ck(($transition('rollback')['mode']??'')==='legacy','Actual Admin runtime rollback');
    ck($token->observe()==='mysql'&&$discovery->observe()==='mysql','Independent authorities preserved');
    unlink($pause);
}elseif($phase==='reactivate'){
    touch($pause);ck(($transition('reconcile-reactivate')['mode']??'')==='mysql','Actual Admin reactivation');unlink($pause);
}else throw new RuntimeException('Unknown test phase');
echo json_encode(['phase'=>$phase,'assertions'=>$n,'passed'=>true],JSON_THROW_ON_ERROR)."\n";
