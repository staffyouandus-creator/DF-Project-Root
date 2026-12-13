<?php
declare(strict_types=1);
/** Read-only preflight for the optional public-page cache cutover.
 * Reports counts and timestamps only; never emits cache payloads/paths.
 * Requires a stable exclusive writer fence for any later activation.
 * A fresh, corrupt, unrecognized or unreadable cache must block a drain. */
final class DF_PublicPageCacheDrain {
    private const MAX_FILES=2000;
    private const MAX_FILE_BYTES=2097152;
    private const MAX_TOTAL=16777216;
    private const MAX_AGE=86400;
    private static function same(array $a,array $b):bool{
        foreach(['dev','ino','mode','nlink','size','mtime','ctime'] as $k)if($a[$k]!==$b[$k])return false;
        return true;
    }
    private static function ls(string $path):array{
        $list=scandir($path);
        if($list===false)throw new RuntimeException('Cache inventory unavailable');
        $list=array_values(array_diff($list,['.','..']));
        sort($list,SORT_STRING);
        if(count($list)>self::MAX_FILES)throw new RuntimeException('Cache inventory limit');
        return $list;
    }
    public static function inspect(string $root,int $now):array{
        if(realpath($root)!==$root||!is_dir($root)||is_link($root)||$now<1||$now>PHP_INT_MAX-self::MAX_AGE-1)throw new InvalidArgumentException('Invalid cache preflight context');
        $parent=$root;
        foreach(['app','modules','search-engine','runtime','state'] as $part){
            $parent.='/'.$part;
            if(realpath($parent)!==$parent||is_link($parent)||!is_dir($parent)||!is_readable($parent)||!is_executable($parent))throw new RuntimeException('Cache parent unavailable');
        }
        $dir=$parent.'/public-pages';clearstatcache(true,$dir);$state=@lstat($dir);
        if($state===false){
            $names=scandir($parent);
            if($names===false||in_array('public-pages',$names,true))throw new RuntimeException('Cache directory unavailable');
            return ['state'=>'absent','files'=>0,'fresh'=>0,'bytes'=>0,'drained'=>true,'not_before'=>null];
        }
        if(realpath($dir)!==$dir||is_link($dir)||!is_dir($dir)||!is_readable($dir)||!is_executable($dir))throw new RuntimeException('Cache directory invalid');
        $names=self::ls($dir);$total=0;$fresh=0;$until=null;$observations=[];
        foreach($names as $name){
            if(!preg_match('/^[a-f0-9]{64}\.json$/D',$name))throw new RuntimeException('Unrecognized cache entry; drain not confirmed');
            $path=$dir.'/'.$name;clearstatcache(true,$path);$st=@lstat($path);
            if(!$st||($st['mode']&0170000)!==0100000||$st['nlink']!==1||$st['size']<1||$st['size']>self::MAX_FILE_BYTES||($total+=$st['size'])>self::MAX_TOTAL)throw new RuntimeException('Cache entry identity or size invalid');
            $fp=@fopen($path,'rb');if(!$fp)throw new RuntimeException('Cache entry unavailable');
            try{
                $a=fstat($fp);$raw=stream_get_contents($fp,self::MAX_FILE_BYTES+1);
                rewind($fp);$again=stream_get_contents($fp,self::MAX_FILE_BYTES+1);
                $b=fstat($fp);clearstatcache(true,$path);$c=@lstat($path);
                if(!$a||!$b||!$c||!self::same($st,$a)||!self::same($a,$b)||!self::same($b,$c)||!is_string($raw)||strlen($raw)!==$st['size']||$again!==$raw)throw new RuntimeException('Cache entry changed during inspection');
            }finally{fclose($fp);}
            $v=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            if(!is_array($v)||array_keys($v)!==['at','data']||!is_int($v['at'])||$v['at']<1||$v['at']>$now||!is_array($v['data']))throw new RuntimeException('Cache envelope invalid; drain not confirmed');
            // Unknown identity hashes cannot reliably distinguish a robots rule
            // from an offer or cooldown. Use the longest original TTL for all.
            if($now-$v['at']<=self::MAX_AGE){$fresh++;$until=max($until??0,$v['at']+self::MAX_AGE+1);}
            $observations[$name]=$st;
        }
        if(self::ls($dir)!==$names)throw new RuntimeException('Cache inventory changed');
        foreach($observations as $name=>$before){
            clearstatcache(true,$dir.'/'.$name);$after=@lstat($dir.'/'.$name);
            if(!$after||!self::same($before,$after))throw new RuntimeException('Cache changed during inspection');
        }
        clearstatcache(true,$dir);$end=@lstat($dir);
        if(!$end||!self::same($state,$end))throw new RuntimeException('Cache directory changed');
        return ['state'=>$names?($fresh?'fresh':'expired_only'):'empty','files'=>count($names),'fresh'=>$fresh,'bytes'=>$total,'drained'=>$fresh===0,'not_before'=>$until];
    }
}
