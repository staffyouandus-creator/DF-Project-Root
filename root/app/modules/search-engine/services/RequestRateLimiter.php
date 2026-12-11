<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_RequestRateLimiter {
    private $path;
    private $maxRequests;
    private $windowSeconds;
    private $maxClients;

    public function __construct(string $path, int $maxRequests, int $windowSeconds, int $maxClients = 2048) {
        $this->path = $path;
        $this->maxRequests = max(1, $maxRequests);
        $this->windowSeconds = max(1, $windowSeconds);
        $this->maxClients = max(1, min(8192, $maxClients));
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }

    public function check(string $clientKey): array {
        $key = hash('sha256', $clientKey);
        $fp = @fopen($this->path, 'c+');
        if (!$fp) {
            return ['ok' => false, 'retry_after' => 5, 'reason' => 'rate_state_unavailable'];
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                return ['ok' => false, 'retry_after' => 5, 'reason' => 'rate_lock_failed'];
            }
            rewind($fp);
            // Protect shared hosting from unbounded state and corrupted files.
            $raw = stream_get_contents($fp, 1048577);
            if (!is_string($raw) || strlen($raw) > 1048576) {
                return ['ok' => false, 'retry_after' => 30, 'reason' => 'rate_state_oversized'];
            }
            $state = $raw !== '' ? json_decode($raw, true) : [];
            if (!is_array($state)) {
                $state = [];
            }
            $now = time();
            foreach ($state as $storedKey => $bucket) {
                if (!is_array($bucket) || (int)($bucket['window_start'] ?? 0) < ($now - ($this->windowSeconds * 2))) {
                    unset($state[$storedKey]);
                }
            }
            if (!array_key_exists($key, $state) && count($state) >= $this->maxClients) {
                // Fail closed: don't evict active limits to make room for spoofed UAs.
                return ['ok' => false, 'retry_after' => $this->windowSeconds, 'reason' => 'rate_capacity'];
            }
            $bucket = is_array($state[$key] ?? null) ? $state[$key] : [];
            $start = (int)($bucket['window_start'] ?? 0);
            $count = (int)($bucket['count'] ?? 0);
            if ($start <= 0 || ($now - $start) >= $this->windowSeconds) {
                $start = $now;
                $count = 0;
            }
            if ($count >= $this->maxRequests) {
                return [
                    'ok' => false,
                    'retry_after' => max(1, $this->windowSeconds - ($now - $start)),
                    'reason' => 'endpoint_rate_limit',
                ];
            }
            $state[$key] = ['window_start' => $start, 'count' => $count + 1];
            $encoded = json_encode($state, JSON_UNESCAPED_SLASHES);
            if (!is_string($encoded)) {
                return ['ok' => false, 'retry_after' => 5, 'reason' => 'rate_encode_failed'];
            }
            if (strlen($encoded) > 1048576 || !ftruncate($fp, 0) || rewind($fp) === false) {
                return ['ok' => false, 'retry_after' => 5, 'reason' => 'rate_write_failed'];
            }
            $written = fwrite($fp, $encoded);
            if ($written === false || $written !== strlen($encoded) || !fflush($fp)) {
                return ['ok' => false, 'retry_after' => 5, 'reason' => 'rate_write_failed'];
            }
            @chmod($this->path, 0600);
            return ['ok' => true, 'remaining' => max(0, $this->maxRequests - ($count + 1))];
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }
}
