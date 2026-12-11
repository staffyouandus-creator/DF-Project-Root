<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

final class DF_ApiBudget {
    private $path;
    private $budgetEnabled;
    private $configuredMaxTps;
    private $configuredMaxTpd;
    private $defaultMaxTps;
    private $defaultMaxTpd;
    private $maxTps;
    private $maxTpd;
    private bool $dailyCapDisabled;
    private $source;
    private $dailyMargin;
    private $searchReserveRatio;
    private $priorities;
    private array $groupPolicy;
    private string $application;
    public const APPLICATIONS=['Search','Compare','Homepage','Categorie','Collezioni','Browse Nodes','Non attribuita'];
    public const BLOCK_REASONS=['tps_soft_cap','group_tps_soft_cap','daily_soft_cap','group_daily_soft_cap','search_budget_reserve','load_balancer_cooldown','load_balancer_unavailable','other'];
    public static function profileKey(string $clientId): string {return hash('sha256','df-api-profile-v1|'.$clientId);}

    public function __construct(string $path, array $config, bool $createDirectory = true) {
        $this->path = $path;
        $application=$config['_df_application']??'Non attribuita';$this->application=in_array($application,self::APPLICATIONS,true)?$application:'Non attribuita';
        $this->groupPolicy = (array)($config['load_balancer_accounting'] ?? []);
        $this->budgetEnabled = !array_key_exists('enabled', $config) || !empty($config['enabled']);
        $this->configuredMaxTps = max(0.0, (float)($config['max_tps'] ?? 0));
        $this->configuredMaxTpd = max(0, (int)($config['max_tpd'] ?? 0));
        $this->defaultMaxTps = max(0.0, (float)($config['default_max_tps'] ?? 1.0));
        $this->defaultMaxTpd = max(0, (int)($config['default_max_tpd'] ?? 500));
        $this->maxTps = $this->configuredMaxTps > 0.0 ? $this->configuredMaxTps : $this->defaultMaxTps;
        $this->dailyCapDisabled = $this->budgetEnabled && ($config['daily_cap_disabled'] ?? false) === true && $this->configuredMaxTpd === 0 && empty($this->groupPolicy['enabled']);
        $this->maxTpd = $this->dailyCapDisabled ? 0 : ($this->configuredMaxTpd > 0 ? $this->configuredMaxTpd : $this->defaultMaxTpd);
        if (!$this->budgetEnabled) {
            $this->source = 'disabled';
        } elseif ($this->dailyCapDisabled) {
            $this->source = 'daily_cap_disabled';
        } elseif ($this->configuredMaxTps > 0.0 && $this->configuredMaxTpd > 0) {
            $this->source = 'configured';
        } elseif ($this->configuredMaxTps <= 0.0 && $this->configuredMaxTpd <= 0) {
            $this->source = 'conservative_default';
        } else {
            $this->source = 'mixed';
        }
        $this->dailyMargin = min(1.0, max(0.10, (float)($config['daily_safety_margin'] ?? 1.0)));
        $this->searchReserveRatio = min(0.90, max(0.0, (float)($config['search_reserve_ratio'] ?? 0.25)));
        $this->priorities = is_array($config['operation_priority'] ?? null) ? $config['operation_priority'] : [];
        $dir = dirname($path);
        if ($createDirectory && !is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
    }

    public function isConfigured(): bool {
        return $this->budgetEnabled && $this->maxTps > 0.0 && ($this->dailyCapDisabled || $this->maxTpd > 0);
    }

    public function unavailableReason(): string {
        if (!$this->budgetEnabled) {
            return 'local_budget_disabled';
        }
        return $this->isConfigured() ? '' : 'local_budget_invalid';
    }

    public function status(bool $bounded = false): array {
        $state = $this->readState($stateStatus,$bounded);
        $softCap = $this->softCap();
        $used = (int)($state['day_count'] ?? 0);
        return [
            // 'configured' è mantenuto per compatibilità: indica che il budget LOCALE è utilizzabile.
            'configured' => $this->isConfigured(),
            'enabled' => $this->budgetEnabled,
            'policy' => 'local_safety_cap',
            'state_status' => $stateStatus,
            'day_utc' => gmdate('Y-m-d'),
            'source' => $this->source,
            'amazon_quota_known' => false,
            'configured_max_tps' => $this->configuredMaxTps,
            'configured_max_tpd' => $this->configuredMaxTpd,
            'default_max_tps' => $this->defaultMaxTps,
            'default_max_tpd' => $this->defaultMaxTpd,
            'max_tps' => $this->maxTps,
            'max_tpd' => $this->maxTpd,
            'soft_cap' => $softCap,
            'daily_cap_disabled' => $this->dailyCapDisabled,
            'used_today' => $used,
            'remaining' => $this->dailyCapDisabled ? null : max(0, $softCap - $used),
            'stats' => is_array($state['stats'] ?? null) ? $state['stats'] : $this->emptyStats(),
            'load_balancer' => $this->groupSummary($state, $stateStatus),
            'history' => $this->history($state),
        ];
    }

    public function canAttempt(string $operation, string $marketplace, ?string $group = null): array {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'reason' => $this->unavailableReason()];
        }
        $state = $this->readState($stateStatus);
        if (in_array($stateStatus, ['invalid','unavailable'], true)) {
            return ['ok'=>false, 'reason'=>'budget_state_' . $stateStatus];
        }
        return $this->evaluate($state, $operation, $marketplace, false, $group);
    }

    public function tryConsume(string $operation = 'search', string $marketplace = '', ?string $group = null, ?string $profile = null): array {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'reason' => $this->unavailableReason()];
        }
        $fp = $this->openForWrite($created);
        if (!$fp) {
            return ['ok' => false, 'reason' => 'budget_state_unavailable'];
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                return ['ok' => false, 'reason' => 'budget_lock_failed'];
            }
            $state = $this->readFromHandle($fp, $created);
            if ($state === null) return ['ok'=>false, 'reason'=>'budget_state_invalid'];
            $decision = $this->evaluate($state, $operation, $marketplace, true, $group);
            if (empty($decision['ok'])) {
                return $decision;
            }
            $now = microtime(true);
            if ($this->groupEnabled()) {
                $state['group_fingerprint']=$this->groupPolicy['fingerprint'];
                $state['group_usage'][$group]=['used_today'=>(int)($state['group_usage'][$group]['used_today']??0)+1,'last_at'=>$now];
            }
            $state['day_count'] = (int)($state['day_count'] ?? 0) + 1;
            $state['last_at'] = $now;
            $state['updated_at'] = time();
            $this->incrementStat($state, 'calls_consumed', $operation, $marketplace);
            $state['stats']['applications'][$this->application]=(int)($state['stats']['applications'][$this->application]??0)+1;
            if($profile!==null&&preg_match('/^[a-f0-9]{64}$/D',$profile)) {
                $profiles=(array)($state['stats']['profiles']??[]);
                if(isset($profiles[$profile])||count($profiles)<64)$state['stats']['profiles'][$profile]=(int)($profiles[$profile]??0)+1;
            }
            if (!$this->writeToHandle($fp, $state)) {
                return ['ok' => false, 'reason' => 'budget_write_failed'];
            }
            return [
                'ok' => true,
                'used_today' => $state['day_count'],
                'soft_cap' => $this->softCap(),
                'remaining' => $this->dailyCapDisabled ? null : max(0, $this->softCap() - (int)$state['day_count']),
            ];
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    public function recordCache(bool $hit, string $operation = 'search', string $marketplace = ''): void {
        $this->recordStat($hit ? 'cache_hit' : 'cache_miss', $operation, $marketplace);
    }

    /** Contatori esclusivi per richiesta; quelli storici conservano la semantica precedente. */
    public function recordCacheDecision(string $decision, string $operation, string $marketplace, bool $noResults = false): void {
        $names = [
            'direct_hit' => ['cache_hit', 'cache_direct_hit'],
            'coalesced_hit' => ['cache_miss', 'cache_hit', 'cache_coalesced_hit'],
            'miss' => ['cache_miss', 'cache_request_miss'],
            'lock_busy' => ['cache_miss', 'cache_request_miss', 'cache_lock_busy'],
        ];
        if (isset($names[$decision])) {
            if ($noResults && in_array($decision,['direct_hit','coalesced_hit'],true)) $names[$decision][]='no_results_cache_hits';
            $this->recordStats($names[$decision], $operation, $marketplace);
        }
    }

    public function recordBlocked(string $kind, string $operation, string $marketplace, ?string $reason=null): void {
        if (in_array($kind, ['circuit_blocked', 'budget_blocked', 'oauth_blocked'], true)) {
            $names=[$kind];
            if($kind==='budget_blocked'&&$reason!==null)$names[]='budget_reason_'.(in_array($reason,self::BLOCK_REASONS,true)?$reason:'other');
            $this->recordStats($names,$operation,$marketplace);
        }
    }

    public function recordFailureSuppression(string $operation,string $marketplace): void {
        $this->recordStat('failure_suppressed',$operation,$marketplace);
    }

    public function recordPacing(bool $recovered,string $operation,string $marketplace): void {
        $this->recordStats($recovered?['pacing_waits','pacing_recovered']:['pacing_waits'],$operation,$marketplace);
    }

    public function recordOutcome(bool $success, string $operation = 'search', string $marketplace = '', bool $noResults = false): void {
        $names=[$success ? 'calls_succeeded' : 'calls_failed'];
        if ($success && $noResults) $names[]='no_results';
        $this->recordStats($names, $operation, $marketplace);
    }

    public function recordFallback(string $operation = 'search', string $marketplace = ''): void {
        $this->recordStat('fallback', $operation, $marketplace);
    }

    private function recordStat(string $name, string $operation, string $marketplace): void {
        $this->recordStats([$name], $operation, $marketplace);
    }

    private function recordStats(array $names, string $operation, string $marketplace): void {
        $fp = $this->openForWrite($created);
        if (!$fp) {
            return;
        }
        try {
            if (!flock($fp, LOCK_EX)) {
                return;
            }
            $state = $this->readFromHandle($fp, $created);
            if ($state === null) return; // Non sovrascrivere uno stato corrotto con le statistiche.
            foreach ($names as $name) $this->incrementStat($state, $name, $operation, $marketplace);
            $state['updated_at'] = time();
            $this->writeToHandle($fp, $state);
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    private function incrementStat(array &$state, string $name, string $operation, string $marketplace): void {
        if (!isset($state['stats']) || !is_array($state['stats'])) {
            $state['stats'] = $this->emptyStats();
        }
        if (!isset($state['stats'][$name])) {
            $state['stats'][$name] = 0;
        }
        $state['stats'][$name] = (int)$state['stats'][$name] + 1;
        if(in_array($name,['cache_direct_hit','cache_coalesced_hit','cache_request_miss'],true))$state['stats']['application_cache'][$this->application][$name]=(int)($state['stats']['application_cache'][$this->application][$name]??0)+1;

        $operation = preg_replace('/[^a-z0-9_-]+/i', '_', strtolower($operation)) ?: 'unknown';
        if (!isset($state['stats']['operations'][$operation]) || !is_array($state['stats']['operations'][$operation])) {
            $state['stats']['operations'][$operation] = [];
        }
        $state['stats']['operations'][$operation][$name] = (int)($state['stats']['operations'][$operation][$name] ?? 0) + 1;

        $marketplace = strtoupper(trim($marketplace));
        if ($marketplace !== '') {
            if (!isset($state['stats']['marketplaces'][$marketplace]) || !is_array($state['stats']['marketplaces'][$marketplace])) {
                $state['stats']['marketplaces'][$marketplace] = [];
            }
            $state['stats']['marketplaces'][$marketplace][$name] = (int)($state['stats']['marketplaces'][$marketplace][$name] ?? 0) + 1;
        }
    }

    private function evaluate(array $state, string $operation, string $marketplace, bool $includeTps, ?string $group = null): array {
        $softCap = $this->softCap();
        $used = (int)($state['day_count'] ?? 0);
        if (!$this->dailyCapDisabled && $used >= $softCap) {
            return [
                'ok' => false,
                'reason' => 'daily_soft_cap',
                'used_today' => $used,
                'soft_cap' => $softCap,
            ];
        }

        $operation = strtolower(trim($operation)) ?: 'search';
        $remaining = $this->dailyCapDisabled ? null : max(0, $softCap - $used);
        $reserve = $this->dailyCapDisabled ? 0 : (int)ceil($softCap * $this->searchReserveRatio);
        // Portal refreshes use SearchItems but are not interactive Search traffic.
        // Keep the existing reserve effective for background portal requests;
        // retain the established policy for Compare and legacy/unattributed calls.
        $portalRefresh = in_array($this->application, ['Homepage','Categorie','Collezioni'], true);
        if (($operation !== 'search' || $portalRefresh) && $reserve > 0 && $remaining <= $reserve) {
            return [
                'ok' => false,
                'reason' => 'search_budget_reserve',
                'remaining' => $remaining,
                'reserved_for_search' => $reserve,
                'priority' => (int)($this->priorities[$operation] ?? 0),
            ];
        }

        // A previously recorded provider hold survives a local mode switch.
        if (($state['group_hold_until']??0)>time()) return ['ok'=>false,'reason'=>'load_balancer_cooldown'];
        if ($this->groupEnabled()) {
            $check=$this->groupCheck($state,$group);
            if (!$check['ok']) return $check;
        }
        if ($includeTps) {
            $now = microtime(true);
            $minInterval = 1.0 / $this->maxTps;
            $lastAt = (float)($state['last_at'] ?? 0.0);
            if ($lastAt > 0.0 && ($now - $lastAt) < $minInterval) {
                $waitMs = (int)ceil(($minInterval - ($now - $lastAt)) * 1000);
                return ['ok' => false, 'reason' => 'tps_soft_cap', 'retry_after_ms' => max(1, $waitMs)];
            }
        }

        return [
            'ok' => true,
            'used_today' => $used,
            'soft_cap' => $softCap,
            'remaining' => $remaining,
            'priority' => (int)($this->priorities[$operation] ?? 0),
            'marketplace' => strtoupper(trim($marketplace)),
        ];
    }

    private function groupEnabled(): bool {return ($this->groupPolicy['enabled']??false)===true;}
    private function groupStateValid(array $state): bool {
        if (($this->groupPolicy['valid']??false)!==true) return false;
        if (isset($state['group_hold_until']) && (!is_int($state['group_hold_until'])||$state['group_hold_until']<0)) return false;
        $usage=$state['group_usage']??[];
        if(!is_array($usage))return false;
        if ((isset($state['group_fingerprint']) || $state['day_count']>0) && ($state['group_fingerprint']??null)!==$this->groupPolicy['fingerprint']) return false;
        $sum=0;foreach($usage as $group=>$row){if(!isset($this->groupPolicy['groups'][$group])||!is_array($row)||!is_int($row['used_today']??null)||$row['used_today']<0||!is_numeric($row['last_at']??null)||!is_finite((float)$row['last_at'])||$row['last_at']<0)return false;$sum+=$row['used_today'];}
        return $sum===(int)$state['day_count'];
    }
    private function groupCheck(array $state,?string $group): array {
        if(!$this->groupStateValid($state)||!isset($this->groupPolicy['groups'][$group]))return ['ok'=>false,'reason'=>'load_balancer_unavailable'];
        if(($state['group_hold_until']??0)>time())return ['ok'=>false,'reason'=>'load_balancer_cooldown'];
        $cfg=$this->groupPolicy['groups'][$group];$row=$state['group_usage'][$group]??[];
        if(($row['used_today']??0)>=max(1,(int)floor($cfg['max_tpd']*$this->dailyMargin)))return ['ok'=>false,'reason'=>'group_daily_soft_cap'];
        $wait=(1/$cfg['max_tps'])-(microtime(true)-(float)($row['last_at']??0));
        if($wait>0)return ['ok'=>false,'reason'=>'group_tps_soft_cap','retry_after_ms'=>max(1,(int)ceil($wait*1000))];
        return ['ok'=>true];
    }
    private function groupSummary(array $state,string $stateStatus): array {
        $valid=$this->groupEnabled()&&in_array($stateStatus,['current','previous_day','missing'],true)&&$this->groupStateValid($state);
        $rows=[];foreach((array)($this->groupPolicy['groups']??[]) as $name=>$cfg){$cap=max(1,(int)floor($cfg['max_tpd']*$this->dailyMargin));$used=$valid?(int)($state['group_usage'][$name]['used_today']??0):null;$rows[$name]=['soft_cap'=>$cap,'used_today'=>$used,'remaining'=>$used===null?null:max(0,$cap-$used),'max_tps'=>$cfg['max_tps'],'last_at'=>$valid?(float)($state['group_usage'][$name]['last_at']??0):null];}
        return ['enabled'=>$this->groupEnabled(),'ready'=>$valid,'state'=>$stateStatus,'cooldown_seconds'=>$valid?max(0,(int)($state['group_hold_until']??0)-time()):null,'groups'=>$rows];
    }
    /** A provider 429 stops all opt-in routing; never rotate to evade a remote limit. */
    public function holdGroups(int $seconds): void {
        if(!$this->groupEnabled())return;
        $fp=$this->openForWrite($created);if(!$fp)return;
        try{if(!flock($fp,LOCK_EX))return;$state=$this->readFromHandle($fp,$created);if($state===null)return;$state['group_hold_until']=max((int)($state['group_hold_until']??0),time()+max(1,$seconds));$this->writeToHandle($fp,$state);}finally{@flock($fp,LOCK_UN);@fclose($fp);}
    }

    private function softCap(): int {
        if (!$this->isConfigured() || $this->dailyCapDisabled) {
            return 0;
        }
        return max(1, (int)floor($this->maxTpd * $this->dailyMargin));
    }

    private function emptyStats(): array {
        return [
            'calls_consumed' => 0,
            'calls_succeeded' => 0,
            'calls_failed' => 0,
            'cache_hit' => 0,
            'cache_miss' => 0,
            'fallback' => 0,
            'operations' => [],
            'marketplaces' => [],
        ];
    }

    private function freshState(): array {
        return [
            'day' => gmdate('Y-m-d'),
            'day_count' => 0,
            'last_at' => 0.0,
            'updated_at' => time(),
            'stats' => $this->emptyStats(),
        ];
    }

    private function history(array $state): array {
        $rows=[];foreach((array)($state['history']??[]) as $day=>$row){if(!is_string($day)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$day)||$day>=gmdate('Y-m-d')||!is_array($row))continue;
            $rows[$day]=['used'=>max(0,(int)($row['used']??0)),'success'=>max(0,(int)($row['success']??0)),'failed'=>max(0,(int)($row['failed']??0))];}
        krsort($rows);return array_slice($rows,0,14,true);
    }
    private function normalizeState($state): array {
        if (!is_array($state) || (string)($state['day'] ?? '') !== gmdate('Y-m-d')) {
            $fresh=$this->freshState();
            if(is_array($state)&&isset($state['day'],$state['day_count'])){
                $fresh['history']=$this->history($state);$fresh['history'][$state['day']]=['used'=>(int)$state['day_count'],'success'=>max(0,(int)($state['stats']['calls_succeeded']??0)),'failed'=>max(0,(int)($state['stats']['calls_failed']??0))];$fresh['history']=$this->history($fresh);
            }
            if(is_array($state)&&is_int($state['group_hold_until']??null)&&$state['group_hold_until']>time())$fresh['group_hold_until']=$state['group_hold_until'];
            return $fresh;
        }
        if (!isset($state['stats']) || !is_array($state['stats'])) {
            $state['stats'] = $this->emptyStats();
        }
        return $state;
    }

    private function readState(?string &$status = null, bool $bounded = false): array {
        if ($bounded && is_link($this->path)) { $status='unavailable'; return $this->freshState(); }
        if (!is_file($this->path)) {
            $status = 'missing';
            return $this->freshState();
        }
        $fp = @fopen($this->path, 'rb');
        if (!$fp) { $status = 'unavailable'; return $this->freshState(); }
        try {
            if (!flock($fp, LOCK_SH | ($bounded ? LOCK_NB : 0))) { $status = 'unavailable'; return $this->freshState(); }
            $raw = $bounded ? stream_get_contents($fp,1048577) : stream_get_contents($fp);
            if ($bounded && (!is_string($raw) || strlen($raw)>1048576)) { $status='unavailable'; return $this->freshState(); }
            $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
            $status = !$this->validState($state)
                ? 'invalid' : ($state['day'] === gmdate('Y-m-d') ? 'current' : 'previous_day');
            return $status === 'invalid' ? $this->freshState() : $this->normalizeState($state);
        } finally {
            @flock($fp, LOCK_UN);
            @fclose($fp);
        }
    }

    /** Creazione esclusiva: un file vuoto già esistente non è un budget nuovo. */
    private function openForWrite(?bool &$created) {
        $fp = @fopen($this->path, 'x+');
        $created = is_resource($fp);
        if ($created) { @chmod($this->path, 0600); return $fp; }
        return @fopen($this->path, 'r+');
    }

    private function validState($state): bool {
        if (!is_array($state) || !is_string($state['day'] ?? null)
            || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $state['day'])
            || $state['day'] > gmdate('Y-m-d')
            || !is_int($state['day_count'] ?? null) || $state['day_count'] < 0) return false;
        [$year,$month,$day] = array_map('intval', explode('-', $state['day']));
        if (!checkdate($month,$day,$year)) return false;
        $last = $state['last_at'] ?? null;
        return (is_int($last) || is_float($last)) && is_finite((float)$last) && $last >= 0;
    }

    private function readFromHandle($fp, bool $created): ?array {
        rewind($fp);
        $raw = stream_get_contents($fp);
        if ($created && $raw === '') return $this->freshState();
        $state = is_string($raw) && $raw !== '' ? json_decode($raw, true) : null;
        return $this->validState($state) ? $this->normalizeState($state) : null;
    }

    private function writeToHandle($fp, array $state): bool {
        $encoded = json_encode($state, JSON_UNESCAPED_SLASHES);
        if (!is_string($encoded)) {
            return false;
        }
        if (!ftruncate($fp, 0) || !rewind($fp)) return false;
        $ok = fwrite($fp, $encoded) === strlen($encoded);
        $ok = fflush($fp) && $ok;
        @chmod($this->path, 0600);
        // The caller still owns the creators-budget.json flock here. Mirror the
        // committed file generation before releasing it; SQL never decides budget.
        // Only the canonical live budget is mirrored, never an alternate test state.
        if($ok&&$this->path===dirname(__DIR__).'/runtime/state/creators-budget.json'){
            try{
                $app=dirname(__DIR__,3);
                // Search/Compare JSON entry points do not load the portal bootstrap.
                if(!defined('DF_ROOT'))require_once $app.'/bootstrap.php';
                require_once $app.'/services/PortalRuntimeState.php';
                DF_PortalRuntimeState::searchEngineInstance()->sync($this->path);
            }catch(Throwable $e){error_log('DealFinder API budget mirror not confirmed');}
        }
        return $ok;
    }
}
