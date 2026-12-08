# R15.1 — Read-only homepage offers API patch

## Purpose
Add one versioned, same-origin PHP endpoint that exposes only already verified homepage offers from the existing DealFinder cache. It is the first backend integration slice for the future engine.

## Files and destination paths
Copy the files into the existing ROOT without replacing any existing file:

- api/v1/home/offers.php → ROOT/api/v1/home/offers.php
- app/services/PortalHomeOffersReadModel.php → ROOT/app/services/PortalHomeOffersReadModel.php

No .htaccess, frontend template, CSS, JavaScript, asset, configuration, credential or database file is changed.

## HTTP contract
- URL: /api/v1/home/offers.php?market=IT
- Methods: GET, HEAD
- Supported markets: IT, DE, FR, ES, UK, NL, PL
- Response: JSON schema version 1
- Cache: public 30 seconds, stale-while-revalidate 60 seconds, ETag support
- Same-origin only; no permissive CORS headers

## Safety properties
- Reads only through df_portal_offers_api_enabled() and df_portal_offers_cached().
- Does not call the provider, refresh admission, retry mutation, operational-state mutation, cache write, SQL write or cleanup.
- Uses the current marketplace configuration and existing snapshot reader. If a marketplace is disabled or credentials/affiliate configuration are not eligible, the response is empty and marked disabled.
- Exposes a strict allowlist of public offer fields. Internal selection metadata and provider diagnostics are omitted.
- Revalidates ASIN, marketplace URL, image host, currency, discount and freshness before serialization.
- Does not read authentication, MFA, newsletter or user tables.
- Does not change the existing PHP homepage or Admin UI.

## Installation status
Development patch only. It has not been installed on AlterVista. Do not upload until the owner explicitly approves a staging test and a backup/rollback point is available.

## Smoke test after an approved staging install
Open the endpoint in a browser for each enabled marketplace. Expected outcomes are HTTP 200 with ready, empty or disabled; invalid market returns 400; unsupported method returns 405. A repeat GET with the returned ETag should return 304. Confirm that the public homepage and Admin remain unchanged.
