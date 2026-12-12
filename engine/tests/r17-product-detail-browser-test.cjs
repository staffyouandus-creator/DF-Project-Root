const assert=require('node:assert/strict');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const origin=process.argv[2];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin))throw Error('Loopback only');
(async()=>{
 let n=0;const ck=(value,label)=>{assert.ok(value,label);n++;};
 const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
 try{
  const context=await browser.newContext({serviceWorkers:'block'});const page=await context.newPage();const errors=[],hits=[];
  page.on('pageerror',error=>errors.push(String(error)));
  page.on('request',request=>{if(request.url().includes('/api/v1/products/detail.php'))hits.push(request.url());});
  await context.route('**/*',route=>route.request().url().startsWith(origin+'/')?route.continue():route.abort());
  const response=await page.goto(origin+'/product-detail-lab/',{waitUntil:'networkidle'});
  ck(response?.status()===200,'Product Detail static lab route');
  ck(await page.getByRole('heading',{name:'Product Detail Lab'}).count()===1,'Lab heading');
  ck(hits.length===0,'No automatic product API request');
  await page.getByLabel('ASIN',{exact:true}).fill('B000000001');
  await page.getByLabel('Marketplace',{exact:true}).selectOption('IT');
  await page.getByRole('button',{name:'Carica scheda'}).click();
  await page.getByRole('heading',{name:'Synthetic fixture'}).waitFor();
  ck(await page.getByRole('status').innerText()==='Scheda caricata · campione primario','Ready status');
  ck(hits.length===1&&hits[0].includes('market=IT')&&hits[0].includes('asin=B000000001'),'Same-origin detail API request');
  const offer=page.getByTestId('product-offer');
  ck(await offer.count()===1,'One current verified offer');
  ck(await offer.getByText('10 EUR',{exact:true}).count()===1,'Current price from snapshot');
  ck(await offer.getByText('-20%',{exact:true}).count()===1,'Verified display discount');
  ck((await offer.getByRole('link',{name:/Vai all'offerta/}).getAttribute('href'))==='https://www.amazon.it/dp/B000000001','CTA uses allowlisted marketplace URL');
  ck(await page.getByText('Storico prezzi non disponibile nello snapshot primario.',{exact:true}).count()===1,'No synthetic price history');
  ck(await page.getByText('Nessun coupon verificato disponibile nei dati correnti.',{exact:true}).count()===1,'No synthetic coupons');
  ck(await page.getByText('Non sono ancora registrate relazioni tra prodotti.',{exact:true}).count()===1,'No synthetic related products');

  await page.getByLabel('Marketplace',{exact:true}).selectOption('DE');
  await page.getByRole('button',{name:'Carica scheda'}).click();
  await page.getByText('Marketplace o sorgente non disponibile.',{exact:true}).waitFor();
  ck(hits.length===2,'Disabled market remains distinct');

  await page.getByLabel('Marketplace',{exact:true}).selectOption('IT');
  await page.getByLabel('ASIN',{exact:true}).fill('B000000002');
  await page.getByRole('button',{name:'Carica scheda'}).click();
  await page.getByText('Prodotto non presente nello snapshot primario corrente.',{exact:true}).waitFor();
  ck(hits.length===3,'Not-found result is distinct');

  await page.getByLabel('ASIN',{exact:true}).fill('bad');
  await page.getByRole('button',{name:'Carica scheda'}).click();
  await page.getByText('ASIN o risposta non valida.',{exact:true}).waitFor();
  ck(hits.length===3,'Invalid ASIN does not trigger a request');

  await page.getByLabel('ASIN',{exact:true}).fill('B000000001');
  await page.getByRole('button',{name:'Carica scheda'}).click();
  await page.getByRole('heading',{name:'Synthetic fixture'}).waitFor();
  await page.setViewportSize({width:390,height:844});
  const mobile390=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));
  ck(mobile390.scroll<=mobile390.width,'390px viewport has no horizontal overflow');
  await page.setViewportSize({width:320,height:740});
  const mobile320=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));
  ck(mobile320.scroll<=mobile320.width,'320px viewport has no horizontal overflow');
  ck(errors.length===0,'No browser runtime errors');
  console.log('PASS '+n+' Product Detail live-API browser assertions');
  await context.close();
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
