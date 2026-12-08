# R15 — Fondazione architetturale DealFinder Next

**Data:** 8 dicembre 2026  
**Baseline operativa:** DealFinder v3.7.10.6  
**Direzione vincolante:** Next.js come framework centrale del nuovo frontend.

## 1. Obiettivo

Realizzare la nuova generazione DealFinder con un'architettura moderna comparabile, per qualità tecnologica e funzionale, al riferimento DealSeek, preservando integralmente l'identità visiva, il layout e i comportamenti del DealFinder attuale.

Non è un redesign. Il frontend v3.7.10.6 è il riferimento vincolante da riprodurre. Il prototipo R14 con UI dimostrativa e dati sintetici non è un modello da portare in produzione.

## 2. Invarianti assolute

1. Homepage, pagine, header, menu, Search, Compare, Blog, Hub, categorie, collezioni, offerte, schede prodotto e Admin devono mantenere la stessa identità visiva, struttura, contenuti, URL e comportamenti, salvo miglioramenti espressamente approvati.
2. Nessun cambio grafico è autorizzato solo perché si adotta Next.js.
3. Il sito PHP attuale resta online e invariato durante lo sviluppo.
4. Nessun deploy, upload, modifica del database live, purge, reset o cutover senza autorizzazione esplicita.
5. MySQL resta il database esistente; non introdurre un secondo database o servizi a pagamento.
6. I segreti restano nella configurazione privata server-side e non entrano mai in Next.js, Git, bundle browser o risposte API.
7. Le migrazioni sono incrementali, verificabili e reversibili.

## 3. Architettura obiettivo

### Frontend — Next.js

- Next.js App Router come framework centrale.
- React per i componenti condivisi.
- TypeScript per modelli, validazione e contratti.
- CSS, font, immagini, testi e asset attuali riutilizzati o migrati senza alterazioni visive.
- Static export prodotto con una build autentica e versionata.
- Fetch dei dati dinamici tramite API PHP same-origin.

### Backend — PHP

- PHP 8.4 sul server AlterVista.
- API HTTP modulari e tipizzate, documentate con OpenAPI.
- Riutilizzo dei servizi commerciali, di autenticazione, newsletter, sicurezza e cache esistenti.
- Nessuna duplicazione del backend e nessuna logica commerciale riscritta in JavaScript.
- Le route PHP esistenti restano attive come riferimento e fallback fino al superamento dei gate.

### Persistenza — MySQL/InnoDB

- Il database my_dealfinder è la fonte autorevole futura per gli stati e i dati persistenti migrabili.
- Le 13 tabelle esistenti sono la base reale da preservare.
- I repository SQL già presenti vengono completati, non duplicati.
- Nuove tabelle per prodotti, offerte, storico prezzi e coupon saranno progettate solo dopo la definizione del modello dati reale.
- Segreti, chiavi, token e configurazioni di bootstrap restano fuori dal database applicativo e fuori dal frontend.

### Hosting e build

AlterVista non offre un runtime Node.js persistente per questa architettura. Il percorso previsto è:
1. compilare Next.js in un ambiente CI gratuito con versioni fissate;
2. produrre l'output statico;
3. servire i file compilati tramite Apache/AlterVista;
4. mantenere PHP per le API e i servizi dinamici sullo stesso dominio.

Non si installerà software sul PC dell'utente se la build e i collaudi possono essere eseguiti nella CI. Nessun servizio Node esterno o database remoto viene introdotto.

## 4. SEO e migrazione graduale

Lo static export non sostituisce automaticamente il rendering PHP dinamico. Ogni route deve superare verifiche specifiche per:
- HTML iniziale e contenuti indicizzabili;
- title, description, canonical, hreflang e JSON-LD;
- pagine prodotto e dati commerciali;
- status HTTP, redirect e 404;
- sitemap e robots;
- performance, responsive e accessibilità.

Le pagine che non superano la parità SEO restano temporaneamente servite dal PHP esistente. Non si cambia il routing pubblico per anticipare la migrazione.

## 5. Stato delle fondamenta già disponibili

- ROOT v3.7.10.6 verificata e mantenuta come baseline.
- Manifest SHA-256 frontend di 941 asset/template/renderers.
- Inventario completo del database live: 13 tabelle, 84 colonne, 34 definizioni di indice, 43 righe di statistiche indice e una foreign key.
- Mappa dei sorgenti PHP sulle 13 tabelle in docs/R15-LIVE-SOURCE-TO-MYSQL-MAP.md.
- SchemaInspector read-only e migrazioni di sviluppo per le tabelle cache.
- Nessuna migrazione installata sul database live.
- Next.js autentico deve ancora superare il gate di build/export per il frontend che riproduce la UI attuale. La CI engine già esistente non equivale a una build Next.js.

## 6. Primo obiettivo concreto: un vertical slice

Un solo percorso completo, non un altro prototipo scollegato:

1. Build Next.js reale con App Router e static export.
2. Endpoint PHP GET di sola lettura per le offerte homepage, basato sui reader e validatori snapshot esistenti.
3. L'endpoint non esegue refresh Creators, non modifica budget/retry/stati e non scrive nel database.
4. Homepage Next.js con gli stessi asset, CSS, testi, layout e comportamenti della baseline v3.7.10.6.
5. Verifica sui sette marketplace abilitati, confronto visivo, API, SEO, responsive e fallback.
6. Solo dopo l'accettazione si estende a catalogo, categorie e collezioni.

Il primo vertical slice deve dimostrare la catena Next.js → API PHP → servizi DealFinder/cache reali, senza cambiare la homepage pubblica in produzione.

## 7. Roadmap sintetica

1. **R15 — Fondazione e mappatura:** completare i contratti dati e i confini di sicurezza. La mappa PHP/MySQL è completata.
2. **Next.js build gate:** build ufficiale, App Router, static export e compatibilità Apache.
3. **Primo vertical slice:** homepage e offerte reali, API read-only, parità visiva.
4. **Migrazione frontend progressiva:** catalogo, categorie, collezioni, Search, Compare, Blog, Hub e Admin.
5. **Centralizzazione MySQL:** repository, stati operativi, contatori, snapshot, retry, budget, recovery e lock, con test di concorrenza.
6. **Collaudo globale:** SEO, sicurezza, performance, responsive, marketplace, rollback e compatibilità hosting.
7. **Rilascio DealFinder Next:** build cumulativa verificata e installazione solo dopo approvazione.

## 8. Regole di avanzamento

- Non aprire tranche autonome di refactoring legacy senza un blocco concreto.
- Non produrre mockup o dati sintetici come sostituti dell'integrazione reale.
- Non ripetere audit già conclusi se non cambia la sorgente o emerge una discrepanza.
- Ogni incremento deve avere un risultato installabile o un test riproducibile, una lista di gate superati e un rollback.
- Se un gate è bloccato, lavorare sul blocco specifico; non moltiplicare attività laterali.
