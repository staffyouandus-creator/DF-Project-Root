<?php
declare(strict_types=1);
require_once __DIR__.'/PortalSnapshotStorage.php';
require_once __DIR__.'/PortalRuntimeState.php';
require_once __DIR__.'/PortalCommercialStateDispatch.php';
/** Route-local recovery metadata, never product payloads, tokens, partner tags or arbitrary query strings.
 * All writers are GET-only and existing page/market locks still govern remote attempts. */
function df_portal_catalog_diag_path(string $kind,string $slug,string $market): ?string {
    if (!in_array($kind,['category','category-main','collection','collection-primary','collection-main','offers','homepage','node'],true)
        || !in_array($market,['IT','UK','DE','FR','ES','NL','PL'],true) || !preg_match('/^[a-z0-9-]{1,70}$/D',$slug)) return null;
    return (defined('DF_ROOT')?DF_ROOT:dirname(__DIR__,2)).'/app/cache/portal-recovery-'.strtolower($market).'-'.$kind.'-'.$slug.'.json';
}
function df_portal_catalog_atomic_json(string $path,array $data): bool {
    $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
    if(!is_string($json))return false;
    $storage=DF_PortalSnapshotStorage::instance();
    if($storage->key($path)!==null)return $storage->write($path,$json,'df-recovery-',time());
    return DF_PortalRuntimeState::atomic($path,$json,'df-recovery-');
}
function df_portal_catalog_reason(array $result): string {
    if(!empty($result['ok'])) return !empty($result['no_results'])?'no_results':(empty($result['items'])?'empty_result':'ok');
    $reason=(string)($result['reason']??'unknown');
    // Reasons are machine codes only, not remote response text.
    return preg_match('/^[a-z][a-z0-9_]{0,63}$/D',$reason)?$reason:'unclassified';
}
function df_portal_catalog_retry_seconds(string $reason,int $retryAfter=0,?int $configuredInterval=null): int {
    $interval=max(60,min(900,$configuredInterval??(int)(df_portal_refresh_settings()['min_market_refresh_interval_seconds']??15)));
    if(in_array($reason,['tps_soft_cap','group_tps_soft_cap','cache_lock_busy','token_lock_unavailable','budget_lock_failed','network_error','budget_denied','load_balancer_unavailable'],true))return max($interval,min(86400,$retryAfter));
    return max(1800,min(86400,$retryAfter));
}
function df_portal_catalog_trace_reset(): void {$GLOBALS['df_portal_catalog_attempts']=[];}
function df_portal_catalog_trace_attempt(array $criteria,array $result): array {
    $checks=[];$market=(string)($criteria['market']??'');$currency=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','NL'=>'EUR','UK'=>'GBP','PL'=>'PLN'][$market]??'';
    foreach((array)($result['items']??[]) as $item){
        if(!is_array($item))continue;
        $price=(array)($item['price']??[]);$at=strtotime((string)($price['retrievedAt']??''));
        $code=(!preg_match('/^[A-Z0-9]{10}$/D',(string)($item['asin']??''))||trim((string)($item['title']??''))==='')?'identity':
            (!df_portal_offers_valid_url((string)($item['url']??''),$market)?'url_market':
            (!df_portal_offers_valid_image((string)($item['image']??''))?'image':
            ($at===false||$at>time()||time()-$at>3300?'freshness':
            (!is_numeric($price['amount']??null)||!is_finite((float)$price['amount'])||(float)$price['amount']<=0||trim((string)($price['display']??''))===''?'price':
            (strtoupper((string)($price['currency']??''))!==$currency?'currency':
            ((int)($item['saving_percent']??0)<(int)($criteria['discount']??0)||(int)($item['saving_percent']??0)>99?'discount':null))))));
        if($code==='price'){
            $amount=$price['amount']??null;
            $code=$amount===null||$amount===''?'price_missing':(!is_numeric($amount)||!is_finite((float)$amount)?'price_invalid':((float)$amount<=0?'price_nonpositive':'price_display_missing'));
        }
        if($code!==null)$checks[$code]=($checks[$code]??0)+1;
    }
    return ['keyword' =>(string)($criteria['q']??''),'node'=>(string)($criteria['browseNodeId']??''),'page'=>(int)($criteria['page']??1),
        'cache_keyword'=>$result['cache_keyword']??null,'cache_discount'=>$result['cache_discount']??null,'reason'=>df_portal_catalog_reason($result),'status'=>(int)($result['status']??0),'retry_after'=>(int)($result['retry_after']??0),
        'cache'=>in_array($result['cache']??'',['hit','hit_after_lock','compatible_hit','miss'],true)?$result['cache']:'N/D',
        'received'=>(int)($result['raw_count']??count((array)($result['items']??[]))), 'normalized'=>count((array)($result['items']??[])), 'checks'=>$checks];
}
function df_portal_catalog_trace(array $criteria,array $result): array {
    $GLOBALS['df_portal_catalog_attempts'][]=df_portal_catalog_trace_attempt($criteria,$result);
    return $result;
}
function df_portal_catalog_last_attempt(): array {return array_slice($GLOBALS['df_portal_catalog_attempts']??[],-6);}
function df_portal_catalog_retry_delay(?DF_PortalCommercialStateDispatch $dispatch=null): int {
    $a=df_portal_catalog_last_attempt();$last=end($a)?:[];
    return df_portal_catalog_retry_seconds($last['reason']??'unknown',(int)($last['retry_after']??0),$dispatch?->scopedRefreshInterval());
}
function df_portal_catalog_record(string $kind,string $slug,string $market,int $accepted,string $storage,?int $next=null,?string $snapshot=null, ?DF_PortalCommercialStateDispatch $dispatch=null): void {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if(!df_portal_refresh_is_requested())return;
    $path=df_portal_catalog_diag_path($kind,$slug,$market);if(!$path)return;
    $attempts=df_portal_catalog_last_attempt();
    if(!$attempts)return;
    $snapshotAt=0;if($snapshot!==null){$entry=DF_PortalSnapshotReader::read($snapshot);$snapshotAt=(int)($entry['fetched_at']??0);}
    $now=time();$dispatch->structured($path)->write(df_portal_catalog_record_payload($kind,$slug,$market,$accepted,$storage,$next,$snapshotAt,$attempts,$now),$now);
}
/** Common record builder; no storage or provider side effects. */
function df_portal_catalog_record_payload(string $kind,string $slug,string $market,int $accepted,string $storage,?int $next,int $snapshotAt,array $attempts,int $now): array {
    // Count rejected results conservatively: aggregate across queries, which may contain duplicates.
    $received=array_sum(array_column($attempts,'received'));$normalized=array_sum(array_column($attempts,'normalized'));
    return ['schema'=>1,'kind'=>$kind,'slug'=>$slug,'market'=>$market,'at'=>$now,'attempts'=>$attempts,'received'=>$received,'normalized'=>$normalized,'accepted'=>$accepted,
        'discarded_or_duplicate'=>max(0,$received-$accepted),'storage'=>$storage,'snapshot_at'=>$snapshotAt,'next'=>$next];
}
/** Probe the *exact* Search payload (native configured resources, page, filters,
 * sort and tag). Also probe portal payload. No scanning unrelated cache entries.
 * Only case variants of the same curated keyword are considered. */
function df_portal_catalog_cached_search(array $criteria,bool $collection=false): ?array {
    $market=(string)($criteria['market']??'');if(!df_portal_offers_api_enabled($market))return null;
    require_once dirname(__DIR__).'/modules/search-engine/providers/CreatorsApiProvider.php';
    $native=(array)(DF_ConfigRegistry::load('providers')['creators']??[]);
    $portal=df_portal_creator_options($collection);
    $configs=[$portal];if(empty($criteria['_df_require_full_resources']))$configs[]=array_replace($portal,['search'=>$native['search']??[]]);
    $markets=df_affiliate_market_catalog('search');
    static $providers=[],$memo=[];
    $memoKey=hash('sha256',json_encode([$criteria,$collection]));
    if(array_key_exists($memoKey,$memo))return $memo[$memoKey];
    return $memo[$memoKey]=df_portal_catalog_cache_probe($criteria,$configs,static function(array $cfg,int $i)use($collection,$markets,&$providers):callable{
        $key=($collection?'collection':'other').'-'.$i;
        if(!isset($providers[$key])){$cfg['_df_cache_read_only']=true;$providers[$key]=new DF_CreatorsApiProvider($cfg,$markets);}
        return $providers[$key]->cachedSearch(...);
    });
}
/** Shared exact cache probe; the factory exposes only a cache reader. */
function df_portal_catalog_cache_probe(array $criteria,array $configs,callable $reader): ?array {
    $market=(string)($criteria['market']??'');
    // The Search UI defaults to 20%. A narrower cached search is a safe
    // candidate subset for an unconstrained thematic query; never the reverse.
    $discounts=[(int)($criteria['discount']??0)];
    if($discounts[0]===0 && empty($criteria['browseNodeId']))$discounts[]=20;
    foreach($discounts as $probeDiscount)foreach($configs as $i=>$cfg){
        $directory=(string)($cfg['_test_cache_directory']??dirname(__DIR__).'/modules/search-engine/cache/creators');
        if(!is_dir($directory))continue;
        $provider=$reader($cfg,$i);
        $variants=[(string)$criteria['q']];$lower=function_exists('mb_strtolower')?mb_strtolower($variants[0],'UTF-8'):strtolower($variants[0]);
        if($lower!==$variants[0])$variants[]=$lower;
        foreach($variants as $q){$probe=$criteria;$probe['q']=$q;$probe['discount']=$probeDiscount;
            $result=$provider($probe);
            if(!empty($result['items'])){
                $currency=['IT'=>'EUR','DE'=>'EUR','FR'=>'EUR','ES'=>'EUR','NL'=>'EUR','UK'=>'GBP','PL'=>'PLN'][$market]??'';
                foreach($result['items'] as $item){
                    $price=(array)($item['price']??[]);$at=strtotime((string)($price['retrievedAt']??''));
                    if(preg_match('/^[A-Z0-9]{10}$/D',(string)($item['asin']??'')) && trim((string)($item['title']??''))!==''
                        && df_portal_offers_valid_image((string)($item['image']??'')) && df_portal_offers_valid_url((string)($item['url']??''),$market)
                        && $at!==false && $at<=time() && time()-$at<=3300 && is_numeric($price['amount']??null) && is_finite((float)$price['amount']) && (float)$price['amount']>0
                        && strtoupper((string)($price['currency']??''))===$currency && trim((string)($price['display']??''))!==''
                        && (int)($item['saving_percent']??0)>=(int)($criteria['discount']??0) && (int)($item['saving_percent']??0)<=99)
                        return $result+['cache_keyword'=>$q,'cache_discount'=>$probeDiscount];
                }
            }
        }
    }
    return null;
}
function df_portal_catalog_search(DF_CreatorsApiProvider $provider,array $criteria,bool $collection=false): array {
    $cached=df_portal_catalog_cached_search($criteria,$collection);
    return df_portal_catalog_trace($criteria,$cached??$provider->search($criteria));
}
/** Latest gate decision is kept separately from last actual provider attempt. */
function df_portal_catalog_gate(string $kind,string $slug,string $market,string $reason,?int $next=null, ?DF_PortalCommercialStateDispatch $dispatch=null): void {
    $dispatch??=DF_PortalCommercialStateDispatch::commercial();
    $dispatch->assertCommercialReady();
    if(!df_portal_refresh_is_requested())return;
    $path=df_portal_catalog_diag_path($kind,$slug,$market);if(!$path)return;$path.='.gate';
    $state=$dispatch->structured($path);$old=$state->read();$now=time();
    if(DF_PortalStructuredState::gateDuplicate($old,$reason,$next,$now))return;
    $state->write(['schema'=>1,'kind'=>$kind,'slug'=>$slug,'market'=>$market,'at'=>$now,'reason'=>$reason,'next'=>$next],$now);
}
/** Demand-only fairness under the existing market lock. Reserve at most a
 * small window for a recently blocked route; do not fetch on its behalf. */
function df_portal_catalog_fair_turn(array $state,string $route,int $last,int $now,int $interval): array {
    $waiting=[];$ttl=max(120,2*$interval+10);
    foreach((array)($state['waiting']??[]) as $key=>$v){
        if(!is_string($key)||!preg_match('/^[a-z0-9:-]{1,100}$/D',$key)||!is_int($v)||$v>$now||$now-$v>$ttl)continue;
        $waiting[$key]=$v;
    }
    $admitted=(string)($state['last_route']??'');$waitUntil=$last+$interval;
    $reason=null;$next=null;
    if($last>0&&$last<=$now&&$now<$waitUntil){$reason='market_interval';$next=$waitUntil;}
    elseif($interval>0 && $last>0&&$last<=$now&&$admitted===$route && $now<$waitUntil+min(10,$interval)){
        $others=array_diff_key($waiting,[$route=>true]);
        if($others){$reason='market_fair_turn';$next=$waitUntil+min(10,$interval);}
    }
    if($reason!==null){$waiting[$route]=$waiting[$route]??$now;asort($waiting,SORT_NUMERIC);$waiting=array_slice($waiting,0,96,true);}
    else{unset($waiting[$route]);$admitted=$route;}
    return ['reason'=>$reason,'next'=>$next,'state'=>['last_route'=>$admitted,'waiting'=>$waiting]];
}
/** Report bounded, most recent route/stage records; admin is read-only. */
function df_portal_catalog_diagnostics(): array {
    $base=(defined('DF_ROOT')?DF_ROOT:dirname(__DIR__,2)).'/app/cache/portal-recovery-';$out=[];
    foreach(array_merge(glob($base.'*.json')?:[],glob($base.'*.json.gate')?:[]) as $path){
        if(count($out)>=1500)break;
        $entry=DF_PortalRuntimeState::structuredFile($path);if(!is_array($entry)||($entry['schema']??null)!==1)continue;
        $key=df_portal_catalog_diag_path((string)($entry['kind']??''),(string)($entry['slug']??''),(string)($entry['market']??''));if(!$key)continue;
        $key=basename($key);$file=basename($path);
        if($file===$key){$out[$key]=$entry+($out[$key]??[]);}
        elseif($file===$key.'.gate'){
            $out[$key]=($out[$key]??array_intersect_key($entry,array_flip(['schema','kind','slug','market'])))+['gate'=>$entry];
        }
    }
    $out=array_values($out);usort($out,static fn($a,$b)=>max((int)($b['at']??0),(int)($b['gate']['at']??0))<=>max((int)($a['at']??0),(int)($a['gate']['at']??0)));return $out;
}
