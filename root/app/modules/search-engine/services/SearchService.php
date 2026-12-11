<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../providers/ProviderManager.php';

final class DF_SearchService {
    private $manager;

    public function __construct(array $providerConfig, array $markets) {
        $this->manager = new DF_ProviderManager($providerConfig, $markets);
    }

    public function search(array $criteria): array {
        return $this->manager->search($criteria);
    }

    public function publicStatus(): array {
        return $this->manager->publicStatus();
    }
}
