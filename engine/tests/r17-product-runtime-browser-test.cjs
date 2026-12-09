const assert=require('node:assert/strict');const http=require('node:http');const fs=require('node:fs');const cp=require('node:child_process');const path=require('node:path');
const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const root=process.argv[2];const bundle=fs.readFileSync(process.argv[3]);
// Exact synthetic R5 PHP-generated model/HTML pairs, verified by digest.
// The minimal CI ROOT deliberately does not contain the full portal template.
const raw=require('node:zlib').gunzipSync(Buffer.from(fs.readFileSync(path.join(__dirname,'fixtures/r5-runtime-php-pairs.json.gz.b64'),'utf8'),'base64'));
assert.equal(require('node:crypto').createHash('sha256').update(raw).digest('hex'),'8ab66e563e10b913853098735b01b167030f22ba9d247d72164a4a6f3f164a58');
const cases=JSON.parse(raw);assert.equal(cases.length,2);
function payload(c){return JSON.stringify({schema:1,models:[c.model]}).replace(/</g,'\\u003c').replace(/>/g,'\\u003e').replace(/&/g,'\\u0026');}
let current=cases[0],mode='ok';
const server=http.createServer((req,res)=>{
 if(req.url==='/react.js'){res.writeHead(200,{'content-type':'application/javascript'});return res.end(bundle);}
 if(req.url==='/legacy.js'){res.writeHead(200,{'content-type':'application/javascript'});return res.end('window.after=document.querySelector("article.df-product-card");const btn=window.after.querySelector(".df-favorite");btn.addEventListener("click",()=>btn.setAttribute("aria-pressed","true"));');}
 if(req.url!=='/'){res.writeHead(404);return res.end();}
 const card=mode==='mismatch'?current.legacy.replace('<article ','<article data-mismatch="true" '):current.legacy;
 const data=mode==='invalid'?'{':mode==='count'?JSON.stringify({schema:1,models:[]}):payload(current);
 res.writeHead(200,{'content-type':'text/html;charset=utf-8'});res.end('<!doctype html><html><head><script defer src="/react.js"></script><script defer src="/legacy.js"></script></head><body>'+card+'<script>window.before=document.querySelector("article.df-product-card");window.original=window.before.outerHTML;</script><script type="application/json" id="df-product-react-models">'+data+'</script></body></html>');
});
(async()=>{let n=0;const ck=(b,msg)=>{assert.ok(b,msg);n++};await new Promise(r=>server.listen(0,'127.0.0.1',r));const origin='http://127.0.0.1:'+server.address().port;
 const browser=await chromium.launch({headless:true,...(process.env.DF_R17_CHROMIUM?{executablePath:process.env.DF_R17_CHROMIUM}:{})});
 try{const ctx=await browser.newContext({serviceWorkers:'block'});await ctx.route('**/*',r=>r.request().url().startsWith(origin+'/')?r.continue():r.abort());const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(String(e)));
 for(const f of cases){current=f;mode='ok';await page.goto(origin+'/',{waitUntil:'load'});ck(await page.evaluate(()=>window.before!==window.after),'React before event attachment '+f.id);
 // Canonical DOM equality permits differing attribute order; bridge verifies it itself.
 ck(await page.locator('article.df-product-card').count()===1,'one card');await page.locator('.df-favorite').click();ck(await page.locator('.df-favorite').getAttribute('aria-pressed')==='true','legacy event on replacement');}
 for(const m of ['mismatch','invalid','count']){mode=m;await page.goto(origin+'/',{waitUntil:'load'});ck(await page.evaluate(()=>window.before===window.after&&window.after.outerHTML===window.original),'fallback '+m);await page.locator('.df-favorite').click();ck(await page.locator('.df-favorite').getAttribute('aria-pressed')==='true','fallback event');}
 ck(errors.length===0,'no runtime errors '+errors.join(';'));console.log('PASS '+n+' standalone ProductCard browser assertions, R5 PHP-generated golden fixture, defer order and fallback');await ctx.close();
 }finally{await browser.close();server.close();}
})().catch(e=>{console.error(e);server.close();process.exitCode=1});
