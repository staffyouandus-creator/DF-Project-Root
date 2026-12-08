# R15 — Application Engine Foundation

**Data:** 8 dicembre 2026  
**Baseline dichiarata:** DealFinder v3.7.10.6  
**Sorgente analizzata:** ROOT `v3.7.10.6.zip` fornita dall'utente.

## 1. Obiettivo
Modernizzare il motore applicativo DealFinder: persistenza, logiche commerciali, API, cache, contatori, budget, recovery, concorrenza, configurazioni, automazioni, sicurezza e monitoraggio. Non si tratta di una riscrittura grafica o di una migrazione del frontend.

## 2. Invarianti assolute
1. Il frontend pubblico esistente resta identico: homepage, pagine, header, menu, Search, Compare, Blog, Hub, categorie, collezioni, prodotto, footer, Admin UI, markup, CSS, JS, immagini, font, testi, URL, SEO, responsive e interazioni.
2. Le funzionalità esterne e i contratti HTTP esistenti restano compatibili.
3. Nessun deploy, upload, modifica del database live, purge, reset, cambio configurazione o cutover in questa fase.
4. Nessuna credenziale, token, cache o stato operativo entra nel repository Git.
5. Zero costi aggiuntivi e nessun software da installare sul PC.
6. Ogni migrazione dati deve essere reversibile e verificabile; il filesystem resta autorevole finché tutti i gate non sono superati.

## 3. Vincoli effettivi di hosting
La ROOT contiene nel `.htaccess` principale `AddHandler av-php84 .php`: il pacchetto è configurato per PHP 8.4. Il file `app/config/admin.php` e i Composer metadata legacy dichiarano invece target/platform PHP 8.0.30, mentre il codice usa proprietà `readonly` (PHP 8.1+). Questo è un disallineamento documentale da correggere e testare, non una ragione per abbassare il runtime.

AlterVista dichiara PHP come linguaggio server-side supportato; Node.js non è disponibile come runtime server-side sul piano hosting considerato. La documentazione AlterVista indica MySQL 8.0 e non consente connessioni esterne al database. Di conseguenza:
- il backend in produzione deve essere eseguibile localmente in PHP;
- Next.js non può essere trattato come processo server-side persistente su AlterVista;
- un eventuale Node esterno non può collegarsi direttamente al MySQL AlterVista e richiederebbe API PHP same-origin, rete e costi/complessità aggiuntivi;
- per il progetto attuale non introduciamo un servizio Node esterno.

Next.js/React/TypeScript rimangono nel laboratorio di sviluppo, per build e validazione degli strumenti interni, contratti API e modelli tipizzati. Non sostituiscono il runtime PHP né il frontend pubblico.

## 4. Architettura target
### Presentazione — congelata
Template e asset esistenti continuano a renderizzare la UI. Le route e le API esistenti restano l'adapter pubblico.

### Application Engine — PHP 8.4
Moduli separati per catalogo e identità prodotto; offerte, coupon e snapshot; provider e marketplace; budget API, quote, fairness e scheduling; cache e TTL; stati operativi, retry, cooldown e circuit breaker; recovery; configurazioni non segrete; newsletter e contenuti editoriali; sicurezza, MFA, audit e autorizzazioni; job e manutenzione.

### Persistenza — MySQL 8.0 / InnoDB
Repository dedicati, transazioni, aggiornamenti atomici e lock. Le credenziali rimangono in configurazione privata protetta. Gli asset statici, le build e i sorgenti restano nel filesystem.

### Compatibilità
Non si sostituiscono in blocco i servizi esistenti. Si introducono interfacce/repository dietro gli adapter correnti, si migra un dominio alla volta e si mantengono fallback/rollback finché il collaudo non è completo.

## 5. Stato attuale accertato
- `snapshot_storage` configurato nel file locale `portal-offers.local.php`: `mirror`.
- `operational_state_storage`: `mirror`.
- `market_lock_mode`: `guard`.
- `portal.php` contiene `snapshot_storage = file` come default; la configurazione locale privata sovrascrive i valori.
- `DF_PortalSnapshotStorage` supporta `file`, `mirror`, `mysql`.
- `DF_PortalRuntimeState` è esplicitamente shadow-only: il file resta fonte decisionale e MySQL riceve una copia.
- `DF_PortalMarketLockGuard` usa `GET_LOCK`/`RELEASE_LOCK` come guardia accanto al lock fisico.
- `DF_PortalWriterBarrier` è cooperativa: copre solo i writer che vi aderiscono e non certifica cron/processi esterni non cooperativi.
- I validatori per `df_cache_snapshots` e `df_cache_operational_state` sono read-only; nel pacchetto non è presente il DDL canonico di queste due tabelle.

Il controllo storico 8 dicembre riportava 47/47 snapshot e 2.705/2.705 stati allineati tra filesystem e MySQL. Questo certifica il mirror al momento del controllo, non l'autorità SQL.

## 6. Direzione di migrazione
1. Formalizzare schema e migrazioni versionate.
2. Completare l'inventario dei writer, inclusi Search, Compare, Admin, cron e manutenzione.
3. Introdurre repository SQL per budget, rate limit, circuit breaker, browse-node/capability state e altri stati persistenti.
4. Separare configurazioni non segrete dai segreti.
5. Eseguire mirror e riconciliazione in staging.
6. Provare concorrenza, transazioni, lock, timeout, failure e rollback.
7. Solo dopo l'approvazione esplicita, pianificare un cutover coordinato.

Nessun punto autorizza a eseguire operazioni sul database live.
