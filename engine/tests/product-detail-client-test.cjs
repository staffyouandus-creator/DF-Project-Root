const assert = require('node:assert/strict');
const compiled = process.argv[2];
if (!compiled) throw new Error('Compiled product-detail-client.js path required');
const { readProductDetail } = require(require('node:path').resolve(compiled));
const now = Math.floor(Date.now() / 1000);
const sample = {
  schema_version: 1, scope: 'primary_snapshot', market: 'IT', status: 'ready',
  canonical_id: 'asin:B000000001', updated_at: now - 10,
  product: { canonical_id: 'asin:B000000001', title: 'Synthetic fixture', brand: null, image: 'https://m.media-amazon.com/images/I/fixture.jpg', image_alt: 'Synthetic fixture', description: null, category: null },
  offers: [{ offer_id: 'primary:IT:B000000001', market: 'IT', seller_id: null, seller_name: null, price_amount: 10, price_currency: 'EUR', price_display: '10 EUR', old_price_amount: null, old_price_display: null, discount_percent: null, discount_display: '-20%', availability: 'unknown', url: 'https://www.amazon.it/dp/B000000001', source: 'creators-api', status: 'verified', observed_at: now - 10, verified_at: now - 10 }],
  price_history: [], coupons: [], similar_products: [],
};
let calls = 0;
const fake = async (url, init) => {
  calls++;
  assert.equal(url, '/api/v1/products/detail.php?market=IT&asin=B000000001');
  assert.equal(init.method, 'GET');
  assert.equal(init.cache, 'no-store');
  assert.equal(init.credentials, 'same-origin');
  return { ok: true, json: async () => sample };
};
(async () => {
  const valid = await readProductDetail('B000000001', 'IT', fake);
  assert.equal(valid.kind, 'response');
  assert.equal(valid.value.status, 'ready');
  assert.equal(valid.value.scope, 'primary_snapshot');
  assert.equal(calls, 1);

  const invalid = await readProductDetail('bad', 'IT', fake);
  assert.deepEqual(invalid, { kind: 'failure', reason: 'invalid_contract' });
  assert.equal(calls, 1, 'invalid ASIN must not trigger a request');

  const notFound = { ...sample, status: 'not_found', canonical_id: 'asin:B000000002', updated_at: null, product: null, offers: [] };
  const missing = await readProductDetail('B000000001', 'IT', async () => ({ ok: true, json: async () => notFound }));
  assert.equal(missing.kind, 'response');
  assert.equal(missing.value.status, 'not_found');

  const unavailable = { ...sample, status: 'unavailable', updated_at: null, product: null, offers: [] };
  const disabled = await readProductDetail('B000000001', 'IT', async () => ({ ok: false, json: async () => unavailable }));
  assert.equal(disabled.kind, 'response');
  assert.equal(disabled.value.status, 'unavailable');

  const malformed = await readProductDetail('B000000001', 'IT', async () => ({ ok: true, json: async () => ({ ...sample, scope: 'global_catalog' }) }));
  assert.deepEqual(malformed, { kind: 'failure', reason: 'invalid_contract' });

  const network = await readProductDetail('B000000001', 'IT', async () => { throw new Error('offline'); });
  assert.deepEqual(network, { kind: 'failure', reason: 'network' });
  console.log('PASS 6 product-detail client assertions');
})().catch(error => { console.error(error); process.exitCode = 1; });
