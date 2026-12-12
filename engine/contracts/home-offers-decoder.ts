import { type HomeOffer, type HomeOffersMarket, type HomeOffersResponse, isHomeOffersMarket } from './home-offers';

// Development-only boundary for the future Next.js reader. Reject invalid or
// expired wire data rather than turning a backend fault into an empty catalogue.
export type HomeOffersDecode = { ok: true; value: HomeOffersResponse } | { ok: false; reason: 'invalid_contract' | 'expired' };
const MARKET = { IT:['amazon.it','EUR'], DE:['amazon.de','EUR'], FR:['amazon.fr','EUR'], ES:['amazon.es','EUR'], UK:['amazon.co.uk','GBP'], NL:['amazon.nl','EUR'], PL:['amazon.pl','PLN'] } as const;
export const SNAPSHOT_MAX_AGE_SECONDS = 3300;
const envelopeKeys=['schema_version','market','status','available','count','updated_at','offers'];
const requiredText={title:500,image_alt:500,query:500,store:80,price:100} as const;
const nullableText={old_price:100,deal_badge:100,brand:160,condition:40,unit_price:100,saving_display:100,saving_basis_label:100,availability_message:240,availability_type:60,deal_access_type:60,offer_type:60,merchant:160} as const;
const offerKeys=['id','asin','image','url','store_key','verified','preview','rank','retrieved_at','discount','discount_pct','price_amount','price_currency','deal_end_at','deal_claimed','review_rating','review_count','review_link',...Object.keys(requiredText),...Object.keys(nullableText)];
function record(v:unknown): v is Record<string,unknown>{return typeof v==='object'&&v!==null&&!Array.isArray(v);}
function exact(v:Record<string,unknown>,keys:string[]):boolean{return Object.keys(v).length===keys.length&&keys.every(k=>Object.prototype.hasOwnProperty.call(v,k));}
function int(v:unknown,min:number,max=Number.MAX_SAFE_INTEGER):v is number{return typeof v==='number'&&Number.isSafeInteger(v)&&v>=min&&v<=max;}
function numeric(v:unknown,min:number,max:number,strict=false):boolean{return v===null||(typeof v==='number'&&Number.isFinite(v)&&(strict?v>min:v>=min)&&v<=max);}
function text(v:unknown,max:number,nonempty=false):v is string{return typeof v==='string'&&Array.from(v).length<=max&&(!nonempty||v.trim().length>0)&&!/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/.test(v);}
function https(v:unknown):URL|null{
 if(typeof v!=='string'||v.length>4096||!/^https:\/\//.test(v)||/[\x00-\x20\\]/.test(v))return null;
 try{const u=new URL(v);return u.protocol==='https:'&&!u.username&&!u.password&&(!u.port||u.port==='443')?u:null;}catch{return null;}
}
function amazon(v:unknown,market:HomeOffersMarket):URL|null{const u=https(v);return u&&(u.hostname===MARKET[market][0]||u.hostname==='www.'+MARKET[market][0])?u:null;}
function image(v:unknown):boolean{const u=https(v);return !!u&&(['images-eu.ssl-images-amazon.com','images-na.ssl-images-amazon.com'].includes(u.hostname)||/^[a-z0-9-]+\.media-amazon\.com$/.test(u.hostname));}
function validOffer(v:unknown,market:HomeOffersMarket,rank:number,now:number,allowUndiscounted:boolean):v is HomeOffer {
 if(!record(v)||!exact(v,offerKeys)||typeof v.asin!=='string'||! /^[A-Z0-9]{10}$/.test(v.asin)||v.id!==v.asin||v.verified!==true||v.preview!==false||v.store_key!=='amazon'||v.rank!==rank||!int(v.retrieved_at,1,now)||v.price_currency!==MARKET[market][1])return false;
 if(!amazon(v.url,market)||!image(v.image)||typeof v.discount!=='string'||(!(/^-[1-9][0-9]?%$/.test(v.discount)&&int(v.discount_pct,1,99)&&Number(v.discount.slice(1,-1))===v.discount_pct)&&!(allowUndiscounted&&v.discount===''&&v.discount_pct===0)))return false;
 for(const [k,max] of Object.entries(requiredText))if(!text(v[k],max,k==='title'||k==='price'))return false;
 for(const [k,max] of Object.entries(nullableText))if(v[k]!==null&&!text(v[k],max))return false;
 if(!numeric(v.price_amount,0,Number.MAX_VALUE,true)||!numeric(v.review_rating,0,5,true)||!numeric(v.deal_claimed,0,100)||!int(v.review_count,0)||!int(v.deal_end_at,0))return false;
 if(v.review_link!==''){const u=amazon(v.review_link,market);if(!u||!u.pathname.includes('/product-reviews/'))return false;}
 return true;
}
export function decodeHomeOffers(raw:unknown,market:HomeOffersMarket,now:number=Math.floor(Date.now()/1000),allowUndiscounted=false):HomeOffersDecode{
 const invalid={ok:false,reason:'invalid_contract'} as const;
 if(!isHomeOffersMarket(market)||!int(now,1)||!record(raw)||!exact(raw,envelopeKeys)||raw.schema_version!==1||raw.market!==market||!Array.isArray(raw.offers)||!int(raw.count,0,50)||raw.count!==raw.offers.length||(typeof raw.status!=='string'||!['ready','empty','disabled','unavailable'].includes(raw.status)))return invalid;
 if(raw.status!=='ready')return raw.available===false&&raw.count===0&&raw.updated_at===null?{ok:true,value:raw as unknown as HomeOffersResponse}:invalid;
 if(raw.available!==true||raw.count===0||!int(raw.updated_at,1,now))return invalid;
 const seen=new Set<string>();let max=0;let expired=false;
 for(let i=0;i<raw.offers.length;i++){const offer:unknown=raw.offers[i];if(!validOffer(offer,market,i+1,now,allowUndiscounted)||seen.has(offer.asin))return invalid;seen.add(offer.asin);max=Math.max(max,offer.retrieved_at);if(now-offer.retrieved_at>SNAPSHOT_MAX_AGE_SECONDS)expired=true;}
 if(raw.updated_at!==max)return invalid;
 return expired?{ok:false,reason:'expired'}:{ok:true,value:raw as unknown as HomeOffersResponse};
}
