const fs=require('node:fs');
const path=require('node:path');
const esbuild=require('esbuild');
const output=path.resolve('discovery-out/portal-discovery-react-v1.js');
esbuild.buildSync({entryPoints:['portal-discovery-react.mjs'],bundle:true,platform:'browser',format:'iife',target:'es2020',minify:true,define:{'process.env.NODE_ENV':'"production"'},legalComments:'eof',outfile:output});
const asset=fs.readFileSync(output);
if(asset.length>400000)throw Error('Unexpected bundle size');
console.log('PASS production bundle '+asset.length+' bytes');
