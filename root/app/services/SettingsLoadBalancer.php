<?php
declare(strict_types=1);
/** Closed, bounded row codec for the existing provider Load Balancer policy.
 * Groups, source associations and ordered routes are independent typed rows;
 * no arbitrary JSON map, credentials or runtime accounting is stored here. */
final class DF_SettingsLoadBalancer {
    private const MARKETS=['IT','DE','FR','ES','UK','NL','PL'];
    private const SCALARS=['enabled','quotas_confirmed','strategy','total_max_tpd'];
    private const MAPS=['groups','source_groups','routes'];
    public static function encode(array $policy):array {
        if(array_diff(array_keys($policy),array_merge(self::SCALARS,self::MAPS)))throw new InvalidArgumentException('Unsupported load balancer field');
        $out=[];
        foreach(self::SCALARS as $k){
            if(!array_key_exists($k,$policy))continue;$v=$policy[$k];
            $ok=match($k){'enabled','quotas_confirmed'=>is_bool($v),'strategy'=>in_array($v,['adaptive','weighted','failover','round_robin'],true),'total_max_tpd'=>is_int($v)&&$v>=0&&$v<=100000};
            if(!$ok)throw new InvalidArgumentException('Invalid load balancer scalar');$out['lb.'.$k]=$v;
        }
        $groups=$policy['groups']??[];$sources=$policy['source_groups']??[];$routes=$policy['routes']??[];
        foreach(self::MAPS as $k)if(array_key_exists($k,$policy)){
            if(!is_array($policy[$k]))throw new InvalidArgumentException('Invalid load balancer collection');
            $out['lb.'.$k.'.count']=count($policy[$k]);
        }
        if(count($groups)>12||count($sources)>7||count($routes)>7)throw new InvalidArgumentException('Load balancer size limit');
        foreach($groups as $name=>$cap){
            if(!is_string($name)||!preg_match('/^[a-z][a-z0-9_-]{0,23}$/D',$name)||!is_array($cap)||count($cap)!==2||!is_int($cap['max_tpd']??null)||$cap['max_tpd']<1||$cap['max_tpd']>100000||(!is_int($cap['max_tps']??null)&&!is_float($cap['max_tps']??null))||!is_finite((float)$cap['max_tps'])||$cap['max_tps']<0.01||$cap['max_tps']>100)throw new InvalidArgumentException('Invalid load balancer group');
            $out['lb.group.'.$name.'.max_tpd']=$cap['max_tpd'];$out['lb.group.'.$name.'.max_tps']=$cap['max_tps'];
        }
        foreach($sources as $market=>$group){
            if(!in_array($market,self::MARKETS,true)||!is_string($group)||!isset($groups[$group]))throw new InvalidArgumentException('Invalid load balancer source');
            $out['lb.source.'.strtolower($market)]=$group;
        }
        foreach($routes as $target=>$list){
            if(!in_array($target,self::MARKETS,true)||!is_array($list)||!$list||array_keys($list)!==range(0,count($list)-1)||count($list)>7||$list[0]!==$target)throw new InvalidArgumentException('Invalid load balancer route');
            $out['lb.route.'.strtolower($target).'.count']=count($list);$seen=[];foreach($list as $i=>$source){if(!is_string($source)||!isset($sources[$source])||isset($seen[$source]))throw new InvalidArgumentException('Invalid load balancer route source');$seen[$source]=true;$out['lb.route.'.strtolower($target).'.'.$i]=$source;}
        }
        if(($policy['total_max_tpd']??0)>array_sum(array_column($groups,'max_tpd')))throw new InvalidArgumentException('Load balancer total exceeds groups');
        if(($policy['enabled']??false)===true&&(($policy['quotas_confirmed']??false)!==true||!$groups||!$sources||!$routes))throw new InvalidArgumentException('Load balancer requires confirmed quota groups');
        ksort($out,SORT_STRING);return $out;
    }
    public static function decode(array $rows):array {
        $policy=[];$markers=[];$routeCounts=[];
        foreach($rows as $k=>$v){
            if(!is_string($k))throw new InvalidArgumentException('Invalid load balancer row');
            if(preg_match('/^lb\.(enabled|quotas_confirmed|strategy|total_max_tpd)$/D',$k,$m))$policy[$m[1]]=$v;
            elseif(preg_match('/^lb\.(groups|source_groups|routes)\.count$/D',$k,$m)){if(!is_int($v)||$v<0||$v>12)throw new InvalidArgumentException('Invalid load balancer count');$markers[$m[1]]=$v;$policy[$m[1]]??=[];}
            elseif(preg_match('/^lb\.group\.([a-z][a-z0-9_-]{0,23})\.(max_tpd|max_tps)$/D',$k,$m))$policy['groups'][$m[1]][$m[2]]=$v;
            elseif(preg_match('/^lb\.source\.([a-z]{2})$/D',$k,$m))$policy['source_groups'][strtoupper($m[1])]=$v;
            elseif(preg_match('/^lb\.route\.([a-z]{2})\.count$/D',$k,$m)){if(!is_int($v)||$v<1||$v>7)throw new InvalidArgumentException('Invalid route count');$routeCounts[strtoupper($m[1])]=$v;}
            elseif(preg_match('/^lb\.route\.([a-z]{2})\.([0-6])$/D',$k,$m))$policy['routes'][strtoupper($m[1])][(int)$m[2]]=$v;
            else throw new InvalidArgumentException('Unknown load balancer row');
        }
        foreach(self::MAPS as $map)if(isset($policy[$map])){if(!isset($markers[$map])||count($policy[$map])!==$markers[$map])throw new InvalidArgumentException('Incomplete load balancer rows');ksort($policy[$map],SORT_STRING);}
        if(count($routeCounts)!==count($policy['routes']??[]))throw new InvalidArgumentException('Incomplete route counts');
        if(isset($policy['routes']))foreach($policy['routes'] as $market=>&$list){if(($routeCounts[$market]??null)!==count($list))throw new InvalidArgumentException('Incomplete route');ksort($list,SORT_NUMERIC);}unset($list);
        $canonical=self::encode($policy);ksort($rows,SORT_STRING);if($canonical!==$rows)throw new InvalidArgumentException('Noncanonical load balancer rows');return $policy;
    }
}
