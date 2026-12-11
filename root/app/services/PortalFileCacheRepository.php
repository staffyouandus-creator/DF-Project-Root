<?php
declare(strict_types=1);
require_once __DIR__.'/PortalCacheRepository.php';
/** Read-only adapter for migration dry runs. No filesystem mutation, no fallback. */
final class DF_PortalFileCacheRepository implements DF_PortalCacheRepository {
    public function __construct(private string $directory) {}
    public function read(string $key,int $now): ?DF_PortalCacheSnapshot {
        if(DF_PortalCacheSnapshot::identity($key)===null||is_link($this->directory)||!is_dir($this->directory))return null;
        $path=$this->directory.'/'.$key;clearstatcache(true,$path);$before=@lstat($path);
        if(!is_array($before)||($before['mode']&0170000)!==0100000||$before['nlink']!==1||$before['size']<=0||$before['size']>DF_PortalCacheSnapshot::MAX_BYTES)return null;
        $fp=@fopen($path,'rb');if($fp===false)return null;
        try {
            $opened=fstat($fp);if(!is_array($opened)||($opened['mode']&0170000)!==0100000||$opened['nlink']!==1||$opened['dev']!==$before['dev']||$opened['ino']!==$before['ino']||$opened['size']!==$before['size'])return null;
            $raw=stream_get_contents($fp,$before['size']+1);$after=fstat($fp);clearstatcache(true,$path);$disk=@lstat($path);
            if(!is_string($raw)||strlen($raw)!==$before['size']||!is_array($after)||!is_array($disk))return null;
            foreach(['dev','ino','size','mtime','ctime','nlink'] as $k)if($opened[$k]!==$after[$k]||$opened[$k]!==$disk[$k])return null;
            return DF_PortalCacheSnapshot::parse($key,$raw,$now);
        }finally{fclose($fp);}
    }
}
