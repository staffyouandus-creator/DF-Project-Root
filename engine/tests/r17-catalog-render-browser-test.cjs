const assert=require('node:assert/strict');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const golden=require('./fixtures/category-grid-golden.json');
const origin=process.argv[2];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin))throw Error('Loopback only');
(async()=>{
 let n=0;const ck=(x,msg)=>{assert.ok(x,msg);n++};
 const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
 try{
  const ctx=await browser.newContext({serviceWorkers:'block'});const page=await ctx.newPage();let hits=[],errors=[];
  page.on('pageerror',e=>errors.push(String(e)));page.on('request',req=>{if(req.url().includes('/api/v1/catalog/snapshot.php'))hits.push(req.url());});
  await ctx.route('**/*',route=>route.request().url().startsWith(origin+'/')?route.continue():route.abort());
  ck((await page.goto(origin+'/catalog-lab/',{waitUntil:'networkidle'})).status()===200,'catalog export');
  const read=()=>page.getByRole('button',{name:'Verifica catalogo locale'}).click();const status=page.getByRole('status');const list=page.getByRole('list',{name:'Campione primario validato'});
  ck(await status.innerText()==='Nessuna lettura eseguita'&&hits.length===0,'no automatic read');
  await read();await page.getByText('Synthetic category',{exact:true}).waitFor();ck(await status.innerText()==='ready · 1 offerte','category ready');ck(hits.length===1&&hits[0].endsWith('market=IT&kind=category&slug=elettronica'),'real category request');
  await page.getByLabel('Tipo').selectOption('collection');ck(await list.count()===0&&hits.length===1,'clear without fetch');await read();await page.getByText('Synthetic collection',{exact:true}).waitFor();ck(await status.innerText()==='ready · 1 offerte','collection ready');ck(hits.length===2&&hits[1].endsWith('market=IT&kind=collection&slug=offerte-top'),'real collection request');
  await page.getByLabel('Tipo').selectOption('category');await page.getByLabel('Slug').selectOption('moda');await read();await page.getByText('empty · 0 offerte',{exact:true}).waitFor();ck(await list.count()===0,'empty distinct');
  await page.getByLabel('Slug').selectOption('casa');await read();await page.getByText('unavailable · 0 offerte',{exact:true}).waitFor();ck(await list.count()===0,'503 distinct');
  await page.getByLabel('Marketplace').selectOption('DE');await page.getByLabel('Slug').selectOption('elettronica');await read();await page.getByText('disabled · 0 offerte',{exact:true}).waitFor();ck(await list.count()===0,'disabled distinct');
  await page.getByLabel('Marketplace').selectOption('IT');let release,arrive;const pending=new Promise(r=>release=r);const entered=new Promise(r=>arrive=r);
  const pattern='**/api/v1/catalog/snapshot.php?market=IT&kind=category&slug=elettronica';
  await page.route(pattern,async route=>{arrive();await pending;await route.continue().catch(()=>{});});await read();await entered;
  await page.getByLabel('Slug').selectOption('moda');release();await page.unroute(pattern);await read();await page.getByText('empty · 0 offerte',{exact:true}).waitFor();ck(await list.count()===0&&await status.innerText()==='empty · 0 offerte','selection change cancels old read');
  ck((await page.goto(origin+'/render-lab/',{waitUntil:'networkidle'})).status()===200,'render export');
  for(const [lang,html] of Object.entries(golden)){
   const result=await page.evaluate(({lang,html})=>{const actual=document.querySelector(`[data-fixture-locale="${lang}"] > .df-category-grid`);const expected=new DOMParser().parseFromString(html,'text/html').body.firstElementChild;
    function tree(e){return [e.tagName,[...e.attributes].map(a=>[a.name,a.value]).sort((a,b)=>a[0].localeCompare(b[0])),[...e.childNodes].map(n=>n.nodeType===1?tree(n):n.textContent)];}
    return {match:!!actual&&JSON.stringify(tree(actual))===JSON.stringify(tree(expected)),count:actual?.querySelectorAll('a.df-category-card').length};},{lang,html});
   ck(result.match&&result.count===36,`DOM parity ${lang}`);
  }
  ck(errors.length===0,'no page error');console.log(`PASS ${n} catalog/render browser assertions; 252 PHP-derived tiles across 7 locale pairs`);await ctx.close();
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
