(()=>{const dfStorage={get(k){try{return window.localStorage.getItem(k)}catch(e){return null}},set(k,v){try{window.localStorage.setItem(k,v)}catch(e){/* Optional preference storage is unavailable. */}}};const start=()=>{const root=document.documentElement;const saved=dfStorage.get('df-theme');if(saved)root.dataset.theme=saved;else if(matchMedia('(prefers-color-scheme:dark)').matches)root.dataset.theme='dark';const theme=document.querySelector('[data-theme-toggle]');theme?.addEventListener('click',()=>{const n=root.dataset.theme==='dark'?'light':'dark';root.dataset.theme=n;dfStorage.set('df-theme',n)});document.querySelectorAll('[data-lang-link]').forEach(a=>a.addEventListener('click',()=>{dfStorage.set('df-lang-manual','1');const m=(a.getAttribute('href')||'').match(/\/lang\/(it|en|de|es|fr|nl|pl)\//);if(m)dfStorage.set('df-language',m[1])}));
const cards=[...document.querySelectorAll('.ext-card')],filters=[...document.querySelectorAll('.filter')],vfilters=[...document.querySelectorAll('.vertical-filter')],search=document.querySelector('[data-extension-search]'),clear=document.querySelector('[data-search-clear]'),empty=document.querySelector('.empty-state'),counter=document.querySelector('[data-result-count]');let active='all',vertical='all';const norm=s=>(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase();const visibleLabel=counter?.textContent.replace(/^\d+\s*/, '')||'';const tr=(p,f)=>window.DF_I18N?.t?.(p,f)??f;
function apply(){const q=norm(search?.value.trim());let count=0;cards.forEach(c=>{const tags=(c.dataset.tags||'').split(/\s+/);const cat=c.dataset.category||'';const v=c.dataset.vertical||'shopping';const matchCat=active==='all'||cat===active||tags.includes(active);const matchV=vertical==='all'||v===vertical;const hay=norm(`${c.dataset.search||''} ${c.textContent||''}`);const matchQ=!q||hay.includes(q);const show=matchCat&&matchV&&matchQ;c.hidden=!show;c.classList.toggle('is-filtered-out',!show);c.setAttribute('aria-hidden',show?'false':'true');if(show)count++});empty?.classList.toggle('is-visible',count===0);if(counter){const label=tr(count===1?'catalog.visible_singular':'catalog.visible_plural',visibleLabel);counter.textContent=`${count} ${label}`;}if(empty)empty.textContent=tr('catalog.no_results',empty.textContent);if(clear)clear.hidden=!(search&&search.value);const url=new URL(location.href);if(active!=='all')url.searchParams.set('f',active);else url.searchParams.delete('f');if(vertical!=='all')url.searchParams.set('v',vertical);else url.searchParams.delete('v');if(search?.value.trim())url.searchParams.set('q',search.value.trim());else url.searchParams.delete('q');try{history.replaceState(null,'',url)}catch(e){/* Browsers may restrict History API; keep filters functional. */}}
function activate(f){const exists=filters.some(x=>x.dataset.filter===f);active=exists?f:'all';filters.forEach(x=>{const on=x.dataset.filter===active;x.classList.toggle('is-active',on);x.setAttribute('aria-pressed',on?'true':'false')});apply()}
function activateVertical(v){const exists=vfilters.some(x=>x.dataset.verticalFilter===v);vertical=exists?v:'all';vfilters.forEach(x=>{const on=x.dataset.verticalFilter===vertical;x.classList.toggle('is-active',on);x.setAttribute('aria-pressed',on?'true':'false')});apply()}
filters.forEach(b=>b.addEventListener('click',()=>activate(b.dataset.filter)));vfilters.forEach(b=>b.addEventListener('click',()=>activateVertical(b.dataset.verticalFilter)));search?.addEventListener('input',apply);clear?.addEventListener('click',()=>{search.value='';search.focus();apply()});document.querySelectorAll('[data-filter-jump]').forEach(a=>a.addEventListener('click',e=>{const f=a.dataset.filterJump;if(filters.length){e.preventDefault();activate(f);setTimeout(()=>document.querySelector('#catalog')?.scrollIntoView({behavior:'smooth',block:'start'}),30)}}));document.querySelectorAll('[data-vertical-jump]').forEach(a=>a.addEventListener('click',e=>{const v=a.dataset.verticalJump;if(vfilters.length){e.preventDefault();activateVertical(v);activate('all');setTimeout(()=>document.querySelector('#catalog')?.scrollIntoView({behavior:'smooth',block:'start'}),30)}}));if(cards.length){const p=new URLSearchParams(location.search);if(search&&p.get('q'))search.value=p.get('q');const requestedF=p.get('f')||'all';const requestedV=p.get('v')||'all';activate(requestedF);activateVertical(requestedV)}
const io='IntersectionObserver'in window?new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('is-visible');io.unobserve(e.target)}}),{threshold:.06}):null;document.querySelectorAll('.reveal').forEach(el=>io?io.observe(el):el.classList.add('is-visible'));const bt=document.querySelector('.back-top');const onScroll=()=>bt?.classList.toggle('is-visible',scrollY>500);addEventListener('scroll',onScroll,{passive:true});onScroll();bt?.addEventListener('click',()=>scrollTo({top:0,behavior:'smooth'}));const lb=document.querySelector('[data-lightbox]'),lbimg=document.querySelector('[data-lightbox-img]');document.querySelectorAll('[data-lightbox-src]').forEach(b=>b.addEventListener('click',()=>{if(!lb||!lbimg)return;lbimg.src=b.dataset.lightboxSrc;lb.hidden=false;document.body.style.overflow='hidden'}));function closeLb(){if(!lb)return;lb.hidden=true;if(lbimg)lbimg.src='';document.body.style.overflow=''}document.querySelector('[data-lightbox-close]')?.addEventListener('click',closeLb);lb?.addEventListener('click',e=>{if(e.target===lb)closeLb()});addEventListener('keydown',e=>{if(e.key==='Escape')closeLb()});document.querySelectorAll('[data-carousel]').forEach(car=>{const el=car.querySelector('.swiper'),prev=car.querySelector('[data-carousel-prev]'),next=car.querySelector('[data-carousel-next]'),pag=car.querySelector('[data-carousel-dots]'),counter=car.querySelector('[data-carousel-counter]'),progress=car.querySelector('[data-carousel-progress]'),slides=[...car.querySelectorAll('.media-slide')];if(!el||!slides.length)return;const tail=(counter?.textContent.match(/\s([^\d/].*)$/)||[])[1]||'';const paint=i=>{const idx=Math.max(0,Math.min(slides.length-1,i||0));if(counter)counter.textContent=`${idx+1} / ${slides.length}${tail?' '+tail.trim():''}`;if(progress)progress.style.width=`${((idx+1)/slides.length)*100}%`};if(window.Swiper){const sw=new Swiper(el,{slidesPerView:1,spaceBetween:18,speed:520,grabCursor:true,watchOverflow:true,resistanceRatio:.65,touchRatio:1,threshold:4,simulateTouch:true,allowTouchMove:true,touchStartPreventDefault:false,keyboard:{enabled:true,onlyInViewport:true},a11y:{enabled:true},navigation:{prevEl:prev,nextEl:next},pagination:{el:pag,clickable:true,dynamicBullets:slides.length>7},autoHeight:true,observer:true,observeParents:true,roundLengths:true,on:{init(s){paint(s.activeIndex)},slideChange(s){paint(s.activeIndex)},resize(s){paint(s.activeIndex)}}});el.addEventListener('pointerdown',()=>el.classList.add('is-dragging'));addEventListener('pointerup',()=>el.classList.remove('is-dragging'),{passive:true})}else{el.style.overflowX='auto';el.style.scrollSnapType='x mandatory';slides.forEach(s=>s.style.scrollSnapAlign='start');let idx=0,raf=0;const upd=()=>{const pts=slides.map(s=>Math.abs((s.offsetLeft-el.offsetLeft)-el.scrollLeft));idx=pts.indexOf(Math.min(...pts));paint(idx);if(prev)prev.disabled=idx===0;if(next)next.disabled=idx===slides.length-1;[...pag?.querySelectorAll('button')||[]].forEach((b,i)=>b.classList.toggle('is-active',i===idx))};const go=i=>{i=Math.max(0,Math.min(slides.length-1,i));el.scrollTo({left:slides[i].offsetLeft-el.offsetLeft,behavior:'smooth'})};if(pag){pag.innerHTML='';slides.forEach((_,i)=>{const b=document.createElement('button');b.type='button';b.setAttribute('aria-label',String(i+1));b.addEventListener('click',()=>go(i));pag.appendChild(b)})}prev?.addEventListener('click',()=>go(idx-1));next?.addEventListener('click',()=>go(idx+1));el.addEventListener('scroll',()=>{cancelAnimationFrame(raf);raf=requestAnimationFrame(upd)},{passive:true});el.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();go(idx+1)}else if(e.key==='ArrowLeft'){e.preventDefault();go(idx-1)}});upd()}});
;document.querySelectorAll('[data-visual-carousel]').forEach(car=>{const vp=car.querySelector('[data-visual-viewport]'),track=car.querySelector('[data-visual-track]'),items=[...car.querySelectorAll('.mini-app')],prev=car.querySelector('[data-visual-prev]'),next=car.querySelector('[data-visual-next]'),counter=car.querySelector('[data-visual-counter]'),progress=car.querySelector('[data-visual-progress]');if(!vp||!track||!items.length)return;let idx=0,raf=0,timer=0,paused=false;const reduce=matchMedia('(prefers-reduced-motion: reduce)').matches;const pos=i=>Math.max(0,Math.min(items.length-1,i));const paint=i=>{idx=pos(i);if(counter)counter.textContent=`${idx+1} / ${items.length}`;if(progress)progress.style.width=`${((idx+1)/items.length)*100}%`;if(prev)prev.disabled=idx===0;if(next)next.disabled=idx===items.length-1};const nearest=()=>{const left=vp.scrollLeft;let best=0,dist=Infinity;items.forEach((el,i)=>{const d=Math.abs(el.offsetLeft-track.offsetLeft-left);if(d<dist){dist=d;best=i}});return best};const go=i=>{i=pos(i);vp.scrollTo({left:items[i].offsetLeft-track.offsetLeft,behavior:reduce?'auto':'smooth'});paint(i)};prev?.addEventListener('click',()=>go(idx-1));next?.addEventListener('click',()=>go(idx+1));vp.addEventListener('scroll',()=>{cancelAnimationFrame(raf);raf=requestAnimationFrame(()=>paint(nearest()))},{passive:true});vp.addEventListener('keydown',e=>{if(e.key==='ArrowRight'){e.preventDefault();go(idx+1)}else if(e.key==='ArrowLeft'){e.preventDefault();go(idx-1)}});const stop=()=>{paused=true;if(timer)clearInterval(timer)};const startAuto=()=>{paused=false;if(reduce)return;if(timer)clearInterval(timer);timer=setInterval(()=>{if(document.hidden||paused)return;go(idx>=items.length-1?0:idx+1)},4200)};car.addEventListener('mouseenter',stop);car.addEventListener('mouseleave',startAuto);car.addEventListener('focusin',stop);car.addEventListener('focusout',()=>setTimeout(()=>{if(!car.contains(document.activeElement))startAuto()},0));vp.addEventListener('pointerdown',stop,{passive:true});vp.addEventListener('pointerup',startAuto,{passive:true});document.addEventListener('visibilitychange',()=>{if(document.hidden)stop();else startAuto()});paint(0);startAuto()});
};const ready=window.dfI18nReady;if(ready&&typeof ready.finally==='function')ready.finally(start);else start();})();
document.addEventListener('error',function(e){const img=e.target;if(img&&img.tagName==='IMG'&&img.dataset&&img.dataset.fallback){img.removeAttribute('data-fallback');img.src=img.dataset.fallback;}},true);


// 9.1 header: sticky glass to opaque, accessible mobile navigation and language selector.
(function(){
  const head=document.querySelector('[data-site-header]');
  if(!head)return;
  const btn=document.querySelector('[data-mobile-nav-toggle]');
  const mobile=document.querySelector('[data-mobile-nav]');
  const langBtn=document.querySelector('[data-lang-toggle]');
  const lang=document.querySelector('.lang-wrap');
  const reflect=()=>head.classList.toggle('is-scrolled',window.scrollY>18);
  window.addEventListener('scroll',reflect,{passive:true});reflect();
  function closeMobile(){if(!mobile||!btn)return;mobile.hidden=true;btn.setAttribute('aria-expanded','false');head.classList.remove('mobile-open')}
  btn?.addEventListener('click',()=>{const opening=!!mobile.hidden;mobile.hidden=!opening;btn.setAttribute('aria-expanded',String(opening));head.classList.toggle('mobile-open',opening);lang?.classList.remove('is-open');langBtn?.setAttribute('aria-expanded','false')});
  mobile?.querySelectorAll('a').forEach(a=>a.addEventListener('click',closeMobile));
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){const wasMobile=!!mobile&&!mobile.hidden,wasLang=!!lang?.classList.contains('is-open');closeMobile();lang?.classList.remove('is-open');langBtn?.setAttribute('aria-expanded','false');if(wasMobile)btn?.focus();else if(wasLang)langBtn?.focus()}});
  document.addEventListener('click',e=>{if(mobile&&!mobile.hidden&&!head.contains(e.target))closeMobile();if(lang&&!lang.contains(e.target)){lang.classList.remove('is-open');langBtn?.setAttribute('aria-expanded','false')}});
  langBtn?.addEventListener('click',()=>{
    const opening=!lang?.classList.contains('is-open');
    lang?.classList.toggle('is-open',opening);
    langBtn.setAttribute('aria-expanded',String(opening));
    if(opening)closeMobile();
  });
  langBtn?.addEventListener('keydown',e=>{
    if(e.key==='ArrowDown'){
      e.preventDefault();
      if(!lang?.classList.contains('is-open'))langBtn.click();
      lang?.querySelector('.lang-menu a[aria-current="page"]')?.focus();
    }
  });
  lang?.querySelectorAll('.lang-menu a').forEach((a,i,items)=>a.addEventListener('keydown',e=>{
    if(e.key==='ArrowDown'||e.key==='ArrowUp'){
      e.preventDefault();items[(i+(e.key==='ArrowDown'?1:-1)+items.length)%items.length].focus();
    } else if(e.key==='Home'||e.key==='End'){
      e.preventDefault();items[e.key==='Home'?0:items.length-1].focus();
    } else if(e.key==='Tab'){
      lang.classList.remove('is-open');langBtn?.setAttribute('aria-expanded','false');
    }
  }));
  window.addEventListener('resize',()=>{if(innerWidth>1020)closeMobile()},{passive:true});
})();

/* 9.2.4: accessible collapsible contact and deep-link handling. */
(() => {
 const toggle = document.getElementById('hubContactToggle');
 const panel = document.getElementById('expandedContactForm');
 if (!toggle || !panel) return;
 let closingTimer;
 function openContact(open, focusTrigger=false) {
   clearTimeout(closingTimer);
   const label=toggle.querySelector('[data-contact-toggle-label]');
   toggle.setAttribute('aria-expanded', String(open));
   if (label) label.textContent=toggle.dataset[open?'labelClose':'labelOpen'] || '';
   if (open) {
      panel.hidden=false;
      panel.classList.remove('is-closing');
      void panel.offsetWidth;
      panel.classList.add('is-open');
   } else {
      panel.classList.remove('is-open');
      panel.classList.add('is-closing');
      closingTimer=setTimeout(() => {panel.hidden=true;panel.classList.remove('is-closing');},170);
      if (focusTrigger) toggle.focus();
   }
 }
 toggle.addEventListener('click',() => openContact(toggle.getAttribute('aria-expanded')!=='true'));
 document.addEventListener('keydown',e=>{if(e.key==='Escape' && toggle.getAttribute('aria-expanded')==='true')openContact(false,true)});
 // The contact form stays collapsed during ordinary browsing but opens when a user
 // reaches this section from a navigation link (even from another localized page).
 function openFromHash() { let hash=location.hash; try { hash=decodeURIComponent(hash); } catch(e) { return; } if (hash==='#contatti') openContact(true); }
 window.addEventListener('hashchange',openFromHash);
 document.addEventListener('click',event=>{
   const link=event.target.closest('a[href]');
   if (!link) return;
   const destination=new URL(link.href,location.href);
   if (destination.origin===location.origin && destination.pathname===location.pathname && destination.hash==='#contatti') openContact(true);
 });
 if (panel.querySelector('.contact-notice') || location.hash==='#contatti') openContact(true);
})();
