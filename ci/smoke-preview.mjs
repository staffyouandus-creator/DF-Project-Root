import assert from 'node:assert/strict';

const base = 'http://127.0.0.1:8765';

const home = await fetch(base + '/__df_next_r13/');
assert.equal(home.status, 200, 'Next static homepage must be served');
const html = await home.text();
assert.match(html, /noindex/i, 'lab preview must remain noindex');
assert.match(html, /__df_next_r13\/_next\/static\//, 'Next assets must use the isolated basePath');

const cssPath = html.match(/href="([^"]+\.css(?:\?[^"]*)?)"/)?.[1];
assert.ok(cssPath, 'exported page must reference a CSS asset');
const css = await fetch(new URL(cssPath.replaceAll('&amp;', '&'), base));
assert.equal(css.status, 200, 'exported CSS asset must be served');

const catalogPage = await fetch(base + '/__df_next_r13/catalogo/');
assert.equal(catalogPage.status, 200, 'catalog route must be statically exported');
const catalogHtml = await catalogPage.text();
assert.match(catalogHtml, /Catalogo|catalogo/i);
assert.doesNotMatch(catalogHtml, /Cuffie wireless demo|39,99 €/i, 'fixture product data must be fetched at runtime, not baked into static HTML');

for (const route of ['collezioni', 'categorie', 'brand', 'codici-promo', 'prodotto']) {
  const response = await fetch(base + `/__df_next_r13/${route}/`);
  assert.equal(response.status, 200, `${route} route must be statically exported`);
  assert.match(await response.text(), /noindex/i);
}

const apiUrl = base + '/api/catalog.php?market=IT&category=all&sort=featured&page=1&page_size=2';
const apiResponse = await fetch(apiUrl);
assert.equal(apiResponse.status, 200, 'synthetic PHP catalog API must respond');
assert.match(apiResponse.headers.get('content-type') ?? '', /application\/json/i);
const payload = await apiResponse.json();
assert.equal(payload.contractVersion, '1.0.0');
assert.equal(payload.origin, 'synthetic_fixture');
assert.equal(payload.snapshot.status, 'fresh');
assert.ok(Array.isArray(payload.items));
assert.ok(payload.items.length <= 2);
assert.equal(typeof payload.items[0]?.product?.canonicalId, 'string');

const invalid = await fetch(base + '/api/catalog.php?market=XX');
assert.equal(invalid.status, 400, 'invalid marketplace must be rejected');

const post = await fetch(base + '/api/catalog.php', { method: 'POST' });
assert.equal(post.status, 405, 'read-only fixture API must reject POST');
assert.equal(post.headers.get('allow'), 'GET');

console.log('R13 static routes, CSS asset and R12 PHP API smoke tests passed.');
