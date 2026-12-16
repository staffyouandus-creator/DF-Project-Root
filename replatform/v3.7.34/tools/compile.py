#!/usr/bin/env python3
"""Extract only the server-rendered route fragment, not Next's document/scripts/RSC."""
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
def marker(x):return f'<template id="df-next-v3734-{x}"></template>'
def validated_entries(file):
    models=json.loads(file.read_text());seen=set()
    if not isinstance(models,list) or not 1<=len(models)<=64:raise ValueError('model count')
    for row in models:
        key=row['key'];m=row['model'];market=m['market'];cards=m['cards']
        if not re.fullmatch('[a-f0-9]{64}',key) or key in seen:raise ValueError('key')
        seen.add(key)
        if market not in {'IT','DE','FR','ES','UK','NL','PL'} or not isinstance(cards,list) or len(cards)>150:raise ValueError('market/cards')
        canonical=json.dumps(m,ensure_ascii=False,separators=(',',':')).replace('\u2028','\\u2028').replace('\u2029','\\u2029')
        if H(canonical.encode())!=key:raise ValueError('model digest')
        for c in cards:
            if list(c)!=['href','ariaLabel','image','label'] or any(not isinstance(v,str) or len(v)>2048 for v in c.values()):raise ValueError('card shape')
            if not re.fullmatch(r'/categorie/[a-z0-9-]+/\?market='+market,c['href']):raise ValueError('href')
            if not re.fullmatch(r'/assets/[A-Za-z0-9_./%-]+(?:\?v=[A-Za-z0-9_-]+)?',c['image']) or '..' in c['image']:raise ValueError('image path')
        yield row
def compile_bundle(models,out,dest):
    fragments={}
    for row in validated_entries(models):
        key=row['key'];market=row['model']['market'];path=out/'categorie'/key/'index.html';html=path.read_text()
        begin,end=marker('begin'),marker('end')
        if html.count(begin)!=1 or html.count(end)!=1:raise ValueError(f'export boundaries: {key}')
        fragment=html.split(begin,1)[1].split(end,1)[0]
        legacy=marker('hero')+row['legacyGrid']+marker('advice')+f'<div class="df-catalog-bottom-links"><a href="/offerte/?market={market}">Vedi le migliori offerte</a></div>'
        if Tokens(fragment).tokens!=Tokens(legacy).tokens:raise ValueError(f'Next/PHP DOM token mismatch: {key}')
        if '<script' in fragment.lower() or len(fragment.encode())>262144:raise ValueError('unsafe export')
        fragments[key]={'html':fragment,'sha256':H(fragment.encode())}
    raw=json.dumps({'schema':1,'renderer':'next-static-category-index-v3734','fragments':fragments},ensure_ascii=False,separators=(',',':')).encode()
    if len(raw)>2097152:raise ValueError('bundle too large')
    dest.mkdir(parents=True,exist_ok=True)
    (dest/'next-category-index-v1.json').write_bytes(raw)
    (dest/'next-category-index-v1.sha256').write_text(H(raw)+'\n')
    print(f'PASS: {len(fragments)} route variants, Next/PHP DOM tokens equal; SHA256 {H(raw)}')
if __name__=='__main__':
    p=argparse.ArgumentParser();p.add_argument('models',type=pathlib.Path);p.add_argument('out',type=pathlib.Path);p.add_argument('dest',type=pathlib.Path);a=p.parse_args();compile_bundle(a.models,a.out,a.dest)
