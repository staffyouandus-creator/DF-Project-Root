<?php
declare(strict_types=1);
if (getenv('GITHUB_ACTIONS') !== 'true' || getenv('DF_V3713_DISPOSABLE') !== 'YES' || getenv('DF_R17_DISPOSABLE_MYSQL') !== 'YES') {
    fwrite(STDERR, "CI disposable MySQL test only\n"); exit(2);
}
$root = realpath($argv[1] ?? '');
$runnerTemp = realpath(getenv('RUNNER_TEMP') ?: '');
if ($root === false || $runnerTemp === false || strpos($root, $runnerTemp . DIRECTORY_SEPARATOR) !== 0 || basename($root) !== 'df-runtime-wiring-candidate') {
    fwrite(STDERR, "Refusing to run outside the isolated candidate ROOT\n"); exit(2);
}
define('DF_INTERNAL', true);
define('DF_ROOT', $root);
require_once $root . '/app/config/ConfigLocator.php';
require_once $root . '/app/services/PortalRuntimeState.php';
require_once $root . '/app/services/CreatorsVaultRepository.php';
require_once $root . '/app/services/CreatorsVaultKeyProvider.php';
require_once $root . '/app/modules/search-engine/services/CreatorsCredentials.php';

$configDir = $root . '/app/config';
$names = ['admin.local.php','creators.secrets.php','creators.marketplace.secrets.php','creators-vault-key.local.php'];
$originalFiles = [];
foreach ($names as $name) {
    $path = $configDir . '/' . $name;
    $originalFiles[$name] = is_file($path) ? file_get_contents($path) : null;
}
$envNames = ['DF_CREATORS_VAULT_KEY_HEX','DF_R17_CREATORS_VAULT_TEST_BYPASS','DF_CREATORS_CLIENT_ID','DF_CREATORS_CLIENT_SECRET','DF_CREATORS_CREDENTIAL_VERSION'];
$originalEnv = [];
foreach ($envNames as $name) {
    $value = getenv($name);
    $originalEnv[$name] = $value === false ? null : $value;
    putenv($name);
}
$keyPath = $configDir . '/creators-vault-key.local.php';
$mayDropTables = false;
$pdo = null;
$passed = false;
function check(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
function resetCreatorsVaultRuntime(): void {
    $property = new ReflectionProperty(DF_CreatorsCredentials::class, 'vaultRepository');
    $property->setAccessible(true);
    $property->setValue(null, null);
}
function writePrivateArray(string $path, array $value): void {
    $php = "<?php\nreturn " . var_export($value, true) . ";\n";
    if (file_put_contents($path, $php, LOCK_EX) === false) throw new RuntimeException('Unable to write disposable private fixture');
}
function dropVaultTables(PDO $pdo): void {
    foreach (['df_creators_marketplace_revisions','df_creators_vault_profile_revisions','df_creators_vault_audit','df_creators_marketplace_profiles','df_creators_vault_profiles','df_creators_vault_schema'] as $table) {
        $pdo->exec('DROP TABLE IF EXISTS ' . $table);
    }
}
try {
    writePrivateArray($configDir . '/admin.local.php', [
        'database'=>['host'=>'localhost','name'=>'my_dealfinder','user'=>'dfqa','password'=>'dfqa-disposable-only'],
        'totp_key_hex'=>str_repeat('b',64),
    ]);
    writePrivateArray($configDir . '/creators.secrets.php', [
        'client_id'=>'SYNTHETIC_CREATORS_CLIENT_ID',
        'client_secret'=>'SYNTHETIC_CREATORS_CLIENT_SECRET',
        'credential_version'=>'3.2',
    ]);
    writePrivateArray($configDir . '/creators.marketplace.secrets.php', ['profiles'=>[],'marketplace_profiles'=>[]]);
    if (is_file($keyPath)) unlink($keyPath);
    $searchConfig = ['credential_version'=>'3.2','_test_creators_vault_pdo'=>null];
    $pdo = new PDO('mysql:host=127.0.0.1;dbname=my_dealfinder;charset=utf8mb4', 'dfqa', 'dfqa-disposable-only', [
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_PERSISTENT=>false,
        PDO::ATTR_AUTOCOMMIT=>true,
    ]);
    $searchConfig['_test_creators_vault_pdo']=$pdo;
    $state = DF_CreatorsVaultRepository::inspectAuthority($pdo);
    check(($state['schema'] ?? '') === 'missing', 'Expected no Creators Vault schema before test');
    $legacy = DF_CreatorsCredentials::load($searchConfig);
    check(($legacy['source'] ?? '') === 'private_file', 'Legacy private-file authority must work without vault schema or key');
    check(($legacy['client_secret'] ?? '') === 'SYNTHETIC_CREATORS_CLIENT_SECRET', 'Legacy credential was not preserved');

    $missingKeyRejected = false;
    try { DF_CreatorsVaultKeyProvider::loadHex(); } catch (Throwable $e) { $missingKeyRejected = true; }
    check($missingKeyRejected, 'Missing dedicated vault key must be rejected');

    $repoRoot = realpath(dirname(__DIR__, 2));
    $migration = file_get_contents($repoRoot . '/engine/migrations/mysql/r17-creators-vault-v1.sql');
    check(is_string($migration) && $migration !== '', 'Vault migration fixture unavailable');
    $mayDropTables = true;
    foreach (preg_split('/;\s*(?:\r?\n|$)/', $migration) as $statement) {
        if (trim($statement) !== '') $pdo->exec($statement);
    }
    $state = DF_CreatorsVaultRepository::inspectAuthority($pdo);
    check(($state['schema'] ?? '') === 'ready' && ($state['authority'] ?? '') === 'file', 'New vault schema must start in file authority');
    $legacyWithFileAuthority = DF_CreatorsCredentials::load($searchConfig);
    check(($legacyWithFileAuthority['source'] ?? '') === 'private_file', 'File authority must preserve legacy credentials without vault key');

    $masterHex = bin2hex(random_bytes(32));
    writePrivateArray($keyPath, ['key_hex'=>$masterHex]);
    check(hash_equals($masterHex, DF_CreatorsVaultKeyProvider::loadHex()), 'Dedicated private key file was not loaded');
    check($masterHex !== str_repeat('b',64), 'Dedicated key must be independent from TOTP seed');
    unlink($keyPath);
    putenv('DF_CREATORS_VAULT_KEY_HEX=' . $masterHex);
    check(hash_equals($masterHex, DF_CreatorsVaultKeyProvider::loadHex()), 'Dedicated environment key was not loaded');
    putenv('DF_CREATORS_VAULT_KEY_HEX');

    $pdo->exec("UPDATE df_creators_vault_schema SET authority='mysql' WHERE singleton_id=1");
    $state = DF_CreatorsVaultRepository::inspectAuthority($pdo);
    check(($state['authority'] ?? '') === 'mysql', 'Disposable authority switch failed');
    $noKey = DF_CreatorsCredentials::load($searchConfig);
    check(($noKey['source'] ?? '') === 'mysql_vault_unavailable', 'Missing key did not fail closed under MySQL authority');
    check(($noKey['client_secret'] ?? '') === '', 'Missing key exposed or fell back to a credential');

    writePrivateArray($keyPath, ['key_hex'=>$masterHex]);
    resetCreatorsVaultRuntime();
    $active = DF_CreatorsCredentials::load($searchConfig);
    check(($active['source'] ?? '') !== 'private_file', 'Active MySQL authority silently fell back to legacy files');
    check(($active['client_secret'] ?? '') === '', 'Unpopulated test vault unexpectedly returned a credential');

    putenv('DF_CREATORS_VAULT_KEY_HEX=' . str_repeat('c',64));
    $conflictRejected = false;
    try { DF_CreatorsVaultKeyProvider::loadHex(); } catch (Throwable $e) { $conflictRejected = true; }
    check($conflictRejected, 'Conflicting environment and file keys were not rejected');
    putenv('DF_CREATORS_VAULT_KEY_HEX');

    $passed = true;
    $report = [
        'schema'=>1,'passed'=>true,
        'checks'=>[
            'legacy_without_schema_and_without_key','legacy_with_file_authority_and_without_key',
            'dedicated_key_file_load','dedicated_key_environment_load','totp_key_separation',
            'mysql_authority_without_key_fails_closed','mysql_authority_never_falls_back_to_file',
            'conflicting_key_sources_rejected',
        ],
        'ddl_scope'=>'disposable MySQL only; all six vault tables removed in finally',
        'production_changed'=>false,
    ];
    $reportPath = rtrim(getenv('RUNNER_TEMP'), DIRECTORY_SEPARATOR) . '/df-v3713-qa/creators-vault-key-isolation.json';
    file_put_contents($reportPath, json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
    echo "PASS Creators Vault dedicated key isolation and fail-closed runtime checks\n";
} finally {
    resetCreatorsVaultRuntime();
    if ($pdo instanceof PDO && $mayDropTables) dropVaultTables($pdo);
    foreach ($originalFiles as $name => $contents) {
        $path = $configDir . '/' . $name;
        if ($contents === null) { if (is_file($path)) unlink($path); }
        else file_put_contents($path, $contents, LOCK_EX);
    }
    foreach ($originalEnv as $name => $value) {
        if ($value === null) { putenv($name); unset($_ENV[$name]); }
        else { putenv($name . '=' . $value); $_ENV[$name] = $value; }
    }
}
if (!$passed) exit(1);
