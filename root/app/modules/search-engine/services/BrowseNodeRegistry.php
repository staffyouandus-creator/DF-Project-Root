<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_BrowseNodeRegistryWriteUnconfirmed extends RuntimeException {}

final class DF_BrowseNodeRegistry {
    private $path;
    private $verifiedTtl;
    private $discoveredTtl;
    private ?Closure $ownershipCheck;

    public function __construct(string $path, array $config = [], ?callable $ownershipCheck = null) {
        if ($ownershipCheck !== null && PHP_SAPI !== 'cli') throw new LogicException('CLI staging only');
        $this->ownershipCheck = $ownershipCheck === null ? null : Closure::fromCallable($ownershipCheck);
        $this->path = $path;
        $this->verifiedTtl = max(3600, (int)($config['verified_ttl_seconds'] ?? 2592000));
        $this->discoveredTtl = max(900, (int)($config['discovered_ttl_seconds'] ?? 604800));
    }

    public static function validId(string $id): bool {
        $id = trim($id);
        if ($id === '' || preg_match('/^[1-9][0-9]{0,18}$/', $id) !== 1) {
            return false;
        }
        if (strlen($id) < 19) {
            return true;
        }
        return strcmp($id, '9223372036854775807') <= 0;
    }

    public function recordRefinements(string $market, array $nodes): void {
        $this->recordDiscovered($market, $nodes, 'search_refinements');
    }

    public function recordDiscovered(string $market, array $nodes, string $source = 'discovered'): void {
        $market = strtoupper(trim($market));
        $source = preg_replace('/[^a-z0-9_-]+/i', '_', strtolower(trim($source))) ?: 'discovered';
        $now = time();
        $this->mutate(function (array $state) use ($market, $nodes, $source, $now): array {
            foreach ($nodes as $node) {
                if (!is_array($node)) {
                    continue;
                }
                $id = trim((string)($node['id'] ?? ''));
                if (!self::validId($id)) {
                    continue;
                }
                $existing = is_array($state['markets'][$market][$id] ?? null)
                    ? $state['markets'][$market][$id]
                    : [];
                // Never downgrade a GetBrowseNodes verified record.
                if (($existing['state'] ?? '') === 'verified' && (int)($existing['expires_at'] ?? 0) > $now) {
                    continue;
                }
                $state['markets'][$market][$id] = [
                    'id' => $id,
                    'display_name' => $this->cleanText((string)($node['display_name'] ?? $node['label'] ?? '')),
                    'context_free_name' => $this->cleanText((string)($node['context_free_name'] ?? '')),
                    'is_root' => isset($node['is_root']) && is_bool($node['is_root']) ? $node['is_root'] : null,
                    'state' => 'discovered',
                    'source' => $source,
                    'checked_at' => $now,
                    'expires_at' => $now + $this->discoveredTtl,
                ];
            }
            return $state;
        });
    }

    public function recordVerified(string $market, array $nodes): void {
        $market = strtoupper(trim($market));
        $now = time();
        $this->mutate(function (array $state) use ($market, $nodes, $now): array {
            foreach ($nodes as $node) {
                if (!is_array($node)) {
                    continue;
                }
                $id = trim((string)($node['id'] ?? ''));
                if (!self::validId($id)) {
                    continue;
                }
                $state['markets'][$market][$id] = [
                    'id' => $id,
                    'display_name' => $this->cleanText((string)($node['display_name'] ?? '')),
                    'context_free_name' => $this->cleanText((string)($node['context_free_name'] ?? '')),
                    'is_root' => isset($node['is_root']) ? (bool)$node['is_root'] : null,
                    'state' => 'verified',
                    'source' => 'get_browse_nodes',
                    'checked_at' => $now,
                    'expires_at' => $now + $this->verifiedTtl,
                ];
            }
            return $state;
        });
    }

    public function recordInvalid(string $market, array $ids): void {
        $market = strtoupper(trim($market));
        $now = time();
        $this->mutate(function (array $state) use ($market, $ids, $now): array {
            foreach ($ids as $raw) {
                $id = trim((string)$raw);
                if (!self::validId($id)) {
                    continue;
                }
                $state['markets'][$market][$id] = [
                    'id' => $id,
                    'display_name' => '',
                    'context_free_name' => '',
                    'is_root' => null,
                    'state' => 'invalid',
                    'source' => 'get_browse_nodes',
                    'checked_at' => $now,
                    'expires_at' => $now + min($this->discoveredTtl, 86400),
                ];
            }
            return $state;
        });
    }

    public function isUsable(string $market, string $id): bool {
        if (!self::validId($id)) {
            return false;
        }
        $record = $this->get($market, $id);
        if (!$record) {
            return false;
        }
        return in_array(($record['state'] ?? ''), ['verified', 'discovered'], true)
            && (int)($record['expires_at'] ?? 0) > time();
    }

    public function get(string $market, string $id): ?array {
        $market = strtoupper(trim($market));
        if ($this->ownershipCheck !== null) ($this->ownershipCheck)();
        $state = $this->load();
        if ($this->ownershipCheck !== null) ($this->ownershipCheck)();
        $record = $state['markets'][$market][$id] ?? null;
        return is_array($record) ? $record : null;
    }

    public function publicNodes(string $market): array {
        $market = strtoupper(trim($market));
        $state = $this->load();
        $now = time();
        $out = [];
        foreach ((array)($state['markets'][$market] ?? []) as $record) {
            if (!is_array($record)) {
                continue;
            }
            $status = (string)($record['state'] ?? '');
            if (!in_array($status, ['verified', 'discovered'], true) || (int)($record['expires_at'] ?? 0) <= $now) {
                continue;
            }
            $out[] = [
                'id' => (string)($record['id'] ?? ''),
                'display_name' => (string)($record['display_name'] ?? ''),
                'context_free_name' => (string)($record['context_free_name'] ?? ''),
                'is_root' => is_bool($record['is_root'] ?? null) ? $record['is_root'] : null,
                'state' => $status,
                'source' => (string)($record['source'] ?? ''),
                'checked_at' => max(0, (int)($record['checked_at'] ?? 0)),
                'expires_at' => max(0, (int)($record['expires_at'] ?? 0)),
            ];
        }
        usort($out, static function (array $a, array $b): int {
            $ar = ($a['is_root'] ?? false) ? 0 : 1;
            $br = ($b['is_root'] ?? false) ? 0 : 1;
            if ($ar !== $br) {
                return $ar <=> $br;
            }
            return strcasecmp((string)$a['display_name'], (string)$b['display_name']);
        });
        return $out;
    }

    private function cleanText(string $value): string {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 180, 'UTF-8');
        }
        return substr($value, 0, 180);
    }

    private function load(): array {
        if (!is_file($this->path)) {
            return ['version' => 1, 'markets' => []];
        }
        $raw = @file_get_contents($this->path);
        if (!is_string($raw) || $raw === '') {
            return ['version' => 1, 'markets' => []];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return ['version' => 1, 'markets' => []];
        }
        if (!isset($data['markets']) || !is_array($data['markets'])) {
            $data['markets'] = [];
        }
        return $data;
    }

    /** Explicit scoped fixture: never wait behind another registry writer while
     * holding the market guard. Revalidate before publication, propagate a lost
     * ownership check and confirm the bytes after rename. Not a cross-store
     * atomic transaction; a guard lost after rename cannot undo publication. */
    private function mutateScoped(callable $callback): void {
        $check = $this->ownershipCheck;
        $check();
        $dir = dirname($this->path);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) { $check(); return; }
        $lock = @fopen($this->path . '.lock', 'c+');
        if (!$lock) { $check(); return; }
        $tmp = null;
        try {
            if (!@flock($lock, LOCK_EX | LOCK_NB)) { $check(); return; }
            $check();
            $state = $callback($this->load());
            $state['version'] = 1;
            $state['updated_at'] = time();
            $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if (!is_string($json)) { $check(); return; }
            $tmp = $this->path . '.tmp-' . bin2hex(random_bytes(4));
            if (@file_put_contents($tmp, $json, LOCK_EX) !== strlen($json)) { $check(); return; }
            @chmod($tmp, 0600);
            $check();
            if (@rename($tmp, $this->path)) {
                $tmp = null;
                $read = @file_get_contents($this->path);
                if (!is_string($read) || !hash_equals(hash('sha256', $json), hash('sha256', $read)))
                    throw new DF_BrowseNodeRegistryWriteUnconfirmed('Scoped registry readback not confirmed');
            }
            $check();
        } finally {
            if ($tmp !== null) @unlink($tmp);
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    private function mutate(callable $callback): void {
        if ($this->ownershipCheck !== null) { $this->mutateScoped($callback); return; }
        $dir = dirname($this->path);
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $lockPath = $this->path . '.lock';
        $lock = @fopen($lockPath, 'c+');
        if (!$lock) {
            return;
        }
        try {
            if (!@flock($lock, LOCK_EX)) {
                return;
            }
            $state = $this->load();
            $state = $callback($state);
            $state['version'] = 1;
            $state['updated_at'] = time();
            $tmp = $this->path . '.tmp-' . bin2hex(random_bytes(4));
            $json = json_encode($state, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if (is_string($json) && @file_put_contents($tmp, $json, LOCK_EX) !== false) {
                @chmod($tmp, 0600);
                @rename($tmp, $this->path);
            } else {
                @unlink($tmp);
            }
        } catch (Throwable $e) {
            // Registry persistence must never break the Core/API request path.
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }
}
