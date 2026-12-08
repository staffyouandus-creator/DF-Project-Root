<?php
declare(strict_types=1);

/** R15.2 integration suite: pinned source fixture + disposable MySQL 8.0 only. */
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
] as $patch) {
    runCommand('git -C ' . escapeshellarg($tmp) . ' apply --recount -p1 ' . escapeshellarg($root . '/engine/patches/' . $patch), 'Patch application failed: ' . $patch);
}
runCommand('php -l ' . escapeshellarg($tmp . '/app/modules/search-engine/services/ApiBudget.php'), 'ApiBudget lint failed');
runCommand('php -l ' . escapeshellarg($tmp . '/app/services/PortalSqlOperationalStateRepository.php'), 'SQL repository lint failed');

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

// Simulate the ApiBudget writer: flush the JSON generation and mirror it before releasing its flock.
$budgetPath = $tmp . '/app/modules/search-engine/runtime/state/creators-budget.json';
$budgetRaw = json_encode([
    'day'=>gmdate('Y-m-d'), 'day_count'=>1, 'last_at'=>microtime(true), 'updated_at'=>time(),
    'stats'=>['calls_succeeded'=>1,'operations'=>['search'=>['calls'=>1]],'marketplaces'=>['IT'=>['calls'=>1]]],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
$fp = fopen($budgetPath, 'x+');
ok(is_resource($fp) && flock($fp, LOCK_EX), 'Budget file lock failed');
ok(fwrite($fp, $budgetRaw) === strlen($budgetRaw) && fflush($fp), 'Budget file write failed');
ok(DF_PortalRuntimeState::searchEngineInstance()->sync($budgetPath), 'Budget SQL mirror failed while file lock was held');
flock($fp, LOCK_UN); fclose($fp);
register_shutdown_function(static function () use ($tmp): void {
    if (!is_dir($tmp) || is_link($tmp)) return;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($tmp, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $item) { if ($item->isDir() && !$item->isLink()) @rmdir($item->getPathname()); else @unlink($item->getPathname()); }
    @rmdir($tmp);
});
$budgetFileRaw = file_get_contents($budgetPath);
ok(is_string($budgetFileRaw) && $budgetFileRaw === $budgetRaw && DF_PortalOperationalStateMigration::valid('search:creators-budget.json', 'budget', $budgetFileRaw), 'Budget payload validation failed');
ok(DF_PortalOperationalStateMigration::kind('creators-budget.json') === null, 'Un-namespaced budget key must be rejected');
ok(DF_PortalOperationalStateMigration::kind('search:creators-circuit-it.json') === null, 'Circuit breaker key must remain deferred');
$budgetRow = $pdo->query("SELECT kind,payload,payload_sha256,file_mtime FROM df_cache_operational_state WHERE state_key='search:creators-budget.json'")->fetch();
ok(is_array($budgetRow) && $budgetRow['kind'] === 'budget' && $budgetRow['payload'] === $budgetFileRaw, 'Budget SQL mirror missing or different');
ok(hash_equals(hash('sha256', $budgetFileRaw, true), $budgetRow['payload_sha256']), 'Budget SHA-256 mismatch');
$comparison = DF_PortalOperationalStateMigration::compare($pdo, $tmp . '/app/cache');
ok($comparison['state'] === 'complete' && $comparison['examined'] === 2 && $comparison['identical'] === 2 && $comparison['missing'] === 0 && $comparison['different'] === 0 && $comparison['sql_only'] === 0, 'Reconciliation must include diagnostics and Search budget directories');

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

echo "R15.2 MySQL integration tests passed: diagnostics/budget mirrors, reconciliation, read-only shadow CAS, independent PDO CAS, conflicts, lock contention, keyword deletion and hash-corruption rejection.\n";
