#!/usr/bin/env python3
"""Convert exact PHP-rendered static fragments into an allowlisted React AST."""
import argparse,hashlib,json,pathlib
from html.parser import HTMLParser
VOID={'area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr'}
ALLOWED_TAGS={'section','div','nav','a','span','h1','h2','h3','p','small','strong','em','ul','ol','li','img','br','svg','path','template'}
ALLOWED_ATTRS={'class','id','href','src','srcset','sizes','alt','width','height','loading','decoding','fetchpriority','aria-label','aria-labelledby','aria-hidden','aria-current','focusable','viewbox','preserveaspectratio','d','fill','opacity','role','target','rel','title'}
def sha(data):return hashlib.sha256(data).hexdigest()
def canonical(value):return json.dumps(value,ensure_ascii=False,sort_keys=True,separators=(',',':')).encode('utf-8')
class ASTParser(HTMLParser):
 def __init__(self,source):
  super().__init__(convert_charrefs=True);self.root={'tag':'#root','attrs':{},'children':[]};self.stack=[self.root];self.feed(source);self.close()
  if len(self.stack)!=1:raise ValueError('unclosed HTML elements')
 def handle_starttag(self,tag,attrs):self._add(tag,attrs,tag not in VOID)
 def handle_startendtag(self,tag,attrs):self._add(tag,attrs,False)
 def _add(self,tag,attrs,push):
  if tag not in ALLOWED_TAGS:raise ValueError('tag not allowed: '+tag)
  if len(dict(attrs))!=len(attrs):raise ValueError('duplicate attributes: '+tag)
  clean={}
  for name,value in attrs:
   name=name.lower()
   if name not in ALLOWED_ATTRS or name.startswith('on'):raise ValueError('attribute not allowed: '+name)
   value='' if value is None else value
   if name=='href' and value and not value.startswith('/'):raise ValueError('external href')
   if name=='src' and value and not value.startswith('/assets/'):raise ValueError('external src')
   if name=='srcset' and value:
    for candidate in value.split(','):
     parts=candidate.strip().split()
     if not parts or not parts[0].startswith('/assets/') or len(parts)>2:raise ValueError('unsafe srcset')
   if len(value)>4096:raise ValueError('attribute too long')
   clean[name]=value
  node={'tag':tag,'attrs':clean,'children':[]};self.stack[-1]['children'].append(node)
  if push:self.stack.append(node)
 def handle_endtag(self,tag):
  if tag in VOID:return
  if len(self.stack)<2 or self.stack[-1]['tag']!=tag:raise ValueError('unbalanced closing tag: '+tag)
  self.stack.pop()
 def handle_data(self,data):
  if data:self.stack[-1]['children'].append(data)
 def handle_comment(self,data):raise ValueError('comments forbidden')
 def handle_decl(self,decl):raise ValueError('declarations forbidden')
def main():
 p=argparse.ArgumentParser();p.add_argument('capture_dir',type=pathlib.Path);p.add_argument('output',type=pathlib.Path);a=p.parse_args()
 rows=[]
 for path in sorted(a.capture_dir.glob('models-*.json')):rows.extend(json.loads(path.read_text(encoding='utf-8')))
 if len(rows)!=196:raise SystemExit(f'Expected 196 PHP capture rows, got {len(rows)}')
 variants={'it-it','en-gb','de-de','fr-fr','es-es','nl-nl','pl-pl'};slugs_by_variant={v:set() for v in variants};seen=set();out=[]
 for row in rows:
  variant=row['variant'];slug=row['slug'];reference=row['referenceHtml']
  if variant not in variants:raise ValueError('unknown variant '+variant)
  if not isinstance(slug,str) or not slug or '/' in slug:raise ValueError('invalid slug')
  route=(variant,slug)
  if route in seen:raise ValueError('duplicate route '+str(route))
  seen.add(route);slugs_by_variant[variant].add(slug)
  if not isinstance(reference,str) or len(reference.encode())>524288:raise ValueError('reference fragment too large')
  if reference.count('<template id="df-next-v3736-related"></template>')!=1:raise ValueError('related marker count')
  if reference.count('<template id="df-next-v3736-bottom"></template>')!=1:raise ValueError('bottom marker count')
  ast=ASTParser(reference).root['children']
  if len(ast)!=3:raise ValueError(f'expected three top-level AST nodes for {route}, got {len(ast)}')
  model=ast;key=sha(canonical({'variant':variant,'slug':slug,'model':model}))
  out.append({'variant':variant,'slug':slug,'key':key,'model':model,'referenceHtml':reference})
 if any(len(slugs)!=28 for slugs in slugs_by_variant.values()):raise ValueError('each locale/market variant must contain 28 routes')
 base=slugs_by_variant['it-it']
 if any(slugs!=base for slugs in slugs_by_variant.values()):raise ValueError('locale route sets differ')
 out.sort(key=lambda x:(x['variant'],x['slug']))
 a.output.write_bytes(canonical(out))
 print(f'PASS: captured 196 real PHP static models ({len(base)} collection slugs x 7 locale/market variants)')
 print('MODELS_SHA256='+sha(a.output.read_bytes()))
if __name__=='__main__':main()
