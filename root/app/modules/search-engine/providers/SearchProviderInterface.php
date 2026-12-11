<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

interface DF_SearchProviderInterface {
    public function name(): string;
    public function isAvailable(array $criteria): bool;
    public function search(array $criteria): array;
}
