'use client';
import {useEffect,useId,useState} from 'react';
import type {CatalogSnapshot} from '../../../contracts/catalog-snapshot';
import {CATALOG_PAGE_SIZE,DEFAULT_CATALOG_VIEW,isCatalogSort,projectCatalog,type CatalogViewOptions} from '../../../contracts/catalog-view';
import {parseCatalogViewOptions,writeCatalogViewOptions} from '../../../contracts/catalog-url-state';
import CatalogOfferCard from './catalog-offer-card';
import styles from './catalog-results.module.css';
export default function CatalogResults({snapshot}:{snapshot:CatalogSnapshot}){
 const id=useId();
 const [options,setOptions]=useState<CatalogViewOptions>({...DEFAULT_CATALOG_VIEW});
 useEffect(()=>{
  const restore=()=>setOptions(parseCatalogViewOptions(window.location.search));
  restore();
  window.addEventListener('popstate',restore);
  return ()=>window.removeEventListener('popstate',restore);
 },[]);
 const view=projectCatalog(snapshot,options);
 function update(patch:Partial<CatalogViewOptions>){
  const next={...options,...patch,visible:CATALOG_PAGE_SIZE};
  setOptions(next);
  const search=writeCatalogViewOptions(window.location.search,next);
  const url=window.location.pathname+(search?'?'+search:'')+window.location.hash;
  window.history.replaceState(window.history.state,'',url);
 }
 return <section className={styles.results} aria-label="Filtri del campione">
  <p className={styles.description}>Filtri locali sul campione primario già validato. Non rappresentano l'intero catalogo e non richiedono altre chiamate API.</p>
  <div className={styles.filters}>
   <label className={styles.field+' '+styles.search}>Cerca nel campione <input className={styles.input} type="search" maxLength={120} value={options.query} onChange={e=>update({query:e.target.value})}/></label>
   <label className={styles.field} htmlFor={id+'-brand'}>Marca<select className={styles.select} id={id+'-brand'} aria-label="Marca" value={options.brand} onChange={e=>update({brand:e.target.value})}><option value="">Tutte le marche</option>{view.brands.map(b=><option key={b.key} value={b.key}>{b.label} ({b.count})</option>)}</select></label>
   <label className={styles.field} htmlFor={id+'-sort'}>Ordina per<select className={styles.select} id={id+'-sort'} value={options.sort} onChange={e=>{if(isCatalogSort(e.target.value))update({sort:e.target.value});}}><option value="recommended">Ordine originale</option><option value="price_asc">Prezzo crescente</option><option value="price_desc">Prezzo decrescente</option><option value="discount_desc">Sconto maggiore</option><option value="rating_desc">Valutazione maggiore</option></select></label>
   <label className={styles.check}><input type="checkbox" checked={options.discountOnly} onChange={e=>update({discountOnly:e.target.checked})}/> Solo sconti verificati</label>
   <button className={styles.reset} type="button" onClick={()=>update({...DEFAULT_CATALOG_VIEW})}>Azzera filtri</button>
  </div>
  <p className={styles.summary} aria-live="polite" data-testid="catalog-projection">{view.shown} di {view.matched} risultati filtrati · {view.total} offerte nel campione</p>
  {view.matched===0?<p>Nessun risultato corrisponde ai filtri locali.</p>:<ol className={styles.grid} aria-label="Campione primario validato">{view.offers.map(offer=><li className={styles.item} key={offer.asin}><CatalogOfferCard offer={offer}/></li>)}</ol>}
  {view.hasMore&&<button className={styles.more} type="button" onClick={()=>setOptions(prev=>({...prev,visible:prev.visible+CATALOG_PAGE_SIZE}))}>Mostra altri risultati</button>}
 </section>;
}
