# DealFinder 3.7.0.95 — Audit frontend pubblico

Baseline: ROOT 3.7.0.94 verificata byte per byte (1.468 file).

## Esito
- 48 asset CSS/JS applicativi censiti nelle directory pubbliche assets, search, blog, compare e hub (vendor esclusi); riferimenti statici cercati nei sorgenti PHP/HTML/CSS/JS e nella .htaccess principale.
- 19 asset dei manifesti verificati con SHA-256, HTTP 200, tipo MIME e contenuto.
- Correzione del manifesto JS: portal-home-v2.js da 187d9e372c4e a 5be6a7e4547f (file JS invariato).
- Revisione cache Apache precedentemente non allineata per portal-home-v2.css e portal-home-v2.js; nuove revisioni sincronizzate anche per portal-mega-v1.css. Solo il blocco generato DF VERSIONED CACHE cambia.
- Icona discount: stroke-width 2.2, tracciati SVG invariati, altre icone inalterate.
- Cinque accorpamenti conservativi CSS, verificati espandendo i selettori e confrontando ordine, dichiarazioni e condizioni media.

## Accorpamenti
- `assets/css/portal-home-v2.css`: `.df-footer-brand`, `.df-footer-newsletter` — `grid-column:1 / -1`.
- `assets/css/portal-home-v2.css`: `.df-category-section`, `.df-editorial-section` — `padding-top: 53px;`.
- `assets/css/portal-home-v2.css`: `.df-portal .df-main-copy`, `.df-portal .df-feature-track .df-hero-tile .df-feature-overlay` — `justify-content:flex-start;align-items:flex-start;max-width:100%;text-align:left;`.
- `assets/css/portal-mega-v1.css`: `.df-portal .df-mega-categories .df-mega-category-grid`, `.df-portal .df-catalog-category-grid` — `grid-template-columns:repeat(4,minmax(0,1fr));`.
- `assets/css/portal-mega-v1.css`: `.df-mega-search-field`, `.df-mega-search-submit` — `grid-column:1/-1`.

## Censimento riferimenti statici

Il conteggio indica il numero di file con occorrenze del nome asset, non il numero di richieste reali. Lo zero non autorizza la rimozione: i bundle di compatibilità e gli URL storici sono conservati.

```text
assets/css/portal-chrome-parity-v1.css 2 app/config/css-assets.php, .htaccess
assets/css/portal-hero-compact.css 2 app/config/css-assets.php, .htaccess
assets/css/portal-hero-v323.css 0 
assets/css/portal-home-v2.css 3 app/config/css-assets.php, assets/css/portal-chrome-parity-v1.css, .htaccess
assets/css/portal-mega-v1.css 2 app/config/css-assets.php, .htaccess
assets/js/analytics-v9.1.0.js 1 app/templates/renderer.php
assets/js/portal-home-v2.js 2 app/config/js-assets.php, .htaccess
assets/js/portal-mega-v1.js 2 app/config/js-assets.php, .htaccess
assets/js/portal-quick-v1.js 2 app/config/js-assets.php, .htaccess
assets/js/portal-search-mega-v1.js 0 
blog/assets/css/blog-runtime-site.css 2 app/config/css-assets.php, blog/assets/css/blog-runtime.css
blog/assets/css/blog-runtime-tail.css 2 app/config/css-assets.php, blog/assets/css/blog-runtime.css
blog/assets/css/blog-runtime.css 0 
blog/assets/css/portal-blog-bridge-v1.css 2 blog/index.php, blog/localized.php
compare/assets/css/compare-runtime-local.css 2 compare/assets/css/compare-runtime.css, app/config/css-assets.php
compare/assets/css/compare-runtime.css 0 
compare/assets/css/portal-compare-bridge-v1.css 1 compare/index.php
compare/assets/js/compare.js 3 compare/index.php, compare/assets/css/portal-compare-bridge-v1.css, search/assets/css/portal-compare-bridge-v1.css
hub/assets/css/hub-ui-parity-v9.2.5.css 1 app/templates/renderer.php
hub/assets/css/hub-v9.2.4.css 2 app/templates/renderer.php, hub/assets/css/hub-ui-parity-v9.2.5.css
hub/assets/js/hub-v9.3.0.js 1 app/templates/renderer.php
hub/assets/js/i18n-v9.1.0.js 1 app/templates/renderer.php
hub/assets/js/store-media-v9.1.0.js 1 app/templates/renderer.php
search/assets/css/chrome.css 3 app/config/css-assets.php, app/modules/search-engine/helpers.php, blog/assets/css/blog-runtime.css
search/assets/css/compare-forward.css 1 app/modules/search-engine/shared/AmazonForward.php
search/assets/css/compare.css 1 hub/assets/css/hub-v9.2.4.css
search/assets/css/contact-hub.css 5 404.php, compare/assets/css/compare-runtime.css, app/config/css-assets.php, app/modules/search-engine/helpers.php
search/assets/css/guides.css 4 app/config/css-assets.php, search/assets/css/portal-blog-bridge-v1.css, blog/assets/css/portal-blog-bridge-v1.css, blog/assets/css/blog-runtime.css
search/assets/css/portal-blog-bridge-v1.css 2 blog/index.php, blog/localized.php
search/assets/css/portal-bridge-v1.css 2 app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php
search/assets/css/portal-compare-bridge-v1.css 1 compare/index.php
search/assets/css/site.css 5 app/config/css-assets.php, app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php, search/assets/css/chrome.css
search/assets/js/amazon-routing.js 2 app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php
search/assets/js/app.js 5 app/modules/search-engine/bootstrap.php, app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php, app/modules/search-engine/shared/SiteChrome.php
search/assets/js/blog-extras.js 1 app/config/js-assets.php
search/assets/js/blog.js 0 
search/assets/js/chrome.js 0 
search/assets/js/compare-forward.js 1 app/modules/search-engine/shared/AmazonForward.php
search/assets/js/compare-logic.js 3 compare/assets/css/portal-compare-bridge-v1.css, app/config/js-assets.php, search/assets/css/portal-compare-bridge-v1.css
search/assets/js/compare.js 3 compare/index.php, compare/assets/css/portal-compare-bridge-v1.css, search/assets/css/portal-compare-bridge-v1.css
search/assets/js/contact-hub-exact.js 2 app/config/js-assets.php, app/modules/search-engine/shared/SiteChrome.php
search/assets/js/contact-shared.js 0 
search/assets/js/df-consent-gtm.js 1 app/modules/search-engine/shared/Analytics.php
search/assets/js/nav-scroll.js 3 app/config/js-assets.php, app/modules/search-engine/helpers.php, search/assets/css/chrome.css
search/assets/js/portal-search-locales-v1.js 2 app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php
search/assets/js/portal-search-results-v2.js 2 app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php
search/assets/js/portal-search-ui-v1.js 2 app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php
search/assets/js/site-ui.js 4 app/modules/search-engine/helpers.php, app/modules/search-engine/templates/page.php, search/assets/css/site.css, blog/assets/css/blog-runtime-site.css
```

## Collaudo e limiti
- 659 controlli mirati superati: icona 64, mega-menu 199, cataloghi 198, revisioni/CSS/HTTP 62, rendering Admin/Login/MFA 136.
- Il confronto HTML delle Promozioni normalizza anche le revisioni CSS attese nelle anteprime, oltre a versione, CSRF e valori dinamici già normalizzati.
- Test locali con PHP, Chromium e Apache; nessuna operazione autenticata su Altervista e nessuna suite commerciale completa. L’audit statico non dimostra l’assenza di riferimenti dinamici o esterni.
- Installazione: patch incrementale sopra .94; nessuna rimozione di file. Se .htaccess è personalizzata, integrare solo il blocco DF VERSIONED CACHE mantenendo tutte le altre direttive.
