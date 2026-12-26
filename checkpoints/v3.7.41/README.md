# DealFinder v3.7.41 — 2026-12-16
User confirmed v3.7.40 in production. Candidate v3.7.41 local build and DOM QA passed; not installed.
Parent checkpoint dd646cdaa03187e9990b07481082bfdc28797fa7.
## Scope
7 new Next static models: feature-overlay, top-picks-heading, top-picks-cta, top-picks-mini, bottom-product-mini, products-carousel, guide-card. 632 models overall (170 public surfaces + 462 catalog); 635 generated pages including 3 technical pages. PHP retains live catalog, personalization, media, SEO, routing, authentication and fallback on AlterVista. No CSS/JS/API/SQL/auth/routing changes. Natale remains a collection in In evidenza.
## QA
170/170 public model parity and bridge activation, 680 fallback tests, 462/462 prior catalog bridges active, 50/50 route parity and activation, 50/50 direct parity vs v3.7.40 (release version and CSRF normalized), 14/14 synthetic dynamic scenarios across seven marketplaces with and without pre-resolved custom campaigns. Six verified synthetic cards, three HERO-02 and three HERO-04 miniatures, React payload preserved. 536 PHP lint; TypeScript and offline Next build passed. Admin login renderer v3.7.41, 29 components and CSRF. AdminSystem.php SHA256 unchanged a72c4819522cd585dc939b7842e0d23ee90f79f731ec020d76abe328b6af8ad0.
Browser test blocked before page load: Chromium ERR_BLOCKED_BY_ADMINISTRATOR. No screenshot or interaction test claimed passed. No live DB/API, actual Admin personalization writes or MFA tested.
11 replacements, zero additions/deletions; exact simulated rollback against 1553-file inventory.
## SHA256
- DealFinder-v3.7.41-PATCH-ROOT.zip: 5c47eb47ce89cd0e29c942bd1f0fc4850aeeaa20618042f164a092f39a28bb85
- DealFinder-v3.7.41-ROLLBACK-3.7.40.zip: f67149ffd7b4ddb814e8321bdf33cb6b035d046a0af9a2d22952e25ce9dd6169
- DealFinder-v3.7.41-KIT-RILASCIO.zip: 1a35d7a5cec7f3848fef9c46e4c6a5d540e9fd57e798cd0dfde34c653d87f235
Operational models and sources remain in release archives; no public publication of sanitized ROOT. No generic renderer changes. Install PATCH-ROOT only: eight app/data files, portal-components.php and portal-home.php, then release-manifest.php. No SQL.
## Roadmap
Phases 1–3 closed; phase 4 implementation targeted for final validation, not yet closed. Verify browser and actual production compatibility and bridge activation, assess closure against agreed hybrid architecture; no automatic expansion of roadmap. Phase 5 benchmark UX riservato styling only after phase 4 closure; phase 6 final QA. No new continuity kit at this checkpoint; previous DFDevelop40 plus incremental releases retained.
