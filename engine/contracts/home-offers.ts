export const HOME_OFFERS_SCHEMA_VERSION = 1 as const;
export const HOME_OFFERS_API_PATH = '/api/v1/home/offers.php' as const;

export const HOME_OFFERS_MARKETS = ['IT', 'DE', 'FR', 'ES', 'UK', 'NL', 'PL'] as const;
export type HomeOffersMarket = (typeof HOME_OFFERS_MARKETS)[number];
export type HomeOffersStatus = 'ready' | 'empty' | 'disabled' | 'unavailable';

export interface HomeOffer {
  id: string;
  asin: string;
  title: string;
  image: string;
  image_alt: string;
  url: string;
  query: string;
  store: string;
  store_key: 'amazon';
  verified: true;
  preview: false;
  rank: number;
  retrieved_at: number;
  discount: string;
  discount_pct: number;
  price: string;
  price_amount: number | null;
  price_currency: 'EUR' | 'GBP' | 'PLN';
  old_price: string | null;
  deal_badge: string | null;
  brand: string | null;
  condition: string | null;
  unit_price: string | null;
  saving_display: string | null;
  saving_basis_label: string | null;
  availability_message: string | null;
  availability_type: string | null;
  deal_access_type: string | null;
  offer_type: string | null;
  deal_end_at: number;
  deal_claimed: number | null;
  merchant: string | null;
  review_rating: number | null;
  review_count: number;
  review_link: string;
}

export interface HomeOffersResponse {
  schema_version: typeof HOME_OFFERS_SCHEMA_VERSION;
  market: HomeOffersMarket;
  status: HomeOffersStatus;
  available: boolean;
  count: number;
  updated_at: number | null;
  offers: HomeOffer[];
}

export function isHomeOffersMarket(value: unknown): value is HomeOffersMarket {
  return typeof value === 'string' && (HOME_OFFERS_MARKETS as readonly string[]).includes(value);
}

export function isHomeOffersResponse(value: unknown): value is HomeOffersResponse {
  if (!value || typeof value !== 'object') return false;
  const candidate = value as Partial<HomeOffersResponse>;
  return candidate.schema_version === HOME_OFFERS_SCHEMA_VERSION
    && isHomeOffersMarket(candidate.market)
    && ['ready', 'empty', 'disabled', 'unavailable'].includes(String(candidate.status))
    && typeof candidate.available === 'boolean'
    && Number.isInteger(candidate.count)
    && (candidate.updated_at === null || Number.isInteger(candidate.updated_at))
    && Array.isArray(candidate.offers)
    && candidate.count === candidate.offers.length;
}
