<?php
declare(strict_types=1);
require_once __DIR__.'/PortalWriterAdmission.php';
/** Best-effort bounded diagnostics, not a transaction journal. No payloads, keys,
 * identities, exception text or secrets. The file remains authoritative; SQL is a shadow copy. */
final class DF_PortalRuntimeDiagnostics {
    public const EVENTS=[
        'snapshot_write_ok','snapshot_write_failed','snapshot_write_skipped','snapshot_rejected',
        'snapshot_purge_ok','snapshot_purge_failed','snapshot_purge_skipped','snapshot_read_failed','snapshot_probe_failed',
        'state_copy_ok','state_copy_failed','state_copy_skipped','state_release_failed',
        'guard_acquired','guard_busy','guard_failed','guard_skipped','guard_rejected','guard_released','guard_release_failed',
    ];
    private const MARKETS=['IT','DE','FR','ES','UK','NL','PL'];
    private const MAX_BYTES=32768;
    private static array $pending=[];
    private static bool $registered=false;
    public static function record(string $event,?string $market=null): void {
        if(!defined('DF_ROOT')||!in_array($event,self::EVENTS,true))return;
        try{
            $key=$event;
            if($event==='snapshot_write_ok'&&in_array($market,self::MARKETS,true))$key.=':'.$market;
            $row=self::$pending[$key]??['count'=>0,'at'=>0];
            $row['count']++;$row['at']=time();self::$pending[$key]=$row;
            if(!self::$registered){self::$registered=true;register_shutdown_function(static function():void{
                try{if(!self::persist(DF_ROOT.'/app/cache',self::$pending))error_log('DealFinder runtime diagnostics not persisted');}catch(Throwable $e){error_log('DealFinder runtime diagnostics not persisted');}
                self::$pending=[];
            });}
        }catch(Throwable $e){/* Telemetry cannot change runtime decisions. */}
    }
    private static function keys(): array {return array_merge(self::EVENTS,array_map(static fn($m)=>'snapshot_write_ok:'.$m,self::MARKETS));}
    private static function valid(array $data): bool {
        if(($data['schema']??null)!==1||!is_int($data['since']??null)||$data['since']<=0||!is_int($data['updated']??null)||$data['updated']<$data['since']||!is_array($data['events']??null))return false;
        foreach($data['events'] as $k=>$r){if(!in_array($k,self::keys(),true)||!is_array($r)||!is_int($r['count']??null)||$r['count']<1||!is_int($r['at']??null)||$r['at']<1)return false;}
        return true;
    }
    /** Strict payload validator shared with the operational-state mirror. */
    public static function validPayload(string $raw): bool {
        if($raw===''||strlen($raw)>self::MAX_BYTES)return false;
        $data=json_decode($raw,true,32);
        return is_array($data)&&self::valid($data);
    }
    /** Read-only admin view. No file creation or reset on GET. */
    public static function read(string $dir): array {
        $path=$dir.'/portal-runtime-diagnostics.json';clearstatcache(true,$path);
        if(!is_dir($dir)||is_link($dir)||!is_readable($dir))return ['status'=>'unavailable'];
        $s=@lstat($path);if($s===false)return ['status'=>'empty'];
        if(($s['mode']&0170000)!==0100000||$s['nlink']!==1||$s['size']>self::MAX_BYTES)return ['status'=>'unavailable'];
        $fp=@fopen($path,'rb');if(!$fp)return ['status'=>'unavailable'];
        try{$f=fstat($fp);if(!$f||$f['ino']!==$s['ino']||$f['dev']!==$s['dev'])return ['status'=>'unavailable'];$raw=stream_get_contents($fp,self::MAX_BYTES+1);$data=is_string($raw)?json_decode($raw,true):null;
            return is_array($data)&&self::valid($data)?['status'=>'ready','data'=>$data]:['status'=>'unavailable'];
        }finally{fclose($fp);}
    }
    /** Called once per request; short non-blocking contention retries, atomic replace.
     * A failed batch is not counted; does not silently reset invalid history. */
    public static function persist(string $dir,array $events): bool {
        if(!$events)return true;
        // Diagnostics are filesystem writes too: keep them inside the same
        // request/CLI admission window as the state that generated the event.
        if(!DF_PortalWriterAdmission::allowed())return false;
        if(!is_dir($dir)||is_link($dir)||!is_writable($dir))return false;
        foreach($events as $k=>$r){if(!in_array($k,self::keys(),true)||!is_array($r)||!is_int($r['count']??null)||$r['count']<1||!is_int($r['at']??null)||$r['at']<1)return false;}
        $path=$dir.'/portal-runtime-diagnostics.lock';if(is_link($path))return false;
        $fp=@fopen($path,'c+b');if(!$fp)return false;$tmp=null;
        try{
            $locked=false;for($i=0;$i<4;$i++){if(flock($fp,LOCK_EX|LOCK_NB)){$locked=true;break;}if($i<3)usleep(2000);}if(!$locked)return false;
            clearstatcache(true,$path);$disk=@lstat($path);$opened=fstat($fp);if(!$disk||!$opened||($disk['mode']&0170000)!==0100000||$disk['nlink']!==1||$disk['ino']!==$opened['ino']||$disk['dev']!==$opened['dev'])return false;
            $old=self::read($dir);if($old['status']==='unavailable')return false;
            $now=time();$data=$old['data']??['schema'=>1,'since'=>$now,'updated'=>$now,'events'=>[]];
            foreach($events as $k=>$r){$prev=$data['events'][$k]??['count'=>0,'at'=>0];$data['events'][$k]=['count'=>min(1000000000000,min(1000000000000,$prev['count'])+min(1000000,$r['count'])),'at'=>max($prev['at'],$r['at'])];}
            $data['updated']=max($now,$data['updated']);$raw=json_encode($data,JSON_THROW_ON_ERROR);if(strlen($raw)>self::MAX_BYTES)return false;
            $tmp=@tempnam($dir,'df-runtime-diag-');if($tmp===false||dirname($tmp)!==realpath($dir))return false;
            if(@file_put_contents($tmp,$raw,LOCK_EX)!==strlen($raw)||!@rename($tmp,$dir.'/portal-runtime-diagnostics.json'))return false;
            $tmp=null;
            // Diagnostics remain file-authoritative; SQL is only a best-effort mirror.
            // Suppress telemetry generated by this very mirror to avoid recursive counters.
            if(defined('DF_ROOT')){
                try{
                    require_once DF_ROOT.'/app/services/PortalRuntimeState.php';
                    DF_PortalRuntimeState::instance()->sync($dir.'/portal-runtime-diagnostics.json',false);
                }catch(Throwable $e){error_log('DealFinder runtime diagnostics mirror not confirmed');}
            }
            return true;
        }catch(Throwable $e){return false;}finally{if(is_string($tmp))@unlink($tmp);fclose($fp);}
    }
}
