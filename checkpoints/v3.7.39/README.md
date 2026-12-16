# DealFinder v3.7.39 — checkpoint 2026-12-16
Production v3.7.38 confirmed by user, including Admin. Candidate v3.7.39 delivered, not deployed.
Parent checkpoint: e20b48cde3f417473c8e3dc4819a217faf1730e6.
Static React renderer: 6e7b5da6eda05278c7b97f5f1493bd6c4672dbf5.
Public repository: generic renderer only; real models, source snapshot, PHP integration and complete QA retained in the user release and continuity archives, not published here.

## QA
Offline toolchain run 49808843251, archive SHA256 d21a43aa17d60fbef83fd348a59caa93591113859ed4b53106350347adca84e7. Next 16.5.1, React 19.2.1, Node 22.16.0, TS 5.9.3. Typecheck/build passed, 606 static pages (603 models + 3 technical pages).
141 new exports: home 4, search 1, compare 3, blog 4, hub 105, shared hero 24. 141/141 DOM template parity, 141/141 active bridges, 564 fallback cases, 41/41 entrypoint DOM parity with verified activation, 462/462 prior detail/campaign bridges active, 536 PHP lint. Admin login renderer v3.7.39, 27 components and CSRF. AdminSystem.php SHA256 unchanged: a72c4819522cd585dc939b7842e0d23ee90f79f731ec020d76abe328b6af8ad0.
QA offline fixtures, not production database, real affiliate tags, authenticated login/MFA or new browser screenshots. Phase 4 remains open for remaining dynamic markup audit and production parity. No phase 5 restyling. No changes to routing, SQL, auth, CSS/JS.

## Packages
27 patch files (14 replacements, 13 additions, 0 deletions), 1540 -> 1553 inventory entries. Exact simulated rollback to baseline.
- DealFinder-v3.7.39-PATCH-ROOT.zip: ebc6ae757b9f28156ca72e47801b7552fca733cf8ef4aafa74d8c6b9dd1167a1
- DealFinder-v3.7.39-ROLLBACK-3.7.38.zip: facae67ecea72f71f8727de1f1c2e99a5d5441ffdf09a93e1a6f6a8e79b69bcc
- DealFinder-v3.7.39-KIT-RILASCIO.zip: a3ee79349387689b59d4bb9eb3b1fa876bdc1ea2b901ad80b9bbd9367ca4e817

Do not deploy sanitized root, QA harness or Next source. Preserve existing local configs and Admin hotfix. Next step: production smoke tests and close remaining phase 4 audit before phase 5.
