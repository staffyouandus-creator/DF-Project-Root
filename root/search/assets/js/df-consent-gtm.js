/* DealFinder — GTM / Consent Mode v2 in modalità di base.
 * Utilizza esclusivamente le preferenze della CMP Iubenda, finalità 4 e 5.
 * Nessun codice di Google viene caricato in assenza di consenso Analytics.
 */
(function (w, d) {
  'use strict';
  var CONTAINER = 'GTM-WBRF2G9B';
  var loaded = false, consented = false;
  w.dataLayer = w.dataLayer || [];
  function gtag() { w.dataLayer.push(arguments); }
  gtag('consent', 'default', {
    analytics_storage: 'denied', ad_storage: 'denied',
    ad_user_data: 'denied', ad_personalization: 'denied'
  });
  function read() {
    var api = w._iub && w._iub.cs && w._iub.cs.api;
    if (!api || typeof api.getPreferences !== 'function') return null;
    try {
      var p = api.getPreferences();
      return p && p.purposes && typeof p.purposes === 'object' ? p.purposes : null;
    } catch (_) { return null; }
  }
  function isAccepted(prefs, key) { return !!(prefs && prefs[String(key)] === true); }
  function loadGtm() {
    if (loaded) return;
    loaded = true;
    w.dataLayer.push({'gtm.start': Date.now(), event: 'gtm.js'});
    var s = d.createElement('script');
    s.async = true;
    s.src = 'https://www.googletagmanager.com/gtm.js?id=' + encodeURIComponent(CONTAINER);
    (d.head || d.documentElement).appendChild(s);
  }
  function sync() {
    var p = read();
    var analytics = isAccepted(p, 4);
    var advertising = isAccepted(p, 5);
    gtag('consent', 'update', {
      analytics_storage: analytics ? 'granted' : 'denied',
      ad_storage: advertising ? 'granted' : 'denied',
      ad_user_data: advertising ? 'granted' : 'denied',
      ad_personalization: advertising ? 'granted' : 'denied'
    });
    if (consented && !analytics && loaded) {
      // GTM già eseguito non può essere disinstallato in sicurezza. Riparti
      // dallo stato predefinito denied, senza nuovi tag o page_view.
      w.location.reload();
      return;
    }
    consented = analytics;
    if (analytics) loadGtm();
  }
  // Un link del footer delle pagine senza CMP puo riportare qui. Non cambia il
  // consenso: apre soltanto l'interfaccia ufficiale per consultarlo o revocarlo.
  function openRequestedPreferences() {
    try {
      var url = new URL(w.location.href);
      if (url.searchParams.get('cookie-preferences') !== '1') return;
      var api = w._iub && w._iub.cs && w._iub.cs.api;
      if (!api || typeof api.openPreferences !== 'function') return;
      api.openPreferences();
      url.searchParams.delete('cookie-preferences');
      if (w.history && typeof w.history.replaceState === 'function') {
        w.history.replaceState(w.history.state, '', url.pathname + url.search + url.hash);
      }
    } catch (_) { /* I consensi restano invariati se la CMP non e disponibile. */ }
  }
  w.DFConsentGTM = {sync: sync, openRequestedPreferences: openRequestedPreferences};
})(window, document);
