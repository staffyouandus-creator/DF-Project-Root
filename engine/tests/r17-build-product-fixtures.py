"""Independent golden from sanitized PHP renderer; never reads production credentials."""
import base64,gzip,hashlib,json,pathlib,shutil,subprocess,sys,tempfile
from playwright.sync_api import sync_playwright
root=pathlib.Path(sys.argv[1]).resolve();out=pathlib.Path(sys.argv[2]);script=pathlib.Path(__file__).with_name('r17-product-fixture.php')
canon='''e=>{function tree(n){const a=[...n.attributes].map(x=>[x.name,x.name==='style'?n.style.cssText:x.value]).sort((a,b)=>a[0]<b[0]?-1:a[0]>b[0]?1:0);let children=[];for(const c of n.childNodes){if(c.nodeType===1)children.push(tree(c));else if(c.nodeType===3){if(typeof children[children.length-1]==='string')children[children.length-1]+=c.textContent;else children.push(c.textContent);}}return [n.namespaceURI,n.localName,a,children]}return JSON.stringify(tree(e))}'''
fixtures=[]
with tempfile.TemporaryDirectory() as d,sync_playwright() as pw:
    copy=pathlib.Path(d)/'root';shutil.copytree(root,copy)
    local=copy/'app/config/portal-editorial.local.php';assert not local.exists(),'No private fixture allowed'
    browser=pw.chromium.launch(executable_path='/usr/bin/chromium',headless=True,args=['--no-sandbox']);page=browser.new_page();page.route('**/*',lambda route:route.abort())
    def add(lang,variant):
        x=json.loads(subprocess.check_output(['php',str(script),str(copy),lang,variant]));page.set_content(x.pop('legacy'));raw=page.locator('article.df-product-card').evaluate(canon);x['legacy_sha256']=hashlib.sha256(raw.encode()).hexdigest();fixtures.append(x)
    for lang in ['it','en','de','fr','es','nl','pl']:add(lang,'rich')
    for v in ['preview','plain','expired']:add('it',v)
    local.write_text("<?php return ['_visual'=>['shared'=>['visual_card_layout_discount'=>'image-1-right','visual_card_discount_offset'=>'12,-8','visual_card_layout_deal'=>'after-2-c2','visual_card_layout_reviews'=>'top-1-left','visual_card_layout_brand'=>'top-1-left','visual_card_layout_unit'=>'after-2-c1','visual_card_availability'=>'off']],'it'=>['card'=>['card_buy_text'=>'Apri fixture & prova']]];")
    add('it','layout');assert fixtures[-1]['model']['layout']['offset']==[12,-8] and fixtures[-1]['model']['layout']['placements']['discount']=='image-1-right' and fixtures[-1]['model']['actions']['buy_text']=='Apri fixture & prova'
    browser.close()
raw=json.dumps(fixtures,ensure_ascii=False,separators=(',',':')).encode();out.write_text(base64.b64encode(gzip.compress(raw,mtime=0)).decode()+'\n');print('PASS '+str(len(fixtures))+' PHP product card golden fixtures; '+str(len(raw))+' bytes, SHA256 '+hashlib.sha256(raw).hexdigest());print('Source SHA256:')
for p in ['app/templates/portal-product-card.php','app/services/PortalPresentationData.php','app/config/Personalization.php']:print(p,hashlib.sha256((root/p).read_bytes()).hexdigest())
