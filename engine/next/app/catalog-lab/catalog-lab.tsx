'use client';
import {useEffect,useRef,useState} from 'react';
import {HOME_OFFERS_MARKETS,isHomeOffersMarket,type HomeOffersMarket} from '../../../contracts/home-offers';
import {type CatalogKind} from '../../../contracts/catalog-snapshot';
import {readCatalogSnapshot,type CatalogSnapshotRead} from '../../../contracts/catalog-snapshot-client';
const slugs:Record<CatalogKind,readonly string[]>={category:['elettronica','moda','casa'],collection:['offerte-top','natale','coupon']};
export default function CatalogLab(){
 const [market,setMarket]=useState<HomeOffersMarket>('IT');
 const [kind,setKind]=useState<CatalogKind>('category');
 const [slug,setSlug]=useState('elettronica');
 const [result,setResult]=useState<CatalogSnapshotRead|null>(null);
 const [busy,setBusy]=useState(false);
 const active=useRef<AbortController|null>(null);
 useEffect(()=>()=>{active.current?.abort();active.current=null;},[]);
 function clear(){active.current?.abort();active.current=null;setResult(null);setBusy(false);}
 async function read(){
  clear();const controller=new AbortController();active.current=controller;setBusy(true);
  try{
   const fetcher:typeof fetch=(path,init)=>fetch(path,{...init,signal:AbortSignal.any([controller.signal,...(init?.signal?[init.signal]:[])])});
   const value=await readCatalogSnapshot(kind,slug,market,fetcher);
   if(active.current===controller&&!controller.signal.aborted)setResult(value);
  }finally{if(active.current===controller){active.current=null;setBusy(false);}}
 }
 return <section><h2>Contratto catalogo</h2><label>Marketplace <select value={market} onChange={e=>{if(isHomeOffersMarket(e.target.value)){clear();setMarket(e.target.value);}}}>{HOME_OFFERS_MARKETS.map(m=><option key={m}>{m}</option>)}</select></label><label>Tipo <select value={kind} onChange={e=>{const k=e.target.value;if(k==='category'||k==='collection'){clear();setKind(k);setSlug(slugs[k][0]);}}}><option value="category">Categoria</option><option value="collection">Collezione</option></select></label><label>Slug <select value={slug} onChange={e=>{clear();setSlug(e.target.value);}}>{slugs[kind].map(s=><option key={s}>{s}</option>)}</select></label><button disabled={busy} onClick={read}>Verifica catalogo locale</button><div role="status">{busy?'Lettura in corso':result?.kind==='response'?`${result.value.status} · ${result.value.count} offerte`:result?.kind==='failure'?`Lettura non riuscita: ${result.reason}`:'Nessuna lettura eseguita'}</div>{result?.kind==='response'&&result.value.status==='ready'&&<ol aria-label="Campione primario validato">{result.value.offers.map(offer=><li key={offer.asin}><span>{offer.title}</span> · <span>{offer.price}</span>{offer.discount&&<> · <span>{offer.discount}</span></>}</li>)}</ol>}</section>;
}
