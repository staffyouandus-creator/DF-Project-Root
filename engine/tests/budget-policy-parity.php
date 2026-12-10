<?php
/** Included only by the disposable budget CAS test after its base assertions.
 * Compare the pinned file implementation with the generated SQL variant. */
if(!defined('DF_BUDGET_SQL_LAB')||DF_BUDGET_SQL_LAB!==true||PHP_SAPI!=='cli')throw new RuntimeException('Budget laboratory required');
if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
$source=getenv('RUNNER_TEMP').'/df-budget-source-audit';
require $source.'/ApiBudget.php';
require $source.'/ApiBudgetSqlCandidate.php';
$fixturePath=$source.'/parity-state.json';
if(file_exists($fixturePath))throw new RuntimeException('Parity file already exists');
$seed=static function(array $v)use($p,$key,$fixturePath,$encode):void{
    $raw=$encode($v);$time=time();
    $q=$p->prepare('UPDATE df_cache_operational_state SET payload=?,payload_sha256=?,file_mtime=?,copied_at=? WHERE state_key=?');
    $q->execute([$raw,hash('sha256',$raw,true),$time,$time,$key]);$q->closeCursor();
    if(file_put_contents($fixturePath,$raw)!==strlen($raw))throw new RuntimeException('Fixture write failed');
};
$base=['day'=>gmdate('Y-m-d'),'day_count'=>0,'last_at'=>0.0,'updated_at'=>time(),'stats'=>['calls_consumed'=>0,'calls_succeeded'=>0,'calls_failed'=>0,'cache_hit'=>0,'cache_miss'=>0,'fallback'=>0,'operations'=>[],'marketplaces'=>[]]];
$cfg=['max_tps'=>1000000,'max_tpd'=>4,'search_reserve_ratio'=>0.25,'_df_application'=>'Search'];
$profile=DF_ApiBudget::profileKey('synthetic-profile');
$f=new DF_ApiBudget($fixturePath,$cfg,false);
$sql=new DF_ApiBudgetSqlCandidate($b,$cfg);
$seed($base);
$strip=static function(array $state):array{
    unset($state['last_at'],$state['updated_at']);
    foreach($state['group_usage']??[] as $name=>$row)unset($state['group_usage'][$name]['last_at']);
    return $state;
};
$same=static function(string $label)use($strip,$fixturePath,$b,$key):void{
    ck($strip(json_decode(file_get_contents($fixturePath),true,64,JSON_THROW_ON_ERROR))===$strip(json_decode($b->read($key)->payload,true,64,JSON_THROW_ON_ERROR)),$label);
};
for($i=0;$i<3;$i++){
    $x=$f->tryConsume('search','IT',null,$profile);$y=$sql->tryConsume('search','IT',null,$profile);
    ck($x===$y&&$x['ok']===true,'Reservation parity '.$i);
    $f->recordOutcome(true,'search','IT',$i===0);$sql->recordOutcome(true,'search','IT',$i===0);
}
$f->recordCacheDecision('coalesced_hit','search','IT',true);$sql->recordCacheDecision('coalesced_hit','search','IT',true);
$f->recordPacing(true,'comparison','DE');$sql->recordPacing(true,'comparison','DE');
$f->recordBlocked('budget_blocked','comparison','DE','search_budget_reserve');$sql->recordBlocked('budget_blocked','comparison','DE','search_budget_reserve');
$same('Counters, profiles, applications, cache and outcomes parity');
$x=$f->tryConsume('comparison','DE');$y=$sql->tryConsume('comparison','DE');
ck($x===$y&&$x['reason']==='search_budget_reserve','Search reserve parity');
ck($f->tryConsume('search','IT')===$sql->tryConsume('search','IT'),'Final daily slot parity');
$x=$f->tryConsume('search','IT');$y=$sql->tryConsume('search','IT');
ck($x===$y&&$x['reason']==='daily_soft_cap','Daily cap parity');
$same('Refused reservations do not consume quota');
$old=$base;$old['day']=gmdate('Y-m-d',time()-86400);$old['day_count']=2;$old['stats']['calls_succeeded']=1;$old['group_hold_until']=time()+60;
$seed($old);
$x=$f->canAttempt('search','IT');$y=$sql->canAttempt('search','IT');
ck($x===$y&&$x['reason']==='load_balancer_cooldown','UTC rollover preserves provider hold');
$old['group_hold_until']=0;$seed($old);
ck($f->tryConsume('search','IT')===$sql->tryConsume('search','IT'),'UTC rollover permits fresh daily reservation');
$same('Previous day history preserved');
$groupCfg=['max_tps'=>1000000,'max_tpd'=>10,'search_reserve_ratio'=>0,'_df_application'=>'Compare','load_balancer_accounting'=>['enabled'=>true,'valid'=>true,'fingerprint'=>'synthetic','groups'=>['group-a'=>['max_tpd'=>1,'max_tps'=>1000000],'group-b'=>['max_tpd'=>9,'max_tps'=>1000000]]]];
$seed($base);
$gf=new DF_ApiBudget($fixturePath,$groupCfg,false);$gs=new DF_ApiBudgetSqlCandidate($b,$groupCfg);
ck($gf->tryConsume('comparison','DE','group-a')===$gs->tryConsume('comparison','DE','group-a'),'Group reservation parity');
$x=$gf->tryConsume('comparison','DE','group-a');$y=$gs->tryConsume('comparison','DE','group-a');
ck($x===$y&&$x['reason']==='group_daily_soft_cap','Group cap parity');
$gf->holdGroups(60);$gs->holdGroups(60);
ck($gs->canAttempt('comparison','DE','group-b')['reason']==='load_balancer_cooldown','SQL remote 429 hold applies to all groups');
$fst=json_decode(file_get_contents($fixturePath),true);$sst=json_decode($b->read($key)->payload,true);
ck(abs($fst['group_hold_until']-$sst['group_hold_until'])<=1,'Hold expiry parity');
unset($fst['group_hold_until'],$sst['group_hold_until']);ck($strip($fst)===$strip($sst),'Group attribution parity');
$seed($base);
$tp=$base;$tp['last_at']=microtime(true)+1;$seed($tp);
$slow=new DF_ApiBudgetSqlCandidate($b,['max_tps'=>1,'max_tpd'=>10]);
ck($slow->tryConsume('search','IT')['reason']==='tps_soft_cap','SQL pacing refuses early attempt');
ck($b->read($key)->payload===$encode($tp),'TPS refusal does not consume quota');
$p->exec("DELETE FROM df_cache_operational_state WHERE state_key='search:creators-budget.json'");
ck($sql->tryConsume('search','IT')['ok']===false&&$sql->canAttempt('search','IT')['ok']===false,'Missing SQL budget fails closed');
ck($b->read($key)===null,'Missing row is never initialized implicitly');
$q=$p->prepare('INSERT INTO df_cache_operational_state VALUES (?,?,?,?,?,?)');$raw=$encode($base);$q->execute([$key,'budget',$raw,hash('sha256',$raw,true),time(),time()]);$q->closeCursor();
@unlink($fixturePath);
