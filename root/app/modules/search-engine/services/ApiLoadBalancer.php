<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
/** Explicitly attested quota groups; local ceilings only. Never changes target market or retries Amazon errors. */
final class DF_ApiLoadBalancer {
    private array $policy;
    private array $credentials=[];
    private array $groups=[];
    private array $routes=[];
    private bool $valid=false;
    private string $fingerprint='';
    public function __construct(array $config, callable $loader) {
        $this->policy=(array)($config['load_balancer']??[]);
        if (!$this->enabled()) return;
        if (($this->policy['quotas_confirmed']??false)!==true || !in_array($this->policy['strategy']??'', ['adaptive','weighted','failover','round_robin'],true)) return;
        $groups=$this->policy['groups']??null; $map=$this->policy['source_groups']??null; $routes=$this->policy['routes']??null;
        if (!is_array($groups)||!$groups||count($groups)>12||!is_array($map)||!$map||!is_array($routes)||!$routes) return;
        foreach($groups as $name=>$cap){
            if(!is_string($name)||!preg_match('/^[a-z][a-z0-9_-]{0,23}$/D',$name)||!is_array($cap)||!is_int($cap['max_tpd']??null)||$cap['max_tpd']<1||$cap['max_tpd']>100000||!is_numeric($cap['max_tps']??null)||!is_finite((float)$cap['max_tps'])||(float)$cap['max_tps']<0.01||(float)$cap['max_tps']>100)return;
            $this->groups[$name]=['max_tpd'=>$cap['max_tpd'],'max_tps'=>(float)$cap['max_tps']];
        }
        $total=$this->policy['total_max_tpd']??0;if(!is_int($total)||$total<0||$total>100000||$total>array_sum(array_column($this->groups,'max_tpd')))return;
        $approved=(array)($config['approved_marketplaces']??[]); $eligible=(array)($config['eligible_marketplaces']??[]); $blocked=(array)($config['blocked_marketplaces']??[]);
        $allowed=static fn($m)=>is_string($m)&&preg_match('/^[A-Z]{2}$/D',$m)&&in_array($m,$approved,true)&&in_array($m,$eligible,true)&&!in_array($m,$blocked,true)&&strtolower((string)($config['capabilities']['marketplaces'][$m]??'auto'))!=='disabled';
        $ids=[];$identity=[];
        foreach($map as $source=>$group){
            if(!$allowed($source)||!is_string($group)||!isset($this->groups[$group]))return;
            $cred=$loader($source);if(!is_array($cred)||!is_string($cred['client_id']??null)||trim($cred['client_id'])===''||!is_string($cred['client_secret']??null)||trim($cred['client_secret'])===''||!in_array($cred['credential_version']??null,['3.1','3.2','3.3'],true))return;
            $id=hash('sha256',trim($cred['client_id']));if(isset($ids[$id])&&$ids[$id]!==$group)return;$ids[$id]=$group;$identity[$source]=[$id,$group];$this->credentials[$source]=['group'=>$group,'credentials'=>$cred,'id'=>$id];
        }
        foreach($routes as $target=>$sources){
            if(!$allowed($target)||!is_array($sources)||!$sources||count($sources)>12||!isset($this->credentials[$target])||$sources[0]!==$target)return;
            $seen=[];foreach($sources as $source){if(!is_string($source)||!isset($this->credentials[$source]))return;$id=$this->credentials[$source]['id'];if(isset($seen[$id]))continue;$seen[$id]=true;$this->routes[$target][]=$source;}
        }
        // Keep the accounting scope stable across changes to group identities during a UTC day.
        ksort($identity);$names=array_keys($this->groups);sort($names);$this->fingerprint=hash('sha256',json_encode([$identity,$names],JSON_THROW_ON_ERROR));$this->valid=true;
    }
    public function enabled(): bool {return ($this->policy['enabled']??false)===true;}
    public function valid(): bool {return $this->valid;}
    public function budgetConfig(array $base): array {
        if($this->valid&&($this->policy['total_max_tpd']??0)>0)$base['max_tpd']=$this->policy['total_max_tpd'];
        $base['load_balancer_accounting']=$this->accounting();return $base;
    }
    public function accounting(): array {return ['enabled'=>$this->enabled(),'valid'=>$this->valid,'fingerprint'=>$this->fingerprint,'groups'=>$this->groups];}
    public function candidates(string $target): array {if(!$this->valid)return [];return array_map(fn($source)=>$this->credentials[$source]+['source'=>$source],$this->routes[$target]??[]);}
    public function choose(string $target,array $status,callable $available): ?array {
        $candidates=$this->candidates($target);$ready=[];if(!$candidates)return null;
        $ordinal=array_sum(array_map(static fn($row)=>(int)($row['used_today']??0),$status));$count=count($candidates);
        foreach($candidates as $i=>$candidate){$group=$candidate['group'];if(!$available($group,$candidate['source']))continue;$row=$status[$group]??[];$used=$row['used_today']??null;$cap=$row['soft_cap']??null;if(!is_int($used)||!is_int($cap)||$cap<1)continue;$candidate['index']=$i;$candidate['score']=match($this->policy['strategy']){'failover'=>$i,'weighted'=>$used/$cap,'round_robin'=>($i-$ordinal%$count+$count)%$count,default=>($used/$cap)+1/max(1,$cap-$used)+0.1*max(0,1-(microtime(true)-(float)($row['last_at']??0)))};$ready[]=$candidate;}
        usort($ready,static fn($a,$b)=>($a['score']<=>$b['score'])?:($a['index']<=>$b['index']));return $ready[0]??null;
    }
}
