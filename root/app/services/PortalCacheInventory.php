<?php
declare(strict_types=1);
require_once __DIR__.'/PortalWriterAdmission.php';
/** Shared bounded snapshot inventory and coordinated expiry maintenance. */
final class DF_PortalCacheInventory {
    private const MAX_ENTRIES=10000;
    private const MAX_CANDIDATES=100;
    private const MAX_SNAPSHOT_BYTES=4194304;
    private const MAX_TOTAL_READ=16777216;
    private const MAX_AGE=3300;
    public static function classify(string $name): string {
        if(preg_match('/^portal-refresh-(?:it|uk|de|fr|es|nl|pl)\.stamp$/D',$name))return 'protected';
        if($name==='portal-runtime-diagnostics.json'||str_starts_with($name,'df-runtime-diag-')||preg_match('/\.(?:lock|retry|gate|keyword|fair\.json)$/D',$name)||$name==='.keep'||str_starts_with($name,'portal-recovery-'))return 'protected';
        if(preg_match('/^portal-offers-v4-(?:it|uk|de|fr|es|nl|pl)\.json$/D',$name))return 'homepage';
        if(preg_match('/^portal-category-v2-(?:it|uk|de|fr|es|nl|pl)-alt-[a-z0-9]+(?:-[a-z0-9]+)*\.json$/D',$name))return 'alternatives';
        if(preg_match('/^portal-category-v2-(?:it|uk|de|fr|es|nl|pl)-(?!alt-)[a-z0-9]+(?:-[a-z0-9]+)*\.json$/D',$name))return 'categories';
        if(preg_match('/^portal-collection-v3-[a-z0-9]+(?:-[a-z0-9]+)*\.json$/D',$name))return 'collections';
        if(preg_match('/^df-(?:offers|cat|coll|alt|recovery)-[a-zA-Z0-9]+$/D',$name))return 'temporary';
        return 'unknown';
    }
    private static function snapshotTimestamp(string $path,string $name,string $kind,array $stat,int $now,int &$readBytes): ?int {
        $size=(int)$stat['size'];
        if($size<=0||$size>self::MAX_SNAPSHOT_BYTES||$size+1>self::MAX_TOTAL_READ-$readBytes)return null;
        $fp=@fopen($path,'rb');if($fp===false)return null;
        try {
            $opened=fstat($fp);
            if(!is_array($opened)||($opened['mode']&0170000)!==0100000||$opened['nlink']!==1||$opened['dev']!==$stat['dev']||$opened['ino']!==$stat['ino']||$opened['size']!==$size)return null;
            $raw=stream_get_contents($fp,$size+1);$readBytes+=is_string($raw)?strlen($raw):0;
            $after=fstat($fp);if(!is_string($raw)||strlen($raw)!==$size||!is_array($after)||$after['size']!==$size||$after['mtime']!==$opened['mtime'])return null;
        }finally{fclose($fp);}
        $data=json_decode($raw,true);if(!is_array($data)||($data['source']??null)!=='creators-api'||!is_array($data['items']??null))return null;
        if($kind==='homepage'){
            if(!preg_match('/^portal-offers-v4-([a-z]{2})\.json$/D',$name,$m)||($data['schema']??null)!==4||($data['market']??null)!==strtoupper($m[1]))return null;
        }elseif($kind==='collections'){
            if(!preg_match('/^portal-collection-v3-(.+)\.json$/D',$name,$m)||($data['schema']??null)!==3||($data['market']??null)!=='IT'||($data['collection']??null)!==$m[1])return null;
        }else{
            if(!preg_match('/^portal-category-v2-([a-z]{2})-(.+)\.json$/D',$name,$m)||($data['schema']??null)!==2||($data['market']??null)!==strtoupper($m[1])||($data['category']??null)!==$m[2])return null;
        }
        $at=$data['fetched_at']??null;
        return is_int($at)&&$at>0&&$at<=$now?$at:null;
    }
    public static function scan(string $directory,int $now): array {
        $groups=[];foreach(['homepage','categories','collections','alternatives','protected','temporary','unknown','special'] as $key)$groups[$key]=['files'=>0,'bytes'=>0,'candidates'=>0,'candidate_bytes'=>0,'timestamp_unknown'=>0];
        $result=['available'=>false,'partial'=>false,'entries'=>0,'skipped'=>0,'groups'=>$groups,'candidates'=>[],'generated_at_utc'=>gmdate('c',$now),'candidate_limit'=>self::MAX_CANDIDATES,'entry_limit'=>self::MAX_ENTRIES];
        if(is_link($directory)||!is_dir($directory)||!is_readable($directory))return $result;
        try{$iterator=new FilesystemIterator($directory,FilesystemIterator::SKIP_DOTS);}catch(Throwable $e){return $result;}
        $result['available']=true;$started=microtime(true);$readBytes=0;
        try {
            foreach($iterator as $entry){
                if($result['entries']>=self::MAX_ENTRIES||microtime(true)-$started>2.0){$result['partial']=true;break;}
                $result['entries']++;$path=$entry->getPathname();$name=$entry->getFilename();
                clearstatcache(true,$path);$stat=@lstat($path);
                if(!is_array($stat)){$result['skipped']++;$result['partial']=true;continue;}
                // No traversal or symlink following; hard links are not candidates.
                if(($stat['mode']&0170000)!==0100000||$stat['nlink']!==1){$result['groups']['special']['files']++;continue;}
                $key=self::classify($name);$bytes=max(0,(int)$stat['size']);$mtime=(int)$stat['mtime'];
                $result['groups'][$key]['files']++;$result['groups'][$key]['bytes']+=$bytes;
                if(!in_array($key,['homepage','categories','collections','alternatives'],true))continue;
                $at=self::snapshotTimestamp($path,$name,$key,$stat,$now,$readBytes);
                if($at===null){$result['groups'][$key]['timestamp_unknown']++;continue;}
                if($now-$at<=self::MAX_AGE)continue;
                $result['groups'][$key]['candidates']++;$result['groups'][$key]['candidate_bytes']+=$bytes;
                if(count($result['candidates'])<self::MAX_CANDIDATES)$result['candidates'][]=['name'=>$name,'bytes'=>$bytes,'modified_at_utc'=>gmdate('c',$mtime),'fetched_at_utc'=>gmdate('c',$at)];
            }
        }catch(Throwable $e){$result['partial']=true;}
        return $result;
    }
    private const CLEANUP_INTERVAL=300;
    /** Bind the guard to the actual code ROOT, not to the spelling of DF_ROOT.
     * Admin requests need not load the public bootstrap; ../ aliases are valid.
     * Never treat an unrelated fixture or a symlinked cache as production. */
    public static function isPortalCacheDirectory(string $directory): bool {
        $expected=dirname(__DIR__).'/cache';
        if(is_link($expected)||is_link($directory))return false;
        $canonical=realpath($expected);
        return $canonical!==false&&is_dir($canonical)&&realpath($directory)===$canonical;
    }
    /** Lock files are never removed or truncated, except for our own maintenance record. */
    private static function acquire(string $path) {
        clearstatcache(true,$path); $before=@lstat($path);
        if(is_array($before)&&(($before['mode']&0170000)!==0100000||$before['nlink']!==1))return null;
        $fp=@fopen($path,'c+');if($fp===false)return null;
        clearstatcache(true,$path);$disk=@lstat($path);$opened=fstat($fp);
        if(!is_array($disk)||!is_array($opened)||($disk['mode']&0170000)!==0100000||$disk['nlink']!==1||$disk['dev']!==$opened['dev']||$disk['ino']!==$opened['ino']||!flock($fp,LOCK_EX|LOCK_NB)){fclose($fp);return null;}
        if(self::isPortalCacheDirectory(dirname($path))&&preg_match('/^portal-refresh-(de|es|fr|it|nl|pl|uk)\.lock$/D',basename($path))){
            try{require_once __DIR__.'/PortalMarketLockGuard.php';
                if(!DF_PortalMarketLockGuard::instance()->acquire($fp,$path)){flock($fp,LOCK_UN);fclose($fp);return null;}
            }catch(Throwable $e){flock($fp,LOCK_UN);fclose($fp);throw $e;}
        }
        return $fp;
    }
    private static function releaseMarket($fp): void {
        if(class_exists('DF_PortalMarketLockGuard',false))DF_PortalMarketLockGuard::instance()->release($fp);
        flock($fp,LOCK_UN);fclose($fp);
    }
    /** Serialize a bounded snapshot migration against all existing refresh writers.
     * Never truncate timestamps or acquire a new lock namespace. */
    public static function withMarketLocks(string $directory,callable $work): mixed {
        if(is_link($directory)||!is_dir($directory)||!is_writable($directory))throw new RuntimeException('Cache non disponibile');
        $locks=[];
        try {
            foreach(['de','es','fr','it','nl','pl','uk'] as $market){
                $lock=self::acquire($directory.'/portal-refresh-'.$market.'.lock');
                if($lock===null)return null;
                $locks[]=$lock;
            }
            return $work();
        }finally{foreach(array_reverse($locks) as $lock){self::releaseMarket($lock);}}
    }
    private static function writeState($fp,array $state): bool {
        $raw=json_encode($state);if(!is_string($raw))return false;
        return rewind($fp)&&ftruncate($fp,0)&&fwrite($fp,$raw)===strlen($raw)&&fflush($fp);
    }
    /** All known snapshot writers run under their marketplace refresh lock.
     * Scan first, then acquire ALL seven locks without waiting, revalidate and
     * unlink only expired recognized regular files. Never delete operational state.
     * Called only after rendering a normal commercial web GET, not a cron job. */
    public static function cleanup(string $directory,int $now): array {
        $result=['state'=>'unavailable','attempted_at'=>$now,'deleted'=>0,'bytes'=>0,'skipped'=>0];
        if(!DF_PortalWriterAdmission::allowed()){$result['state']='paused';return $result;}
        if(is_link($directory)||!is_dir($directory)||!is_writable($directory))return $result;
        $maintenance=self::acquire($directory.'/portal-cache-maintenance.lock');
        if($maintenance===null){$result['state']='busy';return $result;}
        $locks=[];
        try {
            rewind($maintenance);$previous=json_decode((string)stream_get_contents($maintenance,4096),true);
            $last=is_array($previous)?(int)($previous['attempted_at']??0):0;
            if($last>0&&$last<=$now&&$now-$last<self::CLEANUP_INTERVAL){$result['state']='throttled';return $result;}
            $result['state']='started';if(!self::writeState($maintenance,$result)){$result['state']='state_write_failed';return $result;}
            // Only the real web cache may trigger SQL maintenance, never an offline fixture.
            if(PHP_SAPI!=='cli'&&defined('DF_ROOT')&&$directory===DF_ROOT.'/app/cache'&&(DF_ConfigRegistry::load('portal')['database_auto_cleanup']??false)===true){
                require_once __DIR__.'/PortalSnapshotStorage.php';
                $storage=DF_PortalSnapshotStorage::instance();
                if(in_array($storage->mode(),['mirror','mysql'],true))$result['sql_deleted']=$storage->purge($now);
            }
            $scan=self::scan($directory,$now);
            if(!$scan['available']){$result['state']='unavailable';return $result;}
            if(!$scan['candidates']){$result['state']=$scan['partial']?'partial':'complete';return $result;}
            foreach(['de','es','fr','it','nl','pl','uk'] as $market){
                $lock=self::acquire($directory.'/portal-refresh-'.$market.'.lock');
                if($lock===null){$result['state']='market_busy';return $result;}
                $locks[]=$lock;
            }
            $readBytes=0;$started=microtime(true);$result['state']=$scan['partial']?'partial':'complete';
            foreach($scan['candidates'] as $candidate){
                if(microtime(true)-$started>0.5){$result['state']='partial';break;}
                $name=$candidate['name'];$kind=self::classify($name);
                if(!in_array($kind,['homepage','categories','collections','alternatives'],true))continue;
                $path=$directory.'/'.$name;clearstatcache(true,$path);$stat=@lstat($path);
                if(!is_array($stat)||($stat['mode']&0170000)!==0100000||$stat['nlink']!==1){$result['skipped']++;continue;}
                $at=self::snapshotTimestamp($path,$name,$kind,$stat,$now,$readBytes);
                if($at===null||$now-$at<=self::MAX_AGE){$result['skipped']++;continue;}
                clearstatcache(true,$path);$final=@lstat($path);
                if(!is_array($final)||($final['mode']&0170000)!==0100000||$final['nlink']!==1||$final['dev']!==$stat['dev']||$final['ino']!==$stat['ino']||$final['size']!==$stat['size']||$final['mtime']!==$stat['mtime']||$final['ctime']!==$stat['ctime']){$result['skipped']++;continue;}
                if(@unlink($path)){$result['deleted']++;$result['bytes']+=(int)$stat['size'];}else $result['skipped']++;
            }
            if(array_sum(array_column($scan['groups'],'candidates'))>count($scan['candidates']))$result['state']='partial';
            return $result;
        }catch(Throwable $e){$result['state']='error';return $result;}
        finally {
            foreach(array_reverse($locks) as $lock){self::releaseMarket($lock);}
            if($result['state']!=='throttled'&&$result['state']!=='state_write_failed')self::writeState($maintenance,$result);
            flock($maintenance,LOCK_UN);fclose($maintenance);
        }
    }
    /** Read-only status; never expose snapshot data or operational timestamps. */
    public static function status(string $directory): ?array {
        $path=$directory.'/portal-cache-maintenance.lock';clearstatcache(true,$path);$stat=@lstat($path);
        if(!is_array($stat)||($stat['mode']&0170000)!==0100000||$stat['nlink']!==1||$stat['size']>4096)return null;
        $fp=@fopen($path,'rb');if($fp===false)return null;
        try{if(!flock($fp,LOCK_SH|LOCK_NB))return null;$opened=fstat($fp);if(!is_array($opened)||$opened['dev']!==$stat['dev']||$opened['ino']!==$stat['ino'])return null;
            $data=json_decode((string)stream_get_contents($fp,4096),true);if(!is_array($data)||!is_int($data['attempted_at']??null)||!is_int($data['deleted']??null)||!is_int($data['bytes']??null))return null;return $data;
        }finally{fclose($fp);}
    }

}

/** Web entrypoint only; no API refresh, no output, no CLI or speculative request. */
function df_portal_cache_maintenance_after_render(): void {
    if(PHP_SAPI==='cli'||!defined('DF_PORTAL_COMMERCIAL')||!function_exists('df_portal_refresh_is_requested')||!df_portal_refresh_is_requested())return;
    if((DF_ConfigRegistry::load('portal')['cache_auto_cleanup']??true)!==true)return;
    try{DF_PortalCacheInventory::cleanup(DF_ROOT.'/app/cache',time());}catch(Throwable $e){error_log('DealFinder cache maintenance failed');}
}
