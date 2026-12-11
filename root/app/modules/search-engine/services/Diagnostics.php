<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_Diagnostics {
    private $enabled;
    private $directory;
    private $retentionDays;

    public function __construct(array $config = [], ?string $directory = null) {
        $this->enabled = !array_key_exists('enabled', $config) || !empty($config['enabled']);
        $this->directory = $directory ?: dirname(__DIR__) . '/runtime/diagnostics';
        $this->retentionDays = max(1, min(90, (int)($config['retention_days'] ?? 14)));
        if ($this->enabled && !is_dir($this->directory)) {
            @mkdir($this->directory, 0700, true);
        }
    }

    public function event(string $event, array $context = []): void {
        if (!$this->enabled) {
            return;
        }
        $payload = [
            'ts' => gmdate('c'),
            'event' => preg_replace('/[^a-z0-9_.-]+/i', '_', $event) ?: 'event',
        ];
        foreach ($context as $key => $value) {
            if (!$this->allowedKey((string)$key)) {
                continue;
            }
            if (in_array($key,['amazon_type','amazon_reason'],true)) {
                $value=self::safeAmazonCode($value);
            } elseif ($key==='application') {
                $value=in_array($value,['Search','Compare','Homepage','Categorie','Collezioni','Browse Nodes','Non attribuita'],true)?$value:'Non attribuita';
            } elseif ($key==='upstream_status') {
                $value=is_int($value)&&$value>=0&&$value<=599?$value:null;
            }
            if (is_scalar($value) || $value === null) {
                $payload[(string)$key] = $value;
            }
        }
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($encoded)) {
            return;
        }
        $path = $this->directory . '/creators-' . gmdate('Y-m-d') . '.jsonl';
        @file_put_contents($path, $encoded . "\n", FILE_APPEND | LOCK_EX);
        @chmod($path, 0600);
        if (mt_rand(1, 50) === 1) {
            $this->cleanup();
        }
    }

    /** Never persist arbitrary remote text, URLs, identifiers or error messages. */
    public static function safeAmazonCode($value): string {
        if ($value === '' || $value === null) return '';
        $allowed=['NoResults','NoResultsFound','NoItemsFound','InvalidParameterValue','InvalidParameter','InvalidRequest','ValidationException','InvalidPartnerTag','InvalidAssociate','InvalidMarketplace','InvalidSearchIndex','InvalidItemId','InvalidASIN','AccessDenied','AccessDeniedException','Unauthorized','UnauthorizedException','Forbidden','ForbiddenException','TooManyRequests','TooManyRequestsException','ThrottlingException','Throttled','InternalServerError','InternalServerException','ServiceUnavailable','ServiceUnavailableException','ResourceNotFoundException','ItemNotAccessible','InvalidInput','InvalidSignature','InvalidToken','ExpiredToken','Unrecognized'];
        return is_string($value)&&in_array($value,$allowed,true)?$value:'Unrecognized';
    }

    private function allowedKey(string $key): bool {
        static $allowed = [
            'request_id' => true,
            'provider' => true,
            'api_enabled' => true,
            'feature' => true,
            'cache' => true,
            'budget' => true,
            'oauth' => true,
            'circuit' => true,
            'fallback' => true,
            'error_code' => true,
            'amazon_type' => true,
            'amazon_reason' => true,
            'application' => true,
            'upstream_status' => true,
            'marketplace' => true,
            'operation' => true,
            'status' => true,
            'reason' => true,
            'retry_after' => true,
            'used_today' => true,
            'soft_cap' => true,
        ];
        return isset($allowed[$key]);
    }

    private function cleanup(): void {
        $cutoff = time() - ($this->retentionDays * 86400);
        foreach (glob($this->directory . '/creators-*.jsonl') ?: [] as $path) {
            $mtime = @filemtime($path);
            if (is_int($mtime) && $mtime < $cutoff) {
                @unlink($path);
            }
        }
    }
}
