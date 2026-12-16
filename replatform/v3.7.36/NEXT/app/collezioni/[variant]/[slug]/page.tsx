import {createElement, type ReactNode} from 'react';
import {readFileSync} from 'node:fs';
import {join} from 'node:path';
import {notFound} from 'next/navigation';
type AstNode={tag:string;attrs:Record<string,string>;children:Array<AstNode|string>};
type Entry={variant:string;slug:string;key:string;model:AstNode[];referenceHtml:string};
const entries:Entry[]=JSON.parse(readFileSync(join(process.cwd(),'models-collection-details.json'),'utf8'));
const ALLOWED_TAGS=new Set(['section','div','nav','a','span','h1','h2','h3','p','small','strong','em','ul','ol','li','img','br','svg','path','template']);
const ATTR_NAMES:Record<string,string>={class:'className',viewbox:'viewBox',preserveaspectratio:'preserveAspectRatio',fetchpriority:'fetchPriority',srcset:'srcSet'};
function renderNode(node:AstNode,path:string):ReactNode{
 if(!node||!ALLOWED_TAGS.has(node.tag)||!Array.isArray(node.children)||typeof node.attrs!=='object'||node.attrs===null)return null;
 const props:Record<string,unknown>={};
 for(const [name,value] of Object.entries(node.attrs)){if(name.toLowerCase().startsWith('on'))return null;props[ATTR_NAMES[name]??name]=value;}
 const children=node.children.map((child,index)=>typeof child==='string'?child:renderNode(child,path+'.'+index));
 return children.length?createElement(node.tag,{...props,key:path},...children):createElement(node.tag,{...props,key:path});
}
export const dynamicParams=false;
export function generateStaticParams(){return entries.map(({variant,slug})=>({variant,slug}));}
export default async function CollectionDetail({params}:{params:Promise<{variant:string;slug:string}>}){
 const {variant,slug}=await params;const entry=entries.find(item=>item.variant===variant&&item.slug===slug);if(!entry)notFound();
 return <><template id="df-next-v3736-begin"/>{entry.model.map((node,index)=>renderNode(node,'root.'+index))}<template id="df-next-v3736-end"/></>;
}
