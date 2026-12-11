<?php
declare(strict_types=1);
/** Request-local explicit authority selector. The marker is private, not a
 * query parameter or an Admin config override. A malformed existing marker
 * blocks authority; it never silently selects file reads. The absent marker is
 * the pre-R16 compatibility state. Only the transition service may publish it.
 */
final class DF_PortalAuthorityMode {
    public const FILE='portal-authority-r16.json';
    public const SENTINEL='.df-r16-authority-initialized';
    public static function root():string {return realpath(defined('DF_ROOT')?DF_ROOT:dirname(__DIR__,2))?:throw new RuntimeException('Runtime root unavailable');}
    public static function read(string $root):string {
        $dir=$root.'/app/config';$path=$dir.'/'.self::FILE;
        clearstatcache(true,$path);
        if(!is_dir($dir)||is_link($dir)||!is_readable($dir)||!is_executable($dir))return 'invalid';
        $st=@lstat($path);if($st===false){$sentinel=$dir.'/'.self::SENTINEL;clearstatcache(true,$sentinel);return @lstat($sentinel)===false?'legacy':'invalid';}
        if(($st['mode']&0170000)!==0100000||$st['nlink']!==1||$st['size']<=0||$st['size']>1024)return 'invalid';
        $fp=@fopen($path,'rb');if(!$fp)return 'invalid';
        try{
            $a=fstat($fp);$raw=stream_get_contents($fp,1025);$b=fstat($fp);clearstatcache(true,$path);$c=@lstat($path);
            if(!is_string($raw)||strlen($raw)!==$st['size']||!is_array($a)||!is_array($b)||!is_array($c))return 'invalid';
            foreach(['dev','ino','size','mtime','ctime','nlink'] as $k)if($st[$k]!==$a[$k]||$a[$k]!==$b[$k]||$b[$k]!==$c[$k])return 'invalid';
            $v=json_decode($raw,true,8);if(!is_array($v)||array_diff(array_keys($v),['schema','mode','scope','generation','at','actor'])||count($v)!==6||($v['schema']??null)!==1||($v['scope']??null)!=='commercial' ||!in_array($v['mode']??null,['legacy','mysql'],true)||!is_string($v['generation']??null)||!preg_match('/^[a-f0-9]{32}$/D',$v['generation'])||!is_int($v['at']??null)||$v['at']<=0||$v['at']>time()||!is_int($v['actor']??null)||$v['actor']<=0)return 'invalid';
            return $v['mode'];
        }finally{fclose($fp);}
    }
    public static function current():string {static $mode=null;return $mode??=self::read(self::root());}
    public static function authoritativeKind(?string $kind):bool {return in_array($kind,['market_stamp','rotation','retry','keyword','gate','recovery'],true);}
}
