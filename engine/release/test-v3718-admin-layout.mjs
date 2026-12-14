#!/usr/bin/env node
// Synthetic browser regression for v3.7.18 Admin layout. No network or production data.
import fs from 'node:fs';
import path from 'node:path';
import { chromium } from '../../ci/node_modules/playwright/index.mjs';

if (process.env.GITHUB_ACTIONS === 'true' && process.env.DF_V3718_DISPOSABLE !== 'YES') {
  throw new Error('Disposable CI only');
}
const root=path.resolve(process.argv[2]||'');
const required=[
  'app/modules/admin/AdminScreen.php','app/modules/admin/AdminController.php',
  'app/modules/admin/AdminCockpitRenderer.php','app/config/release-manifest.php',
  'admin/assets/ui/admin-compact-v37080.js','admin/assets/ui/admin-compact-v37080.css',
  'admin/assets/ui/dashboard-cockpit-v356.css','admin/assets/ui/settings-manager-v356hf4.css',
  'admin/assets/ui/admin-standardization-v3718.css'
];
for(const rel of required)if(!fs.statSync(path.join(root,rel),{throwIfNoEntry:false})?.isFile())throw new Error('Required Admin source missing: '+rel);
const read=rel=>fs.readFileSync(path.join(root,rel),'utf8');
const screen=read('app/modules/admin/AdminScreen.php');
const controller=read('app/modules/admin/AdminController.php');
const cockpit=read('app/modules/admin/AdminCockpitRenderer.php');
const manifest=read('app/config/release-manifest.php');
const js=read('admin/assets/ui/admin-compact-v37080.js');
const compact=read('admin/assets/ui/admin-compact-v37080.css');
const dash=read('admin/assets/ui/dashboard-cockpit-v356.css');
const settings=read('admin/assets/ui/settings-manager-v356hf4.css');
const css=read('admin/assets/ui/admin-standardization-v3718.css');
const checks=[];
function ck(ok,label){if(!ok)throw new Error(label);checks.push(label);}
ck(manifest.includes("'version'=>'3.7.18'")&&!manifest.includes("'version'=>'3.7.17'"),'Release manifest is v3.7.18');
ck(controller.includes("$m['version']==='3.7.18'&&$m['channel']==='stable'"),'Runtime maintenance release gate follows v3.7.18');
ck(screen.includes('admin-standardization-v3718.css?v=3718')&&screen.includes('admin-compact-v37080.js?v=3718'),'Admin stylesheet and script cache keys are versioned');
ck(screen.includes('data-df81-nav-actions')&&screen.includes('Autorità runtime MySQL')&&screen.includes('Manutenzione filesystem'),'API & Cache actions remain present in a semantic action group');
ck(!screen.includes('<div class="card mb-3"><div class="card-body"><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a>'),'Old detached API & Cache shortcut card removed');
ck(cockpit.includes('Stato operativo e autorizzazioni')&&cockpit.includes('Versioni applicazioni'),'Dashboard summary cards remain present');
ck(js.includes("if(section==='api-cache'){\n    const actions=main.querySelector('[data-df81-nav-actions]');\n    if(actions)nav.append(actions);\n  }"),'API & Cache action group is moved into the shared nav');

const browser=await chromium.launch({headless:true,args:['--no-sandbox']});
try {
  let page=await browser.newPage({viewport:{width:1500,height:900}});
  const dashboard='<!doctype html><html><head><style>'
    + ':root{--df-admin-border:#d5dde7;--df-admin-surface:#fff;--df-admin-accent:#a13d08;--df-admin-text:#182433;}'
    + '.df-admin-layout{min-height:100vh}.df-admin-main{padding:1rem}'
    + dash+'\n'+compact+'\n'+css
    + '</style></head><body class="df-admin-layout"><main class="df-admin-main df-section-dashboard df80-compact df81-workspace"><div class="df-cockpit-grid">'
    + '<section class="card df-cockpit-card">1</section><section class="card df-cockpit-card">2</section><section class="card df-cockpit-card">3</section><section class="card df-cockpit-card">4</section>'
    + '<section class="card df-cockpit-card">5</section><section class="card df-cockpit-card">6</section><section class="card df-cockpit-card">7</section><section class="card df-cockpit-card">8</section>'
    + '<section class="card df-cockpit-card is-panel-wide" id="readiness">Stato</section><section class="card df-cockpit-card is-panel" id="versions">Versioni</section>'
    + '</div></main></body></html>';
  await page.setContent(dashboard);
  for(const sel of ['#readiness','#versions'])ck(await page.locator(sel).evaluate(e=>getComputedStyle(e).gridColumn)==='span 2',sel+' occupies two of four desktop columns');
  ck(await page.locator('.df-cockpit-grid').evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').filter(Boolean).length)===4,'Dashboard keeps its four-column KPI grid on wide screens');
  await page.setViewportSize({width:1024,height:900});
  ck(await page.locator('.df-cockpit-grid').evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').filter(Boolean).length)===2,'Dashboard uses two columns on tablet');
  ck(await page.locator('#readiness').evaluate(e=>getComputedStyle(e).gridColumn)==='span 1','Dashboard panels use one column on tablet');
  await page.setViewportSize({width:390,height:844});
  ck(await page.locator('.df-cockpit-grid').evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').filter(Boolean).length)===1,'Dashboard stacks to one column on mobile');
  await page.close();

  page=await browser.newPage({viewport:{width:1500,height:900}});
  const api='<!doctype html><html><head><style>'
    + ':root{--df-admin-border:#d5dde7;--df-admin-surface:#fff;--df-admin-accent:#a13d08;--df-admin-text:#182433;}'
    + '.df-admin-layout{min-height:100vh}.df-admin-topbar{height:60px;position:sticky;top:0;z-index:1020}'
    + '.df-admin-main{padding:1rem}'
    + compact+'\n'+css
    + '</style></head><body class="df-admin-layout"><header class="df-admin-topbar">Top</header>'
    + '<main class="df-admin-main df-section-api-cache"><h1 class="df-admin-title">API Cache</h1>'
    + '<div class="row row-cards"><div class="card" data-df84-report="budget-blocks"><div class="card-header"><h2 class="card-title">Budget</h2></div></div></div>'
    + '<div class="card" data-df84-report="markets-circuit"><div class="card-header"><h2 class="card-title">Marketplace</h2></div></div>'
    + '<div class="df81-nav-actions" data-df81-nav-actions role="group" aria-label="Strumenti operativi"><a class="btn btn-sm btn-outline-primary" id="runtime" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a><a class="btn btn-sm btn-outline-primary" id="filesystem" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div>'
    + '<div class="df-cache-operational-card"><div class="df-cache-operation-grid"><div class="df-cache-operation-data">Report</div><div class="df-cache-operation-actions"><form class="df-admin-form"><button>Action</button></form></div></div></div>'
    + '</main></body></html>';
  await page.setContent(api);
  await page.addScriptTag({content:js});
  const nav=page.locator('nav.df80-panel-nav');
  ck(await nav.count()===1,'API & Cache shared navigation is rendered');
  ck(await nav.locator('#runtime,#filesystem').count()===2,'Both maintenance links are inside the shared navigation');
  ck(await page.locator('#runtime').evaluate(e=>e.parentElement.parentElement.matches('nav.df80-panel-nav')),'Action group is a child of the sticky tab bar');
  ck((await page.locator('#runtime').getAttribute('href')).endsWith('runtime_maintenance=1'),'Runtime maintenance destination is unchanged');
  ck((await page.locator('#filesystem').getAttribute('href')).endsWith('filesystem_inventory=1'),'Filesystem maintenance destination is unchanged');
  ck(await nav.evaluate(e=>getComputedStyle(e).position)==='sticky','API & Cache navigation remains sticky on desktop');
  const grid=page.locator('.df-cache-operation-grid');
  ck((await grid.evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').filter(Boolean).length))===2,'Maintenance report and action column remain side by side');
  ck(await page.locator('.df-cache-operation-actions').evaluate(e=>getComputedStyle(e).display)==='flex','Right-side actions use the shared stacked action layout');
  await page.setViewportSize({width:390,height:844});
  ck(await page.locator('.df81-nav-actions').evaluate(e=>getComputedStyle(e).marginLeft)==='0px','API & Cache action links wrap correctly on mobile');
  await page.close();

  page=await browser.newPage({viewport:{width:1500,height:900}});
  const config='<!doctype html><html><head><style>'
    + ':root{--df-admin-border:#d5dde7;--df-admin-surface:#fff;--df-admin-accent:#a13d08;--df-admin-text:#182433;--df65-surface:#fff;--df65-accent:#a13d08;}'
    + '.df-admin-layout{min-height:100vh}.df-admin-topbar{height:60px;position:sticky;top:0;z-index:1020}'
    + '.df-admin-main{--df65-top:64px;--df80-top:64px;padding:1rem}'
    + settings+'\n'+css
    + '</style></head><body class="df-admin-layout"><header class="df-admin-topbar">Top</header><main class="df-admin-main df-section-settings"><div class="df-cfg-manager df75-config df-studio65"><div class="df-studio-toolbar df75-toolbar" id="toolbar">Portal Configuration Manager</div><div style="height:1800px">Content</div></div></main></body></html>';
  await page.setContent(config);
  const toolbar=page.locator('#toolbar');
  ck(await toolbar.evaluate(e=>getComputedStyle(e).position)==='sticky','Configuration toolbar is sticky on desktop');
  ck(await toolbar.evaluate(e=>getComputedStyle(e).top)==='64px','Configuration toolbar clears the persistent Admin top bar');
  ck(await toolbar.evaluate(e=>getComputedStyle(e).zIndex)==='30','Configuration toolbar stays above page content');
  await page.setViewportSize({width:390,height:844});
  ck(await toolbar.evaluate(e=>getComputedStyle(e).position)==='relative','Configuration toolbar follows shared mobile navigation behavior');
  await page.close();
} finally {
  await browser.close();
}
const report={passed:true,checks:checks.length,production_changed:false,synthetic_only:true,checks_detail:checks};
fs.writeFileSync(path.join(path.dirname(root),'v3718-admin-layout-report.json'),JSON.stringify(report,null,2)+'\n');
console.log(JSON.stringify(report));
