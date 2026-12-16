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
