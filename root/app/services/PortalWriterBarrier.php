<?php
declare(strict_types=1);
/** Cooperative admission barrier. Only callers that explicitly join it are covered.
 * Search/Compare, Hub Media Sync and the mutating Admin/cache SQL paths use it in
 * staging. Marker is managed out-of-band; preserve the stable lock inode. It does
 * not prove exclusion of hosting cron or non-cooperative external processes. */
final class DF_PortalWriterBarrier {
    private static ?bool $allowed=null;
    private static $handle=null;
    private static $exclusive=null;
    private static ?string $exclusiveRoot=null;
    private const LOCK='portal-writer-barrier.lock';
    private const MARKER='portal-writers.pause';
    private static function paused(string $root): bool {
        $p=$root.'/app/config/'.self::MARKER;clearstatcache(true,$p);return file_exists($p)||is_link($p);
    }
    private static function open(string $root,bool $create) {
        $dir=$root.'/app/cache';$p=$dir.'/'.self::LOCK;
        if(!is_dir($dir)||is_link($dir)||is_link($p))return false;
        if(!$create&&!is_file($p))return false;
        $fp=@fopen($p,$create?'c+b':'rb');if(!$fp)return false;
        clearstatcache(true,$p);$s=@lstat($p);$f=fstat($fp);
        if(!$s||!$f||($s['mode']&0170000)!==0100000||$s['nlink']!==1||$s['dev']!==$f['dev']||$s['ino']!==$f['ino']){fclose($fp);return false;}return $fp;
    }
    private static function sameLock(string $root,$fp): bool {
        if(!is_resource($fp))return false;
        $p=$root.'/app/cache/'.self::LOCK;clearstatcache(true,$p);
        $s=@lstat($p);$f=fstat($fp);
        return is_array($s)&&is_array($f)&&($s['mode']&0170000)===0100000
            &&$s['nlink']===1&&$f['nlink']===1&&$s['dev']===$f['dev']&&$s['ino']===$f['ino'];
    }
    /** Transition preparation only. Requires an existing pause marker and lock inode.
     * Never upgrades a shared admission, never creates/removes the marker or lock,
     * and never claims exclusion of non-cooperative hosting processes.
     * The callback must revalidate before each mutating step. */
    public static function withExclusive(string $root,callable $work): mixed {
        if(PHP_SAPI!=='cli')throw new RuntimeException('Exclusive maintenance requires an explicit CLI entry point');
        return self::exclusive($root,$work);
    }
    /** Only the authenticated Admin transition controller calls this entry.
     * It must validate CSRF, administrator, MFA, password and revocation FIRST.
     * No pause marker creation or removal; the owner retains the maintenance window. */
    public static function withExclusiveAdmin(string $root,callable $work): mixed {
        if(!defined('DF_INTERNAL')||DF_INTERNAL!==true)throw new RuntimeException('Internal transition context required');
        return self::exclusive($root,$work);
    }
    private static function exclusive(string $root,callable $work): mixed {
        $canonical=realpath($root);
        if($canonical===false||self::$allowed!==null||self::$exclusive!==null||!self::paused($canonical))
            throw new RuntimeException('Exclusive maintenance unavailable');
        $fp=self::open($canonical,false);
        if(!$fp)throw new RuntimeException('Stable barrier unavailable');
        try {
            if(!flock($fp,LOCK_EX|LOCK_NB)||!self::sameLock($canonical,$fp)||!self::paused($canonical))
                throw new RuntimeException('Writer barrier not drained');
            self::$exclusive=$fp;self::$exclusiveRoot=$canonical;
            self::assertExclusive($canonical);
            $result=$work();
            self::assertExclusive($canonical);
            return $result;
        } finally {
            self::$exclusive=null;self::$exclusiveRoot=null;
            fclose($fp);
        }
    }
    public static function assertExclusive(string $root): void {
        $canonical=realpath($root);
        if($canonical===false||$canonical!==self::$exclusiveRoot||!self::paused($canonical)||!self::sameLock($canonical,self::$exclusive))
            throw new RuntimeException('Exclusive maintenance lease lost');
    }
    /** Before reading private mode settings, hold shared lock until request ends.
     * Check marker both before and after acquisition to close the admission race. */
    public static function admit(string $root): bool {
        if(self::$exclusive!==null)return false;
        if(self::$allowed!==null)return self::$allowed;
        if(!is_dir($root.'/app/config')||!is_readable($root.'/app/config')||self::paused($root))return self::$allowed=false;
        $fp=self::open($root,true);if(!$fp)return self::$allowed=false;
        if(!flock($fp,LOCK_SH|LOCK_NB)||!self::sameLock($root,$fp)||self::paused($root)){fclose($fp);return self::$allowed=false;}
        self::$handle=$fp;return self::$allowed=true;
    }
    public static function allowed(): bool {return self::$allowed!==false;}
    /** True only after this process has successfully acquired and retained the shared lock. */
    public static function isAdmitted(): bool {return self::$allowed===true && is_resource(self::$handle);}
    /** Public JSON entry points: hold the shared barrier through request shutdown. */
    public static function admitJson(string $root,array $payload): bool {
        if(self::admit($root))return true;
        if(!headers_sent()){
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
            header('Retry-After: 5');
        }
        http_response_code(503);
        $json=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        echo is_string($json)?$json:'{}';
        return false;
    }
    /** Public HTML/CLI entry points: no internal lock details are exposed. */
    public static function admitHtml(string $root,string $message='Servizio temporaneamente non disponibile.'): bool {
        if(self::admit($root))return true;
        if(!headers_sent()){
            header('Content-Type: text/plain; charset=UTF-8');
            header('Cache-Control: no-store, max-age=0');
            header('X-Content-Type-Options: nosniff');
            header('X-Robots-Tag: noindex, nofollow, noarchive');
            header('Retry-After: 5');
        }
        http_response_code(503);
        echo $message."\n";
        return false;
    }
    /** Read-only observation of the cooperative barrier, no lock file creation. */
    public static function status(string $root): string {
        if(!is_dir($root.'/app/config')||!is_readable($root.'/app/config'))return 'unavailable';
        if(!self::paused($root)){
            $fp=self::open($root,false);if(!$fp)return 'open_unverified';fclose($fp);return 'open';
        }
        $fp=self::open($root,false);if(!$fp)return 'unavailable';
        try{if(!flock($fp,LOCK_EX|LOCK_NB))return 'draining';return !self::sameLock($root,$fp)?'unavailable':(self::paused($root)?'drained':'open');}finally{fclose($fp);}
    }
}
