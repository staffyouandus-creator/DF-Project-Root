# DealFinder v3.7.35 — Next.js collection index

- Extends the v3.7.34 static export with /collezioni/[variant]/.
- Seven real PHP locale/market models, four groups and 28 links per market.
- The PHP bridge keeps /collezioni/ as the public URL and retains the original PHP renderer as a safe fallback.
- The static bundle is build output, not a Node runtime. PHP remains authoritative for SEO, HERO, editorial guidance, note, bottom links, shared chrome and live data.
- The collection detail routes /collezioni/{slug}/ are unchanged.
- Typography refinements are in the portal shared chrome stylesheets; this repository contains only the Next source and compiler.
- Real models and the ROOT archive are private QA inputs and must never be committed.

Private build inputs:
- models-collections.json captured from df_portal_catalog_collection_model() for IT, DE, FR, ES, UK, NL and PL.
- Existing models.json from the category route.

Build:
npm ci
npm run typecheck
npm run build
python tools/compile.py models.json out PRIVATE_ROOT/app/data
python tools/compile-collections.py models-collections.json out PRIVATE_ROOT/app/data

Compiler verifies SHA-256 model identity, allowed href/image paths, marker uniqueness/order, size limits and parsed DOM parity against the PHP reference fragment.
