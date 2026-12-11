<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(404); exit; }

/** Accetta solo le query documentate, senza duplicati o parametri estranei. */
function df_forward_parse_entry_query(string $query): ?array {
    if ($query === '' || strlen($query) > 64) return null;
    $params = [];
    foreach (explode('&', $query) as $part) {
        if ($part === '' || substr_count($part, '=') !== 1) return null;
        [$key, $value] = explode('=', $part, 2);
        if (!in_array($key, ['df_forward', 'df', 'df_landing'], true) || $value !== '1' || array_key_exists($key, $params)) {
            return null;
        }
        $params[$key] = $value;
    }
    $hasCurrent = isset($params['df_forward']);
    $hasLegacy = isset($params['df']);
    if ($hasCurrent === $hasLegacy) return null;
    if (count($params) !== 1 + (isset($params['df_landing']) ? 1 : 0)) return null;
    return ['valid' => true, 'landing' => isset($params['df_landing']), 'legacy' => $hasLegacy];
}

/** Verifica quote, rotte, mappe e testi prima di renderizzare la transizione. */
function df_forward_config_valid(array $config): bool {
    $total = 0;
    foreach (['search_percent', 'compare_percent', 'portal_percent'] as $key) {
        $value = $config[$key] ?? null;
        if (!is_int($value) || $value < 0 || $value > 100) return false;
        $total += $value;
    }
    if ($total !== 100 || !is_bool($config['enabled'] ?? null)
        || !is_bool($config['loader_enabled'] ?? null)
        || ($config['search_path'] ?? null) !== '/search/'
        || ($config['compare_path'] ?? null) !== '/compare/'
        || ($config['portal_path'] ?? null) !== '/forward/'
        || !is_string($config['origin'] ?? null)
        || !preg_match('~^https://[a-z0-9.-]+$~D', $config['origin'])
        || !is_int($config['fallback_delay_ms'] ?? null)
        || $config['fallback_delay_ms'] < 500 || $config['fallback_delay_ms'] > 10000) return false;
    $ui = $config['translations'] ?? null;
    $locales = $config['marketplace_locales'] ?? null;
    $codes = $config['marketplace_codes'] ?? null;
    if (!is_array($ui) || !is_array($locales) || !is_array($codes) || !$codes
        || array_keys($locales) !== array_keys($codes)
        || !is_string($config['default_locale'] ?? null)
        || !isset($ui[$config['default_locale']])) return false;
    foreach ($ui as $row) {
        if (!is_array($row)) return false;
        foreach (['title','status','go','error_title','error'] as $key) {
            if (!is_string($row[$key] ?? null) || trim($row[$key]) === '') return false;
        }
    }
    foreach ($codes as $host => $code) {
        if (!is_string($host) || !preg_match('~^amazon\.[a-z]+(?:\.[a-z]+)?$~D', $host)
            || !is_string($code) || !preg_match('~^[A-Z]{2}$~D', $code)) return false;
        $locale = $locales[$host];
        if (!is_string($locale) || ($locale === 'be' ? !isset($ui['fr'], $ui['nl']) : !isset($ui[$locale]))) return false;
    }
    return true;
}

function df_forward_choose_path(array $config, int $draw): string {
    if (!df_forward_config_valid($config) || $draw < 1 || $draw > 100) {
        throw new InvalidArgumentException('Configurazione o estrazione non valida');
    }
    if ($draw <= $config['search_percent']) return $config['search_path'];
    if ($draw <= $config['search_percent'] + $config['compare_percent']) return $config['compare_path'];
    return $config['portal_path'];
}

function df_forward_render(): void {
    if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
    require_once __DIR__.'/../../../config/Config.php';
    $config = DF_ConfigRegistry::load('amazon-forward');
    $configValid = is_array($config) && df_forward_config_valid($config);
    $paths = $configValid ? [$config['search_path'], $config['compare_path'], $config['portal_path']] : ['/search/', '/compare/', '/forward/'];
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $query = $_SERVER['QUERY_STRING'] ?? '';
    $queryInfo = df_forward_parse_entry_query(is_string($query) ? $query : '');
    $requestValid = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
        && in_array($path, $paths, true)
        && is_array($queryInfo) && ($queryInfo['valid'] ?? false) === true
        && ($path !== '/forward/' || $queryInfo['landing']);
    $enabled = $configValid && $config['enabled'];

    // Risorse incorporate: nessuna richiesta aggiuntiva durante la transizione.
    $assetRoot = dirname(__DIR__, 4).'/search/assets/';
    $js = @file_get_contents($assetRoot.'js/compare-forward.js');
    $css = @file_get_contents($assetRoot.'css/compare-forward.css');
    $assetsValid = is_string($js) && is_string($css);
    $valid = $requestValid && $enabled && $assetsValid;

    $selectedPath = $path;
    if ($valid && !$queryInfo['landing']) {
        try { $selectedPath = df_forward_choose_path($config, random_int(1, 100)); }
        catch (Throwable $error) { $valid = false; }
    }

    $status = !$requestValid ? 400 : ($valid ? 200 : 503);
    http_response_code($status);
    if (!$valid) {
        header('X-DF-Forward-Status: '.(!$requestValid ? 'invalid-request' : (!$configValid ? 'invalid-config' : (!$config['enabled'] ? 'disabled' : (!$assetsValid ? 'missing-assets' : 'unavailable')))));
    }
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: private, no-store, max-age=0');
    // Politica standard: nessun Referer artificiale o esposizione del percorso completo.
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('X-Robots-Tag: noindex, nofollow, noarchive');

    $partnerTags = ['search'=>[], 'compare'=>[]];
    require_once __DIR__.'/AffiliateTags.php';
    try {
        $partnerTags['search'] = df_affiliate_tags_for_module('search');
        $partnerTags['compare'] = df_affiliate_tags_for_module('compare');
    } catch (Throwable $error) {
        // Se un tag configurato manca, il JS conserva l’URL originale validato.
        // In assenza di un tag valido, eventuali tag duplicati vengono rifiutati.
    }
    $ui = [
        'loader_enabled' => $configValid ? $config['loader_enabled'] : true,
        'default_locale' => $configValid ? $config['default_locale'] : 'it',
        'marketplace_locales' => $configValid ? $config['marketplace_locales'] : ['amazon.it'=>'it'],
        'marketplace_codes' => $configValid ? $config['marketplace_codes'] : ['amazon.it'=>'IT'],
        'translations' => $configValid ? $config['translations'] : [],
        'partner_tags' => $partnerTags,
        'paths' => $paths,
        'origin' => $configValid ? $config['origin'] : '',
        'fallback_delay_ms' => $configValid ? $config['fallback_delay_ms'] : 2000,
    ];
    $uiJson = json_encode($ui, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    if (!is_string($uiJson)) $uiJson = '{}';

    $scriptHash = base64_encode(hash('sha256', $assetsValid ? $js : '', true));
    $styleHash = base64_encode(hash('sha256', $assetsValid ? $css : '', true));
    header("Content-Security-Policy: default-src 'none'; script-src 'sha256-{$scriptHash}'; style-src 'sha256-{$styleHash}'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'; object-src 'none'");

    $source = $valid ? $config['origin'].$selectedPath : '';
    $message = !$requestValid ? 'Collegamento di inoltro non valido. Verifica la versione o la configurazione dell’estensione.'
        : (!$configValid ? 'Configurazione di inoltro non valida: controllare la configurazione pubblica del portale.'
        : (!$config['enabled'] ? 'Inoltro disattivato nella configurazione del portale.'
        : (!$assetsValid ? 'Risorse locali della transizione non disponibili: verificare i file nella cartella /search/assets/.'
        : 'Impossibile selezionare la pagina di partenza.')));
    $safeUi = htmlspecialchars($uiJson, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
<!doctype html>
<html lang="it" data-forward-source="<?=htmlspecialchars($source, ENT_QUOTES, 'UTF-8')?>" data-forward-ui="<?=$safeUi?>"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="referrer" content="strict-origin-when-cross-origin">
<meta name="robots" content="noindex,nofollow,noarchive">
<title>Apertura di Amazon in corso...</title>
<style><?=$assetsValid ? $css : ''?></style>
</head><body><main>
<h1 id="forward-title"><?=$valid ? 'Apertura di Amazon in corso...' : 'Inoltro non disponibile'?></h1>
<p class="connection-status" role="status" aria-live="polite"><span id="forward-spinner" class="spinner" aria-hidden="true"<?=$valid ? '' : ' hidden'?>></span><span id="forward-status"><?=$valid ? 'Loading...' : htmlspecialchars($message, ENT_QUOTES, 'UTF-8')?></span></p>
<p class="fallback-wrap"><a id="forward-retry" class="amazon-fallback" hidden rel="nofollow sponsored" referrerpolicy="strict-origin-when-cross-origin">Vai su Amazon</a></p>
<?php if ($valid): ?><noscript>Per aprire il collegamento Amazon è necessario abilitare JavaScript.</noscript><script><?=$js?></script><?php endif; ?>
</main></body></html>
<?php
}
