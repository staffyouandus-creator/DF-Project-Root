# DealFinder v3.7.44.5 — candidate (not deployed)

Baseline: v3.7.44.4, reconstructed with SHA-256 verified prior patches. Incremental FTP patch: 14 replacements, 0 additions/deletions, 34-path before/after precheck and exact rollback. Archive SHA-256: `f3b4d76e504f1d1acb3baf5537dcad3d37249c6aaefcaed41f3ffa40ffbd8bad`.

Commercial-only visual refinement: common brand catalog hero, framed left thumbnails, responsive product cards; sticky detail gallery with vertical thumbnails on desktop, internal top-right favorite/share actions, responsive horizontal thumbnails on mobile, CTA hover and four genuine similar products maximum. New internal /dp/ route; old /prodotto/ intentionally not supported per owner decision. No migration, new provider calls or changes to credentials.

Local QA: 551 PHP lint, 632 Next guards, 320 PHP contract assertions, 9 CLI route tests, 5 local PHP HTTP tests, 84 existing + 126 revised offline browser scenarios (overlap), 88 title engine tests, 42 React/Search/Compare browser scenarios. Three scripted PDO suites blocked by missing local PDO; no production DB/API/FTP/Apache tests or acceptance. No private source, fixtures, logs or credentials published.

Phase 5.3 estimate 98%; acceptance and residual operational coupon/report checks pending before phase 5.4.