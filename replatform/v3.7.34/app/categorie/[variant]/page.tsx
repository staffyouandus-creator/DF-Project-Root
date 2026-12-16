import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {notFound} from 'next/navigation';

type Card={href:string;ariaLabel:string;image:string;label:string};
type Model={market:string;cards:Card[]};
type Entry={key:string;model:Model;legacyGrid:string};
const entries:Entry[]=JSON.parse(readFileSync(join(process.cwd(),'models.json'),'utf8'));
export const dynamicParams=false;
export function generateStaticParams(){return entries.map(({key})=>({variant:key}));}
export default async function CategoryIndex({params}:{params:Promise<{variant:string}>}){
 const {variant}=await params;
 const entry=entries.find(x=>x.key===variant); if(!entry)notFound();
 const {market,cards}=entry.model;
 return <>
   <template id="df-next-v3734-begin"/>
   <template id="df-next-v3734-hero"/>
   <div className="df-category-grid df-catalog-category-grid">
     {cards.map((card,i)=><a key={i} className="df-category-card" href={card.href} aria-label={card.ariaLabel}><img src={card.image} alt="" loading="lazy" decoding="async"/><span className="df-category-label">{card.label}</span></a>)}
   </div>
   <template id="df-next-v3734-advice"/>
   <div className="df-catalog-bottom-links"><a href={'/offerte/?market='+encodeURIComponent(market)}>Vedi le migliori offerte</a></div>
   <template id="df-next-v3734-end"/>
 </>;
}
