import { isHomeOffersMarket, type HomeOffersMarket } from './home-offers';
import { decodeProductDetail, PRODUCT_DETAIL_API_PATH, type ProductDetailResponse } from './product-detail';

export type ProductDetailRead =
  | { kind: 'response'; value: ProductDetailResponse }
  | { kind: 'failure'; reason: 'invalid_contract' | 'expired' | 'network' };

export async function readProductDetail(
  asin: string,
  market: HomeOffersMarket,
  fetcher: typeof fetch = fetch,
): Promise<ProductDetailRead> {
  if (!/^[A-Z0-9]{10}$/.test(asin) || !isHomeOffersMarket(market)) {
    return { kind: 'failure', reason: 'invalid_contract' };
  }

  let response: Response;
  try {
    const query = new URLSearchParams({ market, asin });
    response = await fetcher(PRODUCT_DETAIL_API_PATH + '?' + query.toString(), {
      method: 'GET',
      headers: { accept: 'application/json' },
      cache: 'no-store',
      credentials: 'same-origin',
    });
  } catch {
    return { kind: 'failure', reason: 'network' };
  }

  let raw: unknown;
  try {
    raw = await response.json();
  } catch {
    return { kind: 'failure', reason: 'invalid_contract' };
  }

  const decoded = decodeProductDetail(raw, market);
  if (!decoded.ok) return { kind: 'failure', reason: decoded.reason };
  if (!response.ok && decoded.value.status !== 'unavailable') {
    return { kind: 'failure', reason: 'network' };
  }
  return { kind: 'response', value: decoded.value };
}
