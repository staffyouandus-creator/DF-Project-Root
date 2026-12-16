import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {notFound} from 'next/navigation';

type CollectionLink={href:string;image:string;label:string;description:string};
type CollectionGroup={label:string;intro:string;links:CollectionLink[]};
type Entry={key:string;model:CollectionGroup[];legacyHtml:string};
const entries:Entry[]=JSON.parse(readFileSync(join(process.cwd(),'models-collections.json'),'utf8'));
export const dynamicParams=false;
export function generateStaticParams(){return entries.map(({key})=>({variant:key}));}
export default async function CollectionIndex({params}:{params:Promise<{variant:string}>}){
 const {variant}=await params;
 const entry=entries.find(x=>x.key===variant); if(!entry)notFound();
 return <>
   <template id="df-next-v3735-begin"/>
   <template id="df-next-v3735-hero"/>
   <div className="df-collection-index">
    {entry.model.map((group,i)=><section key={i} className="df-collection-index-group">
      <header className="section-header df-portal-section-header df-catalog-group-heading motion-item is-visible">
       <span className="section-kicker">COLLEZIONI</span>
       <h2>{group.label}</h2>
       <span className="colored-line" aria-hidden="true"/>
       <p className="section-description">{group.intro}</p>
      </header>
      <div className="df-collection-index-links">
       {group.links.map((link,j)=><a key={j} className="df-collection-photo-card" href={link.href}>
        <img className="df-collection-thumb" src={link.image} alt="" loading="lazy" decoding="async"/>
        <span className="df-collection-photo-copy"><strong>{link.label}</strong><small>{link.description}</small></span>
       </a>)}
      </div>
     </section>)}
   </div>
   <template id="df-next-v3735-advice"/>
   <template id="df-next-v3735-note"/>
   <template id="df-next-v3735-bottom"/>
   <template id="df-next-v3735-end"/>
 </>;
}