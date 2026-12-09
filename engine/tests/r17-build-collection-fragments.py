"""Extract actual Next static export; require independent PHP byte hashes."""
import hashlib,json,pathlib,re,sys,html
from html.parser import HTMLParser
def sha(s):return hashlib.sha256(s.encode('utf-8')).hexdigest()
def esc(s):return html.escape(s,quote=True).replace('&#x27;','&#039;')
class Collection(HTMLParser):
 def __init__(self):super().__init__(convert_charrefs=True);self.stack=[];self.out=[];self.n=0;self.groups=0;self.ended=False
 def handle_starttag(self,tag,attrs):
  if self.ended:raise ValueError('extra root')
  a=dict(attrs);c=a.get('class','');parent=self.stack[-1] if self.stack else None
  allowed={('div','df-collection-index'):(None,['class']),('section','df-collection-index-group'):(('div','df-collection-index'),['class']),('header','section-header df-portal-section-header df-catalog-group-heading motion-item is-visible'):(('section','df-collection-index-group'),['class']),('span','section-kicker'):(('header','section-header df-portal-section-header df-catalog-group-heading motion-item is-visible'),['class']),('h2',''):(('header','section-header df-portal-section-header df-catalog-group-heading motion-item is-visible'),[]),('span','colored-line'):(('header','section-header df-portal-section-header df-catalog-group-heading motion-item is-visible'),['class','aria-hidden']),('p','section-description'):(('header','section-header df-portal-section-header df-catalog-group-heading motion-item is-visible'),['class']),('div','df-collection-index-links'):(('section','df-collection-index-group'),['class']),('a','df-collection-photo-card'):(('div','df-collection-index-links'),['class','href']),('img','df-collection-thumb'):(('a','df-collection-photo-card'),['class','src','alt','loading','decoding']),('span','df-collection-photo-copy'):(('a','df-collection-photo-card'),['class']),('strong',''):(('span','df-collection-photo-copy'),[]),('small',''):(('span','df-collection-photo-copy'),[])}
  k=(tag,c)
  if len(a)!=len(attrs) or k not in allowed or parent!=allowed[k][0] or set(a)!=set(allowed[k][1]):raise ValueError(('unexpected element',k,parent,a))
  if c=='colored-line' and a['aria-hidden']!='true':raise ValueError('aria')
  if tag=='section':self.groups+=1
  if tag=='a':
   if not re.fullmatch(r'/collezioni/[a-z0-9-]+/',a['href']):raise ValueError('link')
   self.n+=1
  if tag=='img' and (not re.fullmatch(r'/assets/img/portal/collection-editorial/[a-z0-9-]+\.webp',a['src']) or a['alt'] or a['loading']!='lazy' or a['decoding']!='async'):raise ValueError('image')
  self.out.append('<'+tag+''.join(' '+x+'="'+esc(a[x])+'"' for x in allowed[k][1])+'>')
  if tag!='img':self.stack.append(k)
 def handle_startendtag(self,tag,attrs):
  if tag!='img':raise ValueError('void tag')
  self.handle_starttag(tag,attrs)
 def handle_endtag(self,tag):
  if not self.stack or self.stack.pop()[0]!=tag:raise ValueError('unbalanced markup')
  self.out.append('</'+tag+'>');self.ended=not self.stack
 def handle_data(self,data):
  if not self.stack or self.stack[-1] not in [('span','section-kicker'),('h2',''),('p','section-description'),('strong',''),('small','')]:raise ValueError('unexpected text')
  self.out.append(esc(data))
 def handle_comment(self,data):raise ValueError('unexpected comment')
 def handle_decl(self,decl):raise ValueError('unexpected declaration')
 def handle_pi(self,data):raise ValueError('unexpected processing instruction')
def build(export,models):
 source=pathlib.Path(export).read_text();data=json.loads(pathlib.Path(models).read_text());fragments={}
 for lang,model in data.items():
  pattern=r'<div data-collection-locale="'+re.escape(lang)+r'">(.*?)</div></div>(?=<div data-collection-locale=|</main>)'
  matches=re.findall(pattern,source,re.S)
  if len(matches)!=1:raise ValueError(('missing/duplicate section',lang,len(matches)))
  p=Collection();p.feed(matches[0]+'</div>');p.close();markup=''.join(p.out)
  if not p.ended or p.stack or p.groups!=4 or p.n!=28 or sha(markup)!=model['legacy_html_sha256']:raise ValueError(('legacy byte parity failed',lang,p.n,sha(markup),model['legacy_html_sha256']))
  fragments[model['input_sha256']]={'html':markup,'sha256':sha(markup)}
 if len(fragments)!=7:raise ValueError('incomplete locale coverage')
 return {'schema':1,'renderer':'next-static-collection-index-v1','fragments':fragments}
if __name__=='__main__':
 bundle=build(sys.argv[1],sys.argv[2]);raw=(json.dumps(bundle,ensure_ascii=False,separators=(',',':'))+'\n').encode();pathlib.Path(sys.argv[3]).write_bytes(raw)
 print('PASS 7 exact byte-parity Next collection-index fragments (196 cards, 28 groups)')
 print('R17_COLLECTION_FRAGMENTS_SHA256='+hashlib.sha256(raw).hexdigest())
