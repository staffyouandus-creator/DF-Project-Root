<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
require_once __DIR__.'/RuntimeSqlAccess.php';
require_once __DIR__.'/PortalWriterBarrier.php';
require_once __DIR__.'/DiscoveryPersistence.php';
require_once __DIR__.'/PortalOperationalStateMigration.php';
/** Read-only comparison of the seven observed residual state/registry categories.
 * No removal, no projection, no replay, no arbitrary filename or SQL input.
 * A difference is not proof of data loss: authoritative SQL evolves over time. */
final class DF_LegacyStateReconciliation {
    private const STATE='app/modules/search-engine/runtime/state';
    private const PORTAL='app/cache';
    private const MAX_TOTAL=16777216;
    private const MAX_ENTRIES=10000;
    private DF_RuntimeAuthority $runtime;
    private DF_DiscoveryPersistence $discovery;
    private int $bytes=0;
    public function __construct(private string $root,private PDO $pdo,private Closure $authorize){
        if(realpath($root)!==$root||is_link($root)||$pdo->getAttribute(PDO::ATTR_DRIVER_NAME)!=='mysql'||(int)$pdo->getAttribute(PDO::ATTR_ERRMODE)!==PDO::ERRMODE_EXCEPTION||$pdo->getAttribute(PDO::ATTR_PERSISTENT)||$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES)||!$pdo->getAttribute(PDO::ATTR_AUTOCOMMIT)||$pdo->inTransaction())throw new LogicException('Invalid observation context');
        $connect=static fn()=>$pdo;
        $this->runtime=new DF_RuntimeAuthority($root,$connect,static fn()=>false);
        $this->discovery=new DF_DiscoveryPersistence($root,$connect,static fn()=>false);
    }
    private function guard(int $actor):array{
        DF_PortalWriterBarrier::assertExclusive($this->root);
        if($actor<1||($this->authorize)($actor)!==true||$this->pdo->inTransaction())throw new RuntimeException('Observation denied');
        $a=$this->runtime->observe();
        if($a['mode']!=='mysql'||$this->discovery->observe()!=='mysql')throw new RuntimeException('SQL authorities not confirmed');
        return $a;
    }
    private function dir(string $relative):string{
        $p=$this->root;
        foreach(explode('/',$relative) as $part){
            $p.='/'.$part;clearstatcache(true,$p);
            if(is_link($p)||!is_dir($p)||!is_readable($p)||realpath($p)!==$p)throw new RuntimeException('State directory unavailable');
        }
        return $p;
    }
    private static function same(array $a,array $b):bool{
        foreach(['dev','ino','size','mtime','ctime','mode','nlink'] as $k)if($a[$k]!==$b[$k])return false;
        return true;
    }
    private function read(string $path,int $limit,int $now):array{
        clearstatcache(true,$path);$st=@lstat($path);
        if(!$st||($st['mode']&0170000)!==0100000||$st['nlink']!==1||$st['size']>$limit||$st['mtime']<1||$st['mtime']>$now||($this->bytes+=$st['size'])>self::MAX_TOTAL)throw new RuntimeException('State identity invalid');
        $f=@fopen($path,'rb');if(!$f)throw new RuntimeException('State unreadable');
        try{
            $a=fstat($f);$raw=stream_get_contents($f,$limit+1);rewind($f);$again=stream_get_contents($f,$limit+1);
            $b=fstat($f);clearstatcache(true,$path);$c=@lstat($path);
            if(!$a||!$b||!$c||!self::same($st,$a)||!self::same($a,$b)||!self::same($b,$c)||!is_string($raw)||strlen($raw)!==$st['size']||$again!==$raw)throw new RuntimeException('State changed');
            return ['raw'=>$raw,'mtime'=>$st['mtime'],'bytes'=>$st['size']];
        }finally{fclose($f);}
    }
    private function rows(string $sql,array $args=[]):array{
        $q=$this->pdo->prepare($sql);
        if(!$q||!$q->execute($args))throw new RuntimeException('State SQL unavailable');
        try{return $q->fetchAll(PDO::FETCH_ASSOC);}finally{$q->closeCursor();}
    }
    private function one(string $sql,array $args):?array{
        $r=$this->rows($sql,$args);
        if(count($r)>1)throw new RuntimeException('Duplicate SQL state');
        return $r[0]??null;
    }
    private static function json(string $raw):array{
        $r=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
        if(!is_array($r))throw new RuntimeException('Invalid state JSON');
        DF_RuntimeImportPlan::noSecrets($r);
        return $r;
    }
    private static function digest(array $row,int $max):string{
        $raw=$row['payload']??null;$hash=$row['payload_sha256']??null;
        if(!is_string($raw)||strlen($raw)>$max||!is_string($hash)||!hash_equals(hash('sha256',$raw,true),$hash))throw new RuntimeException('SQL state integrity invalid');
        return $raw;
    }
    private static function integer(mixed $v):int{
        if(!is_int($v)&&(!is_string($v)||!preg_match('/^[0-9]{1,18}$/D',$v)))throw new RuntimeException('SQL integer invalid');
        $n=(int)$v;if($n<0||(string)$n!==(string)$v)throw new RuntimeException('SQL integer invalid');
        return $n;
    }
    private static function outcome(mixed $local,mixed $sql):string{return $local===$sql?'equal':'different_sql_authoritative';}
    private function rate(string $name,string $raw,int $now):string{
        $local=$raw===''?[]:self::json($raw);
        if(count($local)>8192)throw new RuntimeException('Rate limit');
        $normalized=[];
        foreach($local as $hash=>$v){
            if(!is_string($hash)||!preg_match('/^[a-f0-9]{64}$/D',$hash)||!is_array($v)||count($v)!==2||!is_int($v['window_start']??null)||!is_int($v['count']??null)||$v['window_start']<1||$v['window_start']>$now||$v['count']<1||$v['count']>2147483647)throw new RuntimeException('Rate state invalid');
            $normalized[$hash]=[$v['window_start'],$v['count']];
        }
        if(!$this->one('SELECT scope FROM df_runtime_rate_scope WHERE scope=?',[$name]))return 'missing_sql';
        $rows=$this->rows('SELECT LOWER(HEX(client_hash)) AS k,window_start,requests FROM df_runtime_rate_bucket WHERE scope=? LIMIT 8193',[$name]);
        if(count($rows)>8192)throw new RuntimeException('SQL rate limit');
        $sql=[];
        foreach($rows as $r){
            $k=$r['k'];$at=self::integer($r['window_start']);$count=self::integer($r['requests']);
            if(!is_string($k)||!preg_match('/^[a-f0-9]{64}$/D',$k)||isset($sql[$k])||$at<1||$at>$now||$count<1||$count>2147483647)throw new RuntimeException('SQL rate invalid');
            $sql[$k]=[$at,$count];
        }
        ksort($normalized,SORT_STRING);ksort($sql,SORT_STRING);
        return self::outcome($normalized,$sql);
    }
    private static function circuitValue(array $v,int $now,bool $sql):array{
        $reason=$v['reason']??null;$until=$v['open_until']??null;$at=$v['updated_at']??null;
        if($sql){$until=self::integer($until);$at=self::integer($at);}
        if(count($v)!==3||!is_string($reason)||!is_int($until)||!is_int($at)||$at<0||$at>$now||$until<0||($until===0&&$reason!=='')||($until>0&&(!in_array($reason,['throttled','auth_or_access','server_error','network_error','temporary_failure'],true)||$at<1||$until<=$at)))throw new RuntimeException('Circuit state invalid');
        return [$reason,$until,$at];
    }
    private function circuit(string $name,string $raw,int $now):string{
        $local=self::circuitValue(self::json($raw),$now,false);
        $r=$this->one('SELECT reason,open_until,updated_at FROM df_runtime_circuit WHERE scope=?',[$name]);
        return $r===null?'missing_sql':self::outcome($local,self::circuitValue($r,$now,true));
    }
    private static function fxValue(array $v,int $now):array{
        $at=$v['fetched_at']??null;$date=$v['date']??null;
        $dt=is_string($date)?DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('UTC')):false;
        if(count($v)!==3||!is_int($at)||$at<1||$at>$now||!$dt||$dt->format('Y-m-d')!==$date||!is_array($v['rates']??null)||count($v['rates'])<10||!isset($v['rates']['GBP'])||($v['rates']['EUR']??null)!=1)throw new RuntimeException('FX state invalid');
        $rates=$v['rates'];
        foreach($rates as $k=>$x)if(!preg_match('/^[A-Z]{3}$/D',(string)$k)||(!is_int($x)&&!is_float($x))||!is_finite((float)$x)||$x<=0||$x>1e7)throw new RuntimeException('FX rate invalid');
        ksort($rates,SORT_STRING);return ['fetched_at'=>$at,'date'=>$date,'rates'=>$rates];
    }
    private function fx(string $raw,int $now):string{
        $local=self::fxValue(self::json($raw),$now);
        $r=$this->one('SELECT stored_at,expires_at,CASE WHEN OCTET_LENGTH(payload)<=100000 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_api_cache WHERE namespace=? AND key_hash=?',['ecb-eur-rates',hash('sha256','daily',true)]);
        if($r===null)return 'missing_sql';
        $v=self::json(self::digest($r,100000));$at=self::integer($r['stored_at']);$expires=self::integer($r['expires_at']);
        if(array_keys($v)!==['expires_at','value']||$v['expires_at']!==$expires||$expires!==$at+6*86400||!is_array($v['value']))throw new RuntimeException('SQL FX envelope invalid');
        $actual=self::fxValue($v['value'],$now);
        if($actual['fetched_at']!==$at)throw new RuntimeException('SQL FX time invalid');
        return self::outcome($local,$actual);
    }
    private function operational(string $key,string $kind,string $raw,int $now):string{
        if(!DF_PortalOperationalStateMigration::valid($key,$kind,$raw))throw new RuntimeException('Legacy operational state invalid');
        $r=$this->one('SELECT kind,file_mtime,copied_at,CASE WHEN OCTET_LENGTH(payload)<=65536 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_cache_operational_state WHERE state_key=?',[$key]);
        if($r===null)return 'missing_sql';
        $sql=self::digest($r,65536);$at=self::integer($r['file_mtime']);$copied=self::integer($r['copied_at']);
        if($r['kind']!==$kind||$at<1||$at>$now||$copied<1||$copied>$now||!DF_PortalOperationalStateMigration::valid($key,$kind,$sql))throw new RuntimeException('SQL operational state invalid');
        return self::outcome($raw,$sql);
    }
    private function registry(string $domain,string $raw):string{
        $local=DF_SqlDiscoveryRegistry::canonical($domain,self::json($raw));
        $r=$this->one('SELECT revision,CASE WHEN OCTET_LENGTH(payload)<=2097152 THEN payload ELSE NULL END AS payload,payload_sha256 FROM df_discovery_registry WHERE domain=?',[$domain]);
        if($r===null)return 'missing_sql';
        if(self::integer($r['revision'])<1)throw new RuntimeException('SQL registry revision invalid');
        $sql=DF_SqlDiscoveryRegistry::canonical($domain,self::json(self::digest($r,2097152)));
        return self::outcome($local,$sql);
    }
    /** Redacted per-file classification of an explicit, fixed state allowlist.
     * No hashes, keys, payloads or exceptions are returned. */
    public function observe(int $actor):array{
        $a=$this->guard($actor);$this->bytes=0;$now=time();$report=[];$seen=0;
        $counts=array_fill_keys(['equal','different_sql_authoritative','missing_sql','unconfirmed'],0);
        foreach([self::STATE,self::PORTAL] as $rel){
            $dir=$this->dir($rel);
            foreach(new DirectoryIterator($dir) as $entry){
                if($entry->isDot())continue;
                if(++$seen>self::MAX_ENTRIES)throw new RuntimeException('State inventory limit');
                $name=$entry->getFilename();$kind=null;$limit=65536;
                if($rel===self::PORTAL){if($name==='portal-runtime-diagnostics.json')$kind='diagnostics';}
                elseif(in_array($name,DF_RuntimeImportPlan::RATE,true)){$kind='rate';$limit=1048576;}
                elseif(preg_match('/^creators-circuit-[a-z0-9_-]{1,12}\.json$/D',$name)){$kind='circuit';$limit=8192;}
                elseif($name==='creators-budget.json')$kind='budget';
                elseif($name==='ecb-eur-rates.json'){$kind='fx';$limit=100000;}
                elseif($name==='creators-browse-nodes.json'||$name==='creators-capabilities.json'){$kind='registry';$limit=2097152;}
                if($kind===null)continue;
                if(count($report)>=64)throw new RuntimeException('State count limit');
                $size=0;
                try{
                    $f=$this->read($dir.'/'.$name,$limit,$now);$size=$f['bytes'];$raw=$f['raw'];
                    $status=match($kind){
                        'rate'=>$this->rate($name,$raw,$now),
                        'circuit'=>$this->circuit($name,$raw,$now),
                        'fx'=>$this->fx($raw,$now),
                        'budget'=>$this->operational('search:creators-budget.json','budget',$raw,$now),
                        'diagnostics'=>$this->operational('portal-runtime-diagnostics.json','diagnostics',$raw,$now),
                        'registry'=>$this->registry($name==='creators-browse-nodes.json'?'browse_nodes':'marketplace_capabilities',$raw)
                    };
                }catch(Throwable){$status='unconfirmed';}
                $counts[$status]++;$report[$name]=['kind'=>$kind,'status'=>$status,'bytes'=>$size];
            }
        }
        if($a!==$this->guard($actor))throw new RuntimeException('Authority observation changed');
        ksort($report,SORT_STRING);
        return ['status'=>'observed','complete'=>$counts['unconfirmed']===0,'revision'=>$a['revision'],'files'=>count($report),'counts'=>$counts,'rows'=>$report,'deletion_authorized'=>false];
    }
}
