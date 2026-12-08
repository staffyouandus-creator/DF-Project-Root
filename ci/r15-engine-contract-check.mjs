import fs from 'node:fs';
import path from 'node:path';
import { createHash } from 'node:crypto';

const root = path.resolve(import.meta.dirname, '..');
const read = (p) => fs.readFileSync(path.join(root, p), 'utf8');
const readJson = (p) => JSON.parse(read(p));

const migrations = [
  ['engine/migrations/mysql/0001-create-engine-schema-migrations.sql', 'df_engine_schema_migrations', ['migration_id', 'checksum_sha256', 'applied_at', 'execution_ms']],
  ['engine/migrations/mysql/0002-create-cache-snapshots.sql', 'df_cache_snapshots', ['cache_key', 'kind', 'market', 'fetched_at', 'expires_at', 'payload', 'payload_sha256']],
  ['engine/migrations/mysql/0003-create-operational-state.sql', 'df_cache_operational_state', ['state_key', 'kind', 'payload', 'payload_sha256', 'file_mtime', 'copied_at']],
];

for (const [file, table, columns] of migrations) {
  const sql = read(file);
  if (!sql.includes('CREATE TABLE IF NOT EXISTS \`' + table + '\`')) throw new Error(file + ': missing expected table DDL');
  for (const column of columns) {
    if (!sql.includes('\`' + column + '\`')) throw new Error(file + ': missing column ' + column);
  }
  if (!/ENGINE\s*=\s*InnoDB/i.test(sql)) throw new Error(file + ': InnoDB not declared');
  if (!/Development artifact only/i.test(sql)) throw new Error(file + ': missing non-production warning');
}

const operationalSql = read('engine/migrations/mysql/0003-create-operational-state.sql');
if (!operationalSql.includes('KEY \`idx_df_state_kind\` (\`kind\`)')) {
  throw new Error('Operational-state migration must preserve idx_df_state_kind(kind)');
}

const inspector = read('engine/src/Database/SchemaInspector.php');
if (!inspector.includes("'idx_df_state_kind' => [[1, 'kind']]")) {
  throw new Error('SchemaInspector contract must include idx_df_state_kind(kind)');
}

const ignore = read('.gitignore');
for (const rule of ['/app/cache/', '/app/modules/search-engine/cache/', '/app/modules/search-engine/runtime/', '/app/config/*.local.php', '/app/config/*.local.json', '/admin/.htpasswd']) {
  if (!ignore.includes(rule)) throw new Error('.gitignore missing security rule ' + rule);
}

const sourceMap = read('docs/R15-LIVE-SOURCE-TO-MYSQL-MAP.md');
const liveTables = [
  'df_cache_snapshots', 'df_cache_operational_state', 'df_members',
  'df_newsletter_audit', 'df_newsletter_subscribers', 'df_users',
  'df_users_2fa', 'df_users_audit_log', 'df_users_confirmations',
  'df_users_otps', 'df_users_remembered', 'df_users_resets', 'df_users_throttling',
];
for (const table of liveTables) {
  if (!sourceMap.includes(table)) throw new Error('PHP/MySQL source map missing ' + table);
}

const reader = read('engine/src/Database/PdoSchemaMetadataReader.php');
if (/(^|[^A-Z_])(INSERT|UPDATE|DELETE|REPLACE|CREATE|ALTER|DROP|TRUNCATE)([^A-Z_]|$)/i.test(reader)) {
  throw new Error('Schema metadata adapter must remain read-only');
}

const endpoint = read('engine/patches/r15-home-offers-api/api/v1/home/offers.php');
if (!endpoint.includes('df_portal_offers_api_enabled($market)') || !endpoint.includes('df_portal_offers_cached($market)')) {
  throw new Error('Homepage offers API must reuse the existing configuration and snapshot readers');
}
for (const forbidden of ['df_portal_offers_load(', 'df_portal_offers_refresh(', 'df_portal_with_refresh_slot(', 'df_portal_homepage_retry_work(', 'DF_PortalWriterAdmission::', '->write(', '->purge(']) {
  if (endpoint.includes(forbidden)) throw new Error('Homepage offers API must be read-only; forbidden call: ' + forbidden);
}
if (!endpoint.includes("['GET', 'HEAD']") || !endpoint.includes('HTTP_IF_NONE_MATCH')) {
  throw new Error('Homepage offers API must restrict methods and support ETag validation');
}

const readModel = read('engine/patches/r15-home-offers-api/app/services/PortalHomeOffersReadModel.php');
for (const marker of ['verified', 'preview', 'retrieved_at', 'price_currency', 'validAmazonUrl', 'validImageUrl', 'MAX_ITEMS']) {
  if (!readModel.includes(marker)) throw new Error('Homepage offers read model missing validation: ' + marker);
}

const tsContract = read('engine/contracts/home-offers.ts');
for (const marker of ['HOME_OFFERS_API_PATH', 'HOME_OFFERS_MARKETS', 'HomeOffersResponse', 'isHomeOffersResponse']) {
  if (!tsContract.includes(marker)) throw new Error('TypeScript API contract missing ' + marker);
}

const enginePackage = readJson('engine/next/package.json');
const lockedPackage = readJson('ci/next-package.json');
for (const section of ['dependencies', 'devDependencies']) {
  for (const [name, version] of Object.entries(enginePackage[section] ?? {})) {
    if (lockedPackage[section]?.[name] !== version) throw new Error('Next.js dependency is not aligned with the repository lock: ' + name);
  }
}
const nextConfig = read('engine/next/next.config.mjs');
if (!nextConfig.includes("output: 'export'")) throw new Error('Internal Next.js contract workspace must build as a static CI artifact');
const nextPage = read('engine/next/app/page.tsx');
if (!nextPage.includes('HOME_OFFERS_API_PATH') || !nextPage.includes('Non è una pagina del sito pubblico')) {
  throw new Error('Next.js workspace must document the API contract and remain CI-only');
}

const architecture = read('docs/R15-APPLICATION-ENGINE-FOUNDATION.md');
if (!architecture.includes('Il frontend pubblico è congelato') || !architecture.includes('L\'Admin Center può ricevere estensioni tecniche') || !architecture.includes('Next.js, React e TypeScript sono confinati')) {
  throw new Error('Architecture must preserve the public frontend freeze, scoped Admin diagnostics and approved Next.js tooling role');
}
const plan = read('docs/R15-IMPLEMENTATION-PLAN.md');
if (!plan.includes('API PHP read-only') || !plan.includes('homepage pubblica non viene collegata né modificata')) {
  throw new Error('Implementation plan must keep the first API slice isolated from the public UI');
}


const statePatch = read('engine/patches/r15-operational-state-counter-shadow.patch');
for (const marker of ['search:creators-budget.json', 'portal-runtime-diagnostics.json', 'validBudget', 'searchKeys']) {
  if (!statePatch.includes(marker)) throw new Error('R15.2 operational-state patch missing ' + marker);
}
const diagnosticsPatch = read('engine/patches/r15-runtime-diagnostics-mirror.patch');
if (!diagnosticsPatch.includes('validPayload') || !diagnosticsPatch.includes("sync($dir.'/portal-runtime-diagnostics.json',false)")) {
  throw new Error('R15.2 diagnostics writer must validate and mirror its atomic file generation without recursive telemetry');
}
const runtimeStatePatch = read('engine/patches/r15-runtime-state-search-budget.patch');
for (const marker of ['searchEngineInstance', 'keyPrefix', 'recordDiagnostics']) {
  if (!runtimeStatePatch.includes(marker)) throw new Error('R15.2 runtime state adapter missing ' + marker);
}
if (!statePatch.includes("static fn($key)=>$key!=='portal-runtime-diagnostics.json'")) {
  throw new Error('Bulk state importer must skip diagnostics; the diagnostics writer owns its atomic mirror');
}
const budgetPatch = read('engine/patches/r15-api-budget-counter-hook.patch');
const budgetAdded = budgetPatch.split('\n').filter((line) => line.startsWith('+') && !line.startsWith('+++')).join('\n');
if (!budgetAdded.includes('DF_PortalRuntimeState::searchEngineInstance()->sync($this->path)')) {
  throw new Error('Creators API budget writer must mirror its committed file generation');
}
if (/\b(?:SELECT|INSERT|UPDATE|DELETE)\b|->read\(/i.test(budgetAdded)) {
  throw new Error('Creators API budget hook must remain write-only shadow; SQL cannot decide the budget');
}
const sqlRepoPatch = read('engine/patches/r15-sql-operational-state-readonly-kinds.patch');
if (!sqlRepoPatch.includes("DF_PortalSqlStateException('readonly')")) {
  throw new Error('SQL CAS candidate must reject writes to budget and diagnostics shadow rows');
}
const r152Doc = read('docs/R15.2-OPERATIONAL-STATE-COUNTERS.md');
for (const marker of ['filesystem remains authoritative', 'search:creators-budget.json', 'creators-circuit-*.json', 'delete/tombstone', 'rejects compareAndSet writes']) {
  if (!r152Doc.includes(marker)) throw new Error('R15.2 documentation missing safety boundary ' + marker);
}
const reconcilePatch = read('engine/patches/r15.3-operational-state-reconciliation.patch');
for (const marker of ['files_total', 'sql_rows', 'search_runtime', 'elapsed_ms', 'strictly read-only']) {
  if (!reconcilePatch.includes(marker)) throw new Error('R15.3 reconciliation patch missing ' + marker);
}
const adminReconcilePatch = read('engine/patches/r15.3-admin-reconciliation-panel.patch');
if (!adminReconcilePatch.includes('operationalStateReconciliationPanel($report)')) {
  throw new Error('R15.3 renderer must receive the full operational report');
}
for (const marker of ['operational_reconcile=1', 'diagnostics-reconciliation', 'AdminApiCacheOperational.php', 'AdminApiCacheRenderer.php', 'AdminController.php']) {
  if (!adminReconcilePatch.includes(marker)) throw new Error('R15.3 Admin diagnostics patch missing ' + marker);
}
if (/^\+.*(?:INSERT INTO|UPDATE [a-z_]+ SET|DELETE FROM|DROP TABLE|ALTER TABLE)/im.test(adminReconcilePatch)) {
  throw new Error('R15.3 Admin reconciliation endpoint must not introduce SQL mutations');
}
const fixtureBytes = fs.readFileSync(path.join(root, 'engine/tests/fixtures/r15-source-v3.7.10.6.tar.xz'));
const fixtureHash = createHash('sha256').update(fixtureBytes).digest('hex');
if (fixtureHash !== 'fac926996810c1f3bb165410afba914d789df36d53cdfa9b336947a6880a870d') {
  throw new Error('Pinned R15.2 source fixture archive hash mismatch');
}
const integration = read('engine/tests/r15-state-mysql-integration.php');
for (const marker of ['patch --fuzz=3', "$budget->recordOutcome(true, 'search', 'IT')", 'GET_LOCK', 'Corrupt SQL hash', 'search:creators-budget.json', 'files_total', 'missingSearch', 'invalidBudget', 'rowsBeforeCompare']) {
  if (!integration.includes(marker)) throw new Error('R15.3 MySQL integration test missing ' + marker);
}

console.log('R15.3 contracts OK: MySQL schema, read-only offers API, operational-state reconciliation, scoped Admin diagnostic patch, TypeScript contract and isolated Next.js build workspace.');
