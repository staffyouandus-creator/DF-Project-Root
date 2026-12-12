import type {CatalogSnapshot} from './catalog-snapshot';
import {SNAPSHOT_MAX_AGE_SECONDS} from './home-offers-decoder';

/** The decoder allows age <= MAX_AGE, in integer seconds.
 * Expire the entire validated primary snapshot at the first offer's boundary.
 * Null means a non-ready response, not an offer expiry date. No IO or mutation. */
export function catalogExpiryMs(snapshot:CatalogSnapshot):number|null{
 if(snapshot.status!=='ready')return null;
 if(!snapshot.offers.length)return 0;
 let oldest=Number.MAX_SAFE_INTEGER;
 for(const offer of snapshot.offers){
  const at=offer.retrieved_at;
  if(!Number.isSafeInteger(at)||at<1)return 0;
  oldest=Math.min(oldest,at);
 }
 const ms=(oldest+SNAPSHOT_MAX_AGE_SECONDS+1)*1000;
 return Number.isSafeInteger(ms)?ms:0;
}
export function catalogIsFresh(snapshot:CatalogSnapshot,nowMs:number):boolean{
 const deadline=catalogExpiryMs(snapshot);
 if(deadline===null)return false;
 if(!Number.isSafeInteger(nowMs)||nowMs<1000||nowMs>=deadline)return false;
 return snapshot.offers.every(offer=>offer.retrieved_at<=Math.floor(nowMs/1000));
}
