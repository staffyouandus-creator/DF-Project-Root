#!/usr/bin/env python3
"""Build a verified static Next.js fragment bundle for collection detail routes."""
import argparse,hashlib,json,pathlib,re
from html.parser import HTMLParser

SLUGS=[
'offerte-lampo','offerte-top','coupon','prime-stellari','sotto-20','sotto-50','sotto-100','minimo-365','oltre-30',
'bellezza-30','casa-25','tecnologia-25','giocattoli-30','cura-persona-25','regali-30',
'top-informatica','top-bellezza','top-casa','top-giocattoli','top-smartphone','top-cura-persona','top-moda',
'top-sport','top-tecnologia','top-videogiochi','top-fai-da-te','top-homecinema','top-minimo-365'
]
VARIANTS={'it-it','de-de','fr-fr','es-es','en-gb','nl-nl','pl-pl'}
ALLOWED_TAGS={'div','section','nav','a','span','h1','h2','h3','h4','p','small','strong','em','ul','ol','li','img','br','del','time','template'}
VOID={'img','br'}
H=lambda b:hashlib.sha256(b).hexdigest()
def marker(name):return f'<template id="df-next-v3736-{name}"></template>'
def canonical(value):return json.dumps(value,ensure_ascii=False,sort_keys=True,separators=(',',':')).encode('utf-8')
def normalize_style(value):
 if not isinstance(value,str):return value
 parts=[]
 for part in value.split(';'):
  if ':' not in part:continue
  k,v=part.split(':',1);parts.append((k.strip().lower(),re.sub(r'\s+',' ',v.strip())))
 return ';'.join(k+':'+v for k,v in sorted(parts))
class Tokens(HTMLParser):
 def __init__(self,source):
  super().__init__(convert_charrefs=True);self.tokens=[];self.stack=[];self.feed(source);self.close()
 def handle_starttag(self,tag,attrs):
  if tag not in ALLOWED_TAGS:raise ValueError('tag not allowed: '+tag)
  if len(dict(attrs))!=len(attrs):raise ValueError('duplicate attributes')
  values=[]
  for key,value in attrs:
   if key.lower().startswith('on') or key in {'srcdoc','formaction','action'}:raise ValueError('unsafe attribute')
   if key=='style':value=normalize_style(value or '')
   if key=='href' and value and not (value.startswith('/') or re.fullmatch(r'https://www\.amazon\.(it|de|fr|es|co\.uk|nl|pl)/[^\s<>]+',value)):raise ValueError('external href')
   if key=='src' and value and not re.fullmatch(r'/assets/[A-Za-z0-9_./%?=&-]+',value):raise ValueError('external image')
   values.append((key,value))
  self.tokens.append(('start',tag,tuple(sorted(values))))
  if tag not in VOID:self.stack.append(tag)
 def handle_startendtag(self,tag,attrs):
  self.handle_starttag(tag,attrs)
  if tag not in VOID:self.handle_endtag(tag)
 def handle_endtag(self,tag):
  if tag in VOID:return
  if not self.stack or self.stack.pop()!=tag:raise ValueError('unbalanced HTML')
  self.tokens.append(('end',tag))
 def handle_data(self,data):
  if data.strip():self.tokens.append(('text',data))
 def handle_entityref(self,name):raise ValueError('unexpanded entity')
 def handle_charref(self,name):raise ValueError('unexpanded character ref')
 def handle_comment(self,data):raise ValueError('comments forbidden')
 def handle_decl(self,decl):raise ValueError('doctype forbidden')
def validate_ast(node,depth=0):
 if depth>40 or not isinstance(node,dict) or set(node)!={'tag','attrs','children'}:raise ValueError('AST shape')
 tag=node['tag'];attrs=node['attrs'];children=node['children']
 if tag not in ALLOWED_TAGS or not isinstance(attrs,dict) or not isinstance(children,list):raise ValueError('AST node')
 for k,v in attrs.items():
  if not isinstance(k,str) or k.lower().startswith('on') or k in {'srcdoc','formaction','action'}:raise ValueError('AST attribute')
  if k in {'href','src','id','class','alt','title','role','loading','decoding','target','rel','aria-label','aria-labelledby','aria-hidden'} and not isinstance(v,(str,bool)):raise ValueError('AST attribute type')
  if k=='style' and (not isinstance(v,dict) or any(not isinstance(a,str) or not isinstance(b,(str,int,float)) for a,b in v.items())):raise ValueError('AST style')
  if k=='href' and isinstance(v,str) and not (v.startswith('/') or re.fullmatch(r'https://www\.amazon\.(it|de|fr|es|co\.uk|nl|pl)/[^\s<>]+',v)):raise ValueError('AST href')
  if k=='src' and isinstance(v,str) and not re.fullmatch(r'/assets/[A-Za-z0-9_./%?=&-]+',v):raise ValueError('AST src')
 for child in children:
  if isinstance(child,str):
   if len(child)>10000:raise ValueError('text too long')
  else:validate_ast(child,depth+1)
def walk(node):
 if isinstance(node,str):return
 yield node
 for c in node['children']:
  yield from walk(c)
def compile_bundle(models,out,dest):
 rows=json.loads(models.read_text(encoding='utf-8'))
 if not isinstance(rows,list) or len(rows)!=196:raise ValueError('expected 196 route models (28 slugs x 7 variants)')
 seen=set();routes={}
 for row in rows:
  if not isinstance(row,dict) or set(row)!={'variant','slug','key','model','referenceHtml'}:raise ValueError('entry schema')
  variant,slug,key,model,reference=row['variant'],row['slug'],row['key'],row['model'],row['referenceHtml']
  if variant not in VARIANTS or slug not in SLUGS:raise ValueError('unknown variant or slug')
  route=variant+'/'+slug
  if route in seen:raise ValueError('duplicate route '+route)
  seen.add(route)
  validate_ast(model)
  if not isinstance(reference,str) or len(reference.encode())>524288:raise ValueError('reference HTML size')
  marker_related=marker('related')
  if sum(1 for n in walk(model) if n['tag']=='template' and n['attrs'].get('id')=='df-next-v3736-related')!=1:raise ValueError('related marker must occur once in AST')
  if reference.count(marker_related)!=1 or '<script' in reference.lower():raise ValueError('reference marker or script')
  expected=H(canonical({'variant':variant,'slug':slug,'model':model}))
  if key!=expected:raise ValueError('model key mismatch '+route)
  path=out/'collezioni'/variant/slug/'index.html'
  doc=path.read_text(encoding='utf-8')
  begin,end=marker('begin'),marker('end')
  if doc.count(begin)!=1 or doc.count(end)!=1:raise ValueError('export boundary '+route)
  fragment=doc.split(begin,1)[1].split(end,1)[0]
  if Tokens(fragment).tokens!=Tokens(reference).tokens:raise ValueError('Next/PHP DOM mismatch '+route)
  if len(fragment.encode())>524288:raise ValueError('fragment too large')
  routes[route]={'html':fragment,'sha256':H(fragment.encode()),'model_key':key}
 if len(routes)!=196:raise ValueError('incomplete route set')
 raw=canonical({'schema':1,'renderer':'next-static-collection-detail-v3736','routes':routes})
 if len(raw)>16777216:raise ValueError('bundle too large')
 dest.mkdir(parents=True,exist_ok=True)
 (dest/'next-collection-details-v1.json').write_bytes(raw)
 (dest/'next-collection-details-v1.sha256').write_text(H(raw)+'\n',encoding='ascii')
 print('PASS 196 Next/PHP DOM-equivalent routes; 28 slugs x 7 market/language variants')
 print('BUNDLE_SHA256='+H(raw))
if __name__=='__main__':
 p=argparse.ArgumentParser();p.add_argument('models',type=pathlib.Path);p.add_argument('out',type=pathlib.Path);p.add_argument('dest',type=pathlib.Path);a=p.parse_args();compile_bundle(a.models,a.out,a.dest)
