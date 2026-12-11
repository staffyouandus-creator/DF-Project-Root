<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

/** Local routing advice only. No network, automatic credential rotation or quota allocation. */
final class DF_MarketplaceFallbackPlan {
    public static function build(array $provider, array $markets, array $report, callable $credentials): array {
        $cfg=(array)($provider['creators']??[]);
        $budget=(array)($report['budget']??[]);
        $groups=[]; $rows=[];
        $mode=$provider['mode']??'legacy';
        $budgetReady=($budget['enabled']??false)===true && in_array($budget['state']??null,['current','previous_day'],true)
            && (!empty($budget['daily_cap_disabled']) || (is_int($budget['remaining']??null) && $budget['remaining']>0));
        if(!empty($report['load_balancer']['enabled']) && (empty($report['load_balancer']['ready']) || ($report['load_balancer']['cooldown_seconds']??0)>0))$budgetReady=false;
        foreach ((array)($cfg['marketplace']??[]) as $market=>$meta) {
            if (!is_string($market)||!preg_match('/^[A-Z]{2}$/D',$market)||!isset($markets[$market])) continue;
            $cred=$credentials($market);
            $id=$cred['client_id']??null; $secret=$cred['client_secret']??null;
            $valid=is_string($id)&&trim($id)!==''&&is_string($secret)&&trim($secret)!==''&&in_array($cred['credential_version']??null,['3.1','3.2','3.3'],true);
            $group=null;
            if($valid){ // Group identical client IDs even when the version differs. Never output IDs or hashes.
                $key=hash('sha256',trim($id));
                if(!isset($groups[$key]))$groups[$key]='P'.(count($groups)+1);
                $group=$groups[$key];
            }
            $circuit=$report['marketplaces'][$market]['circuit']['state']??'unavailable';
            $reason='candidate';
            if (!in_array($mode,['hybrid','api'],true)||empty($cfg['enabled'])||empty($cfg['features']['search'])) $reason='disabled';
            elseif(in_array($market,(array)($cfg['blocked_marketplaces']??[]),true)||strtolower((string)($cfg['capabilities']['marketplaces'][$market]??'auto'))==='disabled') $reason='blocked';
            elseif(!in_array($market,(array)($cfg['eligible_marketplaces']??[]),true)||!in_array($market,(array)($cfg['approved_marketplaces']??[]),true)) $reason='not_approved';
            elseif(!is_array($meta)||($meta['domain']??'')!=='www.'.($markets[$market]['domain']??'')||trim((string)($markets[$market]['tag']??''))==='') $reason='market_config';
            elseif(!$valid) $reason='credentials_missing';
            elseif(!$budgetReady) $reason='budget_unavailable';
            elseif($circuit==='open') $reason='circuit_open';
            elseif(!in_array($circuit,['missing','expired'],true)) $reason='circuit_unknown';
            $rows[$market]=['profile'=>$group,'reason'=>$reason,'alternatives'=>[]];
        }
        foreach($rows as $market=>&$row){
            // Only suggest distinct markets for an explicit user choice, never an automatic request.
            // If the current profile is unknown, no assertion of separation can be made.
            if($row['reason']!=='circuit_open'||$row['profile']===null)continue;
            if(!in_array($report['marketplaces'][$market]['circuit']['reason']??null,['throttled','server_error','network_error'],true))continue;
            foreach($rows as $other=>$candidate){
                if($other!==$market&&$candidate['reason']==='candidate'&&$candidate['profile']!==$row['profile'])$row['alternatives'][]=$other;
            }
        }unset($row);
        return ['scope'=>'global_local_budget','official_quota_known'=>false,'automatic_routing'=>false,'rows'=>$rows];
    }
}
