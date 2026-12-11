<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_FileCache {
    private $directory;

    public function __construct(string $directory) {
        $this->directory = rtrim($directory, DIRECTORY_SEPARATOR);
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0700, true);
        }
    }

    private function path(string $namespace, string $key): string {
        $safeNs = preg_replace('/[^a-z0-9_-]+/i', '-', $namespace) ?: 'default';
        return $this->directory . DIRECTORY_SEPARATOR . $safeNs . '-' . hash('sha256', $key) . '.json';
    }

    private function lockPath(string $namespace, string $key): string {
        return $this->path($namespace, $key) . '.lock';
    }

    public function get(string $namespace, string $key) {
        $entry = $this->entry($namespace, $key);
        return $entry['value'] ?? null;
    }

    /** Read bytes and timestamp from the same inode, even during atomic replacement. */
    public function entry(string $namespace, string $key): ?array {
        $fp = @fopen($this->path($namespace, $key), 'rb');
        if (!$fp) return null;
        try {
            $stat = @fstat($fp);
            if (!is_array($stat) || $stat['size'] > 4194304) return null;
            $raw = stream_get_contents($fp, 4194305);
            $data = is_string($raw) && strlen($raw) <= 4194304 ? json_decode($raw, true) : null;
            $now = time();
            $at = (int)$stat['mtime'];
            if (!is_array($data) || !isset($data['expires_at']) || (int)$data['expires_at'] <= $now || $at <= 0 || $at > $now) return null;
            return ['value'=>$data['value'] ?? null, 'stored_at'=>$at];
        } finally { fclose($fp); }
    }

    /** Serialize only file mutations, never network requests. */
    private function mutationLock() {
        $fp = @fopen($this->directory . DIRECTORY_SEPARATOR . '.mutation-state', 'c+');
        if (!$fp) return null;
        @chmod($this->directory . DIRECTORY_SEPARATOR . '.mutation-state', 0600);
        if (!@flock($fp, LOCK_EX)) { fclose($fp); return null; }
        return $fp;
    }

    public function set(string $namespace, string $key, $value, int $ttl): bool {
        if ($ttl <= 0) {
            return false;
        }
        $payload = json_encode([
            'expires_at' => time() + $ttl,
            'value' => $value,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($payload) || strlen($payload) > 4194304) {
            return false;
        }
        $path = $this->path($namespace, $key);
        // Unique temporary files avoid collisions on shared/worker-threaded PHP.
        $tmp = @tempnam($this->directory, 'dfcache_');
        if ($tmp === false) return false;
        @chmod($tmp, 0600);
        if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
            @unlink($tmp);
            return false;
        }
        @chmod($tmp, 0600);
        $guard = $this->mutationLock();
        if (!$guard) { @unlink($tmp); return false; }
        try {
            if (!@rename($tmp, $path)) { @unlink($tmp); return false; }
            @chmod($path, 0600);
            return true;
        } finally { $this->releaseLock($guard); }
    }

    /** Timestamp of the cached response, including caches written by older builds. */
    public function storedAt(string $namespace, string $key): ?int {
        $path = $this->path($namespace, $key);
        clearstatcache(true, $path);
        $time = @filemtime($path);
        return $time !== false && $time > 0 && $time <= time() ? (int)$time : null;
    }

    public function delete(string $namespace, string $key): void {
        $guard = $this->mutationLock();
        if (!$guard) return;
        try { @unlink($this->path($namespace, $key)); }
        finally { $this->releaseLock($guard); }
    }

    public function acquireLock(string $namespace, string $key, int $waitMs = 2000) {
        $path = $this->lockPath($namespace, $key);
        $fp = @fopen($path, 'c+');
        if (!$fp) {
            return null;
        }
        @chmod($path, 0600);
        $deadline = microtime(true) + (max(0, $waitMs) / 1000);
        do {
            if (@flock($fp, LOCK_EX | LOCK_NB)) {
                return $fp;
            }
            usleep(20000);
        } while (microtime(true) < $deadline);
        @fclose($fp);
        return null;
    }

    public function releaseLock($lock): void {
        if (is_resource($lock)) {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /** Avoid full cache sweeps on every request; one sweep per interval.
     * A missed/non-writable maintenance lock never prevents real API usage.
     */
    public function cleanupIfDue(int $maxFiles = 100, int $intervalSeconds = 300): int {
        $marker = $this->directory . DIRECTORY_SEPARATOR . '.cleanup-state';
        $fh = @fopen($marker, 'c+');
        if ($fh === false) return 0;
        @chmod($marker, 0600);
        if (!@flock($fh, LOCK_EX | LOCK_NB)) { @fclose($fh); return 0; }
        try {
            @rewind($fh);
            $markerData = trim((string)fgets($fh, 512));
            $parts = explode(' ', $markerData, 2);
            $previous = (int)$parts[0];
            $cursor = $parts[1] ?? '';
            $now = time();
            if ($intervalSeconds > 0 && $previous > 0 && $previous <= $now
                && ($now - $previous) < $intervalSeconds) return 0;
            $removed = $this->cleanup($maxFiles, $cursor);
            @rewind($fh);
            @ftruncate($fh, 0);
            @fwrite($fh, $now . ' ' . $cursor);
            @fflush($fh);
            return $removed;
        } finally {
            @flock($fh, LOCK_UN);
            @fclose($fh);
        }
    }

    public function cleanup(int $maxFiles = 100, string &$cursor = ''): int {
        $removed = 0;
        $checked = 0;
        $paths = glob($this->directory . DIRECTORY_SEPARATOR . '*.json') ?: [];
        $last = '';
        foreach ($paths as $path) {
            $name = basename($path);
            if ($cursor !== '' && strcmp($name, $cursor) <= 0) continue;
            if ($checked >= max(1, $maxFiles)) { $cursor = $last; return $removed; }
            $checked++;
            $last = $name;
            $guard = $this->mutationLock();
            if (!$guard) continue;
            try {
                clearstatcache(true, $path);
                $size = @filesize($path);
                $raw = ($size !== false && $size > 4194304) ? false : @file_get_contents($path, false, null, 0, 4194305);
                $data = is_string($raw) && strlen($raw) <= 4194304 ? json_decode($raw, true) : null;
                if (!is_array($data) || !isset($data['expires_at']) || (int)$data['expires_at'] <= time()) {
                    if (@unlink($path)) $removed++;
                }
            } finally { $this->releaseLock($guard); }
        }
        $cursor = '';
        return $removed;
    }
}
