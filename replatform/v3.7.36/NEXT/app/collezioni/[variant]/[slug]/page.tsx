import {createElement, type ReactNode} from 'react';
import {join} from 'node:path';
import {readFileSync} from 'node:fs';
import {notFound} from 'next/navigation';

type AstNode={
  tag:string;
  attrs:Record<string,string|number|boolean|Record<string,string|number>>;
  children:Array<AstNode|string>;
};
type Entry={variant:string;slug:string;key:string;model:AstNode};
const entries:Entry[]=JSON.parse(readFileSync(join(process.cwd(),'models-collection-details.json'),'utf8'));
const ALLOWED_TAGS=new Set(['div','section','nav','a','span','h1','h2','h3','h4','p','small','strong','em','ul','ol','li','img','br','del','time','template']);
function renderNode(node:AstNode,path:string):ReactNode {
  if(!node||!ALLOWED_TAGS.has(node.tag)||!Array.isArray(node.children)||typeof node.attrs!=='object'||node.attrs===null)return null;
  const props:Record<string,unknown>={};
  for(const [name,value] of Object.entries(node.attrs)){
    if(name==='class')props.className=value;
    else if(name==='style')props.style=value;
    else props[name]=value;
  }
  const children=node.children.map((child,index)=>typeof child==='string'?child:renderNode(child,path+'.'+index));
  return createElement(node.tag, {...props,key:path}, ...children);
}
export const dynamicParams=false;
export function generateStaticParams(){return entries.map(({variant,slug})=>({variant,slug}));}
export default async function CollectionDetailStaticPage({params}:{params:Promise<{variant:string;slug:string}>}){
  const {variant,slug}=await params;
  const entry=entries.find(item=>item.variant===variant&&item.slug===slug);
  if(!entry)notFound();
  return <><template id="df-next-v3736-begin"/>{renderNode(entry.model,'root')}<template id="df-next-v3736-end"/></>;
}