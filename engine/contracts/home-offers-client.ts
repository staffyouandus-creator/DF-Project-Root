import { HOME_OFFERS_API_PATH, isHomeOffersMarket, type HomeOffersMarket, type HomeOffersResponse } from './home-offers';
import { decodeHomeOffers } from './home-offers-decoder';
export type HomeOffersRead = {kind:'response'; value:HomeOffersResponse} | {kind:'failure'; reason:'network'|'timeout'|'http'|'invalid_contract'|'expired'|'oversize'};
const MAX_BYTES=512*1024;
/** Same-origin GET only. Never invoke a provider, retry automatically or use stale cached data. */
export async function readHomeOffers(market:HomeOffersMarket, fetcher:typeof fetch=fetch, timeoutMs=5000, now:()=>number=()=>Math.floor(Date.now()/1000)):Promise<HomeOffersRead>{
 if(!isHomeOffersMarket(market))return {kind:'failure',reason:'invalid_contract'};
 const ctl=new AbortController();const timer=setTimeout(()=>ctl.abort(),Math.max(1,Math.min(timeoutMs,10000)));
 try{
  const r=await fetcher(`${HOME_OFFERS_API_PATH}?market=${market}`,{method:'GET',headers:{Accept:'application/json'},cache:'no-store',credentials:'omit',redirect:'error',signal:ctl.signal});
  if(r.status!==200&&r.status!==503)return {kind:'failure',reason:'http'};
  if(!/^application\/json(?:\s*;|$)/i.test(r.headers.get('content-type')??''))return {kind:'failure',reason:'invalid_contract'};
  const len=r.headers.get('content-length');if(len!==null&&(!/^\d+$/.test(len)||Number(len)>MAX_BYTES))return {kind:'failure',reason:'oversize'};
  if(!r.body)return {kind:'failure',reason:'invalid_contract'};
  const reader=r.body.getReader();const decoder=new TextDecoder('utf-8',{fatal:true});let size=0,raw='';
  try{while(true){const {done,value}=await reader.read();if(done)break;size+=value.byteLength;if(size>MAX_BYTES){void reader.cancel().catch(()=>{});return {kind:'failure',reason:'oversize'};}raw+=decoder.decode(value,{stream:true});}raw+=decoder.decode();}
  catch{void reader.cancel().catch(()=>{});return {kind:'failure',reason:ctl.signal.aborted?'timeout':'invalid_contract'};}finally{reader.releaseLock();}
  let parsed:unknown;try{parsed=JSON.parse(raw);}catch{return {kind:'failure',reason:'invalid_contract'};}
  const d=decodeHomeOffers(parsed,market,now());if(!d.ok)return {kind:'failure',reason:d.reason};
  if((r.status===503)!==(d.value.status==='unavailable'))return {kind:'failure',reason:'invalid_contract'};
  return {kind:'response',value:d.value};
 }catch{return {kind:'failure',reason:ctl.signal.aborted?'timeout':'network'};}finally{clearTimeout(timer);ctl.abort();}
}
