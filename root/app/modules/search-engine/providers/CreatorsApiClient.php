<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../services/FileCache.php';
require_once __DIR__ . '/../services/ApiBudget.php';
require_once __DIR__ . '/../services/ApiLoadBalancer.php';
require_once __DIR__ . '/../services/CircuitBreaker.php';
require_once __DIR__ . '/../services/CreatorsCredentials.php';
require_once __DIR__ . '/../services/Diagnostics.php';

final class DF_CreatorsApiClient {
    private $config;
    private $cache;
    private $budget;
    private $loadBalancer;
    private $credentials;
    private $diagnostics;
    private $transport;
    private ?Closure $explicitCredentials=null;
    private $cacheDirectory;
    private $stateDirectory;
    private $circuits = [];

    public function __construct(array $config, $transport = null, ?callable $explicitCredentials=null) {
        if($explicitCredentials!==null){
            if(PHP_SAPI!=='cli'||!is_callable($transport))throw new LogicException('Explicit credentials require isolated CLI transport');
            foreach(['_test_cache_directory','_test_state_directory','_test_diagnostics_directory'] as $key){
                $path=$config[$key]??null;$tmp=realpath(sys_get_temp_dir());
                if(!is_string($path)||$tmp===false||realpath($path)!==$path||!is_dir($path)||!str_starts_with($path,$tmp.DIRECTORY_SEPARATOR))throw new LogicException('Explicit isolated directory required');
            }
            $this->explicitCredentials=Closure::fromCallable($explicitCredentials);
        }
        $this->config = $config;
        $this->transport = is_callable($transport) ? $transport : null;

        $this->cacheDirectory = (string)($config['_test_cache_directory'] ?? (dirname(__DIR__) . '/cache/creators'));
        $this->stateDirectory = (string)($config['_test_state_directory'] ?? (dirname(__DIR__) . '/runtime/state'));
        $diagnosticsDirectory = (string)($config['_test_diagnostics_directory'] ?? (dirname(__DIR__) . '/runtime/diagnostics'));

        $this->cache = new DF_FileCache($this->cacheDirectory);
        $budget = is_array($config['budget'] ?? null) ? $config['budget'] : [];
        $this->loadBalancer = new DF_ApiLoadBalancer($config, fn($market)=>$this->credentialsFor($market));
        $budget=$this->loadBalancer->budgetConfig($budget);
        $budget['_df_application']=$config['_df_application']??'Non attribuita';
        $this->budget = new DF_ApiBudget($this->stateDirectory . '/creators-budget.json', $budget,empty($config['_df_cache_read_only']));
        $this->credentials = $this->credentialsFor('');
        $this->diagnostics = new DF_Diagnostics(
            !empty($config['_df_cache_read_only']) ? ['enabled'=>false] : (is_array($config['diagnostics'] ?? null) ? $config['diagnostics'] : []),
            $diagnosticsDirectory
        );

        $cleanupBatch = max(1, (int)($config['cache']['cleanup_batch'] ?? 80));
        if (empty($config['_df_cache_read_only'])&&$this->explicitCredentials===null) $this->cache->cleanupIfDue($cleanupBatch);
    }

    private function credentialsFor(string $market): array {
        if($this->explicitCredentials===null)return $market===''?DF_CreatorsCredentials::load($this->config):DF_CreatorsCredentials::loadForMarketplace($this->config,$market);
        $c=($this->explicitCredentials)($market);
        foreach(['client_id','client_secret','credential_version','source'] as $key)if(!is_string($c[$key]??null))throw new LogicException('Invalid explicit credential shape');
        if(($c['client_id']!==''||$c['client_secret']!=='')&&!in_array($c['credential_version'],['3.1','3.2','3.3'],true))throw new LogicException('Invalid explicit credential version');
        return $c;
    }

    public function hasCredentials(string $marketCode = ''): bool {
        $c = $marketCode !== '' ? $this->credentialsFor($marketCode) : $this->credentials;
        return $c['client_id'] !== '' && $c['client_secret'] !== '';
    }

    public function credentialVersion(string $marketCode = ''): string {
        $c = $marketCode !== '' ? $this->credentialsFor($marketCode) : $this->credentials;
        return (string)$c['credential_version'];
    }

    public function credentialSource(string $marketCode = ''): string {
        $c = $marketCode !== '' ? $this->credentialsFor($marketCode) : $this->credentials;
        $source = (string)($c['source'] ?? 'none');
        return in_array($source, ['environment', 'private_file', 'mixed', 'none', 'marketplace_private_file', 'invalid_marketplace_profile'], true) ? $source : 'none';
    }

    public function budgetConfigured(): bool {
        return $this->budget->isConfigured();
    }

    public function budgetStatus(): array {
        $status=$this->budget->status();
        unset($status['stats']['profiles']); // private accounting keys are only for the authorized snapshot reader
        return $status;
    }

    public function circuitStatus(string $marketCode = 'IT'): array {
        return $this->circuitFor($marketCode)->status();
    }

    public function recordFallback(string $reason, string $marketCode, string $operation = 'search'): void {
        $operation = strtolower(trim($operation)) ?: 'search';
        $marketCode = strtoupper(trim($marketCode));
        $this->budget->recordFallback($operation, $marketCode);
        $this->diagnostics->event('provider.fallback', [
            'provider' => 'legacy',
            'fallback' => true,
            'reason' => $reason,
            'marketplace' => $marketCode,
            'operation' => $operation,
        ]);
    }

    public function searchItems(array $payload, string $marketplace, string $marketCode): array {
        $result = $this->catalogRequest(
            'search',
            'creators-search',
            '/catalog/v1/searchItems',
            $payload,
            $marketplace,
            $marketCode
        );
        if (empty($result['ok'])) {
            return $result;
        }
        $data = is_array($result['data'] ?? null) ? $result['data'] : [];
        if (!isset($data['searchResult']) && !empty($data['errors'])) {
            return ['ok' => false, 'status' => 502, 'reason' => 'api_result_missing'];
        }
        return $result;
    }

    /** Exact-payload positive cache lookup. Never falls back to another credential,
     * touches budget, refreshes the TTL, or performs a remote request. */
    public function cachedSearchItems(array $payload, string $marketplace, string $marketCode): ?array {
        if (($this->config['marketplace'][$marketCode]['domain']??null)!==$marketplace
            || ($payload['marketplace']??null)!==$marketplace || trim((string)($payload['partnerTag']??''))==='') return null;
        $credentials=$this->credentialsFor($marketCode);
        if ($credentials['client_id']==='' || $credentials['client_secret']==='') return null;
        $partition=$this->loadBalancer->enabled() || ($credentials['source']??'')==='marketplace_private_file'
            ? '|credential:'.hash('sha256',$credentials['client_id'].'|'.$credentials['credential_version']) : '';
        $key=$marketplace.'|'.$this->canonicalJson($payload).$partition;
        $entry=$this->freshCatalogCache('creators-search',$key,$payload,$marketCode,$credentials);
        if (!$entry || !empty($entry['no_results']) || time()-$entry['stored_at']>3300) return null;
        return ['ok'=>true,'status'=>200,'data'=>$entry['value'],'cache'=>'compatible_hit','fetched_at'=>$entry['stored_at']];
    }

    public function getItems(
        array $payload,
        string $marketplace,
        string $marketCode,
        string $operation = 'get_items'
    ): array {
        $operation = in_array($operation, ['get_items', 'comparison'], true) ? $operation : 'get_items';
        return $this->catalogRequest(
            $operation,
            'creators-items',
            '/catalog/v1/getItems',
            $payload,
            $marketplace,
            $marketCode
        );
    }

    public function getBrowseNodes(array $payload, string $marketplace, string $marketCode): array {
        $result = $this->catalogRequest(
            'browse_nodes',
            'creators-browse-nodes',
            '/catalog/v1/getBrowseNodes',
            $payload,
            $marketplace,
            $marketCode
        );
        if (empty($result['ok'])) {
            return $result;
        }
        $data = is_array($result['data'] ?? null) ? $result['data'] : [];
        if (!isset($data['browseNodesResult']) && !empty($data['errors'])) {
            return ['ok' => false, 'status' => 502, 'reason' => 'api_result_missing'];
        }
        return $result;
    }

    private function catalogRequest(
        string $operation,
        string $cacheNamespace,
        string $endpointPath,
        array $payload,
        string $marketplace,
        string $marketCode
    ): array {
        $marketCode = strtoupper(trim($marketCode));
        // Explicit administrator blocks remain authoritative, including in
        // server-private overrides that have not yet been updated.
        if (in_array($marketCode, array_map('strtoupper', (array)($this->config['blocked_marketplaces'] ?? [])), true)) {
            return ['ok'=>false, 'status'=>403, 'reason'=>'marketplace_approval_pending'];
        }
        // Approved markets and owner-requested API trials have distinct meaning.
        // Trial membership does NOT assert permission; Amazon validates the tag
        // and authorization, and denied results remain unavailable.
        if (isset($this->config['approved_marketplaces'])) {
            $approved = array_values(array_unique(array_merge(
                array_map('strtoupper', (array)$this->config['approved_marketplaces']),
                array_map('strtoupper', (array)($this->config['api_attempt_marketplaces'] ?? []))
            )));
            if (!in_array($marketCode, $approved, true)) {
                return ['ok'=>false, 'status'=>403, 'reason'=>'marketplace_approval_pending'];
            }
        }
        if ($this->loadBalancer->enabled() && (($this->config['marketplace'][$marketCode]['domain']??null)!==$marketplace || (isset($payload['marketplace']) && $payload['marketplace']!==$marketplace) || trim((string)($payload['partnerTag']??''))==='')) return ['ok'=>false,'status'=>403,'reason'=>'marketplace_configuration_invalid'];
        $selectedCredentials = $this->credentialsFor($marketCode);
        if ($selectedCredentials['client_id'] === '' || $selectedCredentials['client_secret'] === '') {
            return ['ok'=>false, 'status'=>503, 'reason'=>'credentials_missing_for_marketplace'];
        }
        // Avoid serving cached results across different Amazon credential owners.
        // Preserve the pre-existing cache keys for the unmapped default profile.
        $credentialPartition = $this->loadBalancer->enabled() || ($selectedCredentials['source'] ?? '') === 'marketplace_private_file'
            ? '|credential:' . hash('sha256', $selectedCredentials['client_id'] . '|' . $selectedCredentials['credential_version'])
            : '';
        $cacheKey = $marketplace . '|' . $this->canonicalJson($payload) . $credentialPartition;
        $cached = $this->freshCatalogCache($cacheNamespace, $cacheKey, $payload, $marketCode, $selectedCredentials);
        if (is_array($cached)) {
            $this->budget->recordCacheDecision('direct_hit', $operation, $marketCode, !empty($cached['no_results']));
            $this->diagnostics->event('api.cache_hit', [
                'provider' => 'creators',
                'cache' => 'hit',
                'marketplace' => $marketCode,
                'operation' => $operation,
            ]);
            return ['ok' => true, 'status' => 200, 'data' => $cached['value'], 'cache' => 'hit', 'fetched_at' => $cached['stored_at']] + (!empty($cached['no_results']) ? ['no_results'=>true] : []);
        }

        $lockWaitMs = max(0, (int)($this->config['cache']['lock_wait_ms'] ?? 2000));
        $lock = $this->cache->acquireLock($cacheNamespace, $cacheKey, $lockWaitMs);
        if (!$lock) {
            $this->recordCacheDecision('lock_busy', $operation, $marketCode);
            return ['ok' => false, 'status' => 503, 'reason' => 'cache_lock_busy'];
        }

        try {
            $cached = $this->freshCatalogCache($cacheNamespace, $cacheKey, $payload, $marketCode, $selectedCredentials);
            if (is_array($cached)) {
                $this->recordCacheDecision('coalesced_hit', $operation, $marketCode, !empty($cached['no_results']));
                return ['ok' => true, 'status' => 200, 'data' => $cached['value'], 'cache' => 'hit_after_lock', 'fetched_at' => $cached['stored_at']] + (!empty($cached['no_results']) ? ['no_results'=>true] : []);
            }

            $group=null;
            if ($this->loadBalancer->enabled()) {
                // Alternate profiles are explicitly authorized for this target. Keep the
                // target, payload and partner tag unchanged; partition cached data by owner.
                $candidates=$this->loadBalancer->candidates($marketCode);
                foreach($candidates as $candidate){
                    if($candidate['source']===$marketCode||!empty($this->config['_df_portal_market_credentials']))continue;
                    $alt=$candidate['credentials'];
                    $altKey=$marketplace . '|' . $this->canonicalJson($payload) . '|credential:' . hash('sha256',$alt['client_id'].'|'.$alt['credential_version']);
                    $cached=$this->freshCatalogCache($cacheNamespace,$altKey,$payload,$marketCode,$alt);
                    if(is_array($cached)){
                        $this->recordCacheDecision('coalesced_hit',$operation,$marketCode,!empty($cached['no_results']));
                        return ['ok'=>true,'status'=>200,'data'=>$cached['value'],'cache'=>'hit_after_lock','fetched_at'=>$cached['stored_at']] + (!empty($cached['no_results']) ? ['no_results'=>true] : []);
                    }
                }
            }
            $circuit = $this->circuitFor($marketCode)->status();
            if (!empty($circuit['open'])) {
                $this->recordCacheDecision('miss', $operation, $marketCode);
                $this->recordBlocked('circuit_blocked', 'circuit_open', $operation, $marketCode);
                return [
                    'ok' => false,
                    'status' => 503,
                    'reason' => 'circuit_open',
                    'retry_after' => (int)($circuit['retry_after'] ?? 60),
                ];
            }

            if ($this->loadBalancer->enabled()) {
                $status=$this->budget->status()['load_balancer'];
                $choice=$this->loadBalancer->choose($marketCode,$status['groups'],fn($g,$source)=>(empty($this->config['_df_portal_market_credentials'])||$source===$marketCode)&&empty($this->circuitFor($source)->status()['open'])&&!empty($this->budget->canAttempt($operation,$marketCode,$g)['ok']));
                if($choice===null){
                    $reason='load_balancer_unavailable';
                    if($candidates){$decision=$this->budget->canAttempt($operation,$marketCode,$candidates[0]['group']);$reason=(string)($decision['reason']??$reason);}
                    $this->recordCacheDecision('miss',$operation,$marketCode);
                    $this->recordBlocked('budget_blocked',$reason,$operation,$marketCode);
                    return ['ok'=>false,'status'=>429,'reason'=>$reason];
                }
                $group=$choice['group'];$selectedCredentials=$choice['credentials'];
                if($choice['source']!==$marketCode)$cacheKey=$marketplace.'|'.$this->canonicalJson($payload).'|credential:'.hash('sha256',$selectedCredentials['client_id'].'|'.$selectedCredentials['credential_version']);
            }
            $this->recordCacheDecision('miss', $operation, $marketCode);
            $compareSearch = $operation === 'search' && ($this->config['_df_application'] ?? '') === 'Compare';
            // Separate failure state: exact request, marketplace and actual credential; never a catalogue result.
            $failureKey = $cacheKey . '|owner:' . hash('sha256', $selectedCredentials['client_id'].'|'.$selectedCredentials['credential_version']);
            if ($compareSearch && $this->cache->get('creators-search-hold', $failureKey) === true) {
                $this->budget->recordFailureSuppression($operation, $marketCode);
                $this->diagnostics->event('api.failure_suppressed', ['marketplace'=>$marketCode,'operation'=>$operation,'reason'=>'request_failure_cooldown','application'=>'Compare']);
                return ['ok'=>false,'status'=>503,'reason'=>'request_failure_cooldown'];
            }
            $preflight = $this->budget->canAttempt($operation, $marketCode, $group);
            if (empty($preflight['ok'])) {
                $this->recordBlocked('budget_blocked', (string)($preflight['reason'] ?? 'budget_denied'), $operation, $marketCode);
                return [
                    'ok' => false,
                    'status' => 429,
                    'reason' => (string)($preflight['reason'] ?? 'budget_denied'),
                    'retry_after_ms' => (int)($preflight['retry_after_ms'] ?? 0),
                ];
            }

            $token = $this->accessToken($marketCode, $operation, $selectedCredentials);
            if (empty($token['ok'])) {
                if ((int)($token['status']??0)===429) $this->budget->holdGroups(max((int)($token['retry_after']??0),(int)($this->config['circuit_breaker']['throttle_seconds']??120)));
                $this->recordBlocked('oauth_blocked', (string)($token['reason'] ?? 'oauth_error'), $operation, $marketCode);
                return $token;
            }

            $profileKey=DF_ApiBudget::profileKey($selectedCredentials['client_id']);
            $budget = $this->budget->tryConsume($operation, $marketCode, $group,$profileKey);
            // Wait once only for a local TPS denial; never retry a remote 429.
            if(($operation==='comparison'||($compareSearch&&($this->config['_df_compare_prime']??false)===true))&&empty($budget['ok'])&&in_array($budget['reason']??'',['tps_soft_cap','group_tps_soft_cap'],true)){
                $wait=(int)($budget['retry_after_ms']??0);
                if($wait>0&&$wait<=1500){usleep(($wait+10)*1000);$budget=$this->budget->tryConsume($operation,$marketCode,$group,$profileKey);$this->budget->recordPacing(!empty($budget['ok']),$operation,$marketCode);}
            }
            if (empty($budget['ok'])) {
                $this->recordBlocked('budget_blocked', (string)($budget['reason'] ?? 'budget_denied'), $operation, $marketCode);
                return [
                    'ok' => false,
                    'status' => 429,
                    'reason' => (string)($budget['reason'] ?? 'budget_denied'),
                    'retry_after_ms' => (int)($budget['retry_after_ms'] ?? 0),
                ];
            }

            $base = rtrim((string)($this->config['api_base_url'] ?? 'https://creatorsapi.amazon'), '/');
            $response = $this->httpPostJson(
                $base . $endpointPath,
                $payload,
                [
                    'Authorization: Bearer ' . $token['token'],
                    'Content-Type: application/json',
                    'Accept: application/json',
                    'x-marketplace: ' . $marketplace,
                    'User-Agent: ' . $this->userAgent(),
                ]
            );

            if (empty($response['ok'])) {
                if ((int)($response['status']??0)===429) $this->budget->holdGroups(max((int)($response['retry_after']??0),(int)($this->config['circuit_breaker']['throttle_seconds']??120)));
                $this->budget->recordOutcome(false, $operation, $marketCode);
                $this->openCircuitForFailure($response, $marketCode);
                if ($compareSearch && (int)($response['status']??0) === 400) $this->cache->set('creators-search-hold',$failureKey,true,60);
                $this->diagnostics->event('api.failure', [
                    'provider' => 'creators',
                    'marketplace' => $marketCode,
                    'operation' => $operation,
                    'status' => (int)($response['status'] ?? 0),
                    'upstream_status' => (int)($response['status'] ?? 0),
                    'application' => $this->config['_df_application'] ?? 'Non attribuita',
                    'reason' => (string)($response['reason'] ?? 'api_error'),
                    'amazon_type' => (string)($response['amazon_type'] ?? ''),
                    'amazon_reason' => (string)($response['amazon_reason'] ?? ''),
                    'retry_after' => (int)($response['retry_after'] ?? 0),
                    'fallback' => $operation === 'search',
                ]);
                return $response;
            }

            $data = json_decode((string)$response['body'], true);
            if (!is_array($data)) {
                $this->budget->recordOutcome(false, $operation, $marketCode);
                if ($compareSearch) $this->cache->set('creators-search-hold',$failureKey,true,60);
                $this->diagnostics->event('api.failure', $this->invalidResultContext($response,$marketCode,$operation,'invalid_json'));
                return ['ok' => false, 'status' => 502, 'reason' => 'invalid_json'];
            }

            // An explicit HTTP 200 NoResults is a successful empty SearchItems,
            // not an error-only catalogue response. Never reinterpret mixed errors
            // or usable partial results, or any non-SearchItems operation.
            if ($operation === 'search' && (int)$response['status'] === 200 && $this->explicitNoResults($data)) {
                $empty = ['searchResult'=>['items'=>[], 'totalResultCount'=>0]];
                $this->circuitFor($marketCode)->clear();
                $this->budget->recordOutcome(true, $operation, $marketCode, true);
                $this->cache->set('creators-search-empty', $this->emptySearchKey($cacheKey,$marketCode,$selectedCredentials), true, min(300,$this->catalogCacheTtl($payload)));
                $this->diagnostics->event('api.no_results', [
                    'provider'=>'creators','marketplace'=>$marketCode,'operation'=>$operation,
                    'application'=>$this->config['_df_application']??'Non attribuita',
                    'status'=>200,'upstream_status'=>200,'amazon_type'=>'NoResults','cache'=>'miss',
                ]);
                return ['ok'=>true,'status'=>200,'data'=>$empty,'cache'=>'miss','fetched_at'=>time(),'no_results'=>true];
            }
            if (!$this->validCatalogResponse($cacheNamespace, $data)) {
                $this->budget->recordOutcome(false, $operation, $marketCode);
                if ($compareSearch) $this->cache->set('creators-search-hold',$failureKey,true,60);
                $this->diagnostics->event('api.failure', $this->invalidResultContext($response,$marketCode,$operation,'api_result_missing'));
                return ['ok'=>false,'status'=>502,'reason'=>'api_result_missing'];
            }
            $this->circuitFor($marketCode)->clear();
            $this->budget->recordOutcome(true, $operation, $marketCode);
            $ttl = $this->catalogCacheTtl($payload);
            $this->cache->set($cacheNamespace, $cacheKey, $data, $ttl);
            $this->diagnostics->event('api.success', [
                'provider' => 'creators',
                'marketplace' => $marketCode,
                'operation' => $operation,
                'status' => (int)$response['status'],
                'cache' => 'miss',
                'used_today' => (int)($budget['used_today'] ?? 0),
                'soft_cap' => (int)($budget['soft_cap'] ?? 0),
            ]);
            return ['ok' => true, 'status' => (int)$response['status'], 'data' => $data, 'cache' => 'miss', 'fetched_at' => time()];
        } finally {
            $this->cache->releaseLock($lock);
        }
    }

    private function invalidResultContext(array $response,string $marketCode,string $operation,string $reason): array {
        return ['marketplace'=>$marketCode,'operation'=>$operation,'status'=>502,'upstream_status'=>(int)($response['status']??0),
            'reason'=>$reason,'application'=>$this->config['_df_application']??'Non attribuita',
            'amazon_type'=>$response['amazon_type']??'','amazon_reason'=>$response['amazon_reason']??''];
    }

    private function recordCacheDecision(string $decision, string $operation, string $marketCode, bool $noResults = false): void {
        $this->budget->recordCacheDecision($decision, $operation, $marketCode, $noResults);
        $this->diagnostics->event($decision === 'coalesced_hit' ? 'api.cache_hit_after_lock' : 'api.cache_miss', [
            'provider'=>'creators', 'cache'=>$decision, 'marketplace'=>$marketCode, 'operation'=>$operation,
        ]);
    }

    private function recordBlocked(string $kind, string $reason, string $operation, string $marketCode): void {
        $this->budget->recordBlocked($kind, $operation, $marketCode,$reason);
        $this->diagnostics->event('api.' . $kind, [
            'provider'=>'creators', 'reason'=>$reason, 'marketplace'=>$marketCode, 'operation'=>$operation,
        ]);
    }

    private function accessToken(string $marketCode, string $operation, array $selectedCredentials): array {
        if ($selectedCredentials['client_id'] === '' || $selectedCredentials['client_secret'] === '') {
            return ['ok' => false, 'status' => 503, 'reason' => 'credentials_missing'];
        }

        $cacheKey = $selectedCredentials['client_id'] . '|' . $selectedCredentials['credential_version'];
        $cached = $this->cache->get('creators-token', $cacheKey);
        if (is_array($cached) && !empty($cached['access_token'])) {
            $this->diagnostics->event('oauth.cache_hit', [
                'oauth' => 'token_cache_hit',
                'marketplace' => $marketCode,
                'operation' => $operation,
            ]);
            return ['ok' => true, 'token' => (string)$cached['access_token'], 'cache' => 'hit'];
        }

        $tokenLockWaitMs = max(0, (int)($this->config['cache']['lock_wait_ms'] ?? 2000));
        $lock = $this->cache->acquireLock('creators-token', $cacheKey, $tokenLockWaitMs);
        if (!$lock) {
            return ['ok' => false, 'status' => 503, 'reason' => 'token_lock_unavailable'];
        }

        try {
            $cached = $this->cache->get('creators-token', $cacheKey);
            if (is_array($cached) && !empty($cached['access_token'])) {
                return ['ok' => true, 'token' => (string)$cached['access_token'], 'cache' => 'hit_after_lock'];
            }

            $endpoint = $this->tokenEndpoint((string)$selectedCredentials['credential_version']);
            $payload = [
                'grant_type' => 'client_credentials',
                'client_id' => $selectedCredentials['client_id'],
                'client_secret' => $selectedCredentials['client_secret'],
                'scope' => (string)($this->config['token_scope'] ?? 'creatorsapi::default'),
            ];
            $response = $this->httpPostJson($endpoint, $payload, [
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: ' . $this->userAgent(),
            ]);
            if (empty($response['ok'])) {
                // OAuth is credential-level, but keeping the breaker marketplace-scoped
                // prevents one unavailable target locale from poisoning all comparisons.
                $this->openCircuitForFailure($response, $marketCode);
                $this->diagnostics->event('oauth.failure', [
                    'oauth' => 'failed',
                    'marketplace' => $marketCode,
                    'operation' => $operation,
                    'status' => (int)($response['status'] ?? 0),
                    'reason' => (string)($response['reason'] ?? 'oauth_error'),
                    'amazon_type' => (string)($response['amazon_type'] ?? ''),
                    'fallback' => $operation === 'search',
                ]);
                return $response;
            }

            $data = json_decode((string)$response['body'], true);
            if (!is_array($data) || empty($data['access_token'])) {
                return ['ok' => false, 'status' => 502, 'reason' => 'token_response_invalid'];
            }
            $expiresIn = max(1, (int)($data['expires_in'] ?? 3600));
            $skew = max(0, (int)($this->config['cache']['token_expiry_skew'] ?? 90));
            $skew = min($skew, max(0, $expiresIn - 1));
            $ttl = max(1, $expiresIn - $skew);
            $this->cache->set('creators-token', $cacheKey, ['access_token' => (string)$data['access_token']], $ttl);
            $this->diagnostics->event('oauth.success', [
                'oauth' => 'token_refreshed',
                'marketplace' => $marketCode,
                'operation' => $operation,
                'status' => (int)$response['status'],
            ]);
            return ['ok' => true, 'token' => (string)$data['access_token'], 'cache' => 'miss'];
        } finally {
            $this->cache->releaseLock($lock);
        }
    }

    private function circuitFor(string $marketCode): DF_CircuitBreaker {
        $marketCode = strtoupper(trim($marketCode));
        if ($marketCode === '' || preg_match('/^[A-Z0-9_-]{1,12}$/', $marketCode) !== 1) {
            $marketCode = 'GLOBAL';
        }
        if (!isset($this->circuits[$marketCode])) {
            $this->circuits[$marketCode] = new DF_CircuitBreaker(
                $this->stateDirectory . '/creators-circuit-' . strtolower($marketCode) . '.json'
            );
        }
        return $this->circuits[$marketCode];
    }

    private function tokenEndpoint(string $version): string {
        if ($version === '3.1') {
            return 'https://api.amazon.com/auth/o2/token';
        }
        if ($version === '3.3') {
            return 'https://api.amazon.co.jp/auth/o2/token';
        }
        return 'https://api.amazon.co.uk/auth/o2/token';
    }

    private function userAgent(): string {
        $value = trim((string)($this->config['user_agent'] ?? ''));
        return $value !== '' ? $value : 'DealFinderTool/4.1.18';
    }

    /** Do not extend existing catalog entries when a marketplace is unavailable. */
    private function freshCatalogCache(string $namespace, string $key, array $payload, string $marketCode, array $credentials): ?array {
        $entry = $this->cache->entry($namespace, $key);
        $ttl = $this->catalogCacheTtl($payload);
        if ($entry !== null && is_array($entry['value']) && $this->validCatalogResponse($namespace, $entry['value'])
            && time() - $entry['stored_at'] < $ttl) return $entry;
        if ($namespace !== 'creators-search') return null;
        $empty = $this->cache->entry('creators-search-empty', $this->emptySearchKey($key,$marketCode,$credentials));
        if ($empty === null || $empty['value'] !== true || time() - $empty['stored_at'] >= min(300,$ttl)) return null;
        return ['value'=>['searchResult'=>['items'=>[], 'totalResultCount'=>0]],'stored_at'=>$empty['stored_at'],'no_results'=>true];
    }

    private function emptySearchKey(string $key,string $marketCode,array $credentials): string {
        return $key.'|market:'.$marketCode.'|owner:'.hash('sha256',$credentials['client_id'].'|'.$credentials['credential_version']);
    }

    /** Accept only the observed exact Amazon code, never a message or a guess. */
    private function explicitNoResults(array $data): bool {
        if (array_key_exists('searchResult',$data)) {
            $r=$data['searchResult'];
            if (!is_array($r)) return false;
            if (array_key_exists('items',$r) && $r['items'] !== []) return false;
            if (array_key_exists('totalResultCount',$r) && $r['totalResultCount'] !== 0) return false;
        }
        $found=false;
        foreach (['type','code','reason'] as $field) {
            if (!array_key_exists($field,$data)) continue;
            if ($field === 'reason' && ($data[$field] === '' || $data[$field] === null)) continue;
            if ($data[$field] !== 'NoResults') return false;
            if ($field !== 'reason') $found=true;
        }
        if (array_key_exists('errors',$data)) {
            $errors=$data['errors'];
            if (!is_array($errors) || array_values($errors)!==$errors) return false;
            foreach ($errors as $error) {
                if (!is_array($error)) return false;
                $identified=false;
                foreach (['type','code','reason'] as $field) {
                    if (!array_key_exists($field,$error)) continue;
                    if ($field === 'reason' && ($error[$field] === '' || $error[$field] === null)) continue;
                    if ($error[$field] !== 'NoResults') return false;
                    if ($field !== 'reason') $identified=true;
                }
                if (!$identified) return false;
                $found=true;
            }
        }
        return $found;
    }

    /** A partial response with usable items is valid; an error-only envelope is not. */
    private function validCatalogResponse(string $namespace, array $data): bool {
        if ($namespace === 'creators-search') {
            $result = $data['searchResult'] ?? null;
            if (!is_array($result)) return false;
            if (isset($result['items']) && is_array($result['items'])) return $result['items'] !== [] || empty($data['errors']);
            return ($result['totalResultCount'] ?? null) === 0 && empty($data['errors']);
        }
        if ($namespace === 'creators-items') $items = ($data['itemsResult'] ?? $data['itemResults'] ?? [])['items'] ?? null;
        elseif ($namespace === 'creators-browse-nodes') $items = ($data['browseNodesResult'] ?? [])['browseNodes'] ?? null;
        else return false;
        return is_array($items) && ($items !== [] || empty($data['errors']));
    }

    private function catalogCacheTtl(array $payload): int {
        $resources = is_array($payload['resources'] ?? null) ? $payload['resources'] : [];
        $ttls = [];
        foreach ($resources as $resource) {
            if (stripos((string)$resource, 'offersV2.') === 0) $ttls[] = max(60, min(86400, (int)($this->config['cache']['offers_ttl'] ?? 3600)));
            elseif (stripos((string)$resource, 'browseNodeInfo.') === 0) $ttls[] = max(60, min(86400, (int)($this->config['cache']['browse_node_info_ttl'] ?? 3600)));
            elseif (stripos((string)$resource, 'browseNodes.') === 0) $ttls[] = max(60, min(86400, (int)($this->config['cache']['browse_nodes_ttl'] ?? 86400)));
            else $ttls[] = max(60, min(86400, (int)($this->config['cache']['default_ttl'] ?? 86400)));
        }
        return $ttls ? min($ttls) : max(60, min(86400, (int)($this->config['cache']['default_ttl'] ?? 86400)));
    }

    private function openCircuitForFailure(array $response, string $marketCode): void {
        $status = (int)($response['status'] ?? 0);
        $cfg = is_array($this->config['circuit_breaker'] ?? null) ? $this->config['circuit_breaker'] : [];
        $circuit = $this->circuitFor($marketCode);
        if ($status === 429) {
            $seconds = (int)($response['retry_after'] ?? 0);
            if ($seconds <= 0) $seconds = (int)($cfg['throttle_seconds'] ?? 120);
            $circuit->open('throttled', max(1, $seconds));
        } elseif ($status === 401 || $status === 403
            || ($status === 400 && in_array((string)($response['amazon_reason'] ?? ''), ['InvalidPartnerTag', 'InvalidAssociate'], true))) {
            // Pending marketplace tags can fail before Associates approval.
            // Do not repeat deterministic authorization failures on refresh.
            $circuit->open('auth_or_access', max(1, (int)($cfg['auth_seconds'] ?? 600)));
        } elseif ($status >= 500) {
            $circuit->open('server_error', max(1, (int)($cfg['server_error_seconds'] ?? 60)));
        } elseif ($status === 0) {
            $circuit->open('network_error', max(1, (int)($cfg['network_error_seconds'] ?? 60)));
        }
    }

    private function httpPostJson(string $url, array $payload, array $headers): array {
        if (!$this->isAllowedOutboundUrl($url)) {
            return ['ok' => false, 'status' => 0, 'reason' => 'outbound_url_rejected'];
        }
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($body)) {
            return ['ok' => false, 'status' => 0, 'reason' => 'request_encode_failed'];
        }
        if ($this->transport) {
            $response = call_user_func($this->transport, $url, $body, $headers);
            if (!is_array($response)) {
                return ['ok' => false, 'status' => 0, 'reason' => 'mock_transport_invalid'];
            }
            return $this->normalizeHttpResponse($response);
        }

        $timeouts = is_array($this->config['timeouts'] ?? null) ? $this->config['timeouts'] : [];
        $connectTimeout = max(1, (int)($timeouts['connect_seconds'] ?? 3));
        $requestTimeout = max($connectTimeout, (int)($timeouts['request_seconds'] ?? 8));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            $responseHeaders = [];
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => $connectTimeout,
                CURLOPT_TIMEOUT => $requestTimeout,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_PROTOCOLS => defined('CURLPROTO_HTTPS') ? CURLPROTO_HTTPS : 2,
                CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                    $len = strlen($line);
                    $parts = explode(':', $line, 2);
                    if (count($parts) === 2) {
                        $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
                    }
                    return $len;
                },
            ]);
            $responseBody = curl_exec($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (!is_string($responseBody)) {
                return ['ok' => false, 'status' => 0, 'reason' => 'network_error'];
            }
            return $this->normalizeHttpResponse([
                'status' => $status,
                'body' => $responseBody,
                'retry_after' => $this->retryAfterSeconds($responseHeaders['retry-after'] ?? 0),
            ]);
        }

        if (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => implode("\r\n", $headers) . "\r\n",
                    'content' => $body,
                    'timeout' => $requestTimeout,
                    'ignore_errors' => true,
                    'follow_location' => 0,
                ],
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $responseBody = @file_get_contents($url, false, $context);
            $status = 0;
            $retryAfter = 0;
            foreach (($http_response_header ?? []) as $line) {
                if (preg_match('#^HTTP/\S+\s+(\d{3})#i', $line, $m)) {
                    $status = (int)$m[1];
                } elseif (stripos($line, 'Retry-After:') === 0) {
                    $retryAfter = $this->retryAfterSeconds(trim(substr($line, strlen('Retry-After:'))));
                }
            }
            if (!is_string($responseBody)) {
                return ['ok' => false, 'status' => 0, 'reason' => 'network_error'];
            }
            return $this->normalizeHttpResponse([
                'status' => $status,
                'body' => $responseBody,
                'retry_after' => $retryAfter,
            ]);
        }

        return ['ok' => false, 'status' => 0, 'reason' => 'http_transport_unavailable'];
    }

    private function retryAfterSeconds($value): int {
        $value = trim((string)$value);
        if (ctype_digit($value)) return max(0, (int)$value);
        if (!preg_match('/^[A-Za-z]{3}, \d{2} [A-Za-z]{3} \d{4} \d{2}:\d{2}:\d{2} GMT$/D', $value)) return 0;
        $at = strtotime($value);
        return $at === false ? 0 : max(0, $at - time());
    }

    private function normalizeHttpResponse(array $response): array {
        $status = (int)($response['status'] ?? 0);
        $body = is_string($response['body'] ?? null) ? (string)$response['body'] : '';
        $retryAfter = $this->retryAfterSeconds($response['retry_after'] ?? 0);
        $meta = $this->extractAmazonErrorMeta($body);
        if ((int)($meta['retry_after'] ?? 0) > $retryAfter) {
            $retryAfter = (int)$meta['retry_after'];
        }
        $ok = $status >= 200 && $status < 300;
        $reason = '';
        if (!$ok) {
            if ($status === 429) {
                $reason = 'throttled';
            } elseif ($status === 401) {
                $reason = 'unauthorized';
            } elseif ($status === 403) {
                $reason = 'forbidden';
            } elseif ($status >= 500) {
                $reason = 'upstream_error';
            } elseif ($status === 0) {
                $reason = 'network_error';
            } else {
                $reason = 'http_' . $status;
            }
        }
        return [
            'ok' => $ok,
            'status' => $status,
            'body' => $body,
            'retry_after' => $retryAfter,
            'reason' => $reason,
            'amazon_type' => (string)($meta['type'] ?? ''),
            'amazon_reason' => (string)($meta['reason'] ?? ''),
        ];
    }

    private function extractAmazonErrorMeta(string $body): array {
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return [];
        }
        $type = $data['type'] ?? $data['code'] ?? '';
        $type = is_string($type)?$type:'';
        $reason = $data['reason'] ?? '';
        $reason = is_string($reason)?$reason:'';
        $retry = (int)($data['retryAfterSeconds'] ?? 0);
        if (isset($data['errors'][0]) && is_array($data['errors'][0])) {
            if ($type === '') {
                $value=$data['errors'][0]['type'] ?? $data['errors'][0]['code'] ?? '';
                $type=is_string($value)?$value:'';
            }
            if ($reason === '') {
                $value=$data['errors'][0]['reason'] ?? '';
                $reason=is_string($value)?$value:'';
            }
            $retry = max($retry, (int)($data['errors'][0]['retryAfterSeconds'] ?? 0));
        }
        return ['type' => $type, 'reason' => $reason, 'retry_after' => max(0, $retry)];
    }

    private function isAllowedOutboundUrl(string $url): bool {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https') {
            return false;
        }
        $host = strtolower((string)($parts['host'] ?? ''));
        return in_array($host, [
            'creatorsapi.amazon',
            'api.amazon.com',
            'api.amazon.co.uk',
            'api.amazon.co.jp',
        ], true);
    }

    private function canonicalJson(array $payload): string {
        $normalized = $this->canonicalize($payload);
        $json = json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($json) ? $json : '{}';
    }

    private function canonicalize($value) {
        if (!is_array($value)) {
            return $value;
        }
        $keys = array_keys($value);
        $isList = ($value === []) || ($keys === range(0, count($value) - 1));
        if ($isList) {
            return array_map([$this, 'canonicalize'], $value);
        }
        ksort($value, SORT_STRING);
        foreach ($value as $key => $item) {
            $value[$key] = $this->canonicalize($item);
        }
        return $value;
    }
}
