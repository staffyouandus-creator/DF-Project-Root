<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_MarketplaceCapabilityRegistry {
    private $path;
    private $config;

    public function __construct(string $path, array $config = []) {
        $this->path = $path;
        $this->config = $config;
        $dir = dirname($path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }

    public function policy(string $marketCode): string {
        $code = strtoupper(trim($marketCode));
        $map = is_array($this->config['marketplaces'] ?? null) ? $this->config['marketplaces'] : [];
        $value = strtolower(trim((string)($map[$code] ?? 'auto')));
        return in_array($value, ['enabled', 'auto', 'disabled'], true) ? $value : 'auto';
    }

    public function decision(string $marketCode): array {
        $code = strtoupper(trim($marketCode));
        $policy = $this->policy($code);
        if ($policy === 'disabled') {
            return [
                'ok' => false, 'market' => $code, 'policy' => $policy,
                'state' => 'admin_disabled', 'reason' => 'marketplace_admin_disabled',
                'checked_at' => 0, 'expires_at' => 0,
            ];
        }

        $entry = $this->entry($code);
        if ($policy === 'enabled') {
            return [
                'ok' => true, 'market' => $code, 'policy' => $policy,
                'state' => (string)($entry['state'] ?? 'unknown'),
                'reason' => (string)($entry['reason'] ?? ''),
                'checked_at' => (int)($entry['checked_at'] ?? 0),
                'expires_at' => (int)($entry['expires_at'] ?? 0),
            ];
        }

        if (in_array(($entry['state'] ?? ''), ['not_authorized', 'access_denied'], true)
            && (int)($entry['expires_at'] ?? 0) > time()) {
            return [
                'ok' => false, 'market' => $code, 'policy' => $policy,
                'state' => (string)$entry['state'],
                'reason' => (string)($entry['reason'] ?? 'marketplace_not_authorized'),
                'checked_at' => (int)($entry['checked_at'] ?? 0),
                'expires_at' => (int)($entry['expires_at'] ?? 0),
            ];
        }

        return [
            'ok' => true, 'market' => $code, 'policy' => $policy,
            'state' => (string)($entry['state'] ?? 'unknown'),
            'reason' => (string)($entry['reason'] ?? ''),
            'checked_at' => (int)($entry['checked_at'] ?? 0),
            'expires_at' => (int)($entry['expires_at'] ?? 0),
        ];
    }

    public function recordSuccess(string $marketCode): void {
        $now = time();
        $this->writeEntry($marketCode, [
            'state' => 'available',
            'reason' => 'verified_success',
            'checked_at' => $now,
            'expires_at' => $now + $this->ttlSeconds('success_ttl_days', 30),
        ]);
    }

    public function recordFailure(string $marketCode, array $response): void {
        $status = (int)($response['status'] ?? 0);
        $amazonReason = trim((string)($response['amazon_reason'] ?? ''));
        $amazonType = trim((string)($response['amazon_type'] ?? ''));
        $now = time();

        if ($status === 400 && in_array($amazonReason, ['InvalidPartnerTag', 'InvalidAssociate'], true)) {
            $this->writeEntry($marketCode, [
                'state' => 'not_authorized',
                'reason' => $amazonReason === 'InvalidAssociate' ? 'invalid_associate' : 'invalid_partner_tag',
                'checked_at' => $now,
                'expires_at' => $now + $this->ttlSeconds('authorization_failure_ttl_days', 7),
            ]);
            return;
        }

        if ($status === 403 || $amazonType === 'AccessDeniedException') {
            $this->writeEntry($marketCode, [
                'state' => 'access_denied',
                'reason' => 'access_denied',
                'checked_at' => $now,
                'expires_at' => $now + $this->ttlSeconds('access_denied_ttl_hours', 24, 3600),
            ]);
        }
    }

    public function status(array $marketCodes): array {
        $out = [];
        foreach ($marketCodes as $marketCode) {
            $code = strtoupper(trim((string)$marketCode));
            if ($code === '') continue;
            $decision = $this->decision($code);
            $out[$code] = [
                'policy' => $decision['policy'],
                'state' => $decision['state'],
                'reason' => $decision['reason'],
                'checked_at' => $decision['checked_at'],
                'expires_at' => $decision['expires_at'],
                'eligible_now' => !empty($decision['ok']),
            ];
        }
        return $out;
    }

    private function ttlSeconds(string $key, int $default, int $unit = 86400): int {
        return max(1, (int)($this->config[$key] ?? $default)) * $unit;
    }

    private function entry(string $marketCode): array {
        $state = $this->readState();
        $code = strtoupper(trim($marketCode));
        $entry = is_array($state['marketplaces'][$code] ?? null) ? $state['marketplaces'][$code] : [];
        if ($entry && (int)($entry['expires_at'] ?? 0) > 0 && (int)$entry['expires_at'] <= time()) {
            return [];
        }
        return $entry;
    }

    private function writeEntry(string $marketCode, array $entry): void {
        $code = strtoupper(trim($marketCode));
        if ($code === '') return;
        $fp = @fopen($this->path, 'c+');
        if (!$fp) return;
        try {
            if (!@flock($fp, LOCK_EX)) return;
            rewind($fp);
            $raw = stream_get_contents($fp);
            $state = json_decode(is_string($raw) ? $raw : '', true);
            if (!is_array($state)) $state = ['version' => 1, 'marketplaces' => []];
            if (!is_array($state['marketplaces'] ?? null)) $state['marketplaces'] = [];
            $state['version'] = 1;
            $state['updated_at'] = time();
            $state['marketplaces'][$code] = [
                'state' => (string)($entry['state'] ?? 'unknown'),
                'reason' => (string)($entry['reason'] ?? ''),
                'checked_at' => (int)($entry['checked_at'] ?? time()),
                'expires_at' => (int)($entry['expires_at'] ?? 0),
            ];
            $json = json_encode($state, JSON_UNESCAPED_SLASHES);
            if (!is_string($json)) return;
            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, $json);
            fflush($fp);
        } finally {
            @flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    private function readState(): array {
        if (!is_file($this->path)) return ['version' => 1, 'marketplaces' => []];
        $raw = @file_get_contents($this->path);
        $state = json_decode(is_string($raw) ? $raw : '', true);
        if (!is_array($state)) return ['version' => 1, 'marketplaces' => []];
        if (!is_array($state['marketplaces'] ?? null)) $state['marketplaces'] = [];
        return $state;
    }
}
