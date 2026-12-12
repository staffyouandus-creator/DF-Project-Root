import { type HomeOffersMarket, isHomeOffersMarket } from './home-offers';

export const PRODUCT_DETAIL_SCHEMA_VERSION = 1 as const;
export const PRODUCT_DETAIL_API_PATH = '/api/v1/products/detail.php' as const;
export const PRODUCT_DETAIL_MAX_AGE_SECONDS = 3300;

export type ProductDetailStatus = 'ready' | 'not_found' | 'unavailable';
export type ProductDataSource = 'creators-api' | 'editorial';
export type ProductVerificationStatus = 'verified' | 'unverified' | 'expired';
export type ProductCurrency = 'EUR' | 'GBP' | 'PLN';

export interface CanonicalProduct {
  canonical_id: string;
  title: string;
  brand: string | null;
  image: string | null;
  image_alt: string | null;
  description: string | null;
  category: string | null;
}

export interface ProductOffer {
  offer_id: string;
  market: HomeOffersMarket;
  seller_id: string | null;
  seller_name: string | null;
  price_amount: number;
  price_currency: ProductCurrency;
  price_display: string;
  old_price_amount: number | null;
  old_price_display: string | null;
  discount_percent: number | null;
  discount_display: string | null;
  availability: 'in_stock' | 'out_of_stock' | 'unknown';
  url: string;
  source: ProductDataSource;
  status: ProductVerificationStatus;
  observed_at: number;
  verified_at: number | null;
}

export interface ProductPriceObservation {
  observed_at: number;
  price_amount: number;
  price_currency: ProductCurrency;
  source: ProductDataSource;
  quality: 'observed' | 'verified';
}

export interface ProductCoupon {
  coupon_id: string;
  code: string | null;
  kind: 'percentage' | 'amount' | 'free_shipping' | 'other';
  value: number | null;
  currency: ProductCurrency | null;
  terms: string | null;
  valid_from: number | null;
  valid_until: number | null;
  url: string | null;
  status: ProductVerificationStatus;
  verified_at: number | null;
}

export interface RelatedProduct {
  canonical_id: string;
  title: string;
  image: string | null;
}

export interface ProductDetailResponse {
  schema_version: typeof PRODUCT_DETAIL_SCHEMA_VERSION;
  scope: 'primary_snapshot';
  market: HomeOffersMarket;
  status: ProductDetailStatus;
  canonical_id: string;
  updated_at: number | null;
  product: CanonicalProduct | null;
  offers: ProductOffer[];
  price_history: ProductPriceObservation[];
  coupons: ProductCoupon[];
  similar_products: RelatedProduct[];
}

export type ProductDetailDecode =
  | { ok: true; value: ProductDetailResponse }
  | { ok: false; reason: 'invalid_contract' | 'expired' };

const MARKET: Record<HomeOffersMarket, { domain: string; currency: ProductCurrency }> = {
  IT: { domain: 'amazon.it', currency: 'EUR' },
  DE: { domain: 'amazon.de', currency: 'EUR' },
  FR: { domain: 'amazon.fr', currency: 'EUR' },
  ES: { domain: 'amazon.es', currency: 'EUR' },
  UK: { domain: 'amazon.co.uk', currency: 'GBP' },
  NL: { domain: 'amazon.nl', currency: 'EUR' },
  PL: { domain: 'amazon.pl', currency: 'PLN' },
} as const;

const RESPONSE_KEYS = [
  'schema_version', 'scope', 'market', 'status', 'canonical_id', 'updated_at',
  'product', 'offers', 'price_history', 'coupons', 'similar_products',
];
const PRODUCT_KEYS = ['canonical_id', 'title', 'brand', 'image', 'image_alt', 'description', 'category'];
const OFFER_KEYS = [
  'offer_id', 'market', 'seller_id', 'seller_name', 'price_amount', 'price_currency',
  'price_display', 'old_price_amount', 'old_price_display', 'discount_percent', 'discount_display', 'availability', 'url',
  'source', 'status', 'observed_at', 'verified_at',
];
const HISTORY_KEYS = ['observed_at', 'price_amount', 'price_currency', 'source', 'quality'];
const COUPON_KEYS = [
  'coupon_id', 'code', 'kind', 'value', 'currency', 'terms', 'valid_from',
  'valid_until', 'url', 'status', 'verified_at',
];
const RELATED_KEYS = ['canonical_id', 'title', 'image'];

function record(value: unknown): value is Record<string, unknown> {
  return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function exact(value: Record<string, unknown>, keys: string[]): boolean {
  return Object.keys(value).length === keys.length && keys.every(key => Object.prototype.hasOwnProperty.call(value, key));
}

function integer(value: unknown, min = 1, max = Number.MAX_SAFE_INTEGER): value is number {
  return typeof value === 'number' && Number.isSafeInteger(value) && value >= min && value <= max;
}

function amount(value: unknown, min = 0, max = 10_000_000, strict = false): value is number {
  return typeof value === 'number' && Number.isFinite(value) && (strict ? value > min : value >= min) && value <= max;
}

function text(value: unknown, max: number, nonempty = false): value is string {
  return typeof value === 'string'
    && Array.from(value).length <= max
    && (!nonempty || value.trim().length > 0)
    && !/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/.test(value);
}

function canonicalId(value: unknown): value is string {
  return text(value, 128, true) && /^[A-Za-z0-9][A-Za-z0-9._:-]{1,127}$/.test(value);
}

function https(value: unknown): URL | null {
  if (typeof value !== 'string' || value.length > 4096 || !/^https:\/\//.test(value) || /[\x00-\x20\\]/.test(value)) return null;
  try {
    const url = new URL(value);
    return url.protocol === 'https:' && !url.username && !url.password && (!url.port || url.port === '443') ? url : null;
  } catch {
    return null;
  }
}

function amazonUrl(value: unknown, market: HomeOffersMarket): URL | null {
  const url = https(value);
  return url && (url.hostname === MARKET[market].domain || url.hostname === 'www.' + MARKET[market].domain) ? url : null;
}

function imageUrl(value: unknown): boolean {
  const url = https(value);
  return !!url && (
    ['images-eu.ssl-images-amazon.com', 'images-na.ssl-images-amazon.com'].includes(url.hostname)
    || /^[a-z0-9-]+\.media-amazon\.com$/.test(url.hostname)
  );
}

function nullableText(value: unknown, max: number): boolean {
  return value === null || text(value, max);
}

function timestampOrNull(value: unknown, max = Number.MAX_SAFE_INTEGER): value is number | null {
  return value === null || integer(value, 1, max);
}

function validProduct(value: unknown, canonical: string): value is CanonicalProduct {
  if (!record(value) || !exact(value, PRODUCT_KEYS) || value.canonical_id !== canonical) return false;
  if (!text(value.title, 500, true) || !nullableText(value.brand, 160)) return false;
  if (value.image !== null && !imageUrl(value.image)) return false;
  if (!nullableText(value.image_alt, 500) || !nullableText(value.description, 4000) || !nullableText(value.category, 160)) return false;
  if (value.image === null && value.image_alt !== null) return false;
  return true;
}

function validOffer(value: unknown, market: HomeOffersMarket, now: number): value is ProductOffer {
  if (!record(value) || !exact(value, OFFER_KEYS) || value.market !== market) return false;
  if (!text(value.offer_id, 128, true) || !nullableText(value.seller_id, 160) || !nullableText(value.seller_name, 160)) return false;
  if (!amount(value.price_amount, 0, 10_000_000, true) || value.price_currency !== MARKET[market].currency || !text(value.price_display, 100, true)) return false;
  if (value.old_price_amount !== null && !amount(value.old_price_amount, 0, 10_000_000, true)) return false;
  if (!nullableText(value.old_price_display, 100)) return false;
  if (value.discount_display !== null && (!text(value.discount_display, 8, true) || !/^-[1-9][0-9]?%$/.test(value.discount_display) || value.status !== 'verified')) return false;
  if (value.discount_percent !== null && (!integer(value.discount_percent, 1, 99) || value.old_price_amount === null || value.old_price_amount <= value.price_amount)) return false;
  if (!['in_stock', 'out_of_stock', 'unknown'].includes(String(value.availability))) return false;
  if (!amazonUrl(value.url, market) || !['creators-api', 'editorial'].includes(String(value.source))) return false;
  if (!['verified', 'unverified', 'expired'].includes(String(value.status))) return false;
  const observedAt = value.observed_at;
  const verifiedAt = value.verified_at;
  if (!integer(observedAt, 1, now) || !timestampOrNull(verifiedAt, now)) return false;
  if (value.status === 'verified' && (verifiedAt === null || verifiedAt < observedAt || now - observedAt > PRODUCT_DETAIL_MAX_AGE_SECONDS)) return false;
  if (value.status === 'unverified' && verifiedAt !== null) return false;
  if (value.status === 'expired' && (verifiedAt === null || verifiedAt < observedAt)) return false;
  return true;
}

function validHistory(value: unknown, market: HomeOffersMarket, now: number): value is ProductPriceObservation {
  if (!record(value) || !exact(value, HISTORY_KEYS)) return false;
  return integer(value.observed_at, 1, now)
    && amount(value.price_amount, 0, 10_000_000, true)
    && value.price_currency === MARKET[market].currency
    && ['creators-api', 'editorial'].includes(String(value.source))
    && ['observed', 'verified'].includes(String(value.quality));
}

function validCoupon(value: unknown, market: HomeOffersMarket, now: number): value is ProductCoupon {
  if (!record(value) || !exact(value, COUPON_KEYS)) return false;
  if (!text(value.coupon_id, 128, true) || !nullableText(value.code, 80)) return false;
  if (!['percentage', 'amount', 'free_shipping', 'other'].includes(String(value.kind))) return false;
  if (!nullableText(value.terms, 1000)) return false;
  const validFrom = value.valid_from;
  const validUntil = value.valid_until;
  const verifiedAt = value.verified_at;
  if (!timestampOrNull(validFrom) || !timestampOrNull(validUntil) || !timestampOrNull(verifiedAt, now)) return false;
  if (value.url !== null && !amazonUrl(value.url, market)) return false;
  if (!['verified', 'unverified', 'expired'].includes(String(value.status))) return false;
  if (value.kind === 'percentage' && (!amount(value.value, 0, 100, true) || value.currency !== null)) return false;
  if (value.kind === 'amount' && (!amount(value.value, 0, 10_000_000, true) || value.currency !== MARKET[market].currency)) return false;
  if ((value.kind === 'free_shipping' || value.kind === 'other') && (value.value !== null || value.currency !== null)) return false;
  if (validFrom !== null && validUntil !== null && validFrom > validUntil) return false;
  if (value.status === 'verified') {
    if (verifiedAt === null || (validFrom !== null && (validFrom > now || verifiedAt < validFrom)) || (validUntil !== null && validUntil < now)) return false;
  }
  if (value.status === 'unverified' && verifiedAt !== null) return false;
  if (value.status === 'expired' && (validUntil === null || validUntil >= now)) return false;
  return true;
}

function validRelated(value: unknown, current: string): value is RelatedProduct {
  if (!record(value) || !exact(value, RELATED_KEYS) || !canonicalId(value.canonical_id) || value.canonical_id === current) return false;
  return text(value.title, 500, true) && (value.image === null || imageUrl(value.image));
}

export function decodeProductDetail(
  raw: unknown,
  market: HomeOffersMarket,
  now: number = Math.floor(Date.now() / 1000),
): ProductDetailDecode {
  const invalid = { ok: false, reason: 'invalid_contract' } as const;
  if (!isHomeOffersMarket(market) || !integer(now) || !record(raw) || !exact(raw, RESPONSE_KEYS)) return invalid;
  if (raw.schema_version !== PRODUCT_DETAIL_SCHEMA_VERSION || raw.scope !== 'primary_snapshot' || raw.market !== market || !canonicalId(raw.canonical_id)) return invalid;
  if (!['ready', 'not_found', 'unavailable'].includes(String(raw.status))) return invalid;
  if (!Array.isArray(raw.offers) || !Array.isArray(raw.price_history) || !Array.isArray(raw.coupons) || !Array.isArray(raw.similar_products)) return invalid;
  if (raw.offers.length > 100 || raw.price_history.length > 1000 || raw.coupons.length > 50 || raw.similar_products.length > 24) return invalid;

  if (raw.status !== 'ready') {
    if (raw.updated_at !== null || raw.product !== null || raw.offers.length || raw.price_history.length || raw.coupons.length || raw.similar_products.length) return invalid;
    return { ok: true, value: raw as unknown as ProductDetailResponse };
  }

  if (!integer(raw.updated_at, 1, now) || !validProduct(raw.product, raw.canonical_id)) return invalid;
  const offerIds = new Set<string>();
  for (const offer of raw.offers) {
    if (!validOffer(offer, market, now) || offerIds.has(offer.offer_id)) return invalid;
    offerIds.add(offer.offer_id);
  }
  let previousObservedAt = 0;
  for (const observation of raw.price_history) {
    if (!validHistory(observation, market, now) || observation.observed_at < previousObservedAt) return invalid;
    previousObservedAt = observation.observed_at;
  }
  const couponIds = new Set<string>();
  for (const coupon of raw.coupons) {
    if (!validCoupon(coupon, market, now) || couponIds.has(coupon.coupon_id)) return invalid;
    couponIds.add(coupon.coupon_id);
  }
  const relatedIds = new Set<string>();
  for (const related of raw.similar_products) {
    if (!validRelated(related, raw.canonical_id) || relatedIds.has(related.canonical_id)) return invalid;
    relatedIds.add(related.canonical_id);
  }
  return now - raw.updated_at > PRODUCT_DETAIL_MAX_AGE_SECONDS
    ? { ok: false, reason: 'expired' }
    : { ok: true, value: raw as unknown as ProductDetailResponse };
}
