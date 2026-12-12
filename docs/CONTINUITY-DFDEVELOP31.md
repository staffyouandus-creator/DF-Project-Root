# DealFinder — checkpoint di continuità DFDevelop31

**Data:** 12 dicembre 2026  
**Produzione:** v3.7.12, confermata funzionante dall'utente.  
**Candidata:** v3.7.13, KIT-RILASCIO generato, QA CI superata, non installata.  
**Repository:** staffyouandus-creator/dealfinder-next  
**Branch:** work/v3.7.13  
**HEAD precedente:** d764830608a08f8431fb7c2f2019a5b587fa23ef; **ultimo commit di sviluppo:** b7be044176b66f832a94502e478b234cb50c59cb

## Candidata v3.7.13

- ROOT baseline: 1.519 file / 513 PHP.
- ROOT candidata dopo l'overlay Vault: 1.522 file / 516 PHP.
- Delta cumulativo previsto: sei sostituzioni, tre aggiunte, nessuna eliminazione.
- Nessun DDL, migrazione, cambio di autorità o file SQL da eseguire.
- Endpoint Product Detail read-only sullo snapshot MySQL primario; nessun refresh provider.
- KIT-RILASCIO Windows/AlterVista generato dal workflow 49009224818.
- QA full ROOT e integrazione superate nei workflow 49009224818 e 49009224838.
- Nessun test o deploy live AlterVista eseguito dalla CI.

## Incremento chiave dedicata Creators Vault

Il commit d764830608a08f8431fb7c2f2019a5b587fa23ef aggiunge il provider privato/env, la verifica read-only dello schema e il fail-closed runtime. Il test dedicato usa MySQL usa-e-getta, credenziali sintetiche e rimuove in finally le sei tabelle create. Il vault non viene attivato in produzione e non viene eseguito DDL sulla ROOT patch.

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

Il primo run 49014221669 ha rilevato 24 falsi positivi: digest SHA-256 nel manifest di integrità delle dipendenze, duplicati nell'archivio e nella copia estratta. Sono stati aggiunti 24 fingerprint esatti e un test che verifica le due copie e i digest. Il secondo run 49014936295 è riuscito con zero findings residui. Nessuna riscrittura della cronologia, revoca credenziali o modifica di produzione viene eseguita automaticamente.

## Roadmap dopo il triage

1. Valutare l'esito Gitleaks e, se necessario, indicare le credenziali da ruotare senza esporre i valori.
2. Applicare la classificazione `docs/PERSISTENCE-AUTHORITY-CLASSIFICATION.md` e verificare i writer residui senza riaprire le autorità MySQL già attive.
3. Completare il test della chiave dedicata del Creators Credentials Vault; la candidata separa il materiale crittografico dal TOTP, mantiene il fallback file solo quando schema manca o authority=file e fallisce chiusa con authority=mysql senza chiave. Non attiva il vault né esegue DDL.
4. Verificare eventuali gap CMS/Newsletter riutilizzando tabelle e autorità già esistenti.
5. Continuare la replatform Next.js App Router/React/TypeScript per blocchi riutilizzabili, output statico CI, API PHP same-origin e fallback.
6. Promuovere nuove pagine pubbliche solo dopo parità globale e approvazione esplicita.

## Regole

Non ripetere migrazioni o cutover già confermati; non usare rollback pre-DDL; non toccare AlterVista o pagine pubbliche senza autorizzazione; non installare software sul PC salvo necessità; non creare staging; non usare numerazioni RC/R17 come versioni pubbliche; non consegnare patch intermedie da installare; preservare tutte le pagine pubbliche e gli URL; avviso saturazione contesto all'80%, alert all'85%.
