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
- Full public sitemap HTTP comparison (all 758 synthetic sitemap URLs) and desktop/mobile DOM/visual parity (18 pages).
- Reassembly from the pinned baseline and package hash/ZIP validation.

The exact v3.7.17 baseline digest is `e9f43866dbe692579a1c91c97eeb463f5169e8fc2585d47d0af65798ac88542d`; the v3.7.18 candidate digest is `0d8931760844d6e4c053a19965ee60be38893b4e1d3109a8ca45c5b81220b202`. Candidate inventory: 1,529 files / 522 PHP; 4 replacements + 1 new stylesheet. PHP 8.0 lint passed 522/522.

The first cumulative CI run (49240284506) passed exact assembly, persistence triage, PHP lint, disposable MySQL runtime/lock checks, read-only preflight, Vault roundtrip, authenticated Admin HTTP/MFA tests, and writer-barrier tests. Its new browser step did not start because the Python Playwright package is not installed in the runner; this was a QA harness dependency issue, not an application test failure. The harness was moved to the pinned Node Playwright package already installed by CI (`test-v3718-admin-layout.mjs`).

Corrected cumulative run 49241678178: exact assembly, persistence triage, PHP 8.0 lint, disposable MySQL contracts, Admin HTTP/MFA, writer barrier, and all 26 Admin layout browser assertions passed. The public desktop/mobile parity smoke also passed 18/18. The subsequent complete sitemap report verified 758/758 URLs; the first package attempt then exposed a stale hardcoded count, corrected in the later packaging commit documented below. Do not certify or install v3.7.18 until the full sitemap gate and package/ZIP integrity gates pass.

## Roadmap

This UI-only candidate does **not** close roadmap point 2 (MySQL persistence and writer coverage). Existing MySQL authorities and the Creators Vault must not be re-migrated. Continue point 2 separately with read-only live verification and contextual classification of the remaining writer indicators. Do not start Next.js replatform before points 1–6 are verified closed.

## Release decision

Do not install or describe v3.7.18 as production until every required CI gate succeeds and the cumulative patch, rollback, manifest, and checksums are generated and validated. Production remains v3.7.17 until the owner installs and confirms the patch.


## Correzione del conteggio sitemap e confezionamento — 14 dicembre 2026

Il report completo della run 49241678178 ha rilevato **758 URL sitemap**, non 749: `http_passed=758`, `http_total=758`, `sitemap_entries=758`, `failed=[]`, `server_errors_absent=true`. Tutti i 758 URL hanno risposto correttamente e il confronto baseline/candidata è risultato identico dopo la normalizzazione di versione.

Il primo job package della stessa run è fallito soltanto perché il confezionatore conteneva un vecchio conteggio fisso di 749; non è un fallimento ROOT o applicativo. Il commit `7b94d3c612b7ed0ac8cc2ccef1e3c47fe7bb587c` ha reso il controllo e il valore del manifesto derivati dal conteggio verificato nel report.

La confezione è stata quindi completata con successo dalla workflow `49249926992`, che ha scaricato le prove già superate della run `49241678178`, ricostruito la ROOT candidata byte-identica e generato l'artefatto `DealFinder-v3.7.18-KIT-RILASCIO-REUSED-QA` (artifact ID `16733026576`). La verifica locale del kit ha confermato:
- Manifesto: baseline v3.7.17, candidato v3.7.18, 4 sostituzioni + 1 nuovo CSS, nessun file rimosso.
- QA: PHP 8.0 lint 522/522; sitemap 758/758; browser pubblico 18/18; Admin layout 26/26; Admin HTTP/MFA 114; test runtime, Vault, lock, writer barrier, Newsletter, cache, drain e transizioni superati.
- ZIP patch: 5 file; ZIP rollback: 4 file e rimozione esclusiva del nuovo CSS.
- CRC ZIP integri e checksum SHA-256 interni/esterni verificati.
- Nessun DDL, cambio di autorità o intervento in produzione.

Una seconda esecuzione completa `49247881998` sta ripetendo i gate per ulteriore conferma; il kit è già stato prodotto usando la ROOT e le prove complete della run `49241678178`. La release non è ancora installata: produzione resta v3.7.17 finché il proprietario non carica e conferma la patch.
