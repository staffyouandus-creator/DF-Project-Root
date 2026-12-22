/* v4.1.40 — single scroll behavior source shared by home, compare and blog. */
(() => {
  'use strict';
  const header=document.getElementById('siteHeader');
  const utility=document.getElementById('utility');
  const clamp01=n=>Math.max(0,Math.min(1,n));
  const reduceMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const scrollBtn=document.getElementById('scrollTopBtn');
  const update=()=>{
    const y=window.scrollY||0;
    if(header){
      // A short subpage cannot be scrolled enough to reveal the menu: keep it
      // visible instead of trapping navigation off-screen (e.g. empty compare).
      const shortSubpage=!utility && document.documentElement.scrollHeight<=window.innerHeight+6;
      const entry=shortSubpage?1:clamp01((y-8)/78);
      const utilityTop=utility?Math.max(220,utility.getBoundingClientRect().top+y-88):760;
      const depth=clamp01((y-60)/Math.max(220,utilityTop-60));
      const alpha=.38+.58*depth;
      const textAlpha=.76+.24*depth;
      header.style.setProperty('--nav-bg-alpha',alpha.toFixed(3));
      header.style.setProperty('--nav-text-alpha',textAlpha.toFixed(3));
      header.style.setProperty('--nav-shadow-alpha',(.025+.13*depth).toFixed(3));
      header.style.transform=`translateY(${(-105+105*entry).toFixed(2)}%)`;
      header.style.opacity=entry.toFixed(3);
      header.classList.toggle('is-sticky',entry>.98);
      header.classList.toggle('is-utility-depth',depth>.82);
      // Keep the initially hidden navigation keyboard-accessible on every page.
      if(header.contains(document.activeElement)){header.style.transform='translateY(0)';header.style.opacity='1';}
    }
    scrollBtn?.classList.toggle('is-visible',y>520);
  };
  update();
  addEventListener('scroll',update,{passive:true});
  addEventListener('resize',update,{passive:true});
  header?.addEventListener('focusin',update);
  header?.addEventListener('focusout',()=>requestAnimationFrame(update));
  scrollBtn?.addEventListener('click',()=>window.scrollTo({top:0,behavior:reduceMotion?'auto':'smooth'}));
})();
