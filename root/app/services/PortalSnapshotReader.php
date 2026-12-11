<?php
declare(strict_types=1);
require_once __DIR__.'/PortalSnapshotStorage.php';
/** Request-local snapshot reuse. Each outer pass rereads disk, including after
 * acquiring a refresh lock. Callers still validate provenance and freshness.
 */
final class DF_PortalSnapshotReader {
    private static int $depth = 0;
    private static array $entries = [];
    private static int $bytes = 0;
    public static function pass(callable $read): array {
        if (self::$depth++ === 0) { self::$entries = []; self::$bytes = 0; }
        try { return $read(); }
        finally { if (--self::$depth === 0) { self::$entries = []; self::$bytes = 0; } }
    }
    /** Explicit staging phase boundary: discard even enclosing-pass entries.
     * Do not restore stale positive or negative observations after the phase.
     * Existing pass() semantics and web callers remain unchanged. */
    public static function freshPass(callable $read): array {
        if(PHP_SAPI!=='cli')throw new LogicException('CLI staging only');
        self::$entries=[];self::$bytes=0;
        try{return self::pass($read);}
        finally{self::$entries=[];self::$bytes=0;}
    }
    public static function read(string $path): ?array {
        if (self::$depth > 0 && array_key_exists($path, self::$entries)) return self::$entries[$path];
        $storage=DF_PortalSnapshotStorage::instance();
        if($storage->key($path)!==null&&!in_array($storage->mode(),['file','mirror'],true)){
            $entry=$storage->readSql($path,time());
            // Account for SQL payloads in the same bounded request-local cache.
            $size=$entry===null?0:strlen((string)json_encode($entry));
            if(self::$depth>0&&count(self::$entries)<128&&self::$bytes+$size<=2097152){self::$entries[$path]=$entry;self::$bytes+=$size;}
            return $entry;
        }
        $raw = null;
        $fp = @fopen($path, 'rb');
        if ($fp !== false) {
            try {
                $stat = fstat($fp);
                if (is_array($stat) && $stat['size'] <= 4194304) $raw = stream_get_contents($fp, 4194305);
            } finally { fclose($fp); }
        }
        $size = is_string($raw) ? strlen($raw) : 0;
        $decoded = $size > 0 && $size <= 4194304 ? json_decode($raw, true) : null;
        $entry = is_array($decoded) ? $decoded : null;
        if (self::$depth > 0 && count(self::$entries) < 128 && self::$bytes + $size <= 2097152) {
            self::$entries[$path] = $entry; self::$bytes += $size;
        }
        return $entry;
    }
}
