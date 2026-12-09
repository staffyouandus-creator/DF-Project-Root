"""Extract the static Next server-component HTML, not PHP markup, after build.
Only the legacy category-grid element vocabulary is permitted. Legacy serialization
of entities/void elements is deterministic; SHA256 must match the independent PHP golden.
"""
import hashlib,json,pathlib,re,sys,html,zlib,base64
from html.parser import HTMLParser

def sha(s):return hashlib.sha256(s.encode('utf-8')).hexdigest()
def esc(s):return html.escape(s,quote=True).replace('&#x27;','&#039;')
class Grid(HTMLParser):
 def __init__(self):super().__init__(convert_charrefs=True);self.stack=[];self.out=[];self.n=0;self.ended=False
 def handle_starttag(self,tag,attrs):
  if self.ended:raise ValueError('extra root')
  a=dict(attrs)
  if len(a)!=len(attrs):raise ValueError('duplicate attributes')
  parent=self.stack[-1] if self.stack else None
  allowed={'div':(None,['class']),'a':('div',['class','href','aria-label']),'img':('a',['src','alt','loading','decoding']),'span':('a',['class'])}
  if tag not in allowed or parent!=allowed[tag][0] or set(a)!=set(allowed[tag][1]):raise ValueError(('unexpected element',tag,parent,a))
  if tag=='div' and a['class']!='df-category-grid df-catalog-category-grid':raise ValueError('grid class')
  if tag=='a':
   if a['class']!='df-category-card' or not re.fullmatch(r'/categorie/[a-z0-9-]+/\?market=(IT|DE|FR|ES|UK|NL|PL)',a['href']):raise ValueError('card link')
   self.n+=1
  if tag=='img' and (not a['src'].startswith('/assets/img/portal/') or a['alt']!='' or a['loading']!='lazy' or a['decoding']!='async'):raise ValueError('image attributes')
  if tag=='span' and a['class']!='df-category-label':raise ValueError('label class')
  self.out.append('<'+tag+''.join(' '+k+'="'+esc(a[k])+'"' for k in allowed[tag][1])+'>')
  if tag!='img':self.stack.append(tag)
 def handle_startendtag(self,tag,attrs):
  if tag!='img':raise ValueError('unexpected self closing tag')
  self.handle_starttag(tag,attrs)
 def handle_endtag(self,tag):
  if not self.stack or self.stack.pop()!=tag:raise ValueError('unbalanced markup')
  self.out.append('</'+tag+'>');self.ended=not self.stack
 def handle_data(self,data):
  if not self.stack or self.stack[-1]!='span':raise ValueError('unexpected text')
  self.out.append(esc(data))
 def handle_comment(self,data):raise ValueError('unexpected comment')
 def handle_decl(self,decl):raise ValueError('unexpected declaration')
 def handle_pi(self,data):raise ValueError('unexpected processing instruction')

def build(export,models):
 source=pathlib.Path(export).read_text();data=json.loads(pathlib.Path(models).read_text());fragments={}
 for lang,model in data.items():
  pattern=r'<section data-prepublication-locale="'+re.escape(lang)+r'">(.*?)</section>'
  matches=re.findall(pattern,source,re.S)
  if len(matches)!=1:raise ValueError(('missing/duplicate section',lang,len(matches)))
  g=Grid();g.feed(matches[0]);g.close();markup=''.join(g.out)
  if not g.ended or g.stack or g.n!=len(model['cards']) or sha(markup)!=model['legacy_html_sha256']:raise ValueError(('legacy byte parity failed',lang,g.n,sha(markup),model['legacy_html_sha256']))
  key=model['input_sha256'];fragments[key]={'html':markup,'sha256':sha(markup)}
 if len(fragments)!=7:raise ValueError('incomplete locale coverage')
 return {'schema':1,'renderer':'next-static-category-grid-v1','fragments':fragments}
if __name__=='__main__':
 bundle=build(sys.argv[1],sys.argv[2]);raw=(json.dumps(bundle,ensure_ascii=False,separators=(',',':'))+'\n').encode();pathlib.Path(sys.argv[3]).write_bytes(raw)
 print('PASS 7 exact byte-parity Next static category-grid fragments (252 cards)')
 print('R17_FRAGMENTS_SHA256='+hashlib.sha256(raw).hexdigest())
 packed=base64.b64encode(zlib.compress(raw,9)).decode()
 for n in range(0,len(packed),1000):print('R17_FRAGMENTS_B64_%03d='%(n//1000)+packed[n:n+1000])
