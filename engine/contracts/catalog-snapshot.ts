import { decodeHomeOffers } from './home-offers-decoder';
import type { HomeOffersMarket, HomeOffersResponse } from './home-offers';
export const CATALOG_SNAPSHOT_API_PATH='/api/v1/catalog/snapshot.php' as const;
export type CatalogKind='category'|'collection';
export type CatalogSnapshot=HomeOffersResponse & {kind:CatalogKind;slug:string;scope:'primary_snapshot'};
export function decodeCatalogSnapshot(raw:unknown,kind:CatalogKind,slug:string,market:HomeOffersMarket,now:number=Math.floor(Date.now()/1000)):{ok:true;value:CatalogSnapshot}|{ok:false;reason:'invalid_contract'|'expired'}{
 const invalid={ok:false,reason:'invalid_contract'} as const;
 if((kind!=='category'&&kind!=='collection')||typeof slug!=='string'||slug.length>100||!/^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(slug)||!raw||typeof raw!=='object'||Array.isArray(raw))return invalid;
 const {kind:k,slug:s,scope,...payload}=raw as Record<string,unknown>;
 if(k!==kind||s!==slug||scope!=='primary_snapshot')return invalid;
 const result=decodeHomeOffers(payload,market,now,true);
 return result.ok?{ok:true,value:{kind,slug,scope,...result.value}}:result;
}
