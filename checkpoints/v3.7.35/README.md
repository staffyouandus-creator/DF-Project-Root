# DealFinder — checkpoint v3.7.35

Date: 16 December 2026.

## Production
- v3.7.34 installed and confirmed by the user.
- v3.7.34 public /categorie/ static export active.
- Frontend visual baseline retained; user requested softer title/brand weights for the next release.

## v3.7.35 candidate
- Adds real Next.js static export for /collezioni/, seven locale/market variants, four groups and 28 links per market.
- PHP continues to own the public URL, document/SEO, shared chrome, HERO, advice, note and bottom links.
- PHP fallback remains available for missing, corrupt or model-mismatched static bundle.
- Collection detail routes /collezioni/{slug}/ unchanged.
- Typography: header/footer brand 900→700; art hero H1 600→500; category labels 850→700; collection card titles 750→700. Tested at 375, 768, 1280 and 1440 px; main block geometry unchanged.
- No SQL/DB, public URL, routing or SEO template changes.

## QA
- Next.js 16.5.1 build and TypeScript PASS.
- 7/7 real collection model parity.
- 20/20 PHP bridge assertions.
- 542 PHP files linted.
- Chromium typography comparison PASS at four viewports.
- Baseline reconstructed from user-uploaded v3.7.33 ROOT plus v3.7.34 patch; not a fresh live runtime snapshot.

## Release package
- PATCH-ROOT: 5 replacements + 3 additions.
- ROLLBACK: restore 5 replaced files and remove 3 added files.
- Patch SHA-256: b5519c33b1bba5b861b029c96638f1daf824614aaf71d81c2659b0849e2b8d7a
- Rollback SHA-256: e849f4ad1116a415009f7febc07c2409c8f9db4c5f50950f5435b26f8ee9c594
- Full kit SHA-256: 1fd7c52e1272fb43ca5ce4a26d0cc093cc7a095ea5908d6a05f856c5117a7c38
- v3.7.35 is NOT installed. Wait for user to apply patch and confirm.

## Next action
User installs v3.7.35 using README-INSTALLAZIONE.md, then production QA: /collezioni/, a detail page, /categorie/, homepage and footer version. Continue phase 4 only after that confirmation. Do not start the DealSeek restyling early.
