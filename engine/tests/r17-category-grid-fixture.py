"""Generate view-model and independent HTML golden from the R17 R2 PHP renderer."""
import json, pathlib, subprocess, sys
from html.parser import HTMLParser
class Grid(HTMLParser):
 def __init__(self):super().__init__(convert_charrefs=True);self.cards=[];self.card=None;self.label=False
 def handle_starttag(self,tag,attrs):
  a=dict(attrs)
  if tag=='a' and a.get('class')=='df-category-card':self.card={'href':a['href'],'ariaLabel':a['aria-label'],'image':'','label':''}
  if self.card is not None and tag=='img':self.card['image']=a['src']
  if self.card is not None and tag=='span' and a.get('class')=='df-category-label':self.label=True
 def handle_data(self,data):
  if self.label:self.card['label']+=data
 def handle_endtag(self,tag):
  if tag=='span':self.label=False
  if tag=='a' and self.card is not None:self.cards.append(self.card);self.card=None
root=pathlib.Path(sys.argv[1]);out=pathlib.Path(sys.argv[2]);out.mkdir(parents=True,exist_ok=True)
fixtures={};golden={}
for lang in ['it','de','fr','es','en','nl','pl']:
 html=subprocess.check_output(['php',str(pathlib.Path(__file__).with_suffix('.php')),str(root.resolve()),lang],text=True)
 p=Grid();p.feed(html);assert len(p.cards)==36 and all(all(c.values()) for c in p.cards),lang
 fixtures[lang]=p.cards;golden[lang]=html
(out/'category-grid-data.json').write_text(json.dumps(fixtures,ensure_ascii=False,separators=(',',':'))+'\n')
(out/'category-grid-golden.json').write_text(json.dumps(golden,ensure_ascii=False,separators=(',',':'))+'\n')
print('PASS 252 source-derived category tiles, 7 locale/market pairs')
