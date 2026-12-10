<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
/** Internal candidate projection only: no filesystem mutation, authority change,
 * HTTP response or token export. All paths are fixed or narrowly allowlisted.
 * The caller must fence writers and lock the SQL snapshot. */
final class DF_RuntimeRollbackProjection {
    private const STATE='app/modules/search-engine/runtime/state/';
    private const CACHE='app/modules/search-engine/cache/';
    private const MAX_BYTES=16777216;
    private const MAX_FILES=2000;
    private static function encode(mixed $value):string{
        return json_encode($value,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
    }
    private static function hashOk(string $hash):bool{return preg_match('/^[a-f0-9]{64}$/D',$hash)===1;}
    private static function fail():void{throw new RuntimeException('SQL runtime cannot be projected safely');}
    public static function build(array $rows,array $shadow,int $now):array{
        if($now<1||$now>PHP_INT_MAX-31536000||array_keys($rows)!==['rate_scope','rate_bucket','circuit','cache','maintenance'])self::fail();
        $files=[];$bytes=0;$closed=[];$buckets=[];$circuits=[];
        $add=static function(string $path,string $raw,int $mtime,int $limit)use(&$files,&$bytes,$now):void{
            if(isset($files[$path])||strlen($raw)>$limit||$mtime<1||$mtime>$now||count($files)>=self::MAX_FILES||($bytes+=strlen($raw))>self::MAX_BYTES)self::fail();
            $files[$path]=['raw'=>$raw,'mtime'=>$mtime];
        };
        $expected=DF_RuntimeImportPlan::RATE;sort($expected,SORT_STRING);
        if(array_column($rows['rate_scope'],0)!==$expected)self::fail();
        foreach($expected as $scope)$buckets[$scope]=[];
        foreach($rows['rate_bucket'] as [$scope,$hash,$start,$count]){
            if(!isset($buckets[$scope])||!self::hashOk($hash)||isset($buckets[$scope][$hash])||count($buckets[$scope])>=8192||$start<1||$start>$now||$count<1||$count>2147483647)self::fail();
            $buckets[$scope][$hash]=['window_start'=>$start,'count'=>$count];
        }
        foreach($buckets as $scope=>$items)$add(self::STATE.$scope,self::encode($items),$now,1048576);
        if(count($rows['circuit'])>32)self::fail();
        foreach($rows['circuit'] as [$scope,$reason,$until,$at]){
            if(!preg_match('/^creators-circuit-([a-z0-9_-]{1,12})\.json$/D',$scope,$m)||isset($circuits[$m[1]])||$at<0||$at>$now||$until<0||($until===0&&$reason!=='')||($until>0&&(!in_array($reason,['throttled','auth_or_access','server_error','network_error','temporary_failure'],true)||$at<1||$until<=$at)))self::fail();
            $circuits[$m[1]]=true;
            // Legacy clear unlinks the file. Do not invent a JSON tombstone.
            // Nonzero SQL clear timestamp requires explicit semantic parity handling.
            if($until===0){if($at!==0)$closed[]=$scope;if(!in_array($m[1],DF_RuntimeImportPlan::CIRCUITS,true))$closed[]=$scope;continue;}
            $add(self::STATE.$scope,self::encode(['reason'=>$reason,'open_until'=>$until,'updated_at'=>$at]),$at,8192);
        }
        foreach(DF_RuntimeImportPlan::CIRCUITS as $market)if(!isset($circuits[$market]))self::fail();
        foreach($rows['cache'] as [$ns,$key,$stored,$expires,$raw,$digest]){
            if(!self::hashOk($key)||!is_string($raw)||!self::hashOk($digest)||!hash_equals($digest,hash('sha256',$raw))||$stored<1||$stored>$now||$expires<=$stored||strlen($raw)>4194304)self::fail();
            $v=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
            if(!is_array($v)||array_keys($v)!==['expires_at','value']||$v['expires_at']!==$expires||self::encode($v)!==$raw)self::fail();
            DF_RuntimeImportPlan::noSecrets($v['value']);
            if($ns==='ecb-eur-rates'){
                $fx=$v['value'];$date=$fx['date']??null;
                $dt=is_string($date)?DateTimeImmutable::createFromFormat('!Y-m-d',$date,new DateTimeZone('UTC')):false;
                if($key!==hash('sha256','daily')||!is_array($fx)||count($fx)!==3||($fx['fetched_at']??null)!==$stored||$expires!==$stored+6*86400||!$dt||$dt->format('Y-m-d')!==$date||!is_array($fx['rates']??null)||count($fx['rates'])<10||!isset($fx['rates']['GBP'])||($fx['rates']['EUR']??null)!=1)self::fail();
                foreach($fx['rates'] as $k=>$x)if(!preg_match('/^[A-Z]{3}$/D',(string)$k)||(!is_int($x)&&!is_float($x))||!is_finite((float)$x)||$x<=0||$x>1e7)self::fail();
                $add(self::STATE.'ecb-eur-rates.json',self::encode($fx),$stored,100000);
            }else{
                if(!in_array($ns,DF_RuntimeImportPlan::CACHE,true))self::fail();
                $dir=$ns==='autocomplete'?'suggestions/':'creators/';
                // AlterVista may not allow backdating files. Preserve the
                // SQL response timestamp in the legacy envelope itself.
                $legacy=self::encode(['expires_at'=>$expires,'value'=>$v['value'],'stored_at'=>$stored]);
                $add(self::CACHE.$dir.$ns.'-'.$key.'.json',$legacy,$stored,4194304);
            }
        }
        if(count($rows['maintenance'])!==1||$rows['maintenance'][0][0]!=='1')self::fail();
        $last=$rows['maintenance'][0][1];if($last<0||$last>$now)self::fail();
        if($last>0)foreach(['creators/','suggestions/'] as $dir)$add(self::CACHE.$dir.'.cleanup-state',(string)$last,$last,512);
        $expectedShadow=['search:creators-budget.json'=>['budget',self::STATE.'creators-budget.json'],'portal-runtime-diagnostics.json'=>['diagnostics','app/cache/portal-runtime-diagnostics.json']];
        if(count($shadow)!==count($expectedShadow))self::fail();
        foreach($expectedShadow as $key=>[$kind,$path]){
            $r=$shadow[$key]??null;
            if(!is_array($r)||count($r)!==4||$r[0]!==$kind||!is_string($r[1])||!self::hashOk($r[2])||!hash_equals($r[2],hash('sha256',$r[1]))||!DF_PortalOperationalStateMigration::valid($key,$kind,$r[1]))self::fail();
            $add($path,$r[1],$r[3],65536);
        }
        ksort($files,SORT_STRING);$closed=array_values(array_unique($closed));sort($closed,SORT_STRING);
        return ['files'=>$files,'bytes'=>$bytes,'closed_circuit_parity_blockers'=>count($closed),'counts'=>array_map('count',$rows)];
    }
}
