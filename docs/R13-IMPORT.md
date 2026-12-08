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
Esecuzione [GitHub Actions #14](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/48045408970):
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
