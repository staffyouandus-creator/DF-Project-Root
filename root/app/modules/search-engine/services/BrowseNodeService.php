<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../providers/CreatorsApiClient.php';
require_once __DIR__ . '/BrowseNodeRegistry.php';

final class DF_BrowseNodeService {
    private $providerConfig;
    private $config;
    private $markets;
    private $client;
    private $registry;
    private $seeds;

    public function __construct(array $providerConfig, array $markets, $client = null, $registry = null) {
        $this->providerConfig = $providerConfig;
        $this->config = (array)($providerConfig['creators'] ?? []);
        $this->config['_df_application']='Browse Nodes';
        $this->config['diagnostics'] = (array)($providerConfig['diagnostics'] ?? []);
        $this->markets = $markets;
        $this->client = $client instanceof DF_CreatorsApiClient ? $client : new DF_CreatorsApiClient($this->config);
        $stateDir = (string)($this->config['_test_state_directory'] ?? (dirname(__DIR__) . '/runtime/state'));
        $browseCfg = (array)($this->config['browse_nodes'] ?? []);
        $this->registry = $registry instanceof DF_BrowseNodeRegistry
            ? $registry
            : new DF_BrowseNodeRegistry($stateDir . '/creators-browse-nodes.json', $browseCfg);
        $seedPath = dirname(__DIR__) . '/data/browse-node-seeds.php';
        $this->seeds = is_file($seedPath) ? (array)require $seedPath : [];
    }

    public function availability(string $marketCode): array {
        if (($this->providerConfig['mode'] ?? 'legacy') === 'legacy') {
            return ['ok' => false, 'reason' => 'provider_mode_legacy'];
        }
        if (empty($this->config['enabled'])) {
            return ['ok' => false, 'reason' => 'api_disabled'];
        }
        if (empty($this->config['features']['browse_nodes'])) {
            return ['ok' => false, 'reason' => 'browse_nodes_feature_disabled'];
        }
        if (!$this->client->hasCredentials($marketCode)) {
            return ['ok' => false, 'reason' => 'credentials_missing'];
        }
        if (!$this->client->budgetConfigured()) {
            $budget = $this->client->budgetStatus();
            return ['ok' => false, 'reason' => empty($budget['enabled']) ? 'local_budget_disabled' : 'local_budget_invalid'];
        }
        $marketCode = strtoupper(trim($marketCode));
        if (!isset($this->markets[$marketCode]) || !isset($this->config['marketplace'][$marketCode])) {
            return ['ok' => false, 'reason' => 'market_invalid'];
        }
        $eligible = array_map('strtoupper', (array)($this->config['eligible_marketplaces'] ?? []));
        if (!in_array($marketCode, $eligible, true)) {
            return ['ok' => false, 'reason' => 'market_not_api_enabled'];
        }
        if (trim((string)($this->markets[$marketCode]['tag'] ?? '')) === '') {
            return ['ok' => false, 'reason' => 'marketplace_partner_tag_missing'];
        }
        $circuit = $this->client->circuitStatus($marketCode);
        if (!empty($circuit['open'])) {
            return ['ok' => false, 'reason' => 'circuit_open', 'retry_after' => (int)($circuit['retry_after'] ?? 0)];
        }
        return ['ok' => true, 'reason' => 'ready'];
    }

    public function verify(string $marketCode, array $ids): array {
        $marketCode = strtoupper(trim($marketCode));
        $availability = $this->availability($marketCode);
        if (empty($availability['ok'])) {
            return ['ok' => false, 'reason' => (string)($availability['reason'] ?? 'unavailable'), 'nodes' => []];
        }

        $max = max(1, min(10, (int)($this->config['browse_nodes']['max_verify_ids'] ?? 10)));
        $clean = [];
        foreach ($ids as $raw) {
            $id = trim((string)$raw);
            if (DF_BrowseNodeRegistry::validId($id)) {
                $clean['n' . $id] = $id;
            }
        }
        $ids = array_slice(array_values($clean), 0, $max);
        if (!$ids) {
            return ['ok' => false, 'reason' => 'browse_node_ids_required', 'nodes' => []];
        }

        $marketCfg = (array)$this->config['marketplace'][$marketCode];
        $marketplace = (string)$marketCfg['domain'];
        $payload = [
            'browseNodeIds' => $ids,
            'partnerTag' => (string)$this->markets[$marketCode]['tag'],
            'marketplace' => $marketplace,
            'resources' => array_values((array)($this->config['browse_nodes']['resources'] ?? ['browseNodes.ancestor', 'browseNodes.children'])),
        ];
        $language = trim((string)($marketCfg['language'] ?? ''));
        if ($language !== '') {
            $payload['languagesOfPreference'] = [$language];
        }

        $response = $this->client->getBrowseNodes($payload, $marketplace, $marketCode);
        if (empty($response['ok'])) {
            return [
                'ok' => false,
                'reason' => (string)($response['reason'] ?? 'api_error'),
                'status' => (int)($response['status'] ?? 0),
                'nodes' => [],
            ];
        }

        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $nodes = $this->normalizeNodes((array)($data['browseNodesResult']['browseNodes'] ?? []));
        $returned = [];
        foreach ($nodes as $node) {
            $returned[(string)$node['id']] = true;
        }
        $invalid = array_values(array_filter($ids, static function (string $id) use ($returned): bool {
            return !isset($returned[$id]);
        }));
        if ($nodes) {
            $this->registry->recordVerified($marketCode, $nodes);
            $related = $this->relatedNodes($nodes);
            if ($related) {
                $this->registry->recordDiscovered($marketCode, $related, 'get_browse_nodes_related');
            }
        }
        if ($invalid) {
            $this->registry->recordInvalid($marketCode, $invalid);
        }

        return [
            'ok' => true,
            'nodes' => $nodes,
            'invalid_ids' => $invalid,
            'cache' => (string)($response['cache'] ?? 'miss'),
        ];
    }

    public function status(string $marketCode): array {
        $marketCode = strtoupper(trim($marketCode));
        $candidates = is_array($this->seeds[$marketCode] ?? null) ? $this->seeds[$marketCode] : [];
        return [
            'ok' => true,
            'market' => $marketCode,
            'seed_candidate_count' => count($candidates),
            'nodes' => $this->registry->publicNodes($marketCode),
        ];
    }

    public function seedCandidates(string $marketCode): array {
        $marketCode = strtoupper(trim($marketCode));
        $raw = is_array($this->seeds[$marketCode] ?? null) ? $this->seeds[$marketCode] : [];
        $out = [];
        foreach ($raw as $id => $label) {
            if (!DF_BrowseNodeRegistry::validId((string)$id)) {
                continue;
            }
            $out[] = ['id' => (string)$id, 'label_hint' => (string)$label];
        }
        return $out;
    }

    private function normalizeNodes(array $rawNodes): array {
        $out = [];
        foreach ($rawNodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            $id = trim((string)($node['id'] ?? ''));
            if (!DF_BrowseNodeRegistry::validId($id)) {
                continue;
            }
            $children = [];
            foreach ((array)($node['children'] ?? []) as $child) {
                if (!is_array($child)) {
                    continue;
                }
                $childId = trim((string)($child['id'] ?? ''));
                if (!DF_BrowseNodeRegistry::validId($childId)) {
                    continue;
                }
                $children[] = [
                    'id' => $childId,
                    'display_name' => $this->cleanText((string)($child['displayName'] ?? '')),
                    'context_free_name' => $this->cleanText((string)($child['contextFreeName'] ?? '')),
                ];
            }
            $out[] = [
                'id' => $id,
                'display_name' => $this->cleanText((string)($node['displayName'] ?? '')),
                'context_free_name' => $this->cleanText((string)($node['contextFreeName'] ?? '')),
                'is_root' => !empty($node['isRoot']),
                'ancestor' => $this->normalizeAncestor(is_array($node['ancestor'] ?? null) ? $node['ancestor'] : null),
                'children' => array_slice($children, 0, 80),
            ];
        }
        return array_slice($out, 0, 10);
    }

    private function normalizeAncestor(?array $node, int $depth = 0): ?array {
        if (!$node || $depth >= 12) {
            return null;
        }
        $id = trim((string)($node['id'] ?? ''));
        if (!DF_BrowseNodeRegistry::validId($id)) {
            return null;
        }
        return [
            'id' => $id,
            'display_name' => $this->cleanText((string)($node['displayName'] ?? '')),
            'context_free_name' => $this->cleanText((string)($node['contextFreeName'] ?? '')),
            'ancestor' => $this->normalizeAncestor(is_array($node['ancestor'] ?? null) ? $node['ancestor'] : null, $depth + 1),
        ];
    }

    private function relatedNodes(array $nodes): array {
        $out = [];
        $walkAncestor = function ($ancestor) use (&$out, &$walkAncestor): void {
            if (!is_array($ancestor)) {
                return;
            }
            $id = trim((string)($ancestor['id'] ?? ''));
            if (DF_BrowseNodeRegistry::validId($id)) {
                $out['n' . $id] = [
                    'id' => $id,
                    'display_name' => (string)($ancestor['display_name'] ?? ''),
                    'context_free_name' => (string)($ancestor['context_free_name'] ?? ''),
                    'is_root' => null,
                ];
            }
            $walkAncestor($ancestor['ancestor'] ?? null);
        };
        foreach ($nodes as $node) {
            if (!is_array($node)) {
                continue;
            }
            foreach ((array)($node['children'] ?? []) as $child) {
                if (!is_array($child)) {
                    continue;
                }
                $id = trim((string)($child['id'] ?? ''));
                if (!DF_BrowseNodeRegistry::validId($id)) {
                    continue;
                }
                $out['n' . $id] = [
                    'id' => $id,
                    'display_name' => (string)($child['display_name'] ?? ''),
                    'context_free_name' => (string)($child['context_free_name'] ?? ''),
                    'is_root' => null,
                ];
            }
            $walkAncestor($node['ancestor'] ?? null);
        }
        return array_values($out);
    }

    private function cleanText(string $value): string {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 180, 'UTF-8');
        }
        return substr($value, 0, 180);
    }
}
