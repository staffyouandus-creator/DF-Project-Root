// Real browser against the two verified source ROOTs; no outside traffic.
const fs=require('node:fs');const path=require('node:path');
const {chromium}=require(path.join(process.cwd(),'ci/node_modules/playwright'));
(async()=>{
 const ports=process.argv.slice(2,4).map(Number),out=process.argv[4],browser=await chromium.launch({headless:true});
 const routes=['/','/categorie/','/collezioni/','/offerte/','/search/','/compare/','/blog/','/blog/?article=che-cosa-e-asin','/hub/'];
 const rows=[];
 try{
  for(const viewport of [{width:1365,height:900},{width:390,height:844}]){
   for(const route of routes){
    const snapshots=[];
    for(const port of ports){
     const context=await browser.newContext({viewport,locale:'it-IT',timezoneId:'Europe/Rome',reducedMotion:'reduce'});
     try{
      // Control only the test's random input, never production JavaScript.
      await context.addInitScript(()=>{let s=3711;Math.random=()=>{s=(Math.imul(s,1664525)+1013904223)>>>0;return s/4294967296;};});
      await context.route('**/*',r=>{const u=new URL(r.request().url());return u.hostname==='127.0.0.1'&&Number(u.port)===port?r.continue():r.abort();});
      const page=await context.newPage();const errors=[];
      page.on('pageerror',e=>errors.push(String(e.message).slice(0,200)));
      const response=await page.goto('http://127.0.0.1:'+port+route,{waitUntil:'domcontentloaded',timeout:20000});
      if(!response||response.status()!==200)throw Error('Browser HTTP error '+route);
      await page.evaluate(()=>document.fonts.ready);await page.waitForTimeout(300);
      const data=await page.evaluate(()=>({title:document.title,text:document.body.innerText,headings:[...document.querySelectorAll('h1,h2')].map(e=>e.innerText),width:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight,main:!!document.querySelector('main, [role=main]')}));
      const png=await page.screenshot({animations:'disabled',timeout:15000});
      snapshots.push({data,hash:require('node:crypto').createHash('sha256').update(png).digest('hex'),errors});
     }finally{await context.close();}
    }
    const same=JSON.stringify(snapshots[0].data)===JSON.stringify(snapshots[1].data);
    const images=snapshots[0].hash===snapshots[1].hash;
    const passed=same&&images&&snapshots.every(x=>x.errors.length===0&&x.data.text.length>200);
    rows.push({route,viewport,dom_equal:same,screenshot_equal:images,js_errors:snapshots.map(x=>x.errors),passed});
   }
  }
 }finally{
  await browser.close();fs.writeFileSync(path.join(out,'browser-report.json'),JSON.stringify({rows,passed:rows.filter(x=>x.passed).length,total:rows.length,release_certified:false},null,2)+'\n');
 }
 if(rows.length!==routes.length*2||rows.some(x=>!x.passed))throw Error('Full ROOT browser parity gate failed');
 console.log('PASS '+rows.length+' desktop/mobile browser comparisons');
})().catch(e=>{console.error(e);process.exit(1)});
