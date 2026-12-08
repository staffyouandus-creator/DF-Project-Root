# DealFinder R14 — complete checkpoint

> **Historical prototype — archived, not an approved frontend design.** The user directive of 8 December 2026 requires the current DealFinder frontend to remain visually and structurally identical. R14's custom UI must not be used as the new visual baseline. See FRONTEND-PRESERVATION.md and R15-VISUAL-PARITY-PLAN.md.

**Checkpoint date:** 8 December 2026  
**Main commit:** 7ddf6941a56868040633a52045a979da7ac5c20b  
**Status:** merged to main; post-merge CI passed; no production deployment. The merge records a technical prototype, not approval of its visual redesign.

## Verified GitHub Actions run

Main CI run #79 completed successfully, including:
- R13/R12 source reconstruction and SHA-256 verification;
- Next.js static export and TypeScript strict check;
- npm audit;
- PHP lint and HTTP smoke tests;
- 3 Chromium browser tests;
- responsive checks at 375, 768 and 1280 px in light/dark themes;
- isolated preview generation;
- complete checkpoint packaging and upload.

## Complete checkpoint artifact

GitHub Actions artifact: 16163591575

- Artifact name: dealfinder-r14-complete-checkpoint
- Retention: 90 days (until 8 March 2027)
- Inner archive: dealfinder-r14-complete-checkpoint.tar.gz
- Archive size: 3,173,785 bytes
- SHA-256: 5262178e159b4070e412824273c7990f4946a8749d0407405a046f105868958b
- Internal manifest: 179 files, all SHA-256 checks verified after extraction.

## Important limits

This checkpoint is a verified staging snapshot, not a production release:
- all catalogue data is synthetic;
- no live MySQL or marketplace connection;
- no verified coupon feed or historical price series;
- product visuals are placeholders pending a validated image field;
- AlterVista Apache/rewrite/MIME compatibility still requires a separate server-side test;
- the live DealFinder site was not modified.

R14 is retained as a technical experiment and historical checkpoint only. Its design is not the reference for R15.
