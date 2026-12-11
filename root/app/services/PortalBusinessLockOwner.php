<?php
declare(strict_types=1);
/** Stable physical lock ownership shared by commercial routes and maintenance.
 * Does not replace the flock inode, truncate it, or select SQL authority.
 * A held resource is not a capability unless its current path still identifies
 * the same regular, single-link inode. Only this class may release its handles.
 */
final class DF_PortalBusinessLockOwner {
    private static array $held=[];
    private static function regular(mixed $s): bool {
        return is_array($s)&&($s['mode']&0170000)===0100000&&$s['nlink']===1;
    }
    private static function same(mixed $a,mixed $b): bool {
        return self::regular($a)&&self::regular($b)&&$a['dev']===$b['dev']&&$a['ino']===$b['ino'];
    }
    public static function open(string $path) {
        $dir=dirname($path);$base=basename($path);
        if(!is_dir($dir)||is_link($dir)||!is_writable($dir)||!preg_match('/^[a-z0-9][a-z0-9.-]{0,249}\.lock$/D',$base))return false;
        clearstatcache(true,$path);$before=@lstat($path);
        if($before!==false&&!self::regular($before))return false;
        $handle=@fopen($path,'c+b');if($handle===false)return false;
        clearstatcache(true,$path);$disk=@lstat($path);$opened=fstat($handle);
        if(!self::same($disk,$opened)||($before!==false&&!self::same($before,$opened))){fclose($handle);return false;}
        return $handle;
    }
    public static function acquire($handle,string $path): bool {
        if(!is_resource($handle)||isset(self::$held[(int)$handle]))return false;
        $dir=realpath(dirname($path));if($dir===false||is_link(dirname($path)))return false;
        $canonical=$dir.'/'.basename($path);
        clearstatcache(true,$canonical);
        if(!self::same(@lstat($canonical),fstat($handle))||!flock($handle,LOCK_EX|LOCK_NB))return false;
        clearstatcache(true,$canonical);$s=@lstat($canonical);$f=fstat($handle);
        if(!self::same($s,$f)){flock($handle,LOCK_UN);return false;}
        self::$held[(int)$handle]=['handle'=>$handle,'path'=>$canonical,'dev'=>$s['dev'],'ino'=>$s['ino']];return true;
    }
    public static function confirmed($handle,?string $path=null): bool {
        if(!is_resource($handle))return false;
        $entry=self::$held[(int)$handle]??null;
        if($entry===null||$entry['handle']!==$handle)return false;
        if($path!==null){$dir=realpath(dirname($path));if($dir===false||$dir.'/'.basename($path)!==$entry['path'])return false;}
        clearstatcache(true,$entry['path']);$s=@lstat($entry['path']);$f=fstat($handle);
        return self::same($s,$f)&&$f['dev']===$entry['dev']&&$f['ino']===$entry['ino'];
    }
    /** The route must identify the exact lock inode, not just a marketplace. */
    public static function ownsPath(string $path): bool {
        $dir=realpath(dirname($path));if($dir===false)return false;$canonical=$dir.'/'.basename($path);
        foreach(self::$held as $entry){if($entry['path']===$canonical&&self::confirmed($entry['handle'],$path))return true;}
        return false;
    }
    /** SQL-first replica of the logical stamp on the SAME held inode. */
    public static function replicateStamp(string $path,string $raw,int $mtime):void {
        if(!preg_match('/^portal-refresh-(it|uk|de|fr|es|nl|pl)\.lock$/D',basename($path))||!preg_match('/^[0-9]{1,12}$/D',$raw)||$mtime<=0||$mtime>time())throw new RuntimeException('Invalid stamp replica');
        $dir=realpath(dirname($path));if($dir===false)throw new RuntimeException('Stamp directory unavailable');$canonical=$dir.'/'.basename($path);
        foreach(self::$held as $entry){if($entry['path']!==$canonical)continue;$h=$entry['handle'];
            if(!self::confirmed($h,$canonical)||!rewind($h)||!ftruncate($h,0)||fwrite($h,$raw)!==strlen($raw)||!fflush($h)||(function_exists('fsync')&&!fsync($h))||!self::confirmed($h,$canonical)||!rewind($h)||stream_get_contents($h)!==$raw||!self::confirmed($h,$canonical))throw new RuntimeException('Stamp replica unconfirmed');
            clearstatcache(true,$canonical);$physical=filemtime($canonical);if(!is_int($physical)||$physical<=0||$physical>time())throw new RuntimeException('Stamp replica timestamp unconfirmed');return;
        }
        throw new RuntimeException('Stamp ownership unavailable');
    }
    public static function routePath(string $directory,string $market,array $route): ?string {
        if(!in_array($market,['IT','DE','FR','ES','UK','NL','PL'],true)||count($route)!==2||!is_string($route[0]??null)||!is_string($route[1]??null)||!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$route[1]))return null;
        [$kind,$slug]=$route;$m=strtolower($market);
        $name=match($kind){
            'homepage'=>$slug==='offers'?'portal-offers-v4-'.$m.'.json.lock':null,
            'category-main'=>'portal-category-v2-'.$m.'-'.$slug.'.json.lock',
            'collection-main'=>$market==='IT'?'portal-collection-v3-'.$slug.'.json.lock':null,
            'node'=>$market==='IT'&&$slug==='natale'?'portal-collection-v3-natale.json.lock':null,
            'category','collection','collection-primary','offers'=>'portal-category-v2-'.$m.'-alt-'.$kind.'-'.$slug.'.json.lock',
            default=>null,
        };
        return $name===null?null:$directory.'/'.$name;
    }
    public static function close($handle): void {
        if(!is_resource($handle))return;
        $id=(int)$handle;$entry=self::$held[$id]??null;
        if($entry!==null&&$entry['handle']===$handle){unset(self::$held[$id]);flock($handle,LOCK_UN);}
        fclose($handle);
    }
}
