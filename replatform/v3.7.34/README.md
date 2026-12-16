# Replatform v3.7.34 — Next static category index

This directory is the build-time Next.js renderer for the DealFinder public route `/categorie/`.

- Next.js 16.5.1 / React 19.2.1, using the pinned dependencies from the v3.7.32 source archive.
- Seven locale/market variants are captured from a private v3.7.33 ROOT by the QA capture scripts.
- The generated model file `models.json` is private build input and must not be committed.
- `out/`, `.next/`, `node_modules/` and the private capture models must never be published.
- The only deployable output is the PHP-validated static fragment bundle written under `app/data/next-category-index-v1.*`.
- PHP retains the canonical public URL, full document, SEO, dynamic HERO/advice slots and the automatic legacy fallback. No Node process or public Next route is required on AlterVista.

Build sequence in a private QA copy:
1. Run `DF_QA_PRIVATE_LAB=1 python QA/capture-all.py PRIVATE_QA_ROOT NEXT-SOURCE/models.json`.
2. Run `npm ci`, `npm run typecheck`, `npm run build`.
3. Run `python tools/compile.py models.json out PRIVATE_QA_ROOT/app/data`.
4. Compare the candidate response with the v3.7.33 baseline before packaging.

The build is not a public deployment. The later route migrations remain within the frozen replatform phase and must preserve existing URL, SEO and visual contracts.
