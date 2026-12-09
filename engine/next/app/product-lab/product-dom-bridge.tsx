'use client';
import {createRoot} from 'react-dom/client';
import {flushSync} from 'react-dom';
import {ProductCard,type CardModel} from './product-card';

// Candidate DOM handoff, before legacy event binding only. The existing card
// remains authoritative on any discrepancy. No innerHTML or remote requests.
function canonical(el:Element):string {
 function tree(n:Element):unknown {
  const attrs=Array.from(n.attributes).map(a=>[a.name,a.name==='style'?(n as HTMLElement).style.cssText:a.value]).sort((a,b)=>a[0]<b[0]?-1:a[0]>b[0]?1:0);
  const children:unknown[]=[];
  for(const child of Array.from(n.childNodes)){
   if(child.nodeType===1)children.push(tree(child as Element));
   else if(child.nodeType===3){const v=child.textContent??'';const last=children.length-1;if(typeof children[last]==='string')children[last]=String(children[last])+v;else children.push(v);}
  }
  return [n.namespaceURI,n.localName,attrs,children];
 }
 return JSON.stringify(tree(el));
}
export function renderEquivalentProductCard(original:HTMLElement,model:CardModel):boolean {
 if(!original.isConnected||!original.matches('article.df-product-card')||original.contains(document.activeElement))return false;
 const staging=document.createElement('div');
 const root=createRoot(staging);
 let replacement:HTMLElement|null=null;
 try{
  flushSync(()=>root.render(<ProductCard model={model}/>));
  const card=staging.firstElementChild;
  if(card instanceof HTMLElement&&staging.children.length===1&&canonical(card)===canonical(original))replacement=card.cloneNode(true) as HTMLElement;
 }catch{return false;}finally{root.unmount();}
 if(!replacement||!original.isConnected||canonical(replacement)!==canonical(original))return false;
 original.replaceWith(replacement);
 return true;
}
