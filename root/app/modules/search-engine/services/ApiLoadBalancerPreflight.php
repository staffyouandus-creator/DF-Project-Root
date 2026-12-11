<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
require_once __DIR__.'/ApiLoadBalancer.php';
require_once __DIR__.'/ApiBudget.php';

/** Local, read-only preview. Never changes policy, attests quotas or selects credentials for traffic. */
final class DF_ApiLoadBalancerPreflight {
    public static function inspect(array $provider, array $active, array $fallbackRows, string $statePath, callable $loader): array {
        $cfg=(array)($provider['creators']??[]);
        $policy=(array)($cfg['load_balancer']??[]);
        $base=(array)($cfg['budget']??[]);
        $original=new DF_ApiBudget($statePath,$base,false);
        $originalStatus=$original->status(true);
        // In-memory structural preview only: never persist this hypothetical opt-in.
        $preview=$cfg;
        $preview['load_balancer']=$policy;
        $preview['load_balancer']['enabled']=true;
        $preview['load_balancer']['quotas_confirmed']=true;
        $plan=new DF_ApiLoadBalancer($preview,$loader);
        $status=$plan->valid()?(new DF_ApiBudget($statePath,$plan->budgetConfig($base),false))->status(true):null;
        $active=array_values(array_unique(array_filter($active,static fn($m)=>is_string($m)&&preg_match('/^[A-Z]{2}$/D',$m))));
        $rows=[];$missing=[];$profiles=[];$capacity=true;
        foreach($active as $market){
            $fallback=$fallbackRows[$market]??[];
            $alias=$fallback['profile']??null;
            if(!is_string($alias)||!preg_match('/^P[1-9][0-9]*$/D',$alias))$alias=null;
            if($alias!==null)$profiles[$alias]=true;
            $candidates=$plan->candidates($market);
            if(!$candidates)$missing[]=$market;
            if(!array_filter($candidates,static fn($c)=>($status['load_balancer']['groups'][$c['group']]['remaining']??0)>0))$capacity=false;
            $rows[$market]=['profile'=>$alias,'local_status'=>$fallback['reason']??'market_config',
                'routes'=>array_map(static fn($c)=>['source'=>$c['source'],'group'=>$c['group']],$candidates)];
        }
        $confirmed=($policy['quotas_confirmed']??false)===true;
        $checks=[
            'provider'=>in_array($provider['mode']??null,['hybrid','api'],true)&&($cfg['enabled']??false)===true,
            'structure'=>$plan->valid(),
            'coverage'=>count($active)>0&&!$missing,
            'local_markets'=>count($active)>0&&!array_filter($rows,static fn($r)=>$r['profile']===null||$r['local_status']!=='candidate'),
            'attestation'=>$confirmed,
            'budget'=>$originalStatus['configured']&&$status!==null&&$status['configured']&&$status['remaining']>0,
            'no_increase'=>$status!==null&&$status['max_tpd']<=$originalStatus['max_tpd']&&$status['max_tps']<=$originalStatus['max_tps'],
            'accounting'=>$status!==null&&in_array($status['state_status'],['current','previous_day'],true)&&$status['load_balancer']['ready'],
            'group_capacity'=>count($active)>0&&$capacity,
            'no_hold'=>$status!==null&&$status['load_balancer']['cooldown_seconds']===0,
        ];
        // Missing/invalid/unavailable state is never evidence of an unused budget.
        // A configured preview does not authorize online operations or prove quota independence.
        return ['enabled'=>($policy['enabled']??false)===true,'checks'=>$checks,
            'local_checks_passed'=>!in_array(false,$checks,true),'rows'=>$rows,'missing_routes'=>$missing,
            'profile_count'=>count($profiles),'state'=>$status['state_status']??$originalStatus['state_status'],
            'used'=>in_array($originalStatus['state_status'],['current','previous_day'],true)?$originalStatus['used_today']:null,
            'original_tpd'=>$originalStatus['max_tpd'],'original_tps'=>$originalStatus['max_tps'],
            'preview_tpd'=>$status['max_tpd']??null,'preview_tps'=>$status['max_tps']??null,
            'groups'=>$status['load_balancer']['groups']??[],
            'next_utc'=>gmdate('Y-m-d',time()+86400).' 00:00 UTC'];
    }
}
