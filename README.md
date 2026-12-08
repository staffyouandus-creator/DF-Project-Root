# DealFinder Next

Repository privato per la nuova architettura DealFinder basata su Next.js, React e TypeScript.

## Stato
- Baseline PHP dichiarata: v3.7.10.6.
- Next.js App Router con static export per hosting Apache/AlterVista.
- API PHP same-origin; MySQL/InnoDB come destinazione autorevole tramite migrazione graduale.
- Nessuna credenziale, cache reale, dump SQL o dato personale deve essere committato.
- Nessun deploy automatico su AlterVista: solo build e artefatti preview da verificare.

Il repository deve rimanere **Private**. Le credenziali future vanno esclusivamente in GitHub Actions Secrets. La produzione non viene modificata da questo repository.
