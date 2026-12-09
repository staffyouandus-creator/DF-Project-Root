import { HOME_OFFERS_API_PATH, isHomeOffersMarket, type HomeOffersMarket, type HomeOffersResponse } from './home-offers';
import { decodeHomeOffers } from './home-offers-decoder';
import {readJsonSnapshot,type SnapshotRead} from './snapshot-transport';
export type HomeOffersRead = SnapshotRead<HomeOffersResponse>;
export async function readHomeOffers(market:HomeOffersMarket, fetcher:typeof fetch=fetch, timeoutMs=5000, now:()=>number=()=>Math.floor(Date.now()/1000)):Promise<HomeOffersRead>{
 if(!isHomeOffersMarket(market))return {kind:'failure',reason:'invalid_contract'};
 return readJsonSnapshot(`${HOME_OFFERS_API_PATH}?market=${market}`,raw=>decodeHomeOffers(raw,market,now()),fetcher,timeoutMs);
}
