<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }

require_once dirname(__DIR__, 3) . '/config/ConfigLocator.php';

/** Risolve i Partner Tag per un modulo, senza fallback tra paesi o tra moduli. */
function df_affiliate_tags_for_module(string $module): array {
    if (!in_array($module, ['search', 'compare', 'blog'], true)) {
        throw new InvalidArgumentException('Modulo affiliato non riconosciuto');
    }
    // Site-specific partner tags are deliberately excluded from release ZIPs.
    // Missing local configuration must never produce a PHP fatal error in staging.
    require_once dirname(__DIR__,3).'/services/SettingsRuntime.php';
    if(DF_SettingsRuntime::cmsActive()){$cfg=DF_SettingsRuntime::cmsOverrides('tags');}
    else{
        $localFile = DF_ConfigLocator::privatePath('affiliate-tags.local.php');
        if ($localFile === null || !is_file($localFile)) {
            error_log('DealFinder: affiliate-tags.local.php missing; affiliate tags disabled until restored.');
            return [];
        }
        $cfg = require $localFile;
    }
    if (!is_array($cfg)) return [];
    $owner = is_array($cfg['owner'] ?? null) ? $cfg['owner'] : [];
    $moduleTags = is_array($cfg[$module] ?? null) ? $cfg[$module] : [];
    $allowOwner = ($cfg['fallback'][$module] ?? '') === 'same_marketplace_owner';
    $codes = array_values(array_unique(array_merge(array_keys($owner), array_keys($moduleTags))));
    $resolved = [];
    foreach ($codes as $code) {
        if (!is_string($code) || !preg_match('/^[A-Z]{2}$/D', $code)) continue;
        // Chiave assente = tag vuoto. Solo un null ESPLICITO consente il fallback.
        $candidate = array_key_exists($code, $moduleTags) ? $moduleTags[$code] : '';
        if ($candidate === null) $candidate = $allowOwner ? ($owner[$code] ?? '') : '';
        $candidate = is_string($candidate) ? trim($candidate) : '';
        $resolved[$code] = preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D', $candidate)
            ? $candidate : '';
    }
    return $resolved;
}

/** Catalogo con i tag dello specifico modulo, senza mutare quello degli altri. */
function df_affiliate_market_catalog(string $module): array {
    if (!in_array($module, ['search', 'compare', 'blog'], true)) {
        throw new InvalidArgumentException('Modulo affiliato non riconosciuto');
    }
    // require usa l'ambito locale di questa funzione.
    $dfAffiliateContext = $module;
    return require __DIR__.'/../data/marketplaces.php';
}
