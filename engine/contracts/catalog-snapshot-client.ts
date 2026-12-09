import {isHomeOffersMarket,type HomeOffersMarket} from './home-offers';
import {CATALOG_SNAPSHOT_API_PATH,decodeCatalogSnapshot,type CatalogKind,type CatalogSnapshot} from './catalog-snapshot';
import {readJsonSnapshot,type SnapshotRead} from './snapshot-transport';
export type CatalogSnapshotRead=SnapshotRead<CatalogSnapshot>;
/** Same-origin GET, only the primary snapshot; no refresh, retry or fallback. */
export async function readCatalogSnapshot(kind:CatalogKind,slug:string,market:HomeOffersMarket,fetcher:typeof fetch=fetch,timeoutMs=5000,now:()=>number=()=>Math.floor(Date.now()/1000)):Promise<CatalogSnapshotRead>{
 if(!isHomeOffersMarket(market)||(kind!=='category'&&kind!=='collection')||typeof slug!=='string'||slug.length>100||!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug))return {kind:'failure',reason:'invalid_contract'};
 return readJsonSnapshot(`${CATALOG_SNAPSHOT_API_PATH}?market=${market}&kind=${kind}&slug=${slug}`,raw=>decodeCatalogSnapshot(raw,kind,slug,market,now()),fetcher,timeoutMs);
}
