'use client';
import {useRef,useState} from 'react';
import {ProductCard,type CardModel} from '../product-lab/product-card';
import {renderEquivalentProductCard} from '../product-lab/product-dom-bridge';
import cases from '../product-lab/product-fixtures.generated.json';
const fixtures=cases as unknown as {id:string;model:CardModel;legacy_sha256:string}[];
export default function ProductBridgeLab(){
 const [selected,setSelected]=useState(0),[result,setResult]=useState('idle');
 const reference=useRef<HTMLDivElement>(null),target=useRef<HTMLDivElement>(null);
 function attempt(mismatch:boolean){
  const source=reference.current?.querySelector('article.df-product-card');
  if(!source||!target.current)return;
  const card=source.cloneNode(true) as HTMLElement;
  if(mismatch)card.setAttribute('data-fixture-mismatch','true');
  target.current.replaceChildren(card);
  const ok=renderEquivalentProductCard(card,fixtures[selected].model);
  const retained=target.current.firstElementChild===card;
  setResult(ok&&!retained?'replaced':!ok&&retained?'retained':'unexpected');
 }
 return <main><h1>DealFinder · Dynamic ProductCard handoff lab</h1><p>Disposable fixture only; not a public renderer.</p><label>Scenario<select value={selected} onChange={e=>{setSelected(Number(e.target.value));setResult('idle');target.current?.replaceChildren();}}>{fixtures.map((v,i)=><option key={v.id} value={i}>{v.id}</option>)}</select></label><div ref={reference} data-reference={fixtures[selected].id}><ProductCard model={fixtures[selected].model}/></div><button onClick={()=>attempt(false)}>Render equivalent</button><button onClick={()=>attempt(true)}>Reject mismatch</button><output data-result={result}>{result}</output><div ref={target} data-handoff={fixtures[selected].id}/></main>
}
