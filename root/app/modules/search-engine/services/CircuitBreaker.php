<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_CircuitBreaker {
    private $path;

    public function __construct(string $path) {
        $this->path = $path;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }

    public function status(): array {
        if (!is_file($this->path)) {
            return ['open' => false, 'reason' => ''];
        }
        $raw = @file_get_contents($this->path);
        $state = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($state)) {
            return ['open' => false, 'reason' => ''];
        }
        $until = (int)($state['open_until'] ?? 0);
        if ($until <= time()) {
            @unlink($this->path);
            return ['open' => false, 'reason' => ''];
        }
        return [
            'open' => true,
            'reason' => (string)($state['reason'] ?? 'temporary_failure'),
            'retry_after' => max(1, $until - time()),
        ];
    }

    public function open(string $reason, int $seconds): void {
        $seconds = max(1, $seconds);
        $payload = json_encode([
            'reason' => $reason,
            'open_until' => time() + $seconds,
            'updated_at' => time(),
        ], JSON_UNESCAPED_SLASHES);
        if (is_string($payload)) {
            @file_put_contents($this->path, $payload, LOCK_EX);
            @chmod($this->path, 0600);
        }
    }

    public function clear(): void {
        @unlink($this->path);
    }
}
