import {createElement,type ReactNode} from 'react';
import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {notFound} from 'next/navigation';
type Node={tag:string;attrs:Record<string,string>;children:(Node|string)[]};
type Row={group:string;id:string;model:(Node|string)[]};
const rows:Row[]=JSON.parse(readFileSync(join(process.cwd(),'models-replatform.json'),'utf8'));
const tags=new Set('main section div nav a span h1 h2 h3 h4 p small strong em ul ol li img br svg path template article header aside b i button circle details summary input label rect option output picture select source form time figure figcaption footer'.split(' '));
const names:Record<string,string>={class:'className',viewbox:'viewBox',preserveaspectratio:'preserveAspectRatio',fetchpriority:'fetchPriority',srcset:'srcSet',tabindex:'tabIndex',autocomplete:'autoComplete',for:'htmlFor',spellcheck:'spellCheck',maxlength:'maxLength',datetime:'dateTime','stroke-linecap':'strokeLinecap','stroke-linejoin':'strokeLinejoin','stroke-width':'strokeWidth'};
function children(nodes:(Node|string)[],path:string):ReactNode[]{const merged:(Node|string)[]=[];for(const n of nodes){const last=merged[merged.length-1];if(typeof n==='string'&&typeof last==='string')merged[merged.length-1]=last+n;else merged.push(n);}return merged.map((n,i)=>typeof n==='string'?n:render(n,path+'.'+i));}
function render(n:Node,path:string):ReactNode{
 if(!tags.has(n.tag))throw Error('Unexpected tag');const props:Record<string,unknown>={key:path};
 for(const [k,v] of Object.entries(n.attrs)){
  if(k.startsWith('on')||k==='dangerouslySetInnerHTML')throw Error('Unsafe attr');
  if(k==='hidden'||k==='open')props[k]=true;
  else if(k==='style'){if(!/^--accent:#[a-fA-F0-9]{6}$/.test(v))throw Error('Unsafe style');props.style={'--accent':v.slice(9)};}
  else if(n.tag==='input'&&k==='value')props.defaultValue=v;
  else props[names[k]??k]=v;
 }
 const cs=children(n.children,path);return cs.length?createElement(n.tag,props,...cs):createElement(n.tag,props);
}
export const dynamicParams=false;
export function generateStaticParams(){return rows.map(({group,id})=>({group,id}));}
export default async function Replatform({params}:{params:Promise<{group:string;id:string}>}){const {group,id}=await params;const row=rows.find(x=>x.group===group&&x.id===id);if(!row)notFound();return <><template id="df-next-v3739-begin"/>{children(row.model,'root')}<template id="df-next-v3739-end"/></>;}
