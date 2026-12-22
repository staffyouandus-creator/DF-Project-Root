import json
from pathlib import Path
root = Path(__file__).resolve().parents[1]
composer = json.loads((root / 'composer-demo/composer.json').read_text())
assert composer['require'] == {'php': '^8.0'}
assert composer['autoload']['psr-4'] == {'Example\\Offline\\': 'src/'}
assert composer['config']['allow-plugins'] is False
assert composer['repositories'] == [{'packagist.org': False}]
assert not (root / 'composer-demo/vendor').exists()
api = json.loads((root / 'openapi-demo/openapi.json').read_text())
assert api['openapi'] == '3.1.0'
assert set(api['paths']) == {'/sample/{id}'}
assert 'servers' not in api and 'security' not in api
assert set(api['components']) == {'schemas'}
assert api['paths']['/sample/{id}']['get']['responses']['200']['content']['application/json']['example'] == {'id': 'sample-1', 'label': 'Example record'}
page = (root / 'openapi-demo/index.html').read_text()
assert '<script' not in page and 'https://' not in page
worker = (root / 'offline-demo/worker.js').read_text()
for forbidden in ['fetch(', 'caches.', 'push', 'sync', 'importScripts', 'clients.claim', 'skipWaiting']:
    assert forbidden not in worker
print('PASS standalone contracts; no network')
