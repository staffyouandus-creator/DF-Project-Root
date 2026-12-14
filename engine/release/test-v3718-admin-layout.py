#!/usr/bin/env python3
"""Browser regression for v3.7.18 Admin layout only; synthetic HTML, no network or data."""
import json,os,pathlib,sys
from playwright.sync_api import sync_playwright
if os.getenv('GITHUB_ACTIONS')=='true' and os.getenv('DF_V3718_DISPOSABLE')!='YES':
    raise SystemExit('Disposable CI only')
root=pathlib.Path(sys.argv[1]).resolve()
required=['app/modules/admin/AdminScreen.php','app/modules/admin/AdminController.php',
'app/modules/admin/AdminCockpitRenderer.php','app/config/release-manifest.php',
'admin/assets/ui/admin-compact-v37080.js','admin/assets/ui/admin-compact-v37080.css',
'admin/assets/ui/dashboard-cockpit-v356.css','admin/assets/ui/settings-manager-v356hf4.css',
'admin/assets/ui/admin-standardization-v3718.css']
for rel in required:
    if not (root/rel).is_file():raise RuntimeError('Required Admin source missing: '+rel)
read=lambda rel:(root/rel).read_text(encoding='utf-8')
screen=read('app/modules/admin/AdminScreen.php')
controller=read('app/modules/admin/AdminController.php')
cockpit=read('app/modules/admin/AdminCockpitRenderer.php')
manifest=read('app/config/release-manifest.php')
js=read('admin/assets/ui/admin-compact-v37080.js')
compact=read('admin/assets/ui/admin-compact-v37080.css')
dash=read('admin/assets/ui/dashboard-cockpit-v356.css')
settings=read('admin/assets/ui/settings-manager-v356hf4.css')
css=read('admin/assets/ui/admin-standardization-v3718.css')
checks=[]
def ck(ok,label):
    if not ok:raise AssertionError(label)
    checks.append(label)
ck("'version'=>'3.7.18'" in manifest and "'version'=>'3.7.17'" not in manifest,'Release manifest is v3.7.18')
ck("$m['version']==='3.7.18'&&$m['channel']==='stable'" in controller,'Runtime maintenance release gate follows v3.7.18')
ck('admin-standardization-v3718.css?v=3718' in screen and 'admin-compact-v37080.js?v=3718' in screen,'Admin stylesheet and script cache keys are versioned')
ck('data-df81-nav-actions' in screen and 'Autorità runtime MySQL' in screen and 'Manutenzione filesystem' in screen,'API & Cache actions remain present in a semantic action group')
ck('<div class="card mb-3"><div class="card-body"><a class="btn btn-outline-primary btn-sm" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a>' not in screen,'Old detached API & Cache shortcut card removed')
ck('Stato operativo e autorizzazioni' in cockpit and 'Versioni applicazioni' in cockpit,'Dashboard summary cards remain present')
ck("if(section==='api-cache'){\n    const actions=main.querySelector('[data-df81-nav-actions]');\n    if(actions)nav.append(actions);\n  }" in js,'API & Cache action group is moved into the shared nav')
with sync_playwright() as p:
    launch={'headless':True,'args':['--no-sandbox']}
    if pathlib.Path('/usr/bin/chromium').is_file():launch['executable_path']='/usr/bin/chromium'
    browser=p.chromium.launch(**launch)
    page=browser.new_page(viewport={'width':1500,'height':900})
    dashboard=f'''<!doctype html><html><head><style>
:root{{--df-admin-border:#d5dde7;--df-admin-surface:#fff;--df-admin-accent:#a13d08;--df-admin-text:#182433;}}
.df-admin-layout{{min-height:100vh}} .df-admin-main{{padding:1rem}}
{dash}\n{compact}\n{css}
</style></head><body class="df-admin-layout"><main class="df-admin-main df-section-dashboard df80-compact df81-workspace"><div class="df-cockpit-grid">
<section class="card df-cockpit-card">1</section><section class="card df-cockpit-card">2</section><section class="card df-cockpit-card">3</section><section class="card df-cockpit-card">4</section>
<section class="card df-cockpit-card">5</section><section class="card df-cockpit-card">6</section><section class="card df-cockpit-card">7</section><section class="card df-cockpit-card">8</section>
<section class="card df-cockpit-card is-panel-wide" id="readiness">Stato</section><section class="card df-cockpit-card is-panel" id="versions">Versioni</section>
</div></main></body></html>'''
    page.set_content(dashboard)
    for sel in ['#readiness','#versions']:
        ck(page.locator(sel).evaluate('(e)=>getComputedStyle(e).gridColumn')=='span 2',sel+' occupies two of four desktop columns')
    ck(page.locator('.df-cockpit-grid').evaluate('(e)=>getComputedStyle(e).gridTemplateColumns.split(" ").length')==4,'Dashboard keeps its four-column KPI grid on wide screens')
    page.set_viewport_size({'width':1024,'height':900})
    ck(page.locator('.df-cockpit-grid').evaluate('(e)=>getComputedStyle(e).gridTemplateColumns.split(" ").length')==2,'Dashboard uses two columns on tablet')
    ck(page.locator('#readiness').evaluate('(e)=>getComputedStyle(e).gridColumn')=='span 1','Dashboard panels use one column on tablet')
    page.set_viewport_size({'width':390,'height':844})
    ck(page.locator('.df-cockpit-grid').evaluate('(e)=>getComputedStyle(e).gridTemplateColumns.split(" ").length')==1,'Dashboard stacks to one column on mobile')
    page.close()
    page=browser.new_page(viewport={'width':1500,'height':900})
    api=f'''<!doctype html><html><head><style>
:root{{--df-admin-border:#d5dde7;--df-admin-surface:#fff;--df-admin-accent:#a13d08;--df-admin-text:#182433;}}
.df-admin-layout{{min-height:100vh}} .df-admin-topbar{{height:60px;position:sticky;top:0;z-index:1020}}
.df-admin-main{{padding:1rem}}
{compact}\n{css}
</style></head><body class="df-admin-layout"><header class="df-admin-topbar">Top</header>
<main class="df-admin-main df-section-api-cache"><h1 class="df-admin-title">API Cache</h1>
<div class="row row-cards"><div class="card" data-df84-report="budget-blocks"><div class="card-header"><h2 class="card-title">Budget</h2></div></div></div>
<div class="card" data-df84-report="markets-circuit"><div class="card-header"><h2 class="card-title">Marketplace</h2></div></div>
<div class="df81-nav-actions" data-df81-nav-actions role="group" aria-label="Strumenti operativi"><a class="btn btn-sm btn-outline-primary" id="runtime" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;runtime_maintenance=1">Autorità runtime MySQL</a><a class="btn btn-sm btn-outline-primary" id="filesystem" href="/admin/index.php?section=api-cache&amp;dataset=real&amp;filesystem_inventory=1">Manutenzione filesystem</a></div>
<div class="df-cache-operational-card"><div class="df-cache-operation-grid"><div class="df-cache-operation-data">Report</div><div class="df-cache-operation-actions"><form class="df-admin-form"><button>Action</button></form></div></div></div>
</main></body></html>'''
    page.set_content(api)
    page.add_script_tag(content=js)
    nav=page.locator('nav.df80-panel-nav')
    ck(nav.count()==1,'API & Cache shared navigation is rendered')
    ck(nav.locator('#runtime,#filesystem').count()==2,'Both maintenance links are inside the shared navigation')
    ck(page.locator('#runtime').evaluate('(e)=>e.parentElement.parentElement.matches("nav.df80-panel-nav")'),'Action group is a child of the sticky tab bar')
    ck(page.locator('#runtime').get_attribute('href').endswith('runtime_maintenance=1'),'Runtime maintenance destination is unchanged')
    ck(page.locator('#filesystem').get_attribute('href').endswith('filesystem_inventory=1'),'Filesystem maintenance destination is unchanged')
    ck(nav.evaluate('(e)=>getComputedStyle(e).position')=='sticky','API & Cache navigation remains sticky on desktop')
    grid=page.locator('.df-cache-operation-grid')
    ck(len(grid.evaluate('(e)=>getComputedStyle(e).gridTemplateColumns.split(" ")'))==2,'Maintenance report and action column remain side by side')
    ck(page.locator('.df-cache-operation-actions').evaluate('(e)=>getComputedStyle(e).display')=='flex','Right-side actions use the shared stacked action layout')
    page.set_viewport_size({'width':390,'height':844})
    ck(page.locator('.df81-nav-actions').evaluate('(e)=>getComputedStyle(e).marginLeft')=='0px','API & Cache action links wrap correctly on mobile')
    page.close()
    page=browser.new_page(viewport={'width':1500,'height':900})
    config=f'''<!doctype html><html><head><style>
:root{{--df-admin-border:#d5dde7;--df-admin-surface:#fff;--df-admin-accent:#a13d08;--df-admin-text:#182433;--df65-surface:#fff;--df65-accent:#a13d08;}}
.df-admin-layout{{min-height:100vh}} .df-admin-topbar{{height:60px;position:sticky;top:0;z-index:1020}}
.df-admin-main{{--df65-top:64px;--df80-top:64px;padding:1rem}}
{settings}\n{css}
</style></head><body class="df-admin-layout"><header class="df-admin-topbar">Top</header><main class="df-admin-main df-section-settings"><div class="df-cfg-manager df75-config df-studio65"><div class="df-studio-toolbar df75-toolbar" id="toolbar">Portal Configuration Manager</div><div style="height:1800px">Content</div></div></main></body></html>'''
    page.set_content(config)
    toolbar=page.locator('#toolbar')
    ck(toolbar.evaluate('(e)=>getComputedStyle(e).position')=='sticky','Configuration toolbar is sticky on desktop')
    ck(toolbar.evaluate('(e)=>getComputedStyle(e).top')=='64px','Configuration toolbar clears the persistent Admin top bar')
    ck(toolbar.evaluate('(e)=>getComputedStyle(e).zIndex')=='30','Configuration toolbar stays above page content')
    page.set_viewport_size({'width':390,'height':844})
    ck(toolbar.evaluate('(e)=>getComputedStyle(e).position')=='relative','Configuration toolbar follows shared mobile navigation behavior')
    page.close()
    browser.close()
report={'passed':True,'checks':len(checks),'production_changed':False,'synthetic_only':True,'checks_detail':checks}
out=root.parent/'v3718-admin-layout-report.json'
out.write_text(json.dumps(report,indent=2)+'\n',encoding='utf-8')
print(json.dumps(report,ensure_ascii=False))
