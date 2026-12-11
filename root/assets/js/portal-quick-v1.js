/* Search Tool 'Scelte rapide' in a native, accessible horizontal carousel. */
(function () {
  'use strict';
  const root = document.querySelector('[data-quick-carousel]');
  if (!root) return;
  const viewport = root.querySelector('[data-quick-viewport]');
  const cards = Array.from(root.querySelectorAll('.df-quick-card'));
  const prev = root.querySelector('[data-quick-prev]');
  const next = root.querySelector('[data-quick-next]');
  if (!viewport || !prev || !next || !cards.length) return;
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function update() {
    const max = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
    prev.disabled = viewport.scrollLeft <= 2;
    next.disabled = viewport.scrollLeft >= max - 2;
  }
  function move(direction) {
    const first = cards[0];
    const step = cards.length > 1 ? cards[1].offsetLeft - first.offsetLeft : first.offsetWidth;
    const count = Math.max(1, Math.floor((viewport.clientWidth + 1) / Math.max(1,step)));
    const offset = Math.round(viewport.scrollLeft / Math.max(1,step));
    const index = Math.max(0,Math.min(cards.length-1,offset + direction*count));
    const x = Math.max(0,Math.min(viewport.scrollWidth-viewport.clientWidth,cards[index].offsetLeft-first.offsetLeft));
    viewport.scrollTo({left:x,behavior:reducedMotion?'auto':'smooth'});
  }
  prev.addEventListener('click', () => move(-1));
  next.addEventListener('click', () => move(1));
  viewport.addEventListener('scroll',update,{passive:true});
  viewport.addEventListener('keydown', event => {
    if (event.target !== viewport) return;
    if (event.key === 'ArrowLeft') {event.preventDefault();move(-1);}
    if (event.key === 'ArrowRight') {event.preventDefault();move(1);}
  });
  window.addEventListener('resize',update);
  update();
})();
