/* Administration workspace: existing panels, real tabs, no form duplication or network. */
(() => {
  'use strict';
  const main=document.querySelector('.df-admin-main');
  const section=['dashboard','api-cache','newsletter','blog','seo','system','security'].find(s=>main?.classList.contains('df-section-'+s));
  if(!section)return;
  main.classList.add('df80-compact','df81-workspace');
  for(const form of main.querySelectorAll('form[method="get"]')){
    if(form.matches('.df-editorial-filters,.df-nlr-filters')||form.matches('.row')&&form.querySelector('input[name="section"]'))form.classList.add('df80-filter-grid');
  }
  const title=main.querySelector(':scope > .df-admin-title');
  if(!title)return;
  const container=section==='newsletter'?main.querySelector(':scope > .df-nlr'):section==='dashboard'?(main.querySelector('.df-cockpit-grid')||main):main;
  if(!container)return;
  const groups=new Map();
  const labels={overview:'Panoramica',budget:'Budget e storico',cache:'Cache e snapshot',markets:'Marketplace e routing',catalog:'Catalogo tematico',logs:'Log ed esiti API',apps:'Applicazioni e credenziali',balancer:'Load Balancer',diagnostics:'Diagnostica',subscribers:'Iscritti',utilities:'Lingue e importazione',audit:'Registro operazioni',gsc:'Search Console',ga4:'Analytics 4',inventory:'Inventario',sitemaps:'Sitemap',resources:'Risorse e controlli',runtime:'Runtime',storage:'Filesystem',permanent:'Accesso permanente',accounts:'Account e ruoli',access:'Credenziali e sessioni',mfa:'Recupero MFA',securitylog:'Registro sicurezza',database:'Database',versions:'Versioni',readiness:'Autorizzazioni'};
  const heading=n=>(n.querySelector('.card-header .card-title,.card-body > h2,.card-body > .card-title,.df-cockpit-head h2,summary')?.textContent||'').trim();
  const add=(key,n)=>{if(!groups.has(key))groups.set(key,[]);groups.get(key).push(n);};
  let apiRows=0,systemRows=0,securityRows=0,dashboardRows=0;
  for(const n of [...container.children]){
    const h=heading(n), row=n.matches('.row.row-cards'), panel=n.matches('.card,section.card,details.card');
    let key=null;
    if(section==='api-cache'){
      if(n.dataset.df84Report)key=n.dataset.df84Report.split('-')[0];
      else if(row)key=apiRows++===0?'overview':'cache';
      else if(n.matches('.df84-api-controls')){n.querySelector('.df-api-settings-link')?.classList.add('df81-api-settings');n.querySelector(':scope > .card')?.classList.add('df81-api-refresh');}
      else if(n.matches('.df-api-settings-link'))n.classList.add('df81-api-settings');
      else if(n.matches('.card')&&n.querySelector('a[href*="dataset=real"][href*="auto="],[data-df-api-auto]'))n.classList.add('df81-api-refresh');
      else if(panel){
        if(/^Cache Intelligence|^Inventario snapshot|^Cache catalogo/.test(h))key='cache';
        else if(/^Marketplace|^Routing/.test(h))key='markets';
        else if(/^Catalog & Thematic/.test(h))key='catalog';
        else if(/^API Failure|^API Outcome|^Dettaglio per operazione/.test(h))key='logs';
        else if(/^Tentativi catalogo/.test(h))key='apps';
        else if(/^API Load Balancer|^Load Balancer/.test(h))key='balancer';
        else if(/^Diagnostica blocchi budget|^Storico giornaliero/.test(h))key='budget';
        else if(/^Diagnostica locale/.test(h))key='diagnostics';
        // The snapshot controls and unrecognized notices stay visible.
      }
    }else if(section==='newsletter'){
      if(n.matches('.df-nlr-stats,.df-nlr-list'))key='subscribers';
      else if(n.matches('.df-nlr-utilities'))key='utilities';
      else if(n.id==='nl-real-audit'||(panel&&/^Registro operazioni/.test(h)))key='audit';
    }else if(section==='seo'){
      if(n.id==='seo-overview'||n.matches('.df-seo-overview-grid'))key='overview';
      else key=({'seo-gsc':'gsc','seo-ga4':'ga4','seo-inventory':'inventory','seo-sitemaps':'sitemaps'})[n.id]||(/^Risorse e controlli/.test(h)?'resources':null);
    }else if(section==='system'){
      if(row){const i=systemRows++;key=i===0?'overview':i===1?'runtime':'storage';}
      else if(/^Accesso permanente/.test(h))key='permanent';
      else if(/^Directory e permessi/.test(h))key='storage';
    }else if(section==='security'){
      if(row){const i=securityRows++;key=i===0?'overview':'access';}
      else if(/^Recupero sicuro MFA/.test(h))key='mfa';
      else if(/^Account amministrativi|^Ruoli e autorizzazioni/.test(h))key='accounts';
      else if(/^Password e revoca|^Email di accesso/.test(h))key='access';
      else if(n.id==='security-database')key='database';
      else if(/^Registro sicurezza/.test(h))key='securitylog';
    }else if(section==='dashboard'){
      if(/^Stato operativo e autorizzazioni/.test(h))key='readiness';
      else if(/^Versioni applicazioni/.test(h))key='versions';
      else if(row||n.matches('.df-cockpit-card'))key='overview';
    }
    if(key)add(key,n);
  }
  // Blog already uses distinct server-side editor pages. Keep its original navigation and forms.
  if(section==='blog'){
    const links=main.querySelector(':scope > .d-flex.flex-wrap.gap-2');
    if(links)links.classList.add('df80-panel-nav','df81-blog-nav');
    main.querySelectorAll('form.df-editorial-filters').forEach(f=>f.classList.add('df80-filter-grid'));
  }
  if(groups.size<2)return;
  // Read-only API report bundles. Keep original panels, IDs, forms and submission contracts.
  const bundles=new Map();
  const readStored=k=>{try{return sessionStorage.getItem(k);}catch{return null;}};
  const writeStored=(k,v)=>{try{sessionStorage.setItem(k,v);}catch{}};
  // Shared UI primitives (.91): original DOM nodes, independent storage keys,
  // optional empty choice and per-view disclosure policy. No data or form mutation.
  function detailSelector(id, entries, emptyLabel=null){
    const select=document.createElement('select');select.id=id;select.className='form-select form-select-sm';
    if(emptyLabel!==null)select.add(new Option(emptyLabel,''));
    for(const [value,label] of entries)select.add(new Option(label,value));
    return select;
  }
  function setPanelVisible(node,visible,inactiveClass){
    node.classList.toggle(inactiveClass,!visible);node.toggleAttribute('inert',!visible);
  }
  function bindDetail({select,nodes,valueOf,inactiveClass,key=select.id,persist=true,initial,allowEmpty=false,disclosure=null}){
    const values=nodes.map(valueOf);
    const valid=value=>values.includes(value)||(allowEmpty&&value==='');
    const fallback=allowEmpty?'':values[0];
    function choose(value){
      if(!valid(value)){if(!allowEmpty)return;value='';}
      select.value=value;
      nodes.forEach((node,i)=>{const visible=values[i]===value;setPanelVisible(node,visible,inactiveClass);if(disclosure)disclosure(node,visible);});
      if(persist)writeStored(key,value);
    }
    select.addEventListener('change',()=>choose(select.value));
    const saved=persist?readStored(key):null;
    choose(valid(initial)?initial:valid(saved)?saved:fallback);
    return choose;
  }
  function expandForPrint(nodes){
    let state=null;
    window.addEventListener('beforeprint',()=>{if(state!==null)return;state=nodes.map(n=>n.open);nodes.forEach(n=>n.open=true);});
    window.addEventListener('afterprint',()=>{if(state===null)return;nodes.forEach((n,i)=>n.open=state[i]);state=null;});
  }

  if(section==='api-cache'){
    const names={budget:'Report budget',cache:'Report cache e snapshot',markets:'Report marketplace',logs:'Report log ed esiti',apps:'Report attribuzione tentativi',balancer:'Report Load Balancer'};
    const captions={'cache-summary':'Decisioni cache e budget','cache-levels':'Cache multilivello','cache-snapshots':'Inventario snapshot','cache-apps':'Cache per applicazione','budget-blocks':'Blocchi budget','budget-history':'Storico giornaliero','markets-circuit':'Circuit Breaker','markets-routing':'Routing e alternative','logs-failures':'Fallimenti e gestione registro','logs-outcomes':'Esiti API','logs-operations':'Dettaglio per operazione','apps-applications':'Per applicazione','apps-profiles':'Per credenziale','balancer-groups':'Gruppi di budget','balancer-preflight':'Preflight locale'};
    for(const [key,nodes] of groups){
      if(!names[key]||nodes.length<2||nodes.some(n=>!captions[n.dataset.df84Report]))continue;
      const first=nodes[0];nodes.sort((a,b)=>Object.keys(captions).indexOf(a.dataset.df84Report)-Object.keys(captions).indexOf(b.dataset.df84Report));
      const wrapper=document.createElement('section');wrapper.className='card mb-3 df84-report-bundle';
      const bar=document.createElement('div');bar.className='card-header df84-report-header';
      const label=document.createElement('label');label.htmlFor='df84-report-'+key;label.className='card-title';label.textContent=names[key];
      const select=detailSelector(label.htmlFor,nodes.map(n=>[n.dataset.df84Report,captions[n.dataset.df84Report]]));
      bar.append(label,select);wrapper.append(bar);first.before(wrapper);
      nodes.forEach(node=>wrapper.append(node));
      const notice=nodes.find(n=>n.querySelector('.df-log-maintenance .alert-success'));
      const choose=bindDetail({select,nodes,valueOf:n=>n.dataset.df84Report,inactiveClass:'df84-report-inactive',initial:notice?.dataset.df84Report});
      bundles.set(key,{choose,notice});groups.set(key,[wrapper]);
    }
  }
  // Multilevel cache: original read-only tables, no duplicated counters or form controls.
  const cacheDetails=[...main.querySelectorAll('[data-df85-cache-detail]')];
  if(section==='api-cache'&&cacheDetails.length>1){
    const names={hits:'Hit e riuso portale',waits:'Attese, lock e intervalli',misses:'Cause dei miss',history:'Storico hit portale'};
    const bar=cacheDetails[0].closest('[data-df84-report=cache-levels]').querySelector(':scope > .card-header');bar.classList.add('df85-cache-detail-bar');
    const label=document.createElement('label');label.className='visually-hidden';label.htmlFor='df85-cache-detail';label.textContent='Dettaglio multilivello';
    const select=detailSelector(label.htmlFor,cacheDetails.map(n=>[n.dataset.df85CacheDetail,names[n.dataset.df85CacheDetail]]));
    bar.append(label,select);
    bindDetail({select,nodes:cacheDetails,valueOf:n=>n.dataset.df85CacheDetail,inactiveClass:'df85-detail-inactive'});
  }
  // .86: newsletter utilities share one header and retain original form nodes.
  const utilities=section==='newsletter'?main.querySelector('.df-nlr-utilities'):null;
  if(utilities){
    const panels=[...utilities.querySelectorAll(':scope > details')];
    if(panels.length>1){
      utilities.classList.add('df86-nl-bundle','card');
      const header=document.createElement('div');header.className='card-header df86-nl-header';
      const label=document.createElement('label');label.className='card-title';label.htmlFor='df86-nl-utility';label.textContent='Lingue e importazione';
      const select=detailSelector(label.htmlFor,panels.map((panel,i)=>[String(i),panel.querySelector('summary').textContent.trim()]));
      header.append(label,select);utilities.prepend(header);
      const chooseUtility=bindDetail({select,nodes:panels,valueOf:(n,i)=>String(i),inactiveClass:'df86-nl-inactive',initial:main.querySelector('[data-df86-import-notice]')?'1':undefined,disclosure:(node,visible)=>{if(visible)node.open=true;}});
      utilities.addEventListener('invalid',e=>{const index=panels.findIndex(panel=>panel.contains(e.target));if(index>=0)chooseUtility(String(index));},true);
    }else if(panels.length===1){panels[0].open=true;}
  }
  // .87: retain original Search Console tables and no-JS disclosures.
  const seoDetails=section==='seo'?[...main.querySelectorAll('#seo-gsc [data-df87-seo-detail]')]:[];
  if(seoDetails.length>1){
    const wrapper=document.createElement('div');wrapper.className='df87-seo-bundle';
    const bar=document.createElement('div');bar.className='df87-seo-detail-header';
    const label=document.createElement('label');label.htmlFor='df87-seo-detail';label.textContent='Dettaglio rendimento';
    const select=detailSelector(label.htmlFor,seoDetails.map(n=>[n.dataset.df87SeoDetail,n.querySelector('summary').textContent.trim()]),'Nessun dettaglio');
    bar.append(label,select);wrapper.append(bar);seoDetails[0].before(wrapper);
    const oldGrid=main.querySelector('#seo-gsc .df-seo-breakdowns');
    seoDetails.forEach(node=>wrapper.append(node));
    if(oldGrid&&!oldGrid.children.length)oldGrid.remove();
    bindDetail({select,nodes:seoDetails,valueOf:n=>n.dataset.df87SeoDetail,inactiveClass:'df87-seo-inactive',allowEmpty:true,disclosure:(node,visible)=>{node.open=visible;}});
    expandForPrint(seoDetails);
  }
  // Print expanded details without changing the saved selection or the on-screen state.
  if(section==='dashboard'||section==='newsletter'){
    const printDetails=[...main.querySelectorAll('.df86-cockpit-details,.df86-nl-bundle > details')];
    expandForPrint(printDetails);
  }
  // .88: security and system views; never change server permissions or form values.
  const localBundles=[];
  function localBundle(nodes,host,key,labels,initial){
    if(nodes.length<2||!host)return;
    const bar=document.createElement('div');bar.className='df88-local-header';
    const label=document.createElement('label');label.htmlFor=key;label.textContent='Visualizza';
    const select=detailSelector(key,nodes.map((node,i)=>[String(i),labels[i]]));
    bar.append(label,select);if(host.classList.contains('card-header'))host.append(bar);else host.querySelector('.df88-credential-forms').before(bar);
    const choose=bindDetail({select,nodes,valueOf:(n,i)=>String(i),inactiveClass:'df88-local-inactive',persist:key!=='df88-credentials',initial});
    localBundles.push({nodes,choose});
  }
  if(section==='system'){
    const details=[...main.querySelectorAll('[data-df88-system-detail]')];
    if(details.length>1){const card=details[0].closest('.card');localBundle(details,card.querySelector('.card-header'),'df88-system-detail',['Librerie','Configurazioni']);}
  }
  if(section==='security'){
    const accounts=groups.get('accounts')||[];
    if(accounts.length===2&&accounts.every(n=>['security-accounts','security-roles'].includes(n.id))){
      const wrapper=document.createElement('section');wrapper.className='card mb-3 df88-account-bundle';
      const header=document.createElement('div');header.className='card-header';const title=document.createElement('h2');title.className='card-title';title.textContent='Account e ruoli';header.append(title);wrapper.append(header);
      accounts[0].before(wrapper);accounts.forEach(n=>wrapper.append(n));groups.set('accounts',[wrapper]);
      localBundle(accounts,header,'df88-account-detail',['Account amministrativi','Ruoli e autorizzazioni']);
    }
    const formRow=main.querySelector('.df88-credential-forms');
    if(formRow){const nodes=[...formRow.children];localBundle(nodes,formRow.parentElement,'df88-credentials',['Cambia password','Revoca tutte le sessioni'],'0');formRow.classList.add('df88-credential-active');}
  }
  const revealLocal=el=>{for(const bundle of localBundles){const i=bundle.nodes.findIndex(n=>n===el||n.contains(el));if(i>=0)bundle.choose(String(i));}};
  const pendingMfa=section==='security'&&!!main.querySelector('[data-df88-mfa-pending]');
  const revealReport=el=>{const report=el?.closest('[data-df84-report]');const group=report?.closest('[data-df81-panel]')?.dataset.df81Panel;if(group)bundles.get(group)?.choose(report.dataset.df84Report);};
  const old=main.querySelector(':scope > .df-seo-nav');
  const nav=document.createElement('nav');nav.className='df80-panel-nav df81-tabs df-studio-toolbar';nav.setAttribute('aria-label','Schede della sezione');
  const tabs=new Map();
  const order=section==='api-cache'?['overview','budget','cache','markets','catalog','logs','apps','balancer','diagnostics']:[...groups.keys()];
  let selected='';
  for(const key of order){
    if(!groups.has(key))continue;
    const btn=document.createElement('button');btn.type='button';btn.className='btn btn-sm btn-outline-primary';btn.textContent=labels[key];btn.setAttribute('aria-pressed','false');btn.dataset.df81Tab=key;nav.append(btn);tabs.set(key,btn);
    for(const n of groups.get(key))n.dataset.df81Panel=key;
  }
  if(old){old.replaceWith(nav);}else title.after(nav);
  if(pendingMfa&&tabs.has('mfa')){const b=tabs.get('mfa');b.textContent='Recupero MFA in corso';b.classList.add('df88-mfa-pending-tab');}
  if(section==='dashboard'){
    const refresh=main.querySelector('.df-cockpit-top');
    if(refresh){refresh.classList.add('df86-cockpit-refresh');nav.append(refresh);}
  }
  const top=document.querySelector('.df-admin-topbar');
  const metrics=()=>{const h=top?.getBoundingClientRect().height||0;main.style.setProperty('--df80-top',`${h+4}px`);main.style.setProperty('--df80-scroll',`${h+nav.getBoundingClientRect().height+12}px`);};
  const store='df81-tab-'+section;
  function show(key,scroll=false){
    if(!tabs.has(key))return;
    selected=key;
    for(const [k,nodes] of groups)for(const n of nodes)setPanelVisible(n,k===key,'df81-inactive');
    for(const [k,b] of tabs){b.classList.toggle('active',k===key);b.setAttribute('aria-pressed',String(k===key));}
    writeStored(store,key);
    if(scroll)nav.scrollIntoView({block:'start',behavior:'instant'});
  }
  const fromHash=()=>{let id;try{id=decodeURIComponent(location.hash.slice(1));}catch{return null;}if(!id)return null;const el=document.getElementById(id);return el?.closest('[data-df81-panel]')?.dataset.df81Panel||null;};
  for(const [key,b] of tabs)b.addEventListener('click',()=>{if(key===selected)return;try{if(fromHash()&&fromHash()!==key){const url=new URL(location.href);url.hash='';history.replaceState(null,'',url);}}catch{}show(key,true);});
  window.addEventListener('hashchange',()=>{const k=fromHash();if(k){show(k);const el=document.getElementById(location.hash.slice(1));revealReport(el);revealLocal(el);if(el?.tagName==='DETAILS')el.open=true;el?.scrollIntoView();}});
  // Native validation must reveal an inactive panel before focusing an invalid field.
  main.addEventListener('invalid',e=>{const k=e.target.closest('[data-df81-panel]')?.dataset.df81Panel;if(k&&k!==selected)show(k);revealReport(e.target);revealLocal(e.target);},true);
  const noticeGroup=main.querySelector('.df-log-maintenance .alert-success')?.closest('[data-df81-panel]')?.dataset.df81Panel||[...bundles].find(([,b])=>b.notice)?.[0];
  const openAudit=section==='newsletter'&&main.querySelector('#nl-real-audit[open]')?'audit':null;
  const importNotice=section==='newsletter'&&main.querySelector('[data-df86-import-notice]')?'utilities':null;
  const initial=(pendingMfa?'mfa':null)||fromHash()||noticeGroup||openAudit||importNotice||readStored(store);show(tabs.has(initial)?initial:tabs.keys().next().value);
  if(fromHash()&&!pendingMfa)requestAnimationFrame(()=>{const el=document.getElementById(location.hash.slice(1));revealReport(el);revealLocal(el);if(el?.tagName==='DETAILS')el.open=true;el?.scrollIntoView();});
  if(typeof ResizeObserver==='function'){const ro=new ResizeObserver(metrics);if(top)ro.observe(top);ro.observe(nav);}
  metrics();
})();
