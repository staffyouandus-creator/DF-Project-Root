# DealFinder — v3.7.18 persistence triage: 14 unassigned static indicators

Date: 14 December 2026  
Source: exact v3.7.18 candidate ROOT, artifact from cumulative QA run 49240284506.  
Scope: static source triage only; no live configuration, private payload, database content, token, cache, lock, or marker was read.

## Inventory facts

- ROOT: 1,529 files; 522 PHP files in total.
- Eligible first-party PHP sources scanned: 402.
- Sources containing at least one lexical write/lock/SQL indicator: 84.
- Sources without an assigned persistence domain in the static report: 14.
- Missing required sources: 0.
- Sources skipped by size: 0.
- Non-UTF-8 sources: 0.
- Indicator line counts: 143 file-mutation, 63 file-open, 91 lock, 125 SQL-transaction, 147 SQL-mutation matches.

The scanner explicitly reports `release_certified=false`, `database_authority_verified=false`, and `writer_coverage_verified=false`. Lexical matches include comments, diagnostic locks, read-only adapters, migrations, fallbacks and recovery replicas. They do not mean 84 independent file-based business-data stores or 147 executed SQL writers.

## Contextual classification of the 14 files

| Source | Contextual role | Classification / disposition |
|---|---|---|
| `app/modules/admin/AdminBlogDrafts.php` | Uses `DF_BlogArchiveRuntime` when the Blog SQL runtime is active; `drafts.json` remains the legacy branch. | SQL-authoritative in the active Blog mode; preserve file fallback for compatibility/recovery. Verify the live selector read-only; do not delete the legacy path. |
| `app/modules/admin/AdminNewsletterSupport.php` | CSV processing uses `php://temp`. | Transient in-memory stream, not a persistent subscriber archive. Subscriber data/audit remain in the existing Newsletter SQL tables. |
| `app/modules/admin/AdminSecurity.php` | PHP session save path under the private runtime sessions directory. | Ephemeral authentication/session state, not business configuration. Preserve the session directory and its security/retention semantics; do not migrate blindly. |
| `app/modules/admin/AdminSettingsProvision.php` | Explicit, protected, one-time schema provisioning path with DDL. | Provisioning/migration control, not an ordinary runtime writer. Existing technical settings are already SQL-authoritative; do not invoke provisioning or create duplicate tables. |
| `app/services/PortalAuthorityMode.php` | Reads and validates the private R16 authority marker and sentinel. | Read-only control-plane selector. Preserve marker semantics and fail-closed behavior; it is not an application-data store. |
| `app/services/PortalBusinessLockOwner.php` | Opens and holds stable physical lock inodes with `flock`; writes the logical stamp only on the same held inode. The scanner's SQL-mutation hit is a lexical false positive from the comment mentioning truncation; the implementation has no SQL mutation. | Filesystem coordination/lock state, not business data. Preserve inode identity and lock consumers; never replace or delete lock files as cache cleanup. |
| `app/services/PortalFileCacheRepository.php` | Read-only adapter for migration dry runs. | Legacy reader only; no filesystem mutation. Preserve while migration/reconciliation tooling references it. |
| `app/services/PortalMysqlLockProbe.php` | Uses isolated random `GET_LOCK` / `RELEASE_LOCK` names to test connection and contention behavior. | Diagnostic-only advisory locks; no application-data persistence. Keep isolated from live writer lock names. |
| `app/services/PortalSnapshotReader.php` | Reads SQL first for recognized keys when authority is not file/mirror; otherwise reads legacy JSON. | Read-only snapshot adapter with explicit legacy compatibility. Not a writer; preserve SQL-first and fail-closed authority behavior. |
| `app/services/PortalSqlFileReplica.php` | Publishes a filesystem recovery replica only after a confirmed SQL commit while the canonical SQL lock is held; supports narrowly authorized marker deletion. | Intentional subordinate rollback/recovery replica. Preserve until every recovery/rollback consumer is independently retired and tested; never treat it as a second authority. |
| `app/services/PublicPageCacheDrain.php` | Inspects the canonical public-page cache directory and blocks when entries may still be fresh or unsafe. | Read-only preflight/drain inventory; no deletion or mutation. |
| `app/services/SqlPublicComparator.php` | SQL-backed comparator cache/events. | Existing Discovery/Public Comparator SQL authority. This is a genuine SQL adapter, not an unknown filesystem store; preserve its current table and selector. |
| `app/services/SqlPublicPageCache.php` | Candidate SQL cache adapter over the existing Discovery cache table; the optional fallback path selects it only when explicitly enabled and the separate readiness record is valid. | Candidate/feature-gated writer, not evidence of an activated production cutover. The live fallback flag/readiness are not verified here. Do not enable the optional fallback, create readiness, or migrate data as part of this triage. |
| `engine/src/Database/SqlRequestProtection.php` | Candidate SQL storage for rate-limit buckets and circuit-breaker state. Its source explicitly requires pre-provisioned/imported scopes; the associated DDL is marked `NOT-FOR-DEPLOY`. | Candidate only, not proof of a runtime factory or active SQL authority. Keep legacy file writers authoritative until an explicit fence, import/readiness proof, runtime integration and full QA are completed. Do not execute candidate DDL. |

## Result

All 14 static “without domain” indicators now have a contextual code-level classification. No new business-data filesystem authority was identified in this subset. This closes the *classification of these 14 indicators only*; it does not prove that all runtime writer call paths have been covered.

## Remaining point-2 gates

1. Read-only verification of the live Blog authority selector and Newsletter connection/schema (including same-database checks); do not recreate existing tables.
2. Review the 84 indicator-bearing files in context, including dynamic dispatch/call sites, not just this unassigned subset.
3. Verify that every active SQL-backed writer selects its intended repository and fails closed when unavailable.
4. Distinguish the PHP session directory, physical locks, marker files, recovery replicas, legacy fallback and transient CSV streams from application data; preserve all until consumers and retention are proven.
5. Review the optional public-page fallback and `SqlPublicPageCache` separately. Keep it disabled unless a distinct preflight, readiness proof, QA and explicit release approval are completed.
6. Verify live SQL schema/authority read-only, then test actual writers under the admission fence in an isolated controlled environment.
7. Complete full ROOT QA before closing point 2.

No DDL, production change, writer pause, authority change, purge, cache deletion, lock deletion, or file cleanup was performed by this triage. The Creators Vault and previously promoted MySQL domains are not to be re-migrated.
