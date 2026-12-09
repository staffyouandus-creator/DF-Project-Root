'use client';
import {renderEquivalentProductCard} from './product-dom-bridge';
import type {CardModel} from './product-card';

// Classic deferred standalone script, before portal-home-v2.js. No async or
// network fetch: the same PHP response supplies both markup and its models.
export function handoffPortalProducts(doc:Document):number {
 const payload=doc.getElementById('df-product-react-models');
 if(!payload||payload.tagName!=='SCRIPT'||payload.getAttribute('type')!=='application/json')return 0;
 const raw=payload.textContent??'';
 if(raw.length>2097152)return 0;
 let parsed:unknown;
 try{parsed=JSON.parse(raw);}catch{return 0;}
 if(!parsed||typeof parsed!=='object'||!('schema' in parsed)||parsed.schema!==1||!('models' in parsed)||!Array.isArray(parsed.models))return 0;
 const cards=Array.from(doc.querySelectorAll<HTMLElement>('article.df-product-card'));
 if(cards.length!==parsed.models.length||cards.length>512)return 0;
 let changed=0;
 for(let i=0;i<cards.length;i++){
  const model=parsed.models[i] as CardModel;
  if(!model||typeof model!=='object')continue;
  try{if(renderEquivalentProductCard(cards[i],model))changed++;}catch{/* Retain PHP card on rendering error. */}
 }
 return changed;
}
// The PHP script is deferred, not asynchronous. At evaluation time the
// complete document exists and the subsequent legacy script has not run.
if(typeof document!=='undefined'&&document.readyState!=='loading')handoffPortalProducts(document);
