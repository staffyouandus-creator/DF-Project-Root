<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/LegacyProvider.php';
require_once __DIR__ . '/CreatorsApiProvider.php';

final class DF_ProviderManager {
    private $providerConfig;
    private $markets;
    private $legacy;
    private $creators = null;

    public function __construct(array $providerConfig, array $markets, $creators = null) {
        $this->providerConfig = $providerConfig;
        $this->markets = $markets;
        $this->legacy = new DF_LegacyProvider();
        if ($creators instanceof DF_CreatorsApiProvider) {
            $this->creators = $creators;
        }
    }

    /** Request origin hint, after endpoint same-origin checks; not an authorization signal. */
    public static function isCompareReferer(string $referer,string $hint=''): bool {
        $path=parse_url($referer,PHP_URL_PATH);
        if(is_string($path)&&preg_match('~(?:^|/)compare(?:/index\.php|/)?$~D',$path)===1)return true;
        // Only a hint when the browser has stripped the path; never override a known Search page.
        return ($path===null||$path===''||$path==='/')&&$hint==='compare';
    }

    public function mode(): string {
        $mode = strtolower((string)($this->providerConfig['mode'] ?? 'legacy'));
        return in_array($mode, ['legacy', 'hybrid', 'api'], true) ? $mode : 'legacy';
    }

    public function search(array $criteria): array {
        $mode = $this->mode();
        if ($mode === 'legacy') {
            // Permanent Core path: no Creators client is instantiated and no API state is touched.
            return $this->legacy->search($criteria);
        }

        $creators = $this->creators();
        $availability = $creators->availability($criteria, true);
        if (!empty($availability['ok'])) {
            $result = $creators->search($criteria);
            if (!empty($result['ok'])) {
                return $result;
            }
            // Hybrid keeps the historic fallback on a local unavailable market.
            // API with fallback disabled returns the failure instead.
            $localUnavailable = in_array(($result['reason'] ?? ''), ['daily_soft_cap','circuit_open'], true);
            if (empty($this->providerConfig['fallback_on_error']) && !($mode === 'hybrid' && $localUnavailable)) {
                $result['fallback'] = false;
                return $result;
            }
            $reason = (string)($result['reason'] ?? 'api_failed');
            $creators->recordFallback($reason, (string)($criteria['market'] ?? ''));
            $legacy = $this->legacy->search($criteria);
            $legacy['reason'] = $reason;
            $legacy['api_status'] = (int)($result['status'] ?? 0);
            return $legacy;
        }

        $reason = (string)($availability['reason'] ?? 'api_unavailable');
        if ($mode === 'api' && empty($this->providerConfig['fallback_on_error'])) {
            return ['ok'=>false,'provider'=>'creators','fallback'=>false,'reason'=>$reason,'items'=>[]];
        }
        $creators->recordFallback($reason, (string)($criteria['market'] ?? ''));
        $legacy = $this->legacy->search($criteria);
        $legacy['reason'] = $reason;
        return $legacy;
    }

    public function diagnosticStatus(array $criteria): array {
        $creatorsCfg = (array)($this->providerConfig['creators'] ?? []);
        $market = strtoupper(trim((string)($criteria['market'] ?? 'IT')));
        $status = [
            'mode' => $this->mode(),
            'creators_enabled' => !empty($creatorsCfg['enabled']),
            'search_feature' => !empty($creatorsCfg['features']['search']),
            'search_refinements_feature' => !empty($creatorsCfg['features']['search_refinements']),
            'browse_nodes_feature' => !empty($creatorsCfg['features']['browse_nodes']),
            'market' => $market,
            'market_eligible' => in_array($market, array_map('strtoupper', (array)($creatorsCfg['eligible_marketplaces'] ?? [])), true)
                && in_array($market, array_map('strtoupper', (array)($creatorsCfg['approved_marketplaces'] ?? [])), true),
            'keyword_present' => trim((string)($criteria['q'] ?? '')) !== '',
        ];
        if ($this->mode() === 'legacy') {
            $status['ok'] = false;
            $status['reason'] = 'provider_mode_legacy';
            return $status;
        }
        return array_merge($status, $this->creators()->diagnosticStatus($criteria));
    }

    public function publicStatus(): array {
        $creatorsCfg = (array)($this->providerConfig['creators'] ?? []);
        $capabilityPolicies = is_array($creatorsCfg['capabilities']['marketplaces'] ?? null)
            ? $creatorsCfg['capabilities']['marketplaces']
            : [];
        $approved = array_values(array_unique(array_merge(
            array_map('strtoupper', (array)($creatorsCfg['approved_marketplaces'] ?? [])),
            array_map('strtoupper', (array)($creatorsCfg['api_attempt_marketplaces'] ?? []))
        )));
        $blocked = array_map('strtoupper', (array)($creatorsCfg['blocked_marketplaces'] ?? []));
        $comparisonMarketplaces = array_values(array_filter(
            (array)($creatorsCfg['comparison']['marketplaces'] ?? []),
            static function ($code) use ($capabilityPolicies, $approved, $blocked): bool {
                $code = strtoupper(trim((string)$code));
                return in_array($code, $approved, true) && !in_array($code, $blocked, true) && strtolower((string)($capabilityPolicies[$code] ?? 'auto')) !== 'disabled';
            }
        ));
        return [
            'mode' => $this->mode(),
            'fallbackOnError' => !empty($this->providerConfig['fallback_on_error']),
            'creatorsEnabled' => !empty($creatorsCfg['enabled']),
            'features' => [
                'search' => !empty($creatorsCfg['features']['search']),
                'getItems' => !empty($creatorsCfg['features']['get_items']),
                'browseNodes' => !empty($creatorsCfg['features']['browse_nodes']),
                'searchRefinements' => !empty($creatorsCfg['features']['search_refinements']),
                'variations' => !empty($creatorsCfg['features']['variations']),
                'comparison' => !empty($creatorsCfg['features']['comparison']),
            ],
            'eligibleMarketplaces' => array_values((array)($creatorsCfg['eligible_marketplaces'] ?? [])),
            'comparisonMarketplaces' => $comparisonMarketplaces,
        ];
    }

    private function creators(): DF_CreatorsApiProvider {
        if (!$this->creators instanceof DF_CreatorsApiProvider) {
            $creatorsConfig = (array)($this->providerConfig['creators'] ?? []);
            // The validated endpoint sets this request-local hint; not a budget or authorization override.
            $creatorsConfig['_df_application']=($this->providerConfig['_df_compare_origin']??false)===true?'Compare':'Search';
            $creatorsConfig['_df_compare_prime']=($this->providerConfig['_df_compare_origin']??false)===true && ($this->providerConfig['_df_compare_prime']??false)===true;
            $creatorsConfig['diagnostics'] = (array)($this->providerConfig['diagnostics'] ?? []);
            $this->creators = new DF_CreatorsApiProvider($creatorsConfig, $this->markets);
        }
        return $this->creators;
    }
}
