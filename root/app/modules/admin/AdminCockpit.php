<?php
declare(strict_types=1);
require_once __DIR__.'/AdminReadiness.php';
require_once __DIR__.'/AdminBlogOverview.php';
require_once __DIR__.'/AdminSeoInventory.php';
require_once __DIR__.'/AdminSystem.php';
/** Local aggregate projection. Never returns credentials, subscribers, tokens or raw exceptions. */
final class DF_AdminCockpit {
    public static function collect(array $m,array $proof,array $config,int $now,PDO $admin,?callable $apiReader=null,?callable $newsletterReader=null): array {
        if (($m['role']??null)!=='administrator'||!DF_AdminAccounts::verified($m,$proof,$config,$now))return [];
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        $out=['at'=>gmdate('Y-m-d H:i:s',$now),'api'=>['state'=>'disabled'],'newsletter'=>['state'=>'disabled'],'system'=>['state'=>'unavailable'],'seo'=>['state'=>'unavailable'],'blog'=>['state'=>'unavailable'],'security'=>['recent'=>DF_AdminAccounts::canManage($m,$proof,$config,$now),'permanent'=>DF_AdminSecurity::permanentReady($config),'until'=>DF_AdminSecurity::permanentReady($config)?null:gmdate('Y-m-d H:i:s',$config['access_until'])]];
        if(DF_AdminApiCacheOperational::allows($m,$proof,$config,$now)){
            try{
                $r=$apiReader?$apiReader():DF_AdminApiCacheOperational::report($m,$proof,$config,$now);
                $b=$r['budget'];$known=($r['metrics_known']??false)===true;$c=$r['catalog'];
                $out['api']=['state'=>'available','day'=>(string)$r['day_utc'],'budget_state'=>(string)$b['state'],'used'=>$b['used_today'],'cap'=>$b['soft_cap'],'daily_cap_disabled'=>$b['daily_cap_disabled']??false,'remaining'=>$b['remaining'],'tps'=>$b['max_tps'],'attempts'=>$known?(int)$c['calls_consumed']:null,'failed'=>$known?(int)$c['calls_failed']:null,'ratio'=>$known?$c['cache_hit_ratio']:null,'economy'=>($r['economy_mode']??false)===true,'balancer'=>($r['load_balancer']['enabled']??false)===true,'markets'=>count($r['marketplaces']),'preflight'=>!empty($r['balancer_preflight']['checks'])?count(array_filter($r['balancer_preflight']['checks'],static fn($v)=>$v===true)).'/'.count($r['balancer_preflight']['checks']):null,'mode'=>(string)$r['mode']];
            }catch(Throwable $e){$out['api']=['state'=>'unavailable'];}
        }
        if(DF_AdminNewsletterOperational::allows($m,$proof,$config,$now)){
            try{
                if($newsletterReader){$n=$newsletterReader();}else{
                    $pdo=DF_Newsletter::connection();if(!DF_AdminNewsletterOperational::ready($pdo))throw new RuntimeException();
                    $n=['total'=>0,'active'=>0,'unsubscribed'=>0];
                    $q=$pdo->query('SELECT status,COUNT(*) AS n FROM df_newsletter_subscribers GROUP BY status');
                    foreach($q->fetchAll(PDO::FETCH_ASSOC) as $row){$count=(int)$row['n'];$n['total']+=$count;if(in_array($row['status'],['active','unsubscribed'],true))$n[$row['status']]+=$count;}
                    $q=$pdo->query('SELECT COUNT(*) FROM df_newsletter_audit');$n['audit']=(int)$q->fetchColumn();
                }
                $out['newsletter']=['state'=>'available','total'=>(int)$n['total'],'active'=>(int)$n['active'],'unsubscribed'=>(int)$n['unsubscribed'],'audit'=>(int)$n['audit']];
            }catch(Throwable $e){$out['newsletter']=['state'=>'unavailable'];}
        }
        if(DF_AdminSystem::allows($m))try{
            $v=$admin->getAttribute(PDO::ATTR_SERVER_VERSION);$db=is_string($v)&&preg_match('/^[0-9]+\.[0-9]+(?:\.[0-9]+)?/D',$v,$match)?$match[0]:'N/D';
            $out['system']=['state'=>'available','php'=>PHP_VERSION,'mysql'=>$db,'php_minimum'=>DF_ConfigRegistry::load('admin')['minimum_php'],'pdo_mysql'=>in_array('mysql',PDO::getAvailableDrivers(),true)];
        }catch(Throwable $e){}
        if(DF_AdminSeoInventory::allows($m))try{$s=DF_AdminSeoInventory::snapshot();$out['seo']=['state'=>'available','urls'=>count($s['rows']),'issues'=>count(array_filter($s['rows'],static fn($r)=>!empty($r['errors']))),'robots'=>($s['robots_ok']??false)===true];}catch(Throwable $e){}
        if(DF_AdminBlogOverview::allows($m))try{$counts=array_count_values(array_column(DF_AdminBlogOverview::rows(),'status'));$out['blog']=['state'=>'available','published'=>$counts['published']??0,'scheduled'=>$counts['scheduled']??0,'unknown'=>$counts['unknown']??0];}catch(Throwable $e){}
        return $out;
    }
}
