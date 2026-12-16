# DealFinder continuity checkpoint — v3.7.36

Date: 16 December 2026.

## Production
- v3.7.35 installed and accepted. v3.7.36 candidate released to user, NOT yet installed.
- Private verified baseline: staffyouandus-creator/dealfinder-production-root-vault release root-v3.7.35-sanitized.
- Sanitized source SHA-256 e250fd549edbbecbc2ceeb4dc51d9a1e770c462c443b1700f88e1a0cd4fded61.
- Do not upload unredacted ROOT or private models to public QA.
- Preserve frozen roadmap, URL, SEO, data authority, frontend design and existing accessibility.

## v3.7.36 scope and final QA
- 28 collection slugs x 7 locale/market pairs = 196 actual Next static exports; existing public URL remains /collezioni/{slug}/.
- PHP owns live primary/alternative product selection, prices, availability, affiliate CTAs, legal data, document and SEO. Next owns static hero/breadcrumb, wrapper/filter note and editorial guidance. Original PHP remains automatic fallback. Natale unchanged.
- Private CI run 49808586868 failed before usable build/logs. Resolved offline by obtaining pinned toolchain from public QA run 49808843251; six split artifacts reassembled with SHA-256 d21a43aa17d60fbef83fd348a59caa93591113859ed4b53106350347adca84e7. No private source or models were published.
- Actual local build with Node 22.16.0, Next 16.5.1, React 19.2.1, TypeScript 5.9.3 PASS. Actual PHP captures reproducible: a96cdbcdeec17dfadc9bdf997f46a2bfdbe786734c0442d3c1846c4173395f64.
- 196/196 static DOM token parity; 196 bridge lookups/slot compositions, missing/corrupt/fingerprint-mismatch fallback PASS.
- 392 full renderer DOM comparisons and 392 byte-identical fallback comparisons, using isolated synthetic commercial fixture data and affiliate tags, with single selection call checked. No live database.
- 18 pixel-identical Chromium fixture screenshots with same CSS (IT/DE/PL, empty/populated, 375/768/1280). Intentional font-weight refinement: effective H1 500 stays 500, header/footer brand 700 to 600.
- 533 PHP files linted. Four replacement preimages verified against original v3.7.35 ZIP, three additions absent in original, zero deletions. Rollback exact inventory verified.
- No SQL, DB connection, production deploy, provider refresh or full live SEO test.

## Delivered artifacts
- DealFinder-v3.7.36-PATCH-ROOT.zip: 60799 bytes; SHA256 46db8b5d43d66ff670ee8dea78aa840e57c9e2a6c32c5c35901448d2d23e165a
- DealFinder-v3.7.36-ROLLBACK-3.7.35.zip: 11674 bytes; SHA256 5784b0eddca59fab0ada8404eb7647811edd86ac1a97a303e40473e089fa5798
- DealFinder-v3.7.36-KIT-RILASCIO.zip: 101289 bytes; SHA256 f9b98e6b1108e063fb9dd2530779f14dd0331d822922174a3c6bf68deef37f87
- The exact packaged integration, compiler and lockfile are in delivered kit; branch development scripts are not asserted to be byte-identical to packaged files.
- Bundle SHA256 d26825d4bf4da8a971b24b28aa1041afe9d31899d43401e6bd0b99cc08a03bbb; source fingerprint 6861df4f663f11cda88c99f4ac65f4827c5da10ca45fe5b48f483c958b85a6e6.
- Patch paths: app/templates/portal-catalog.php, app/templates/portal-next-collection-detail.php, app/config/release-manifest.php, app/config/css-assets.php, assets/css/portal-hero-compact.css, app/data/next-collection-details-v1.json, app/data/next-collection-details-v1.sha256.
- Binary release kit delivered in conversation, not uploaded as GitHub release asset.

## Next action
User installs only PATCH-ROOT over v3.7.35, new files first, manifest last; inspect footer, collection index and detail pages, categories, homepage, another market, Search/Compare. Production acceptance pending. After acceptance, continue phase 4 remaining public routes, no premature DealSeek redesign. Rebuild collection detail bundle/fingerprint when any fingerprint input changes, otherwise PHP fallback activates. Keep exact patch/rollback/checksums and baseline snapshot in continuity kit. Do not request baseline again if recoverable.

## Production confirmation — 16 Dec 2026
User confirmed the v3.7.36 frontend and Admin work correctly after the AdminSystem.php hotfix. Root cause: fixed exact component-count validator rejected the expanded release manifest. Preserve the corrected validator, authentication, MFA and CSRF. Temporary diagnostic restoration is recommended if still present; not independently confirmed. v3.7.36 + Admin hotfix is the accepted production baseline. Do not roll back the Admin hotfix.
