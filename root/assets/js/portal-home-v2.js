(function () {
  'use strict';

  const root = document.documentElement;
  const announcement = document.querySelector('[data-announcement]');
  const announcementClose = document.querySelector('[data-announcement-close]');
  if (announcement && announcementClose) {
    const preferenceKey = 'df-announcement-dismissed';
    function restoreAnnouncement() {
      let dismissed = root.classList.contains(preferenceKey);
      for (const storage of ['localStorage', 'sessionStorage']) {
        try { dismissed = dismissed || window[storage].getItem(preferenceKey) === '1'; }
        catch (_) { /* Storage may be disabled. */ }
      }
      if (dismissed) root.classList.add(preferenceKey);
    }
    restoreAnnouncement();
    announcementClose.addEventListener('click', function () {
      if (document.activeElement === announcementClose) document.querySelector('.df-brand')?.focus();
      root.classList.add(preferenceKey);
      try { window.localStorage.setItem(preferenceKey, '1'); }
      catch (_) {
        try { window.sessionStorage.setItem(preferenceKey, '1'); }
        catch (_) { /* Still hide for the current document. */ }
      }
    });
    window.addEventListener('pageshow', restoreAnnouncement);
    window.addEventListener('storage', function (event) {
      if (event.key === preferenceKey && event.newValue === '1') restoreAnnouncement();
    });
  }

  // Keep keyboard focus and anchor targets clear of the sticky header.
  const header = document.querySelector('.df-header');
  if (header) {
    root.classList.add('df-portal-focus-offset');
    const updateHeaderOffset = () => root.style.setProperty('--df-sticky-offset', `${Math.ceil(header.getBoundingClientRect().height) + 12}px`);
    updateHeaderOffset();
    if ('ResizeObserver' in window) new ResizeObserver(updateHeaderOffset).observe(header);
    window.addEventListener('resize', updateHeaderOffset);
  }
  const skipMain = document.querySelector('.df-skip-main');
  skipMain?.addEventListener('click', () => {
    const target = document.getElementById(skipMain.hash.slice(1));
    if (target) target.focus({preventScroll:true});
  });

  // Commerce portal couples locale and storefront. Search/Compare keep their explicit tools market.
  const localeSelect = document.querySelector('[data-portal-lang-select]');
  const localePicker = document.querySelector('[data-portal-language-picker]');
  const localeTrigger = localePicker?.querySelector('[data-portal-lang-trigger]');
  const localeMenu = localePicker?.querySelector('.df-portal-language-menu');
  const langCodes = ['it','en','de','fr','es','nl','pl'];
  function setSiteLanguage(selected) {
    if (!langCodes.includes(selected)) return;
    const url = new URL(window.location.href);
    url.searchParams.set('ui_lang', selected);
    if (document.body.classList.contains('df-compare-portal')) {
      url.searchParams.set('lang', selected);
    } else if (document.body.classList.contains('df-search-portal')) {
      // Search's product catalog has five curated locales; unsupported NL/PL
      // correctly uses its explicit English content fallback, not Italian.
      url.searchParams.set('lang', ['nl','pl'].includes(selected) ? 'en' : selected);
    } else if (url.pathname.startsWith('/blog/')) {
      url.searchParams.set('lang', ['nl','pl'].includes(selected) ? 'en' : selected);
    } else if (/^\/(?:$|natale\/$|offerte\/$|(?:categorie|collezioni)\/(?:[a-z0-9-]+\/)?$)/.test(url.pathname)) {
      url.searchParams.set('market', ({it:'IT',en:'UK',de:'DE',fr:'FR',es:'ES',nl:'NL',pl:'PL'})[selected]);
    }
    window.location.assign(url.pathname + url.search + url.hash);
  }
  if (localeSelect) localeSelect.addEventListener('change', () => setSiteLanguage(String(localeSelect.value||'it').toLowerCase()));
  if (localeTrigger && localeMenu && localeSelect) {
    const options = Array.from(localeMenu.querySelectorAll('[data-portal-lang-choice]'));
    const close = () => {localeMenu.hidden=true;localeTrigger.setAttribute('aria-expanded','false');};
    const open = (last = false) => {
      localeMenu.hidden=false;localeTrigger.setAttribute('aria-expanded','true');
      (options[last ? options.length-1 : 0])?.focus();
    };
    localeTrigger.addEventListener('click', () => localeMenu.hidden ? open() : close());
    localePicker.addEventListener('focusout', e => {
      if (!localePicker.contains(e.relatedTarget)) close();
    });
    options.forEach((option,i) => {
      option.addEventListener('click', () => {
        localeSelect.value=option.dataset.portalLangChoice;
        localeSelect.dispatchEvent(new Event('change', {bubbles:true}));
      });
      option.addEventListener('keydown', e => {
        if (e.key==='Escape') {e.preventDefault();e.stopPropagation();localeTrigger.focus();close();}
        if (e.key==='ArrowDown'||e.key==='ArrowUp') {
          e.preventDefault();options[(i+(e.key==='ArrowDown'?1:-1)+options.length)%options.length].focus();
        }
        if (e.key==='Home'||e.key==='End') {e.preventDefault();options[e.key==='Home'?0:options.length-1].focus();}
      });
    });
    localeTrigger.addEventListener('keydown', e=>{
      if (e.key==='ArrowDown'||e.key==='ArrowUp') {
        e.preventDefault();open(e.key==='ArrowUp');
      }
      if (e.key==='Escape') close();
    });
    document.addEventListener('click',e=>{if(!localePicker.contains(e.target))close();});
    document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!localeMenu.hidden){close();localeTrigger.focus();}});
  }

  // Main hero: randomized server-side before images are selected, independent autoplay.
  const slider = document.querySelector('[data-main-slider]');
  if (slider) {
    const slides = Array.from(slider.querySelectorAll('[data-main-slide]'));
    const dots = Array.from(slider.querySelectorAll('[data-slide-to]'));
    const previous = slider.querySelector('[data-slide-prev]');
    const next = slider.querySelector('[data-slide-next]');
    const toggle = slider.querySelector('[data-main-toggle]');
    const status = slider.querySelector('[data-main-status]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let active = Math.max(0, slides.findIndex(slide => slide.classList.contains('is-active')));
    let timer = null, paused = motion.matches, hovered = slider.matches(':hover'), touched = false, inView = true;
    function show(index, manual = false) {
      if (!slides.length || !Number.isFinite(index)) return;
      active = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => {
        const current = i === active;
        slide.classList.toggle('is-active', current);
        slide.setAttribute('aria-hidden', current ? 'false' : 'true');
        slide.tabIndex = current ? 0 : -1;
        if (current) { const img = slide.querySelector('img'); if (img) img.loading = 'eager'; }
      });
      if (manual && status) status.textContent = `${status.dataset.label} ${active+1} / ${slides.length}: ${slides[active].getAttribute('aria-label') || ''}`;
      dots.forEach((dot, i) => {
        if (i === active) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
      });
    }
    function stop() { window.clearTimeout(timer); timer = null; }
    function schedule() {
      stop();
      if (!paused && !hovered && !touched && !document.hidden && inView && !slider.contains(document.activeElement) && slides.length > 1) {
        timer = window.setTimeout(() => { show(active + 1); schedule(); }, 6500);
      }
    }
    function refresh() {
      if (!toggle) return;
      toggle.hidden = slides.length < 2;
      toggle.setAttribute('aria-label', paused ? toggle.dataset.playLabel : toggle.dataset.pauseLabel);
      toggle.title = toggle.getAttribute('aria-label');
      toggle.querySelector('[data-main-pause-icon]').style.display = paused ? 'none' : '';
      toggle.querySelector('[data-main-play-icon]').style.display = paused ? '' : 'none';
    }
    previous?.addEventListener('click', () => { show(active - 1, true); schedule(); });
    next?.addEventListener('click', () => { show(active + 1, true); schedule(); });
    dots.forEach(dot => dot.addEventListener('click', () => { show(Number(dot.dataset.slideTo), true); schedule(); }));
    toggle?.addEventListener('click', () => { paused = !paused; refresh(); schedule(); });
    slider.addEventListener('mouseenter', () => { hovered = true; stop(); });
    slider.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    slider.addEventListener('focusin', stop);
    slider.addEventListener('focusout', () => window.setTimeout(schedule, 0));
    slider.addEventListener('touchstart', () => { touched = true; stop(); }, {passive:true});
    ['touchend','touchcancel'].forEach(event => slider.addEventListener(event, () => { touched = false; schedule(); }, {passive:true}));
    document.addEventListener('visibilitychange', schedule);
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', schedule);
    motion.addEventListener?.('change', () => { if (motion.matches) paused = true; refresh(); schedule(); });
    if ('IntersectionObserver' in window) {
      const observer = new IntersectionObserver(entries => { inView = entries[0].isIntersecting; schedule(); }, {threshold:0.15});
      observer.observe(slider);
    }
    show(active); refresh(); schedule();
  }

  // Featured rail: shuffle once, then cycle original nodes (no duplicate links or API calls).
  const feature = document.querySelector('[data-feature-carousel]');
  if (feature) {
    const viewport = feature.querySelector('[data-feature-viewport]');
    const track = feature.querySelector('.df-feature-track');
    const prev = feature.querySelector('[data-feature-prev]');
    const next = feature.querySelector('[data-feature-next]');
    const toggle = feature.querySelector('[data-feature-toggle]');
    const status = feature.querySelector('[data-feature-status]');
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const mobileRail = window.matchMedia('(max-width:620px)');
    const allCards = () => Array.from(track?.children ?? []).filter(card => card.classList.contains('df-hero-tile'));
    const cards = () => allCards().filter(card => mobileRail.matches || !card.hasAttribute('data-bottom-duplicate'));
    if (viewport && track && cards().length > 1) {
      const shuffled = allCards();
      for (let i = shuffled.length - 1; feature.dataset.heroRotation !== 'ordered' && i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [shuffled[i], shuffled[j]] = [shuffled[j], shuffled[i]];
      }
      // Disable anchoring and snapping while changing the DOM order; start on the new first card.
      viewport.style.scrollBehavior = 'auto';
      viewport.style.scrollSnapType = 'none';
      shuffled.forEach(card => track.appendChild(card));
      viewport.scrollLeft = 0;
      void viewport.offsetWidth;
      viewport.style.scrollSnapType = '';
      viewport.style.scrollBehavior = '';
      // The first cards may have been lazy-loaded before the shuffle.
      shuffled.slice(0, 3).forEach(card => card.querySelectorAll('img').forEach(img => { img.loading = 'eager'; }));
      let paused = motion.matches, hovered = feature.matches(':hover'), touched = false;
      let inView = true, timer = null, moving = false, unlock = null;
      const position = card => card.getBoundingClientRect().left - viewport.getBoundingClientRect().left + viewport.scrollLeft;
      const maxScroll = () => Math.max(0, viewport.scrollWidth - viewport.clientWidth);
      const canScroll = () => !mobileRail.matches && maxScroll() > 2;
      function currentCard() {
        return cards().reduce((nearest, card) => Math.abs(position(card) - viewport.scrollLeft) < Math.abs(position(nearest) - viewport.scrollLeft) ? card : nearest);
      }
      function refresh() {
        const enabled = canScroll();
        if (prev) prev.disabled = !enabled;
        if (next) next.disabled = !enabled;
        if (toggle) {
          toggle.hidden = !enabled;
          toggle.setAttribute('aria-label', paused ? toggle.dataset.playLabel : toggle.dataset.pauseLabel);
          toggle.title = toggle.getAttribute('aria-label');
          toggle.querySelector('[data-feature-pause-icon]').style.display = paused ? 'none' : '';
          toggle.querySelector('[data-feature-play-icon]').style.display = paused ? '' : 'none';
        }
      }
      function stop() { window.clearTimeout(timer); timer = null; }
      function schedule() {
        stop();
        if (!paused && !hovered && !touched && !feature.contains(document.activeElement) && !document.hidden && inView && canScroll()) {
          timer = window.setTimeout(() => { advance(1, false); }, 5000);
        }
      }
      // Rebase on an existing visible card without a visible jump. Only rotate off-screen nodes.
      function rebase(anchor, mutate) {
        const relative = anchor.getBoundingClientRect().left - viewport.getBoundingClientRect().left;
        viewport.style.scrollBehavior = 'auto';
        viewport.style.scrollSnapType = 'none';
        mutate();
        viewport.scrollLeft = position(anchor) - relative;
        void viewport.offsetWidth;
        viewport.style.scrollSnapType = '';
        viewport.style.scrollBehavior = '';
      }
      function syncBottomPromotions() {
        if (feature.dataset.heroRotation !== 'coordinated' || feature.contains(document.activeElement)) return;
        const occupied = new Set(Array.from(document.querySelectorAll('[data-bottom-carousel] .df-bottom-slide.is-active [data-df-promotion]')).map(node => node.dataset.dfPromotion));
        const list = allCards();
        const changes = list.some(card => card.hasAttribute('data-bottom-duplicate') !== (!mobileRail.matches && occupied.has(card.dataset.dfPromotion)));
        if (!changes) return;
        const anchor = !mobileRail.matches ? currentCard() : null;
        const mutate = () => list.forEach(card => card.toggleAttribute('data-bottom-duplicate', !mobileRail.matches && occupied.has(card.dataset.dfPromotion)));
        if (anchor && !occupied.has(anchor.dataset.dfPromotion)) rebase(anchor, mutate);
        else { mutate(); if (!mobileRail.matches) viewport.scrollLeft = 0; }
        cards().slice(0,3).forEach(card => card.querySelectorAll('img').forEach(img => { img.loading = 'eager'; }));
        refresh(); schedule();
      }
      function advance(direction, manual) {
        if (moving || !canScroll()) { schedule(); return; }
        const anchor = currentCard();
        let items = cards(), index = items.indexOf(anchor);
        // At the right edge, move only cards preceding the current anchor to the tail.
        if (direction > 0 && (index === items.length - 1 || position(items[index + 1]) > maxScroll() + 1)) {
          if (index > 0 && !items.slice(0,index).some(card => card.contains(document.activeElement))) {
            rebase(anchor, () => items.slice(0,index).forEach(card => track.appendChild(card)));
          }
        } else if (direction < 0 && index === 0 && !items[items.length - 1].contains(document.activeElement)) {
          rebase(anchor, () => track.insertBefore(items[items.length - 1], items[0]));
        }
        items = cards(); index = items.indexOf(anchor);
        const target = items[(index + direction + items.length) % items.length];
        if (manual && status) {
          status.setAttribute('aria-live', 'polite');
          status.textContent = status.dataset.label + ' ' + (items.indexOf(target) + 1) + ' / ' + items.length;
        } else if (status) status.setAttribute('aria-live', 'off');
        const instant = motion.matches;
        viewport.scrollTo({left: Math.max(0, Math.min(maxScroll(), position(target))), behavior: instant ? 'instant' : 'smooth'});
        moving = !instant;
        window.clearTimeout(unlock);
        unlock = window.setTimeout(() => { moving = false; }, instant ? 0 : 650);
        schedule();
      }
      prev?.addEventListener('click', () => advance(-1, true));
      next?.addEventListener('click', () => advance(1, true));
      toggle?.addEventListener('click', () => { paused = !paused; refresh(); schedule(); });
      viewport.addEventListener('keydown', event => {
        if (event.target !== viewport) return;
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
          event.preventDefault(); advance(event.key === 'ArrowRight' ? 1 : -1, true);
        }
      });
      feature.addEventListener('mouseenter', () => { hovered = true; stop(); });
      feature.addEventListener('mouseleave', () => { hovered = false; schedule(); });
      feature.addEventListener('focusin', stop);
      feature.addEventListener('focusout', () => window.setTimeout(() => { syncBottomPromotions(); schedule(); }, 0));
      viewport.addEventListener('touchstart', () => { touched = true; stop(); }, {passive:true});
      ['touchend','touchcancel'].forEach(event => viewport.addEventListener(event, () => { touched = false; schedule(); }, {passive:true}));
      viewport.addEventListener('scroll', schedule, {passive:true});
      document.addEventListener('visibilitychange', schedule);
      window.addEventListener('resize', () => { syncBottomPromotions(); refresh(); schedule(); });
      window.addEventListener('pagehide', stop);
      window.addEventListener('pageshow', schedule);
      motion.addEventListener?.('change', () => { if (motion.matches) paused = true; refresh(); schedule(); });
      if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => { inView = entries[0].isIntersecting; schedule(); }, {threshold:0.15});
        observer.observe(feature);
      }
      document.addEventListener('df:bottom-promotion-change', syncBottomPromotions);
      syncBottomPromotions(); refresh(); schedule();
    }
  }

  // HF17: bottom slots use the same native scrolling and snap mechanism as HERO-02.
  // Preserve the server-shuffled cycle; rotate original nodes at its boundaries, never clone links.
  document.querySelectorAll('[data-bottom-carousel]').forEach(slot => {
    const viewport = slot.querySelector('.df-bottom-stage');
    const slides = Array.from(slot.querySelectorAll('[data-bottom-slide]'));
    const controls = slot.querySelector('[data-bottom-controls]');
    if (!viewport || slides.length < 2 || !controls) return;
    const prev = slot.querySelector('[data-bottom-prev]'), next = slot.querySelector('[data-bottom-next]');
    const toggle = slot.querySelector('[data-bottom-toggle]');
    const status = slot.querySelector('[data-bottom-status]');
    if (!prev || !next || !toggle) return;
    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const interval = Math.max(5000, Number(slot.dataset.bottomInterval) || 7500);
    let active = slides[0], timer = null, settleTimer = null, moving = false, manual = false;
    let paused = motion.matches, hovered = slot.matches(':hover'), touched = false;
    let inView = !('IntersectionObserver' in window);
    const items = () => Array.from(viewport.children).filter(s => slides.includes(s));
    const position = slide => slide.getBoundingClientRect().left - viewport.getBoundingClientRect().left + viewport.scrollLeft;
    const nearest = () => items().reduce((a,b) => Math.abs(position(b)-viewport.scrollLeft)<Math.abs(position(a)-viewport.scrollLeft)?b:a);
    function stop() { window.clearTimeout(timer); timer = null; }
    function schedule() {
      stop();
      if (!moving && !paused && !hovered && !touched && !document.hidden && inView && !slot.contains(document.activeElement))
        timer = window.setTimeout(() => advance(1,false), interval);
    }
    function refresh() {
      toggle.setAttribute('aria-label', paused ? toggle.dataset.playLabel : toggle.dataset.pauseLabel);
      toggle.title = toggle.getAttribute('aria-label');
      toggle.querySelector('[data-feature-pause-icon]').style.display = paused ? 'none' : '';
      toggle.querySelector('[data-feature-play-icon]').style.display = paused ? '' : 'none';
    }
    function commit(target, announce = false) {
      const changed = target !== active;
      if (changed && active.contains(document.activeElement)) viewport.focus({preventScroll:true});
      active = target;
      slides.forEach(slide => {
        const current = slide === active;
        slide.classList.toggle('is-active', current);
        slide.setAttribute('aria-hidden', current ? 'false' : 'true');
        slide.inert = !current;
      });
      active.querySelectorAll('img').forEach(img => { img.loading = 'eager'; });
      if (status) {
        status.setAttribute('aria-live', announce ? 'polite' : 'off');
        if (announce) status.textContent = `${status.dataset.label} ${slides.indexOf(active)+1} / ${slides.length}`;
      }
      refresh();
      if (changed) document.dispatchEvent(new Event('df:bottom-promotion-change'));
    }
    function settle() {
      window.clearTimeout(settleTimer); settleTimer = null;
      moving = false;
      commit(nearest(),manual); manual = false;
      schedule();
    }
    function rebase(anchor, mutate) {
      viewport.style.scrollBehavior = 'auto'; viewport.style.scrollSnapType = 'none';
      mutate(); viewport.scrollLeft = position(anchor);
      void viewport.offsetWidth;
      viewport.style.scrollBehavior = ''; viewport.style.scrollSnapType = '';
    }
    function advance(direction, user = false) {
      if (moving || viewport.clientWidth < 1) { schedule(); return; }
      stop(); moving = true; manual = user;
      const anchor = nearest(); let list = items(), index = list.indexOf(anchor);
      if (direction > 0 && index === list.length - 1) {
        rebase(anchor, () => list.slice(0,index).forEach(s => viewport.appendChild(s)));
      } else if (direction < 0 && index === 0) {
        rebase(anchor, () => viewport.insertBefore(list[list.length-1],anchor));
      }
      list = items(); index = list.indexOf(anchor);
      const target = list[index+direction];
      if (!target) { settle(); return; }
      target.querySelectorAll('img').forEach(img => { img.loading = 'eager'; });
      viewport.scrollTo({left: position(target), behavior: motion.matches ? 'instant' : 'smooth'});
      if (motion.matches) { settle(); return; }
      window.clearTimeout(settleTimer); settleTimer = window.setTimeout(settle,1000);
    }
    prev.addEventListener('click', () => advance(-1,true));
    next.addEventListener('click', () => advance(1,true));
    toggle.addEventListener('click', () => { paused = !paused; refresh(); schedule(); });
    viewport.addEventListener('keydown', event => {
      if (event.target !== viewport || !['ArrowLeft','ArrowRight'].includes(event.key)) return;
      event.preventDefault(); advance(event.key === 'ArrowRight' ? 1 : -1,true);
    });
    viewport.addEventListener('scroll', () => {
      stop(); window.clearTimeout(settleTimer); settleTimer = window.setTimeout(settle,160);
    }, {passive:true});
    slot.addEventListener('mouseenter', () => { hovered = true; stop(); });
    slot.addEventListener('mouseleave', () => { hovered = false; schedule(); });
    slot.addEventListener('focusin', stop);
    slot.addEventListener('focusout', () => window.setTimeout(schedule,0));
    viewport.addEventListener('touchstart', () => { touched = true; stop(); }, {passive:true});
    ['touchend','touchcancel'].forEach(event => viewport.addEventListener(event, () => { touched = false; schedule(); }, {passive:true}));
    document.addEventListener('visibilitychange',schedule);
    window.addEventListener('pagehide',stop);
    window.addEventListener('pageshow',schedule);
    window.addEventListener('resize', () => {
      window.clearTimeout(settleTimer); moving = false; manual = false;
      rebase(active, () => {}); schedule();
    });
    motion.addEventListener?.('change', () => { if (motion.matches) paused = true; refresh(); schedule(); });
    if ('IntersectionObserver' in window) new IntersectionObserver(entries => { inView = entries[0].isIntersecting; schedule(); }, {threshold:0.2}).observe(slot);
    slot.classList.add('is-ready'); viewport.tabIndex = 0; controls.hidden = false; toggle.hidden = false;
    commit(active); schedule();
  });

  const heroRail=document.querySelector('[data-hero-rail]');
  if(heroRail){
    const mobile=window.matchMedia('(max-width:620px)');
    const sync=()=>{heroRail.tabIndex=mobile.matches?0:-1;};sync();mobile.addEventListener?.('change',sync);
    heroRail.addEventListener('keydown',event=>{
      if(!mobile.matches||event.target!==heroRail||!['ArrowLeft','ArrowRight'].includes(event.key))return;
      event.preventDefault();const step=heroRail.querySelector('.df-main-slider')?.getBoundingClientRect().width||heroRail.clientWidth;
      heroRail.scrollBy({left:(event.key==='ArrowRight'?1:-1)*(step+10),behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'instant':'smooth'});
    });
  }
  // Ten-card product rail. Native horizontal scroll + snap + accessible controls.
  const productsRail = document.querySelector('[data-products-carousel]');
  if (productsRail) {
    const viewport = productsRail.querySelector('[data-products-viewport]');
    const items = Array.from(productsRail.querySelectorAll('.df-product-card'));
    const previous = productsRail.querySelector('[data-products-prev]');
    const next = productsRail.querySelector('[data-products-next]');
    const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // Derive count and limits from actual card widths rather than CSS breakpoints.
    // Avoid fixed 6/3/2 values that disagree with the responsive layout.
    function visible() {
      if (!viewport || !items.length) return 0;
      const first = items[0];
      const step = items.length > 1 ? items[1].offsetLeft - first.offsetLeft : first.offsetWidth;
      return Math.max(1, Math.min(items.length, Math.floor((viewport.clientWidth + 1) / Math.max(1, step))));
    }
    function getIndex() {
      if (!viewport || !items.length) return 0;
      let nearest = 0, difference = Infinity;
      items.forEach(function (card, i) {
        const delta = Math.abs(card.offsetLeft - items[0].offsetLeft - viewport.scrollLeft);
        if (delta < difference) { difference = delta; nearest = i; }
      });
      return nearest;
    }
    function update() {
      if (!viewport) return;
      if (previous) previous.disabled = viewport.scrollLeft < 2;
      if (next) next.disabled = viewport.scrollLeft + viewport.clientWidth >= viewport.scrollWidth - 2;
    }
    function move(dir) {
      if (!viewport || !items.length) return;
      const target = Math.max(0, Math.min(items.length - 1, getIndex() + dir * visible()));
      const left = items[target].offsetLeft - items[0].offsetLeft;
      viewport.scrollTo({left: Math.max(0, Math.min(viewport.scrollWidth - viewport.clientWidth, left)),
        behavior: reduced ? 'auto' : 'smooth'});
      window.setTimeout(update, reduced ? 0 : 400);
    }
    if (previous) previous.addEventListener('click', function () { move(-1); });
    if (next) next.addEventListener('click', function () { move(1); });
    if (viewport) {
      viewport.addEventListener('scroll', update, {passive:true});
      viewport.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight') { event.preventDefault(); move(1); }
        if (event.key === 'ArrowLeft') { event.preventDefault(); move(-1); }
      });
    }
    window.addEventListener('resize', update);
    update();
  }

  // DealFinder device-local favourites. The Creators API cannot alter an Amazon user's wish list.
  const actionStatus = document.querySelector('[data-product-action-status]');
  let statusTimeout;
  function notifyProductAction(message) {
    if (!actionStatus) return;
    actionStatus.textContent = message;
    actionStatus.hidden = false;
    window.clearTimeout(statusTimeout);
    statusTimeout = window.setTimeout(function () { actionStatus.hidden = true; }, 4800);
  }
  const favouriteButtons = Array.from(document.querySelectorAll('[data-favorite]'));
  let favourites = [];
  try {
    const stored = JSON.parse(window.localStorage.getItem('df-portal-favourites') || '[]');
    if (Array.isArray(stored)) favourites = stored.filter(function (item) { return typeof item === 'string'; });
  } catch (error) { favourites = []; }
  function updateFavourite(button, active) {
    button.classList.toggle('is-favorite', active);
    button.setAttribute('aria-pressed', active ? 'true' : 'false');
    button.setAttribute('aria-label', active ? 'Rimuovi dai preferiti DealFinder' : 'Salva nei preferiti DealFinder');
  }
  favouriteButtons.forEach(function (button) {
    const id = button.getAttribute('data-favorite') || '';
    updateFavourite(button, favourites.includes(id));
    button.addEventListener('click', function () {
      const key = button.getAttribute('data-favorite') || '';
      if (!key) return;
      const exists = favourites.includes(key);
      if (exists) favourites = favourites.filter(function (item) { return item !== key; });
      else favourites.push(key);
      updateFavourite(button, !exists);
      try { window.localStorage.setItem('df-portal-favourites', JSON.stringify(favourites)); }
      catch (error) { notifyProductAction('Impossibile salvare i preferiti su questo dispositivo.'); return; }
      notifyProductAction(exists ? 'Rimosso dai preferiti DealFinder.' : 'Salvato nei preferiti DealFinder su questo dispositivo. Per aggiungerlo a una lista Amazon, apri la scheda prodotto.');
    });
  });

  // Share the authentic Amazon product URL, including its original affiliate attribution.
  const shareButtons = Array.from(document.querySelectorAll('[data-share-url]'));
  async function copyShareUrl(url) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      await navigator.clipboard.writeText(url);
      return true;
    }
    const field = document.createElement('textarea');
    field.value = url;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    let success = false;
    try { success = document.execCommand('copy'); } catch (error) { /* unsupported */ }
    field.remove();
    return success;
  }
  shareButtons.forEach(function (button) {
    button.addEventListener('click', async function () {
      const url = button.getAttribute('data-share-url') || '';
      const title = button.getAttribute('data-share-title') || 'Offerta Amazon';
      const allowed = ['amazon.it','amazon.de','amazon.fr','amazon.es','amazon.co.uk','amazon.nl','amazon.pl'];
      let validLink = false;
      try {
        const address = new URL(url);
        validLink = address.protocol === 'https:' && allowed.some(function (domain) {
          return address.hostname === domain || address.hostname === 'www.' + domain;
        });
      } catch (error) { /* Invalid URL */ }
      if (!validLink) {
        notifyProductAction('Link di condivisione non disponibile.');
        return;
      }
      if (navigator.share) {
        try { await navigator.share({title: title, url: url}); return; }
        catch (error) { if (error && error.name === 'AbortError') return; }
      }
      try {
        if (await copyShareUrl(url)) notifyProductAction('Link Amazon copiato: puoi condividerlo dove preferisci.');
        else notifyProductAction('Non è stato possibile copiare il link. Apri la scheda Amazon per condividerla.');
      } catch (error) { notifyProductAction('Condivisione non disponibile su questo browser.'); }
    });
  });

  const accountDialog = document.querySelector('[data-account-dialog]');
  const accountOpen = document.querySelector('[data-account-open]');
  const accountClose = Array.from(document.querySelectorAll('[data-account-close]'));
  if (accountDialog && accountOpen && typeof accountDialog.showModal === 'function') {
    accountOpen.addEventListener('click', function () { accountDialog.showModal(); });
    accountClose.forEach(function (button) {
      button.addEventListener('click', function () { accountDialog.close(); });
    });
    accountDialog.addEventListener('click', function (event) {
      if (event.target === accountDialog) accountDialog.close();
    });
  }

  const newsletter = document.querySelector('[data-newsletter-form]');
  const newsletterStatus = document.querySelector('[data-newsletter-status]');
  if (newsletter) {
    let messages = {};
    try { messages = JSON.parse(document.getElementById('df-newsletter-dictionary')?.textContent || '{}'); }
    catch (error) { messages = {}; }
    newsletter.addEventListener('submit', async function (event) {
      event.preventDefault();
      if (!newsletter.reportValidity() || newsletter.classList.contains('is-sending')) return;
      const submit = newsletter.querySelector('button[type="submit"]');
      newsletter.classList.add('is-sending');
      if (submit) submit.disabled = true;
      if (newsletterStatus) newsletterStatus.textContent = messages.sending || '';
      try {
        const response = await fetch(newsletter.action, {
          method: 'POST', body: new FormData(newsletter),
          headers: { 'Accept': 'application/json' }, credentials: 'same-origin'
        });
        const result = await response.json();
        const success = response.ok && result.ok === true;
        if (newsletterStatus) newsletterStatus.textContent = success ? (messages.success || '') : (messages[result.code] || messages.error || '');
        if (success) newsletter.reset();
      } catch (error) {
        if (newsletterStatus) newsletterStatus.textContent = messages.error || '';
      } finally {
        newsletter.classList.remove('is-sending');
        if (submit) submit.disabled = false;
      }
    });
  }

})();

/* Fine CTA offset, in CSS pixels, constrained to the creative. */
(()=>{'use strict';
function dfApplyCtaOffset(card) {
  const button=card.querySelector('.df-hero-button,.df-feature-overlay>span,.df-bottom-content>span,.df-mini-copy>span,.df-top-picks-cta-content,.df-bottom-products-head>a,[data-campaign-cta]');
  if(!button)return;
  button.style.translate='';
  const raw=card.dataset.dfCtaOffset||'0,0';
  if(!/^-?\d{1,3},-?\d{1,3}$/.test(raw))return;
  const [x,y]=raw.split(',').map(Number);
  if(Math.abs(x)>300||Math.abs(y)>300||(!x&&!y))return;
  const outer=(button.closest('.df-top-picks-view-all')||card).getBoundingClientRect(),inner=button.getBoundingClientRect();
  if(!outer.width||!outer.height||!inner.width||!inner.height)return;
  const limit=(v,min,max)=>min>max?0:Math.min(max,Math.max(min,v));
  const dx=limit(x,outer.left+2-inner.left,outer.right-2-inner.right),dy=limit(y,outer.top+2-inner.top,outer.bottom-2-inner.bottom);
  button.style.translate=`${dx}px ${dy}px`;
}
  const cards=[...document.querySelectorAll('.df-hero-grid [data-df-cta-offset]')].filter(el=>el.dataset.dfCtaOffset!=='0,0');
  if(!cards.length)return;
  let frame=0;const update=()=>{cancelAnimationFrame(frame);frame=requestAnimationFrame(()=>cards.forEach(dfApplyCtaOffset));};
  const observer=new ResizeObserver(update);cards.forEach(el=>{observer.observe(el);const b=el.querySelector('.df-hero-button,.df-feature-overlay>span,.df-bottom-content>span,.df-mini-copy>span,.df-top-picks-view-all,.df-bottom-products-head>a');if(b)observer.observe(b);});
  window.addEventListener('resize',update);window.addEventListener('load',update);document.fonts?.ready.then(update);update();
})();

/* Countdown uses only the supplier deadline and stops at expiry or stale snapshot. */
(()=>{'use strict';const rows=Array.from(document.querySelectorAll('[data-df-deal-end]'));if(!rows.length)return;const dayUnit=({it:'g',en:'d',de:'T',fr:'j',es:'d',nl:'d',pl:'d'})[document.documentElement.lang.toLowerCase().split('-')[0]]||'d';let timer;const update=()=>{let active=false;const now=Math.floor(Date.now()/1000);for(const el of rows){const end=Number(el.dataset.dfDealEnd),fresh=Number(el.dataset.dfDealFreshUntil);const left=end-now;if(!Number.isSafeInteger(end)||!Number.isSafeInteger(fresh)||left<=0||now>=fresh||end-(fresh-3300)>30*86400){el.hidden=true;continue;}const days=Math.floor(left/86400),h=Math.floor(left%86400/3600),m=Math.floor(left%3600/60),s=left%60;el.querySelector('span').textContent=(days?`${days} ${dayUnit} `:'')+[h,m,s].map(v=>String(v).padStart(2,'0')).join(':');el.hidden=false;active=true;}if(!active&&timer)clearInterval(timer);return active;};if(update())timer=setInterval(update,1000);})();


/* Editorial videos: no network before visibility; pause hidden, reduced-motion and after five seconds. */
(()=>{'use strict';
 const videos=[...document.querySelectorAll('[data-df-promo-video]')];if(!videos.length||!('IntersectionObserver' in window))return;
 const reduced=matchMedia('(prefers-reduced-motion: reduce)'),visible=new Set(),done=new WeakSet();
 function sync(v){const inactive=v.parentElement?.closest('[aria-hidden="true"]');if(reduced.matches||document.hidden||!visible.has(v)||inactive||done.has(v)){v.pause();return;}if(!v.hasAttribute('src')){v.muted=true;v.src=v.dataset.src;}v.play().catch(()=>{});}
 const observer=new IntersectionObserver(entries=>{for(const entry of entries){if(entry.isIntersecting&&entry.intersectionRatio>=.5)visible.add(entry.target);else visible.delete(entry.target);sync(entry.target);}}, {threshold:[0,.5]});
 for(const v of videos){observer.observe(v);v.addEventListener('timeupdate',()=>{if(v.currentTime>=5){done.add(v);v.pause();}});v.addEventListener('ended',()=>done.add(v));v.addEventListener('error',()=>{done.add(v);v.pause();v.classList.add('df-promo-video-error');});}
 const update=()=>videos.forEach(sync);document.addEventListener('visibilitychange',update);reduced.addEventListener?.('change',update);
 const hero=document.querySelector('.df-hero-grid');if(hero)new MutationObserver(update).observe(hero,{subtree:true,attributes:true,attributeFilter:['aria-hidden']});
})();
