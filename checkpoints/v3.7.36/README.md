# DealFinder continuity checkpoint — v3.7.36

Date: 16 December 2026.

## Production baseline
- v3.7.35 is installed and accepted by the user.
- User-provided PDFs confirm the visible footer version on /categorie/ (3 pages) and /collezioni/ (5 pages).
- Read-only live checks confirm homepage and /collezioni/coupon/ return v3.7.35.
- No production writes, database changes, provider refreshes or cache operations were performed.
- The accessibility skip link .df-skip-main must be retained.

## Completed v3.7.35 production QA
- /categorie/: visual/content PDF reviewed.
- /collezioni/: visual/content PDF reviewed; four groups and 28 links.
- /collezioni/coupon/: live page checked; primary selection currently empty for IT coupon, alternatives separately labelled and live; 11 alternatives at capture time.
- Homepage: live page sections and offer cards present.
- Footer version v3.7.35 confirmed.

## v3.7.36 development
- Branch: work/v3.7.36-collection-details in staffyouandus-creator/dealfinder-next.
- Scope: migrate existing /collezioni/{slug}/ detail routes as 196 static variants (28 slugs x 7 market/language variants).
- Preserve public URL, ui_lang/market query params, SEO/canonical/hreflang, shared PHP chrome and current CSS.
- Next.js owns static hero/breadcrumb/editorial/bottom-link shell.
- PHP remains authoritative for primary selection, empty state, Amazon CTA, alternative offers, product cards, prices, seller, availability and observed timestamps.
- One PHP-owned dynamic section marker is injected into the Next static fragment.
- PHP renderer remains automatic fallback for missing/corrupt/mismatched fragment.
- DOM inspection of /collezioni/coupon/ saved in replatform/v3.7.36/QA/DOM-MAP-COUPON.md. Italian and German pages differ in editorial layout; model must be per market/language and slug.
- No SQL/DDL/database/cache/provider/authority changes.

## QA
- Public synthetic QA branch: qa/v3.7.36-collection-details in staffyouandus-creator/dealfinder-qa.
- GitHub Actions run SUCCESS: https://github.com/staffyouandus-creator/dealfinder-qa/actions/runs/49771714391
- TypeScript check and Next.js static export succeeded.
- Compiler passed 196 synthetic Next/PHP DOM-token comparisons (28 slugs x 7 variants).
- Artifact v3736-synthetic-collection-details; synthetic only, not production data.
- This is not yet production parity and not an installable patch.

## Critical missing input
The exact installed v3.7.35 ROOT/PHP source archive is not available in the current conversation or personal Library. The current visible uploads are the category and collection PDFs plus checksum text; those do not contain PHP source.
Do not use the older R13/R14 fixture archive or guess template paths/function names.
Required next input: the exact current v3.7.35 ROOT archive (or a sanitized source archive with all current PHP files).

## Next action
Once the exact v3.7.35 ROOT is attached:
1. capture the real 196 route models and PHP reference fragments with provider refresh disabled;
2. wire portal-next-collection-detail.php into the actual PHP route;
3. run exact DOM parity, PHP lint, SEO/URL preservation, integrity, full ROOT inventory and rollback tests;
4. produce one cumulative installable v3.7.36 PATCH-ROOT and matching rollback.
Do not install or deploy until the user receives the complete kit and confirms installation.
