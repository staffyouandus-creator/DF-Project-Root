# DealFinder v3.7.18 — Admin UI standardization checkpoint

Date: 14 December 2026  
Branch: `work/v3.7.18`  
Production baseline confirmed by owner: `v3.7.17`  
Status: candidate only; not deployed.

## Requested Admin changes

The owner supplied three screenshots and approved one cumulative Admin UI pass:

1. Dashboard: place **Stato operativo e autorizzazioni** and **Versioni applicazioni** side by side on wide screens, retaining responsive tablet/mobile behavior.
2. API & Cache: move **Autorità runtime MySQL** and **Manutenzione filesystem** into the existing upper sticky section navigation, aligned to the right. Preserve both original destinations and authorization gating.
3. Configurazioni: standardize `df-studio-toolbar df75-toolbar` as a floating/sticky navigation bar below the persistent Admin top bar, matching the other Admin workspaces.
4. Standardize the right-side report/maintenance action columns without changing the underlying actions, passwords, MFA, CSRF, permissions, or workflows.

## Exact candidate and allowlist

The candidate was reconstructed from the exact v3.7.17 release ROOT using the pinned baseline and cumulative overlay chain. The v3.7.17 source digest was checked before applying this overlay.

Expected cumulative delta:

- Replacements: `app/config/release-manifest.php`, `app/modules/admin/AdminController.php`, `app/modules/admin/AdminScreen.php`, `admin/assets/ui/admin-compact-v37080.js`.
- New file: `admin/assets/ui/admin-standardization-v3718.css`.
- Four replacements + one new CSS file; no removals.
- Candidate inventory: 1,529 files, including 522 PHP files.
- Stable release manifest and runtime release gate both move to v3.7.18.
- The API & Cache links remain ordinary anchors and retain their original URLs. The JS moves their wrapper into the existing generated nav; without JS, the links remain visible as a fallback.
- The new stylesheet is loaded only in authenticated Admin pages and after the existing compact Admin stylesheet.

## Non-regression and safety boundaries

- No public page templates, public APIs, search/compare services, business logic, or public assets are changed.
- No SQL, DDL, schema, data, Vault, key, authority, token, cache, lock, marker, quota, or writer changes.
- No production preflight, writer pause, or database operation is required for this UI-only release.
- The patch does not change any existing action's authorization, MFA, CSRF, password, or audit requirements.
- Rollback restores the four replaced files and removes only the newly added `admin-standardization-v3718.css`.

## QA plan and evidence

Workflow: `.github/workflows/v3718-admin-ui-qa.yml`.

Required gates:
- Exact v3.7.17 source digest and allowlist verification.
- PHP 8.0 lint across the complete ROOT.
- Existing runtime, lock, Vault, Newsletter, state, retirement, and authenticated Admin regressions in disposable fixtures.
- New synthetic Playwright layout test for dashboard desktop/tablet/mobile, API & Cache nav relocation, right-side action layout, and Configurazioni sticky toolbar.
- Full public sitemap HTTP comparison (749 routes) and desktop/mobile DOM/visual parity (18 pages).
- Reassembly from the pinned baseline and package hash/ZIP validation.

The local synthetic browser test passed 26 assertions before CI. The first cumulative CI run (49240284506) passed exact assembly, persistence triage, PHP 8.0 lint, disposable MySQL runtime/lock checks, read-only preflight, and Vault roundtrip; authenticated Admin/browser/public parity stages were still running at checkpoint creation. A corrected workflow run is queued to ensure the release artifact paths match the v3.7.18 filenames.

## Roadmap

This UI-only candidate does **not** close roadmap point 2 (MySQL persistence and writer coverage). Existing MySQL authorities and the Creators Vault must not be re-migrated. Continue point 2 separately with read-only live verification and contextual classification of the remaining writer indicators. Do not start Next.js replatform before points 1–6 are verified closed.

## Release decision

Do not install or describe v3.7.18 as production until every required CI gate succeeds and the cumulative patch, rollback, manifest, and checksums are generated and validated. Production remains v3.7.17 until the owner installs and confirms the patch.
