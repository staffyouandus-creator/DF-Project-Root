<?php
declare(strict_types=1);
require_once __DIR__.'/PortalAuthorityMode.php';
require_once __DIR__.'/PortalBusinessLockOwner.php';
/** SQL-first rollback replica. Invoked only after a confirmed commit, while
 * the canonical per-key SQL lock is still held. Never reads files for a
 * business decision; failed replication never authorizes switching to file.
 * Market stamp must be written on the held physical inode, not renamed. */
final class DF_PortalSqlFileReplica {
    private static function regular(mixed $s):bool {return is_array($s)&&($s['mode']&0170000)===0100000&&$s['nlink']===1;}
    private static function same(array $a,array $b):bool {foreach(['dev','ino','size','mtime','ctime','nlink'] as $k)if($a[$k]!==$b[$k])return false;return true;}
    private static function stat(string $path):array|false {clearstatcache(true,$path);return @lstat($path);}
    /** Atomic replica replacement; refuse linked or changing destinations.
     * All legitimate writers must be fenced by the caller's lock. */
    public static function replace(string $dir,string $key,string $raw,int $mtime):void {
        if(realpath($dir)!==$dir||is_link($dir)||!is_writable($dir)||$key!==basename($key)||$mtime<=0||$mtime>time()||$raw===''||strlen($raw)>4194304)throw new RuntimeException('Replica destination unavailable');
        $path=$dir.'/'.$key;$before=self::stat($path);
        if($before!==false&&!self::regular($before))throw new RuntimeException('Replica path invalid');
        // Exclusive creation in the canonical destination directory, as used
        // for the residual archive. No tempnam fallback or secondary flock.
        $tmp=null;$fp=null;$owned=false;$phase='create';$created=null;
        try{
            $tmp=$dir.'/df-sql-replica-'.bin2hex(random_bytes(16));
            $fp=@fopen($tmp,'x+b');
            if(!is_resource($fp))throw new RuntimeException('Replica temporary creation failed');
            $owned=true;$created=fstat($fp);
            if(!self::regular($created)||!self::regular($disk=self::stat($tmp))||$created['dev']!==$disk['dev']||$created['ino']!==$disk['ino'])throw new RuntimeException('Replica temporary inode invalid');
            $phase='permissions';if(!chmod($tmp,0600))throw new RuntimeException('Replica permissions failed');
            $phase='write';if(fwrite($fp,$raw)!==strlen($raw)||!fflush($fp))throw new RuntimeException('Replica write failed');
            // The logical generation is in SQL and the payload; the host owns physical mtime.
            $phase='timestamp';
            $phase='sync';if(function_exists('fsync')&&!fsync($fp))throw new RuntimeException('Replica sync failed');
            $phase='staging';$stage=self::stat($tmp);$held=fstat($fp);
            if(!self::regular($stage)||!self::regular($held)||!self::same($stage,$held)||$created['dev']!==$stage['dev']||$created['ino']!==$stage['ino']||$stage['size']!==strlen($raw)||($stage['mtime']<=0||$stage['mtime']>time())||!hash_equals(hash('sha256',$raw),hash_file('sha256',$tmp)))throw new RuntimeException('Replica staging failed');
            fclose($fp);$fp=null;
            $phase='generation';$current=self::stat($path);if(($before===false)!==($current===false)||($before!==false&&(!self::regular($current)||!self::same($before,$current)))||!self::regular($stagedNow=self::stat($tmp))||!self::same($stage,$stagedNow))throw new RuntimeException('Replica generation changed');
            $phase='publish';if(!rename($tmp,$path))throw new RuntimeException('Replica publish failed');$owned=false;$tmp=null;
            $phase='readback';$after=self::stat($path);if(!self::regular($after)||$after['dev']!==$stage['dev']||$after['ino']!==$stage['ino']||$after['mtime']!==$stage['mtime']||$after['size']!==strlen($raw)||!hash_equals(hash('sha256',$raw),hash_file('sha256',$path)))throw new RuntimeException('Replica readback failed');
        }catch(Throwable $e){throw new RuntimeException('R16 replica '.$phase,0,$e);}
        finally{
            if(is_resource($fp))fclose($fp);
            if($owned&&is_string($tmp)&&self::regular($created)&&self::regular($left=self::stat($tmp))&&$created['dev']===$left['dev']&&$created['ino']===$left['ino'])@unlink($tmp);
        }
    }
    /** Null is an explicit confirmed deletion of the Natale marker only. */
    public static function state(string $root,string $key,?DF_PortalSqlStateValue $value):void {
        $dir=realpath($root.'/app/cache');$kind=DF_PortalOperationalStateMigration::kind($key);
        if($dir===false||is_link($root.'/app/cache')||!DF_PortalAuthorityMode::authoritativeKind($kind))throw new RuntimeException('Replica key not supported');
        $path=$dir.'/'.$key;
        if($value===null){
            if($kind!=='keyword'||!DF_PortalBusinessLockOwner::ownsPath($dir.'/portal-collection-v3-natale.json.lock'))throw new RuntimeException('Replica deletion not authorized');
            $st=self::stat($path);if($st===false)return;
            if(!self::regular($st)||!unlink($path)||self::stat($path)!==false)throw new RuntimeException('Replica deletion unconfirmed');return;
        }
        if($value->key!==$key||$value->kind!==$kind||!DF_PortalOperationalStateMigration::valid($key,$kind,$value->payload))throw new RuntimeException('Replica payload invalid');
        if($kind==='market_stamp'){
            DF_PortalBusinessLockOwner::replicateStamp($path,$value->payload,$value->mtime);
            return;
        }
        self::replace($dir,$key,$value->payload,$value->mtime);
    }
}
