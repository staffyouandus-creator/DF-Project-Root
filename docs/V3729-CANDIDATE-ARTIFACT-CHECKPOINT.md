# DealFinder v3.7.29 — artefatto candidato e hash

Produzione confermata: v3.7.28. Candidata: v3.7.29, NON ancora approvata per produzione.

## Provenienza e hash ROOT
- Baseline ROOT v3.7.28: 8.050 file / 538 PHP.
- Baseline root SHA-256 composito: `7781f1b7e6372de3f8db061d2fe7fbda35506d3c0132306f0c935240255aea20`.
- Candidata root SHA-256 composito: `449bcedf8e0986b55aed2b49711b7ea80b521d64b5095ee35e27d262793559fd`.
- PHP lint candidata: 539/539.
- Test hash e fake-PDO: PASS.

## Patch
11 sostituzioni + 2 nuovi file, nessuna cancellazione:
- Nuovi: `app/services/AuthorityReceipts.php`, `app/config/.df-authority-receipts-sql`.
- Sostituzioni: release manifest, Admin Controller, Admin Log Maintenance, Admin Settings Renderer, Admin System, Blog Archive Repository, Creators Token Authority, Discovery Persistence, Hero Campaign Repository, Runtime Import Coordinator, Runtime SQL Access.

SHA-256:
- PATCH ZIP: `81875` byte, SHA-256 da manifest/checksum nell'artefatto.
- ROLLBACK ZIP: `74332` byte.
- KIT CANDIDATO ZIP: `165739` byte.

## Gate ancora aperto
Nessun test MySQL live e nessuna modifica DB sono stati eseguiti. La migrazione SQL manuale deve essere eseguita sotto manutenzione e backup, con risultato finale head initialized=1, sequenza 5, cinque checkpoint, InnoDB e zero trigger. Soltanto dopo si può caricare la patch e validare il pannello Admin. La produzione resta v3.7.28 fino a conferma esplicita del proprietario.
