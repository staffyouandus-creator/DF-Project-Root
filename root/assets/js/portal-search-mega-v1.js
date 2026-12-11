/* DealFinder Search builder in the portal navigation.
 * Authoritative taxonomy: Search Tool's PHP market/category catalog; existing
 * same-origin search and suggestions endpoints keep quota and safety policies. */
(function () {
  'use strict';
  const panel = document.getElementById('df-mega-cerca');
  const dataEl = document.getElementById('df-mega-search-catalog');
  if (!panel || !dataEl) return;
  let catalog;
  try { catalog = JSON.parse(dataEl.textContent || '{}'); } catch { return; }
  const stores = catalog.stores || {};
  const form = panel.querySelector('[data-mega-search-form]');
  const query = panel.querySelector('[data-mega-search-query]');
  const market = panel.querySelector('[data-mega-search-market]');
  const category = panel.querySelector('[data-mega-search-category]');
  const flag = panel.querySelector('[data-mega-market-flag]');
  const discount = panel.querySelector('[data-mega-search-discount]');
  const output = panel.querySelector('[data-mega-discount-output]');
  const presets = Array.from(panel.querySelectorAll('[data-mega-discount-preset]'));
  const suggestions = panel.querySelector('[data-mega-suggestions]');
  const results = panel.querySelector('[data-mega-search-results]');
  const status = panel.querySelector('[data-mega-search-status]');
  const more = panel.querySelector('[data-mega-search-more]');
  const advanced = panel.querySelector('[data-mega-search-full]');
  if (!form || !query || !market || !category || !discount || !output || !suggestions || !results || !status || !more || !advanced) return;
  const allowedApi = new Set(['IT','DE','FR','ES','UK','NL','PL']);
  let currentPage = 0, lastSignature = '', busy = false, inflight = null, suggestionTimer = 0, suggestionAbort = null;
  const escaped = val => String(val || '');
  function allowed(urlString, type) {
    try {
      const url = new URL(urlString);
      if (url.protocol !== 'https:' || url.username || url.password || url.port) return false;
      const host = url.hostname.toLowerCase();
      if (type === 'image') return host === 'm.media-amazon.com' || host.endsWith('.media-amazon.com') || host === 'images-eu.ssl-images-amazon.com' || host === 'images-na.ssl-images-amazon.com';
      const domain = (stores[market.value]?.domain || '').toLowerCase();
      return Boolean(domain) && (host === domain || host === 'www.' + domain);
    } catch { return false; }
  }
  function setStatus(value) { status.textContent = value; }
  function allCategories(code) {
    const base = Array.isArray(catalog.categories?.[code]) ? catalog.categories[code] : (catalog.fallback || []);
    return [...base, ...(Array.isArray(catalog.extra?.[code]) ? catalog.extra[code] : [])];
  }
  function updateMarketFlag() {
    const token = String(stores[market.value]?.flag || '').toLowerCase();
    if (flag && /^[a-z]{2}$/.test(token)) flag.src = '/assets/img/flags/' + token + '.svg';
  }
  function updateCategories() {
    const previous = category.value || 'aps';
    category.replaceChildren();
    const rows = allCategories(market.value);
    const seen = new Set();
    for (const row of rows) {
      if (!Array.isArray(row) || row.length !== 2) continue;
      const [value, label] = row;
      if (typeof value !== 'string' || typeof label !== 'string' || seen.has(value)) continue;
      seen.add(value);
      category.add(new Option(label, value));
    }
    if (!seen.has('aps')) category.add(new Option('Tutte le categorie', 'aps'), 0);
    category.value = seen.has(previous) ? previous : 'aps';
  }
  function updateDiscount() {
    const value = Math.max(0, Math.min(80, Number(discount.value) || 0));
    output.textContent = value ? '≥ ' + value + '%' : '0%';
    presets.forEach(button => button.setAttribute('aria-pressed', String(Number(button.dataset.megaDiscountPreset) === value)));
  }
  function closeSuggestions() {
    suggestions.hidden = true;
    suggestions.replaceChildren();
    query.setAttribute('aria-expanded', 'false');
  }
  function renderSuggestions(values) {
    closeSuggestions();
    const unique = [...new Set(values.filter(v => typeof v === 'string' && v.trim()))].slice(0,8);
    if (!unique.length || !query.value.trim()) return;
    unique.forEach(value => {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'df-mega-suggestion'; b.role = 'option';
      b.textContent = value; b.addEventListener('click', () => { query.value = value; closeSuggestions(); syncAdvanced(); query.focus(); });
      suggestions.appendChild(b);
    });
    suggestions.hidden = false; query.setAttribute('aria-expanded', 'true');
  }
  async function updateSuggestions() {
    const term = query.value.trim();
    if (suggestionAbort) suggestionAbort.abort();
    if (term.length < 2 || term.length > 160 || !stores[market.value]) { closeSuggestions(); return; }
    suggestionAbort = new AbortController();
    try {
      const url = '/search/suggestions.php?market=' + encodeURIComponent(market.value) + '&q=' + encodeURIComponent(term);
      const response = await fetch(url, {headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store',signal:suggestionAbort.signal});
      if (!response.ok) { closeSuggestions(); return; }
      const data = await response.json();
      if (term === query.value.trim()) renderSuggestions(Array.isArray(data.suggestions) ? data.suggestions : []);
    } catch (error) { if (error.name !== 'AbortError') closeSuggestions(); }
  }
  function syncAdvanced() {
    const params = new URLSearchParams({market:market.value,cat:category.value || 'aps',disc:discount.value});
    if (query.value.trim()) params.set('q',query.value.trim());
    advanced.href = '/search/?' + params;
  }
  function itemCard(item) {
    if (!item || typeof item !== 'object' || !allowed(item.url, 'product') || !allowed(item.image,'image')
        || !/^[A-Z0-9]{10}$/.test(escaped(item.asin)) || !escaped(item.title).trim()) return null;
    const a = document.createElement('a');
    a.className = 'df-mega-search-item'; a.href = item.url; // API URL left unchanged.
    a.target = '_blank'; a.rel = 'sponsored noopener noreferrer';
    const img = document.createElement('img');
    img.src = item.image; img.alt = escaped(item.title).slice(0,140); img.loading = 'lazy'; img.decoding = 'async';
    const copy = document.createElement('span');
    const title = document.createElement('strong'); title.textContent = item.title; copy.appendChild(title);
    if (typeof item.price?.display === 'string' && item.price.display.trim()) {
      const price = document.createElement('b'); price.textContent = item.price.display; copy.appendChild(price);
    }
    if (Number(item.saving_percent) > 0) {
      const pct = document.createElement('small'); pct.textContent = '-' + Math.min(99,Math.round(Number(item.saving_percent))) + '%'; copy.appendChild(pct);
    }
    a.append(img,copy); return a;
  }
  async function search(append = false) {
    const text = query.value.trim();
    if (!stores[market.value]) { setStatus('Seleziona un marketplace valido.'); return; }
    if (text.length > 160 || (!text && category.value === 'aps') || (text && text.length < 2)) {
      setStatus('Inserisci almeno due caratteri oppure seleziona una categoria specifica.'); query.focus(); return;
    }
    closeSuggestions();
    if (!allowedApi.has(market.value)) {
      setStatus('Per questo marketplace utilizza la ricerca completa: i risultati diretti sono disponibili per i sette negozi europei abilitati.');
      more.hidden = true; syncAdvanced(); return;
    }
    if (busy) { if (inflight) inflight.abort(); return; }
    const signature = JSON.stringify([text,market.value,category.value,discount.value]);
    if (append && signature !== lastSignature) append = false;
    if (!append) { currentPage = 0; results.replaceChildren(); }
    const page = currentPage + 1;
    if (page > 10) { more.hidden = true; return; }
    busy = true; more.hidden = true; syncAdvanced(); setStatus('Ricerca in corso…');
    inflight = new AbortController();
    try {
      const response = await fetch('/search/api/search.php', {
        method:'POST',credentials:'same-origin',cache:'no-store',referrerPolicy:'same-origin',
        headers:{'Content-Type':'application/json','X-DealFinder-Provider':'1'},signal:inflight.signal,
        body:JSON.stringify({q:text,market:market.value,category:category.value,discount:Number(discount.value),page})
      });
      if (!response.ok) throw new Error('search unavailable');
      const data = await response.json();
      if (!data.ok || data.provider !== 'creators' || data.fallback) {
        setStatus('Non ci sono risultati disponibili in questo momento per questi filtri. Prova una categoria diversa o la ricerca completa.');
        return;
      }
      const rows = Array.isArray(data.items) ? data.items : [];
      let added = 0;
      for (const row of rows) { const card = itemCard(row); if (card) { results.appendChild(card); added++; } }
      lastSignature = signature; currentPage = page;
      setStatus(added ? 'Prodotti disponibili: ' + results.children.length + '. Controlla prezzo e disponibilità su Amazon.' : (results.children.length ? 'Non ci sono altri prodotti.' : 'Nessun prodotto trovato. Prova a ridurre lo sconto o cambiare categoria.'));
      more.hidden = added === 0 || rows.length < 10 || page >= 10;
    } catch (error) {
      if (error.name !== 'AbortError') setStatus('Ricerca momentaneamente non disponibile. Puoi utilizzare la ricerca completa.');
    } finally { busy = false; inflight = null; }
  }
  market.addEventListener('change', () => { updateMarketFlag(); updateCategories(); closeSuggestions(); syncAdvanced(); });
  category.addEventListener('change', syncAdvanced);
  discount.addEventListener('input', () => { updateDiscount(); syncAdvanced(); });
  presets.forEach(b => b.addEventListener('click', () => {
    discount.value = b.dataset.megaDiscountPreset; updateDiscount(); syncAdvanced();
  }));
  query.addEventListener('input', () => {
    syncAdvanced(); clearTimeout(suggestionTimer); closeSuggestions();
    suggestionTimer = setTimeout(updateSuggestions, 260);
  });
  query.addEventListener('keydown', event => {
    if (event.key === 'Escape') { closeSuggestions(); return; }
    if (event.key === 'ArrowDown' && !suggestions.hidden) {
      const first = suggestions.querySelector('button'); if (first) {event.preventDefault(); first.focus();}
    }
  });
  suggestions.addEventListener('keydown', event => {
    if (event.key === 'Escape') { closeSuggestions(); query.focus(); }
    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
      event.preventDefault(); const buttons = Array.from(suggestions.querySelectorAll('button'));
      const i = buttons.indexOf(document.activeElement); const next = event.key === 'ArrowDown' ? i+1 : i-1;
      if (buttons[next]) buttons[next].focus(); else query.focus();
    }
  });
  document.addEventListener('click', event => { if (!panel.querySelector('.df-mega-keyword-field')?.contains(event.target)) closeSuggestions(); });
  form.addEventListener('submit', event => { event.preventDefault(); search(false); });
  more.addEventListener('click', () => search(true));
  document.addEventListener('keydown', event => { if (event.key === 'Escape') { if (inflight) inflight.abort(); closeSuggestions(); } });
  updateMarketFlag(); updateCategories(); updateDiscount(); syncAdvanced();
})();
