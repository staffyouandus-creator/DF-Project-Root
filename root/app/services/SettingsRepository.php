<?php
declare(strict_types=1);
require_once __DIR__.'/SettingsLoadBalancer.php';
/** Repository candidate. No runtime factory, DDL, import or live authority changes. */
final class DF_SettingsRepository {
    private bool $poisoned=false;
    // Closed ownership catalogue matched against the R16 projection validator.
    private const OWNED=[
        'forward'=>['enabled','loader_enabled','default_locale','search_percent','compare_percent','portal_percent','fallback_delay_ms'],
        'offers'=>['economy_mode','min_market_refresh_interval_seconds','max_homepage_products','max_queries_per_refresh','max_category_queries_per_refresh','max_collection_queries_per_refresh','min_saving_percent','max_products_per_theme'],
        'provider'=>['mode','fallback_on_error','diagnostics.enabled','diagnostics.retention_days','creators.enabled','creators.features.search','creators.features.get_items','creators.features.comparison','creators.budget.max_tpd','creators.budget.daily_cap_disabled','creators.budget.daily_safety_margin','creators.budget.search_reserve_ratio','creators.cache.offers_ttl','creators.comparison.max_live_marketplaces','creators.comparison.verified_cross_asin_search','endpoint_rate_limit.max_requests','endpoint_rate_limit.window_seconds','comparison_rate_limit.max_requests','comparison_rate_limit.window_seconds']
    ];
    /** Read-only migration boundary: split the exact old override map without copying residual secrets.
     * Returned residual is for internal use only, never log or publish it. */
    public static function splitLocal(string $domain,array $local):array{
        self::domain($domain);$values=[];$residual=$local;
        foreach(self::OWNED[$domain] as $path){
            $parts=explode('.',$path);$node=&$residual;$present=true;
            foreach(array_slice($parts,0,-1) as $key){
                if(!array_key_exists($key,$node)){$present=false;break;}
                if(!is_array($node[$key]))throw new InvalidArgumentException('Malformed legacy settings path');
                $node=&$node[$key];
            }
            $last=end($parts);
            if($present&&array_key_exists($last,$node)){$values[$path]=$node[$last];unset($node[$last]);}
            unset($node);
        }
        // Verify that all keys understood by the existing projection are covered.
        if($domain==='provider'&&array_key_exists('load_balancer',$residual['creators']??[])){
            $lb=$residual['creators']['load_balancer'];if(!is_array($lb))throw new InvalidArgumentException('Invalid load balancer source');
            $values+=DF_SettingsLoadBalancer::encode($lb);unset($residual['creators']['load_balancer']);
        }
        $normalized=self::normalize($domain,$values);
        $projection=self::scalarRows($normalized);
        if($projection&&$domain!=='forward'){
            $expected=DF_PortalOperationalConfigProjection::decode($domain,DF_PortalOperationalConfigProjection::project($domain,$local));
            if($projection!==$expected)throw new RuntimeException('Settings ownership mismatch');
        }
        return ['values'=>$normalized,'residual'=>$residual];
    }
    public function __construct(private PDO $pdo,private Closure $authorizeWrite){
        if($pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid settings connection');
    }
    private static function domain(string $domain):void {
        if(!array_key_exists($domain,self::OWNED))throw new InvalidArgumentException('Unsupported settings domain');
    }
    private static function json(mixed $v):string{return json_encode($v,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES|JSON_PRESERVE_ZERO_FRACTION);}
    public static function scalarRows(array $values):array {return array_filter($values,static fn($k)=>!str_starts_with((string)$k,'lb.'),ARRAY_FILTER_USE_KEY);}
    public static function expand(string $domain,array $values):array {
        self::domain($domain);
        if(count($values)>128)throw new InvalidArgumentException('Settings limit');
        $scalar=self::scalarRows($values);$lb=array_diff_key($values,$scalar);
        if($lb&&$domain!=='provider')throw new InvalidArgumentException('Load balancer belongs to provider');
        $values=$scalar;$out=[];
        foreach($values as $path=>$value){
            if(!is_string($path)||strlen($path)>96||!preg_match('/^[a-z][a-z0-9_]*(?:\\.[a-z][a-z0-9_]*)*$/D',$path)||(!is_bool($value)&&!is_int($value)&&!is_float($value)&&!is_string($value)))throw new InvalidArgumentException('Invalid settings field');
            $parts=explode('.',$path);$last=array_pop($parts);$node=&$out;
            foreach($parts as $key){if(!array_key_exists($key,$node))$node[$key]=[];if(!is_array($node[$key]))throw new InvalidArgumentException('Overlapping fields');$node=&$node[$key];}
            if(array_key_exists($last,$node))throw new InvalidArgumentException('Overlapping fields');$node[$last]=$value;unset($node);
        }
        if($lb)$out['creators']['load_balancer']=DF_SettingsLoadBalancer::decode($lb);
        return $out;
    }
    public static function normalize(string $domain,array $values):array {
        $nested=self::expand($domain,$values);
        $scalar=self::scalarRows($values);$lb=array_diff_key($values,$scalar);
        if(array_diff_key($scalar,array_fill_keys(self::OWNED[$domain],true)))throw new InvalidArgumentException('Unknown settings ownership');
        if(!$values)return [];
        if($domain==='forward'){
            require_once dirname(__DIR__).'/config/Personalization.php';
            $input=[];
            foreach($values as $key=>$v){
                if(isset(DF_Personalization::FORWARD_NUMS[$key])){if(!is_int($v))throw new InvalidArgumentException('Invalid forward numeric value');$input[$key]=(string)$v;}
                elseif(in_array($key,['enabled','loader_enabled'],true)){if(!is_bool($v))throw new InvalidArgumentException('Invalid forward switch');$input[$key]=$v?'1':'0';}
                elseif($key==='default_locale'){if(!is_string($v)||!in_array($v,DF_Personalization::LANGS,true))throw new InvalidArgumentException('Invalid forward locale');$input[$key]=$v;}
            }
            $out=DF_Personalization::change('forward',[],$input);ksort($out,SORT_STRING);return $out;
        }
        $out=$scalar?DF_PortalOperationalConfigProjection::decode($domain,DF_PortalOperationalConfigProjection::project($domain,$nested)):[];
        if(array_diff_key($scalar,$out)||array_diff_key($out,$scalar))throw new InvalidArgumentException('Unknown settings fields');
        if(($out['creators.budget.daily_cap_disabled']??false)===true&&($lb['lb.enabled']??false)===true)throw new InvalidArgumentException('Load balancer requires local cap');
        $out+=$lb;ksort($out,SORT_STRING);return $out;
    }
    private static function encode(string $domain,array $values):string {
        return self::json(['schema'=>1,'domain'=>$domain,'overrides'=>(object)self::normalize($domain,$values)]);
    }
    private static function decode(string $domain,string $raw):array {
        if(strlen($raw)>16384)throw new RuntimeException('Invalid settings history');
        $v=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
        if(!is_array($v)||!is_array($v['overrides']??null)||self::encode($domain,$v['overrides'])!==$raw)throw new RuntimeException('Invalid settings history');
        return self::normalize($domain,$v['overrides']);
    }
    private function query(string $sql,array $args):PDOStatement{$q=$this->pdo->prepare($sql);$q->execute($args);return $q;}
    private function ready():void{if($this->poisoned||$this->pdo->inTransaction())throw new LogicException('Settings connection not available');}
    private function readScope(string $domain):array {
        self::domain($domain);
        $q=$this->query('SELECT g.revision,g.payload_sha256,v.setting_key,v.value_type,v.value_json FROM df_settings_scope g LEFT JOIN df_settings v ON v.domain=g.domain WHERE g.domain=? ORDER BY v.setting_key LIMIT 129',[$domain]);
        try{$rows=$q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(!$rows||count($rows)>128)throw new RuntimeException('Invalid settings scope');
        $revision=(int)$rows[0]['revision'];$hash=$rows[0]['payload_sha256'];$values=[];
        foreach($rows as $r){
            $k=$r['setting_key'];if($k===null)continue;
            if(array_key_exists($k,$values)||!is_string($r['value_json']))throw new RuntimeException('Invalid settings row');
            $v=json_decode($r['value_json'],true,4,JSON_THROW_ON_ERROR);
            $type=match(gettype($v)){'boolean'=>'bool','integer'=>'int','double'=>'float','string'=>'string',default=>null};
            if($type===null||$type!==$r['value_type']||self::json($v)!==$r['value_json'])throw new RuntimeException('Invalid settings scalar');
            $values[$k]=$v;
        }
        if($revision===0){if($values||$hash!==null)throw new RuntimeException('Invalid uninitialized scope');return ['revision'=>0,'values'=>[]];}
        $canonical=self::normalize($domain,$values);
        if($canonical!==$values||!is_string($hash)||!hash_equals($hash,hash('sha256',self::encode($domain,$values),true)))throw new RuntimeException('Invalid settings digest');
        return ['revision'=>$revision,'values'=>$canonical];
    }
    public function read(string $domain):array{$this->ready();return $this->readScope($domain);}
    public function effective(string $domain,array $defaults,array $nonMigrated):array{
        // Reject stale file copies, including keys intentionally reset/absent in SQL.
        $this->ready();
        if(self::splitLocal($domain,$nonMigrated)['values'])throw new LogicException('Stale migrated override');
        $s=$this->readScope($domain);if($s['revision']===0)throw new RuntimeException('Settings not initialized');
        return DF_ConfigRegistry::mergeOverrides(DF_ConfigRegistry::mergeOverrides($defaults,$nonMigrated),self::expand($domain,$s['values']));
    }
    public function replace(string $domain,int $expected,array $values,int $actor):array{
        $this->ready();self::domain($domain);
        if($expected<0||$actor<=0||($this->authorizeWrite)($domain,$actor)!==true)throw new LogicException('Settings write not authorized');
        $canonical=self::normalize($domain,$values);$raw=self::encode($domain,$canonical);$hash=hash('sha256',$raw,true);if(strlen($raw)>16384)throw new InvalidArgumentException('Settings history limit');
        $commitAttempted=false;
        if(!$this->pdo->beginTransaction())throw new RuntimeException('Settings transaction unavailable');
        try{
            $q=$this->query('SELECT revision FROM df_settings_scope WHERE domain=? FOR UPDATE',[$domain]);$current=$q->fetchColumn();$q->closeCursor();
            if($current===false||(int)$current!==$expected)throw new RuntimeException('Stale settings revision');
            $old=$this->readScope($domain);
            if($old['revision']!==$expected)throw new RuntimeException('Inconsistent settings revision');
            if($expected>0&&$old['values']===$canonical){$commitAttempted=true;if(!$this->pdo->commit())throw new RuntimeException('Settings commit unconfirmed');return $old;}
            $next=$expected+1;
            $this->query('DELETE FROM df_settings WHERE domain=?',[$domain])->closeCursor();
            foreach($canonical as $k=>$v){
                $type=match(gettype($v)){'boolean'=>'bool','integer'=>'int','double'=>'float','string'=>'string'};
                $this->query('INSERT INTO df_settings(domain,setting_key,value_type,value_json) VALUES (?,?,?,?)',[$domain,$k,$type,self::json($v)])->closeCursor();
            }
            $q=$this->query('UPDATE df_settings_scope SET revision=?,payload_sha256=? WHERE domain=? AND revision=?',[$next,$hash,$domain,$expected]);if($q->rowCount()!==1)throw new RuntimeException('Settings CAS failed');$q->closeCursor();
            $this->query('INSERT INTO df_settings_revisions(domain,revision,actor_id,payload,payload_sha256) VALUES (?,?,?,?,?)',[$domain,$next,$actor,$raw,$hash])->closeCursor();
            $result=$this->readScope($domain);if($result!==['revision'=>$next,'values'=>$canonical])throw new RuntimeException('Settings verification failed');
            $commitAttempted=true;if(!$this->pdo->commit())throw new RuntimeException('Settings commit unconfirmed');return $result;
        }catch(Throwable $e){
            if($commitAttempted)$this->poisoned=true;
            try{if($this->pdo->inTransaction()&&!$this->pdo->rollBack())$this->poisoned=true;}catch(Throwable $ignored){$this->poisoned=true;}
            throw $e;
        }
    }
    public function restore(string $domain,int $expected,int $revision,int $actor,?Closure $validate=null):array{
        $this->ready();self::domain($domain);
        if($revision<=0||$actor<=0||($this->authorizeWrite)($domain,$actor)!==true)throw new LogicException('Settings restore not authorized');
        $q=$this->query('SELECT payload,payload_sha256 FROM df_settings_revisions WHERE domain=? AND revision=?',[$domain,$revision]);try{$r=$q->fetch(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
        if(!$r||!is_string($r['payload'])||!is_string($r['payload_sha256'])||!hash_equals($r['payload_sha256'],hash('sha256',$r['payload'],true)))throw new RuntimeException('Invalid settings revision history');
        $values=self::decode($domain,$r['payload']);if($validate!==null)$validate($values);
        return $this->replace($domain,$expected,$values,$actor);
    }
}
