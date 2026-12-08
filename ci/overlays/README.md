# R14 frontend overlays

These files override the corresponding files from the immutable R13 runtime archive during CI extraction. They are the editable source of truth for the R14 UI work.

The workflow applies this directory to `.ci/source/DEV-ONLY/NEXT-R13/` before build. The original R13/R12 archive remains unchanged for provenance and rollback.

Current scope:
- shared header, footer and light/dark theme control;
- homepage hero, discovery collections, featured demo offers and promo-code introduction;
- catalogue presentation with filters, search, sorting and pagination;
- product detail shell, collections, categories, brands and promo-code routes;
- responsive design tokens and components.

All content is explicitly synthetic. The current R12 fixture does not yet provide real product images, verified coupon records or historical price series; the UI labels these gaps instead of inventing data.
