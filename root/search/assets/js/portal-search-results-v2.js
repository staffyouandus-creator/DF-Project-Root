/* DealFinder V2.9.6 — same-page Search results.
 * Receives the state validated by the original Search controller; one API
 * request per action. No reimplementation of marketplace filters or Search logic.
 */
(() => {
  'use strict';
  const layout = document.querySelector('.df-search-results-layout');
  const sidebar = document.getElementById('df-search-advanced');
  const setHasResults = (hasProducts) => { if (layout) layout.dataset.hasResults = hasProducts ? 'true' : 'false'; };
  if (sidebar) {
    const mobile = window.matchMedia('(max-width: 900px)');
    // Only change the open state when crossing a breakpoint, not on every resize.
    const setSidebar = () => { sidebar.open = !mobile.matches; };
    setSidebar();
    if (typeof mobile.addEventListener === 'function') mobile.addEventListener('change', setSidebar);
    else if (typeof mobile.addListener === 'function') mobile.addListener(setSidebar);
  }
  const legal = document.getElementById('df-search-results-legal');
  const root = document.getElementById('df-search-results');
  if (!root) return;
  const grid = document.getElementById('df-results-grid');
  const summary = document.getElementById('df-results-summary');
  const more = document.getElementById('df-results-more');
  const submit = document.getElementById('searchLink');
  const supported = new Set(['IT', 'DE', 'FR', 'ES', 'UK', 'NL', 'PL']);
  const marketCatalog = window.DF_BOOTSTRAP?.markets || {};
  let criteria = null, page = 0, seen = new Set(), abort = null, requestId = 0, refreshTimer = null, activeSearch = false;
  // Minimum discount is staged in Search UI until the user clicks Show results.
  let committedDiscount = null;
  // Price bounds operate in the selected marketplace's native currency.
  // 1000 on the upper slider represents an open-ended limit (999+).
  const priceMin = document.getElementById('dfPriceMin');
  const priceMax = document.getElementById('dfPriceMax');
  const priceLabel = document.getElementById('dfPriceLabel');
  const priceControl = document.querySelector('.df-price-dual-slider');
  const resetPrice = document.getElementById('dfPriceReset');
  const marketLabel = document.getElementById('marketPickerLabel');
  const priceUnit = (market) => marketCatalog[market]?.currency || '€';
  let displayedCurrency = priceUnit('IT');
  const withPrice = base => ({...base, minPrice: Number(priceMin?.value || 0), maxPrice: Number(priceMax?.value || 1000) >= 1000 ? 0 : Number(priceMax?.value || 0)});
  const currentMarket = () => {
    const caption = String(marketLabel?.textContent || 'Amazon.it').toLowerCase();
    return Object.keys(marketCatalog).find(m => String(marketCatalog[m]?.label || '').toLowerCase() === caption) || 'IT';
  };
  function renderPrice(market = currentMarket()) {
    if (!priceMin || !priceMax || !priceLabel) return;
    const lower = Number(priceMin.value), upper = Number(priceMax.value);
    displayedCurrency = priceUnit(market);
    const formatted = n => `${n} ${displayedCurrency}`;
    priceLabel.textContent = `${formatted(lower)} – ${upper >= 1000 ? '999 '+displayedCurrency+'+' : formatted(upper)}`;
    if (priceControl) {
      priceControl.style.setProperty('--min-pos', `${lower/10}%`);
      priceControl.style.setProperty('--max-pos', `${upper/10}%`);
    }
  }
  function changedPrice(moving) {
    if (!priceMin || !priceMax) return;
    let low = Number(priceMin.value), high = Number(priceMax.value);
    if (low > high) {
      if (moving === 'min') priceMax.value = String(low);
      else priceMin.value = String(high);
    }
    renderPrice(criteria?.market);
    if (!activeSearch || !criteria) return;
    criteria = withPrice(criteria);
    if (refreshTimer !== null) clearTimeout(refreshTimer);
    if (abort) abort.abort();
    ++requestId;
    if (submit) submit.disabled = false;
    grid.setAttribute('aria-busy','false');
    more.hidden = true;
    status('Aggiorno i risultati per la fascia di prezzo…');
    refreshTimer = setTimeout(() => {refreshTimer=null;run(false,false);}, 800);
  }
  [priceMin,priceMax].forEach((input,i) => {
    if (!input) return;
    input.addEventListener('input', () => {
      const low=Number(priceMin.value), high=Number(priceMax.value);
      if (i===0 && low>high) priceMax.value=priceMin.value;
      if (i===1 && high<low) priceMin.value=priceMax.value;
      renderPrice(criteria?.market);
    });
    input.addEventListener('change',() => changedPrice(i===0?'min':'max'));
  });
  resetPrice?.addEventListener('click',() => {
    priceMin.value='0';priceMax.value='1000';
    changedPrice('max');
  });
  if (marketLabel) {
    // The original Search component owns marketplace selection; only observe
    // its selected label for currency presentation, never mutate its state.
    const observer = new MutationObserver(() => renderPrice(currentMarket()));
    observer.observe(marketLabel,{childList:true,characterData:true,subtree:true});
  }
  renderPrice();

  function status(value) { summary.textContent = value; }
  function isUrl(value, type, market) {
    try {
      const u = new URL(value);
      if (u.protocol !== 'https:' || u.username || u.password || u.port) return false;
      const host = u.hostname.toLowerCase();
      if (type === 'image') return host === 'm.media-amazon.com' || host.endsWith('.media-amazon.com') || host === 'images-eu.ssl-images-amazon.com' || host === 'images-na.ssl-images-amazon.com';
      const domain = String(marketCatalog[market]?.domain || '').toLowerCase();
      return !!domain && (host === domain || host === 'www.' + domain);
    } catch { return false; }
  }
  function makeCard(item, market) {
    if (!item || typeof item !== 'object') return null;
    const asin = String(item.asin || '').toUpperCase();
    const title = String(item.title || '').trim();
    if (!/^[A-Z0-9]{10}$/.test(asin) || !title || seen.has(asin) || !isUrl(item.url, 'product', market) || !isUrl(item.image, 'image', market)) return null;
    if (criteria && (Number(criteria.minPrice)>0 || Number(criteria.maxPrice)>0)) {
      const amount = Number(item.price?.amount);
      if (!Number.isFinite(amount) || amount < 0 || !item.price?.display ||
          (Number(criteria.minPrice)>0 && amount < Number(criteria.minPrice)) ||
          (Number(criteria.maxPrice)>0 && amount > Number(criteria.maxPrice))) return null;
    }
    seen.add(asin);
    const card = document.createElement('article'); card.className = 'df-search-result-card';
    const a = document.createElement('a'); a.href = item.url; a.rel = 'sponsored noopener noreferrer'; a.target = '_blank'; a.className = 'df-search-result-main';
    const pic = document.createElement('div'); pic.className = 'df-search-result-image';
    const img = document.createElement('img'); img.src = item.image; img.alt = title.slice(0, 160); img.loading = 'lazy'; img.decoding = 'async'; pic.append(img);
    const t = document.createElement('h3'); t.textContent = title;
    a.append(pic, t);
    const info = document.createElement('div'); info.className = 'df-search-result-info';
    const label = (key, fallback) => window.DFSearchLabels?.()?.[key] || fallback;
    const badges = document.createElement('div'); badges.className = 'df-search-result-badges';
    const saving = Number(item.saving_percent);
    const officialBadge = typeof item.deal_badge === 'string' ? item.deal_badge.trim() : '';
    if (officialBadge && officialBadge.length <= 90) {
      const badge = document.createElement('span'); badge.className = 'df-search-result-deal-badge';badge.textContent = officialBadge; badges.append(badge);
    }
    if (badges.childElementCount) info.append(badges);
    const rating = Number(item.review_rating), count = Number(item.review_count);
    if (Number.isFinite(rating) && rating > 0 && rating <= 5 && Number.isSafeInteger(count) && count > 0) {
      const reviews = document.createElement('div'); reviews.className='df-search-result-reviews';
      const stars = document.createElement('span'); stars.className='df-search-result-stars'; stars.textContent='★★★★★';
      stars.style.setProperty('--df-star-fill', String(Math.round(rating / 5 * 100)) + '%');stars.setAttribute('aria-hidden','true');
      const score = document.createElement('span'); score.textContent=rating.toLocaleString(document.documentElement.lang || 'it',{maximumFractionDigits:1})+' / 5 · '+count.toLocaleString(document.documentElement.lang || 'it');
      score.setAttribute('aria-label',label('reviews','Recensioni'));
      reviews.append(stars,score);info.append(reviews);
    }
    const prices = document.createElement('div');prices.className='df-search-result-prices';
    // Reference price precedes the current price to make the saving easy to read.
    if (typeof item.old_price === 'string' && item.old_price.trim() && item.old_price.length <= 80) {
      const old = document.createElement('del');old.className='df-search-result-old-price';old.textContent=item.old_price;prices.append(old);
    }
    if (typeof item.price?.display === 'string' && item.price.display.trim()) {
      const price = document.createElement('strong'); price.className='df-search-result-price';price.textContent=item.price.display;prices.append(price);
    }
    if (Number.isFinite(saving) && saving > 0 && saving <= 99 && prices.childElementCount) {
      const tag = document.createElement('span');tag.className='df-search-result-discount';tag.textContent='-' + Math.round(saving) + '%';prices.append(tag);
    }
    if (prices.childElementCount) info.append(prices);
    const merchant = typeof item.merchant === 'string' ? item.merchant.trim() : '';
    if (merchant && merchant.length <= 120) {
      const seller = document.createElement('small'); seller.className='df-search-result-merchant';seller.textContent=label('seller','Venditore: ')+merchant;info.append(seller);
    }
    const unit = item.price?.unitPrice?.display;
    if (typeof unit === 'string' && unit.trim() && unit.length <= 90) {
      const unitLabel = document.createElement('small');unitLabel.className='df-search-result-unit-price';unitLabel.textContent=unit;info.append(unitLabel);
    }
    // Show all useful source-backed metadata currently available, without
    // guessing shipment estimates, sales volume or Amazon editorial badges.
    const meta = document.createElement('dl'); meta.className = 'df-search-result-details';
    const appendMeta = (name,value) => {
      if (!value || typeof value !== 'string' || !value.trim()) return;
      const row = document.createElement('div');
      const dt = document.createElement('dt'); dt.textContent = name;
      const dd = document.createElement('dd'); dd.textContent = value.trim().slice(0,130);
      row.append(dt,dd); meta.append(row);
    };
    const condition = typeof item.condition === 'string' ? item.condition : '';
    appendMeta(label('condition','Condizione'),condition);
    const offerType = typeof item.offer_type === 'string' ? item.offer_type : '';
    appendMeta(label('offerType','Tipo di offerta'),offerType);
    const access = typeof item.deal_access_type === 'string' ? item.deal_access_type : '';
    appendMeta(label('accessType','Accesso offerta'),access);
    const observed = item.price?.retrievedAt;
    let verifiedAt = '';
    if (typeof observed === 'string' && /^20\d{2}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/.test(observed)) {
      const ts = new Date(observed); if (!Number.isNaN(ts.getTime())) verifiedAt = ts.toLocaleDateString(document.documentElement.lang || 'it');
    }
    if (Array.isArray(item.features)) {
      const features = item.features.filter(f => typeof f === 'string' && f.trim()).slice(0,2);
      if (features.length) appendMeta(label('features','Caratteristiche'),features.join(' · '));
    }
    if (meta.childElementCount) info.append(meta);
    if (verifiedAt) { const verified = document.createElement('small'); verified.className='df-search-result-verified'; verified.textContent=label('priceUpdated','Prezzo aggiornato') + ': ' + verifiedAt; info.append(verified); }
    const buy = document.createElement('a'); buy.href = item.url; buy.target = '_blank'; buy.rel = 'sponsored noopener noreferrer'; buy.className = 'df-search-result-buy'; buy.textContent = label('viewAmazon','Vedi su Amazon');
    const arrow = document.createElement('span'); arrow.textContent = '›'; arrow.setAttribute('aria-hidden', 'true'); buy.append(arrow);
    card.append(a, info, buy); return card;
  }
  function clear() { grid.replaceChildren(); seen.clear(); page = 0; more.hidden = true; if (legal) legal.hidden = true; }
  function updateUrl() {
    if (!criteria) return;
    const url = new URL(location.href);
    const names = ['market', 'q', 'cat', 'disc', 'sort', 'rating', 'condition', 'deal','minPrice','maxPrice'];
    names.forEach(k => url.searchParams.delete(k));
    const entries = {market:criteria.market, q:criteria.q,cat:criteria.category,disc:criteria.discount,sort:criteria.sort,rating:criteria.rating,condition:criteria.condition,deal:criteria.deal,minPrice:criteria.minPrice,maxPrice:criteria.maxPrice};
    Object.entries(entries).forEach(([key,value])=>{if (String(value ?? '') !== '') url.searchParams.set(key,String(value));});
    history.replaceState(null,'',url.pathname+url.search+url.hash);
  }
  async function run(append = false, reveal = true) {
    if (!criteria) return;
    if (abort) abort.abort();
    const ticket = ++requestId;
    if (!append) {
      // Keep the sidebar stable when a user adjusts an already visible filter.
      // First search starts with a full-width result column.
      const hadProducts = !!grid.querySelector('.df-search-result-card');
      clear();updateUrl();
      if (!hadProducts) setHasResults(false);
    }
    const market = String(criteria.market || '').toUpperCase();
    if (layout) layout.hidden = false;
    root.hidden = false;
    if (!supported.has(market)) {
      status('La visualizzazione diretta non è disponibile per questo negozio. Puoi modificare il marketplace o utilizzare la ricerca su Amazon.');
      setHasResults(false);
      root.scrollIntoView({behavior:'smooth',block:'start'}); return;
    }
    const targetPage = page + 1;
    if (targetPage > 10) {more.hidden = true;return;}
    const payload = {
      market,q:criteria.q || '',category:criteria.category || 'aps',discount:Number(criteria.discount)||0,
      sort:criteria.sort || 'relevanceblender',rating:criteria.rating || '',
      prime:Boolean(criteria.prime),shipping:criteria.shipping || '',condition:criteria.condition || '',
      deal:criteria.deal || '',globalStore:Boolean(criteria.globalStore),minPrice:criteria.minPrice || 0,maxPrice:criteria.maxPrice || 0,page:targetPage
    };
    abort = new AbortController();
    grid.setAttribute('aria-busy','true'); if (submit) submit.disabled = true;
    more.hidden = true; status(append ? (window.DFSearchLabels?.()?.loadingMore || 'Caricamento di altri prodotti…') : (window.DFSearchLabels?.()?.searching || 'Ricerca in corso…'));
    try {
      const response = await fetch('/search/api/search.php',{
        method:'POST', credentials:'same-origin',cache:'no-store',referrerPolicy:'same-origin',
        headers:{'Content-Type':'application/json','Accept':'application/json','X-DealFinder-Provider':'1'},
        body:JSON.stringify(payload),signal:abort.signal
      });
      const data = await response.json().catch(() => null);
      if (ticket !== requestId) return;
      if (!response.ok || !data?.ok || data.provider !== 'creators' || data.fallback) {
        const messages = {temporary:'La ricerca è temporaneamente occupata. Riprova tra poco.',market_unavailable:'Questo negozio non supporta attualmente la ricerca diretta.',authorization:'La ricerca non è disponibile per questo negozio.',unsupported:'Alcuni filtri non possono essere applicati a questa ricerca. Prova a semplificarli.',keyword_required:'Inserisci una parola chiave per avviare la ricerca.'};
        status(messages[data?.preview_status] || 'Non è stato possibile completare la ricerca. Prova a modificare i filtri.');
        if (!grid.querySelector('.df-search-result-card')) setHasResults(false);
        return;
      }
      page = targetPage;
      let added = 0;
      const items = Array.isArray(data.items) ? data.items : [];
      for (const item of items) { const card = makeCard(item,market); if (card) {grid.append(card);added++;} }
      const count = grid.querySelectorAll('.df-search-result-card').length;
      setHasResults(count > 0);
      if (legal) legal.hidden = count === 0;
      status(count ? `${count} prodotti visualizzati per Amazon.${market.toLowerCase()}. Prezzi e disponibilità possono cambiare.` : 'Nessun prodotto trovato con questi filtri. Prova una categoria o uno sconto diverso.');
      more.hidden = !(items.length >= 10 && page < 10 && added > 0);
    } catch (error) {
      if (error?.name !== 'AbortError' && ticket === requestId) { status('Connessione non disponibile. Riprova tra poco.'); if (!grid.querySelector('.df-search-result-card')) setHasResults(false); }
    } finally {
      if (ticket === requestId) { grid.setAttribute('aria-busy','false'); if (submit) submit.disabled=false; }
    }
    if (!append && reveal && ticket === requestId) root.scrollIntoView({behavior:'smooth',block:'start'});
  }
  document.addEventListener('df:search:submit', e => {
    if (refreshTimer !== null) clearTimeout(refreshTimer);
    refreshTimer=null;activeSearch=true;committedDiscount=Number(e.detail?.discount)||0;criteria=withPrice(e.detail);run(false);
  });
  // The first-row form is a draft: marketplace, keyword, category and discount
  // change the results ONLY after an explicit Show results click. Sidebar filters
  // (and the results' sort control) can refine the last committed query.
  document.addEventListener('df:search:criteria-change', e => {
    if (!activeSearch || !criteria || !e.detail) return;
    const incoming = e.detail;
    const next = {...criteria};
    const refinements = ['prime','shipping','globalStore','rating','condition','deal','sort'];
    for (const key of refinements) {
      if (Object.prototype.hasOwnProperty.call(incoming,key)) next[key] = incoming[key];
    }
    // Never read the draft market/q/category/discount here, even when a sidebar
    // event happens after the user has edited those unsubmitted fields.
    const changed = refinements.some(key => next[key] !== criteria[key]);
    if (!changed) return;
    criteria = next;
    if (refreshTimer !== null) clearTimeout(refreshTimer);
    if (abort) abort.abort();
    ++requestId;
    if (submit) submit.disabled=false;
    grid.setAttribute('aria-busy','false');
    more.hidden=true;
    status('Aggiorno i risultati con i nuovi filtri…');
    refreshTimer=setTimeout(()=>{refreshTimer=null;run(false,false)},650);
  });
  more?.addEventListener('click', () => run(true));
  document.getElementById('resetBtn')?.addEventListener('click', () => {
    if (refreshTimer !== null) clearTimeout(refreshTimer);
    refreshTimer=null;activeSearch=false;committedDiscount=null;
    if (priceMin && priceMax) {priceMin.value='0';priceMax.value='1000';renderPrice();}
    if (abort) abort.abort();++requestId;criteria=null;clear();root.hidden=true;
    if (layout) layout.hidden = true;
    setHasResults(false);
    grid.setAttribute('aria-busy','false');if(submit)submit.disabled=false;
  });
})();
