#!/usr/bin/env python3
"""Compile only the Next.js static collection index fragment after strict DOM parity."""
import argparse, hashlib, json, pathlib, re
from html.parser import HTMLParser
H=lambda x:hashlib.sha256(x).hexdigest()
VOID={'img','area','base','br','col','embed','hr','input','link','meta','param','source','track','wbr'}
class Tokens(HTMLParser):
 def __init__(self,s): super().__init__(convert_charrefs=True); self.tokens=[]; self.feed(s); self.close()
 def handle_starttag(self,t,a):
  if len(dict(a))!=len(a): raise ValueError('duplicate attribute')
  self.tokens.append(('start',t,tuple(sorted(a))))
 def handle_startendtag(self,t,a):
  self.handle_starttag(t,a)
  if t not in VOID:self.handle_endtag(t)
 def handle_endtag(self,t):
  if t not in VOID:self.tokens.append(('end',t))
 def handle_data(self,d):
  if d:
   if self.tokens and self.tokens[-1][0]=='text':self.tokens[-1]=('text',self.tokens[-1][1]+d)
   else:self.tokens.append(('text',d))
 def handle_comment(self,d):
  if d.strip():self.tokens.append(('comment',d))
 def handle_decl(self,d):self.tokens.append(('decl',d))
def marker(x):return f'<template id="df-next-v3735-{x}"></template>'
def validated_entries(file):
 rows=json.loads(file.read_text(encoding='utf-8'));seen=set()
 if not isinstance(rows,list) or len(rows)!=7:raise ValueError('expected seven locale/market models')
 for row in rows:
  key=row['key'];model=row['model'];legacy=row['legacyHtml']
  if not re.fullmatch('[a-f0-9]{64}',key) or key in seen:raise ValueError('key')
  seen.add(key)
  canonical=json.dumps(model,ensure_ascii=False,separators=(',',':')).replace('\u2028','\\u2028').replace('\u2029','\\u2029')
  if H(canonical.encode())!=key:raise ValueError('model digest')
  if not isinstance(model,list) or len(model)!=4:raise ValueError('group count')
  total=0
  for g in model:
   if set(g)!={'label','intro','links'} or not isinstance(g['label'],str) or not isinstance(g['intro'],str) or not isinstance(g['links'],list):raise ValueError('group shape')
   for link in g['links']:
    if set(link)!={'href','image','label','description'} or any(not isinstance(v,str) or len(v)>2048 for v in link.values()):raise ValueError('link shape')
    if not re.fullmatch(r'/collezioni/[a-z0-9-]+/',link['href']):raise ValueError('href')
    if not re.fullmatch(r'/assets/[A-Za-z0-9_./%-]+(?:\?v=[A-Za-z0-9_-]+)?',link['image']) or '..' in link['image']:raise ValueError('image path')
    total+=1
  if total!=28:raise ValueError('expected 28 collection links')
  if not isinstance(legacy,str) or len(legacy.encode())>262144:raise ValueError('legacy fragment size')
  yield row
def compile_bundle(models,out,dest):
 fragments={}
 for row in validated_entries(models):
  key=row['key'];path=out/'collezioni'/key/'index.html';doc=path.read_text(encoding='utf-8')
  begin,end=marker('begin'),marker('end')
  if doc.count(begin)!=1 or doc.count(end)!=1:raise ValueError(f'export boundaries: {key}')
  fragment=doc.split(begin,1)[1].split(end,1)[0]
  expected=marker('hero')+row['legacyHtml']+marker('advice')+marker('note')+marker('bottom')
  if Tokens(fragment).tokens!=Tokens(expected).tokens:raise ValueError(f'Next/PHP DOM token mismatch: {key}')
  if '<script' in fragment.lower() or len(fragment.encode())>262144:raise ValueError('unsafe export')
  fragments[key]={'html':fragment,'sha256':H(fragment.encode())}
 raw=json.dumps({'schema':1,'renderer':'next-static-collection-index-v3735','fragments':fragments},ensure_ascii=False,separators=(',',':')).encode()
 if len(raw)>2097152:raise ValueError('bundle too large')
 dest.mkdir(parents=True,exist_ok=True)
 (dest/'next-collection-index-v1.json').write_bytes(raw)
 (dest/'next-collection-index-v1.sha256').write_text(H(raw)+'\n',encoding='ascii')
 print(f'PASS: {len(fragments)} route variants, 28 links/market, Next/PHP DOM tokens equal; SHA256 {H(raw)}')
if __name__=='__main__':
 p=argparse.ArgumentParser();p.add_argument('models',type=pathlib.Path);p.add_argument('out',type=pathlib.Path);p.add_argument('dest',type=pathlib.Path);a=p.parse_args();compile_bundle(a.models,a.out,a.dest)
