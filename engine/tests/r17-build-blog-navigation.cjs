const fs=require('node:fs');const path=require('node:path');const crypto=require('node:crypto');
const ts=require('../../ci/node_modules/typescript');
const w=require('../../ci/node_modules/next/dist/compiled/webpack/webpack');
if(typeof w.init==='function')w.init();
const webpack=typeof w==='function'?w:typeof w.webpack==='function'?w.webpack:typeof w.default==='function'?w.default:null;
if(typeof webpack!=='function')throw Error('Next bundled webpack unavailable');
const src=path.resolve(__dirname,'../next/app/blog-nav-lab');
const dir=path.resolve(process.argv[2]);const build=path.join(dir,'transpiled');const output=path.join(dir,'artifact');
fs.mkdirSync(build,{recursive:true});fs.mkdirSync(output,{recursive:true});
for(const f of ['article-navigation.tsx','blog-navigation-runtime.tsx']){
 const r=ts.transpileModule(fs.readFileSync(path.join(src,f),'utf8'),{fileName:f,compilerOptions:{target:ts.ScriptTarget.ES2020,module:ts.ModuleKind.CommonJS,jsx:ts.JsxEmit.ReactJSX,esModuleInterop:true},reportDiagnostics:true});
 if(r.diagnostics?.some(d=>d.category===ts.DiagnosticCategory.Error))throw Error('TypeScript transpile error');
 fs.writeFileSync(path.join(build,f.replace(/\.tsx?$/,'.js')),r.outputText);
}
webpack({mode:'production',target:'web',devtool:false,entry:path.join(build,'blog-navigation-runtime.js'),output:{path:output,filename:'portal-blog-react-r17.js'},resolve:{modules:[path.resolve(__dirname,'../../ci/node_modules'),'node_modules']},optimization:{minimize:false}},(err,stats)=>{
 if(err||!stats||stats.hasErrors()){console.error(err||stats?.toString({errors:true,errorDetails:true}));process.exitCode=1;return;}
 (async()=>{
  const file=path.join(output,'portal-blog-react-r17.js');const raw=fs.readFileSync(file);
  const terser=require('../../ci/node_modules/next/dist/compiled/terser');
  const minified=await terser.minify(raw.toString('utf8'),{compress:true,mangle:true,format:{comments:false}});
  if(!minified.code)throw Error('Terser did not return a Blog navigation bundle');
  const data=Buffer.from(minified.code,'utf8');fs.writeFileSync(file,data);
  console.log('Blog navigation bundle bytes '+data.length);if(!data.length||data.length>2500000)throw Error('Blog navigation bundle size gate');
  const sha=crypto.createHash('sha256').update(data).digest('hex');
  fs.writeFileSync(path.join(output,'SHA256SUMS.txt'),sha+'  portal-blog-react-r17.js\n');
  fs.writeFileSync(path.join(output,'SRI.txt'),'sha256-'+crypto.createHash('sha256').update(data).digest('base64')+'\n');
  console.log('PASS standalone Blog navigation bundle '+data.length+' bytes SHA256 '+sha);
 })().catch(e=>{console.error(e);process.exitCode=1;});
});
