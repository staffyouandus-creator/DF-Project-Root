# DealFinder 3.7.0.89 — audit obsolescenze

Baseline: ROOT 3.7.0.88 verificata contro il manifest e l'archivio. Inventario: 1.484 file, 714 file testuali esaminati per riferimenti nominali. Analisi mirata ai 33 candidati PHP/CSS/JS dell'Admin, controllo di entrypoint, whitelist e caricamento del renderer. Non è una prova di raggiungibilità dinamica dell'intero portale o delle personalizzazioni installate sul server.

## Installazione incrementale

1. Conservare una copia della ROOT 3.7.0.88 e dei file personalizzati. Caricare i tre file della patch nella ROOT, inclusi i file nascosti. Verificare che admin/.htaccess conservi le eventuali personalizzazioni locali (Basic Auth, percorso AuthUserFile e altre regole locali). Non caricare o sovrascrivere credenziali, dati o cache.
2. Per riprodurre esattamente la ROOT pulita 3.7.0.89, rimuovere **solo** i 17 file elencati sotto, tramite FTP o File Manager. Una sovrascrittura ZIP non cancella automaticamente i file. Prima della rimozione verificare eventuali riferimenti personalizzati esterni alla distribuzione e fare backup. Se personalizzati, non cancellarli prima di adattare tali riferimenti. La patch funziona anche lasciando i vecchi file sul server, ma la pulizia fisica non sarà completata; gli asset ritirati rispondono 410.
3. Ricaricare l'Admin (Ctrl+F5), controllare login, Dashboard, API e cache, Blog, Promozioni, Configurazioni, SEO, Sistema, Sicurezza e Newsletter.

## Elenco esatto dei file ritirati

- `admin/assets/ui/admin-statistics-hf8.css` — 2357 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/admin-tables-hf9.css` — 1157 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/admin-tables-hf9.js` — 5426 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/admin-ui-v3412.css` — 8568 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/admin-ui-v3412.js` — 1875 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/admin-ui-v3416.css` — 8536 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/admin-ui-v3417.css` — 12220 byte; nessun riferimento applicativo nominale nella ROOT, non caricato dal renderer
- `admin/assets/ui/newsletter-selection-v3415.js` — 30 byte; segnaposto ritirato nella 3.6.10
- `admin/assets/ui/newsletter-selection-v3416.js` — 30 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminAdvancedSettingsDemo.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminApiCacheDemo.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminBlogDemo.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminNewsletterDemo.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminSettingsDemo.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminTechnicalSimulator.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/AdminView.php` — 88 byte; segnaposto ritirato nella 3.6.10
- `app/modules/admin/api-cache-demo-fixture.php` — 88 byte; segnaposto ritirato nella 3.6.10

## Componenti conservati deliberatamente

- Redirect `section=offers` verso Configurazioni, risposta 410 per dataset demo/scenario, URL pubblici storici: compatibilità e protezione dai vecchi endpoint.
- Provider legacy, fallback e recupero catalogo, cache, lock, budget, circuit breaker, rate limiter: operativi, non candidati alla rimozione.
- Dipendenze vendor, licenze, schema e migrazioni SQL, documentazione storica (incluso riferimento ad AdminView), registri di integrità: preservati.
- Admin-ui-v3417.js e admin-ui-v3420.css: asset correnti; nessuna rinomina.
- Telemetria non disponibile: note informative mantenute; nessuna cancellazione di pannelli operativi.

## Azzeramenti esistenti: audit del codice, nessuna nuova cancellazione

- Sicurezza: log del proprio account, marker di pulizia esclusi; Newsletter: audit, non iscritti; API: soli file diagnostici Creators datati; Catalogo: filtro di visualizzazione, non cancellazione delle osservazioni usate dal recupero e dalla rotazione; SEO: copie locali dei report, non dati Google. Conservare i controlli di autorizzazione, MFA, CSRF, password e conferme previsti dalle rispettive procedure.
- Sistema: nessun registro errori applicativo collegato; non aggiungere un pulsante di reset privo di sorgente dati reale. Dashboard: indicatori derivati, non contatori indipendenti. Nessuna modifica a quote, budget, cache o sicurezza.

## Limiti

Audit statico e fixture locali; non include accesso ai file personalizzati, database o log di produzione Altervista, né misurazioni di performance o verifica esaustiva delle route commerciali. Non eliminare altri file in base al solo nome o assenza di riferimenti letterali: PHP può risolverli dinamicamente.

## Collaudo eseguito

- 180 controlli mirati superati; 11 fixture PHP (9 sezioni, login e MFA), 17 asset CSS/JS distinti verificati via Apache.
- Asset correnti: HTTP 200, MIME e contenuto identici al sorgente; asset ritirati: HTTP 410, anche lasciando il file sul server; accesso anonimo: HTTP 401.
- Rendering delle fixture equivalente alla baseline, esclusi versione e token CSRF. Una prima comparazione delle Promozioni non è risultata identica, non riprodotta al confronto successivo e alla riesecuzione integrale.
- Smoke test Chromium con asset ottenuti via HTTP e inseriti nelle fixture: nessun errore JavaScript; schede raggiungibili. Nessuna operazione autenticata su Altervista.
- La ROOT pulita contiene 1.468 file, rispetto a 1.484 della baseline.
