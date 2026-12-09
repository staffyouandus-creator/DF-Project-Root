'use client';
import {useState} from 'react';
import {HOME_OFFERS_MARKETS,isHomeOffersMarket,type HomeOffersMarket} from '../../contracts/home-offers';
import {readHomeOffers,type HomeOffersRead} from '../../contracts/home-offers-client';
export default function HomeOffersLab(){
 const [market,setMarket]=useState<HomeOffersMarket>('IT');const [result,setResult]=useState<HomeOffersRead|null>(null);const [busy,setBusy]=useState(false);
 return <section><h2>Contratto offerte homepage</h2><label>Marketplace <select disabled={busy} value={market} onChange={e=>{if(isHomeOffersMarket(e.target.value)){setMarket(e.target.value);setResult(null);}}}>{HOME_OFFERS_MARKETS.map(m=><option key={m}>{m}</option>)}</select></label><button disabled={busy} onClick={async()=>{setBusy(true);setResult(null);try{setResult(await readHomeOffers(market));}finally{setBusy(false);}}}>Verifica API locale</button><div role="status">{busy?'Lettura in corso':result?.kind==='response'?`${result.value.status} · ${result.value.count} offerte`:result?.kind==='failure'?`Lettura non riuscita: ${result.reason}`:'Nessuna lettura eseguita'}</div>{result?.kind==='response'&&result.value.status==='ready'&&<ol aria-label="Offerte validate">{result.value.offers.map(offer=><li key={offer.asin}><span>{offer.title}</span> · <span>{offer.price}</span> · <span>{offer.discount}</span></li>)}</ol>}</section>;
}
