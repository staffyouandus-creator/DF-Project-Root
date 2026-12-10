<?php
declare(strict_types=1);
require_once __DIR__.'/RuntimeImportPlan.php';
/** Candidate per-file atomic publication. SQL remains authoritative throughout.
 * A failed/interrupted publication is not a successful rollback. Retry only
 * with a freshly captured SQL projection under the same exclusive fence.
 * No token, lock, config, public asset or commercial snapshot is touched. */
final class DF_RuntimeRollbackPublisher {
    private const STATE='app/modules/search-engine/runtime/state';
    private const CACHE='app/modules/search-engine/cache';
    private const PORTAL='app/cache';
    private static function dir(string $root,string $relative):string{
        if(realpath($root)!==$root||is_link($root))throw new RuntimeException('Invalid rollback root');
        $p=$root;
        foreach(explode('/',$relative) as $part){
            $p.='/'.$part;
            if(is_link($p)||!is_dir($p)||!is_readable($p)||!is_writable($p)||realpath($p)!==$p)throw new RuntimeException('Rollback directory unavailable');
        }
        return $p;
    }
    private static function allowed(string $dir,string $name):bool{
        if($dir===self::STATE)return in_array($name,[...DF_RuntimeImportPlan::RATE,'creators-budget.json','ecb-eur-rates.json'],true)||preg_match('/^creators-circuit-[a-z0-9_-]{1,12}\.json$/D',$name)===1;
        if($dir===self::PORTAL)return $name==='portal-runtime-diagnostics.json';
        if($dir===self::CACHE.'/creators'||$dir===self::CACHE.'/suggestions'){
            if($name==='.cleanup-state')return true;
            if(!preg_match('/^([a-z0-9_-]+)-[a-f0-9]{64}\.json$/D',$name,$m))return false;
            return in_array($m[1],DF_RuntimeImportPlan::CACHE,true)&&($m[1]==='autocomplete')===($dir===self::CACHE.'/suggestions');
        }
        return false;
    }
    private static function identity(string $path):?array{
        clearstatcache(true,$path);$st=@lstat($path);
        if($st===false){
            $names=scandir(dirname($path));if($names===false||in_array(basename($path),$names,true))throw new RuntimeException('Rollback target unavailable');
            return null;
        }
        if(($st['mode']&0170000)!==0100000||$st['nlink']!==1)throw new RuntimeException('Rollback target identity invalid');
        return $st;
    }
    private static function same(?array $a,?array $b):bool{
        if($a===null||$b===null)return $a===$b;
        foreach(['dev','ino','size','mtime','ctime','nlink','mode'] as $k)if($a[$k]!==$b[$k])return false;
        return true;
    }
    private static function inventory(string $root):array{
        $out=[];
        foreach([self::STATE,self::PORTAL,self::CACHE.'/creators',self::CACHE.'/suggestions'] as $dir){
            $abs=self::dir($root,$dir);
            $names=scandir($abs);if($names===false||count($names)>10000)throw new RuntimeException('Rollback inventory unavailable');
            foreach($names as $name){
                if(self::allowed($dir,$name))$out[$dir.'/'.$name]=self::identity($abs.'/'.$name);
                elseif(str_starts_with($dir,self::CACHE.'/')&&str_ends_with($name,'.json')&&!($dir===self::CACHE.'/creators'&&preg_match('/^creators-token-[a-f0-9]{64}\.json$/D',$name)))throw new RuntimeException('Unknown cache file; rollback refused');
            }
        }
        ksort($out,SORT_STRING);return $out;
    }
    private static function verifyFile(string $path,array $file):void{
        $st=self::identity($path);
        // Physical mtime is no longer the logical state. The published cache
        // envelope carries stored_at; other domains carry their time in bytes.
        // Shadow bytes and SQL metadata remain unchanged by publication.
        if($st===null||$st['size']!==strlen($file['raw'])||$st['mtime']<1||$st['mtime']>time())throw new RuntimeException('Rollback file metadata differs');
        $raw=file_get_contents($path);
        if($raw!==$file['raw']||!self::same($st,self::identity($path)))throw new RuntimeException('Rollback file content differs');
    }
    public static function publish(string $root,array $files,Closure $admit):array{
        if($admit()!==true)throw new RuntimeException('Rollback publication denied');
        DF_PortalWriterBarrier::assertExclusive($root);
        if(count($files)>2000)throw new RuntimeException('Rollback file count limit');
        $old=self::inventory($root);$bytes=0;$now=time();
        // Preflight every target before the first change. Do not write arbitrary paths.
        foreach($files as $rel=>$file){
            if(!is_string($rel)||!self::allowed(dirname($rel),basename($rel))||!is_array($file)||array_keys($file)!==['raw','mtime']||!is_string($file['raw'])||!is_int($file['mtime'])||$file['mtime']<1||$file['mtime']>$now||strlen($file['raw'])>4194304||($bytes+=strlen($file['raw']))>16777216)throw new RuntimeException('Invalid rollback publication plan');
            self::dir($root,dirname($rel));
            if(!self::same($old[$rel]??null,self::identity($root.'/'.$rel)))throw new RuntimeException('Rollback target changed');
        }
        $written=0;$removed=0;
        foreach($files as $rel=>$file){
            if($admit()!==true)throw new RuntimeException('Rollback publication denied');
            DF_PortalWriterBarrier::assertExclusive($root);
            $dir=self::dir($root,dirname($rel));$path=$root.'/'.$rel;
            if(!self::same($old[$rel]??null,self::identity($path)))throw new RuntimeException('Rollback target changed');
            $tmp=$dir.'/.df-runtime-restore-'.bin2hex(random_bytes(16)).'.tmp';
            $fp=@fopen($tmp,'xb');if(!$fp)throw new RuntimeException('Rollback temp unavailable');
            try{
                if(!chmod($tmp,0600))throw new RuntimeException('Rollback temp permissions failed');
                $raw=$file['raw'];$len=strlen($raw);$off=0;
                while($off<$len){$n=fwrite($fp,substr($raw,$off));if($n===false||$n===0)throw new RuntimeException('Rollback temp write failed');$off+=$n;}
                if(!fflush($fp)||(function_exists('fsync')&&!fsync($fp)))throw new RuntimeException('Rollback temp flush failed');
                fclose($fp);$fp=null;
                // No touch()/backdating dependency on shared hosting.
                self::verifyFile($tmp,$file);
                if($admit()!==true||!self::same($old[$rel]??null,self::identity($path)))throw new RuntimeException('Rollback publication changed');
                if(!rename($tmp,$path))throw new RuntimeException('Rollback replacement failed');
                self::verifyFile($path,$file);$written++;
            }finally{
                if(is_resource($fp))fclose($fp);
                if(is_file($tmp)&&!is_link($tmp))@unlink($tmp);
            }
        }
        // Remove stale ordinary cache and closed circuit files, not private tokens or locks.
        foreach(array_diff_key($old,$files) as $rel=>$st){
            if($admit()!==true)throw new RuntimeException('Rollback publication denied');
            DF_PortalWriterBarrier::assertExclusive($root);
            self::dir($root,dirname($rel));$path=$root.'/'.$rel;
            if(!self::same($st,self::identity($path))||!unlink($path)||self::identity($path)!==null)throw new RuntimeException('Rollback stale file removal failed');
            $removed++;
        }
        if($admit()!==true)throw new RuntimeException('Rollback publication denied');
        $actual=self::inventory($root);$expected=array_keys($files);sort($expected,SORT_STRING);
        if(array_keys($actual)!==$expected)throw new RuntimeException('Rollback publication inventory differs');
        foreach($files as $rel=>$file)self::verifyFile($root.'/'.$rel,$file);
        return ['written'=>$written,'removed'=>$removed];
    }
}
