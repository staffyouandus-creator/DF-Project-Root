# DealFinder — v3.7.18 writer/persistence coverage triage

Date: 14 December 2026  
Branch: `work/v3.7.18`  
Baseline: exact v3.7.17 ROOT reconstructed by the pinned cumulative QA chain.  
Scope: static source review and reconciliation with existing persistence checkpoints. No production query, write, DDL, authority change, purge, lock removal or cache cleanup was performed.

## Inventory facts

The static scanner examined 402 eligible first-party PHP sources. It found 84 sources containing at least one lexical write, file-open, lock or SQL transaction/mutation indicator. Fourteen were initially unassigned to a persistence domain and have a separate contextual classification in `V3718-PERSISTENCE-TRIAGE-CHECKPOINT.md`.

These 84 are **not 84 independent business-data writers**. The inventory includes read-only adapters, diagnostic logs, physical locks, recovery replicas, migrations, legacy fallbacks, temporary streams and false-positive lexical matches. A lexical SQL match is not proof that a writer is selected at runtime; a SQL class existing in the ROOT is not proof of SQL authority.

## Contextual groups

### SQL-backed business/configuration authorities already present

The reviewed source contracts include SQL transactions and readback/audit for Admin accounts and MFA, Newsletter subscribers and operations, Blog archive revisions, CMS settings, SEO metadata, HERO campaigns, Creators Vault/token data, and the R16 commercial operational-state domains. The existing Admin technical-settings view also reports 34 scalar settings plus the typed Load Balancer as MySQL-authoritative. These domains must not be re-migrated or receive duplicate tables merely because they appear in the static inventory.

Legacy file implementations remain in several modules for explicit rollback/compatibility. Examples include:
- `AdminOperationalConfig.php`: the legacy settings write path refuses writes when the relevant SQL Settings/CMS authority is active.
- `SeoMetadataOverrides.php`: legacy SEO writes are blocked when SQL is authoritative; its file publisher remains for controlled rollback.
- `EditorialOverrides.php` and `EditorialPublications.php`: route mutations through the Blog SQL runtime when that authority is active, with legacy file handling retained for the file-authority mode.
- `AdminBlogDrafts.php` and `BlogArchiveFiles.php`: legacy archive paths must be retained until their SQL selector and rollback consumers are verified.

The discovery registry files (`BrowseNodeRegistry.php`, `MarketplaceCapabilityRegistry.php`, `PublicComparatorSources.php`) also contain legacy file state. The repository has SQL Discovery/Comparator adapters and prior checkpoints describe an activated Discovery authority. The current live selector still requires read-only verification; do not infer it from adapter presence.

### Confirmed filesystem responsibilities — not business-data authorities

These should not be blindly migrated or deleted:
- Physical lock inodes, advisory-lock coordination, writer-barrier markers and authority marker/sentinel files.
- PHP session storage used for ephemeral authentication sessions.
- `php://temp` streams used to parse or generate Newsletter CSV.
- Immutable binary media/assets and media synchronization.
- Bounded operational/security diagnostic logs with explicit retention.
- Read-only legacy readers, preflight inventories, migration plans and recovery/rollback replicas.

The SQL-first commercial snapshot implementation may retain a subordinate filesystem recovery replica after a confirmed SQL commit. That replica is not a second authority and must not be removed as ordinary cache cleanup.

### Open SQL-authority work — do not mark point 2 complete

The following source evidence shows that important runtime state is still file-authoritative or that the SQL implementation is only a candidate:

1. **API budget counters.** `ApiBudget.php` updates the local Search state file (`creators-budget.json`). `PortalOperationalStateMigration` can validate and shadow-copy the namespaced key `search:creators-budget.json`, but `PortalAuthorityMode::authoritativeKind()` does not include kind `budget`; `PortalSqlOperationalStateRepository` explicitly rejects writes for `budget` and `diagnostics`. The current SQL copy therefore does not establish SQL authority for the budget. The Admin screenshot labels this usage as local.
2. **Runtime diagnostics.** `PortalRuntimeDiagnostics.php` explicitly describes the file as authoritative and SQL as a best-effort shadow. `SqlDiagnosticCounter.php` describes itself as a laboratory candidate with no runtime factory or authority change. Do not treat its table row as active authority.
3. **Endpoint rate limits and circuit breakers.** `RequestRateLimiter.php` and `CircuitBreaker.php` contain file-backed runtime implementations. `SqlRequestProtection.php` explicitly describes candidate storage requiring pre-provisioned/imported scopes; its presence alone does not show that live requests use it.
4. **API response/FX caches.** `FileCache.php` and `EcbFxRateService.php` have file-backed cache paths. `SqlApiCache.php` calls itself a candidate and requires the legacy writers to be fenced and original expiry/stored timestamps imported before SQL authority can be selected. Decide which namespaces are durable application caches and which are disposable derived caches; do not silently change TTL or cache semantics.
5. **Editorial translation quota ledger.** `AdminEditorialTranslation.php` reserves Google/DeepL usage in local JSON ledgers (`.df-admin-translation-usage*.local.json`) protected by a filesystem lock. This is a persistent operational quota record and needs an explicit SQL-vs-local disposition; if promoted, preserve counts and concurrency semantics.
6. **Public price fallback and external-source backoff.** `PublicPagePriceFallback.php` and `PublicComparatorSources.php` maintain bounded local cache/backoff state. Their runtime selection, TTL and authority must be classified separately from the already-existing commercial SQL snapshot authority.
7. **Other R16/non-R16 state.** `PortalRuntimeState.php` is a shadow-only repository for non-authoritative legacy state; R16 SQL authority covers only the explicitly enumerated commercial kinds. Preserve file-only coordination/compatibility state until each kind has its own verified cutover contract.

A separate `ApiBudgetSqlCandidate.php` laboratory file exists, but it is explicitly not registered in the public runtime. Its implementation calls `mutateBudget()` while the current `PortalSqlOperationalStateRepository` exposes no such method and marks `budget`/`diagnostics` read-only. It is therefore not deployable as-is and must not be activated by changing only a factory or marker.

The SQL candidates to review as a coordinated set are `SqlApiCache`, `SqlRequestProtection`, and `SqlDiagnosticCounter`, together with the existing operational-state repository and their schema/readiness gates. The public-page SQL cache remains separately feature-gated and must not be enabled as part of this triage.

## Live evidence and limitations

The supplied 14 December Admin screenshots show:
- Dashboard and API & Cache counters are real read-only snapshots, with 153 catalog attempts at the time shown and the local budget reported as having no ceiling.
- The Configurations page reports MySQL authority for the 34 scalar technical settings and typed Load Balancer.
- These screenshots do not prove the live selector/schema/consumer path for every other persistence domain, nor do they prove that the candidate API-cache, request-protection or diagnostics adapters are active.

A pure read-only metadata query is prepared at `engine/tools/v3718-runtime-persistence-readonly.sql`. It reads only `INFORMATION_SCHEMA` (server/database identity, expected table presence/engine, columns and indexes); it does not read rows, payloads, secrets, tokens or customer data. It has not been run against production.

No live selector or production schema was queried in this triage. No new DDL or production maintenance action was run.

## Next gates for roadmap point 2

1. Read-only inspect the live authority selectors and exact schemas for Blog, Newsletter, CMS, SEO, Discovery/Comparator, R16 commercial state, API cache, rate/circuit protection, budget and diagnostics. Verify same-database assumptions and row/readback integrity; never recreate existing tables.
2. For every remaining persistent state, classify it as one of: MySQL-authoritative application data, disposable derived cache, filesystem coordination/marker, immutable media, ephemeral session/stream, or bounded diagnostic log. Record the decision and retention/rollback contract.
3. For each domain selected for SQL promotion, inventory every writer and reader/call site; design import preserving original counters, timestamps, TTLs and semantics; fence legacy writers before cutover; fail closed on uncertain SQL commit; test concurrent writers, restarts, rollback and recovery in disposable MySQL.
4. Keep optional public-page fallback disabled unless it has its own explicit readiness proof, preflight, complete QA and approval.
5. Close point 2 only after the live selector checks, actual writer coverage, schema integrity and full ROOT QA pass. Do not start Next.js replatform before the previously agreed sequential roadmap gates are closed.

## Release boundary

This triage is documentation only. It does not alter v3.7.18 application files, schema, runtime authorities, cache behavior or production. The v3.7.18 Admin UI candidate remains uninstalled until its cumulative CI, public sitemap comparison, package validation and rollback evidence all pass.
