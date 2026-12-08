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
