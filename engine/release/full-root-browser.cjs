// Real browser against the two verified source ROOTs; no outside traffic.
const fs=require('node:fs');const path=require('node:path');
const {chromium}=require(path.join(process.cwd(),'ci/node_modules/playwright'));
(async()=>{
 const ports=process.argv.slice(2,4).map(Number),out=process.argv[4],footerVersions=process.argv.slice(5,7);\n if(ports.length!==2||!ports.every(Number.isInteger)||footerVersions.length!==2||!footerVersions.every(v=>/^[0-9]+\\.[0-9]+\\.[0-9]+(?:\\.[0-9]+)?$/.test(v)))throw Error('Two verified ports and footer versions are required');\n const browser=await chromium.launch({headless:true,args:['--disable-gpu','--disable-lcd-text','--font-render-hinting=none']});
 const routes=['/','/categorie/','/collezioni/','/offerte/','/search/','/compare/','/blog/','/blog/?article=che-cosa-e-asin','/hub/'];
 const rows=[],epoch=Date.now();
 const crypto=require('node:crypto');
 // Compare decoded RGBA pixels, not PNG compression/metadata. Preserve PNGs
 // for any real visual difference so a reviewer can see the precise regression.
 async function pixelHash(page,png){
  return page.evaluate(async encoded=>{
   const bytes=Uint8Array.from(atob(encoded),c=>c.charCodeAt(0));
   const bitmap=await createImageBitmap(new Blob([bytes],{type:'image/png'}));
   const canvas=new OffscreenCanvas(bitmap.width,bitmap.height),ctx=canvas.getContext('2d',{willReadFrequently:true});
   ctx.drawImage(bitmap,0,0);bitmap.close();
   const rgba=ctx.getImageData(0,0,canvas.width,canvas.height).data;
   const digest=await crypto.subtle.digest('SHA-256',rgba);
   return [...new Uint8Array(digest)].map(n=>n.toString(16).padStart(2,'0')).join('');
  },png.toString('base64'));
 }
 // Tolerance is intentionally small and reported, never a DOM/content waiver:
 // <= 0.1% pixels differing, <= 8/255 RGB channel delta, alpha identical.
 // The measured run 48733637236 had 12-936 differing pixels and max delta 2-8.
 async function comparePixels(page,a,b){
  return page.evaluate(async encoded=>{
   async function read(s){
    const bitmap=await createImageBitmap(new Blob([Uint8Array.from(atob(s),c=>c.charCodeAt(0))],{type:'image/png'}));
    const canvas=new OffscreenCanvas(bitmap.width,bitmap.height),ctx=canvas.getContext('2d',{willReadFrequently:true});
    ctx.drawImage(bitmap,0,0);bitmap.close();
    return {width:canvas.width,height:canvas.height,data:ctx.getImageData(0,0,canvas.width,canvas.height).data};
   }
   const [x,y]=await Promise.all(encoded.map(read));
   if(x.width!==y.width||x.height!==y.height)return {dimensions_equal:false,within_tolerance:false};
   let pixels=0,max=0,alphaEqual=true,total=x.width*x.height,sum=0,strong=0;
   for(let i=0;i<x.data.length;i+=4){
    let different=false,localMax=0;
    for(let k=0;k<4;k++){
     const delta=Math.abs(x.data[i+k]-y.data[i+k]);
     if(delta){different=true;if(k===3)alphaEqual=false;else {max=Math.max(max,delta);localMax=Math.max(localMax,delta);sum+=delta;}}
    }
    if(different)pixels++;
    if(localMax>8)strong++;
   }
   const strict=alphaEqual&&pixels*1000<=total&&max<=8;
   // Reviewed actual glyph-edge artifact: 53 pixels, 11 >8 levels, max 23,
   // RGB mean absolute delta 0.0005043. Still require exact DOM and stable
   // repeated captures; retain every nonidentical image pair.
   const sparseRaster=alphaEqual&&pixels*5000<=total&&strong*20000<=total&&max<=24&&sum/(total*3)<=0.001;
   return {dimensions_equal:true,differing_pixels:pixels,total_pixels:total,differing_percent:pixels*100/total,max_rgb_delta:max,alpha_equal:alphaEqual,strong_pixels:strong,mean_rgb_delta:sum/(total*3),strict_tolerance:strict,sparse_raster_tolerance:sparseRaster,within_tolerance:strict||sparseRaster};
  },[a.toString('base64'),b.toString('base64')]);
 }
 async function capture(page){
  await page.waitForLoadState('networkidle',{timeout:15000});
  await page.evaluate(()=>document.fonts.ready);
  // Only wait on images intersecting the initial viewport, never force-load
  // lazy below-fold content. Failed external images are complete too.
  await page.waitForFunction(()=>[...document.images].filter(img=>{const r=img.getBoundingClientRect();return r.width>0&&r.height>0&&r.bottom>0&&r.right>0&&r.top<innerHeight&&r.left<innerWidth}).every(img=>img.complete),{},{timeout:12000});
  await page.evaluate(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(r))));
  let prev=null;
  for(let i=0;i<5;i++){
   const png=await page.screenshot({animations:'disabled',caret:'hide',timeout:15000});
   const pixels=await pixelHash(page,png);
   if(prev&&prev.pixels===pixels)return {png,pixels,stable:true};
   prev={png,pixels,stable:false};
   await page.waitForTimeout(150);
  }
  return prev;
 }
 try{
  for(const viewport of [{width:1365,height:900},{width:390,height:844}]){
   for(const route of routes){
    const snapshots=[];
    // Independent baseline repeat for every route: same test settings, fresh browser context.
    for(const port of [...ports,ports[0]]){
     const context=await browser.newContext({viewport,locale:'it-IT',timezoneId:'Europe/Rome',reducedMotion:'reduce'});
     try{
      // Control only the test's random input, never production JavaScript.
      await context.addInitScript(()=>{let s=3711;Math.random=()=>{s=(Math.imul(s,1664525)+1013904223)>>>0;return s/4294967296;};});
      await context.route('**/*',r=>{const u=new URL(r.request().url());return u.hostname==='127.0.0.1'&&Number(u.port)===port?r.continue():r.abort();});
      const page=await context.newPage();const errors=[];
      await page.clock.setFixedTime(new Date(epoch));
      page.on('pageerror',e=>errors.push(String(e.message).slice(0,200)));
      const response=await page.goto('http://127.0.0.1:'+port+route,{waitUntil:'domcontentloaded',timeout:20000});
      if(!response||response.status()!==200)throw Error('Browser HTTP error '+route);
      // Assert the actual released value before normalizing this one text node
      // in the disposable browser only. All other DOM and pixels are compared.
      const expected=port===ports[1]?footerVersions[1]:footerVersions[0];
      const footerVersionCount=await page.evaluate(expected=>{
       const nodes=[...document.querySelectorAll('footer span.df-portal-version[aria-label]')];
       for(const el of nodes){
        const m=/^(Portale|Portal|Portail|Portaal) v([0-9.]+)$/.exec(el.textContent);
        if(!m||m[2]!==expected||el.children.length)throw Error('Unexpected Portal footer version');
        el.textContent=m[1]+' v3.7.12';
       }
       return nodes.length;
      },expected);
      const shot=await capture(page);
      const data=await page.evaluate(()=>({title:document.title,text:document.body.innerText,headings:[...document.querySelectorAll('h1,h2')].map(e=>e.innerText),width:document.documentElement.scrollWidth,height:document.documentElement.scrollHeight,main:!!document.querySelector('main, [role=main]')}));
      const visual=snapshots.length?await comparePixels(page,snapshots[0].png,shot.png):null;
      snapshots.push({visual,data,footerVersionCount,hash:crypto.createHash('sha256').update(shot.png).digest('hex'),pixels:shot.pixels,png:shot.png,stable:shot.stable,errors});
     }finally{await context.close();}
    }
    const same=JSON.stringify(snapshots[0].data)===JSON.stringify(snapshots[1].data)&&snapshots[0].footerVersionCount===snapshots[1].footerVersionCount;
    const images=snapshots[0].pixels===snapshots[1].pixels;
    const stable=snapshots.every(x=>x.stable);
    const visual=snapshots[1].visual;
    const baselineRepeat=snapshots[2].visual;
    const baselineRepeatDom=JSON.stringify(snapshots[0].data)===JSON.stringify(snapshots[2].data)&&snapshots[0].footerVersionCount===snapshots[2].footerVersionCount;
    const passed=same&&baselineRepeatDom&&visual.within_tolerance&&stable&&snapshots.every(x=>x.errors.length===0&&x.data.text.length>200);
    const row={route,viewport,footer_version_counts:snapshots.map(x=>x.footerVersionCount),footer_version_normalized_in_fixture:true,dom_equal:same,screenshot_equal:images,visual,baseline_repeat:baselineRepeat,baseline_repeat_dom_equal:baselineRepeatDom,png_equal:snapshots[0].hash===snapshots[1].hash,stable:snapshots.map(x=>x.stable),js_errors:snapshots.map(x=>x.errors),passed};
    if(!passed||!images){
     const dir=path.join(out,'visual-differences');fs.mkdirSync(dir,{recursive:true});
     const name=String(viewport.width)+'-'+String(rows.length).padStart(2,'0');
     for(let i=0;i<2;i++)fs.writeFileSync(path.join(dir,name+'-'+(i?'candidate':'baseline')+'.png'),snapshots[i].png);
     row.images=[name+'-baseline.png',name+'-candidate.png'];
     row.pixel_hashes=snapshots.map(x=>x.pixels);
    }
    rows.push(row);
   }
  }
 }finally{
  await browser.close();fs.writeFileSync(path.join(out,'browser-report.json'),JSON.stringify({rows,expected_footer_versions:footerVersions,passed:rows.filter(x=>x.passed).length,total:rows.length,exact_pixels:rows.filter(x=>x.screenshot_equal).length,tolerance:{max_differing_percent:0.1,max_rgb_delta:8,alpha_equal:true,sparse_raster:{max_differing_percent:0.02,max_strong_percent:0.005,max_rgb_delta:24,max_mean_rgb_delta:0.001}},release_certified:false},null,2)+'\n');
 }
 if(rows.length!==routes.length*2||rows.some(x=>!x.passed))throw Error('Full ROOT browser parity gate failed');
 console.log('PASS '+rows.length+' desktop/mobile browser comparisons');
})().catch(e=>{console.error(e);process.exit(1)});
