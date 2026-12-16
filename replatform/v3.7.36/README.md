# DealFinder v3.7.36 — private reproducible build

This private build workspace downloads the exact sanitized v3.7.35 source release asset from this repository, verifies its SHA-256, applies the reviewed v3.7.36 patch, captures the actual PHP-rendered static content for all collection detail routes, builds the Next.js static export and requires exact PHP/Next DOM-token parity.

The workflow does not access production services, credentials, the database, provider APIs or AlterVista. Capture runs with the portal observation-only flag. The dynamic commercial slots remain PHP-owned.

The workflow emits an installable PATCH-ROOT and a rollback only after every gate passes. No deployment occurs automatically.
