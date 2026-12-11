# DealFinder 3.4.0 — Architettura di riferimento

La ROOT 3.4.0 è la baseline consolidata del ciclo Structural Refactoring & Optimization, non una riscrittura. Versione pubblica in `app/config/portal.php`; versioni interne Hub 9.4.0 e Search 4.3.16 non sono release concorrenti. Il sito di produzione non è stato modificato.

## Mappa del progetto

| Percorso | Responsabilità |
|---|---|
| `/index.php`, `.htaccess`, `404.php` | ingresso portale, routing, fallback e protezioni HTTP |
| `/app/bootstrap.php` | bootstrap comune, configurazione Hub e utilità |
| `/app/config/` | 11 sezioni registrate; impostazioni private separate |
| `/app/services/` | offerte, collezioni, policy provider, newsletter |
| `/app/content/`, `/app/data/`, `/app/i18n/` | dati editoriali, tassonomia e traduzioni portale |
| `/app/seo/` | percorsi SEO, sitemap e metadati localizzati |
| `/app/templates/` | shell condivisa, rendering, asset e policy HTTP |
| `/app/modules/search-engine/` | motore, provider, API, i18n, contenuti Search/Compare/Blog |
| `/app/modules/hub/` | router, catalogo estensioni, contenuti e lingue Hub |
| `/assets/`, asset dei moduli | CSS, JS, font, immagini, brand; alias storici Apache |
| `/search/`, `/compare/`, `/blog/`, `/hub/`, `/forward/` | punti d'ingresso pubblici, mantenuti |
| `/tools/` | endpoint pubblici contatti, newsletter, disiscrizione |
| `/app/tools/`, `/tests/`, `/docs/` | diagnostica e manutenzione protette; non pubblici |

## Configurazione e confini

`DF_ConfigRegistry::load()` è il punto unico di lettura delle sezioni pubbliche: site, portal, search, ui, providers, comparison-sources, amazon-forward, css-assets, js-assets, media-assets, http-policy. Le sezioni sono caricate su richiesta e memorizzate per la durata della richiesta PHP. Gli adattatori storici conservano la compatibilità. `DF_ConfigLocator` individua i sei file privati ammessi; il file newsletter è esclusivamente centrale, gli altri cinque mantengono la precedenza e i fallback precedenti. Nessun file privato è distribuito. Consultare `app/config/README-CONFIG.md`.

Search e Compare conservano i rispettivi flussi. Le quote Forward sono 40/40/20 e le destinazioni sono Search, Compare, Forward; nessun ramo Hub. L'attribuzione non viene manipolata. L'Economy Mode è cache-first/on demand; le alternative non avviano query. Nessuna modifica a quote, prezzi, TTL o autorizzazioni durante il consolidamento. Il dato operativo dipende dalle configurazioni locali del titolare.

## Grafo PHP

Il grafo statico v3.3.7 contiene 257 archi risolti, due componenti fortemente connesse e nessun candidato statico irrisolto. La 3.4.0 ha 258 archi, una componente ciclica e zero candidati statici irrisolti. `SiteChrome.php` dipende ora direttamente dal catalogo delle lingue, non dall'intero renderer Search; i suoi consumatori effettivi caricano già helpers quando ne hanno bisogno. Il ciclo residuo `AffiliateTags.php` ↔ `data/marketplaces.php` è intenzionale: il catalogo usa la funzione per i tag e la funzione restituisce il catalogo in un contesto modulo. L'inclusione del codice di definizione è `require_once`; il ritorno del catalogo avviene dentro la funzione, non ricorsivamente durante il caricamento. Non rimuovere senza test con tag sintetici e verifica di tutti i consumatori. Le 19 inclusioni dinamiche/altre forme sono inventariate nel JSON; le verifiche HTTP e CLI coprono molti percorsi ma non certificano tutti gli override privati o strumenti amministrativi.

## Frontend e cache

Architettura ibrida Bootstrap 5.3.6 + DealFinder UI + tecnologie native. Il CSS Bootstrap è integrale; il bundle JS è caricato da Search. I manifesti centralizzati custodiscono l'ordine CSS e le revisioni SHA-256. I 19 Design Tokens precedenti e tutte le 124 hero restano identici. 21 alias media preservano URL pubblici storici e puntano a copie canoniche. Non eliminare font/immagini in base al solo grep. Dopo modifiche ai manifesti eseguire dalla ROOT pulita:

```sh
python tests/media_assets.py . --sync-rules
python tests/http_policy.py . --sync-rules
```

Le 12 risorse CSS/JS revisionate ricevono cache immutabile con revisione esatta; le sessioni/API sono no-store, sitemap/RSS pubblici con 300 secondi. Le risorse originali restano byte-identiche alla 3.3.7. Nessun nuovo guadagno di latenza è stato misurato in questa release.

## Sviluppo futuro

Usare 3.4.0 come punto di partenza dei successivi rilasci semantici. Non cambiare versioni interne per uniformità nominale. Eseguire il controllo CLI da una ROOT priva di segreti; le prove HTTP usano due copie Apache locali e non produzione. Gli strumenti storici `css_equivalence.py`, `js_assets.py`, `design_tokens.py`, `bootstrap_assets.py`, `media_assets.py` includono verifiche specifiche delle rispettive migrazioni: usare le baseline previste dai report, non aspettarsi che tutte confrontino due release arbitrarie. Il nuovo `release_check.py` verifica i vincoli di questa baseline; aggiornarli esplicitamente se una futura release cambia volutamente numero hero, moduli Bootstrap o configurazioni private.
