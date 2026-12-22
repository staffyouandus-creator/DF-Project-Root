(() => {
  'use strict';
  const header=document.querySelector('.df-shared-header'); if(!header || window.DF_BOOTSTRAP)return;
  const menu=document.getElementById('mainNav'), navToggle=document.getElementById('dfNavToggle');
  const langToggle=document.getElementById('languagePicker'),langMenu=document.getElementById('languageMenu');
  const theme=document.getElementById('themeToggle'), storageKey='df-theme';
  const closeNav=()=>{menu?.classList.remove('show');navToggle?.setAttribute('aria-expanded','false')};
  navToggle?.addEventListener('click',()=>{const opened=menu?.classList.toggle('show');navToggle.setAttribute('aria-expanded',String(!!opened));});
  menu?.querySelectorAll('.nav-link').forEach(a=>a.addEventListener('click',closeNav));
  langToggle?.addEventListener('click',()=>{const show=langMenu.hidden;langMenu.hidden=!show;langToggle.setAttribute('aria-expanded',String(show));});
  langMenu?.addEventListener('click',e=>{const b=e.target.closest('[data-lang]');if(!b)return;
    const l=b.dataset.lang, url=new URL(location.href);
    if(location.pathname.endsWith('/blog/')) {
      // Keep a translated article slug only where a curated translation exists.
      // For other articles, show that language's index; never claim it is translated.
      const hasEdition=!!document.querySelector('meta[name="df-blog-translation"][content="available"]');
      if(l!=='it' && !hasEdition)url.searchParams.delete('article');
      for(const name of ['category','q','page'])url.searchParams.delete(name);
      if(l==='it')url.searchParams.delete('lang');else url.searchParams.set('lang',l);
    } else { url.searchParams.set('lang',l); }
    location.assign(url.toString());
  });
  document.addEventListener('click',e=>{if(!e.target.closest('.language-picker-wrap')&&langMenu){langMenu.hidden=true;langToggle?.setAttribute('aria-expanded','false');}});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){if(langMenu)langMenu.hidden=true;langToggle?.setAttribute('aria-expanded','false');closeNav();}});
  const applyTheme=mode=>{document.documentElement.dataset.theme=mode;const icon=theme?.querySelector('[data-theme-icon]');if(icon)icon.dataset.mode=mode;};
  let saved='';try{saved=localStorage.getItem(storageKey)||'';}catch(_){ /* storage can be blocked */ }
  applyTheme(saved==='light'||saved==='dark'?saved:(matchMedia('(prefers-color-scheme:dark)').matches?'dark':'light'));
  theme?.addEventListener('click',()=>{const mode=document.documentElement.dataset.theme==='dark'?'light':'dark';applyTheme(mode);try{localStorage.setItem(storageKey,mode);}catch(_){}});
})();
