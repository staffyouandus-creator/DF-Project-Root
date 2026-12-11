# DealFinder Administration Center — v3.4.5 (fondamenta, non operativo)

## Stato e scelta tecnologica

Baseline: v3.4.4 ricostruita dalla ROOT v3.4.0 e dalle quattro PATCH successive. Questa release aggiunge esclusivamente la frontiera amministrativa chiusa, il catalogo dei moduli, la matrice dei privilegi previsti, i manifesti delle dipendenze candidate e la diagnostica locale. Non contiene Tabler né PHP-Auth, non implementa login, MFA, RBAC operativo, modifica delle configurazioni o editor, e non deve essere considerata un pannello utilizzabile. Non esiste un interruttore di attivazione. Nessun dato amministrativo è raggiungibile via web.

L'ambiente ha impedito il download dei pacchetti (risoluzione DNS non disponibile); Composer non è installato e l'interprete PHP locale 8.4.24 non contiene pdo_mysql, mbstring o dom. Nessun collaudo DB, TLS o browser è stato eseguito. La compatibilità documentale non equivale alla compatibilità accertata dell'account Altervista.

## Compatibilità e dipendenze

- Hosting con file manager: PHP, MySQL, FTP e supporto HTTPS. La wiki PHP riporta una lista di versioni datata; verificare la versione effettiva in Risorse > Impostazioni PHP. Consigliato PHP 8.4, minimo di progetto 8.3 (scelta di manutenzione, non requisito minimo di Tabler o PHP-Auth).
- Estensioni richieste dal progetto amministrativo: PDO con driver mysql, OpenSSL, session, mbstring, DOM. Le ultime due sono utili anche per le future funzioni editoriali. Il servizio newsletter esistente usa già PDO MySQL (`app/services/Newsletter.php`), ma l'esecuzione di quel servizio su Altervista non è stata verificata qui.
- Tabler 1.7.5, MIT, candidato: CSS/JS compilati, isolamento dalla UI pubblica. Non caricare l'intero pacchetto o i plugin dimostrativi indiscriminatamente: verificare asset, font, licenze, eventuali dipendenze non MIT e assenza di richieste esterne.
- delight-im/auth 9.0.0, MIT, candidato: PDO e OpenSSL, autenticazione e TOTP; richiede revisione del codice della release, dipendenze transitive, audit delle vulnerabilità, test con PHP 8.4 e MySQL. Non è una certificazione di sicurezza.
- Non è richiesto Composer, npm, Node.js o accesso SSH sull'hosting. Il build avviene su workstation; il server riceve soltanto i file necessari. I manifesti sono in `app/modules/admin/build/`; non sono lockfile e non dimostrano che le dipendenze siano state installate.

### Verifica e preparazione locale

Da una workstation con PHP 8.3/8.4, estensioni necessarie, Composer 2, npm e connessione internet, in una copia privata del progetto:

```sh
php tests/admin_preflight.php
cd app/modules/admin/build
composer update --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts
composer audit --locked
composer check-platform-reqs --no-dev
npm install --ignore-scripts --no-audit
npm audit --omit=dev
```

Conservare composer.lock e package-lock.json per la futura build riproducibile; verificare licenze, origine, hash, risultati di audit e compatibilità. Non pubblicare automaticamente questi file generati, non caricare node_modules e non copiare interi pacchetti pubblici. La successiva integrazione dovrà selezionare gli asset Tabler necessari, collocarli in `/admin/assets/vendor/tabler/`, isolare l'autoloader PHP in `/app/modules/admin/vendor/` (non accessibile via web), integrare i test e documentare i checksum. Non usare CDN o scaricare dipendenze da una richiesta web. Nessuna di queste installazioni è stata eseguita nella v3.4.5.

Su Altervista: verificare PHP in Risorse > Impostazioni PHP; controllare HTTPS e l'accesso al DB locale tramite gli strumenti dell'hosting. Il preflight CLI è volutamente non accessibile via web. Se non c'è CLI, eseguire una verifica equivalente solo in staging protetto con accesso riservato; non pubblicare phpinfo(), configurazioni, password o credenziali. Verificare driver PDO MySQL e sessioni anche nell'interprete web, non soltanto CLI.

## Confini applicativi e sicurezza

`/admin/` è un ingresso separato dal router del portale. Restituisce sempre 503, body generico, no-store e noindex; nessuna sessione o query DB. Le rotte sotto `/admin/` confluiscono nello stesso ingresso in Apache. `robots.txt` esclude l'area ma non costituisce controllo degli accessi. Il catalogo è interno ad `/app/`; i test CLI sono bloccati via HTTP. Non rimuovere la chiusura prima del collaudo dell'autenticazione.

Futura architettura: front controller amministrativo con allowlist delle rotte -> autenticazione PHP-Auth + MFA TOTP obbligatoria -> guard per capacità specifica -> CSRF per mutazioni -> servizio applicativo -> repository. Deny by default, nessuna registrazione pubblica, nessun account/password di default, provisioning del primo admin fuori dalla rete pubblica, recovery codes e revoca delle sessioni. Sessione admin separata dalla sessione pubblica, cookie Secure/HttpOnly/SameSite e percorso `/admin/`, rigenerazione ID, scadenza inattività e assoluta, rate limit, audit per mutazioni/esportazioni, nessun segreto nei log. Test negativi per ogni endpoint e role; la matrice attuale non è un enforcement runtime. CSP dedicata da collaudare con le dipendenze selezionate. HTTPS obbligatorio senza fidarsi indiscriminatamente degli header proxy.

## Blog Manager futuro

Sorgenti osservate: `blog/index.php`, `blog/localized.php`, `blog/feed.php`, `app/modules/search-engine/content/blog-translations.php`, `blog-news.php` e i file editoriali PHP/JSON della stessa cartella. Non migrare o riscrivere indiscriminatamente i file. Definire un repository condiviso e una migrazione non distruttiva con confronto di articoli/slug/lingue, hero, canonical, hreflang, feed e sitemap. Le pagine pubbliche devono continuare a funzionare senza JS editoriale. Conservare le associazioni con gli ASIN, i contenuti e le immagini esistenti.

Editor candidato: Tiptap/ProseMirror core MIT, compilato localmente e senza servizi cloud obbligatori. Alternative da valutare con un campione di articoli (compatibilità tabelle, link, immagini, blocchi prodotto). Salvataggio di documento strutturato e HTML validato/sanitizzato lato PHP (ad es. HTML Purifier, da verificare), mai HTML o PHP eseguibile arbitrario. Separare bozza/revisione/pubblicazione, versioni per lingua, preview protetta noindex, rollback, media library con validazione MIME e limiti, slug stabile e redirect espliciti per cambiamenti. Usare una sola fonte editoriale attiva dopo il collaudo; niente doppia scrittura permanente. Permessi distinti per lettura, modifica e pubblicazione. Pubblicazione deve aggiornare sitemap/feed/cache in modo coerente. Nessun cambiamento agli articoli in questa release.

## Configurazioni dal pannello

Mantenere `DF_ConfigRegistry` come fonte di accesso, con futuri override tipizzati e consentiti per chiave, validazione server-side, revisione, audit, anteprima e rollback. Preferire persistenza dati in MySQL o JSON privato con lock e scrittura atomica; mai generare codice PHP a partire da input web. Non esporre credenziali, tag privati, token OAuth, password DB, percorsi di sistema o dump di file. Non consentire upload/esecuzione di PHP, modifica `.htaccess` o accesso a file arbitrari. Per configurazioni ad alto rischio (budget API, forward 40/40/20, SEO) imporre vincoli invarianti e test; non modificare i limiti già approvati. La newsletter conserva schema e consensi storici; verificare separatamente base giuridica, disiscrizione e retention prima di introdurre invio o export. Nessun aggiornamento DB in questa release.

## Installazione e rollback

Patch facoltativa sulla v3.4.4, preferibilmente solo staging dopo backup. Sovrascrivere i file omonimi, inclusi `.htaccess` e `robots.txt`; non eliminare nulla. Conservare configurazioni private, cache, database e budget. `/admin/` deve restituire 503, non è una pagina di login. Non abilitare il pannello manualmente. Per rollback ripristinare i file modificati dalla v3.4.4 e rimuovere esclusivamente i nuovi file elencati nel manifesto della patch (non cancellare eventuali dati operativi non appartenenti alla release). Nessuna modifica in produzione effettuata durante lo sviluppo.

## Riferimenti consultati

- https://help.altervista.org/it/PHP
- https://help.altervista.org/it/Pagina_principale
- https://help.altervista.org/it/Configurazione_personalizzata_(.htaccess)
- https://github.com/tabler/tabler/releases
- https://github.com/tabler/tabler
- https://packagist.org/packages/delight-im/auth
- https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- https://tiptap.dev/docs/editor/getting-started/overview
- https://github.com/ezyang/htmlpurifier
