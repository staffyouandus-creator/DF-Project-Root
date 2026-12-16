# DealFinder Next — sviluppo applicativo

**Stato corrente (16 dicembre 2026): v3.7.33 in produzione, confermata funzionante dall'utente.** Backend PHP/MySQL consolidato; replatform Next.js a parità grafica in corso. Repository pubblico: solo sorgenti autorizzati/sanificati, fixture sintetiche e backup cifrati; nessuna ROOT privata o chiave.

- [Checkpoint operativo v3.7.33, hash, release e roadmap](https://github.com/staffyouandus-creator/dealfinder-next/blob/work/v3.7.33-next/checkpoints/v3.7.33/README.md)
- [Ramo di sviluppo corrente](https://github.com/staffyouandus-creator/dealfinder-next/tree/work/v3.7.33-next)
- [Repository QA](https://github.com/staffyouandus-creator/dealfinder-qa)
- Prossimo obiettivo: v3.7.34, percorso Next.js effettivo con grafica, SEO e URL invariati, senza riaprire il backend.

Il prototipo R14 non è installato. Le note originali qui sotto sono **storiche** (8 dicembre 2026), non descrivono più lo stato operativo né l'autorità MySQL corrente. Nessun deploy automatico.

---

# DealFinder Next — laboratorio R14

Repository privato per la nuova architettura DealFinder. La baseline PHP installata su AlterVista resta separata e invariata.

## Stato

- Sorgenti Next.js App Router R13/R14 e contratto catalogo PHP/TypeScript R12 importati come snapshot di laboratorio.
- Build cloud con Node.js 22, Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js usa `output: export` e il base path isolato `/__df_next_r13`.
- API PHP e fixture R12 restano separate dal frontend.
- I dati del POC sono sintetici: nessuna offerta reale, credenziale, cache o connessione MySQL.
- Stato DealFinder legacy: v3.7.10.5 è la baseline operativa dichiarata; v3.7.10.6 6E.5B2B2F resta solo staging.
- Il filesystem resta autorevole per gli stati runtime; MySQL è una copia/mirror verificata, non è stato effettuato alcun cutover.
- GitHub Actions esegue audit dipendenze, build, typecheck e smoke test PHP/HTTP, poi conserva un artefatto preview.

## Documentazione di progetto

- [Benchmark pubblico DealSeek e implicazioni architetturali](docs/DEALSEEK-BENCHMARK.md)
- [R14 — prototipo UI e collaudo browser](docs/R14-UI.md)
- [R14 — checkpoint completo, SHA-256 e artefatti](docs/R14-CHECKPOINT.md)
- [Decisioni architetturali](docs/ARCHITECTURE-DECISIONS.md)
- [Import e verifiche R13/R12](docs/R13-IMPORT.md)

## Come funziona il build

Il runtime sorgente R13/R12 è conservato in `source/` come archivio compresso segmentato. La pipeline ne ricostruisce i byte, verifica SHA-256, estrae in `.ci/source/` e compila il progetto originale in `DEV-ONLY/NEXT-R13`. Il manifest e la documentazione della sorgente originale sono nel kit allegato al progetto.

Il toolchain CI è definito in `ci/next-package.json`; il lockfile risolto viene conservato in `ci/next-package-lock.json`.

## Invarianti

- Nessun deploy automatico su AlterVista.
- Nessuna modifica alla produzione o al database live.
- Nessun segreto o dato reale nel repository.
- L'artefatto è una preview isolata, non una release installabile.
- Non presumere che AlterVista supporti un runtime Node.js persistente: la compatibilità va dimostrata con static export + PHP + MySQL.
- Nessuna migrazione di autorità verso MySQL finché tutti i writer non sono inventariati, i gate SQL non sono superati e l'utente non ha autorizzato esplicitamente il cutover.
