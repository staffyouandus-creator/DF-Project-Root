# DealFinder Next — decisioni architetturali vincolanti

> **Documento storico (baseline v3.7.10.5, 8 dicembre 2026).** Le affermazioni su filesystem autorevole, mirror SQL e POC descrivono quella fase e non lo stato v3.7.46. Consultare l'[architettura attuale](project/ARCHITETTURA.md) e il [dossier](project/README.md) per le decisioni successive.

## 1. Baseline, staging e perimetro

- Baseline operativa dichiarata installata su AlterVista: **v3.7.10.5**.
- **v3.7.10.6 — 6E.5B2B2F** è un checkpoint di sviluppo **solo staging** e non è una release pronta. Non reinstallare la baseline e non caricare il checkpoint su AlterVista.
- Il repository GitHub oggi denominato `DF-Project-Root` e la preview R14 sono un laboratorio separato. Non rappresentano una modifica al sito live.
- Nessun deploy, modifica al database live o attivazione di writer è autorizzato implicitamente dalla build CI.

## 2. Frontend e compatibilità hosting

- Next.js App Router, React e TypeScript sono la direzione frontend da verificare.
- Il POC R14 usa `output: export`, un `basePath` isolato e una API PHP same-origin con fixture sintetico.
- L'obiettivo hosting da dimostrare è static export + PHP + MySQL su AlterVista; non assumere un processo Node.js persistente.
- GitHub Actions compila in cloud: non è richiesta l'installazione di software sul PC dell'utente.
- La build cloud e il PHP built-in server certificano il POC tecnico, **non** la compatibilità reale con Apache/AlterVista. Restano da verificare rewrite, MIME, fallback 404, URL, API same-origin, PHP runtime e limiti hosting.

## 3. Stato operativo filesystem / MySQL — vincolo fondamentale

**Il filesystem resta l'unica fonte autorevole del runtime operativo. MySQL è una copia/mirror verificata, non ancora il repository autorevole attivo.**

Snapshot di controllo del giorno 8 dicembre 2026:
- 47/47 file snapshot confrontati: corrispondenza completa;
- 2.705/2.705 stati operativi confrontati: corrispondenza completa;
- la parità dimostra che la copia MySQL è allineata al filesystem in quel momento, non che il runtime sia stato trasferito o che il cutover sia avvenuto.

Il repository SQL, incluso `PortalSqlOperationalStateRepository.php`, è stato implementato e verificato in isolamento. Non va descritto come già collegato al runtime né come fonte attiva di verità. Mirror e guard SQL restano opt-in; il filesystem resta autorevole; **nessun cutover è autorizzato**.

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

- R13/R14 è un frontend statico isolato sotto `/__df_next_r13`, con metadati noindex.
- R12 fornisce contratto e API PHP read-only con dati sintetici.
- Nessuna connessione MySQL, Creators API, marketplace reale, cache reale o credenziale è inclusa.
- I prezzi demo non sono acquistabili; i coupon e lo storico prezzi non sono inventati.
- Nessun file del POC viene caricato su AlterVista automaticamente.

## 6. Direzione strategica

L'obiettivo è una piattaforma DealFinder con UX, discovery, catalogo, offerte, coupon, schede prodotto, SEO e strumenti editoriali comparabili al riferimento benchmark UX riservato, preservando il patrimonio DealFinder e rispettando i vincoli AlterVista.

L'architettura deve mantenere separati frontend, contratti API, repository dati, ingestione, cache e processi Admin. La futura promozione di MySQL a fonte autorevole è una decisione distinta e subordinata ai gate del punto 4.
