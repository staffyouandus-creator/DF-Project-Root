const assert=require('node:assert/strict');const {readCatalogSnapshot}=require(process.argv[2]);
const base={schema_version:1,market:'IT',status:'empty',available:false,count:0,updated_at:null,offers:[],kind:'category',slug:'elettronica',scope:'primary_snapshot'};let n=0;
const json=(v,status=200,headers={})=>new Response(JSON.stringify(v),{status,headers:{'content-type':'application/json',...headers}});
const fail=reason=>({kind:'failure',reason});
async function test(name,f,want,k='category',s='elettronica',m='IT'){assert.deepEqual(await readCatalogSnapshot(k,s,m,f,30),want,name);n++;}
(async()=>{
 for(const status of ['empty','disabled','unavailable']){const v={...base,status};await test(status,async(u,o)=>{assert.equal(u,'/api/v1/catalog/snapshot.php?market=IT&kind=category&slug=elettronica');assert.equal(o.method,'GET');assert.equal(o.cache,'no-store');assert.equal(o.credentials,'omit');assert.equal(o.redirect,'error');return json(v,status==='unavailable'?503:200);},{kind:'response',value:v});}
 const c={...base,market:'FR',kind:'collection',slug:'natale'};await test('collection',async(u)=>{assert.equal(u,'/api/v1/catalog/snapshot.php?market=FR&kind=collection&slug=natale');return json(c);},{kind:'response',value:c},'collection','natale','FR');
 for(const [k,s,m] of [['category','../config','IT'],['bad','elettronica','IT'],['category','elettronica','US'],['category','a'.repeat(101),'IT']])await test('invalid input',async()=>{throw Error('must not fetch')},fail('invalid_contract'),k,s,m);
 for(const v of [{...base,kind:'collection'},{...base,slug:'casa'},{...base,market:'FR'},{...base,scope:'full_page'}])await test('wrong response',async()=>json(v),fail('invalid_contract'));
 await test('503 empty',async()=>json(base,503),fail('invalid_contract'));await test('200 unavailable',async()=>json({...base,status:'unavailable'}),fail('invalid_contract'));await test('timeout',async(u,o)=>new Promise((_,reject)=>o.signal.addEventListener('abort',()=>reject(Error('aborted')),{once:true})),fail('timeout'));await test('network',async()=>{throw Error('network')},fail('network'));await test('oversize',async()=>json(base,200,{'content-length':'524289'}),fail('oversize'));await test('HTML',async()=>new Response('<html>',{headers:{'content-type':'text/html'}}),fail('invalid_contract'));
 console.log(`PASS ${n} catalog HTTP transport cases`);
})().catch(e=>{console.error(e);process.exitCode=1;});
