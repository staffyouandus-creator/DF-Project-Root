const assert=require('node:assert/strict');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const origin=process.argv[2];
if(!/^http:\/\/127\.0\.0\.1:\d+$/.test(origin))throw Error('Loopback only');
(async()=>{
 let n=0;const ck=(x,msg)=>{assert.ok(x,msg);n++};
 const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
 try{
 const ctx=await browser.newContext({serviceWorkers:'block'});
 let hits=[];let errors=[];const page=await ctx.newPage();
 page.on('pageerror',e=>errors.push(String(e)));
 await ctx.route('**/*',route=>route.request().url().startsWith(origin+'/')?route.continue():route.abort());
 page.on('request',req=>{if(req.url().includes('/api/v1/home/offers.php'))hits.push(req.url())});
 const response=await page.goto(origin+'/',{waitUntil:'networkidle'});ck(response.status()===200,'static export serves');
 ck(await page.getByText('Nessuna lettura eseguita').isVisible(),'no initial call');ck(hits.length===0,'no automatic API call');
 await page.getByRole('button',{name:'Verifica API locale'}).click();
 await page.getByText('Synthetic fixture',{exact:true}).waitFor();
 ck(await page.getByRole('status').innerText()==='ready · 1 offerte','valid response');
 ck(await page.getByRole('list',{name:'Offerte validate'}).isVisible(),'actual validated product rendered');
 ck(hits.length===1&&hits[0].endsWith('?market=IT'),'one Italian read');
 await page.getByRole('combobox').selectOption('DE');
 ck(await page.getByText('Nessuna lettura eseguita').isVisible(),'old data cleared');
 ck(await page.getByRole('list',{name:'Offerte validate'}).count()===0,'no previous market leakage');
 ck(hits.length===1,'switch does not auto-fetch');
 await page.getByRole('button',{name:'Verifica API locale'}).click();
 await page.getByText('disabled · 0 offerte',{exact:true}).waitFor();
 ck(hits.length===2&&hits[1].endsWith('?market=DE'),'disabled market response');
 ck(errors.length===0,'no page error');
 console.log(`PASS ${n} Next App Router browser assertions with real PHP endpoint`);
 await ctx.close();
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
