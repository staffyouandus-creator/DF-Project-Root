# Infrastructure demonstrations
Independent examples of portable autoloading, an illustrative OpenAPI contract and an explicitly enabled local offline response. These are not a deployment or description of any production service. No real data, credentials, authentication, provider integration or generated dependencies are included.

## Portable PHP example
From composer-demo/, use a trusted Composer 2 installation with `COMPOSER_DISABLE_NETWORK=1 composer dump-autoload --no-plugins --no-scripts`, then `php demo.php`. There are no third-party packages. Generate autoload files locally; do not commit vendor/ or a dependency lock. PHP 8.0 or later within PHP 8.

## API documentation
Open openapi-demo/index.html locally. The JSON is a fictional sample record contract, with no executable service or external address.

## Offline response
Serve offline-demo/ on a separate local HTTP port with `python3 -m http.server 8765 --bind 127.0.0.1 --directory offline-demo`. Open the loopback address, press Enable local demo, and after activation open the sample link. The worker serves only the exact sample URL, never fetching or caching anything; other requests are untouched. Disable unregisters only its own worker, then close/reload the tab. Never place the demo on a live site. It refuses non-loopback origins or another worker already covering the directory.

## Checks
From this directory run `python3 tests/test_contracts.py` and `node --test tests/test_worker.mjs`. Real browser registration and local Composer generation are optional manual checks.
