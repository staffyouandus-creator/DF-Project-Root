# DealFinder — checkpoint di continuità DFDevelop31

**Data:** 12 dicembre 2026  
**Produzione:** v3.7.12, confermata funzionante dall'utente.  
**Candidata:** v3.7.13, KIT-RILASCIO generato, QA CI superata, non installata.  
**Repository:** staffyouandus-creator/dealfinder-next  
**Branch:** work/v3.7.13  
**HEAD verificato:** bdc4f81d54a62044d358b852e4f5c11f9caeee2d

## Candidata v3.7.13

- ROOT baseline: 1.519 file / 513 PHP.
- ROOT candidata: 1.521 file / 515 PHP.
- Delta: due sostituzioni, due aggiunte, nessuna eliminazione.
- Nessun DDL, migrazione, cambio di autorità o file SQL da eseguire.
- Endpoint Product Detail read-only sullo snapshot MySQL primario; nessun refresh provider.
- KIT-RILASCIO Windows/AlterVista generato dal workflow 49009224818.
- QA full ROOT e integrazione superate nei workflow 49009224818 e 49009224838.
- Nessun test o deploy live AlterVista eseguito dalla CI.

## QA verificata

- PHP 8.0 lint: 515/515.
- Autorità runtime MySQL: 83 asserzioni su database usa-e-getta.
- Admin login/MFA/TOTP/manutenzione read-only: 21 controlli.
- HTTP e sitemap: 749/749.
- Browser desktop/mobile: 18/18, senza regressioni DOM/visual oltre le tolleranze definite.
- Product Detail: 24 contratto, 6 client API, 18 browser API, 40 HTTP PHP loopback.
- Next.js/TypeScript: build e contratti superati.
- Artefatti CI: `v3713-root-qa` e `DealFinder-v3.7.13-KIT-RILASCIO`, run 49009224818.

I test sono isolati/sintetici, non equivalgono a collaudo live AlterVista. La produzione rimane v3.7.12.

## Inventario statico delle persistenze

La scansione della ROOT esatta candidata è stata completata e inclusa nella QA:

- 1.521 file ROOT; 387 sorgenti PHP first-party analizzati.
- 75 sorgenti con indicatori di scrittura.
- Indicatori: 129 mutazioni file, 55 aperture file, 83 lock, 122 transazioni SQL, 141 mutazioni SQL.
- Domini rilevati: Newsletter, Browse Nodes, Marketplace Capabilities, Public Comparator Sources, Editorial Overrides/Publications, Diagnostics, Runtime Protection, Writer Fence e le due famiglie di stato/snapshot SQL esistenti.
- La scansione non legge configurazioni private, token, cache, lock o payload runtime; riporta solo percorsi e numeri di riga.
- Il report è triage statico: **non certifica** copertura dei writer, schema live o autorità MySQL.

## Incremento in corso

È stato aggiunto il workflow `.github/workflows/secret-history-audit.yml`:
- checkout con cronologia completa;
- Gitleaks CLI open-source 8.30.1, versione e toolchain Go fissate;
- scansione di tutti i ref e della cronologia raggiungibile;
- redazione 100%;
- artefatto limitato a metadati, senza valori segreti;
- test automatico che impedisce la fuoriuscita di valori dal report.

Il primo run 49014221669 ha rilevato 24 falsi positivi: digest SHA-256 nel manifest di integrità delle dipendenze, duplicati nell'archivio e nella copia estratta. Sono stati aggiunti 24 fingerprint esatti e un test che verifica le due copie e i digest. Secondo run in attesa. Nessuna riscrittura della cronologia, revoca credenziali o modifica di produzione viene eseguita automaticamente.

## Roadmap dopo il triage

1. Valutare l'esito Gitleaks e, se necessario, indicare le credenziali da ruotare senza esporre i valori.
2. Applicare la classificazione `docs/PERSISTENCE-AUTHORITY-CLASSIFICATION.md` e verificare i writer residui senza riaprire le autorità MySQL già attive.
3. Chiudere il Creators Credentials Vault, distinto dall'autorità SQL dei token OAuth.
4. Verificare eventuali gap CMS/Newsletter riutilizzando tabelle e autorità già esistenti.
5. Continuare la replatform Next.js App Router/React/TypeScript per blocchi riutilizzabili, output statico CI, API PHP same-origin e fallback.
6. Promuovere nuove pagine pubbliche solo dopo parità globale e approvazione esplicita.

## Regole

Non ripetere migrazioni o cutover già confermati; non usare rollback pre-DDL; non toccare AlterVista o pagine pubbliche senza autorizzazione; non installare software sul PC salvo necessità; non creare staging; non usare numerazioni RC/R17 come versioni pubbliche; non consegnare patch intermedie da installare; preservare tutte le pagine pubbliche e gli URL; avviso saturazione contesto all'80%, alert all'85%.
