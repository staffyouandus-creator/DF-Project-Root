#!/usr/bin/env python3
"""Compile Next.js collection detail fragments only after exact PHP DOM parity."""
import argparse,hashlib,json,pathlib,re
from html.parser import HTMLParser
SOURCE_FILES=[
'app/bootstrap.php','app/templates/portal-home.php','app/templates/portal-catalog.php','app/templates/portal-next-collection-detail.php','app/templates/hero-visuals.php',
'app/data/portal-taxonomy.php','app/data/portal-shopping-guide.php','app/data/portal-shopping-guide-rich-it.json','app/services/PortalCollections.php',
'app/services/PortalHeroVisualData.php','app/services/PortalMediaAssets.php','app/i18n/portal-controller.php','app/i18n/portal-catalog-guidance.php',
'app/i18n/portal-catalog-text.php','app/i18n/portal-catalog-extra.php','app/i18n/portal-editorial.php','app/i18n/portal.php',
'app/config/hero-assets.php','app/config/hero-responsive.php','app/config/media-assets.php','app/config/css-assets.php','assets/css/portal-hero-compact.css','app/config/release-manifest.php']
H=lambda b:hashlib.sha256(b).hexdigest()
def canonical(v):return json.dumps(v,ensure_ascii=False,sort_keys=True,separators=(',',':')).encode('utf-8')
def source_fingerprint(root):
 files=sorted(set(SOURCE_FILES));digests={}
 for rel in files:
  path=root/rel
  if not path.is_file():raise ValueError('missing source fingerprint input: '+rel)
  digests[rel]=H(path.read_bytes())
 return H(json.dumps(digests,ensure_ascii=False,separators=(',',':')).encode('utf-8'))

class Tokens(HTMLParser):
 def __init__(self,s):
  super().__init__(convert_charrefs=True);self.tokens=[];self.stack=[];self.feed(s);self.close()
  if self.stack:raise ValueError('unclosed tags')
 def handle_starttag(self,t,a):
  if len(dict(a))!=len(a):raise ValueError('duplicate attribute')
  self.tokens.append(('start',t,tuple(sorted((k.lower(),v or '') for k,v in a))))
  if t not in {'area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'}:self.stack.append(t)
 def handle_startendtag(self,t,a):
  if len(dict(a))!=len(a):raise ValueError('duplicate attribute')
  self.tokens.append(('start',t,tuple(sorted((k.lower(),v or '') for k,v in a))))
  if t not in {'area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'}:self.tokens.append(('end',t))
 def handle_endtag(self,t):
  if t in {'area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'}:return
  if not self.stack or self.stack.pop()!=t:raise ValueError('unbalanced tag '+t)
  self.tokens.append(('end',t))
 def handle_data(self,d):
  if d:
   if self.tokens and self.tokens[-1][0]=='text':self.tokens[-1]=('text',self.tokens[-1][1]+d)
   else:self.tokens.append(('text',d))
 def handle_comment(self,d):raise ValueError('unexpected comment')
 def handle_decl(self,d):raise ValueError('unexpected declaration')
def marker(x):return f'<template id="df-next-v3736-{x}"></template>'
def validate_ast(node,depth=0):
 tags={'section','div','nav','a','span','h1','h2','h3','p','small','strong','em','ul','ol','li','img','br','svg','path','template'}
 attrs={'class','id','href','src','srcset','sizes','alt','width','height','loading','decoding','fetchpriority','aria-label','aria-labelledby','aria-hidden','aria-current','focusable','viewbox','preserveaspectratio','d','fill','opacity','role','target','rel','title'}
 if depth>40 or not isinstance(node,dict) or set(node)!={'tag','attrs','children'} or node['tag'] not in tags:raise ValueError('AST shape/tag')
 if not isinstance(node['attrs'],dict) or not isinstance(node['children'],list):raise ValueError('AST node')
 for k,v in node['attrs'].items():
  if k not in attrs or not isinstance(v,str) or len(v)>4096:raise ValueError('AST attribute '+str(k))
  if k=='href' and v and not v.startswith('/'):raise ValueError('external href')
  if k=='src' and v and not v.startswith('/assets/'):raise ValueError('external src')
  if k=='srcset':
   for item in v.split(','):
    parts=item.strip().split()
    if not parts or not parts[0].startswith('/assets/') or len(parts)>2:raise ValueError('unsafe srcset')
 for c in node['children']:
  if isinstance(c,str):
   if len(c)>20000:raise ValueError('text too long')
  else:validate_ast(c,depth+1)
def walk(n):
 yield n
 for c in n['children']:
  if isinstance(c,dict):yield from walk(c)
def compile_bundle(models,out,dest,root=None,provided_fingerprint=None):
 rows=json.loads(models.read_text(encoding='utf-8'))
 if not isinstance(rows,list) or len(rows)!=196:raise ValueError('expected 196 PHP-derived routes')
 variants={'it-it','en-gb','de-de','fr-fr','es-es','nl-nl','pl-pl'};seen=set();slugs={v:set() for v in variants};routes={}
 for row in rows:
  if set(row)!={'variant','slug','key','model','referenceHtml'}:raise ValueError('entry schema')
  variant,slug,key,model,reference=row['variant'],row['slug'],row['key'],row['model'],row['referenceHtml']
  if variant not in variants or not re.fullmatch(r'[a-z0-9]+(?:-[a-z0-9]+)*',slug):raise ValueError('variant/slug')
  route=variant+'/'+slug
  if route in seen:raise ValueError('duplicate route '+route)
  seen.add(route);slugs[variant].add(slug)
  if not isinstance(model,list) or len(model)!=3:raise ValueError('expected 3 top-level AST nodes')
  for node in model:validate_ast(node)
  if H(canonical({'variant':variant,'slug':slug,'model':model}))!=key:raise ValueError('model digest '+route)
  if not isinstance(reference,str) or len(reference.encode())>524288 or '<script' in reference.lower():raise ValueError('reference fragment invalid')
  if reference.count(marker('related'))!=1 or reference.count(marker('bottom'))!=1:raise ValueError('reference slot count')
  if sum(1 for n in model for x in walk(n) if x['tag']=='template' and x['attrs'].get('id')=='df-next-v3736-related')!=1:raise ValueError('AST related marker')
  if sum(1 for n in model for x in walk(n) if x['tag']=='template' and x['attrs'].get('id')=='df-next-v3736-bottom')!=1:raise ValueError('AST bottom marker')
  doc=(out/'collezioni'/variant/slug/'index.html').read_text(encoding='utf-8');begin,end=marker('begin'),marker('end')
  if doc.count(begin)!=1 or doc.count(end)!=1:raise ValueError('export boundary '+route)
  fragment=doc.split(begin,1)[1].split(end,1)[0]
  if Tokens(fragment).tokens!=Tokens(reference).tokens:raise ValueError('Next/PHP DOM mismatch '+route)
  if len(fragment.encode())>524288:raise ValueError('fragment too large')
  routes[route]={'html':fragment,'sha256':H(fragment.encode()),'model_key':key}
 if any(len(v)!=28 for v in slugs.values()) or any(v!=slugs['it-it'] for v in slugs.values()):raise ValueError('route matrix incomplete')
 if provided_fingerprint is not None:
  if not re.fullmatch(r'[a-f0-9]{64}',provided_fingerprint):raise ValueError('invalid supplied source fingerprint')
  fingerprint=provided_fingerprint
 elif root is not None:fingerprint=source_fingerprint(root)
 else:raise ValueError('supply --root or --source-fingerprint')
 raw=canonical({'schema':1,'renderer':'next-static-collection-detail-v3736','source_fingerprint':fingerprint,'routes':routes})
 if len(raw)>16777216:raise ValueError('bundle too large')
 dest.mkdir(parents=True,exist_ok=True);(dest/'next-collection-details-v1.json').write_bytes(raw);(dest/'next-collection-details-v1.sha256').write_text(H(raw)+'\\n',encoding='ascii')
 print(f'PASS: {len(routes)} real PHP/Next DOM-equivalent routes; 28 collection slugs x 7 locale/market variants')
 print('SOURCE_FINGERPRINT='+fingerprint);print('BUNDLE_SHA256='+H(raw));print('BUNDLE_BYTES='+str(len(raw)))
if __name__=='__main__':
 p=argparse.ArgumentParser();p.add_argument('models',type=pathlib.Path);p.add_argument('out',type=pathlib.Path);p.add_argument('--root',type=pathlib.Path);p.add_argument('--dest',type=pathlib.Path,required=True);p.add_argument('--source-fingerprint');a=p.parse_args();compile_bundle(a.models,a.out,a.dest,a.root,a.source_fingerprint)
