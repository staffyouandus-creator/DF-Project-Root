# DealFinder v3.7.36 — Next.js collection detail replatform

## Baseline
- Exact private source baseline: release \`root-v3.7.35-sanitized\`.
- SHA-256: \`e250fd549edbbecbc2ceeb4dc51d9a1e770c462c443b1700f88e1a0cd4fded61\`.
- The source archive is stored as a verified asset in the private repository \`staffyouandus-creator/dealfinder-production-root-vault\`.
- The original unredacted ROOT is not committed; local credentials, keys and runtime state remain excluded.

## Scope
- 28 collection slugs from the production taxonomy.
- 7 locale/market pairs: IT, UK, DE, FR, ES, NL, PL.
- 196 static Next.js export variants.
- \`/collezioni/natale/\` remains the existing 301 redirect and is not changed.

## Rendering ownership
Next.js static fragment:
- current PHP-rendered HERO and breadcrumb;
- collection section wrapper, hidden heading and filter note;
- existing localized editorial advice;
- fixed static structure and two slot markers.

PHP runtime remains authoritative:
- primary products and honest empty state;
- affiliate collection link and CTA;
- live alternatives, product cards, price, seller and availability;
- legal disclosure and conditional bottom CTA;
- full document, URL, query parameters, canonical/hreflang, shared header/footer and SEO.

If the static bundle is missing, corrupt, stale or source-fingerprint mismatched, the existing PHP renderer is used automatically. Dynamic commercial slots are rendered once and reused if composition fails. No SQL, DDL, database, provider, cache or authority changes.

## Typography correction requested by user
- Catalog hero title weight: 600 → 500.
- Header/footer DealFinder wordmark weight: 700 → 600.
- Only font-weight declarations are added; no font size, line-height, letter spacing, dimensions, spacing or layout changes.
- CSS asset revision is recalculated from the exact CSS SHA-256.

## Reproducible build
1. Download and verify the sanitized v3.7.35 source release asset.
2. Apply \`PHP/apply-v3736-patch.py\` and add the PHP bridge.
3. Capture the 28 PHP-rendered static fragments separately for it/en/de/fr/es/nl/pl with observation-only mode.
4. Convert the 196 real PHP reference fragments into an allowlisted React AST.
5. Run pinned Next.js typecheck and static export.
6. Compile the bundle only if every exported route matches its PHP reference DOM tokens exactly.
7. Run PHP lint and the PHP bridge integrity/fallback tests.
8. Produce one cumulative PATCH-ROOT and a matching rollback.

Private per-route models and generated HTML are build-time artifacts and are not committed to this public development repository. The final static bundle contains only the static page shell and no product/offers/prices.

## Release gate
The branch remains development-only until the private production build succeeds and the complete kit is inspected. Do not deploy or install automatically.


## Real-source capture checkpoint — 16 Dec 2026

The sanitized v3.7.35 source snapshot is now available in the active runtime at \`/mnt/data/DealFinder-v3.7.35-SOURCE-SNAPSHOT-SANITIZED.zip\` and extracted baseline at \`/mnt/data/df-v3735-baseline\`. The archive SHA-256 matches the private GitHub release asset.

The actual PHP renderer has been inspected:
- route implementation: \`app/templates/portal-catalog.php\`, collection detail branch;
- commercial source: \`app/services/PortalCollections.php\`;
- the primary products, empty state, Amazon CTA, alternatives and legal copy are dynamic and must stay PHP-owned;
- the HERO, related-section heading/filter note, editorial advice and bottom navigation are static candidate slots.

Real PHP-derived route models have been captured for all 196 routes. Rebuilding the models from the seven locale capture files produces the identical SHA-256:
\`a96cdbcdeec17dfadc9bdf997f46a2bfdbe786734c0442d3c1846c4173395f64\`.
Capture converter reports PASS for 28 slugs x 7 locale/market variants.

The v3.7.35 \`portal-catalog.php\` source passes PHP syntax lint. The capture script also passes PHP syntax lint. A prior full PHP lint inventory contains 533 successful syntax checks.

## Important implementation gate

The route bridge and Next.js renderer exist on this development branch, but the live PHP route has not yet been wired to the bridge, and the final static export/compiler parity pass has not yet been executed. Do not treat the release as complete or installable.

A local \`npm ci\` attempt was stopped because no lockfile was present; \`npm install\` did not complete within the available execution window. Add a deterministic lockfile/build step in CI before declaring Next.js build successful.

Next tasks:
1. add the bridge helper to the exact v3.7.35 source baseline and integrate it into the collection-detail branch of \`portal-catalog.php\`, retaining original PHP fallback and avoiding duplicate calls to commercial selection;
2. verify source fingerprint inputs and static bundle integrity;
3. run Next static export for all 196 captured models and the compiler's exact DOM-token parity checks;
4. run PHP lint, route/SEO/query preservation, corrupt/missing bundle fallback, and source-fingerprint mismatch tests;
5. prepare one cumulative PATCH-ROOT and rollback only after all gates pass.


## Verification update — 16 Dec 2026 (continuation)

- Rebuilt the 196-model set from the seven retained PHP capture JSON files using the committed converter. Result: PASS, byte-identical to models-collection-details.json; SHA-256 a96cdbcdeec17dfadc9bdf997f46a2bfdbe786734c0442d3c1846c4173395f64.
- Independently linted the exact sanitized v3.7.35 baseline: 532 PHP files passed php -l.
- Verified exact source fingerprints required by the patch applier: portal-catalog.php 127c2acfd0b94ab3c641d59847e54e0b5b0a30b67d6929df123dce1a7c4cddc4; release-manifest.php 9de0d9a812d3f1fa1fa20428050178f7a99d5612ac205ed8c3f00d91f2a1e562.
- Fixed the PHP capture bootstrap to load the v3.7.36 bridge before resolving the market/language variant helper, making capture reproducible after applying the integration patch.
- Attempted local npm dependency installation twice (120s and 300s); both timed out before dependencies were installed. No node_modules or lockfile was produced. Static Next build, TypeScript check, compiler parity and final package remain OPEN. Synthetic QA success is not a substitute.
- No production files were changed and no release package has been generated.
