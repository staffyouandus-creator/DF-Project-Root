const fs=require('node:fs');const http=require('node:http');const assert=require('node:assert/strict');const {chromium}=require(process.env.DF_R17_PLAYWRIGHT_PATH);
const cases=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));const bundle=fs.readFileSync(process.argv[3]);
function safeJson(v){return JSON.stringify(v).replace(/</g,'\\u003c').replace(/>/g,'\\u003e').replace(/&/g,'\\u0026');}
const server=http.createServer((req,res)=>{
 if(req.url==='/blog.js'){res.writeHead(200,{'content-type':'application/javascript'});return res.end(bundle);}
 const m=/^\/case\/(.+)$/.exec(req.url||'');if(!m){res.writeHead(404);return res.end();}
 const c=cases.find(x=>x.id===decodeURIComponent(m[1]));if(!c){res.writeHead(404);return res.end();}
 const html='<!doctype html><html><head><script defer src="/blog.js"></script></head><body><main>'+c.legacy+'<script type="application/json" id="df-blog-nav-model">'+safeJson(c.input)+'</script><script>function tree(e){return [e.namespaceURI,e.localName,[...e.attributes].map(a=>[a.name,a.name==="style"?e.style.cssText:a.value]).sort((a,b)=>a[0].localeCompare(b[0])),[...e.childNodes].filter(n=>n.nodeType===1||n.nodeType===3).map(n=>n.nodeType===1?tree(n):n.textContent)];}window.before=document.querySelector("nav.dfg-post-nav");window.original=window.before?JSON.stringify(tree(window.before)):null;</script></main></body></html>';
 res.writeHead(200,{'content-type':'text/html;charset=utf-8'});res.end(html);
});
(async()=>{let n=0;const ck=(b,msg)=>{assert.ok(b,msg);n++;};await new Promise(r=>server.listen(0,'127.0.0.1',r));const origin='http://127.0.0.1:'+server.address().port;const browser=await chromium.launch({executablePath:process.env.DF_R17_CHROMIUM||undefined,headless:true});
try{const ctx=await browser.newContext({serviceWorkers:'block'});await ctx.route('**/*',r=>r.request().url().startsWith(origin+'/')?r.continue():r.abort());const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(String(e)));
for(const c of cases){await page.goto(origin+'/case/'+encodeURIComponent(c.id),{waitUntil:'load'});const result=await page.evaluate(()=>{const e=document.querySelector('nav.dfg-post-nav');if(!e)return {hasNav:false,changed:false,original:window.original,current:null};function tree(n){return [n.namespaceURI,n.localName,[...n.attributes].map(a=>[a.name,a.name==="style"?n.style.cssText:a.value]).sort((a,b)=>a[0].localeCompare(b[0])),[...n.childNodes].filter(x=>x.nodeType===1||x.nodeType===3).map(x=>x.nodeType===1?tree(x):x.textContent)];}return {hasNav:true,changed:window.before!==e,original:window.original,current:JSON.stringify(tree(e))};});
 if(result.original===null){ck(!result.hasNav,'missing article remains without nav '+c.id);}else{ck(result.hasNav&&result.changed,'React handoff occurs '+c.id);ck(result.current===result.original,'exact DOM parity '+c.id);}}
ck(errors.length===0,'no browser runtime errors: '+errors.join(';'));console.log('PASS '+n+' Blog navigation React handoff assertions across '+cases.length+' PHP oracle fixtures');await ctx.close();
}finally{await browser.close();server.close();}})().catch(e=>{console.error(e);server.close();process.exitCode=1});
