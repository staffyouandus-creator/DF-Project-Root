# DealFinder Next — decisioni architetturali vincolanti

## 0. Direttiva frontend vincolante — 8 dicembre 2026

L'utente ha chiarito che **tutto il frontend attuale deve rimanere identico**, incluse homepage, pagine, header, menu, HERO, card, footer, colori, tipografia, spaziature, immagini, animazioni, responsive e interazioni. Nessun redesign è autorizzato.

Questa disposizione prevale sulle schermate e sul design autonomo introdotto nel prototipo R14. R14 resta un esperimento tecnico archiviato; il suo frontend non è una baseline grafica approvata. Il lavoro R15 deve partire dai sorgenti originali PHP/CSS/JS/asset, riutilizzarli e portare le route a Next.js solo dopo test di parità visuale e funzionale.

Riferimenti obbligatori:
- FRONTEND-PRESERVATION.md
- R15-VISUAL-PARITY-PLAN.md
- BASELINE-UI-MANIFEST.json

La schermata PDF fornita dall'utente mostra nel footer Portale v3.7.10.6; la baseline operativa dichiarata resta v3.7.10.5 finché l'utente non la aggiorna esplicitamente.

## 1. Baseline, staging e perimetro

- Baseline operativa dichiarata installata su AlterVista: **v3.7.10.5**.
- **v3.7.10.6 — Recovery R5** è un checkpoint di sviluppo **solo staging** e non è una release pronta. Non reinstallare la baseline e non caricare il checkpoint su AlterVista.
- Il repository GitHub dealfinder-next e la preview R14 sono un laboratorio separato. Non rappresentano una modifica al sito live.
- Nessun deploy, modifica al database live o attivazione di writer è autorizzato implicitamente dalla build CI.

## 2. Frontend e compatibilità hosting

- Next.js App Router, React e TypeScript sono la direzione frontend da verificare.
- Il POC R14 usa output: export, un basePath isolato e una API PHP same-origin con fixture sintetico.
- L'obiettivo hosting da dimostrare è static export + PHP + MySQL su AlterVista; non assumere un processo Node.js persistente.
- GitHub Actions compila in cloud: non è richiesta l'installazione di software sul PC dell'utente.
- La build cloud e il PHP built-in server certificano il POC tecnico, **non** la compatibilità reale con Apache/AlterVista. Restano da verificare rewrite, MIME, fallback 404, URL, API same-origin, PHP runtime e limiti hosting.
- La parità visuale è un gate bloccante: se non dimostrata, la route PHP originale resta attiva.
- Il POC deve confrontare Next.js static export + PHP API con PHP SSR + React/TypeScript compilato come asset statici. Se lo static export compromette HTML SEO/dinamico, si mantiene PHP SSR senza cambiare la UI né l'hosting.

## 3. Stato operativo filesystem / MySQL — vincolo fondamentale

**Il filesystem resta l'unica fonte autorevole del runtime operativo. MySQL è una copia/mirror verificata, non ancora il repository autorevole attivo.**

Snapshot di controllo del giorno 8 dicembre 2026:
- 47/47 file snapshot confrontati: corrispondenza completa;
- 2.705/2.705 stati operativi confrontati: corrispondenza completa;
- la parità dimostra che la copia MySQL è allineata al filesystem in quel momento, non che il runtime sia stato trasferito o che il cutover sia avvenuto.

Il repository SQL, incluso PortalSqlOperationalStateRepository.php, è stato implementato e verificato in isolamento. Non va descritto come già collegato al runtime né come fonte attiva di verità. Mirror e guard SQL restano opt-in; il filesystem resta autorevole; **nessun cutover è autorizzato**.

Il collaudo di barriera/lock eseguito su richieste strumentate non dimostra da solo che tutti i writer siano coordinati. Devono essere inventariati e trattati separatamente anche writer Admin, job pianificati, processi legacy, scheduler e processi esterni.

## 4. Gate obbligatori prima di qualsiasi cutover SQL

1. Inventario completo di ogni percorso di scrittura, upsert, purge, import, manutenzione e recovery, con chiamanti e frequenza.
2. Prova di ammissione/blocco per tutti i writer, non solo per le richieste web strumentate.
3. Prove MySQL reali e isolate su transazioni, lock, concorrenza, revoca, retry, idempotenza e rollback.
4. Riconciliazione verificabile di snapshot, stati operativi, marker consumati, cache e log; nessuna discrepanza non spiegata.
5. Piano di rollback testato e barriera di scrittura coordinata.
6. Approvazione esplicita dell'utente prima di qualunque cutover o modifica al runtime live.

Fino al completamento e all'approvazione di tutti i gate, non attivare DML runtime su MySQL e non cambiare la fonte autorevole.

## 5. Perimetro del POC R13/R12/R14

- R13/R14 è un frontend statico isolato sotto /__df_next_r13, con metadati noindex.
- R12 fornisce contratto e API PHP read-only con dati sintetici.
- Nessuna connessione MySQL, Creators API, marketplace reale, cache reale o credenziale è inclusa.
- I prezzi demo non sono acquistabili; i coupon e lo storico prezzi non sono inventati.
- Nessun file del POC viene caricato su AlterVista automaticamente.
- Il design R14 è storico e non approvato come interfaccia DealFinder.

## 6. Direzione strategica

L'obiettivo è una piattaforma DealFinder con UX, discovery, catalogo, offerte, coupon, schede prodotto, SEO e strumenti editoriali comparabili al riferimento DealSeek, preservando il patrimonio DealFinder e rispettando i vincoli AlterVista.

L'architettura deve mantenere separati frontend, contratti API, repository dati, ingestione, cache e processi Admin. La futura promozione di MySQL a fonte autorevole è una decisione distinta e subordinata ai gate del punto 4.
