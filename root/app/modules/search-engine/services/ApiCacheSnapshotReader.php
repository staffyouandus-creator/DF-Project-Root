<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
require_once __DIR__ . '/ApiBudget.php';

/** Diagnostica esclusivamente locale: nessun client, token, refresh o scrittura. */
class DF_ApiCacheSnapshotReader {
    private const METRICS = ['calls_consumed','calls_succeeded','calls_failed','fallback',
        'cache_direct_hit','cache_coalesced_hit','cache_request_miss','cache_lock_busy',
        'circuit_blocked','budget_blocked','oauth_blocked'];

    private static function counters(array $stats): array {
        $out = [];
        foreach (self::METRICS as $key) $out[$key] = max(0, (int)($stats[$key] ?? 0));
        $hits = $out['cache_direct_hit'] + $out['cache_coalesced_hit'];
        $total = $hits + $out['cache_request_miss'];
        $out['observed_cache_requests'] = $total;
        $out['cache_hit_ratio'] = $total > 0 ? round($hits / $total, 4) : null;
        return $out;
    }

    private static function breakdown(array $stats): array {
        $out=[];foreach(DF_ApiBudget::BLOCK_REASONS as $reason)$out[$reason]=max(0,(int)($stats['budget_reason_'.$reason]??0));
        $out['unclassified']=max(0,(int)($stats['budget_blocked']??0)-array_sum($out));return $out;
    }
    private static function intelligence(array $stats,array $budget,array $aliases): array {
        $ops=[];foreach(['search','get_items','comparison','browse_nodes','variations'] as $op)$ops[$op]=self::breakdown((array)($stats['operations'][$op]??[]));
        $apps=[];foreach(DF_ApiBudget::APPLICATIONS as $name)$apps[$name]=max(0,(int)($stats['applications'][$name]??0));
        $cacheApps=[];foreach(DF_ApiBudget::APPLICATIONS as $name){$row=self::counters((array)($stats['application_cache'][$name]??[]));$cacheApps[$name]=['observed'=>$row['observed_cache_requests'],'hits'=>$row['cache_direct_hit']+$row['cache_coalesced_hit'],'ratio'=>$row['cache_hit_ratio']];}
        $total=max(0,(int)($stats['calls_consumed']??0));$apps['Non attribuita']+=max(0,$total-array_sum($apps));
        $profiles=[];foreach($aliases as $hash=>$name){if(!is_string($name)||!preg_match('/^P[1-9][0-9]*$/D',$name))continue;$profiles[$name]=($profiles[$name]??0)+max(0,(int)($stats['profiles'][$hash]??0));}
        $profiles['Non attribuita / profilo non corrente']=max(0,$total-array_sum($profiles));
        $history=$budget['history']??[];if($budget['state_status']==='current')$history=[$budget['day_utc']=>['used'=>$budget['used_today'],'success'=>max(0,(int)($stats['calls_succeeded']??0)),'failed'=>max(0,(int)($stats['calls_failed']??0))]]+$history;
        return ['blocks'=>self::breakdown($stats),'operations'=>$ops,'applications'=>$apps,'profiles'=>$profiles,'cache_applications'=>$cacheApps,'pacing_waits'=>max(0,(int)($stats['pacing_waits']??0)),'pacing_recovered'=>max(0,(int)($stats['pacing_recovered']??0)),'failure_suppressed'=>max(0,(int)($stats['failure_suppressed']??0)),'no_results'=>max(0,(int)($stats['no_results']??0)),'no_results_cache_hits'=>max(0,(int)($stats['no_results_cache_hits']??0)),'history'=>array_slice($history,0,14,true)];
    }
    private static function circuit(string $path, int $now): array {
        if (is_link($path)) return ['state'=>'unavailable','retry_after'=>null];
        if (!is_file($path)) return ['state'=>'missing','retry_after'=>null];
        $fp = @fopen($path, 'rb');
        if (!$fp) return ['state'=>'unavailable','retry_after'=>null];
        try {
            if (!flock($fp, LOCK_SH | LOCK_NB)) return ['state'=>'unavailable','retry_after'=>null];
            $raw = stream_get_contents($fp, 8193);
            $data = is_string($raw) && strlen($raw)<=8192 ? json_decode($raw,true) : null;
            if (!is_array($data) || !is_int($data['open_until'] ?? null)) return ['state'=>'invalid','retry_after'=>null];
            $remaining = max(0,$data['open_until']-$now);
            $reason = (string)($data['reason'] ?? '');
            return ['state'=>$remaining>0?'open':'expired','retry_after'=>$remaining,
                'reason'=>in_array($reason,['throttled','auth_or_access','server_error','network_error'],true)?$reason:null];
        } finally { @flock($fp,LOCK_UN); @fclose($fp); }
    }

    /** Inventario dei soli snapshot del portale: età dichiarata, non validazione delle offerte. */
    private static function portalSnapshots(string $directory, int $now,bool $bounded=false): array {
        $out=[];
        foreach (['homepage'=>'portal-offers-v4-*','categories'=>'portal-category-v2-*','collections'=>'portal-collection-v3-*'] as $type=>$pattern) {
            $row=['files'=>0,'readable_timestamps'=>0,'invalid_or_unreadable'=>0,'oldest_age_seconds'=>null,'newest_age_seconds'=>null];
            $paths=glob($directory.'/'.$pattern.'.json');
            if($bounded){$row['scan_available']=is_dir($directory)&&is_readable($directory)&&!is_link($directory)&&$paths!==false;$row['truncated']=is_array($paths)&&count($paths)>120;$paths=$row['scan_available']?array_slice($paths,0,120):[];}
            foreach ($paths ?: [] as $path) {
                $row['files']++;
                $raw=is_link($path)?false:@file_get_contents($path,false,null,0,4194305);
                $data=is_string($raw)&&strlen($raw)<=4194304?json_decode($raw,true):null;
                $at=is_array($data)?($data['fetched_at']??null):null;
                if (!is_int($at)||$at<=0||$at>$now) { $row['invalid_or_unreadable']++; continue; }
                $age=$now-$at; $row['readable_timestamps']++;
                $row['oldest_age_seconds']=max($row['oldest_age_seconds']??0,$age);
                $row['newest_age_seconds']=min($row['newest_age_seconds']??$age,$age);
            }
            $out[$type]=$row;
        }
        return $out;
    }

    public static function snapshot(string $stateDirectory, string $portalDirectory, array $provider,bool $bounded=false, array $groupAccounting=[],array $profileAliases=[]): array {
        $cfg=(array)($provider['creators']??[]);
        $budgetCfg=(array)($cfg['budget']??[]);$budgetCfg['load_balancer_accounting']=$groupAccounting;
        $budget=(new DF_ApiBudget($stateDirectory.'/creators-budget.json',$budgetCfg,false))->status($bounded);
        $stats=(array)($budget['stats']??[]);
        $now=time(); $markets=[]; $operations=[];
        foreach (array_keys((array)($cfg['marketplace']??[])) as $market) {
            if (!is_string($market)||!preg_match('/^[A-Z]{2}$/D',$market)) continue;
            $markets[$market]=self::counters((array)($stats['marketplaces'][$market]??[]));
            $markets[$market]['circuit']=self::circuit($stateDirectory.'/creators-circuit-'.strtolower($market).'.json',$now);
        }
        foreach (['search','get_items','comparison','browse_nodes','variations'] as $op) $operations[$op]=self::counters((array)($stats['operations'][$op]??[]));
        $mode=(string)($provider['mode']??'legacy');
        $usable=in_array($budget['state_status'],['current','previous_day'],true);
        if(!$usable)foreach($budget['load_balancer']['groups'] as &$row){$row['used_today']=null;$row['remaining']=null;}unset($row);
        return ['generated_at_utc'=>gmdate('c',$now),'day_utc'=>$budget['day_utc'],
            'mode'=>in_array($mode,['legacy','hybrid','api'],true)?$mode:'legacy',
            'creators_enabled'=>!empty($cfg['enabled']),
            'budget'=>['state'=>$budget['state_status'],'policy'=>'local_safety_cap','amazon_quota_known'=>false,
                'enabled'=>$budget['enabled'],'source'=>$budget['source'],'max_tps'=>$budget['max_tps'],
                'max_tpd'=>$budget['max_tpd'],'soft_cap'=>$budget['soft_cap'],'daily_cap_disabled'=>$budget['daily_cap_disabled']??false,
                'used_today'=>$usable?$budget['used_today']:null,'remaining'=>$usable?$budget['remaining']:null],
            'load_balancer'=>$budget['load_balancer'],
            'catalog'=>self::counters($stats),'marketplaces'=>$markets,'operations'=>$operations,
            'intelligence'=>self::intelligence($stats,$budget,$profileAliases),
            'portal_snapshots'=>self::portalSnapshots($portalDirectory,$now,$bounded),
            'scope'=>'Budget UTC locale condiviso; cache ratio solo decisioni osservate da v3.4.4; esclusi OAuth e cache a monte; nessuna quota Amazon ufficiale.'];
    }
}
