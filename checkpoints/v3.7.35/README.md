# DealFinder — checkpoint v3.7.35

Date: 16 December 2026.

## Production
- v3.7.34 was installed and accepted by the user.
- v3.7.35 was subsequently installed and is confirmed by the footer on the user-provided production PDFs:
  - /categorie/ — PDF, 3 pages, footer v3.7.35.
  - /collezioni/ — PDF, 5 pages, footer v3.7.35.
- Additional read-only live checks on 16 Dec 2026 confirmed:
  - homepage / returns its sections, live offer cards, collection/category navigation, guide cards and footer v3.7.35;
  - /collezioni/coupon/ returns the collection detail, editorial guidance, dynamic alternatives and footer v3.7.35.
- No production writes or database changes were performed during these checks.
- User requested softer title/brand font weights in the next release; v3.7.35 visual evidence shows a more balanced hierarchy without apparent geometry changes.

## v3.7.35 candidate / deployed scope
- Adds Next.js static export source for /collezioni/, seven locale/market variants, four groups and 28 links per market.
- PHP continues to own the public URL, document/SEO, shared chrome, HERO, advice, note and bottom links.
- PHP fallback remains required for missing, corrupt or model-mismatched static bundle.
- Collection detail routes /collezioni/{slug}/ remain PHP-rendered and are the next focused replatform target.
- No SQL/DB, public URL, routing or SEO template changes.

## Production QA
- /categorie/: user PDF reviewed; content, category grid, editorial content and footer present.
- /collezioni/: user PDF reviewed; four groups, cards, editorial content and footer present.
- /collezioni/coupon/: live read-only fetch succeeded; selected coupon collection correctly states no matching items at capture time, while separately labelling alternative offers. Eleven alternative product cards were present in the fetched HTML.
- Homepage: live read-only fetch succeeded; sections and product cards were present.
- Footer version: v3.7.35 on both supplied PDFs and both live pages checked.
- The accessibility skip link "Vai al contenuto principale" is expected to exist; PDF capture may show it because it is focus/print-visible. Do not remove it.

## QA / provenance limits
- Historical private build report records Next.js 16.5.1 build and TypeScript PASS, 7/7 real collection model parity, 20/20 PHP bridge assertions, 542 PHP files linted and Chromium typography checks at 375/768/1280/1440 px.
- Baseline was reconstructed from the user-uploaded v3.7.33 ROOT plus v3.7.34 patch; it is not a fresh live filesystem snapshot.
- Public QA CI uses synthetic fixtures and is not evidence of live production parity.
- Screenshots/PDFs and footer version alone confirm visible production version and appearance, not independently the internal rendering engine. Preserve the explicit PHP fallback and do not claim more than the QA evidence proves.

## Release package
- Historical v3.7.35 PATCH-ROOT checksum: b5519c33b1bba5b861b029c96638f1daf824614aaf71d81c2659b0849e2b8d7a
- Historical v3.7.35 ROLLBACK checksum: e849f4ad1116a415009f7febc07c2409c8f9db4c5f50950f5435b26f8ee9c594
- Historical full-kit checksum: 1fd7c52e1272fb43ca5ce4a26d0cc093cc7a095ea5908d6a05f856c5117a7c38

## Next focused objective — v3.7.36
Migrate the existing public collection detail routes /collezioni/{slug}/ to a Next.js static fragment while preserving:
- exact public URL and query parameters (ui_lang, market), canonical/hreflang and all SEO metadata;
- PHP-owned live offer selection, alternatives, pricing, availability, timestamps, editorial content and shared site chrome;
- original PHP rendering as automatic fallback if the static fragment is missing, invalid, stale or model-mismatched;
- exact visual/DOM parity; no redesign or CSS geometry changes.

Do not invent coupon offers, price history or product relationships. Empty states and alternative-offer labels must remain honest. No SQL, DDL, database cutover, provider refresh or public deployment without explicit user installation confirmation.
