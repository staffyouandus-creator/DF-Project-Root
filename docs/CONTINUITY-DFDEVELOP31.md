# DealFinder — checkpoint di continuità DFDevelop31

**Data:** 12 dicembre 2026  
**Produzione:** v3.7.12, confermata funzionante.  
**Candidata:** v3.7.13, KIT-RILASCIO generato, QA CI superata, non installata.  
**Repository:** staffyouandus-creator/dealfinder-next  
**Branch:** work/v3.7.13  
**HEAD base:** 2b84ac15a29a9e3e8c41f21db4b2babc9428be43

## Candidata v3.7.13

- ROOT baseline: 1.519 file / 513 PHP.
- ROOT candidata: 1.521 file / 515 PHP.
- Delta: due sostituzioni, due aggiunte, nessuna eliminazione.
- Nessun DDL, migrazione, cambio di autorità o file SQL da eseguire.
- Endpoint Product Detail read-only sullo snapshot MySQL primario; nessun refresh provider.
- KIT-RILASCIO Windows/AlterVista creato dal workflow 48997877030.
- QA full ROOT e integrazione superate nei workflow 48997877030 e 48997877040.
- Nessun test o deploy live AlterVista eseguito dalla CI.

## Incremento in corso

La priorità immediata è aggiungere alla pipeline un inventario statico e redatto delle persistenze sulla ROOT esatta ricostruita. La scansione:
- legge soltanto sorgenti PHP first-party ammessi;
- non apre configurazioni private, token, cache, lock, dump o payload runtime;
- registra percorsi e numeri di riga, senza estratti o valori;
- segnala i domini noti e gli indicatori di scrittura file/SQL/lock;
- dichiara sempre che non certifica writer coverage né autorità MySQL.

Il report serve a guidare il successivo censimento dei reader/writer e non autorizza DDL, cutover, cancellazioni o modifiche live.

## Roadmap dopo l'inventario

1. Verificare in contesto i writer effettivi dei domini residui e separare ciò che è già autorevole in MySQL.
2. Completare CMS nativo e Newsletter senza ricreare tabelle o archivi già esistenti.
3. Completare Creators Vault con chiave esterna al DB, cifratura autenticata, MFA, audit redatto e preflight.
4. Continuare la replatform Next.js App Router/React/TypeScript per blocchi riutilizzabili, output statico CI, API PHP same-origin e fallback.
5. Promuovere nuove pagine pubbliche solo dopo parità globale e approvazione esplicita.

## Regole

Non ripetere migrazioni o cutover già confermati; non usare rollback pre-DDL; non toccare AlterVista o pagine pubbliche senza autorizzazione; non installare software sul PC salvo necessità; non creare staging; non usare numerazioni RC/R17 come versioni pubbliche; non consegnare patch intermedie da installare; preservare tutte le pagine pubbliche e gli URL; avviso saturazione contesto all'80%, alert all'85%.
