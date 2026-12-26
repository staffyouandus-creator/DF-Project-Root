# DealFinder continuity checkpoint — v3.7.38
Date: 16 December 2026.

## Production
- User confirmed v3.7.37 installed and all functionality working. v3.7.38 delivered, not yet installed/accepted.
- AdminSystem.php hotfix from v3.7.36 is mandatory and unchanged. Preserve CSRF, MFA and authentication. Restoration of temporary Admin diagnostic module is not independently confirmed.
- Verified private baseline source snapshot: staffyouandus-creator/DF-Project-Draft release root-v3.7.35-sanitized (SHA256 e250fd549edbbecbc2ceeb4dc51d9a1e770c462c443b1700f88e1a0cd4fded61). Reconstruct with v3.7.36 patch, Admin hotfix, v3.7.37 patch, then v3.7.38 only as candidate until user confirms.
- Never deploy the sanitized ROOT. No credentials or runtime state to public QA.

## v3.7.38 scope
- New real static Next shell for /offerte/ and /natale/ (14 variants, 7 market/language pairs). PHP remains authoritative for live commercial rendering, 50-offer cap, alternatives, affiliate destinations, availability, pricing, document/SEO and conditional seasonal CTA.
- Next renders HERO and editorial advice for both routes, static navigation for offers. Existing redirect /collezioni/natale/ unchanged. No CSS, routing, SQL, database, authentication, provider, or authority changes.
- Rebuilt 252 category and 196 collection static route records: all 448 records equal previous version, only source fingerprints realigned. Verified all bridges active in local real-source QA.
- Nine file delta: six replacements (app/config/release-manifest.php, app/templates/portal-catalog.php, app/data/next-category-details-v1.json and .sha256, app/data/next-collection-details-v1.json and .sha256); three additions (app/templates/portal-next-offers-seasonal.php, app/data/next-offers-seasonal-v1.json and .sha256).
- Fix: asset version included in input key only when legacy renderer uses fallback asset version, not for assets with explicit metadata.

## QA
- Node 22.16.0 / Next 16.5.1 / React 19.2.1 / TypeScript 5.9.3, pinned offline toolchain previously generated in public QA run 49808843251. Final build PASS.
- 14/14 exact static token DOM parity, 252/252 category and 196/196 collection bridge activation. 42/42 full renderer DOM parity using synthetic commercial fixtures; 42 missing, 14 corrupt SHA and 14 stale fingerprint fallback byte-identical. Model/locale mismatch rejected. One commercial boundary invocation per render, 55 inputs capped at 50 offers. No-tag scenario covered.
- 18 pixel-identical Chromium comparisons, link and first keyboard focus parity. IT/DE/PL, 375/768/1280 px, empty/populated. Offline page fixtures, CSS/hero assets embedded, synthetic product images placeholders; HTTP localhost blocked, no live page/network/performance claim. Corrected QA srcSet case handling.
- 535 PHP files syntax lint. Actual Admin login renderer v3.7.38 with 26 components and CSRF. No live DB or authenticated Admin test. SEO/routing files unchanged, not a live SEO audit.
- Exact preimages verified against original v3.7.35 + v3.7.36 + hotfix + v3.7.37 ZIPs. Patch/rollback inventory verified.

## Exact delivered artifacts
- DealFinder-v3.7.38-PATCH-ROOT.zip, 124013 bytes, SHA256 3dbfadb75784cdb2bd117e6b5e1f62d8977d1455880ceb0b1735d0dc0bede802
- DealFinder-v3.7.38-ROLLBACK-3.7.37.zip, 117350 bytes, SHA256 b38b8de14fba3975e27dbd95b1abf9fdf03e56d05d365271051064ab16b6efe8
- DealFinder-v3.7.38-KIT-RILASCIO.zip, 432773 bytes, SHA256 a36b9d136b3f177e8b38f67341c703f6c7d831749182ad34e1c10a5ab773a371
- Actual source, model data and QA are in delivered kit. This GitHub branch contains the continuity checkpoint, not an uploaded binary distribution.

## Roadmap and next action
- User installs v3.7.38 differential patch on v3.7.37, additions first, release manifest last, confirms Admin, offers, seasonal, redirect, categories/collections, home, Search/Compare and second market. Do not deploy automatically.
- Phase 4 remains in progress. Inventory remaining homepage and public tools (Search, Compare, Blog, Hub) and their existing React/Next integration. No premature redesign; bundle meaningful remaining compatible work, verify parity, do not claim a partial static shell is complete Next replatform. Decide based on actual AlterVista compatibility and preserved functionality; retain PHP for dynamic backend.
- Frozen roadmap: 1–3 closed, 4 replatform, 5 frontend originale, ispirato a benchmark UX redesign, 6 final validation. No new phases. No repeat backend migrations.
