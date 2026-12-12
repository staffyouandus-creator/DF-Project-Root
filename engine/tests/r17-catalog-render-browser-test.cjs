const assert=require('node:assert/strict');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const golden=require('./fixtures/category-grid-golden.json');
const origin=process.argv[2];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin))throw Error('Loopback only');
(async()=>{
 let n=0;const ck=(x,msg)=>{assert.ok(x,msg);n++};
 const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
 try{
  const ctx=await browser.newContext({serviceWorkers:'block'});const page=await ctx.newPage();await page.clock.install();let hits=[],errors=[];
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
  // Multi-offer response is synthesized from the actual validated PHP wire shape.
  // Intercept this single loopback response only; all filters must stay local.
  await page.getByLabel('Slug').selectOption('elettronica');
  await page.route(pattern,async route=>{
   const response=await route.fetch();const data=await response.json();
   assert.equal(data.status,'ready');assert.equal(data.count,1);
   const item=data.offers[0];
   data.offers=Array.from({length:15},(_,i)=>{const asin='B'+String(i+1).padStart(9,'0');return {...item,id:asin,asin,rank:i+1,title:(i%2?'Caffè':'Tè')+' '+String(i+1).padStart(2,'0'),brand:i===14?null:(i%2?'Acme':'Beta'),price_amount:15-i,price:(15-i)+' EUR',discount:i%2?'-20%':'',discount_pct:i%2?20:0,review_rating:i%2?4.5:null,url:'https://www.amazon.it/dp/'+asin};});
   data.count=data.offers.length;await route.fulfill({response,json:data});
  });
  await read();await page.getByText('ready · 15 offerte',{exact:true}).waitFor();
  const projection=page.getByTestId('catalog-projection');const initialHits=hits.length;
  ck(await list.locator('li').count()===12&&await projection.innerText()==='12 di 15 risultati filtrati · 15 offerte nel campione','Initial progressive view');
  await page.getByRole('button',{name:'Mostra altri risultati'}).click();ck(await list.locator('li').count()===15,'Reveal remaining cached offers');
  const cards=list.getByTestId('catalog-offer-card');
  ck(await cards.count()===15,'Render all validated offers as cards');
  ck(await cards.nth(14).getByTestId('catalog-offer-brand').count()===0,'Do not infer missing brand');
  ck(await cards.first().getByTestId('catalog-offer-image').getAttribute('loading')==='lazy','Lazy load product images');
  ck((await cards.first().getByTestId('catalog-offer-cta').getAttribute('href'))?.startsWith('https://www.amazon.it/dp/'),'CTA uses validated marketplace URL');
  ck(await cards.first().getAttribute('data-verified')==='true','Render only verified cards');

  await page.getByLabel('Marca',{exact:true}).selectOption('acme');ck(await list.locator('li').count()===7,'Brand filter');
  await page.getByLabel('Cerca nel campione').fill('CAFFE 02');ck(await list.locator('li').count()===1&&await list.locator('li').first().innerText().then(s=>s.includes('Caffè 02')),'Accent-insensitive search');
  await page.getByLabel('Cerca nel campione').fill('not found');ck(await list.count()===0&&await page.getByText('Nessun risultato corrisponde ai filtri locali.').count()===1,'Filtered empty state');
  await page.getByRole('button',{name:'Azzera filtri'}).click();ck(await list.locator('li').count()===12,'Reset filters and page');
  await page.getByLabel('Ordina per').selectOption('price_asc');ck((await list.locator('li').first().innerText()).includes('Tè 15'),'Price sort');
  await page.getByLabel('Solo sconti verificati').check();ck(await list.locator('li').count()===7,'Discount-only filter');
  ck(hits.length===initialHits,'No API reads from projection controls');
  const persisted=new URL(page.url());
  ck(persisted.searchParams.get('sort')==='price_asc'&&persisted.searchParams.get('discount')==='1'&&!persisted.searchParams.has('q')&&!persisted.searchParams.has('brand'),'Filter state encoded in URL');
  await page.reload({waitUntil:'networkidle'});
  ck(await status.innerText()==='Nessuna lettura eseguita','Reload does not trigger a catalog request');
  await read();await page.getByText('ready · 15 offerte',{exact:true}).waitFor();
  await page.getByText('7 di 7 risultati filtrati · 15 offerte nel campione',{exact:true}).waitFor();
  ck(await list.locator('li').count()===7&&await page.getByLabel('Ordina per').inputValue()==='price_asc'&&await page.getByLabel('Solo sconti verificati').isChecked(),'Filter state restored from URL after reload');
  const afterReloadHits=hits.length;
  await page.setViewportSize({width:390,height:844});
  const mobile390=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,toolbar:document.querySelector('[class*="filters"]')?.getBoundingClientRect().width,columns:getComputedStyle(document.querySelector('ol[aria-label="Campione primario validato"]')).gridTemplateColumns.split(' ').length}));
  ck(mobile390.scroll<=mobile390.width,'Mobile 390px has no horizontal overflow');
  ck(mobile390.toolbar!==undefined&&mobile390.toolbar<=mobile390.width,'Mobile filter toolbar fits viewport');
  ck(mobile390.columns===2,'Mobile catalog uses two columns');
  await page.setViewportSize({width:320,height:740});
  const mobile320=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth,columns:getComputedStyle(document.querySelector('ol[aria-label="Campione primario validato"]')).gridTemplateColumns.split(' ').length}));
  ck(mobile320.scroll<=mobile320.width,'Narrow mobile 320px has no horizontal overflow');
  ck(mobile320.columns===1,'Narrow mobile catalog switches to one column');
  await page.clock.fastForward(3302000);
  await page.getByText('Lettura non riuscita: expired',{exact:true}).waitFor();
  ck(await list.count()===0,'Expired snapshot no longer displayed');
  ck(hits.length===afterReloadHits,'Expiry does not trigger API or provider reads');
  await page.unroute(pattern);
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
