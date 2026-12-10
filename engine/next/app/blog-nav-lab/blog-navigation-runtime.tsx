'use client';
import {createRoot} from 'react-dom/client';
import {flushSync} from 'react-dom';
import {ArticleNavigation,type NavigationInput} from './article-navigation';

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

/** Replace the server-rendered PHP navigation only when the React DOM is byte-equivalent. */
export function handoffBlogNavigation(doc:Document):boolean {
 const payload=doc.getElementById('df-blog-nav-model');
 const original=doc.querySelector<HTMLElement>('nav.dfg-post-nav');
 if(!payload||payload.tagName!=='SCRIPT'||payload.getAttribute('type')!=='application/json'||!original)return false;
 const raw=payload.textContent??'';
 if(raw.length>262144)return false;
 let parsed:unknown;
 try{parsed=JSON.parse(raw);}catch{return false;}
 if(!parsed||typeof parsed!=='object'||!('slug' in parsed)||!('catalogue' in parsed)||!('editions' in parsed)||!('lang' in parsed))return false;
 const input=parsed as NavigationInput;
 if(typeof input.slug!=='string'||typeof input.lang!=='string'||!input.catalogue||typeof input.catalogue!=='object'||!input.editions||typeof input.editions!=='object')return false;
 const staging=doc.createElement('div');
 const root=createRoot(staging);
 let replacement:HTMLElement|null=null;
 try{
  flushSync(()=>root.render(<ArticleNavigation {...input}/>));
  const card=staging.firstElementChild;
  if(card instanceof HTMLElement&&staging.children.length===1&&canonical(card)===canonical(original))replacement=card.cloneNode(true) as HTMLElement;
 }catch{return false;}finally{root.unmount();}
 if(!replacement||!original.isConnected||canonical(replacement)!==canonical(original))return false;
 original.replaceWith(replacement);
 return true;
}

if(typeof document!=='undefined'){
 const run=()=>{try{handoffBlogNavigation(document);}catch{/* Keep the PHP navigation on any failure. */}};
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',run,{once:true});else run();
}
