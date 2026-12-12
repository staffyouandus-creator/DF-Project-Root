#!/usr/bin/env python3
"""Apply v3.7.13 dedicated Creators Vault key isolation to the exact v3.7.12 ROOT."""
import hashlib, json, os, pathlib, shutil, sys
if os.getenv("GITHUB_ACTIONS") != "true" or os.getenv("DF_V3713_DISPOSABLE") != "YES":
    raise SystemExit("CI-only disposable v3.7.13 overlay")
repo = pathlib.Path(__file__).resolve().parents[2]
root = pathlib.Path(sys.argv[1]).resolve(strict=True)
temp = pathlib.Path(os.environ["RUNNER_TEMP"]).resolve(strict=True)
if not root.is_relative_to(temp) or root.name != "df-runtime-wiring-candidate":
    raise SystemExit("Refusing to patch outside the isolated candidate ROOT")
before = {
    "app/config/ConfigLocator.php": "fb9a969f22454d7bc46504c1e6e187d5551aadeff5caa79a50f9476841cda73a",
    "app/modules/search-engine/services/CreatorsCredentials.php": "449c3f6f414a82383403559bcceb6b10af6cc0e5a4bac0c66ce25678bc673045",
    "app/modules/admin/AdminController.php": "4122f68db35d8af8357b5afbad428ff544fb4a38532d6c983582b4c1529986e3",
    "app/modules/admin/AdminSettingsRenderer.php": "9fa6f48ffcc69ad3d44d60af5ebcf29b912f69f84a5d71fe881fa56d08e864e8",
    "app/services/CreatorsVaultRepository.php": "435acbc7541c59437da8acc123bace71eab601fe7abcdf8b17d529389684c21c",
}
for rel, expected in before.items():
    path = root / rel
    if not path.is_file() or hashlib.sha256(path.read_bytes()).hexdigest() != expected:
        raise SystemExit(f"Unexpected pre-overlay source hash: {rel}")
def read(rel): return (root / rel).read_text(encoding="utf-8")
def write(rel, content):
    path = root / rel
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(content, encoding="utf-8", newline="\n")
def replace_once(content, old, new, label):
    count = content.count(old)
    if count != 1: raise SystemExit(f"Expected exactly one {label} anchor, found {count}")
    return content.replace(old, new, 1)

rel = "app/config/ConfigLocator.php"
s = read(rel)
s = replace_once(s, "'creators.secrets.php', 'creators.marketplace.secrets.php',",
    "'creators.secrets.php', 'creators.marketplace.secrets.php', 'creators-vault-key.local.php',",
    "ConfigLocator private file allowlist")
s = replace_once(s, "'portal-editorial.local.php'], true)",
    "'portal-editorial.local.php','creators-vault-key.local.php'], true)",
    "ConfigLocator canonical private file list")
write(rel, s)

rel = "app/services/CreatorsVaultRepository.php"
s = read(rel)
method = r'''    public static function inspectAuthority(PDO $pdo): array {
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql' || $pdo->inTransaction()) {
            throw new LogicException('Invalid Creators vault inspection connection');
        }
        $tables = [
            'df_creators_vault_schema',
            'df_creators_vault_profiles',
            'df_creators_marketplace_profiles',
            'df_creators_vault_profile_revisions',
            'df_creators_marketplace_revisions',
            'df_creators_vault_audit',
        ];
        $marks = implode(',', array_fill(0, count($tables), '?'));
        $q = $pdo->prepare("SELECT TABLE_NAME, ENGINE FROM information_schema.tables WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ($marks)");
        $q->execute($tables);
        $rows = $q->fetchAll(PDO::FETCH_ASSOC);
        $q->closeCursor();
        if (!$rows) return ['schema'=>'missing','tables'=>0,'authority'=>null,'revision'=>0,'updated_by'=>null];
        if (count($rows) !== count($tables)) return ['schema'=>'partial','tables'=>count($rows),'authority'=>null,'revision'=>0,'updated_by'=>null];
        $engines = [];
        foreach ($rows as $row) $engines[(string)$row['TABLE_NAME']] = strtoupper((string)($row['ENGINE'] ?? ''));
        foreach ($tables as $table) {
            if (($engines[$table] ?? '') !== 'INNODB') return ['schema'=>'incompatible','tables'=>count($rows),'authority'=>null,'revision'=>0,'updated_by'=>null];
        }
        $q = $pdo->query('SELECT schema_version,authority,authority_revision,updated_by FROM df_creators_vault_schema WHERE singleton_id=1');
        $state = $q->fetch(PDO::FETCH_ASSOC);
        $q->closeCursor();
        if (!is_array($state)
            || (int)($state['schema_version'] ?? 0) !== 1
            || !in_array((string)($state['authority'] ?? ''), ['file','mysql'], true)
            || (int)($state['authority_revision'] ?? -1) < 0) {
            return ['schema'=>'incompatible','tables'=>count($rows),'authority'=>null,'revision'=>0,'updated_by'=>null];
        }
        return ['schema'=>'ready','tables'=>count($rows),'authority'=>(string)$state['authority'],
            'revision'=>(int)$state['authority_revision'],'updated_by'=>isset($state['updated_by']) ? (int)$state['updated_by'] : null];
    }

'''
s = replace_once(s, "    private function ready(): array", method + "    private function ready(): array", "vault authority inspection insertion")
write(rel, s)

rel = "app/modules/search-engine/services/CreatorsCredentials.php"
s = read(rel)
start = "    private static function vault(array $config): DF_CreatorsVaultRepository {"
end = "    private static function testBypass(array $config): bool {"
i, j = s.find(start), s.find(end)
if i < 0 or j < 0 or j <= i: raise SystemExit("CreatorsCredentials vault method anchors missing")
new_method = r'''    private static function vault(array $config): ?DF_CreatorsVaultRepository {
        $test=$config['_test_creators_vault_repository']??null;
        if($test instanceof DF_CreatorsVaultRepository)return $test;
        if(self::$vaultRepository!==null)return self::$vaultRepository;
        require_once dirname(__DIR__,3).'/services/PortalRuntimeState.php';
        require_once dirname(__DIR__,3).'/services/CreatorsVaultKeyProvider.php';
        $testPdo=$config['_test_creators_vault_pdo']??null;
        $pdo=($testPdo instanceof PDO&&PHP_SAPI==='cli')?$testPdo:DF_PortalRuntimeConnection::open();
        $authority=DF_CreatorsVaultRepository::inspectAuthority($pdo);
        if(($authority['schema']??'')==='missing')return null;
        if(($authority['schema']??'')==='ready'&&($authority['authority']??'')==='file')return null;
        if(($authority['schema']??'')!=='ready'||($authority['authority']??'')!=='mysql') {
            throw new RuntimeException('Creators vault schema unavailable');
        }
        $masterHex=DF_CreatorsVaultKeyProvider::loadHex();
        $master=hex2bin($masterHex);
        if(!is_string($master)||strlen($master)!==32)throw new RuntimeException('Creators vault dedicated key unavailable');
        $key=hash_hkdf('sha256',$master,32,'DealFinder Creators Vault v1');
        return self::$vaultRepository=new DF_CreatorsVaultRepository($pdo,$key,static fn(string $action,int $actorId):bool=>false);
    }

'''
s = s[:i] + new_method + s[j:]
s = replace_once(s, "getenv('DF_R17_DISPOSABLE_MYSQL')==='YES'", "getenv('DF_R17_CREATORS_VAULT_TEST_BYPASS')==='YES'", "CreatorsCredentials explicit test bypass")
s = replace_once(s, "if(!$repo->schemaExists())return self::loadLegacy($config);", "if($repo===null)return self::loadLegacy($config);", "CreatorsCredentials legacy fallback without vault schema")
s = replace_once(s, "if(!$repo->schemaExists())return self::loadForMarketplaceLegacy($config,$marketCode);", "if($repo===null)return self::loadForMarketplaceLegacy($config,$marketCode);", "CreatorsCredentials marketplace legacy fallback without vault schema")
write(rel, s)

rel = "app/modules/admin/AdminController.php"
s = read(rel)
s = replace_once(s, "require_once __DIR__.'/CreatorsVaultAdmin.php';",
    "require_once __DIR__.'/CreatorsVaultAdmin.php';\n        require_once dirname(__DIR__,2).'/services/CreatorsVaultKeyProvider.php';",
    "AdminController vault provider include")
s = replace_once(s, "return new DF_CreatorsVaultAdmin($this->pdo,$this->config['totp_key_hex'],$authorize);",
    "return new DF_CreatorsVaultAdmin($this->pdo,DF_CreatorsVaultKeyProvider::loadHex(),$authorize);",
    "AdminController dedicated vault key injection")
s = replace_once(s, "Verifica del vault non disponibile.",
    "Chiave vault dedicata non configurata o schema non verificabile. Imposta DF_CREATORS_VAULT_KEY_HEX oppure il file privato creators-vault-key.local.php; nessuna credenziale è stata mostrata.",
    "AdminController fail-closed vault preflight message")
write(rel, s)

rel = "app/modules/admin/AdminSettingsRenderer.php"
s = read(rel)
s = replace_once(s, "Se lo schema non è presente, importa prima il file SQL incluso nel pacchetto di rilascio.",
    "Lo schema si installa solo con una migrazione SQL manuale separata, dopo backup verificato; questa release non esegue DDL.",
    "Creators Vault manual DDL instruction")
s = replace_once(s,
    "Cifratura AES-256-GCM con chiave derivata tramite HKDF-SHA256 dal segreto amministrativo privato in admin.local.php. Includere il file nei backup e non ruotare il segreto mentre il vault è attivo senza una procedura di ricifratura. I file legacy non vengono cancellati; il rollback a file è bloccato dopo modifiche SQL.",
    "Cifratura AES-256-GCM con chiave dedicata a 256 bit, separata dal segreto TOTP e dalle credenziali DB. Configurala tramite DF_CREATORS_VAULT_KEY_HEX oppure app/config/creators-vault-key.local.php (array key_hex, 64 caratteri esadecimali). La chiave non è nel DB, nel repository o nel pacchetto; conserva un backup sicuro. La rotazione richiede ricifratura controllata. I file legacy non vengono cancellati; il rollback a file è bloccato dopo modifiche SQL.",
    "Creators Vault dedicated key instructions")
write(rel, s)

provider = repo / "engine/src/Database/CreatorsVaultKeyProvider.php"
if not provider.is_file(): raise SystemExit("CreatorsVaultKeyProvider source missing")
target = root / "app/services/CreatorsVaultKeyProvider.php"
if target.exists(): raise SystemExit("CreatorsVaultKeyProvider already exists in candidate")
target.parent.mkdir(parents=True, exist_ok=True)
shutil.copyfile(provider, target)
changed = sorted(before)
added = ["app/services/CreatorsVaultKeyProvider.php"]
report = {
    "schema": 1, "purpose": "v3.7.13 Creators Vault dedicated-key isolation",
    "modified": changed, "added": added, "deleted": [],
    "before_sha256": before,
    "after_sha256": {p: hashlib.sha256((root/p).read_bytes()).hexdigest() for p in changed + added},
    "ddl": False, "authority_change": False,
    "runtime_fallback": "legacy only when schema missing or authority=file; active mysql authority fails closed without dedicated key",
}
out = temp / "df-v3713-qa" / "v3713-vault-key-overlay.json"
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(json.dumps(report, indent=2) + "\n", encoding="utf-8")
print("PASS v3.7.13 dedicated Creators Vault key isolation overlay")
