'use client';
import {useState} from 'react';
import {ProductCard,type CardModel} from './product-card';
import cases from './product-fixtures.generated.json';
const fixtures=cases as unknown as {id:string;model:CardModel;legacy_sha256:string}[];
export default function ProductLab(){const [selected,setSelected]=useState(0);return <main><h1>DealFinder · Product renderer lab</h1><p>Fixture sintetiche, nessuna offerta live.</p><label>Scenario<select value={selected} onChange={e=>setSelected(Number(e.target.value))}>{fixtures.map((v,i)=><option key={v.id} value={i}>{v.id}</option>)}</select></label><div data-product-case={fixtures[selected].id}><ProductCard model={fixtures[selected].model}/></div></main>}
