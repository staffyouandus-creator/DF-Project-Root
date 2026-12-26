# Import R13 / R12

## Sorgente

Il pacchetto sorgente Windows allegato al progetto è stato estratto e verificato in questa sessione: manifest originale **49/49 file** corrispondenti. La suite locale R12 e il controllo statico R13 sono stati eseguiti prima dell'import. Il repository conserva il sottoinsieme runtime necessario alla build, non sostituisce il kit sorgente completo.

## Contenuto del sottoinsieme

- `DEV-ONLY/NEXT-R13/app`: layout, home, catalogo, pagina not-found e CSS.
- `DEV-ONLY/NEXT-R13/components/Catalog.tsx`: UI interattiva del catalogo, filtri, paginazione e gestione freschezza.
- `DEV-ONLY/NEXT-R13/next.config.mjs`: static export, trailing slash e base path isolato.
- `DEV-ONLY/NEXT-R13/scripts/prepare-preview.mjs`: prepara la preview locale e colloca l'API PHP in same-origin.
- `DEV-ONLY/POC-CATALOG-R12`: contratto TypeScript, schema JSON, API PHP, repository e service di fixture.
- `ROOT/app/modules/search-engine/services/ProductIdentityMatcher.php`: riferimento legacy isolato, non attivato.

## Limiti espliciti

- Fixture esclusivamente sintetiche.
- Nessun dato MySQL, cache reale, token o credenziale.
- Nessuna integrazione Creators API o marketplace.
- Nessun deploy o modifica al sito AlterVista.
- La build Next autentica deve essere certificata dalla pipeline cloud; la verifica statica locale non equivale a tale certificazione.

## Collaudo registrato — 8 dicembre 2026

### Suite locale R12
- PHP syntax: tutti i file controllati senza errori.
- PHP catalogo/identità: 46 asserzioni superate.
- Contratto TypeScript: 15 test superati.
- HTTP/SSR read-only: 10 test superati.
- Hardening e matrice PHP/TypeScript: 29 test superati.
- Controlli aggiuntivi su prezzi, valuta e identità: tutti superati.
- Esito del runner: `R12 POC checks completed`.

### Build cloud autentica
Esecuzione [GitHub Actions #14](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48045408970):
- ricostruzione archivio e SHA-256: superate;
- installazione dipendenze e `npm audit`: superati, zero vulnerabilità;
- Next.js 16.5.1 static export: superato;
- TypeScript strict: superato;
- preparazione preview PHP: superata;
- PHP lint: superato;
- smoke HTTP di home, catalogo, CSS, API, input non valido e POST: superato;
- artefatto `dealfinder-next-r13-preview` caricato (215.952 byte);
- lockfile risolto conservato in `ci/next-package-lock.json`.

La configurazione CI in `ci/next.config.mjs` imposta `turbopack.root` sul genitore del progetto per includere il contratto R12 adiacente. Il sorgente originale R13 resta immutato nell'archivio; package e configurazione sono overlay CI tracciati separatamente.

### Non ancora certificato
- test visuali browser completi e confronto responsive;
- test su AlterVista reale (Apache, rewrite, MIME, fallback 404, API same-origin);
- connessione MySQL reale e migrazione dati;
- pubblicazione o deploy.

La preview non è una release e non è stata caricata sul sito live.

## Collaudo browser — 8 dicembre 2026

Esecuzione [GitHub Actions #23](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48046563821), con Chromium headless e server PHP locale:

- **2 test browser superati**.
- Navigazione home → catalogo e verifica del meta robots noindex.
- Caricamento reale della fixture PHP tramite API same-origin.
- Filtri marketplace e categoria, ordinamento prezzo e paginazione.
- Marketplace DE con snapshot stale: nessuna card/prezzo mostrato.
- Nessun errore JavaScript in pagina durante il flusso principale.
- Layout controllato a 375, 768 e 1280 px in tema chiaro e scuro, senza overflow orizzontale.
- Lingua documento `it` e singolo H1 verificati.

### Artefatti

- [Report browser, screenshot e tracce Playwright](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48046563821/artifacts/16159204912)
- [Preview statica + PHP](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48046563821/artifacts/16161540826)

Gli artefatti sono temporanei (7 giorni). Le schermate mostrano un prototipo tecnico pulito e responsive, non ancora la UI/UX editoriale definitiva da allineare a benchmark UX riservato.

## Gate ancora aperti

- confronto visuale dettagliato con benchmark UX riservato e definizione del design system definitivo;
- test browser su Safari/Firefox e dispositivi reali;
- test su AlterVista reale (Apache, rewrite, MIME, fallback 404, API same-origin);
- collegamento al database MySQL e migrazione controllata dei dati;
- pubblicazione o deploy.

## Evoluzione R14

Il prototipo R14 sovrappone un nuovo design system e pagine di discovery al runtime R13, senza alterare l'archivio sorgente immutabile. Il dettaglio di pagine, limiti dei dati, screenshot e prossimi gate è in [docs/R14-UI.md](R14-UI.md).

La build R14 e i 3 test Chromium sono passati nell'esecuzione [GitHub Actions #69](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/48050413476). La preview resta isolata, noindex e non pubblicata su AlterVista.

## Stato SQL legacy — controllo 8 dicembre 2026

Il documento di controllo API & Cache del giorno 8 dicembre 2026 registra:
- 47/47 file snapshot confrontati e corrispondenti;
- 2.705/2.705 stati operativi confrontati e corrispondenti;
- filesystem ancora autorevole;
- MySQL come mirror/copia verificata, non come repository runtime attivo;
- SQL mirror e guard opt-in; nessun cutover autorizzato.

Il repository SQL (incluso `PortalSqlOperationalStateRepository.php`) è stato implementato/verificato in isolamento, ma non è collegato come fonte attiva del runtime. La prova della barriera sulle richieste web strumentate non sostituisce l'inventario e il coordinamento dei writer Admin, scheduler, job legacy ed eventuali processi esterni.

**Vincolo:** non attivare DML runtime, non spostare l'autorità su MySQL e non eseguire cutover senza inventario completo dei writer, prove isolate di transazioni/concorrenza/rollback e approvazione esplicita dell'utente. Il sito AlterVista e il database live restano invariati.
