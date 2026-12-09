const assert=require('node:assert/strict');
const fs=require('node:fs');const crypto=require('node:crypto');const zlib=require('node:zlib');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const raw=zlib.gunzipSync(Buffer.from(fs.readFileSync(__dirname+'/fixtures/product-fixtures.json.gz.b64','utf8'),'base64'));
assert.equal(crypto.createHash('sha256').update(raw).digest('hex'),'8c6dedc71945666a1a675c9a2eee0526691187b4caaf87741b47c4d4383796ae');
const fixtures=JSON.parse(raw);assert.equal(fixtures.length,11);
const origin=process.argv[2];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin))throw Error('Loopback only');
const canon=e=>{function tree(n){const a=[...n.attributes].map(x=>[x.name,x.name==='style'?n.style.cssText:x.value]).sort((a,b)=>a[0]<b[0]?-1:a[0]>b[0]?1:0);let children=[];for(const c of n.childNodes){if(c.nodeType===1)children.push(tree(c));else if(c.nodeType===3){if(typeof children[children.length-1]==='string')children[children.length-1]+=c.textContent;else children.push(c.textContent);}}return [n.namespaceURI,n.localName,a,children]}return JSON.stringify(tree(e))};
(async()=>{let n=0;const ck=(b,label)=>{assert.ok(b,label);n++};const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
try{const ctx=await browser.newContext({serviceWorkers:'block'});await ctx.route('**/*',r=>r.request().url().startsWith(origin+'/')?r.continue():r.abort());const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(String(e)));page.on('console',m=>{if(m.type()==='error'&&/hydration|react/i.test(m.text()))errors.push(m.text())});
const compare=async(p,f)=>{const card=p.locator('[data-product-case="'+f.id+'"] > article.df-product-card');await card.waitFor();const val=await card.evaluate(canon);const hash=crypto.createHash('sha256').update(val).digest('hex');assert.equal(hash,f.legacy_sha256,'PHP DOM parity '+f.id);n++;ck(await p.locator('[data-product-case] article.df-product-card').count()===1,'one card');};
const staticCtx=await browser.newContext({javaScriptEnabled:false,serviceWorkers:'block'});await staticCtx.route('**/*',r=>r.request().url().startsWith(origin+'/')?r.continue():r.abort());const staticPage=await staticCtx.newPage();ck((await staticPage.goto(origin+'/product-lab/')).status()===200,'static exported route');await compare(staticPage,fixtures[0]);await staticCtx.close();
ck((await page.goto(origin+'/product-lab/',{waitUntil:'networkidle'})).status()===200,'client route');
for(const [i,f] of fixtures.entries()){await page.getByLabel('Scenario').selectOption(String(i));await compare(page,f);}
ck((await page.goto(origin+'/product-bridge-lab/',{waitUntil:'networkidle'})).status()===200,'bridge export');
for(const [i,f] of fixtures.entries()){
 await page.getByLabel('Scenario').selectOption(String(i));
 const reference=page.locator('[data-reference] > article.df-product-card');
 const refHash=crypto.createHash('sha256').update(await reference.evaluate(canon)).digest('hex');
 assert.equal(refHash,f.legacy_sha256,'independent PHP golden '+f.id);n++;
 await page.getByRole('button',{name:'Render equivalent'}).click();
 ck(await page.locator('output').getAttribute('data-result')==='replaced','equivalent React replacement');
 const result=page.locator('[data-handoff] > article.df-product-card');
 assert.equal(crypto.createHash('sha256').update(await result.evaluate(canon)).digest('hex'),f.legacy_sha256,'handoff preserves PHP golden '+f.id);n++;
 await page.getByRole('button',{name:'Reject mismatch'}).click();
 ck(await page.locator('output').getAttribute('data-result')==='retained'&&await result.getAttribute('data-fixture-mismatch')==='true','mismatch leaves original unchanged');
}
ck(errors.length===0,'no hydration or runtime errors: '+errors.join(';'));console.log('PASS '+n+' product rendering browser assertions; 11 PHP-derived cases, static HTML and dynamic React selection');await ctx.close();
}finally{await browser.close()}})().catch(e=>{console.error(e);process.exitCode=1});
