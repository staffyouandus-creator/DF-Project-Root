# R15.2.1 — Operational-state mirror hotfix

## Scope

Incremental correction to the R15.2 patch for the live Creators Budget shadow mirror. It does not introduce DDL, new tables, frontend assets, or a new runtime.

## Files corrected

- `app/services/PortalRuntimeState.php`
  - Builds the Search runtime-state directory from the service's own canonical source location instead of concatenating the legacy `DF_ROOT` value, which may contain a trailing `/..` segment.
- `app/modules/search-engine/services/ApiBudget.php`
  - Mirrors only the canonical production `creators-budget.json` path.
  - Loads the portal bootstrap when Search/Compare entry points have not defined `DF_ROOT`.
  - Keeps the existing file write and exclusive file lock authoritative; SQL remains best-effort shadow only.

## Authority and safety

- The JSON file remains authoritative for all budget decisions.
- The SQL row is a verification copy only.
- SQL failure must not block or alter the file write or API admission decision.
- No SQL schema changes or migration are required.
- No frontend, Admin UI, CSS, JS, assets, URL, or SEO changes are included.

## Live verification evidence

The owner supplied a phpMyAdmin screenshot after the hotfix/test sequence showing both expected keys in `df_cache_operational_state`:

- `portal-runtime-diagnostics.json` / `diagnostics`
- `search:creators-budget.json` / `budget`

Both rows showed valid JSON (`json_valido = 1`) and self-consistent SHA-256 (`integrita = OK`). This confirms the two SQL records are present and internally hash-valid. It is not, by itself, a full same-instant filesystem-to-SQL reconciliation.

## Rollback

Restore the two pre-hotfix PHP files from the user's saved backup. Do not delete the SQL shadow rows as part of rollback; they are non-authoritative.
