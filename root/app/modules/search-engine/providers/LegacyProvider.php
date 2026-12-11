<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/SearchProviderInterface.php';

final class DF_LegacyProvider implements DF_SearchProviderInterface {
    public function name(): string {
        return 'legacy';
    }

    public function isAvailable(array $criteria): bool {
        return true;
    }

    public function search(array $criteria): array {
        return [
            'ok' => true,
            'provider' => 'legacy',
            'fallback' => true,
            'reason' => 'legacy_core',
            'items' => [],
        ];
    }
}
