# DealFinder — guida unica alle configurazioni (v3.4.0)

Questa cartella e' il **punto unico di gestione** del portale `/` e delle applicazioni Search, Compare, Blog e Hub. Non modificare le copie tecniche sotto `app/modules/search-engine/config/`: sono adattatori per il codice storico. La build è destinata alla ROOT; i percorsi storici restano compatibili.

## Prima regola: le impostazioni locali sono PRIVATE

`*.example.php`, quando forniti separatamente, sono soltanto esempi: non vengono caricati. Questa build non contiene tali esempi né i file privati operativi. Le impostazioni operative si creano separatamente sul server, senza inviare credenziali in chat e senza includerle in ZIP pubblicabili. Tutta `/app/` deve restare inaccessibile via HTTP (vedere `app/.htaccess` e la regola nel `.htaccess` dello staging).

| Vuoi fare... | Modifica in `/app/config/` | Note |
|---|---|---|
| Cambiare URL di staging e lingue Hub | `site.php` | Tecnico; normalmente non cambiare |
| Personalizzare impostazioni Search | `search.php` | Percorsi derivati da site.php |
| Modificare etichette UI Hub | `ui.php` | Condivide il registry |
| Abilitare/disabilitare le API, budget e marketplace | `providers.local.php` | Crea da `providers.local.example.php`, solo se non esiste gia' |
| Inserire credenziali Creators API | `creators.secrets.php` | Crea da `creators.secrets.example.php`; **mai nello ZIP** |
| Definire i tag per Search, Compare, Blog | `affiliate-tags.local.php` | Crea da `affiliate-tags.local.example.php`, nessun fallback involontario tra mercati |
| Gestire i profili API per paese | `creators.secrets.php` | `profiles` e `marketplace_profiles`; il vecchio file separato resta supportato |
| Mostrare le offerte reali in homepage | `portal-offers.local.php` | Crea da `portal-offers.local.example.php` dopo verifica di tutti i requisiti |
| Configurare inoltro Search/Compare/endpoint neutro | `amazon-forward.php` | Quote 40/40/20, testi, lingue e attesa del link di emergenza; rotte tecniche derivate da `search.php` |
| Interruttori comparatori sperimentali | `comparison-sources.php` | Flag di sicurezza distribuiti: hanno precedenza sui medesimi flag provider locali |
| Gestire alias di immagini identiche | `media-assets.php` | Tecnico: rigenerare le regole Apache con `tests/media_assets.py . --sync-rules`; non cambiare gli URL pubblici |
| Configurare il database newsletter | `newsletter-db.local.php` | Solo centrale; fallback alle variabili d’ambiente se assente |
| Dimensioni e revisioni delle hero | `hero-assets.php` | Generato: `python -B tests/hero_performance.py . --sync-manifest` |
| Politiche HTTP e cache | `http-policy.php` | Tecnico; rigenerare i blocchi Apache con `tests/http_policy.py . --sync-rules` |
| Revisionare CSS e JS condivisi | `css-assets.php`, `js-assets.php` | Tecnico; aggiornare revisioni e mantenere ordine di caricamento |
| Cambiare valori tecnici predefiniti provider | `providers.php` | Da evitare: le modifiche permanenti dell'operatore vanno in `.local.php` |

## Come vengono caricati i valori

- Un solo entrypoint pubblico: `DF_ConfigRegistry::load('site'|'portal'|'media-assets'|'hero-assets'|'css-assets'|'js-assets'|'http-policy'|'search'|'ui'|'providers'|'amazon-forward'|'comparison-sources')` in `Config.php`.
- `providers.php` applica nell'ordine: default di sistema, `providers.local.php` scelto dal `ConfigLocator`, e **solo per i comparatori** i flag di `comparison-sources.php` del rilascio.
- Liste numeriche negli override sostituiscono l'intera lista; le mappe associative aggiornano solo le chiavi specificate.
- `ConfigLocator.php` legge prima `app/config/<nome>` e poi, se assente, `app/modules/search-engine/config/<nome>`. **Eccezioni:** la newsletter è esclusivamente centrale; per gli altri file il locator riconosce per SHA-256 due esatti file dimostrativi inclusi per errore in precedenti ZIP (`providers.local.php` e `portal-offers.local.php`) e li ignora, lasciando prevalere le configurazioni vere del vecchio percorso. Le copie modificate dal proprietario non vengono ignorate.
- I file `*.example.php` non diventano attivi finche' non sono copiati esplicitamente come file privati con nome operativo.

## Attivazione Amazon Creators API nei sette marketplace autorizzati

1. Per i sette marketplace comunicati dal titolare (IT, DE, FR, ES, UK, NL, PL), verifica la presenza di un Partner Tag Search valido per ciascun mercato; la registrazione locale delle autorizzazioni NON dimostra l'esito positivo dell'API.
2. Colloca `creators.secrets.php` e `affiliate-tags.local.php` in **questa cartella protetta**, oppure conserva le copie legacy di staging durante la migrazione.
3. In `providers.local.php` imposta `mode` hybrid/api; `creators.enabled`, `creators.features.search`, `creators.budget.enabled` e gli elenchi `eligible_marketplaces`, `approved_marketplaces`. Mantieni limiti coerenti con il budget assegnato da Amazon (i limiti locali NON sono quote concesse da Amazon).
4. In `portal-offers.local.php`, imposta `enabled=true` e solo i marketplace approvati. `max_queries_per_refresh` (1-6, default 2; con Economy Mode attivo il limite effettivo è 1) limita il numero di ricerche nella prima richiesta a cache fredda; non garantisce dieci offerte.
5. Verifica singolarmente `/?market=IT`, `DE`, `FR`, `ES`, `UK`, `NL`, `PL` e poi Search, Compare e Blog. **UK** è il codice interno DealFinder per `www.amazon.co.uk` (non `GB`). `max_queries_per_refresh=1` nell'override operativo riduce le richieste a cache fredda.
6. Le credenziali OAuth Creators API possono essere condivise tra marketplace secondo la documentazione Amazon; ciascun marketplace richiede però il proprio Partner Tag e accesso autorizzato. Se `creators.secrets.php` definisce un profilo obbligatorio per un mercato, esso deve essere completo: il provider non ripiega automaticamente su un altro profilo. Il sistema non mostra anteprime o prezzi fittizi al posto delle offerte.

La cache delle offerte conserva soltanto metadati ufficiali e **URL delle immagini**, non i file immagine. Le schede scadono dopo 55 minuti. Disattivare provider, marketplace, Partner Tag o credenziali blocca anche la visualizzazione delle offerte in cache.

## Diagnostica senza segreti

Se hai accesso alla CLI PHP del server: `php /percorso/app/tools/check-config.php`. Stampa solo la presenza dei file, gli interruttori e gli stati per mercato, mai i valori delle credenziali o dei Partner Tag. Se non hai CLI su Altervista, usa il File Manager per confrontare i file richiesti nella tabella. Non rendere la diagnostica pubblica via URL.

## Procedura di aggiornamento e rollback

1. Salva **separatamente e privatamente** backup integrale di `/`, degli override `*.local.php`, dei segreti, dei tag e dei dati runtime (cache/stato budget/feed).
2. Se hai gia' un `*.local.php` sul server, **non sovrascriverlo con gli esempi**. Confrontalo con la copia legacy e verifica quale effettivamente prevale. Questa release non elimina file remoti perche' l'estrazione ZIP non effettua cancellazioni automatiche.
3. Installa la patch **solo sulla versione di partenza indicata nel nome ZIP**; negli altri casi preferisci il pacchetto completo, sovrascrivendo i file omonimi, **senza sincronizzazione con cancellazione**.
4. Verifica Apache/Altervista: blocco HTTP `/app/`, PHP e `.htaccess`; poi `/`, `/search/`, `/compare/`, `/blog/` e `/hub/`.
5. Verifica con un browser a 390, 768 e 1366 px: immagini portrait, categorie, paginazione caroselli, visualizzazione delle card solo con risposte autentiche.
6. Se necessario ripristina il backup completo e le configurazioni/dati runtime conservati. Non eseguire redirect 301 in produzione prima del collaudo.

**Limiti:** i test automatici qui non attestano l'autorizzazione Amazon effettiva, la corretta configurazione dei segreti sul server, ne' la resa del browser sull'hosting. Evita di eseguire la prima sincronizzazione API pubblica senza avere verificato approvazioni e permessi.

## Nota V2.8: attivazione multilocale

- Il rilascio V2.8 **non** distribuisce file operativi `providers.local.php`, `portal-offers.local.php`, `affiliate-tags.local.php` o `creators.secrets.php`. Il pacchetto *separato* di attivazione contiene soltanto i primi due override, privi di segreti, e va integrato senza sovrascrivere personalizzazioni presenti.
- Per le offerte homepage le query sono localizzate in IT, DE, FR, ES, UK, NL e PL. Il link e le immagini appartengono sempre al marketplace effettivamente interrogato. Non vengono usate fotografie fittizie.
- In SearchItems, su DE/FR/NL/PL sono mappate le ricerche generali (`aps` → `All`); altri indici di categoria non verificati continuano a usare il percorso legacy.
- L'attivazione di GetItems e Compare nell'override è soggetta allo **stesso budget** delle altre operazioni. La UI di confronto mantiene il proprio limite di marketplace per batch. Restano disattivati i comparatori pubblici sperimentali.
- Strumenti CLI: `php app/tools/check-config.php`; niente credenziali o tag in output.


## V2.8.3: selezione offerte multi-categoria per sconto (homepage)

Da questa versione la homepage non utilizza più una sequenza fissa che inizia con “cuffie wireless”. Ogni intervallo di aggiornamento ruota i temi localizzati del marketplace scelto (es. elettronica, casa, sport, cura persona, giocattoli, informatica, fai-da-te, moda, elettrodomestici, auto, animali, ufficio). Le query restano distinte per marketplace; non sono presenti scraping o immagini simulate.

Per impostare la strategia **senza toccare PHP interno**, modifica **solo** `/app/config/portal-offers.local.php` (oppure la copia legacy effettivamente caricata). Mantieni tutte le tue personalizzazioni:

```php
'max_queries_per_refresh' => 3, // massimo 3 ricerche Amazon ogni refresh; ogni richiesta consuma quota
'min_saving_percent' => 20,      // filtro ufficiale API: risparmio minimo 20% sul riferimento dichiarato
'max_products_per_theme' => 4,   // massimo 4 da una stessa ricerca se esistono altre categorie
```

Il sistema esamina **tutti** i risultati restituiti fino al limite configurato, deduplica gli ASIN e seleziona fino a 10 prodotti ordinati per sconto API decrescente. Se con il limite di varietà non raggiunge 10 articoli, completa con i successivi candidati aventi sconto maggiore. Non inventa offerte; può mostrare meno di 10 card.

**Importante:** questo non è un ranking di tutte le offerte Amazon né una prova del prezzo minimo storico. `SearchItems` richiede parole chiave e restituisce al massimo 10 risultati per chiamata, con `minSavingPercent` ma senza ordinamento globale per sconto. La selezione deriva soltanto dalle categorie interrogate al momento; maggiore copertura richiede più quota API e una strategia di monitoraggio autorizzata. Non copiare prodotti da siti terzi.

La cache della homepage usa ora `portal-offers-v3-<mercato>.json` (validità massima 55 minuti); le cache v2 non vengono lette per evitare di riproporre la precedente selezione monotematica. Non cancellare manualmente le vecchie cache se non sai dove sono i dati runtime; saranno semplicemente ignorate. La prima visita con cache fredda può attendere fino al completamento delle chiamate consentite.

L'aggiornamento **non contiene** nessun file operativo privato (`*.local.php`, credenziali e Partner Tag); gli override sul server restano intatti. Verifica la quota API prima di aumentare il numero di ricerche per aggiornamento. Il valore 3 è un suggerimento, non una quota garantita da Amazon.


## V2.8.4 — carosello offerte e azioni prodotto

Le card possono mostrare fino a **50 prodotti reali** nella homepage (limite *del portale*, non dell'API), ma `SearchItems` restituisce massimo **10 prodotti per chiamata**. Un numero alto richiede più ricerche effettivamente autorizzate, risultati idonei e budget disponibile: **non verranno create card di riempimento**.

Nel file privato **già operativo** `portal-offers.local.php`, aggiungi/modifica *solo* queste chiavi mantenendo `enabled`, marketplace e gli altri valori:

```php
'max_homepage_products' => 50, // 1-50: massimo numero di schede da visualizzare
'max_queries_per_refresh' => 3, // 1-6: richieste SearchItems per aggiornamento
```

Aumentare `max_queries_per_refresh` a 6 può aumentare i candidati (massimo teorico 60 risposte prodotto con 6 ricerche), ma **non garantisce 50 offerte scontate** e può esaurire il budget o rallentare il primo caricamento. Non modificare il file privato senza avere verificato le quote reali del tuo account Amazon. Le cache della homepage V2.8.4 sono `app/cache/portal-offers-v4-{market}.json`, valide fino a 55 minuti; i risultati della V2.8.3 non vengono riutilizzati. Le cache salvano soltanto URL immagine e dati ufficiali, mai binari delle fotografie.

Per scelta di prodotto, nessuna pagina pubblica mostra messaggi tecnici/API o dati di configurazione. Se mancano risultati, la homepage visualizza una frase neutra per il visitatore.

**Cuore preferiti:** memorizza solo la coppia marketplace/ASIN nel `localStorage` del browser del visitatore; NON modifica la lista desideri associata all'account Amazon. Solo Amazon, dopo autenticazione del cliente, può salvare il prodotto nelle sue liste. Il sito non richiede credenziali cliente Amazon. **Condivisione:** usa il menu nativo del dispositivo quando disponibile, altrimenti copia il link Amazon ufficiale, conservando i parametri affiliate restituiti dall'API.

**Recensioni:** le stelle sono mostrate soltanto se la risposta autorizzata include voto, conteggio e link verificabile alle recensioni dello stesso marketplace. L'API può omettere questi dati; non si ricostruiscono mediante scraping. Il link delle recensioni proviene dalla risposta API, non è inventato.

### Portale v3.2.16 — modalità economica (predefinita)

Le pagine di dettaglio e Home/Offerte possono aggiornare i dati soltanto su richiesta, dopo aver consultato la cache. Le collezioni non aggiornano le categorie correlate: riusano i risultati già in cache. Le alternative delle collezioni sono esclusivamente offerte in cache Amazon.it (massimo 10, nessuna chiamata). Rimangono validi il limite di freschezza di 3300 secondi, il retry per pagina di 1800 secondi e il budget/circuit breaker del provider. Il gate condiviso per marketplace serializza i refresh del portale e li distanzia di 15 secondi per default; le richieste HEAD e prefetch/prerender esplicitamente marcate non avviano refresh. Non è un blocco affidabile dei crawler e non cambia le quote di Search/Compare.

Override opzionali in `portal-offers.local.php` (non inclusi nella patch):

```php
'economy_mode' => true, // una sola ricerca SearchItems per refresh, anche con vecchi max_* > 1
'min_market_refresh_interval_seconds' => 15, // 0..900; 0 disabilita l'intervallo ma non il lock
```

Con `economy_mode=false` si ripristinano i massimali configurabili precedenti (default Home/Offerte 2, Categorie 3, Collezioni 4), senza disabilitare cache-first e fallback read-only. Il conteggio delle chiamate di rete effettive dipende dalla cache del provider e dalle sue politiche di retry. Una cache vuota o un gate occupato può temporaneamente mostrare nessuna offerta. Non aumentare quote o durata dei prezzi per riempire le pagine.

## V3.2.20 — Documentazione delle configurazioni

I commenti distinguono i parametri personalizzabili dalle impostazioni tecniche. Le impostazioni operative e le regole di inoltro non cambiano. I file privati effettivi restano esclusi dalle release.

## V3.2.21 — configurazione e transizione automatica

- `ui.php` è ora in questa cartella; il vecchio file Hub delega al registro.
- Il registro intercetta dipendenze circolari; il locator e la diagnostica condividono l’elenco dei file privati. GetItems e Compare condividono la lista predefinita delle risorse, ma gli override restano separati. Le impostazioni private e le precedenze degli override non cambiano.
- In `amazon-forward.php`, `search_percent`, `compare_percent`, `portal_percent` devono sommare a 100. Il terzo ramo punta a `/forward/`, un documento di transizione neutro (non una pagina di contenuto casuale). Tutti i rami proseguono automaticamente; il link di emergenza è disponibile dopo `fallback_delay_ms`. Nessuna visita a Hub, nessun recupero offerte o API durante la transizione.
- Si usa `strict-origin-when-cross-origin`; il browser decide quali informazioni di provenienza trasmettere. Nessuna riscrittura della pagina sorgente.
- I vecchi parametri `portal_choice_text`, `portal_sections`, `portal_excluded_paths` sono rimossi perché non più utilizzati.
- Prima dell'installazione conserva copie private dei file operativi. Non è necessario modificare il database.

## v3.3.7 — Politica HTTP

`http-policy.php` definisce la durata della cache immutabile dei soli CSS/JS
revisionati tramite SHA-256 e il valore Cache-Control per le risposte di sessione.
Dopo aver aggiornato i manifesti `css-assets.php` / `js-assets.php`, eseguire
`python tests/http_policy.py . --sync-rules` in sviluppo: rigenera i blocchi Apache
nei tre moduli. Non modificare manualmente i blocchi generati. La build distribuisce
le regole già pronte, senza necessità di Python sul server. Gli URL senza revisione,
con revisione non corrispondente o con query aggiuntive conservano la politica storica.
Non applicare cache immutabile ai prezzi Amazon, alle API o alle pagine con CSRF.
Sitemap e RSS hanno cache pubblica di 300 secondi; la scadenza è dichiarata dai
rispettivi controller. Il referrer e il comportamento del Forward restano invariati.

## v3.4.0 — Baseline consolidata

La versione del portale è `3.4.0` in `portal.php`; le versioni interne di Hub
(9.4.0) e Search (4.3.16) conservano il loro significato storico.
Il registro comprende 11 sezioni pubbliche. Il locator include anche
`newsletter-db.local.php`: solo in `app/config/`, senza fallback legacy.
Se assente, la newsletter conserva il fallback alle variabili d'ambiente
`DF_NEWSLETTER_DB_HOST`, `DF_NEWSLETTER_DB_NAME`, `DF_NEWSLETTER_DB_USER`,
`DF_NEWSLETTER_DB_PASSWORD`, `DF_NEWSLETTER_DB_PORT` (default 3306).
Non vengono inclusi file operativi o esempi di credenziali nella ROOT 3.4.0;
i riferimenti storici a file `*.example.php` non implicano che siano nel pacchetto.
Consultare `docs/ARCHITETTURA-3.4.0.md` e `docs/INSTALLAZIONE-3.4.0.md`.

## v3.4.1 — Revisioni degli asset della ROOT

I quattro CSS e i tre JS condivisi della ROOT utilizzati dal portale sono ora
in `css-assets.php` / `js-assets.php`. Il numero di versione del portale non
è più il loro identificatore di cache. I manifesti conservano la revisione
SHA-256 abbreviata (12 caratteri). L'helper `df_shared_stylesheet_tag()`
è l'equivalente CSS di `df_shared_script_tag()`; non cambiare l'ordine dei tag.
Dopo ogni modifica agli asset aggiornare la revisione nel relativo manifesto
e lanciare `python -B tests/http_policy.py . --sync-rules`: rigenera i blocchi
Apache anche nella ROOT. La cache lunga vale solo per URL con query esatta
`v=<revisione>`. Gli altri URL restano validi e non immutabili. La scadenza
ordinaria Apache è ora esplicita anche per `text/javascript` (un giorno),
come già previsto per `application/javascript`. Non riguarda le risposte PHP.

## v3.4.4 — Diagnostica API e cache

In `providers.php`, `creators.circuit_breaker.throttle_seconds` (120 secondi
predefiniti) è il fallback per HTTP 429 privo di un Retry-After positivo.
I limiti, la riserva Search, Economy Mode e i TTL non sono stati aumentati.
I contatori nuovi `cache_direct_hit`, `cache_coalesced_hit` e `cache_request_miss`
sono mutuamente esclusivi; `cache_lock_busy` è un sottoinsieme dei miss.
Il rapporto include soltanto le decisioni osservate dal nuovo codice, non le
cache a monte del portale o OAuth. I contatori storici conservano la semantica
precedente. Il giorno del budget è UTC, comune ai marketplace; non è una quota
Amazon. Il report `php tests/api_cache_report.php` è CLI e in sola lettura.
Consultare `docs/OTTIMIZZAZIONE-3.4.4.md` per il perimetro e la procedura.
Il budget illeggibile o malformato blocca i nuovi tentativi: non viene azzerato
automaticamente. Le cache valide restano consultabili. Conservare il file
operativo e verificare il consumo prima di un eventuale ripristino amministrativo.

### Centro amministrativo (v3.4.5 — fondamenta)

`admin.php` censisce moduli, capacità, ruoli previsti e requisiti della piattaforma. Non contiene credenziali né un interruttore di attivazione. `/admin/` rimane chiuso (503); le dipendenze candidate non sono incluse. Non modificare il codice per aggirare la chiusura. Consultare `docs/ADMIN-ARCHITETTURA-3.4.5.md` e le rettifiche per PHP 8.0.30 in `docs/ADMIN-COMPATIBILITA-3.4.6.md`.

## v3.4.7 — Dipendenze amministrative

`admin.php` mantiene PHP 8.0.30 come target. Le dipendenze Tabler e PHP-Auth sono ora distribuite nei percorsi isolati descritti in `docs/ADMIN-INTEGRAZIONE-3.4.7.md`. L'autenticazione non è ancora abilitata; nessun parametro consente di attivare il pannello. Il manifesto applicativo in `app/modules/admin/build/` non va confuso con il lockfile locale delle librerie in `app/modules/admin/dependencies/`.

### Configurazione amministrativa — v3.4.8

`admin.php` definisce il catalogo, i ruoli, le dipendenze e i limiti di sessione. `admin.local.php` è il nuovo file privato ammesso dal locator, esclusivamente nel percorso centrale e senza fallback storico; non è distribuito. Consultare `admin.local.example.php` (inattivo) e `docs/ADMIN-ACCESSO-3.4.8.md`. Le modalità temporanee sono riservate al collaudo isolato HTTPS in root; nessuna attivazione automatica. Non riutilizzare un database operativo per il primo test. La newsletter non viene letta o modificata.

### v3.4.9 — Collaudo Altervista sul dominio canonico

La procedura `docs/ADMIN-ALTERVISTA-3.4.9.md` sostituisce, per questa candidata, quella della 3.4.8 con staging su host separato. `/admin/` resta chiuso; `/df-admin-test/` richiede autenticazione server nativa e configurazione privata temporanea. `admin.local.example.php` è inattivo. Modalità `probe` senza DB/chiave, `setup` e `staging` solo dopo verifica; `off` chiude tutto. L'opt-in `proxy_https_verified` è circoscritto al collaudo e non certifica l'origin. Usare solo schema `install-test.sql` e prefisso `df_admin_test_`; nessun dato della newsletter. `totp_key_hex` è un segreto da 32 byte, non il token di setup. Conservare la stessa chiave con backup privato separato dal DB, mai distribuire configurazioni operative. Vedi anche `docs/PHP-AUTH-PATCH-3.4.9.md` per il delta documentato della libreria.

### Tetto giornaliero locale (.63)
`max_tpd=0` storico senza `daily_cap_disabled=true` conserva il default automatico (500/giorno). Nel pannello usare `auto` per automatico, `0` per disattivare esplicitamente il solo tetto giornaliero, oppure un intero positivo. TPS, contabilità e circuit breaker restano attivi. Con tetto disattivato la riserva percentuale Search e il margine giornaliero non hanno applicazione; il Load Balancer richiede un tetto finito.

### v3.7.5 — Schema database canonico
Le istruzioni di collaudo v3.4.x sono storiche. Non usare install-test.sql o install.sql: sono ritirati. Per un database operativo usare soltanto la migrazione coordinata v3.7.5, con backup e sospensione accessi. Nuova installazione: install-admin.sql, install-newsletter-audit.sql e schema Newsletter esistente. Prefisso Auth df_; non cambiare chiave TOTP, configurazione privata o lock advisory storico. La manutenzione automatica dei record auth è disattivata finché non viene verificata su MySQL reale; opt-in in portal.php database_auto_cleanup dopo collaudo.

### v3.7.6 — Cache database foundation
Manutenzione automatica auth attiva (solo al login TOTP amministratore, lock e limiti invariati). Il repository snapshot MySQL non è collegato ai flussi commerciali. Creare df_cache_snapshots con lo script SQL separato del rilascio, dopo backup e verifica dei nomi; nessun DDL automatico via web. Diagnostica in API e cache → Cache e snapshot → Analizza spazio e candidati. Stati operativi e cache provider rimangono invariati.

## v3.7.7 — Database Snapshot Migration
Importazione esplicita da API e cache → Cache e snapshot → Analizza spazio e candidati. Richiede schema .7.6, amministratore, MFA recente, password e conferma. Copia in MySQL con timestamp e hash originali, massimo 20 chiavi per richiesta, cursore in sessione, transazione e verifica rilettura. Solo snapshot non scaduti; nessun cambio dei lettori pubblici o dei lock; nessuna rimozione dei file sorgente. La manutenzione automatica auth e file resta abilitata. La pulizia degli snapshot SQL scaduti è inclusa nei cicli di importazione e al login TOTP amministratore con manutenzione automatica attiva (massimo 100 per ciclo; non è cron); non considerare MySQL storage operativo finché non è validato il passaggio.
