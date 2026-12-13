<?php
declare(strict_types=1);
/** Fixed-size cache coalescing locks. Stable inodes: never unlink or truncate.
 * Catalog and OAuth pools are disjoint because token refresh can be nested
 * inside a catalog request. Hash collisions serialize unrelated requests;
 * preserve the existing bounded wait and failure semantics.
 * Installation/removal requires the existing drained writer barrier.
 */
final class DF_CacheLockPool {
    public const CATALOG_SLOTS=1024;
    public const TOKEN_SLOTS=64;
    private const CATALOG=['creators-search','creators-items','creators-browse-nodes','creators-search-hold','creators-search-empty'];
    public static function slot(string $namespace,string $key):?string{
        if($namespace==='creators-token'){$group='oauth';$slots=self::TOKEN_SLOTS;}
        elseif(in_array($namespace,self::CATALOG,true)){$group='catalog';$slots=self::CATALOG_SLOTS;}
        else return null;
        $index=hexdec(substr(hash('sha256',$namespace."\0".$key),0,4))%$slots;
        return sprintf('.df-cache-%s-%04d.lock',$group,$index);
    }
    private static function same(mixed $a,mixed $b):bool{
        return is_array($a)&&is_array($b)&&($a['mode']&0170000)===0100000&&($b['mode']&0170000)===0100000&&$a['nlink']===1&&$b['nlink']===1&&$a['size']===0&&$b['size']===0&&$a['dev']===$b['dev']&&$a['ino']===$b['ino'];
    }
    public static function acquire(string $dir,string $namespace,string $key,int $waitMs,Closure $admit){
        $name=self::slot($namespace,$key);
        if($name===null||$admit()!==true||realpath($dir)!==$dir||is_link($dir)||!is_dir($dir))return null;
        $path=$dir.'/'.$name;clearstatcache(true,$path);$before=@lstat($path);
        if($before!==false&&!self::same($before,$before))return null;
        $fp=@fopen($path,'c+b');if(!$fp)return null;
        $owned=false;
        try{
            clearstatcache(true,$path);$disk=@lstat($path);$opened=fstat($fp);
            if(!self::same($disk,$opened)||($before!==false&&!self::same($before,$opened)))return null;
            // Do not change permission through a pathname that could be swapped.
            // New files are empty and the existing cache directory is protected.
            $deadline=microtime(true)+max(0,$waitMs)/1000;
            do{
                if(@flock($fp,LOCK_EX|LOCK_NB)){
                    clearstatcache(true,$path);
                    if($admit()!==true||realpath($dir)!==$dir||!self::same(@lstat($path),fstat($fp)))return null;
                    $owned=true;return $fp;
                }
                if(microtime(true)>=$deadline)break;
                usleep(20000);
            }while(microtime(true)<$deadline);
            return null;
        }finally{if(!$owned)fclose($fp);}
    }
}
