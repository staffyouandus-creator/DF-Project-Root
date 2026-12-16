# DealFinder v3.7.36 — collection detail replatform

## Scope
Migrate the 28 existing public collection detail routes across the seven supported market/language variants (196 static Next.js variants), preserving the current public URLs and query parameters.

The Next.js fragment owns only the static page shell:
- existing hero and breadcrumb;
- editorial guide and topic blocks;
- final navigation links.

The PHP runtime continues to own and render, at request time:
- the complete primary selection section, including honest empty state and Amazon CTA;
- alternative-offer section and product cards;
- price, discount, seller, availability and observed timestamps;
- document head, canonical/hreflang, shared header/footer and SEO;
- fallback rendering if a static fragment is missing or fails integrity/model validation.

This keeps live commercial data out of static builds and prevents stale product cards.

## DOM reference
See QA/DOM-MAP-COUPON.md for the live production DOM inspection of /collezioni/coupon/ on 16 Dec 2026. Preserve the existing classes, order, ARIA and CSS. Do not remove the accessibility skip link.

## Static route
The internal Next route is /collezioni/[variant]/[slug]/. It is an export-only path; PHP keeps the public /collezioni/{slug}/ URL and ui_lang/market query parameters. The private model input contains 196 entries and is not committed.

Each model entry includes:
- variant and slug;
- a sanitized, allowlisted React AST for the static PHP reference fragment;
- a PHP reference HTML fragment with exactly one dynamic related-section marker;
- SHA-256 identity for the AST.

The compiler compares the actual Next static export with the PHP reference DOM tokens before producing the bundle.

## Build inputs and command
Private ROOT must be the exact installed v3.7.35 baseline, not a stale R13/R14 archive. Generate models-collection-details.json from the current PHP renderer with provider refresh disabled and no DB writes. Then:

npm ci
npm run typecheck
npm run build
python tools/compile-collection-details.py models-collection-details.json out PRIVATE_ROOT/app/data

The compiler requires exactly 196 routes, 28 slugs x 7 variants, and exact parsed DOM parity.

## Safety and release gate
- No SQL, DDL, database migration, cache deletion, provider refresh, or authority change.
- No synthetic product, coupon, history or price data in the production bundle.
- Existing PHP rendering is the automatic fallback.
- This branch is development-only. It is NOT an installable PATCH-ROOT until the exact v3.7.35 ROOT is available, the actual PHP route is wired to the bridge, the real 196-model capture is generated, and full ROOT/rollback checks pass.
- Do not install or deploy this branch.


## Synthetic QA status (16 Dec 2026)
- Public QA branch: staffyouandus-creator/dealfinder-qa, qa/v3.7.36-collection-details.
- GitHub Actions run: https://github.com/staffyouandus-creator/dealfinder-qa/actions/runs/49771714391
- Result: SUCCESS. TypeScript check, Next.js static export, 196 route output count and DOM-token comparison all passed.
- Artifact: v3736-synthetic-collection-details (synthetic only).
- This proves the generic route/compiler pipeline against synthetic references only. It does not prove production parity or PHP integration.

## Remaining production gate
The exact installed v3.7.35 ROOT/PHP source is required to:
1. capture all 196 real static models and independent PHP reference fragments;
2. wire the helper into the actual /collezioni/{slug}/ renderer without guessing template paths or function names;
3. run full source inventory, PHP lint, route/SEO/DOM parity and rollback checks.

No production patch has been assembled or deployed. Do not install this branch.
