const assert=require('node:assert/strict');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const origin=process.argv[2];if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin))throw Error('Loopback only');
(async()=>{
 let n=0;const ck=(value,label)=>{assert.ok(value,label);n++;};
 const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
 try{
  const context=await browser.newContext({serviceWorkers:'block'});
  const page=await context.newPage();const errors=[];
  page.on('pageerror',error=>errors.push(String(error)));
  await context.route('**/*',route=>route.request().url().startsWith(origin+'/')?route.continue():route.abort());
  const response=await page.goto(origin+'/product-detail-lab/',{waitUntil:'networkidle'});
  ck(response?.status()===200,'Product Detail static lab route');
  ck(await page.getByRole('heading',{name:'Smartphone Demo — 256 GB'}).count()===1,'Canonical product title');
  ck(await page.getByRole('heading',{name:'Offerte disponibili'}).count()===1,'Offers section');
  const verified=page.locator('article').filter({hasText:'Amazon.it'});
  ck(await verified.getByRole('link',{name:/Vai all'offerta/}).count()===1,'Verified offer has marketplace CTA');
  const unverified=page.locator('article').filter({hasText:'Partner dimostrativo'});
  ck(await unverified.getByRole('link').count()===0,'Unverified offer has no CTA');
  ck(await unverified.getByText('Link non attivato: offerta non verificata.').count()===1,'Unverified offer explains disabled CTA');
  ck(await page.getByRole('img',{name:'Grafico sintetico dello storico prezzi'}).count()===1,'Price history chart');
  const verifiedCoupon=page.locator('article').filter({hasText:'DEMO10'});
  ck(await verifiedCoupon.getByRole('link',{name:'Apri il prodotto'}).count()===1,'Verified coupon has CTA');
  const unverifiedCoupon=page.locator('article').filter({hasText:'CHECK-ME'});
  ck(await unverifiedCoupon.getByRole('link').count()===0,'Unverified coupon has no CTA');
  ck(await page.getByRole('heading',{name:'Prodotti simili'}).count()===1,'Related products section');
  ck(await page.locator('article').filter({hasText:'Smartphone Demo — 128 GB'}).count()===1,'Related product card');
  await page.setViewportSize({width:390,height:844});
  const mobile390=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));
  ck(mobile390.scroll<=mobile390.width,'390px viewport has no horizontal overflow');
  await page.setViewportSize({width:320,height:740});
  const mobile320=await page.evaluate(()=>({width:innerWidth,scroll:document.documentElement.scrollWidth}));
  ck(mobile320.scroll<=mobile320.width,'320px viewport has no horizontal overflow');
  ck(errors.length===0,'No browser runtime errors');
  console.log('PASS '+n+' Product Detail browser assertions');
  await context.close();
 }finally{await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
