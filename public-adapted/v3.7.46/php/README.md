# PHP presentation examples
Independent, newly authored PHP 8.0+ examples for a synthetic local catalog. No production source, real product data, credentials, personal information, external calls, live application routes, database access, or runtime integrations are included.

- AssetCatalog: validated local asset metadata, aliases, checksums, responsive image and escaped tags.
- Locale: explicit language normalization, seven newly authored label dictionaries and deterministic fallback.
- ContentCatalog: fictional editorial pages, article translations, explicit date filtering and related IDs.
- ListingSource and SampleListings: an invented local-only view fixture, not a commerce/provider API.
- DemoRenderer: escaped document, home/guide/list/comparison and missing-page states.
- Fixtures: small independent assets, version marker, made-up objects and prose. No copied production models.

Run `php tests.php`. Generate an example page locally with `php demo.php it home > demo.html` in this directory; open the file in a browser. Other views: `guide`, `listing`, `comparison`; optional third argument filters sample names. Generated HTML is a local example only, not the live application. The tests verify these helpers, not Account authorization, SQL, provider quota, retention, or real production renderer behavior.
