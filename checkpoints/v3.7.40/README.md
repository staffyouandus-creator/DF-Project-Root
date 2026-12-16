# DealFinder v3.7.40 — 2026-12-16
User confirmed v3.7.39 working in production. Candidate v3.7.40 local QA passed, not installed.
Parent checkpoint 9a334bbe4ce6734a717eb690d07d6568adb9563f. Renderer commit 5173f5748b8b129ab7e00b6d64eac469b477e742.
Taxonomy correction: Natale is one collection in In evidenza, not a separate project area. Offerte Lampo and Offerte Top belong to Promozioni. Existing canonical /natale/ and navigation unchanged.
No new continuity archive; use previous DFDevelop40 plus incremental release. Saturation is not exactly measurable here. Warn prudently near the requested threshold rather than at each release.
## QA and scope
Offline Next 16.5.1 build 628 pages (625 models + 3 technical), TypeScript passed. 22 new models: home 5, compare 4, Blog 13 including localized editions. 163/163 public surface bridge activation and DOM template parity, 652 fallback tests. 462/462 previous catalog variants remain active. 50/50 route activation and DOM parity with fallback, and 50/50 direct parity with v3.7.39 after CSRF and release version normalization. 536 PHP lint. Admin login renderer v3.7.40, 28 components and CSRF. AdminSystem.php unchanged SHA256 a72c4819522cd585dc939b7842e0d23ee90f79f731ec020d76abe328b6af8ad0.
18 replacements, 0 additions/deletions, inventory 1553 files, exact simulated rollback. No CSS/JS/API/SQL/auth/routing changes. Fixtures, empty home commercial data, not real provider/db/MFA/browser screenshots. Phase 4 remains open for final dynamic-data/personalization/browser and production verification. No roadmap expansion or phase 5 restyling.
Public repo stores generic renderer and checkpoint only; operational sources and real models are in the downloadable release archive.
## SHA256
- DealFinder-v3.7.40-PATCH-ROOT.zip: 28d14953f447368af61136f1f82e6f606ad8ab33c337d3b68869cf54d32d789d
- DealFinder-v3.7.40-ROLLBACK-3.7.39.zip: 01dea175ffd8946dc3d8f890c0d613449f39e07d85eecdfd2283db277739da8e
- DealFinder-v3.7.40-KIT-RILASCIO.zip: cca1cdc6f0442ee3897a4bafba6a09fd03271c92dce017cc26e20f5909c1f013
Install PATCH-ROOT only; data bundles first, PHP public surface files next, release manifest last. Never install sanitized root. No SQL.
