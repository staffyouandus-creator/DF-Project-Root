const assert = require('node:assert/strict');
const compiled = process.argv[2];
if (!compiled) throw new Error('Compiled product-detail.js path required');
const { decodeProductDetail, PRODUCT_DETAIL_MAX_AGE_SECONDS } = require(require('node:path').resolve(compiled));
const now = 2_000_000_000;
const image = 'https://m.media-amazon.com/images/I/fixture.jpg';
const offer = {
  offer_id: 'offer-it-001', market: 'IT', seller_id: 'seller-001', seller_name: 'Venditore verificato',
  price_amount: 10, price_currency: 'EUR', price_display: '10,00 €', old_price_amount: 15, old_price_display: '15,00 €',
  discount_percent: 33, discount_display: '-33%', availability: 'in_stock', url: 'https://www.amazon.it/dp/B000000001',
  source: 'creators-api', status: 'verified', observed_at: now - 60, verified_at: now - 30,
};
const detail = () => ({
  schema_version: 1, scope: 'primary_snapshot', market: 'IT', status: 'ready', canonical_id: 'df:product-001', updated_at: now - 30,
  product: {
    canonical_id: 'df:product-001', title: 'Prodotto di prova', brand: 'Marca Demo', image,
    image_alt: 'Immagine prodotto demo', description: 'Descrizione verificata', category: 'Elettronica',
  },
  offers: [{ ...offer }],
  price_history: [
    { observed_at: now - 3600, price_amount: 15, price_currency: 'EUR', source: 'creators-api', quality: 'observed' },
    { observed_at: now - 60, price_amount: 10, price_currency: 'EUR', source: 'creators-api', quality: 'verified' },
  ],
  coupons: [{
    coupon_id: 'coupon-001', code: 'SAVE10', kind: 'percentage', value: 10, currency: null,
    terms: 'Condizioni del coupon', valid_from: now - 1000, valid_until: now + 1000,
    url: 'https://www.amazon.it/dp/B000000001', status: 'verified', verified_at: now - 50,
  }],
  similar_products: [{ canonical_id: 'df:product-002', title: 'Prodotto correlato', image }],
});
let passed = 0;
function check(condition, message) { assert.ok(condition, message); passed++; }
function invalid(mutator, label) { const value = detail(); mutator(value); check(!decodeProductDetail(value, 'IT', now).ok, label); }

check(decodeProductDetail(detail(), 'IT', now).ok, 'valid product detail');
check(decodeProductDetail({ schema_version: 1, scope: 'primary_snapshot', market: 'IT', status: 'not_found', canonical_id: 'df:missing', updated_at: null, product: null, offers: [], price_history: [], coupons: [], similar_products: [] }, 'IT', now).ok, 'not found envelope');
check(decodeProductDetail({ schema_version: 1, scope: 'primary_snapshot', market: 'IT', status: 'unavailable', canonical_id: 'df:offline', updated_at: null, product: null, offers: [], price_history: [], coupons: [], similar_products: [] }, 'IT', now).ok, 'unavailable envelope');
invalid(v => { v.extra = true; }, 'reject unknown response keys');
invalid(v => { v.scope = 'global_catalog'; }, 'reject scope broader than the primary snapshot');
invalid(v => { v.offers[0].discount_display = '20 percent'; }, 'reject invalid display discount text');
invalid(v => { v.offers[0].price_currency = 'GBP'; }, 'reject market/currency mismatch');
invalid(v => { v.offers[0].url = 'https://amazon.it.attacker.example/dp/B000000001'; }, 'reject lookalike marketplace domain');
invalid(v => { v.offers.push({ ...v.offers[0] }); }, 'reject duplicate offer identity');
invalid(v => { v.price_history.reverse(); }, 'reject non-chronological price history');
invalid(v => { v.coupons[0].verified_at = null; }, 'reject verified coupon without verification timestamp');
invalid(v => { v.coupons[0].valid_until = now - 1; }, 'reject expired coupon marked verified');
invalid(v => { v.offers[0].observed_at = now - PRODUCT_DETAIL_MAX_AGE_SECONDS - 1; }, 'reject stale offer marked verified');
invalid(v => { v.product.canonical_id = 'df:other'; }, 'reject canonical identity mismatch');
invalid(v => { v.similar_products.push({ ...v.similar_products[0] }); }, 'reject duplicate related product');
invalid(v => { v.similar_products[0].canonical_id = v.canonical_id; }, 'reject self-referencing related product');
invalid(v => { v.coupons[0].kind = 'percentage'; v.coupons[0].value = 10; v.coupons[0].currency = 'EUR'; }, 'reject percentage coupon with currency amount');
invalid(v => { v.offers[0].status = 'unverified'; }, 'reject unverified offer carrying verified_at');
invalid(v => { v.offers[0].discount_percent = 33; v.offers[0].old_price_amount = null; }, 'reject discount without a reference price');
invalid(v => { v.offers[0].verified_at = v.offers[0].observed_at - 1; }, 'reject verification preceding price observation');
invalid(v => { v.coupons[0].verified_at = v.coupons[0].valid_from - 1; }, 'reject coupon verification preceding its start date');
const stale = detail(); stale.updated_at = now - PRODUCT_DETAIL_MAX_AGE_SECONDS - 1;
const expired = decodeProductDetail(stale, 'IT', now);
check(!expired.ok && expired.reason === 'expired', 'stale product detail is not presented as current');
const malformed = detail(); malformed.status = 'not_found';
check(!decodeProductDetail(malformed, 'IT', now).ok, 'not found cannot contain product payload');
const uk = detail(); uk.market = 'UK'; uk.offers[0].market = 'UK'; uk.offers[0].price_currency = 'GBP'; uk.offers[0].price_display = '£10.00'; uk.offers[0].url = 'https://www.amazon.co.uk/dp/B000000001'; uk.price_history[0].price_currency = 'GBP'; uk.price_history[1].price_currency = 'GBP'; uk.coupons[0].url = 'https://www.amazon.co.uk/dp/B000000001';
check(decodeProductDetail(uk, 'UK', now).ok, 'UK market/currency and canonical marketplace URL');
console.log('PASS ' + passed + ' product-detail contract assertions');
