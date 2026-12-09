const assert=require('node:assert/strict');const {readHomeOffers}=require(process.argv[2]);
const base={schema_version:1,market:'IT',status:'empty',available:false,count:0,updated_at:null,offers:[]};let n=0;
const json=(v,status=200,headers={})=>new Response(JSON.stringify(v),{status,headers:{'content-type':'application/json',...headers}});
async function test(name,f,want){const result=await readHomeOffers('IT',f,20);assert.deepEqual(result,want,name);n++;}
(async()=>{
 for(const status of ['empty','disabled','unavailable']){const v={...base,status};await test(status,async(u,o)=>{assert.equal(u,'/api/v1/home/offers.php?market=IT');assert.equal(o.method,'GET');assert.equal(o.cache,'no-store');assert.equal(o.credentials,'omit');assert.equal(o.redirect,'error');return json(v,status==='unavailable'?503:200);},{kind:'response',value:v});}
 const fail=reason=>({kind:'failure',reason});
 await test('network',async()=>{throw Error('network');},fail('network'));
 await test('timeout',async(u,o)=>new Promise((_,reject)=>o.signal.addEventListener('abort',()=>reject(Error('aborted')),{once:true})),fail('timeout'));
 await test('404',async()=>json(base,404),fail('http'));
 await test('503 empty',async()=>json(base,503),fail('invalid_contract'));
 await test('200 unavailable',async()=>json({...base,status:'unavailable'}),fail('invalid_contract'));
 await test('html',async()=>new Response('<html>',{headers:{'content-type':'text/html'}}),fail('invalid_contract'));
 await test('malformed json',async()=>new Response('{',{headers:{'content-type':'application/json'}}),fail('invalid_contract'));
 await test('wrong market',async()=>json({...base,market:'DE'}),fail('invalid_contract'));
 await test('oversize length',async()=>json(base,200,{'content-length':'524289'}),fail('oversize'));
 await test('oversize stream',async()=>new Response('x'.repeat(524289),{headers:{'content-type':'application/json'}}),fail('oversize'));
 await test('invalid utf8',async()=>new Response(new Uint8Array([0xff]),{headers:{'content-type':'application/json'}}),fail('invalid_contract'));
 console.log(`PASS ${n} HTTP transport cases`);
})().catch(e=>{console.error(e);process.exitCode=1;});
