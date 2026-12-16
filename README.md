# DealFinder Next — Tesi di Laurea DF

**Baseline produzione: v3.7.41, confermata dall'utente il 16 dicembre 2026.**

Repository pubblico di sviluppo e checkpoint; non è una ROOT installabile né contiene tutti i sorgenti operativi. AlterVista ospita PHP/MySQL e asset statici; Next.js/React/TypeScript sono compilati offline. MySQL resta autorevole. Nessun deploy automatico.

## Stato corrente
- Macrofasi 1–4 concluse nell'architettura ibrida concordata.
- 632 modelli Next.js (170 superfici pubbliche + 462 catalogo).
- [Checkpoint v3.7.41](checkpoints/v3.7.41/README.md): QA, limiti, checksum e rollback.
- Nuova roadmap approvata: 34 integrazioni, macrofase 5 evoluzione tecnologica e AI-Native da avviare. Restyling DealSeek nella macrofase 6.
- [Repository QA](https://github.com/staffyouandus-creator/dealfinder-qa): collaudi e toolchain offline.
- Sorgenti operativi, modelli reali e patch integrali: archivi di rilascio/continuità dell'utente, non pubblicati qui.

## Organizzazione
- `app/replatform/`: renderer generico.
- `checkpoints/`: cronologia delle release e integrità.
- `replatform/`: implementazioni storiche, strumenti e prove.
- `source/`, `ci/`, `docs/`: laboratorio storico R12–R14; non rappresentano la produzione attuale.

## Invarianti
Preservare URL, SEO, API, MySQL, Admin/MFA/CSRF, quote e rollback. Nessuna ROOT privata, credenziale o dato reale nel repository pubblico. Nessuna modifica alla produzione da CI. Natale è una collezione in In evidenza, non una macroarea autonoma.

## Roadmap
1. Sviluppo v3.7.31 — concluso.
2. Collaudo e installazione — concluso.
3. Consolidamento backend — concluso.
4. Replatform Next.js — concluso; limite browser locale documentato nel checkpoint.
5. Evoluzione tecnologica e AI-Native — approvata, da avviare dalla v3.7.42.
6. Frontend definitivo ispirato a DealSeek — programmato.
7. Collaudo finale e conclusione del progetto.

[Roadmap ufficiale congelata, requisiti, costi e gate di licenza](docs/ROADMAP-APPROVATA-2026-12-16.md).

La storia Git conserva i README precedenti. Non usare il laboratorio R14 come release corrente.
