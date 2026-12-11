/* UI only. Native anchor remains usable without JavaScript. */
(() => {
  'use strict';
  const link = document.querySelector('[data-df-scroll-top]');
  const bar = document.querySelector('.df-admin-topbar');
  if (!link || !bar) return;
  const sync = () => { link.hidden = window.scrollY < 240 && document.activeElement !== link; };
  window.addEventListener('scroll', sync, {passive: true});
  window.addEventListener('resize', sync, {passive: true});
  link.addEventListener('blur', sync);
  link.addEventListener('click', event => {
    if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const top = document.getElementById('df-admin-page-top');
    if (top) top.focus({preventScroll: true});
    window.scrollTo({top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'});
  });
  sync();
})();
