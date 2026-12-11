import type {HomeOffer} from './home-offers';
import type {CatalogSnapshot} from './catalog-snapshot';

export const CATALOG_SORTS=['recommended','price_asc','price_desc','discount_desc','rating_desc'] as const;
export type CatalogSort=(typeof CATALOG_SORTS)[number];
export type CatalogViewOptions={query:string;brand:string;sort:CatalogSort;discountOnly:boolean;visible:number};
export const CATALOG_PAGE_SIZE=12;
export const DEFAULT_CATALOG_VIEW:Readonly<CatalogViewOptions>=Object.freeze({query:'',brand:'',sort:'recommended',discountOnly:false,visible:CATALOG_PAGE_SIZE});
export function isCatalogSort(value:unknown):value is CatalogSort{return typeof value==='string'&&(CATALOG_SORTS as readonly string[]).includes(value);}
function fold(text:string):string{return text.normalize('NFKD').replace(/\p{M}/gu,'').toLowerCase().trim();}
function brandKey(offer:HomeOffer):string{return offer.brand===null?'':fold(offer.brand);}
function numberOrder(a:number|null,b:number|null,descending:boolean):number{
 if(a===null)return b===null?0:1;
 if(b===null)return -1;
 return descending?b-a:a-b;
}
/** Projection of an already decoded primary cache snapshot. No fetching,
 * mutation, price conversion, inferred brands or extra offers. */
export function projectCatalog(snapshot:CatalogSnapshot,options:CatalogViewOptions){
 const empty={brands:[] as {key:string;label:string;count:number}[],total:0,matched:0,shown:0,offers:[] as HomeOffer[],hasMore:false};
 if(snapshot.status!=='ready')return empty;
 const brandMap=new Map<string,{key:string;label:string;count:number}>();
 for(const offer of snapshot.offers){
  const key=brandKey(offer);
  if(!key||offer.brand===null)continue;
  const previous=brandMap.get(key);
  if(previous)previous.count++;
  else brandMap.set(key,{key,label:offer.brand.trim(),count:1});
 }
 const brands=[...brandMap.values()].sort((a,b)=>a.key<b.key?-1:a.key>b.key?1:0);
 const query=fold(options.query.slice(0,120));
 const terms=query.split(/\s+/).filter(Boolean);
 const selectedBrand=fold(options.brand);
 const sorted=snapshot.offers.filter(offer=>{
  if(selectedBrand&&brandKey(offer)!==selectedBrand)return false;
  if(options.discountOnly&&offer.discount_pct<=0)return false;
  const haystack=fold([offer.title,offer.brand??'',offer.asin].join(' '));
  return terms.every(term=>haystack.includes(term));
 });
 const order=isCatalogSort(options.sort)?options.sort:'recommended';
 sorted.sort((a,b)=>{
  let cmp=0;
  if(order==='price_asc'||order==='price_desc')cmp=numberOrder(a.price_amount,b.price_amount,order==='price_desc');
  else if(order==='discount_desc')cmp=b.discount_pct-a.discount_pct;
  else if(order==='rating_desc')cmp=numberOrder(a.review_rating,b.review_rating,true);
  return cmp||a.rank-b.rank;
 });
 const limit=Number.isSafeInteger(options.visible)?Math.max(CATALOG_PAGE_SIZE,Math.min(50,options.visible)):CATALOG_PAGE_SIZE;
 const offers=sorted.slice(0,limit);
 return {brands,total:snapshot.count,matched:sorted.length,shown:offers.length,offers,hasMore:offers.length<sorted.length};
}
