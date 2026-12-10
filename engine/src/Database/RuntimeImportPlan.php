<?php
declare(strict_types=1);
/** Read-only inventory of the recovered ROOT runtime paths. No token contents,
 * no secrets, no network. The complete source directory must be present.
 * A snapshot is internal only; previews expose counts and a keyed approval. */
final class DF_RuntimeImportPlan {
    public const RATE=['endpoint-rate-limit.json','compare-batch-rate-limit.json','provider-status-rate-limit.json','capabilities-rate-limit.json','browse-node-endpoint-rate-limit.json','suggestions-rate-limit.json'];
    public const CIRCUITS=['it','de','fr','es','uk','nl','pl','global'];
    public const CACHE=['creators-search','creators-items','creators-browse-nodes','creators-search-hold','creators-search-empty','autocomplete'];
    private const MAX_TOTAL=16777216;
    private const MAX_FILES=2000;
    private int $bytes=0;
    private int $files=0;
    private function __construct(private string $root,private int $now){}
    private function dir(string $relative):string{
        $p=$this->root;
        foreach(explode('/',$relative) as $part){
            $p.='/'.$part;
            if(is_link($p)||!is_dir($p)||!is_readable($p))throw new RuntimeException('Runtime source directory unavailable');
        }
        return $p;
    }
    private function file(string $dir,string $name,int $limit,bool $optional=false):?array{
        $path=$dir.'/'.$name;clearstatcache(true,$path);$st=@lstat($path);
        if($st===false){
            // Distinguish an enumerated absence from an unreadable source.
            if(!$optional||!is_readable($dir))throw new RuntimeException('Required runtime source unavailable');
            $entries=scandir($dir);
            if($entries===false||in_array($name,$entries,true))throw new RuntimeException('Runtime source cannot be inspected');
            return null;
        }
        if(($st['mode']&0170000)!==0100000||$st['nlink']!==1||$st['size']>$limit||$st['mtime']<1||$st['mtime']>$this->now||++$this->files>self::MAX_FILES||($this->bytes+=$st['size'])>self::MAX_TOTAL)throw new RuntimeException('Runtime source limit or identity invalid');
        $fp=@fopen($path,'rb');if(!$fp)throw new RuntimeException('Runtime source unavailable');
        try{
            $a=fstat($fp);$raw=stream_get_contents($fp,$limit+1);rewind($fp);$again=stream_get_contents($fp,$limit+1);
            $b=fstat($fp);clearstatcache(true,$path);$c=@lstat($path);
            if(!is_array($a)||!is_array($b)||!is_array($c)||!is_string($raw)||strlen($raw)!==$st['size']||$again!==$raw)throw new RuntimeException('Runtime source changed');
            foreach(['dev','ino','size','mtime','ctime','nlink','mode'] as $k)if($st[$k]!==$a[$k]||$a[$k]!==$b[$k]||$b[$k]!==$c[$k])throw new RuntimeException('Runtime source changed');
            return ['raw'=>$raw,'mtime'=>$st['mtime']];
        }finally{fclose($fp);}
    }
    private static function json(string $raw):array{
        $v=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($v))throw new RuntimeException('Runtime JSON invalid');
        return $v;
    }
    public static function noSecrets(mixed $v,int $depth=0):void{
        if($depth>64)throw new RuntimeException('Cache depth limit');
        if(!is_array($v))return;
        foreach($v as $k=>$x){
            if(is_string($k)&&preg_match('/^(access.?token|refresh.?token|client.?secret|secret.?key|authorization|password|credential|credentials)$/iD',$k))throw new RuntimeException('Sensitive cache payload excluded');
            self::noSecrets($x,$depth+1);
        }
    }
    private static function encode(array $v):string{return json_encode($v,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);}
    private function read():array{
        $state=$this->dir('app/modules/search-engine/runtime/state');
        $portal=$this->dir('app/cache');
        $rows=['rate_scope'=>[],'rate_bucket'=>[],'circuit'=>[],'cache'=>[],'maintenance'=>[['1',0]],'shadow'=>[]];
        foreach(self::RATE as $scope){
            $rows['rate_scope'][]=[$scope];
            $f=$this->file($state,$scope,1048576,true);
            $buckets=$f===null||$f['raw']===''?[]:self::json($f['raw']);
            if(count($buckets)>8192)throw new RuntimeException('Rate bucket limit');
            foreach($buckets as $key=>$v){
                if(!is_string($key)||!preg_match('/^[a-f0-9]{64}$/D',$key)||!is_array($v)||count($v)!==2||!is_int($v['window_start']??null)||$v['window_start']<1||$v['window_start']>$this->now||!is_int($v['count']??null)||$v['count']<1||$v['count']>2147483647)throw new RuntimeException('Rate bucket invalid');
                $rows['rate_bucket'][]=[$scope,$key,$v['window_start'],$v['count']];
            }
        }
        $circuits=self::CIRCUITS;
        foreach(scandir($state)?:throw new RuntimeException('State inventory unavailable') as $name){
            if(!str_starts_with($name,'creators-circuit-')||!str_ends_with($name,'.json'))continue;
            if(!preg_match('/^creators-circuit-([a-z0-9_-]{1,12})\.json$/D',$name,$m))throw new RuntimeException('Unsupported circuit identity');
            $circuits[]=$m[1];
        }
        $circuits=array_values(array_unique($circuits));sort($circuits,SORT_STRING);
        if(count($circuits)>32)throw new RuntimeException('Circuit scope limit');
        foreach($circuits as $market){
            $scope='creators-circuit-'.$market.'.json';$f=$this->file($state,$scope,8192,true);
            $v=$f===null?['reason'=>'','open_until'=>0,'updated_at'=>0]:self::json($f['raw']);
            if(count($v)!==3||!is_string($v['reason']??null)||!is_int($v['open_until']??null)||!is_int($v['updated_at']??null)||$v['updated_at']<0||$v['updated_at']>$this->now||$v['open_until']<0||($v['open_until']===0&&$v['reason']!=='')||($v['open_until']>0&&(!in_array($v['reason'],['throttled','auth_or_access','server_error','network_error','temporary_failure'],true)||$v['updated_at']<1||$v['open_until']<=$v['updated_at'])))throw new RuntimeException('Circuit state invalid');
            $rows['circuit'][]=[$scope,$v['reason'],$v['open_until'],$v['updated_at']];
        }
        $tokens=0;$last=0;
        foreach(['creators','suggestions'] as $dirName){
            $dir=$this->dir('app/modules/search-engine/cache/'.$dirName);
            $names=scandir($dir);if($names===false||count($names)>10000)throw new RuntimeException('Cache inventory limit');
            foreach($names as $name){
                if(!str_ends_with($name,'.json'))continue;
                if(preg_match('/^creators-token-[a-f0-9]{64}\.json$/D',$name)){if($dirName!=='creators')throw new RuntimeException('Unexpected token location');$tokens++;continue;}
                if(!preg_match('/^([a-z0-9_-]+)-([a-f0-9]{64})\.json$/D',$name,$m)||!in_array($m[1],self::CACHE,true)||($dirName==='suggestions')!==($m[1]==='autocomplete'))throw new RuntimeException('Unsupported cache identity');
                $f=$this->file($dir,$name,4194304);
                $v=self::json($f['raw']);
                $logical=array_key_exists('stored_at',$v);
                $at=$logical?$v['stored_at']:$f['mtime'];
                if(count($v)!==($logical?3:2)||!array_key_exists('value',$v)||!is_int($at)||$at<1||$at>$this->now||!is_int($v['expires_at']??null)||$v['expires_at']<=$at)throw new RuntimeException('Cache envelope invalid');
                self::noSecrets($v['value']);
                // Use existing SHA-256 filename, never hash the digest again.
                $raw=self::encode(['expires_at'=>$v['expires_at'],'value'=>$v['value']]);
                $rows['cache'][]=[$m[1],$m[2],$at,$v['expires_at'],$raw,hash('sha256',$raw)];
            }
            $marker=$this->file($dir,'.cleanup-state',512,true);
            if($marker!==null&&trim($marker['raw'])!==''){
                if(!preg_match('/^([0-9]{1,12})(?: [a-zA-Z0-9._-]*)?$/D',trim($marker['raw']),$m)||(int)$m[1]>$this->now)throw new RuntimeException('Invalid maintenance marker');
                $last=max($last,(int)$m[1]);
            }
        }
        $rows['maintenance']=[['1',$last]];
        $fx=$this->file($state,'ecb-eur-rates.json',100000,true);
        if($fx!==null){
            $v=self::json($fx['raw']);$at=$v['fetched_at']??null;$date=$v['date']??null;
            $dt=is_string($date)?DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('UTC')):false;
            if(count($v)!==3||!is_int($at)||$at<1||$at>$this->now||!$dt||$dt->format('Y-m-d')!==$date||!is_array($v['rates']??null)||count($v['rates'])<10||!isset($v['rates']['GBP'])||($v['rates']['EUR']??null)!=1)throw new RuntimeException('ECB cache invalid');
            foreach($v['rates'] as $k=>$x)if(!preg_match('/^[A-Z]{3}$/D',(string)$k)||(!is_int($x)&&!is_float($x))||!is_finite((float)$x)||$x<=0||$x>1e7)throw new RuntimeException('ECB rate invalid');
            $expires=$at+6*86400;$raw=self::encode(['expires_at'=>$expires,'value'=>$v]);
            $rows['cache'][]=['ecb-eur-rates',hash('sha256','daily'),$at,$expires,$raw,hash('sha256',$raw)];
        }
        $shadowPayloads=[];
        foreach([['search:creators-budget.json','budget',$state,'creators-budget.json'],['portal-runtime-diagnostics.json','diagnostics',$portal,'portal-runtime-diagnostics.json']] as [$key,$kind,$dir,$name]){
            $f=$this->file($dir,$name,65536);
            if(!DF_PortalOperationalStateMigration::valid($key,$kind,$f['raw']))throw new RuntimeException('Operational shadow source invalid');
            $rows['shadow'][]=[$key,$kind,hash('sha256',$f['raw'])];
            $shadowPayloads[$key]=['kind'=>$kind,'raw'=>$f['raw'],'mtime'=>$f['mtime']];
        }
        foreach($rows as &$group)usort($group,static fn($a,$b)=>strcmp($a[0],$b[0])?:strcmp((string)($a[1]??''),(string)($b[1]??'')));unset($group);
        return ['rows'=>$rows,'tokens_excluded'=>$tokens,'digest'=>hash('sha256',self::encode([$rows,$tokens])),'shadow_payloads'=>$shadowPayloads];
    }
    public static function capture(string $root,int $now):array{
        if(realpath($root)!==$root||is_link($root)||$now<1||$now>PHP_INT_MAX-31536000)throw new RuntimeException('Invalid runtime source root');
        return (new self($root,$now))->read();
    }
}
