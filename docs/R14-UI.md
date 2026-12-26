# R14 — product UI prototype

**Date:** 8 December 2026  
**Status:** browser-tested prototype; not a production release.

## Delivered

- Shared responsive header, navigation, footer and explicit light/dark theme toggle.
- Homepage hero, product discovery, featured offers, thematic collections and brand strip.
- Catalogue with marketplace/category/sort/page-size filters, local search, status/freshness and pagination.
- Product detail route with offer facts, snapshot state, similar products and explicit placeholders for missing history/coupons.
- Dedicated collections, categories, brands and promo-code pages.
- Static export isolated under `/__df_next_r13`, with noindex metadata.
- All changes are tracked as overlays under `ci/overlays`; the original R13/R12 runtime archive remains immutable.

## Data honesty

The R12 fixture contains synthetic product and offer data only. It does not provide production image URLs, a historical price series or verified coupon records. Therefore:
- product visuals are category glyphs, not real product photography;
- the price-history panel explicitly says the historical series is not available yet;
- the coupon pages explicitly show an empty state instead of inventing working codes;
- the UI states that the preview prices are synthetic and not purchasable.

The R12 API remains read-only. No MySQL or marketplace connection has been added.

## Browser QA

GitHub Actions run [#69](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48050413476):
- Next.js 16.5.1 static export and TypeScript strict check passed.
- npm audit passed with zero vulnerabilities.
- PHP syntax and HTTP smoke tests passed.
- **3 Chromium browser tests passed**: navigation, product detail, catalogue filters/sort/pagination/stale snapshot, collections/categories/brands/coupon routes, responsive breakpoints 375/768/1280, light/dark modes and mobile menu/theme toggle.
- No horizontal overflow was detected at tested widths.
- Screenshots and Playwright report: [browser QA artifact](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48050413476/artifacts/16161744389).
- Static preview package: [preview artifact](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48050413476/artifacts/16163132865).

## Still open

1. Replace category glyphs with real product images only after adding a validated `imageUrl` field to the product contract.
2. Add real price-history storage and a historical chart.
3. Extend the contract for coupon code, terms, expiry and verification timestamp.
4. Connect the read-only PHP repository to the authoritative MySQL schema after reviewing the live schema and repository.
5. Add ingestion workers and market-by-market Creators API synchronization.
6. Perform detailed visual comparison against benchmark UX riservato, cross-browser QA and a real AlterVista Apache/MIME/rewrite test.

R14 is a meaningful UI prototype and a browser-tested static export, not a finished fully benchmark-equivalent service and not approved for deployment.
