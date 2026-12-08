<?php
declare(strict_types=1);

/** R15.3 integration suite: pinned source fixture + disposable MySQL 8.0 only. */
function ok(bool $value, string $message): void { if (!$value) throw new RuntimeException($message); }
function db(): PDO {
    return new PDO('mysql:host=localhost;dbname=my_dealfinder;charset=utf8mb4', 'root', getenv('MYSQL_PASSWORD') ?: 'root', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 2,
        PDO::ATTR_PERSISTENT => false,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function normalizeUnifiedDiff(string $raw): string {
    $lines = explode("\n", $raw);
    for ($i = 0, $n = count($lines); $i < $n; $i++) {
        if (!preg_match('/^@@ -(\d+)(?:,\d+)? \+(\d+)(?:,\d+)? @@(.*)$/', $lines[$i], $m)) continue;
        $oldCount = 0;
        $newCount = 0;
        for ($j = $i + 1; $j < $n; $j++) {
            $line = $lines[$j];
            if (str_starts_with($line, '@@ ') || str_starts_with($line, '--- a/')) break;
            if ($line === '' && $j === $n - 1) continue;
            $prefix = $line[0] ?? '';
            if ($prefix === ' ') { $oldCount++; $newCount++; }
            elseif ($prefix === '-') $oldCount++;
            elseif ($prefix === '+') $newCount++;
        }
        $lines[$i] = '@@ -' . $m[1] . ',' . $oldCount . ' +' . $m[2] . ',' . $newCount . ' @@' . $m[3];
    }
    return implode("\n", $lines);
}

function runCommand(string $command, string $error): void {
    exec($command, $output, $status);
    if ($status !== 0) throw new RuntimeException($error . ': ' . implode("\n", $output));
}

$root = dirname(__DIR__, 2);
$tmp = sys_get_temp_dir() . '/df-r152-' . bin2hex(random_bytes(6));
mkdir($tmp, 0700, true);
runCommand('tar -xJf ' . escapeshellarg(__DIR__ . '/fixtures/r15-source-v3.7.10.6.tar.xz') . ' -C ' . escapeshellarg($tmp), 'Fixture extraction failed');
foreach ([
    'r15-operational-state-counter-shadow.patch',
    'r15-runtime-diagnostics-mirror.patch',
    'r15-runtime-state-search-budget.patch',
    'r15-api-budget-counter-hook.patch',
    'r15-sql-operational-state-readonly-kinds.patch',
    // R15.2.1 hotfix: bootstrap the Portal runtime from Search/Compare entry points
    // and resolve the Search state directory independently of DF_ROOT's legacy '..' form.
    'r15-runtime-state-search-budget-hotfix.patch',
    'r15-api-budget-counter-hook-hotfix.patch',
    'r15.3-operational-state-reconciliation.patch',
] as $patch) {
    $patchSource = file_get_contents($root . '/engine/patches/' . $patch);
    if (!is_string($patchSource)) throw new RuntimeException('Patch file unavailable: ' . $patch);
    $normalizedPath = $tmp . '/' . basename($patch) . '.normalized';
    file_put_contents($normalizedPath, normalizeUnifiedDiff($patchSource));
    runCommand('patch --fuzz=3 --batch -p1 -d ' . escapeshellarg($tmp) . ' -i ' . escapeshellarg($normalizedPath), 'Patch application failed: ' . $patch);
}
runCommand('php -l ' . escapeshellarg($tmp . '/app/modules/search-engine/services/ApiBudget.php'), 'ApiBudget lint failed');
runCommand('php -l ' . escapeshellarg($tmp . '/app/services/PortalSqlOperationalStateRepository.php'), 'SQL repository lint failed');
runCommand('php -l ' . escapeshellarg($tmp . '/app/services/PortalOperationalStateMigration.php'), 'Operational-state reconciliation lint failed');
$apiBudgetSource = file_get_contents($tmp . '/app/modules/search-engine/services/ApiBudget.php');
$runtimeStateSource = file_get_contents($tmp . '/app/services/PortalRuntimeState.php');
ok(is_string($apiBudgetSource) && str_contains($apiBudgetSource, "if(!defined('DF_ROOT'))require_once \$app.'/bootstrap.php';"), 'Search/Compare bootstrap fallback missing');
ok(is_string($apiBudgetSource) && str_contains($apiBudgetSource, "\$this->path===dirname(__DIR__).'/runtime/state/creators-budget.json'"), 'Canonical Creators budget path guard missing');
ok(is_string($runtimeStateSource) && str_contains($runtimeStateSource, "dirname(__DIR__).'/modules/search-engine/runtime/state'"), 'Canonical Search runtime-state path missing');

/** Build a staging-only package from the exact patched fixture, never from test stubs. */
$packageBase = getenv('RUNNER_TEMP') ?: sys_get_temp_dir();
$packageDir = $packageBase . '/dealfinder-r15.2.1-deployable';
if (!is_dir($packageDir) && !mkdir($packageDir, 0700, true) && !is_dir($packageDir)) {
    throw new RuntimeException('Deployable package directory unavailable');
}
$deployFiles = [
    'app/services/PortalOperationalStateMigration.php',
    'app/services/PortalRuntimeDiagnostics.php',
    'app/services/PortalRuntimeState.php',
    'app/modules/search-engine/services/ApiBudget.php',
    'app/services/PortalSqlOperationalStateRepository.php',
];
$manifest = [];
foreach ($deployFiles as $relative) {
    $source = $tmp . '/' . $relative;
    $destination = $packageDir . '/' . $relative;
    if (!is_file($source)) throw new RuntimeException('Patched deployable source missing: ' . $relative);
    if (!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0700, true) && !is_dir(dirname($destination))) {
        throw new RuntimeException('Deployable package path unavailable: ' . $relative);
    }
    if (!copy($source, $destination)) throw new RuntimeException('Deployable source copy failed: ' . $relative);
    $manifest[] = hash_file('sha256', $destination) . '  ' . $relative;
}
$readmeSource = $root . '/engine/patches/r15-operational-state-counter-shadow/README.md';
if (!is_file($readmeSource) || !copy($readmeSource, $packageDir . '/README.md')) {
    throw new RuntimeException('Deployable README unavailable');
}
file_put_contents($packageDir . '/SHA256SUMS.txt', implode("\n", $manifest) . "\n");
$installNotes = <<<'TXT'
DealFinder R15.2.1 — CONTROLLED ROOT HOTFIX
Target baseline: DealFinder ROOT v3.7.10.6
This package contains five PHP source files and no SQL migration or frontend assets. It is an incremental backend hotfix package.

PRECONDITIONS
- Create and verify a full ROOT backup and a database backup before any replacement.
- Confirm the existing df_cache_operational_state table is present and compatible; no DDL is included.
- Confirm operational_state_storage is set to "mirror" in the private server configuration.
- Keep the existing private database configuration on the server; do not copy credentials into this package.

INSTALL
- Upload only the five files listed in SHA256SUMS.txt to their matching ROOT-relative paths, after preserving the original five files separately.
- Preserve the existing directory structure and file permissions.
- Do not upload the engineering patch files, CI fixture, or test stubs.
- Verify each uploaded file against SHA256SUMS.txt.

SMOKE TEST
- Confirm normal PHP pages and Admin still load.
- Trigger one successful Creators budget write and one diagnostics persist event.
- Verify SQL shadow rows exist for search:creators-budget.json (kind budget) and portal-runtime-diagnostics.json (kind diagnostics).
- Verify filesystem payloads remain authoritative and SQL errors do not block file writes.
- Run the existing operational-state reconciliation and confirm both rows match hash and file mtime.

ROLLBACK
- Restore the five backed-up PHP files from the staging backup.
- Do not delete the two SQL shadow rows as part of rollback; they are non-authoritative evidence.
- This package does not authorize SQL authority cutover. Files remain authoritative and SQL remains shadow-only.
TXT;
file_put_contents($packageDir . '/INSTALL-ROOT-HOTFIX.txt', $installNotes);

foreach (['app/config', 'app/cache', 'app/modules/search-engine/runtime/state'] as $dir) {
    if (!is_dir($tmp . '/' . $dir)) mkdir($tmp . '/' . $dir, 0700, true);
}
file_put_contents($tmp . '/app/config/admin.local.php', "<?php return ['database'=>['host'=>'localhost','name'=>'my_dealfinder','user'=>'root','password'=>" . var_export(getenv('MYSQL_PASSWORD') ?: 'root', true) . " ]];");
if (!defined('DF_ROOT')) define('DF_ROOT', $tmp);
if (!class_exists('DF_ConfigLocator', false)) {
    final class DF_ConfigLocator {
        public static function privatePath(string $file): ?string {
            $path = DF_ROOT . '/app/config/' . $file;
            return is_file($path) ? $path : null;
        }
    }
}
require_once $tmp . '/app/services/PortalRuntimeState.php';
require_once $tmp . '/app/services/PortalSqlOperationalStateRepository.php';
require_once $tmp . '/app/modules/search-engine/services/ApiBudget.php';
ok(DF_PortalWriterAdmission::admitCli($tmp), 'Writer fixture admission failed');

$pdo = db();
$pdo->exec('DROP TABLE IF EXISTS df_cache_operational_state');
$pdo->exec("CREATE TABLE df_cache_operational_state (
    state_key varbinary(255) NOT NULL, kind varchar(16) NOT NULL,
    payload mediumblob NOT NULL, payload_sha256 binary(32) NOT NULL,
    file_mtime bigint unsigned NOT NULL, copied_at bigint unsigned NOT NULL,
    PRIMARY KEY (state_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$now = time();
$events = ['snapshot_write_ok:IT'=>['count'=>2,'at'=>$now], 'guard_acquired'=>['count'=>1,'at'=>$now]];
ok(DF_PortalRuntimeDiagnostics::persist($tmp . '/app/cache', $events), 'Diagnostics persistence failed');
$diagPath = $tmp . '/app/cache/portal-runtime-diagnostics.json';
$diagRaw = file_get_contents($diagPath);
ok(is_string($diagRaw) && DF_PortalRuntimeDiagnostics::validPayload($diagRaw), 'Diagnostics validator rejected source payload');
$diagRow = $pdo->query("SELECT kind,payload,payload_sha256,file_mtime FROM df_cache_operational_state WHERE state_key='portal-runtime-diagnostics.json'")->fetch();
ok(is_array($diagRow) && $diagRow['kind'] === 'diagnostics' && $diagRow['payload'] === $diagRaw, 'Diagnostics SQL mirror missing or different');
ok(hash_equals(hash('sha256', $diagRaw, true), $diagRow['payload_sha256']) && (int)$diagRow['file_mtime'] === filemtime($diagPath), 'Diagnostics hash/mtime mismatch');
ok(!isset(json_decode($diagRaw, true)['events']['state_copy_ok']), 'Diagnostics mirror recursively counted itself');

// Exercise the real ApiBudget writer: writeToHandle mirrors before its caller releases flock.
$budgetPath = $tmp . '/app/modules/search-engine/runtime/state/creators-budget.json';
$budget = new DF_ApiBudget($budgetPath, ['max_tps'=>1.0, 'max_tpd'=>500]);
$budget->recordOutcome(true, 'search', 'IT');
register_shutdown_function(static function () use ($tmp): void {
    if (!is_dir($tmp) || is_link($tmp)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $item) { if ($item->isDir() && !$item->isLink()) @rmdir($item->getPathname()); else @unlink($item->getPathname()); }
    @rmdir($tmp);
});
$budgetFileRaw = file_get_contents($budgetPath);
$budgetDecoded = is_string($budgetFileRaw) ? json_decode($budgetFileRaw, true) : null;
ok(is_string($budgetFileRaw) && is_array($budgetDecoded) && ($budgetDecoded['stats']['calls_succeeded'] ?? 0) === 1 && DF_PortalOperationalStateMigration::valid('search:creators-budget.json', 'budget', $budgetFileRaw), 'Actual ApiBudget write or payload validation failed');
ok(DF_PortalOperationalStateMigration::kind('creators-budget.json') === null, 'Un-namespaced budget key must be rejected');
ok(DF_PortalOperationalStateMigration::kind('search:creators-circuit-it.json') === null, 'Circuit breaker key must remain deferred');
$budgetRow = $pdo->query("SELECT kind,payload,payload_sha256,file_mtime FROM df_cache_operational_state WHERE state_key='search:creators-budget.json'")->fetch();
ok(is_array($budgetRow) && $budgetRow['kind'] === 'budget' && $budgetRow['payload'] === $budgetFileRaw, 'Budget SQL mirror missing or different');
ok(hash_equals(hash('sha256', $budgetFileRaw, true), $budgetRow['payload_sha256']), 'Budget SHA-256 mismatch');
$comparison = DF_PortalOperationalStateMigration::compare($pdo, $tmp . '/app/cache');
ok($comparison['state'] === 'complete' && $comparison['examined'] === 2 && $comparison['files_total'] === 2
    && $comparison['identical'] === 2 && $comparison['missing'] === 0 && $comparison['different'] === 0
    && $comparison['skipped'] === 0 && $comparison['sql_only'] === 0 && $comparison['sql_rows'] === 2
    && $comparison['sources']['app_cache']['identical'] === 1
    && $comparison['sources']['search_runtime']['identical'] === 1
    && $comparison['groups']['diagnostics'] === 1 && $comparison['groups']['budget'] === 1
    && $comparison['bytes'] === strlen($diagRaw) + strlen($budgetFileRaw)
    && is_int($comparison['elapsed_ms']), 'Reconciliation must report complete parity, source groups, bytes and duration');

// Missing Search state directory must fail closed instead of being reported as a complete empty scan.
$searchStateDir = $tmp . '/app/modules/search-engine/runtime/state';
$hiddenSearchStateDir = $tmp . '/app/modules/search-engine/runtime/state.r153-disabled';
ok(rename($searchStateDir, $hiddenSearchStateDir), 'Could not isolate Search state directory for negative test');
try {
    $missingSearch = DF_PortalOperationalStateMigration::compare($pdo, $tmp . '/app/cache');
    ok($missingSearch['state'] === 'error' && $missingSearch['sql_only'] === null, 'Missing Search state directory must not pass reconciliation');
} finally {
    ok(rename($hiddenSearchStateDir, $searchStateDir), 'Could not restore Search state directory after negative test');
}

// An unreadable/invalid source is reported as skipped, never misclassified as missing or silently absent.
$budgetMtime = filemtime($budgetPath);
ok(file_put_contents($budgetPath, '{invalid-json') !== false, 'Could not write invalid-budget negative fixture');
$invalidBudget = DF_PortalOperationalStateMigration::compare($pdo, $tmp . '/app/cache');
ok($invalidBudget['state'] === 'complete' && $invalidBudget['skipped'] === 1
    && $invalidBudget['missing'] === 0 && $invalidBudget['sql_only'] === 0, 'Invalid source payload must be skipped, not treated as missing');
ok(file_put_contents($budgetPath, $budgetFileRaw) !== false && touch($budgetPath, $budgetMtime), 'Could not restore budget fixture after invalid-payload test');

// A SQL-only row is reported but never removed by the read-only comparison.
$orphanKey = 'portal-category-v2-it-elettronica.json.retry';
$orphanRaw = (string)time();
$orphanMtime = time();
$orphanHash = hash('sha256', $orphanRaw, true);
$orphanInsert = $pdo->prepare('INSERT INTO df_cache_operational_state (state_key,kind,payload,payload_sha256,file_mtime,copied_at) VALUES (?,?,?,?,?,?)');
ok($orphanInsert->execute([$orphanKey,'retry',$orphanRaw,$orphanHash,$orphanMtime,$orphanMtime]), 'Could not create SQL-only fixture');
$rowsBeforeCompare = (int)$pdo->query('SELECT COUNT(*) FROM df_cache_operational_state')->fetchColumn();
$sqlOnly = DF_PortalOperationalStateMigration::compare($pdo, $tmp . '/app/cache');
$rowsAfterCompare = (int)$pdo->query('SELECT COUNT(*) FROM df_cache_operational_state')->fetchColumn();
ok($sqlOnly['state'] === 'complete' && $sqlOnly['sql_only'] === 1 && $rowsBeforeCompare === $rowsAfterCompare, 'SQL-only state must be reported without mutation');
$pdo->prepare('DELETE FROM df_cache_operational_state WHERE state_key=?')->execute([$orphanKey]);

$repo = new DF_PortalSqlOperationalStateRepository(static fn(): PDO => db());
$budgetValue = $repo->read('search:creators-budget.json');
ok($budgetValue instanceof DF_PortalSqlStateValue && $budgetValue->payload === $budgetFileRaw, 'SQL repository read/integrity check failed for budget');
$readonly = false;
try { $repo->compareAndSet('search:creators-budget.json', $budgetValue, $budgetFileRaw, (int)$budgetRow['file_mtime'], time()); }
catch (DF_PortalSqlStateException $e) { $readonly = $e->reason === 'readonly'; }
ok($readonly, 'SQL CAS must reject writes to the budget shadow');
$diagValue = $repo->read('portal-runtime-diagnostics.json');
$readonly = false;
try { $repo->compareAndSet('portal-runtime-diagnostics.json', $diagValue, $diagRaw, (int)$diagRow['file_mtime'], time()); }
catch (DF_PortalSqlStateException $e) { $readonly = $e->reason === 'readonly'; }
ok($readonly, 'SQL CAS must reject writes to the diagnostics shadow');

// Independent PDO connections: CAS, stale-token conflict and per-key lock contention.
$key = 'portal-category-v2-it-elettronica.json.retry';
$pdoA = db(); $pdoB = db();
ok((int)$pdoA->query('SELECT CONNECTION_ID()')->fetchColumn() !== (int)$pdoB->query('SELECT CONNECTION_ID()')->fetchColumn(), 'CAS connections are not independent');
$a = new DF_PortalSqlOperationalStateRepository(static fn(): PDO => $pdoA);
$b = new DF_PortalSqlOperationalStateRepository(static fn(): PDO => $pdoB);
ok($a->read($key) === null, 'Missing SQL state must return null');
$t = time(); $v1 = $a->compareAndSet($key, null, '123', $t, $t);
$v2 = $b->compareAndSet($key, $a->read($key), '124', $t + 1, $t + 1);
$conflict = false;
try { $a->compareAndSet($key, $v1, '125', $t + 2, $t + 2); }
catch (DF_PortalSqlStateException $e) { $conflict = $e->reason === 'conflict'; }
ok($conflict, 'Stale CAS token must fail with conflict');
$lockName = 'df_os_' . substr(hash('sha256', 'my_dealfinder:' . $key), 0, 56);
$lockPdo = db(); $lock = $lockPdo->prepare('SELECT GET_LOCK(?,0)'); $lock->execute([$lockName]);
ok((string)$lock->fetchColumn() === '1', 'Test connection failed to acquire SQL lock');
$busy = false;
try { $a->compareAndSet($key, $v2, '126', $t + 3, $t + 3); }
catch (DF_PortalSqlStateException $e) { $busy = $e->reason === 'busy'; }
ok($busy, 'Per-key lock contention must fail closed as busy');
$release = $lockPdo->prepare('SELECT RELEASE_LOCK(?)'); $release->execute([$lockName]);
ok((string)$release->fetchColumn() === '1' && $a->read($key)?->payload === '124', 'Lock release or no-mutation check failed');

$keywordKey = 'portal-collection-v3-natale.json.keyword';
$kwNow = time(); $kw = $a->compareAndSet($keywordKey, null, (string)$kwNow, $kwNow, $kwNow);
$a->consumeKeyword($kw);
ok($a->read($keywordKey) === null, 'Explicit keyword deletion failed');
$invalidDelete = false;
try { $a->consumeKeyword($v2); }
catch (DF_PortalSqlStateException $e) { $invalidDelete = $e->reason === 'invalid_delete'; }
ok($invalidDelete, 'Repository must reject deletion of non-keyword states');

$pdoB->prepare('UPDATE df_cache_operational_state SET payload_sha256=REPEAT(CHAR(0),32) WHERE state_key=?')->execute([$key]);
$corrupt = false;
try { (new DF_PortalSqlOperationalStateRepository(static fn(): PDO => db()))->read($key); }
catch (DF_PortalSqlStateException $e) { $corrupt = $e->reason === 'corrupt'; }
ok($corrupt, 'Corrupt SQL hash must be rejected explicitly');
$pdo->prepare("UPDATE df_cache_operational_state SET payload='{}' WHERE state_key='search:creators-budget.json'")->execute();
ok(file_get_contents($budgetPath) === $budgetFileRaw, 'SQL tampering must not alter the authoritative budget file');

echo "R15.3 MySQL integration tests passed: diagnostics/budget mirrors, bounded source reconciliation, missing-directory and invalid-payload handling, SQL-only no-mutation, read-only shadow CAS, independent PDO CAS, conflicts, lock contention, keyword deletion and hash-corruption rejection.\n";
