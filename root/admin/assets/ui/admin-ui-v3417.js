/* Only presentation preferences. Never read credentials, tokens or sessions. */
(() => {
  'use strict';
  const root = document.documentElement;
  const key = 'df-admin-ui-theme';
  const button = document.querySelector('[data-df-theme]');
  let theme = 'light';
  try {
    const saved = localStorage.getItem(key);
    if (saved === 'dark' || saved === 'light') theme = saved;
    else if (window.matchMedia('(prefers-color-scheme: dark)').matches) theme = 'dark';
  } catch (_) { /* storage may be disabled */ }
  function apply(value) {
    root.setAttribute('data-bs-theme', value);
    if (button) {
      const dark = value === 'dark';
      button.setAttribute('aria-pressed', String(dark));
      button.setAttribute('aria-label', 'Tema scuro');
      button.querySelector('[data-df-theme-label]').textContent = 'Tema scuro';
      button.hidden = false;
    }
  }
  apply(theme);
  if (button) button.addEventListener('click', () => {
    theme = theme === 'dark' ? 'light' : 'dark';
    apply(theme);
    try { localStorage.setItem(key, theme); } catch (_) { /* optional preference */ }
  });
  const toggle = document.querySelector('[data-df-menu]');
  const nav = document.getElementById('df-admin-nav');
  if (!toggle || !nav) return;
  const mobile = window.matchMedia('(max-width: 991.98px)');
  function menu(open) {
    nav.hidden = !open;
    toggle.setAttribute('aria-expanded', String(open));
  }
  function layout() {
    toggle.hidden = !mobile.matches;
    menu(!mobile.matches);
  }
  layout();
  mobile.addEventListener('change', layout);
  toggle.addEventListener('click', () => menu(nav.hidden));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && mobile.matches && !nav.hidden && (nav.contains(document.activeElement) || document.activeElement === toggle)) {
      menu(false); toggle.focus();
    }
  });
})();
/* Local editorial preview: text nodes only, never executable HTML. */
(() => {
  'use strict';
  const editor = document.getElementById('blog-body');
  const tools = document.querySelector('[data-df-blog-tools]');
  if (!editor || !tools || editor.disabled) return;
  tools.hidden = false;
  tools.addEventListener('click', event => {
    const button = event.target.closest('[data-df-blog-format]');
    if (!button) return;
    const op = button.dataset.dfBlogFormat;
    if (op === 'preview') {
      const out = document.getElementById('blog-preview-body');
      document.getElementById('blog-preview-title').textContent = document.getElementById('blog-title').value || 'Titolo articolo';
      document.getElementById('blog-preview-summary').textContent = document.getElementById('blog-summary').value;
      document.getElementById('blog-preview-label').textContent = 'Anteprima locale (non salvata)';
      out.replaceChildren();
      editor.value.split(/\n\s*\n/).forEach(part => {
        if (!part.trim()) return;
        const heading = part.startsWith('## ');
        const el = document.createElement(heading ? 'h3' : 'p');
        el.textContent = heading ? part.slice(3) : part;
        out.append(el);
      });
      return;
    }
    const start = editor.selectionStart, end = editor.selectionEnd;
    const value = editor.value.slice(start, end);
    const insert = op === 'heading' ? '\n\n## '+(value || 'Titolo sezione')+'\n\n' : '\n\n'+value+'\n\n';
    if (editor.value.length - (end-start) + insert.length > editor.maxLength) return;
    editor.setRangeText(insert, start, end, 'end'); editor.focus();
  });
})();

/* HF7: informational countdown only; never renew privileges or session from JS. */
(() => {
  'use strict';
  const link=document.querySelector('[data-df-stepup-seconds]');if(!link)return;
  const label=link.querySelector('[data-df-stepup-label]'),caption=link.querySelector('[data-df-stepup-caption]');
  const start=Date.now(),seconds=Number(link.dataset.dfStepupSeconds);if(!Number.isFinite(seconds))return;
  let timer;
  function tick(){const left=Math.max(0,seconds-Math.floor(Math.max(0,Date.now()-start)/1000));
    link.dataset.dfExpired=String(left===0);const duration=left>=86400?Math.floor(left/86400)+' g '+Math.floor(left%86400/3600)+' h':left>=3600?Math.floor(left/3600)+' h '+Math.floor(left%3600/60)+' min':String(Math.floor(left/60)).padStart(2,'0')+':'+String(left%60).padStart(2,'0');label.textContent=left?'MFA · '+duration:'Rinnova MFA';
    caption.textContent=left?'Sicurezza critica':'Verifica critica da rinnovare';if(!left&&timer)clearInterval(timer);
  }
  tick();if(seconds>0)timer=setInterval(tick,1000);document.addEventListener('visibilitychange',tick);
})();

/* HF10: WordPress-style direct sorting, separate column filters. Local rows only. */
(() => {
  'use strict';
  const collator = new Intl.Collator('it', {numeric:true,sensitivity:'base'});
  const clean=s=>s.trim().replace(/\s+/g,' ');
  const norm=s=>clean(s).normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLocaleLowerCase('it');
  function cellText(cell){
    const copy=cell.cloneNode(true);
    copy.querySelectorAll('progress,.df-stat-meter,input,select,button,svg,.visually-hidden').forEach(e=>e.remove());
    // Preserve separation between nested labels, badges and dates.
    copy.querySelectorAll('br,div,p,small').forEach(e=>e.before(' '));
    return clean(copy.textContent||'');
  }
  function scalar(s){
    if(/^(N\/D|—|–|-|)$/i.test(s))return null;
    const date=s.match(/^(\d{2})\/(\d{2})\/(\d{4})(?:\s+(\d{2}):(\d{2})(?::(\d{2}))?)?(?:\s|$)/);
    if(date)return Date.UTC(+date[3],+date[2]-1,+date[1],+(date[4]||0),+(date[5]||0),+(date[6]||0));
    const iso=s.match(/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?(?=\s|$)/);
    if(iso)return Date.parse(iso[0].replace(' ','T')+(iso[0].length>10?'Z':''));
    const duration=s.match(/^(?:(\d+)\s*min\s*)?(?:(\d+)\s*s)?$/);
    if(duration&&(duration[1]||duration[2]))return +(duration[1]||0)*60+ +(duration[2]||0);
    if(/^[+-]?\d+(?:[.\s]\d{3})*(?:,\d+)?\s*%?$/.test(s))return Number(s.replace(/[.\s%]/g,'').replace(',','.'));
    if(/^[+-]?\d+\.\d+$/.test(s))return Number(s);
    return s;
  }
  function el(tag,cls,text){const e=document.createElement(tag);if(cls)e.className=cls;if(text!==undefined)e.textContent=text;return e;}
  function btn(cls,text,cb){const b=el('button',cls,text);b.type='button';b.addEventListener('click',cb);return b;}
  function funnel(){const svg=document.createElementNS('http://www.w3.org/2000/svg','svg');svg.setAttribute('viewBox','0 0 16 16');svg.setAttribute('aria-hidden','true');svg.setAttribute('focusable','false');const path=document.createElementNS(svg.namespaceURI,'path');path.setAttribute('d','M2.5 3h11L9.5 8v4l-3 1V8z');path.setAttribute('fill','none');path.setAttribute('stroke','currentColor');path.setAttribute('stroke-linejoin','round');path.setAttribute('stroke-width','1.3');svg.append(path);return svg;}
  document.querySelectorAll('main table').forEach(table=>{
    if(table.dataset.dfSmartTable||!table.tHead||table.tHead.rows.length!==1||table.tBodies.length!==1)return;
    const headers=Array.from(table.tHead.rows[0].cells),body=table.tBodies[0];
    if(headers.some(h=>h.colSpan!==1||h.rowSpan!==1))return;
    const rows=Array.from(body.rows).filter(r=>r.cells.length===headers.length&&Array.from(r.cells).every(c=>c.colSpan===1&&c.rowSpan===1));
    if(!rows.length)return;
    const cols=headers.map((h,i)=>({h,i,label:cellText(h)})).filter(c=>c.label&&!c.h.querySelector('input,button,select,a')&&!/^(azioni|azione|selezione|modifica)$/i.test(c.label));
    if(!cols.length)return;
    table.dataset.dfSmartTable='true';
    const values=new Map(rows.map(r=>[r,Array.from(r.cells).map(cellText)]));
    const original=new Map(rows.map((r,i)=>[r,i]));
    const filters=new Map();let order=null,active=null;
    const tools=el('div','df-table-tools');tools.hidden=true;
    const info=el('small','df-table-info');info.setAttribute('aria-live','polite');
    const reset=btn('btn btn-sm btn-outline-secondary','Azzera filtri e ordine',()=>{filters.clear();order=null;input.value='';update();});
    tools.append(info,reset);
    const controls=el('div','df-table-controls');controls.hidden=true;
    const label=el('label','df-table-label');const input=el('input','form-control form-control-sm df-table-query');input.type='search';input.placeholder='Cerca in questa colonna';
    const title=el('strong','df-table-title');label.append(title,input);
    const clear=btn('btn btn-sm btn-outline-secondary','Azzera colonna',()=>{if(active)filters.delete(active.i);input.value='';update();input.focus();});
    function hide(){controls.hidden=true;cols.forEach(c=>c.filter.setAttribute('aria-expanded','false'));if(active)active.filter.focus();}
    const close=btn('btn btn-sm btn-outline-secondary','Chiudi',hide);controls.append(label,clear,close);
    const wrapper=table.closest('.table-responsive')||table;wrapper.before(tools,controls);
    function update(){
      const sorted=[...rows];if(order)sorted.sort((a,b)=>{const x=scalar(values.get(a)[order.i]),y=scalar(values.get(b)[order.i]);if(x===null||y===null)return x===y?original.get(a)-original.get(b):x===null?1:-1;const cmp=typeof x==='number'&&typeof y==='number'?x-y:collator.compare(String(x),String(y));return order.dir*cmp||original.get(a)-original.get(b);});
      let count=0;sorted.forEach(r=>{const visible=[...filters].every(([i,q])=>norm(values.get(r)[i]).includes(q));r.classList.toggle('df-table-filtered-out',!visible);if(visible)count++;body.append(r);});
      cols.forEach(c=>{const selected=order?.i===c.i;c.h.setAttribute('aria-sort',selected?(order.dir===1?'ascending':'descending'):'none');c.sort.dataset.direction=selected?(order.dir===1?'asc':'desc'):'none';c.sort.setAttribute('aria-label',`Ordina ${c.label} ${selected&&order.dir===1?'in ordine decrescente':'in ordine crescente'}`);c.filter.classList.toggle('df-table-active',filters.has(c.i));c.filter.setAttribute('aria-label',`Filtra ${c.label}${filters.has(c.i)?' (attivo)':''}`);});
      info.textContent=`${count}/${rows.length} righe di questa pagina · ${filters.size} filtri attivi`;
      tools.hidden=!order&&!filters.size;
      if(table.querySelector('input[form="nl-real-selected"]'))document.dispatchEvent(new CustomEvent('df-table-filter',{detail:{active:filters.size>0}}));
    }
    cols.forEach(c=>{
      const group=el('span','df-table-heading');
      c.sort=btn('df-table-header',undefined,()=>{order={i:c.i,dir:order?.i===c.i?-order.dir:1};update();});c.sort.dataset.direction='none';c.sort.title='Ordina '+c.label;c.sort.setAttribute('aria-label',`Ordina ${c.label} in ordine crescente`);
      while(c.h.firstChild)c.sort.append(c.h.firstChild);
      const arrows=el('span','df-table-arrows');arrows.setAttribute('aria-hidden','true');arrows.append(el('span','df-table-up'),el('span','df-table-down'));c.sort.append(arrows);
      c.filter=btn('df-table-filter',undefined,()=>{if(active===c&&!controls.hidden){hide();return;}active=c;cols.forEach(x=>x.filter.setAttribute('aria-expanded',String(x===c)));title.textContent=c.label;input.value=filters.get(c.i)||'';controls.hidden=false;input.focus();});
      c.filter.append(funnel());c.filter.title='Filtra '+c.label;c.filter.setAttribute('aria-label','Filtra '+c.label);c.filter.setAttribute('aria-expanded','false');c.h.setAttribute('aria-sort','none');group.append(c.sort,c.filter);c.h.append(group);
    });
    input.addEventListener('input',()=>{if(!active)return;const q=norm(input.value);if(q)filters.set(active.i,q);else filters.delete(active.i);update();});
    controls.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();hide();}});
    // Do not submit the enclosing admin form when pressing Enter in a local filter.
    input.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault();});
  });
})();
