# DealFinder Next — laboratorio R15 Visual Parity

Repository privato per la nuova architettura DealFinder. La produzione AlterVista resta separata e invariata.

## Direttiva frontend vincolante

Il frontend DealFinder esistente deve rimanere **visivamente e strutturalmente identico**: nessun redesign, restyling, cambio di layout, font, colori, spaziature, card, HERO, footer, responsive o interazioni. Next.js/React/TypeScript sono il nuovo framework, non una ragione per cambiare l'interfaccia.

Riferimenti:
- [Direttiva di preservazione frontend](docs/FRONTEND-PRESERVATION.md)
- [Piano R15 di parità visuale](docs/R15-VISUAL-PARITY-PLAN.md)
- [Mappa route e sorgenti visuali](docs/R15-ROUTE-MAP.md)
- [Manifest dei sorgenti visuali](docs/BASELINE-UI-MANIFEST.json)

## Stato del laboratorio

- R13/R12/R14 resta un prototipo isolato, con dati sintetici e API PHP read-only.
- **Il frontend grafico R14 è archiviato e non approvato** come nuova interfaccia DealFinder.
- Il branch work/r15-visual-parity avvia l'integrazione partendo dai template, CSS, JS e asset originali.
- Le route PHP originali restano il riferimento e il fallback finché la parità Next.js non è dimostrata.
- La build cloud usa Node.js/Next.js; non è richiesta installazione software sul PC dell'utente.
- AlterVista resta il target obbligatorio: static export + PHP API + MySQL da validare; nessun Node runtime persistente presunto.

## Documentazione storica

- [Benchmark DealSeek](docs/DEALSEEK-BENCHMARK.md)
- [R13/R12 import e collaudi](docs/R13-IMPORT.md)
- [R14 — prototipo grafico storico](docs/R14-UI.md)
- [R14 — checkpoint storico](docs/R14-CHECKPOINT.md)
- [Decisioni architetturali](docs/ARCHITECTURE-DECISIONS.md)

## Invarianti

- Nessun deploy automatico o modifica su AlterVista.
- Nessuna modifica al database live, cache, lock, configurazioni o file privati.
- Nessun segreto o dato reale nel repository.
- Nessun cutover SQL implicito: filesystem ancora autorevole, MySQL mirror secondo il checkpoint documentato.
- Una route Next.js viene promossa solo dopo parità di DOM, CSS/computed styles, screenshot, interazioni, SEO e URL; in caso contrario resta attiva la route PHP originale.
