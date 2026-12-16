# DealFinder — checkpoint v3.7.37
Date: 16 December 2026.

## Production
- v3.7.36 plus AdminSystem.php hotfix confirmed working by user.
- v3.7.37 candidate built and delivered; NOT yet confirmed installed.
- v3.7.35 sanitized baseline is the verified private release root-v3.7.35-sanitized in staffyouandus-creator/dealfinder-production-root-vault; reconstruct with exact v3.7.36 patch plus Admin hotfix.
- Admin manifest validator must allow growth beyond 21 components and reject malformed or duplicate labels. Never restore the defective pre-hotfix file. Keep authentication, MFA and CSRF.
- Restoration of temporary Admin diagnostics not independently confirmed; restore original diagnostic module if still installed.

## v3.7.37
- Next.js static export of 36 category detail slugs x 7 locale/market pairs = 252 variants. Existing PHP owns commercial reads, empty state, alternatives, legal copy, full document, URL, SEO, localization, and fallback.
- Rebuilt 196 collection detail exports alongside categories; all collection route entries exactly match prior bundle. Updated shared fingerprint to prevent silent fallback.
- Four replacements: app/templates/portal-catalog.php, app/config/release-manifest.php, app/data/next-collection-details-v1.json, app/data/next-collection-details-v1.sha256.
- Three additions: app/templates/portal-next-category-detail.php, app/data/next-category-details-v1.json, app/data/next-category-details-v1.sha256.
- No CSS, routing, SEO template, database, authentication or provider changes. No deletions.
- Build Next 16.5.1 / React 19.2.1 / Node 22.16.0 / TS 5.9.3 using previously downloaded pinned offline toolchain.
- QA: 252 category and 196 collection DOM parity, 504 full renderer DOM parity with synthetic commercial fixtures, 504 missing-bundle and 36 corrupt-checksum byte-identical fallbacks, model/locale/fingerprint mismatch rejected, 18 Chromium screenshots identical at same CSS, 534 PHP files linted, actual Admin login renderer v3.7.37 with CSRF, rollback inventory exact.
- No live database, deploy or authenticated production Admin test. SEO/routing files unchanged, not a full live SEO audit.

## Exact delivered artifacts
- DealFinder-v3.7.37-PATCH-ROOT.zip: 118752 bytes, SHA256 e6435b5493c7f3c88eb40b51004c91f16cae6926829f2c4de08637b511d35b90
- DealFinder-v3.7.37-ROLLBACK-3.7.36.zip: 55411 bytes, SHA256 67edc4d42ef42c7d0db2b294004f84a9f1648a059f23ea1b8f0932c44e91acd6
- DealFinder-v3.7.37-KIT-RILASCIO.zip: 353732 bytes, SHA256 e817ee2acbc517b7caa4d22a91dfd6b2b7be64fce10f515fcee118de95503d53
- Exact package, source, tests and hashes delivered in conversation, not uploaded as a GitHub binary asset. This branch is a checkpoint, not an independently complete distribution.
- Preserve frozen six-macrophase roadmap. Phase 4 still in progress. Do not start redesign.
- Next: user installs patch on v3.7.36 + hotfix, new files first, manifest last; confirm Admin login/dashboard, category and collection indices/details, home, Search/Compare and second market. Then assess remaining public routes and close replatform. No repeated backend cutovers.

## Production confirmation
User confirmed v3.7.37 installed and all functionality working. Accepted baseline is v3.7.37 including preserved AdminSystem.php hotfix. Next v3.7.38 scope: offers and seasonal Natale static shell, maintain current routing and commercial selection; regenerate shared detail fingerprints. No new roadmap phases.
