<?php
declare(strict_types=1);
require_once __DIR__.'/AdminAccounts.php';
require_once __DIR__.'/AdminEditorialTranslation.php';
require_once dirname(__DIR__,2).'/config/Personalization.php';
require_once dirname(__DIR__,2).'/services/SettingsRuntime.php';
/** Explicitly opted-in, narrowly scoped, one-file configuration changes. No PHP or Apache editor. */
final class DF_AdminOperationalConfig {
    public const FILES=['provider'=>'providers.local.php','creators'=>'creators.secrets.php','tags'=>'affiliate-tags.local.php','offers'=>'portal-offers.local.php']+DF_Personalization::FILES;
    public const MARKETS=['IT','DE','FR','ES','UK','NL','PL'];
    public const PROFILES=['default','shared','it','de','fr','es','uk','nl','pl'];
    public const PROVIDER_FIELDS=[
        'max_tpd'=>[['creators','budget','max_tpd'],0,100000],
        'offers_ttl'=>[['creators','cache','offers_ttl'],60,3600],
        'retention_days'=>[['diagnostics','retention_days'],1,30],
        'endpoint_max_requests'=>[['endpoint_rate_limit','max_requests'],1,100],
        'endpoint_window_seconds'=>[['endpoint_rate_limit','window_seconds'],1,3600],
        'comparison_max_requests'=>[['comparison_rate_limit','max_requests'],1,100],
        'comparison_window_seconds'=>[['comparison_rate_limit','window_seconds'],1,3600],
        'max_live_marketplaces'=>[['creators','comparison','max_live_marketplaces'],1,9],
    ];
    public const LB_FIELDS=['lb_enabled','lb_confirmed','lb_strategy','lb_group','lb_group_tpd','lb_group_tps','lb_source','lb_source_group','lb_target','lb_sources','lb_total_tpd'];
    public const PROVIDER_SWITCHES=['fallback_on_error'=>['fallback_on_error'],'diagnostics_enabled'=>['diagnostics','enabled'],'creators_enabled'=>['creators','enabled'],'search_enabled'=>['creators','features','search'],'get_items_enabled'=>['creators','features','get_items'],'comparison_enabled'=>['creators','features','comparison'],'verified_cross_asin_search'=>['creators','comparison','verified_cross_asin_search']];
    public const PROVIDER_RATIOS=['daily_safety_percent'=>[['creators','budget','daily_safety_margin'],1,100],'search_reserve_percent'=>[['creators','budget','search_reserve_ratio'],0,100]];
    // The runtime already clamps these values; keep identical or narrower ranges here.
    public const OFFER_FIELDS=[
        'max_homepage_products'=>[1,50],
        'max_queries_per_refresh'=>[1,6],
        'max_category_queries_per_refresh'=>[1,5],
        'max_collection_queries_per_refresh'=>[1,6],
        'min_saving_percent'=>[1,99],
        'max_products_per_theme'=>[1,10],
    ];
    public static function allows(array $m,array $proof,array $config,int $now,?string $kind=null): bool {
        return ($config['operational_config_writes']??false)===true && ($m['role']??null)==='administrator'
            && DF_AdminSecurity::permits($m['role'],'settings.edit')
            && ($kind===null || isset(self::FILES[$kind]))
            && DF_AdminAccounts::canOperate($m,$proof,$config,$now);
    }
    // Reject executable/dynamic configuration before normalizing to a generated literal array.
    public static function literalSource(string $source): bool {
        $tokens=token_get_all($source);$head='';$body=[];$returned=false;$opened=false;
        foreach($tokens as $t){
            if(is_array($t)){
                [$id,$value]=$t;if(in_array($id,[T_WHITESPACE,T_COMMENT,T_DOC_COMMENT],true))continue;
                if($id===T_OPEN_TAG&&!$opened&&!$returned){$opened=true;continue;}
                if(!$opened||in_array($id,[T_INLINE_HTML,T_OPEN_TAG,T_CLOSE_TAG,T_OPEN_TAG_WITH_ECHO],true))return false;
                if(!$returned){if($id===T_RETURN){$returned=true;continue;}$head.=$value;continue;}
            }elseif(!$returned){$head.=$t;continue;}
            $body[]=$t;
        }
        if(!$returned||!in_array($head,['','declare(strict_types=1);',"if(!defined('DF_INTERNAL')){http_response_code(403);exit;}","declare(strict_types=1);if(!defined('DF_INTERNAL')){http_response_code(403);exit;}","if(!defined('DF_INTERNAL')){http_response_code(404);exit;}","declare(strict_types=1);if(!defined('DF_INTERNAL')){http_response_code(404);exit;}"],true))return false;
        $i=0;try{self::parseLiteral($body,$i,0);return ($body[$i]??null)===';'&&$i+1===count($body);}catch(InvalidArgumentException $e){return false;}
    }
    private static function parseLiteral(array $tokens,int &$i,int $depth): void {
        if($depth>16)throw new InvalidArgumentException();$t=$tokens[$i]??null;$i++;
        $id=is_array($t)?$t[0]:null;
        if($t==='['||$id===T_ARRAY){
            if($id===T_ARRAY&&($tokens[$i++]??null)!=='(')throw new InvalidArgumentException();$end=$t==='['?']':')';
            if(($tokens[$i]??null)===$end){$i++;return;}
            while(true){self::parseLiteral($tokens,$i,$depth+1);$next=$tokens[$i]??null;if(is_array($next)&&$next[0]===T_DOUBLE_ARROW){$i++;self::parseLiteral($tokens,$i,$depth+1);}$next=$tokens[$i++]??null;if($next===$end)return;if($next!==',')throw new InvalidArgumentException();if(($tokens[$i]??null)===$end){$i++;return;}}
        }
        if($t==='-'||$t==='+'){$t=$tokens[$i++]??null;if(!is_array($t)||!in_array($t[0],[T_LNUMBER,T_DNUMBER],true))throw new InvalidArgumentException();return;}
        if(in_array($id,[T_CONSTANT_ENCAPSED_STRING,T_LNUMBER,T_DNUMBER],true)||($id===T_STRING&&in_array(strtolower($t[1]),['true','false','null'],true)))return;
        throw new InvalidArgumentException();
    }
    private static function text(mixed $v,int $limit=512): string {
        if(!is_string($v)||strlen($v)>$limit||preg_match('/[\x00-\x20\x7f]/',$v))throw new InvalidArgumentException('Valore non valido');return $v;
    }
    private static function scalarTree(mixed $v,int $depth=0): void {
        if($depth>16)throw new InvalidArgumentException();
        if(is_array($v)){foreach($v as $x)self::scalarTree($x,$depth+1);return;}
        if(!is_null($v)&&!is_scalar($v))throw new InvalidArgumentException();
        if(is_float($v)&&!is_finite($v))throw new InvalidArgumentException();
    }
    private static function set(array &$data,array $path,mixed $v): void {
        $target=&$data;foreach(array_slice($path,0,-1) as $k){if(!isset($target[$k]))$target[$k]=[];if(!is_array($target[$k]))throw new InvalidArgumentException();$target=&$target[$k];}$target[end($path)]=$v;
    }
    public static function change(string $kind,array $data,mixed $input,?callable $translator=null): array {
        self::scalarTree($data);if(!is_array($input))throw new InvalidArgumentException();
        if($kind==='editorial'&&array_key_exists('actions',$input)&&!array_key_exists('_context',$input))throw new InvalidArgumentException('Selezione mancante');
        if(array_key_exists('_context',$input)){$expected=match($kind){'creators'=>$input['profile']??null,'tags'=>($input['module']??'').'|'.($input['market']??''),'editorial'=>($input['lang']??'').'|'.($input['slide']??''),default=>null};if(!is_string($expected)||$input['_context']!==$expected)throw new InvalidArgumentException('Ricaricare la selezione');unset($input['_context']);}
        if(isset(DF_Personalization::FILES[$kind])){$auto=false;if($kind==='editorial'&&array_key_exists('auto_translate',$input)){if($input['auto_translate']!=='1')throw new InvalidArgumentException();$auto=true;unset($input['auto_translate']);}$new=DF_Personalization::change($kind,$data,$input);if($auto)$new=DF_AdminEditorialTranslation::propagate($data,$new,$input,$translator);self::scalarTree($new);return $new;}
        if($kind==='provider'){
            if(array_diff(array_keys($input),array_merge(array_keys(self::PROVIDER_FIELDS),array_keys(self::PROVIDER_SWITCHES),array_keys(self::PROVIDER_RATIOS),self::LB_FIELDS,['mode'])))throw new InvalidArgumentException();
            if(($mode=$input['mode']??'')!==''){if(!in_array($mode,['legacy','hybrid','api'],true))throw new InvalidArgumentException();$data['mode']=$mode;}unset($input['mode']);
            foreach($input as $k=>$v){if($v===''||in_array($k,self::LB_FIELDS,true))continue;if(isset(self::PROVIDER_SWITCHES[$k])){if(!in_array($v,['0','1'],true))throw new InvalidArgumentException();self::set($data,self::PROVIDER_SWITCHES[$k],$v==='1');continue;}if(isset(self::PROVIDER_RATIOS[$k])){[$path,$min,$max]=self::PROVIDER_RATIOS[$k];if(!is_string($v)||!preg_match('/^(0|[1-9][0-9]{0,2})$/D',$v)||(int)$v<$min||(int)$v>$max)throw new InvalidArgumentException();self::set($data,$path,(int)$v/100.0);continue;}if($k==='max_tpd'){
                    if(!is_string($v)||($v!=='auto'&&(!preg_match('/^(0|[1-9][0-9]{0,5})$/D',$v)||(int)$v>100000)))throw new InvalidArgumentException('Tetto giornaliero non valido');
                    self::set($data,['creators','budget','max_tpd'],$v==='auto'?0:(int)$v);
                    self::set($data,['creators','budget','daily_cap_disabled'],$v==='0');continue;
                }[$path,$min,$max]=self::PROVIDER_FIELDS[$k];if(!is_string($v)||!preg_match('/^[1-9][0-9]{0,6}$/D',$v)||(int)$v<$min||(int)$v>$max)throw new InvalidArgumentException();self::set($data,$path,(int)$v);}
            self::updateLoadBalancer($data,$input);
            if(($data['creators']['budget']['daily_cap_disabled']??false)===true&&($data['creators']['load_balancer']['enabled']??false)===true)throw new InvalidArgumentException('Disattivare il Load Balancer prima di rimuovere il tetto locale');
        }elseif($kind==='offers'){
            if(array_diff(array_keys($input),array_merge(['economy_mode','min_market_refresh_interval_seconds'],array_keys(self::OFFER_FIELDS))))throw new InvalidArgumentException();
            if(($v=$input['economy_mode']??'')!==''){if(!in_array($v,['0','1'],true))throw new InvalidArgumentException();$data['economy_mode']=$v==='1';}
            if(($v=$input['min_market_refresh_interval_seconds']??'')!==''){if(!is_string($v)||!preg_match('/^(0|[1-9][0-9]{0,2})$/D',$v)||(int)$v>900)throw new InvalidArgumentException();$data['min_market_refresh_interval_seconds']=(int)$v;}
            foreach(self::OFFER_FIELDS as $k=>[$min,$max]){if(($v=$input[$k]??'')==='')continue;if(!is_string($v)||!preg_match('/^[1-9][0-9]{0,2}$/D',$v)||(int)$v<$min||(int)$v>$max)throw new InvalidArgumentException();$data[$k]=(int)$v;}
        }elseif($kind==='tags'){
            if(array_diff(array_keys($input),['module','market','tag']))throw new InvalidArgumentException();
            $module=$input['module']??null;$market=$input['market']??null;$tag=$input['tag']??null;
            if(!in_array($module,['owner','search','compare','blog'],true)||!in_array($market,self::MARKETS,true)||!is_string($tag)||!preg_match('/^[A-Za-z0-9_-]{3,45}-(20|21)$/D',$tag))throw new InvalidArgumentException();
            self::set($data,[$module,$market],$tag);
        }elseif($kind==='creators'){
            if(array_diff(array_keys($input),['profile','client_id','client_secret','version','market']))throw new InvalidArgumentException();
            $profile=$input['profile']??null;$market=$input['market']??'';
            if(!in_array($profile,self::PROFILES,true)||($market!==''&&!in_array($market,self::MARKETS,true)))throw new InvalidArgumentException();
            $old=$profile==='default'?$data:($data['profiles'][$profile]??[]);if(!is_array($old))throw new InvalidArgumentException();
            $entry=[];foreach(['client_id','client_secret','version'] as $field){$v=self::text($input[$field]??'',512);$key=$field==='version'?'credential_version':$field;$entry[$key]=$v===''?($old[$key]??''):$v;}
            foreach(['client_id','client_secret'] as $k)if(self::text($entry[$k])==='')throw new InvalidArgumentException();
            if(!in_array($entry['credential_version'],['3.1','3.2','3.3'],true))throw new InvalidArgumentException();
            foreach($entry as $k=>$v)self::set($data,$profile==='default'?[$k]:['profiles',$profile,$k],$v);
            if($market!=='')self::set($data,['marketplace_profiles',$market],$profile==='default'?'@default':$profile);
        }else throw new InvalidArgumentException();
        self::scalarTree($data);return $data;
    }
    private static function updateLoadBalancer(array &$data,array $input): void {
        $fields=array_intersect_key($input,array_flip(self::LB_FIELDS));foreach($fields as $v)if(!is_string($v))throw new InvalidArgumentException();
        if(!array_filter($fields,static fn($v)=>$v!==''))return;
        $lb=(array)($data['creators']['load_balancer']??[]);
        foreach(['lb_enabled'=>'enabled','lb_confirmed'=>'quotas_confirmed'] as $field=>$key){$v=$fields[$field]??'';if($v==='')continue;if(!in_array($v,['0','1'],true))throw new InvalidArgumentException();$lb[$key]=$v==='1';}
        $strategy=$fields['lb_strategy']??'';if($strategy!==''){if(!in_array($strategy,['adaptive','weighted','failover','round_robin'],true))throw new InvalidArgumentException();$lb['strategy']=$strategy;}
        $group=$fields['lb_group']??'';$tpd=$fields['lb_group_tpd']??'';$tps=$fields['lb_group_tps']??'';
        if($group!==''||$tpd!==''||$tps!==''){
            if(!preg_match('/^[a-z][a-z0-9_-]{0,23}$/D',$group)||!preg_match('/^[1-9][0-9]{0,5}$/D',$tpd)||(int)$tpd>100000||!preg_match('/^[0-9]{1,3}(?:\.[0-9]{1,2})?$/D',$tps)||(float)$tps<0.01||(float)$tps>100)throw new InvalidArgumentException();
            $lb['groups'][$group]=['max_tpd'=>(int)$tpd,'max_tps'=>(float)$tps];if(count($lb['groups'])>12)throw new InvalidArgumentException();
        }
        $source=$fields['lb_source']??'';$sourceGroup=$fields['lb_source_group']??'';
        if($source!==''||$sourceGroup!==''){if(!in_array($source,self::MARKETS,true)||!isset($lb['groups'][$sourceGroup]))throw new InvalidArgumentException();$lb['source_groups'][$source]=$sourceGroup;}
        $target=$fields['lb_target']??'';$raw=$fields['lb_sources']??'';
        if($target!==''||$raw!==''){$sources=array_map('trim',explode(',',$raw));if(!in_array($target,self::MARKETS,true)||$sources[0]!==$target||count($sources)>7||count($sources)!==count(array_unique($sources)))throw new InvalidArgumentException();foreach($sources as $src)if(!in_array($src,self::MARKETS,true)||!isset($lb['source_groups'][$src]))throw new InvalidArgumentException();$lb['routes'][$target]=$sources;}
        if(!empty($lb['enabled'])&&(($lb['quotas_confirmed']??false)!==true||empty($lb['groups'])||empty($lb['source_groups'])||empty($lb['routes'])))throw new InvalidArgumentException('Verificare quote, gruppi e percorsi');
        $total=$fields['lb_total_tpd']??'';
        if($total!==''){
            if($total==='0'){$lb['total_max_tpd']=0;}else{
            if(($lb['quotas_confirmed']??false)!==true||!preg_match('/^[1-9][0-9]{0,5}$/D',$total)||(int)$total>100000||(int)$total>array_sum(array_column((array)($lb['groups']??[]),'max_tpd')))throw new InvalidArgumentException('Tetto globale non verificato');
            $lb['total_max_tpd']=(int)$total;}
        }
        self::set($data,['creators','load_balancer'],$lb);
    }
    private static function path(string $dir,string $kind): string {
        if(!isset(self::FILES[$kind])||!is_dir($dir)||is_link($dir)||realpath($dir)!==$dir)throw new InvalidArgumentException();
        $p=$dir.'/'.self::FILES[$kind];if($dir===dirname(__DIR__,2).'/config'&&DF_ConfigLocator::privatePath(self::FILES[$kind])!==$p)throw new InvalidArgumentException();if(!is_file($p)||is_link($p)||!is_readable($p)||!is_writable($p)||!is_writable($dir)||filesize($p)>262144)throw new InvalidArgumentException('File canonico non disponibile');return $p;
    }
    private static function key(string $hex): string {if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new InvalidArgumentException();return hash_hkdf('sha256',hex2bin($hex),32,'DealFinder configuration backup v1');}
    private static function read(string $p): string {$v=@file_get_contents($p,false,null,0,262145);if(!is_string($v)||strlen($v)>262144)throw new InvalidArgumentException();return $v;}
    private static function rev(string $raw,string $key): string {return hash_hmac('sha256',$raw,$key);}
    private static function backupPath(string $p): string {return dirname($p).'/.df-admin-rollback-'.basename($p).'.bin';}
    /** Only non-secret, typed configuration values; no credentials or arbitrary strings. */
    public static function displayValues(string $kind,array $data): array {
        $out=[];
        $get=static function(array $path)use($data){$v=$data;foreach($path as $k){if(!is_array($v)||!array_key_exists($k,$v))return null;$v=$v[$k];}return $v;};
        $number=static function($v){return (is_int($v)||is_float($v))&&is_finite((float)$v)&&$v>=0&&$v<=100000000;};
        if($kind==='provider'){
            $mode=$get(['mode']);if(in_array($mode,['legacy','hybrid','api'],true))$out['mode']=strtoupper($mode);
            foreach(self::PROVIDER_FIELDS as $k=>[$path,$min,$max]){$v=$get($path);if($k==='max_tpd'&&$v===0){$d=$get(['creators','budget','default_max_tpd']);if($get(['creators','budget','daily_cap_disabled'])===true&&$get(['creators','load_balancer','enabled'])!==true)$out[$k]='0 (limite locale disattivato)';elseif($number($d)&&$d>0)$out[$k]='Automatico: '.$d.'/giorno';}elseif($number($v))$out[$k]=$v;}
            foreach(self::PROVIDER_RATIOS as $k=>[$path,$min,$max]){$v=$get($path);if($number($v)&&$v<=1)$out[$k]=round($v*100,2).'%';}
            foreach(self::PROVIDER_SWITCHES as $k=>$path){$v=$get($path);if(is_bool($v))$out[$k]=$v;}
            foreach(['lb_enabled'=>'enabled','lb_confirmed'=>'quotas_confirmed'] as $k=>$field){$v=$get(['creators','load_balancer',$field]);if(is_bool($v))$out[$k]=$k==='lb_confirmed'?($v?'Confermate dall’operatore':'Non confermate'):$v;}
            $v=$get(['creators','load_balancer','strategy']);if(in_array($v,['adaptive','weighted','failover','round_robin'],true))$out['lb_strategy']=$v;
            $v=$get(['creators','load_balancer','total_max_tpd']);if($number($v))$out['lb_total_tpd']=$v===0?'0 (tetto originale)':$v;
        }elseif($kind==='offers'){
            $defaults=['economy_mode'=>true,'min_market_refresh_interval_seconds'=>15,'max_homepage_products'=>50,'max_queries_per_refresh'=>2,'max_category_queries_per_refresh'=>3,'max_collection_queries_per_refresh'=>4,'min_saving_percent'=>20,'max_products_per_theme'=>4];
            foreach($defaults as $k=>$default){$v=$data[$k]??$default;if($k==='economy_mode'){if(is_bool($v))$out[$k]=$v;}elseif($number($v))$out[$k]=$v;}
        }elseif($kind==='forward'){
            foreach(self::forwardDisplayKeys() as $k){$v=$data[$k]??null;if($number($v)||is_bool($v))$out[$k]=$v;}
            if(in_array($data['default_locale']??null,DF_Personalization::LANGS,true))$out['default_locale']=$data['default_locale'];
        }
        return $out;
    }
    /** Return validated local overrides for the allowlisted shadow projection.
     * No default merge, legacy fallback, or caller-supplied filename. */
    public static function projectionSource(string $kind):array {
        if(!in_array($kind,['offers','provider','forward','tags','editorial'],true))throw new InvalidArgumentException();
        $p=self::path(dirname(__DIR__,2).'/config',$kind);$raw=self::read($p);
        if(!self::literalSource($raw))throw new InvalidArgumentException();
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        if(function_exists('opcache_is_script_cached')&&@opcache_is_script_cached($p)&&(!function_exists('opcache_invalidate')||!@opcache_invalidate($p,true)))throw new RuntimeException('Config revision unavailable');
        $data=(static function(string $path){return require $path;})($p);
        if(!is_array($data)||!hash_equals($raw,self::read($p)))throw new RuntimeException('Config revision changed');
        return $data;
    }
    /** Settings migration source: an absent override is an empty map, not an
     * error. A noncanonical legacy path, symlink or malformed file blocks it.
     * Keep R16 projectionSource semantics unchanged for the shadow writer. */
    public static function settingsSource(string $kind):array {
        if(!in_array($kind,['offers','provider','forward','tags','editorial'],true))throw new InvalidArgumentException();
        $dir=dirname(__DIR__,2).'/config';$name=self::FILES[$kind];$path=$dir.'/'.$name;
        if(realpath($dir)!==$dir||is_link($dir)||is_link($path))throw new RuntimeException('Invalid settings source');
        $effective=DF_ConfigLocator::privatePath($name);
        if($effective===null&&!file_exists($path))return [];
        if($effective!==$path)throw new RuntimeException('Legacy path must be consolidated first');
        return self::projectionSource($kind);
    }
    /** Diagnostic shadow must reflect effective owned values, not the archived file. */
    public static function effectiveProjectionSource(string $kind):array {
        if(!in_array($kind,['offers','provider'],true))throw new InvalidArgumentException();
        if(!DF_SettingsRuntime::active($kind))return self::projectionSource($kind);
        return DF_SettingsRuntime::overrides($kind,self::settingsSource($kind));
    }
    /** Stage current SQL data for an explicitly authorized return to R5.
     * SQL remains authoritative until the ledger transaction commits. */
    public static function stageRollbackMap(string $kind,array $data,PDO $pdo):void {
        if(!DF_SettingsRuntime::active($kind,$pdo)&&!(in_array($kind,['tags','editorial'],true)&&DF_SettingsRuntime::cmsActive($pdo)))throw new LogicException('SQL authority required');
        $q=$pdo->prepare('SELECT IS_USED_LOCK(?) = CONNECTION_ID()');
        $db=$pdo->query('SELECT DATABASE()')->fetchColumn();
        $q->execute(['df_admin_test_'.substr(hash('sha256',(string)$db),0,40)]);$held=(int)$q->fetchColumn()===1;$q->closeCursor();
        if(!$held)throw new LogicException('Admin lock required');
        self::scalarTree($data);$dir=dirname(__DIR__,2).'/config';$name=self::FILES[$kind];$path=$dir.'/'.$name;
        if(realpath($dir)!==$dir||is_link($dir)||is_link($path)||!is_writable($dir))throw new RuntimeException('Invalid rollback destination');
        $effective=DF_ConfigLocator::privatePath($name);
        if($effective!==null&&$effective!==$path)throw new RuntimeException('Noncanonical rollback destination');
        if(file_exists($path)&&(!is_file($path)||!is_writable($path)||$effective!==$path))throw new RuntimeException('Invalid rollback destination');
        $raw="<?php\ndeclare(strict_types=1);\nif(!defined('DF_INTERNAL')){http_response_code(404);exit;}\nreturn ".var_export($data,true).";\n";
        if(strlen($raw)>262144||!self::literalSource($raw))throw new RuntimeException('Invalid rollback map');
        self::atomic($path,$raw);
        if(DF_SettingsDomainService::canonical(self::settingsSource($kind))!==DF_SettingsDomainService::canonical($data))throw new RuntimeException('Rollback readback failed');
    }
    /** Prefill only values explicitly stored in the validated canonical file. Never export secrets. */
    public static function prefill(string $kind,array $data): array {
        $get=static function(array $path)use($data){$v=$data;foreach($path as $k){if(!is_array($v)||!array_key_exists($k,$v))return null;$v=$v[$k];}return $v;};
        $out=[];
        $put=static function(string $k,$v,int $min,int $max)use(&$out){if(is_int($v)&&$v>=$min&&$v<=$max)$out[$k]=(string)$v;};
        if($kind==='provider'){
            if(in_array($data['mode']??null,['legacy','hybrid','api'],true))$out['mode']=$data['mode'];
            foreach(self::PROVIDER_FIELDS as $k=>[$path,$min,$max])$put($k,$get($path),$min,$max);
            if(($out['max_tpd']??null)==='0'&&$get(['creators','budget','daily_cap_disabled'])!==true)$out['max_tpd']='auto';
            foreach(self::PROVIDER_RATIOS as $k=>[$path,$min,$max]){$v=$get($path);if((is_float($v)||is_int($v))&&is_finite((float)$v)&&abs($v*100-round($v*100))<0.00000001)$put($k,(int)round($v*100),$min,$max);}
            foreach(self::PROVIDER_SWITCHES as $k=>$path){$v=$get($path);if(is_bool($v))$out[$k]=$v?'1':'0';}
            // Load balancer confirmations and group mutations remain explicit, never prefilled.
        }elseif($kind==='offers'){
            if(is_bool($data['economy_mode']??null))$out['economy_mode']=$data['economy_mode']?'1':'0';
            $put('min_market_refresh_interval_seconds',$data['min_market_refresh_interval_seconds']??null,0,900);
            foreach(self::OFFER_FIELDS as $k=>[$min,$max])$put($k,$data[$k]??null,$min,$max);
        }elseif($kind==='forward'){
            foreach(DF_Personalization::FORWARD_NUMS as $k=>[$min,$max])$put($k,$data[$k]??null,$min,$max);
            $shares=['search_percent','compare_percent','portal_percent'];if(count(array_intersect_key($out,array_flip($shares)))!==3||array_sum(array_intersect_key($out,array_flip($shares)))!==100)foreach($shares as $k)unset($out[$k]);
            foreach(['enabled','loader_enabled'] as $k)if(is_bool($data[$k]??null))$out[$k]=$data[$k]?'1':'0';
            if(in_array($data['default_locale']??null,DF_Personalization::LANGS,true))$out['default_locale']=$data['default_locale'];
        }elseif($kind==='creators'){
            foreach(self::PROFILES as $p){$v=$p==='default'?$data:($data['profiles'][$p]??[]);if(!is_array($v))continue;$out[$p]=['version'=>in_array($v['credential_version']??null,['3.1','3.2','3.3'],true)?$v['credential_version']:'','client_id'=>is_string($v['client_id']??null)&&$v['client_id']!=='' ,'client_secret'=>is_string($v['client_secret']??null)&&$v['client_secret']!==''];}
        }elseif($kind==='tags'){
            foreach(['owner','search','compare','blog'] as $module)foreach(self::MARKETS as $market){$v=$get([$module,$market]);if(is_string($v)&&preg_match('/^[A-Za-z0-9_-]{3,45}-(20|21)$/D',$v))$out[$module.'|'.$market]=['tag'=>$v];}
        }elseif($kind==='editorial'){
            foreach(DF_Personalization::LANGS as $lang)foreach(DF_Personalization::SLIDES as $slide)foreach(DF_Personalization::fields() as $k=>$max){$v=$get(DF_Personalization::editorialPath($lang,$slide,$k));try{$out[$lang.'|'.$slide][$k]=DF_Personalization::fieldValue($k,$v,$max);}catch(InvalidArgumentException $e){}}
        }
        return $out;
    }
    private static function forwardDisplayKeys(): array {return array_merge(array_keys(DF_Personalization::FORWARD_NUMS),['enabled','loader_enabled']);}
    private static function currentDisplay(string $kind): array {
        if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);
        if($kind==='provider')return self::displayValues($kind,DF_ConfigRegistry::load('providers'));
        if($kind==='offers'){require_once dirname(__DIR__,2).'/services/PortalOfferPolicy.php';return self::displayValues($kind,df_portal_refresh_settings());}
        if($kind==='forward')return self::displayValues($kind,DF_ConfigRegistry::load('amazon-forward'));
        return [];
    }
    public static function status(string $dir,string $hex,?array $allowedKinds=null): array {
        $out=[];$key=self::key($hex);foreach(self::FILES as $kind=>$file){if($allowedKinds!==null&&!in_array($kind,$allowedKinds,true)){$out[$kind]=['ready'=>false,'requires_recent_mfa'=>true];continue;}try{$p=self::path($dir,$kind);$b=self::backupPath($p);$raw=self::read($p);if(!self::literalSource($raw))throw new InvalidArgumentException();$revision=self::rev($raw,$key);$out[$kind]=['ready'=>true,'revision'=>$revision,'rollback'=>self::validBackup($b,$revision,$kind,$key)];if($dir===dirname(__DIR__,2).'/config'){try{if(!defined('DF_INTERNAL'))define('DF_INTERNAL',true);if(function_exists('opcache_is_script_cached')&&@opcache_is_script_cached($p)&&(!function_exists('opcache_invalidate')||!@opcache_invalidate($p,true)))throw new InvalidArgumentException();$data=(static function(string $path){return require $path;})($p);if(!is_array($data)||!hash_equals($revision,self::rev(self::read($p),$key)))throw new InvalidArgumentException();$out[$kind]['prefill']=self::prefill($kind,$data);$out[$kind]['display']=self::currentDisplay($kind);}catch(Throwable $ignored){$out[$kind]['display']=[];$out[$kind]['prefill']=[];}}}catch(Throwable $e){$out[$kind]=['ready'=>false,'revision'=>'','rollback'=>false];}}return $out;
    }
    /** SQL form status, only for an explicitly activated domain. No file backup
     * is treated as a SQL history entry. */
    public static function sqlStatus(PDO $pdo,string $kind,string $hex):array {
        try{
            $svc=DF_SettingsRuntime::service($pdo,static fn()=>false);
            $state=$svc->snapshot($kind,self::settingsSource($kind));
            return ['ready'=>true,'authority'=>'mysql','revision'=>DF_SettingsDomainService::token($kind,$state,$hex),'rollback'=>$state['revision']>1,'prefill'=>self::prefill($kind,$state['local']),'display'=>self::currentDisplay($kind)];
        }catch(Throwable $e){return ['ready'=>false,'authority'=>'mysql','revision'=>'','rollback'=>false];}
    }
    private static function validBackup(string $path,string $revision,string $kind,string $key): bool {
        if(!is_file($path)||is_link($path))return false;
        try{$raw=@file_get_contents($path,false,null,0,262240);return is_string($raw)&&strlen($raw)<=262239&&self::literalSource(self::unseal($raw,$revision,$kind,$key));}catch(Throwable $e){return false;}
    }
    private static function atomic(string $p,string $contents): void {
        if(is_link($p))throw new InvalidArgumentException();$temp=dirname($p).'/.df-admin-'.bin2hex(random_bytes(16)).'.php';$f=@fopen($temp,'xb');if(!$f)throw new RuntimeException('Scrittura non disponibile');
        try {if(!@chmod($temp,0600)||fwrite($f,$contents)!==strlen($contents)||!fflush($f))throw new RuntimeException('Scrittura non riuscita');fclose($f);$f=null;if(!@rename($temp,$p))throw new RuntimeException('Sostituzione non riuscita');}finally{if(is_resource($f))fclose($f);if(is_file($temp))@unlink($temp);}
        if(function_exists('opcache_invalidate'))@opcache_invalidate($p,true);
    }
    private static function seal(string $raw,string $current,string $kind,string $key): string {
        $nonce=random_bytes(12);$tag='';$ct=openssl_encrypt($raw,'aes-256-gcm',$key,OPENSSL_RAW_DATA,$nonce,$tag,'DF-config-v1|'.$kind.'|'.$current,16);if($ct===false||strlen($tag)!==16)throw new RuntimeException();return 'DF1'.$current.$nonce.$tag.$ct;
    }
    private static function unseal(string $raw,string $current,string $kind,string $key): string {
        if(strlen($raw)<95||substr($raw,0,3)!=='DF1'||!hash_equals($current,substr($raw,3,64)))throw new InvalidArgumentException('Revisione non corrispondente');$v=openssl_decrypt(substr($raw,95),'aes-256-gcm',$key,OPENSSL_RAW_DATA,substr($raw,67,12),substr($raw,79,16),'DF-config-v1|'.$kind.'|'.$current);if($v===false)throw new InvalidArgumentException();return $v;
    }
    /** Caller must hold DB advisory lock, reverify authorized MFA session (recent for technical kinds) + origin + CSRF. No secrets returned. */
    public static function commit(string $dir,string $kind,string $revision,mixed $input,string $hex,bool $rollback=false,?callable $translator=null,array $uploads=[]): void {
        if(DF_SettingsRuntime::active($kind)||(in_array($kind,['tags','editorial'],true)&&DF_SettingsRuntime::cmsActive()))throw new LogicException('Legacy settings write disabled');
        $p=self::path($dir,$kind);$key=self::key($hex);$old=self::read($p);$current=self::rev($old,$key);if(!hash_equals($current,$revision))throw new InvalidArgumentException('Configurazione cambiata');$backup=self::backupPath($p);
        if(is_link($backup))throw new InvalidArgumentException();
        $createdMedia=[];$committed=false;
        try{
        if($rollback){if(!is_file($backup))throw new InvalidArgumentException();$cipher=@file_get_contents($backup,false,null,0,262240);if(!is_string($cipher)||strlen($cipher)>262239)throw new InvalidArgumentException();$next=self::unseal($cipher,$current,$kind,$key);}
        else {if(!defined('DF_INTERNAL')||!self::literalSource($old))throw new InvalidArgumentException();if(function_exists('opcache_is_script_cached')&&@opcache_is_script_cached($p)&&(!function_exists('opcache_invalidate')||!@opcache_invalidate($p,true)))throw new InvalidArgumentException();$data=(static function(string $path){return require $path;})($p);if(!is_array($data))throw new InvalidArgumentException();if($kind==='editorial'&&$uploads){if(!is_array($input))throw new InvalidArgumentException();$input=DF_Personalization::absorbEditorialUploads($input,$uploads,$createdMedia);}$new=self::change($kind,$data,$input,$translator);if($new===$data){if($kind==='editorial'){$committed=true;return;}throw new InvalidArgumentException('Nessuna modifica');}$next="<?php\ndeclare(strict_types=1);\nif (!defined('DF_INTERNAL')) { http_response_code(403); exit; }\nreturn ".var_export($new,true).";\n";}
        if(strlen($next)>262144||!self::literalSource($next)||!hash_equals($current,self::rev(self::read($p),$key)))throw new InvalidArgumentException();
        // Backup first, then atomic target replacement. On failure target remains unchanged; rollback will refuse mismatched revisions.
        self::atomic($backup,self::seal($old,self::rev($next,$key),$kind,$key));self::atomic($p,$next);$committed=true;
        }finally{if(!$committed)foreach($createdMedia as $media)if(is_file($media)&&!is_link($media))@unlink($media);}
    }
}
