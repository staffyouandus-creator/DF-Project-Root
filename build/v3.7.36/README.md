# DealFinder v3.7.36 — Next.js collection detail replatform

## Baseline and scope
- Exact source baseline: private release \`root-v3.7.35-sanitized\`.
- SHA-256: \`e250fd549edbbecbc2ceeb4dc51d9a1e770c462c443b1700f88e1a0cd4fded61\`.
- The build uses the 28 collection slugs sourced directly from \`app/data/portal-taxonomy.php\`, across 7 paired locale/market variants (196 routes).
- \`/collezioni/natale/\` remains the existing 301 redirect and is not changed.

## Rendering ownership
Next.js static fragment:
- current PHP-rendered HERO and breadcrumb;
- collection section wrapper, hidden heading and filter note;
- existing editorial advice;
- fixed static structure and slot markers.

PHP runtime remains authoritative:
- primary products and honest empty state;
- affiliate collection link and CTA;
- live alternatives, product cards, price, seller and availability;
- legal disclosure and conditional bottom CTA;
- full document, URL, canonical/hreflang, shared header/footer and SEO.

If the static bundle is missing, corrupt, stale or source-fingerprint mismatched, the existing PHP renderer is used automatically. No SQL, DDL, database, provider, cache or authority changes.

## Build from exact private baseline
1. Download and verify the sanitized v3.7.35 source release asset.
2. Apply \`PHP/apply-v3736-patch.py\` and add the PHP bridge.
3. Run \`capture-collection-details.php\` separately for it/en/de/fr/es/nl/pl.
4. Convert the 196 real PHP reference fragments to an allowlisted React AST.
5. Run pinned Next.js typecheck and static export.
6. Compile the bundle only if every exported route matches its PHP reference DOM tokens exactly.
7. Run PHP lint and the PHP bridge integrity/fallback tests.
8. Package one cumulative PATCH-ROOT and a matching rollback.

Private per-route models and generated HTML are build-time artifacts and are not committed. The static bundle contains only the existing page shell and no product/offers/prices.

## Release gate
This branch is development-only until the private build completes and a candidate release asset is created. Do not deploy or install automatically.
