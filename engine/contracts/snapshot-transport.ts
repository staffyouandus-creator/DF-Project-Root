export type SnapshotRead<T> = {kind:'response'; value:T} | {kind:'failure'; reason:'network'|'timeout'|'http'|'invalid_contract'|'expired'|'oversize'};
const MAX_BYTES=512*1024;
/** Same-origin GET only. Never invoke a provider, retry automatically or use stale cached data. */
export async function readJsonSnapshot<T extends {status:string}>(path:string,decode:(raw:unknown)=>{ok:true;value:T}|{ok:false;reason:'invalid_contract'|'expired'},fetcher:typeof fetch,timeoutMs:number):Promise<SnapshotRead<T>>{
 const ctl=new AbortController();const timer=setTimeout(()=>ctl.abort(),Math.max(1,Math.min(timeoutMs,10000)));
 try{
  const r=await fetcher(path,{method:'GET',headers:{Accept:'application/json'},cache:'no-store',credentials:'omit',redirect:'error',signal:ctl.signal});
  if(r.status!==200&&r.status!==503)return {kind:'failure',reason:'http'};
  if(!/^application\/json(?:\s*;|$)/i.test(r.headers.get('content-type')??''))return {kind:'failure',reason:'invalid_contract'};
  const len=r.headers.get('content-length');if(len!==null&&(!/^\d+$/.test(len)||Number(len)>MAX_BYTES))return {kind:'failure',reason:'oversize'};
  if(!r.body)return {kind:'failure',reason:'invalid_contract'};
  const reader=r.body.getReader();const decoder=new TextDecoder('utf-8',{fatal:true});let size=0,raw='';
  try{while(true){const {done,value}=await reader.read();if(done)break;size+=value.byteLength;if(size>MAX_BYTES){void reader.cancel().catch(()=>{});return {kind:'failure',reason:'oversize'};}raw+=decoder.decode(value,{stream:true});}raw+=decoder.decode();}
  catch{void reader.cancel().catch(()=>{});return {kind:'failure',reason:ctl.signal.aborted?'timeout':'invalid_contract'};}finally{reader.releaseLock();}
  let parsed:unknown;try{parsed=JSON.parse(raw);}catch{return {kind:'failure',reason:'invalid_contract'};}
  const d=decode(parsed);if(!d.ok)return {kind:'failure',reason:d.reason};
  if((r.status===503)!==(d.value.status==='unavailable'))return {kind:'failure',reason:'invalid_contract'};
  return {kind:'response',value:d.value};
 }catch{return {kind:'failure',reason:ctl.signal.aborted?'timeout':'network'};}finally{clearTimeout(timer);ctl.abort();}
}
