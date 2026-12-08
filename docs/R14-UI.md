# R14 — product UI prototype

> **ARCHIVIATO — non è il frontend approvato di DealFinder.** La direttiva utente dell'8 dicembre 2026 stabilisce che homepage, pagine, layout, design, tipografia, colori, spaziature, asset e interazioni dell'attuale sito devono restare identici. Il design autonomo introdotto da R14 non deve essere riutilizzato come base grafica di produzione. Vedi FRONTEND-PRESERVATION.md e R15-VISUAL-PARITY-PLAN.md.

**Date:** 8 December 2026  
**Status:** historical browser-tested prototype; archived; not a production release and not a visual acceptance baseline.

## Delivered

- Shared responsive header, navigation, footer and explicit light/dark theme toggle.
- Homepage hero, product discovery, featured offers, thematic collections and brand strip.
- Catalogue with marketplace/category/sort/page-size filters, local search, status/freshness and pagination.
- Product detail route with offer facts, snapshot state, similar products and explicit placeholders for missing history/coupons.
- Dedicated collections, categories, brands and promo-code pages.
- Static export isolated under /__df_next_r13, with noindex metadata.
- All changes are tracked as overlays under ci/overlays; the original R13/R12 runtime archive remains immutable.

## Data honesty

The R12 fixture contains synthetic product and offer data only. It does not provide production image URLs, a historical price series or verified coupon records. Therefore:
- product visuals are category glyphs, not real product photography;
- the price-history panel explicitly says the historical series is not available yet;
- the coupon pages explicitly show an empty state instead of inventing working codes;
- the UI states that the preview prices are synthetic and not purchasable.

The R12 API remains read-only. No MySQL or marketplace connection has been added.

## Browser QA

GitHub Actions run #69 completed:
- Next.js 16.5.1 static export and TypeScript strict check passed.
- npm audit passed with zero vulnerabilities.
- PHP syntax and HTTP smoke tests passed.
- 3 Chromium browser tests passed.
- No horizontal overflow was detected at tested widths.
- Historical screenshots and Playwright report remain linked in the original R14 GitHub Actions run.

R14 remains useful as a technical experiment and historical browser-tested static export. It is not a finished DealSeek-equivalent service, not the approved DealFinder design and not approved for deployment.
