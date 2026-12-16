# DealFinder continuity checkpoint — v3.7.36

Date: 16 December 2026.

## Production baseline
- v3.7.35 is installed and accepted by the user.
- User-provided PDFs confirm the visible footer version on /categorie/ (3 pages) and /collezioni/ (5 pages).
- Read-only live checks confirm homepage and /collezioni/coupon/ return v3.7.35.
- The sanitized v3.7.35 source archive is stored and SHA-256 verified as a release asset in the private repository \`staffyouandus-creator/dealfinder-production-root-vault\`.
- The original unredacted ROOT is not committed; credentials, keys, local runtime state and cache remain excluded.
- The accessibility skip link .df-skip-main must be retained.

## Completed v3.7.35 production QA
- /categorie/: user PDF reviewed.
- /collezioni/: user PDF reviewed; four groups and 28 links.
- /collezioni/coupon/: live page checked; primary selection currently empty for IT coupon, alternatives separately labelled and live; 11 alternatives at capture time.
- Homepage: live page sections and offer cards present.
- Footer version v3.7.35 confirmed.

## v3.7.36 scope
- Branch: work/v3.7.36-collection-details in staffyouandus-creator/dealfinder-next.
- 28 collection slugs x 7 locale/market pairs = 196 static export variants.
- Preserve public URL, ui_lang/market query params, canonical/hreflang, shared PHP chrome and current CSS geometry.
- Next.js owns static hero/breadcrumb, section wrapper/filter note, localized editorial guidance and fixed bottom-link structure.
- PHP remains authoritative for primary selection, empty state, Amazon CTA, alternative offers, product cards, prices, seller, availability and observed timestamps.
- PHP fallback is automatic if bundle missing, corrupt, stale or fingerprint-mismatched.
- Dynamic slots are captured once and reused on composition failure.
- /collezioni/natale/ 301 redirect remains untouched.
- No SQL/DDL/database/cache/provider/authority changes.

## Requested typography refinement
- Catalog hero titles: font-weight 600 -> 500.
- Header and footer DealFinder wordmark: 700 -> 600.
- Only font-weight values change; no dimensions, spacing, sizes, line-height or layout changes.
- Asset revision and source fingerprint are recalculated.

## Actual PHP model capture already completed locally
- 7 independent locale captures, 28 routes each.
- Combined models: 196.
- Recapture comparison: byte-identical to the existing 196 model set.
- PHP lint: 533 files passed.
- PHP bridge test: 196 route lookups, slot composition, corrupted-bundle fallback and missing-bundle fallback passed.
- Bundle/source fingerprint and SHA-256 match.
- Tokenized DOM comparison between all 196 bundle fragments and PHP reference fragments: 196/196 exact.
- These local checks are not a substitute for the final pinned Next.js CI export; that remains a release gate.

## QA history
- Public synthetic QA branch: qa/v3.7.36-collection-details.
- Synthetic GitHub Actions run SUCCESS: https://github.com/staffyouandus-creator/dealfinder-qa/actions/runs/49771714391.
- This synthetic run is pipeline QA only, not evidence of production PHP/Next parity.

## Next steps
1. Run the private GitHub Actions build against the verified sanitized v3.7.35 asset.
2. Capture all 196 production-derived static shell models in observation-only mode.
3. Run pinned Next.js typecheck/export and exact DOM parity.
4. Run full PHP lint, 196 route bridge tests, missing/corrupt fallback tests and asset revision checks.
5. Generate one cumulative v3.7.36 PATCH-ROOT and matching rollback.
6. Deliver the kit for user installation; no production deployment before explicit confirmation.
