<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/SearchProviderInterface.php';
require_once __DIR__ . '/CreatorsApiClient.php';
require_once __DIR__ . '/../services/BrowseNodeRegistry.php';

final class DF_CreatorsApiProvider implements DF_SearchProviderInterface {
    private $config;
    private $markets;
    private $client;
    private $registry;

    public function __construct(array $config, array $markets, $client = null, ?DF_BrowseNodeRegistry $registry = null) {
        $this->config = $config;
        $this->markets = $markets;
        $this->client = $client instanceof DF_CreatorsApiClient ? $client : new DF_CreatorsApiClient($config);
        $stateDir = (string)($config['_test_state_directory'] ?? (dirname(__DIR__) . '/runtime/state'));
        $this->registry = $registry ?? new DF_BrowseNodeRegistry(
            $stateDir . '/creators-browse-nodes.json',
            (array)($config['browse_nodes'] ?? [])
        );
    }

    public function name(): string {
        return 'creators';
    }

    public function availability(array $criteria, bool $allowCache = false): array {
        if (empty($this->config['enabled'])) {
            return ['ok' => false, 'reason' => 'api_disabled'];
        }
        if (empty($this->config['features']['search'])) {
            return ['ok' => false, 'reason' => 'search_feature_disabled'];
        }
        $preMarket = strtoupper(trim((string)($criteria['market'] ?? '')));
        if (in_array($preMarket, array_map('strtoupper', (array)($this->config['blocked_marketplaces'] ?? [])), true)) {
            return ['ok'=>false, 'reason'=>'marketplace_approval_pending'];
        }
        if (isset($this->config['approved_marketplaces']) &&
            !in_array($preMarket, array_merge(
                array_map('strtoupper', (array)$this->config['approved_marketplaces']),
                array_map('strtoupper', (array)($this->config['api_attempt_marketplaces'] ?? []))
            ), true)) {
            return ['ok'=>false, 'reason'=>'marketplace_approval_pending'];
        }
        if (!$this->client->hasCredentials($preMarket)) {
            return ['ok' => false, 'reason' => 'credentials_missing'];
        }
        if (!$this->client->budgetConfigured()) {
            $budget = $this->client->budgetStatus();
            return [
                'ok' => false,
                'reason' => empty($budget['enabled']) ? 'local_budget_disabled' : 'local_budget_invalid',
            ];
        }

        $market = strtoupper(trim((string)($criteria['market'] ?? '')));
        if ($market === '' || !isset($this->markets[$market])) {
            return ['ok' => false, 'reason' => 'market_invalid'];
        }
        $eligible = array_map('strtoupper', (array)($this->config['eligible_marketplaces'] ?? []));
        if (!in_array($market, $eligible, true)) {
            return ['ok' => false, 'reason' => 'market_not_api_enabled'];
        }

        if (trim((string)($this->markets[$market]['tag'] ?? '')) === '') {
            // Nessun tag valido per questo marketplace: non chiamare l'API.
            return ['ok'=>false, 'reason'=>'marketplace_partner_tag_missing'];
        }

        $marketConfig = is_array($this->config['marketplace'][$market] ?? null)
            ? $this->config['marketplace'][$market]
            : [];
        $expectedDomain = 'www.' . ltrim((string)$this->markets[$market]['domain'], '.');
        if (($marketConfig['domain'] ?? '') !== $expectedDomain) {
            return ['ok' => false, 'reason' => 'marketplace_config_mismatch'];
        }

        $keyword = trim((string)($criteria['q'] ?? ''));
        if ($keyword === '') {
            return ['ok' => false, 'reason' => 'keyword_required_for_api'];
        }

        $category = trim((string)($criteria['category'] ?? 'aps')) ?: 'aps';
        $mapping = is_array($this->config['search_indexes'][$market] ?? null)
            ? $this->config['search_indexes'][$market]
            : [];
        if (!isset($mapping[$category]) || trim((string)$mapping[$category]) === '') {
            return ['ok' => false, 'reason' => 'category_not_mapped_exactly'];
        }

        $searchIndexOverride = trim((string)($criteria['searchIndex'] ?? ''));
        if ($searchIndexOverride !== '') {
            if (empty($this->config['features']['search_refinements'])) {
                return ['ok' => false, 'reason' => 'search_refinements_feature_disabled'];
            }
            $allowedIndexes = array_values(array_unique(array_map('strval', $mapping)));
            if (!in_array($searchIndexOverride, $allowedIndexes, true)) {
                return ['ok' => false, 'reason' => 'search_index_not_allowed'];
            }
        }

        $browseNodeId = trim((string)($criteria['browseNodeId'] ?? ''));
        if ($browseNodeId !== '') {
            if (empty($this->config['features']['search_refinements']) || empty($this->config['features']['browse_nodes'])) {
                return ['ok' => false, 'reason' => 'browse_node_feature_disabled'];
            }
            if (!$this->registry->isUsable($market, $browseNodeId)) {
                return ['ok' => false, 'reason' => 'browse_node_not_verified'];
            }
        }

        $condition = trim((string)($criteria['condition'] ?? ''));
        if ($condition !== '' && $condition !== 'New') {
            return ['ok' => false, 'reason' => 'condition_not_supported_exactly'];
        }
        if (trim((string)($criteria['deal'] ?? '')) !== '') {
            return ['ok' => false, 'reason' => 'deal_filter_not_supported'];
        }
        $discount = (int)($criteria['discount'] ?? 0);
        if ($discount >= 100) {
            return ['ok' => false, 'reason' => 'discount_100_not_supported_by_api'];
        }

        // The client checks circuit and budget after looking for fresh cache.
        // Avoid two redundant state reads on the cache-enabled search path.
        if ($allowCache) return ['ok' => true, 'reason' => 'ready'];
        $circuit = $this->client->circuitStatus($market);
        if (!empty($circuit['open'])) {
            return [
                'ok' => false,
                'reason' => 'circuit_open',
                'retry_after' => (int)($circuit['retry_after'] ?? 0),
            ];
        }

        $budget = $this->client->budgetStatus();
        if (!empty($budget['configured']) && empty($budget['daily_cap_disabled']) && (int)($budget['remaining'] ?? 0) <= 0) {
            return ['ok' => false, 'reason' => 'daily_soft_cap'];
        }

        return ['ok' => true, 'reason' => 'ready'];
    }

    public function isAvailable(array $criteria): bool {
        return !empty($this->availability($criteria)['ok']);
    }

    /**
     * Diagnostica locale/preflight: non esegue OAuth né chiamate catalogo.
     * Espone solo booleani e reason-code tecnici non sensibili.
     */
    public function diagnosticStatus(array $criteria): array {
        $availability = $this->availability($criteria);
        $market = strtoupper(trim((string)($criteria['market'] ?? 'IT')));
        $budget = $this->client->budgetStatus();
        $circuit = $this->client->circuitStatus($market);
        return [
            'ok' => !empty($availability['ok']),
            'reason' => (string)($availability['reason'] ?? 'unknown'),
            'credentials_present' => $this->client->hasCredentials($market),
            'credential_source' => $this->client->credentialSource($market),
            'credential_version' => $this->client->credentialVersion($market),
            'budget_configured' => !empty($budget['configured']),
            'budget_policy' => (string)($budget['policy'] ?? 'local_safety_cap'),
            'budget_source' => (string)($budget['source'] ?? ''),
            'budget_max_tps' => max(0.0, (float)($budget['max_tps'] ?? 0)),
            'budget_max_tpd' => max(0, (int)($budget['max_tpd'] ?? 0)),
            'budget_used_today' => max(0, (int)($budget['used_today'] ?? 0)),
            'budget_remaining' => !empty($budget['daily_cap_disabled']) ? null : max(0, (int)($budget['remaining'] ?? 0)),
            'budget_daily_cap_disabled' => !empty($budget['daily_cap_disabled']),
            'amazon_quota_known' => !empty($budget['amazon_quota_known']),
            'circuit_open' => !empty($circuit['open']),
            'circuit_retry_after' => max(0, (int)($circuit['retry_after'] ?? 0)),
        ];
    }

    public function search(array $criteria): array {
        // The client checks a valid, same-market cache before the circuit and budget.
        $availability = $this->availability($criteria, true);
        if (empty($availability['ok'])) {
            return [
                'ok' => false,
                'provider' => 'creators',
                'fallback' => true,
                'reason' => (string)($availability['reason'] ?? 'unavailable'),
                'items' => [],
            ];
        }

        $marketCode = strtoupper((string)$criteria['market']);
        $market = $this->markets[$marketCode];
        $marketConfig = $this->config['marketplace'][$marketCode];
        $marketplace = (string)$marketConfig['domain'];
        $payload = $this->buildPayload($criteria, $marketCode, $marketplace, (string)$market['tag']);
        $response = $this->client->searchItems($payload, $marketplace, $marketCode);
        if (empty($response['ok'])) {
            return [
                'ok' => false,
                'provider' => 'creators',
                'fallback' => true,
                'reason' => (string)($response['reason'] ?? 'api_error'),
                'status' => (int)($response['status'] ?? 0),
                'retry_after' => (int)($response['retry_after'] ?? 0),
                'items' => [],
            ];
        }

        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $refinements = $this->normalizeSearchRefinements($data, $marketCode);
        if (!empty($refinements['browse_nodes'])) {
            $this->registry->recordRefinements($marketCode, $refinements['browse_nodes']);
        }
        return [
            'ok' => true,
            'provider' => 'creators',
            'fallback' => false,
            'cache' => (string)($response['cache'] ?? 'miss'),
            'items' => $this->normalizeItems($data, $marketplace,isset($response['fetched_at'])?(int)$response['fetched_at']:null),
            'raw_count' => count((array)($data['searchResult']['items'] ?? [])),
            'no_results' => !empty($response['no_results']),
            'total' => (int)($data['searchResult']['totalResultCount'] ?? 0),
            'total_known' => is_int($data['searchResult']['totalResultCount'] ?? null) && $data['searchResult']['totalResultCount'] >= 0,
            'refinements' => $refinements,
            // Keep Amazon-provided URLs byte-for-byte as received; do not add or rewrite tag/linkCode.
            'search_url' => $this->acceptAmazonUrl((string)($data['searchResult']['searchURL'] ?? ''), $marketplace),
        ];
    }

    /** Cache-only lookup with the normal marketplace, tag, configuration and payload checks. */
    public function cachedSearch(array $criteria): ?array {
        if (empty($this->availability($criteria,true)['ok'])) return null;
        $market=strtoupper((string)$criteria['market']);
        $domain=(string)$this->config['marketplace'][$market]['domain'];
        $payload=$this->buildPayload($criteria,$market,$domain,(string)$this->markets[$market]['tag']);
        $response=$this->client->cachedSearchItems($payload,$domain,$market);
        if (!$response) return null;
        $data=$response['data'];
        return ['ok'=>true,'status'=>200,'provider'=>'creators','cache'=>'compatible_hit','items'=>$this->normalizeItems($data,$domain,(int)$response['fetched_at']),
            'raw_count'=>count((array)($data['searchResult']['items']??[])), 'total'=>(int)($data['searchResult']['totalResultCount']??0),
            'total_known'=>is_int($data['searchResult']['totalResultCount']??null) && $data['searchResult']['totalResultCount']>=0];
    }

    public function recordFallback(string $reason, string $marketCode): void {
        $this->client->recordFallback($reason, strtoupper($marketCode), 'search');
    }

    private function buildPayload(array $criteria, string $marketCode, string $marketplace, string $partnerTag): array {
        $searchCfg = is_array($this->config['search'] ?? null) ? $this->config['search'] : [];
        $itemCount = max(1, min(10, (int)($searchCfg['item_count'] ?? 5)));
        $category = trim((string)($criteria['category'] ?? 'aps')) ?: 'aps';
        $searchIndexOverride = trim((string)($criteria['searchIndex'] ?? ''));
        $searchIndex = $searchIndexOverride !== ''
            ? $searchIndexOverride
            : (string)$this->config['search_indexes'][$marketCode][$category];
        $marketCfg = is_array($this->config['marketplace'][$marketCode] ?? null)
            ? $this->config['marketplace'][$marketCode]
            : [];

        $resources = array_values(array_unique(array_map('strval', (array)($searchCfg['resources'] ?? ['itemInfo.title']))));
        if (!empty($this->config['features']['search_refinements'])) {
            $resources[] = 'searchRefinements';
        }
        $resources = array_values(array_unique($resources));
        sort($resources, SORT_STRING);

        $payload = [
            'keywords' => trim((string)$criteria['q']),
            'partnerTag' => $partnerTag,
            'marketplace' => $marketplace,
            'searchIndex' => $searchIndex,
            'itemCount' => $itemCount,
            'itemPage' => max(1, min(10, (int)($criteria['page'] ?? 1))),
            'resources' => $resources,
        ];
        $browseNodeId = trim((string)($criteria['browseNodeId'] ?? ''));
        if ($browseNodeId !== '' && DF_BrowseNodeRegistry::validId($browseNodeId)) {
            $payload['browseNodeId'] = $browseNodeId;
        }

        $language = trim((string)($marketCfg['language'] ?? ''));
        if ($language !== '') {
            $payload['languagesOfPreference'] = [$language];
        }
        $currency = trim((string)($marketCfg['currency'] ?? ''));
        if ($currency !== '') {
            $payload['currencyOfPreference'] = $currency;
        }

        $discount = max(0, min(100, (int)($criteria['discount'] ?? 0)));
        if ($discount > 0 && $discount < 100) {
            $payload['minSavingPercent'] = $discount;
        }
        // Per-collection price caps, in the marketplace's smallest currency unit.
        // Never infer a deal bubble-id from this search parameter.
        $minPrice = (int)($criteria['minPrice'] ?? 0);
        if ($minPrice > 0 && $minPrice <= 100000000) {
            $payload['minPrice'] = $minPrice;
        }
        $maxPrice = (int)($criteria['maxPrice'] ?? 0);
        if ($maxPrice > 0 && $maxPrice <= 100000000) {
            $payload['maxPrice'] = $maxPrice;
        }
        if ((string)($criteria['rating'] ?? '') === '4') {
            $payload['minReviewsRating'] = 4;
        }
        if ((string)($criteria['condition'] ?? '') === 'New') {
            $payload['condition'] = 'New';
        }

        $deliveryFlags = [];
        if (!empty($criteria['prime'])) {
            $deliveryFlags[] = 'Prime';
        }
        if ((string)($criteria['shipping'] ?? '') === 'free') {
            $deliveryFlags[] = 'FreeShipping';
        }
        if (!empty($criteria['globalStore'])) {
            $deliveryFlags[] = 'AmazonGlobal';
        }
        if ($deliveryFlags) {
            $deliveryFlags = array_values(array_unique($deliveryFlags));
            sort($deliveryFlags, SORT_STRING);
            $payload['deliveryFlags'] = $deliveryFlags;
        }

        $sortMap = [
            'relevanceblender' => 'Relevance',
            'exact-aware-popularity-rank' => 'Featured',
            'price-asc-rank' => 'Price:LowToHigh',
            'price-desc-rank' => 'Price:HighToLow',
            'review-rank' => 'AvgCustomerReviews',
            'date-desc-rank' => 'NewestArrivals',
        ];
        $sort = (string)($criteria['sort'] ?? 'relevanceblender');
        if (isset($sortMap[$sort])) {
            $payload['sortBy'] = $sortMap[$sort];
        }

        return $payload;
    }

    private function acceptAmazonUrl(string $url, string $marketplace): string {
        if ($url === '') {
            return '';
        }
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https') {
            return '';
        }
        $host = strtolower((string)($parts['host'] ?? ''));
        if ($host !== strtolower($marketplace)) {
            return '';
        }
        // Acceptance is all-or-nothing: approved Amazon URLs are returned exactly as vended.
        return $url;
    }

    private function acceptAmazonImageUrl(string $url): string {
        if ($url === '') {
            return '';
        }
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https') {
            return '';
        }
        $host = strtolower((string)($parts['host'] ?? ''));
        if ($host === 'm.media-amazon.com'
            || $host === 'images-na.ssl-images-amazon.com'
            || $host === 'images-eu.ssl-images-amazon.com'
            || substr($host, -17) === '.media-amazon.com') {
            return $url;
        }
        return '';
    }


    private function normalizeSearchRefinements(array $data, string $marketCode): array {
        if (empty($this->config['features']['search_refinements'])) {
            return ['search_indexes' => [], 'browse_nodes' => []];
        }
        $raw = is_array($data['searchResult']['searchRefinements'] ?? null)
            ? $data['searchResult']['searchRefinements']
            : [];
        $out = ['search_indexes' => [], 'browse_nodes' => []];
        $allowedIndexes = array_values(array_unique(array_map(
            'strval',
            (array)($this->config['search_indexes'][$marketCode] ?? [])
        )));

        $searchIndex = is_array($raw['searchIndex'] ?? null) ? $raw['searchIndex'] : [];
        foreach ((array)($searchIndex['bins'] ?? []) as $bin) {
            if (!is_array($bin)) {
                continue;
            }
            $id = trim((string)($bin['id'] ?? ''));
            $label = trim((string)($bin['displayName'] ?? ''));
            if ($id === '' || strlen($id) > 80 || $label === '' || !in_array($id, $allowedIndexes, true)) {
                continue;
            }
            $out['search_indexes'][] = ['id' => $id, 'label' => $this->cleanText($label)];
        }

        if (!empty($this->config['features']['browse_nodes'])) {
            $browseNode = is_array($raw['browseNode'] ?? null) ? $raw['browseNode'] : [];
            foreach ((array)($browseNode['bins'] ?? []) as $bin) {
                if (!is_array($bin)) {
                    continue;
                }
                $id = trim((string)($bin['id'] ?? ''));
                $label = trim((string)($bin['displayName'] ?? ''));
                if (!DF_BrowseNodeRegistry::validId($id) || $label === '') {
                    continue;
                }
                $out['browse_nodes'][] = [
                    'id' => $id,
                    'label' => $this->cleanText($label),
                    'display_name' => $this->cleanText($label),
                ];
            }
        }

        $out['search_indexes'] = array_slice($out['search_indexes'], 0, 16);
        $out['browse_nodes'] = array_slice($out['browse_nodes'], 0, 24);
        return $out;
    }

    private function cleanText(string $value): string {
        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, 180, 'UTF-8');
        }
        return substr($value, 0, 180);
    }

    private static function safeReviewSummary($raw, string $marketplace): ?array {
        if (!is_array($raw)) return null;
        $s=$raw['starRating']['value'] ?? $raw['starRating'] ?? null;
        $c=$raw['count']['value'] ?? $raw['count'] ?? null;
        $link=$raw['link'] ?? null;
        if (!is_numeric($s) || !is_finite((float)$s) || (float)$s<=0 || (float)$s>5
            || !is_numeric($c) || !is_finite((float)$c) || (int)$c!=(float)$c || (int)$c<1) return null;
        // A review URL is optional; never synthesize one or infer ratings from search order.
        if ($link !== null && $link !== '') {
            if (!is_string($link)) return null;
            $parts=parse_url($link);
            if (!is_array($parts) || ($parts['scheme']??'')!=='https'
                || strtolower((string)($parts['host']??''))!==strtolower($marketplace)
                || strpos((string)($parts['path']??''),'/product-reviews/')===false) return null;
        } else $link = '';
        return ['starRating'=>(float)$s, 'count'=>(int)$c, 'link'=>$link];
    }

    private function normalizeItems(array $data, string $marketplace, ?int $fetchedAt=null): array {
        $items = is_array($data['searchResult']['items'] ?? null) ? $data['searchResult']['items'] : [];
        $out = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $listing = [];
            if (is_array($item['offersV2']['listings'] ?? null) && isset($item['offersV2']['listings'][0])) {
                $listing = is_array($item['offersV2']['listings'][0]) ? $item['offersV2']['listings'][0] : [];
            }
            $price = is_array($listing['price'] ?? null) ? $listing['price'] : [];
            $money = is_array($price['money'] ?? null) ? $price['money'] : [];
            $savings = is_array($price['savings'] ?? null) ? $price['savings'] : [];
            $ppu = is_array($price['pricePerUnit'] ?? null) ? $price['pricePerUnit'] : [];
            $basis = is_array($price['savingBasis']['money'] ?? null) ? $price['savingBasis']['money'] : [];
            $review = self::safeReviewSummary($item['customerReviews'] ?? null, $marketplace);
            $deal = is_array($listing['dealDetails'] ?? null) ? $listing['dealDetails'] : [];

            $unitPrice = null;
            if (isset($ppu['amount'],$ppu['currency'],$ppu['displayAmount'])
                && is_numeric($ppu['amount']) && is_finite((float)$ppu['amount']) && (float)$ppu['amount']>=0
                && strlen((string)$ppu['displayAmount']) <= 90
                && strtoupper((string)$ppu['currency'])===strtoupper((string)($money['currency']??''))) {
                $unitPrice=['amount'=>(float)$ppu['amount'],
                    'currency'=>strtoupper((string)$ppu['currency']),
                    'display'=>trim((string)$ppu['displayAmount']),
                    'source'=>'amazon_offers_v2'];
            }
            $savingMoney=is_array($savings['money']??null)?$savings['money']:[];
            $savingDisplay=is_numeric($savingMoney['amount']??null)&&(float)$savingMoney['amount']>0&&is_finite((float)$savingMoney['amount'])&&($savingMoney['currency']??'')!==''&&($savingMoney['currency']??'')===($money['currency']??'')?(string)($savingMoney['displayAmount']??''):'';
            $claimed=$deal['percentClaimed']??null;$claimed=is_numeric($claimed)&&is_finite((float)$claimed)&&(float)$claimed>=0&&(float)$claimed<=100?(float)$claimed:null;
            $end=$deal['endTime']??null;$end=is_string($end)&&preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?Z$/D',$end)?strtotime($end):false;
            $url = $this->acceptAmazonUrl((string)($item['detailPageURL'] ?? ''), $marketplace);
            $out[] = [
                'asin' => (string)($item['asin'] ?? ''),
                'title' => (string)($item['itemInfo']['title']['displayValue'] ?? ''),
                'url' => $url,
                'image' => $this->acceptAmazonImageUrl((string)($item['images']['primary']['large']['url'] ?? $item['images']['primary']['medium']['url'] ?? '')),
                'price' => [
                    'retrievedAt'=>$fetchedAt!==null&&$fetchedAt>0&&$fetchedAt<=time()?gmdate('Y-m-d\TH:i:s\Z',$fetchedAt):null,
                    'amount' => isset($money['amount']) ? (float)$money['amount'] : null,
                    'currency' => (string)($money['currency'] ?? ''),
                    'display' => (string)($money['displayAmount'] ?? ''),
                    'unitPrice'=>$unitPrice,
                ],
                'saving_percent' => isset($savings['percentage']) ? (int)$savings['percentage'] : null,
                'old_price' => (string)($basis['displayAmount'] ?? ''),
                'deal_badge' => (string)($deal['badge'] ?? ''),
                'saving_display'=>$savingDisplay,'saving_basis_label'=>(string)($price['savingBasis']['savingBasisTypeLabel']??''),
                'availability_message'=>(string)($listing['availability']['message']??''),'availability_type'=>(string)($listing['availability']['type']??''),
                'deal_end_at'=>$end!==false?$end:0,'deal_claimed'=>$claimed,
                // Official listing type and Prime access condition. Absent values stay empty.
                'brand' => (string)($item['itemInfo']['byLineInfo']['brand']['displayValue'] ?? ''),
                'condition' => (string)($listing['condition']['value'] ?? ''),
                'features' => array_values(array_filter(array_slice((array)($item['itemInfo']['features']['displayValues'] ?? []), 0, 3), 'is_string')),
                'offer_type' => (string)($listing['type'] ?? ''),
                'deal_access_type' => (string)($deal['accessType'] ?? ''),
                'merchant' => (string)($listing['merchantInfo']['name'] ?? ''),
                'review_rating' => (float)($review['starRating'] ?? 0),
                'review_count' => (int)($review['count'] ?? 0),

                // Optional: Creators API can omit customerReviews entirely;
                // do not infer rating from review-based search sort order.
                'customerReviews' => $review,
            ];
        }
        return array_slice($out, 0, 10);
    }
}
