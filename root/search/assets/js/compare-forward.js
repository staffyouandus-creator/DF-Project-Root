/* Protocollo di inoltro DealFinder v1: validazione e navigazione locali. */
(function (root) {
  'use strict';
  const CANONICAL = 'https://dealfinder.altervista.org/compare/';
  const SOURCES = Object.freeze(['https://dealfinder.altervista.org/search/', CANONICAL]);
  const DOMAINS = [
    'amazon.it','amazon.de','amazon.fr','amazon.es','amazon.co.uk','amazon.com','amazon.ca',
    'amazon.com.mx','amazon.com.br','amazon.com.au','amazon.in','amazon.co.jp','amazon.sg',
    'amazon.nl','amazon.se','amazon.pl','amazon.com.be','amazon.ie','amazon.com.tr',
    'amazon.eg','amazon.ae','amazon.sa','amazon.co.za'
  ];
  const HOSTS = new Set(DOMAINS.flatMap(d => [d, 'www.' + d]));
  const ALLOWED_KEYS = new Set(['mode','v','ext','ev','url']);
  const fail = () => { throw new Error('Collegamento non valido o non supportato.'); };

  function validateTarget(raw, allowDuplicateTags = false) {
    if (typeof raw !== 'string' || raw.length > 8192 || !raw.length ||
        /[\s\\\x00-\x1f\x7f]/u.test(raw) || /%(?![0-9a-f]{2})/i.test(raw)) fail();
    const match = /^https:\/\/([^/?#]+)(\/[^?#]*)?(?:\?[^#]*)?$/i.exec(raw);
    if (!match || !HOSTS.has(match[1].toLowerCase())) fail();
    let url;
    try { url = new URL(raw); } catch { fail(); }
    if (url.protocol !== 'https:' || !HOSTS.has(url.hostname) || url.username || url.password || url.port || url.hash) fail();
    const path = match[2] || '/';
    const search = /^\/(?:s|gp\/search)\/?$/.test(path);
    const product = /^\/(?:[^/%\\]+\/)?dp\/[A-Z0-9]{10}\/?$/.test(path)
      || /^\/gp\/(?:product|aw\/d|offer-listing)\/[A-Z0-9]{10}\/?$/.test(path);
    const referencedProduct = /^\/(?:[^/%\\]+\/)?dp\/[A-Z0-9]{10}\/ref=[A-Za-z0-9_.,=-]+$/.test(path)
      || /^\/gp\/(?:product|aw\/d|offer-listing)\/[A-Z0-9]{10}\/ref=[A-Za-z0-9_.,=-]+$/.test(path);
    const browse = /^\/(?:b|deals)\/?$/.test(path);
    if (!(path === '/' || search || product || referencedProduct || browse)) fail();
    const seen = new Set();
    for (const [key] of url.searchParams) {
      const lower = key.toLowerCase();
      // Solo i tag duplicati possono essere ammessi prima della normalizzazione.
      if ((seen.has(lower) && !(allowDuplicateTags && lower === 'tag')) || /(?:url|redirect|return|callback|continue|destination|next|target)/i.test(key)) fail();
      seen.add(lower);
    }
    return raw;
  }

  function parse(hash) {
    if (typeof hash !== 'string' || hash.length > 32768 || !hash.startsWith('#')) fail();
    const raw = hash.slice(1);
    if (/%(?![0-9a-f]{2})/i.test(raw)) fail();
    try { decodeURIComponent(raw.replace(/\+/g, ' ')); } catch { fail(); }
    const p = new URLSearchParams(raw);
    for (const key of p.keys()) if (!ALLOWED_KEYS.has(key) || p.getAll(key).length !== 1) fail();
    if (p.get('mode') !== 'amazon' || p.get('v') !== '1' || !p.has('url')) fail();
    // ext is optional for compatibility with released extensions that predate it.
    if (p.has('ext') && !/^[a-z0-9][a-z0-9_-]{0,63}$/.test(p.get('ext') || '')) fail();
    if (p.has('ev') && !/^[a-zA-Z0-9._+-]{1,40}$/.test(p.get('ev'))) fail();
    return validateTarget(p.get('url'), true);
  }

  function parseEntryQuery(search) {
    if (typeof search !== 'string' || !search.startsWith('?') || search.length > 65) fail();
    const params = new Map();
    for (const part of search.slice(1).split('&')) {
      const pair = part.split('=');
      if (pair.length !== 2 || !['df_forward','df','df_landing'].includes(pair[0]) || pair[1] !== '1' || params.has(pair[0])) fail();
      params.set(pair[0], pair[1]);
    }
    const hasCurrent = params.has('df_forward');
    const hasLegacy = params.has('df');
    if (hasCurrent === hasLegacy || params.size !== 1 + (params.has('df_landing') ? 1 : 0)) fail();
    return {valid:true, landing:params.has('df_landing'), legacy:hasLegacy};
  }

  function normalizePartnerTag(raw, selectedSource, ui) {
    const url = new URL(validateTarget(raw, true));
    const host = url.hostname.replace(/^www\./, '').toLowerCase();
    const code = ui.marketplace_codes && ui.marketplace_codes[host];
    const moduleName = selectedSource.endsWith('/compare/') ? 'compare' : 'search';
    const tagMap = ui.partner_tags && ui.partner_tags[moduleName];
    const expected = code && tagMap && typeof tagMap[code] === 'string' ? tagMap[code].trim() : '';
    // In assenza di un tag configurato valido, conserva esattamente l'URL originale.
    // La validazione finale rifiuta comunque i tag duplicati, perché ambigui.
    if (!/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/.test(expected)) return validateTarget(raw);
    // Con un tag valido, elimina tutte le varianti della chiave e inseriscine una sola.
    for (const key of Array.from(url.searchParams.keys())) {
      if (key.toLowerCase() === 'tag') url.searchParams.delete(key);
    }
    url.searchParams.set('tag', expected);
    return validateTarget(url.href);
  }

  function resolveLocale(target, ui) {
    const host = new URL(target).hostname.replace(/^www\./, '').toLowerCase();
    let locale = (ui.marketplace_locales && ui.marketplace_locales[host]) || ui.default_locale || 'it';
    if (locale === 'be') {
      const prefs = (root.navigator && (root.navigator.languages || [root.navigator.language])) || [];
      locale = prefs.some(x => /^fr(?:-|$)/i.test(x)) ? 'fr' : 'nl';
    }
    return ui.translations && ui.translations[locale] ? locale : (ui.default_locale || 'it');
  }

  function applyPresentation(target, ui, elements) {
    const locale = resolveLocale(target, ui);
    const messages = ui.translations[locale] || ui.translations[ui.default_locale] || {};
    document.documentElement.lang = locale;
    document.documentElement.dir = locale === 'ar' ? 'rtl' : 'ltr';
    elements.title.textContent = messages.title || 'Apertura di Amazon in corso...';
    elements.status.textContent = messages.status || 'Connessione in corso';
    elements.retry.textContent = messages.go || 'Vai su Amazon';
    elements.retry.setAttribute('aria-label', messages.go || 'Vai su Amazon');
    elements.retry.href = target;
    // The manual link is an emergency fallback, never part of the normal view.
    elements.retry.hidden = true;
    elements.retry.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
    elements.spinner.hidden = ui.loader_enabled === false;
    return messages;
  }

  function build(target, extension, version) {
    const p = new URLSearchParams({mode:'amazon',v:'1',ext:extension,url:target});
    if (version !== undefined) p.set('ev', version);
    parse('#' + p.toString());
    return CANONICAL + '?df_forward=1#' + p.toString();
  }

  const api = Object.freeze({parse, parseEntryQuery, validateTarget, normalizePartnerTag, resolveLocale, build, CANONICAL, SOURCES});
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
  if (!root.document) return;

  let started = false;
  function start() {
    if (started) return;
    started = true;
    const elements = {
      status: document.getElementById('forward-status'),
      title: document.getElementById('forward-title'),
      retry: document.getElementById('forward-retry'),
      spinner: document.getElementById('forward-spinner')
    };
    let messages = {};
    try {
      const ui = JSON.parse(document.documentElement.dataset.forwardUi || '{}');
      const currentSource = location.origin + location.pathname;
      const selectedSource = document.documentElement.dataset.forwardSource;
      const entryQuery = parseEntryQuery(location.search);
      const paths = ui.paths;
      if (ui.origin !== location.origin || !Array.isArray(paths) || paths.length !== 3 ||
          paths.some((p, i) => p !== ['/search/','/compare/','/forward/'][i])) fail();
      const sources = paths.map(p => ui.origin + p);
      if (root.top !== root.self || !sources.includes(currentSource) || !sources.includes(selectedSource) ||
          !entryQuery.valid || (location.pathname === '/forward/' && !entryQuery.landing)) fail();
      let target = parse(location.hash);
      // Per il percorso neutro si conserva il modulo d'ingresso, non si inventa un tag.
      let tagSource = selectedSource;
      if (selectedSource.endsWith('/forward/')) {
        if (location.pathname !== '/forward/') tagSource = currentSource;
        else {
          const module = new URLSearchParams(location.hash.slice(1)).get('ext');
          if (!['forward-search','forward-compare'].includes(module)) fail();
          tagSource = ui.origin + (module === 'forward-compare' ? '/compare/' : '/search/');
        }
      }
      // L’elenco tecnico JS è un limite di sicurezza; il file centrale può restringerlo.
      const targetHost = new URL(target).hostname.replace(/^www\./, '');
      if (!Object.prototype.hasOwnProperty.call(ui.marketplace_codes || {}, targetHost)) fail();
      target = normalizePartnerTag(target, tagSource, ui);
      if (entryQuery.landing && selectedSource !== currentSource) fail();
      messages = applyPresentation(target, ui, elements);
      let fallbackTimer = window.setTimeout(() => {
        elements.retry.hidden = false;
      }, ui.fallback_delay_ms);
      root.addEventListener('pagehide', () => {
        if (fallbackTimer !== null) window.clearTimeout(fallbackTimer);
        fallbackTimer = null;
      }, {once:true});

      if (selectedSource !== currentSource) {
        // Carica il documento di transizione effettivo. Nessuna seconda estrazione.
        const protocolHash = '#' + new URLSearchParams({mode:'amazon',v:'1',ext:tagSource.endsWith('/compare/') ? 'forward-compare' : 'forward-search',url:target}).toString();
        try { location.replace(selectedSource + '?df_forward=1&df_landing=1' + protocolHash); }
        catch {
          if (fallbackTimer !== null) window.clearTimeout(fallbackTimer);
          fallbackTimer = null;
          elements.retry.hidden = false;
        }
        return;
      }

      try {
        location.replace(target);
      } catch {
        if (fallbackTimer !== null) window.clearTimeout(fallbackTimer);
        fallbackTimer = null;
        elements.retry.hidden = false;
      }
    } catch {
      elements.title.textContent = messages.error_title || 'Impossibile aprire Amazon';
      elements.status.textContent = messages.error || 'Collegamento non valido o non supportato.';
      if (elements.spinner) elements.spinner.hidden = true;
      elements.retry.hidden = true;
      elements.retry.removeAttribute('href');
    }
  }
  root.addEventListener('pageshow', e => {
    if (e.persisted) {
      // Returning from Amazon via BFCache: expose the manual retry link only now.
      const retry = document.getElementById('forward-retry');
      if (retry) retry.hidden = false;
    }
  });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {once:true});
  else start();
})(typeof window !== 'undefined' ? window : globalThis);
