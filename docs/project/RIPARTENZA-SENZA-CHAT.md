# Ripartire da DF-Project senza cronologia delle chat

**Scopo:** la repository canonica sia la fonte di conoscenza sufficiente per orientare un nuovo ciclo di sviluppo, anche quando le conversazioni precedenti non siano disponibili.

**Importante:** DF-Project-Root è pubblico e intenzionalmente non contiene il motore operativo integrale. Per continuare davvero a modificare il portale e collaudare il codice senza regressioni usare il riferimento completo della baseline in DF-Project-Draft privata, con accesso autorizzato; conservare anche il kit offline verificato come backup indipendente da GitHub. La repository pubblica non sostituisce un backup del sito o dei dati. Non eliminare le conversazioni o i file necessari prima di aver scaricato e verificato una copia del kit privato indipendente dalle chat.

## 1. Fonti necessarie e sufficienti per la ripartenza

| Fonte | Dove / funzione |
|---|---|
| Repository canonica | [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root): documentazione, decisioni, roadmap, storia e sottoinsiemi pubblicabili |
| QA separata | [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA): prove sintetiche, manifest e riferimenti immutabili |
| Sorgente privato | [DF-Project-Draft](https://github.com/staffyouandus-creator/DF-Project-Draft): albero source-only v3.7.46 + Lucide accettato e riferimenti privati; storico separato e conservato, non deploy automatico |
| Baseline di sviluppo v3.7.46 | Kit privato source-only ricostruito: 1.660 file, inventario/manifest, prova lint 633 PHP, patch e rollback; non è una ROOT da installare |
| Ambiente reale | Hosting e configurazioni protette dell'owner; solo consultazione autorizzata per accertare la baseline realmente installata. Non inviare dati o credenziali alle repository pubbliche |
| Backup reale separato | Copie ripristinabili autorizzate di configurazioni/dati previsti, rispetto diritti e retention; il kit non è un dump DB o backup FTP live |

Conservare il kit privato su un supporto proprio, con il suo checksum e le istruzioni interne. Verificare che gli archivi si aprano, che contengano sorgenti e rollback, e che il manifesto corrisponda ai file. L'eventuale backup della storia Git è separato e non necessario per l'iter normale, visto che la genealogia è già preservata nella repository.

**Candidato in attesa di accettazione:** cron LKI ritornato operativo secondo owner il 23 dicembre; successiva patch ritira controlli straordinari senza ripetere riarmo o cancellare ricevute e audit. Migrazione additiva preferenza notifiche eseguita e postcheck riuscito secondo owner, non ripetere DDL/backfill. Screenshot Account mostra preferenza attiva e browser collegato. Nuova candidata testi consumatore; precheck e collaudo complessivo prima di 5.3.1. Riferimento stabile v3.7.46 + Lucide e sorgenti privati invariati fino ad accettazione; manifest, patch e rollback custoditi privatamente. Il kit di continuità si consegna su richiesta.

### Accesso al sorgente completo

**Pin corrente Draft (accesso autorizzato):** `69036b589200ff3a4f83e0413c721edbbd006662` — v3.7.46 + Lucide accettato, 1.660 file, 49 sostituzioni e inventario corrente. Pin base `513c80a02ebd7258613e3e36faaee8fac5327d8c` storico; non ripartire dal solo kit precedente senza il delta accettato.

La baseline privata è stata trasferita file per file e verificata mediante clone indipendente: **1.660/1.660 SHA-256 e percorsi identici**. Non occorre riallegare il kit se il nuovo ambiente ha accesso autorizzato a Draft. Clonare la repository privata, consultare il README e verificare l'inventario nel suo checkout; il kit offline rimane copia di continuità indipendente. Non trasferire file riservati in Root/QA. Draft ha GitHub Actions disabilitate; un'eventuale CI privata deve essere valutata e autorizzata entro il budget.

## 2. Ordine di lettura obbligatorio per chi riprende

1. [README Root](../../README.md), [AGENTS.md](../../AGENTS.md) e [CHANGELOG](../../CHANGELOG.md): riferimento corrente, vincoli e modifiche recenti.
2. [Checkpoint v3.7.46](../../checkpoints/v3.7.46/README.md), [quadro d'insieme](QUADRO-AVANZAMENTO.md) e [roadmap](ROADMAP.md): punto di partenza e gate.
3. [Visione](VISIONE-E-REQUISITI.md), [decisioni](DECISIONI.md), [architettura](ARCHITETTURA.md), [registro funzionalità](REGISTRO-FUNZIONALITA.md), [UI/UX](UI-UX.md): cosa preservare e perché.
4. [Audit](AUDIT-COMPLETEZZA-2026-12-23.md), [QA](QA-EVIDENZE.md), [operatività](OPERATIVITA.md), [protocollo](PROTOCOLLO-AGGIORNAMENTI.md): prove, criticità, separazione pubblico/privato, regole di rilascio.
5. [Cronologia](CRONOLOGIA.md) e [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md) per decisioni storiche; non trattare baseline candidate come attuali.
6. Documenti, sorgenti e file di verifica in Draft privata o nel kit privato offline. Verificare SHA/inventario e versione installata prima di una patch. Usare configurazioni locali gestite dall'owner, non ricostruire segreti dalla storia.

## 3. Prompt pronto per una nuova conversazione

[6.2 — Lucide Icons](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) concluso 100% (4/4 gate), precheck e collaudo finale confermati dall’owner il 23 dicembre. Riprendere 5.3.1 e 5.4 residue; Draft contiene il riferimento accettato, senza modifica della versione applicativa.

> Prosegui il progetto DealFinder dalla sua repository canonica **DF-Project-Root** (https://github.com/staffyouandus-creator/DF-Project-Root) e dai sorgenti completi v3.7.46 in DF-Project-Draft (repository privata, accesso autorizzato) o dal kit privato offline. Agisci come team di Software Architect, Senior PHP Engineer, Database Engineer, DevOps e QA Engineer. Leggi integralmente la guida di ripartenza, la roadmap corrente, il registro aggiornamenti, le decisioni, i gate QA e le istruzioni del kit. Verifica gli inventari e la baseline realmente installata, distinguendo accettazione, collaudo sintetico e produzione. Non chiedere di nuovo i sorgenti completi se già disponibili nel kit. Mantieni la sola linea di sviluppo approvata, monolite modulare, PHP/MySQL e frontend Next.js ibrido, URL/SEO, sicurezza, quote, licenze e privacy. Non riaprire C, LKI o replatform senza evidenze di regressione. Dopo il preflight di salvaguardia, preserva il requisito 6.2 Lucide Icons concluso 4/4: 49 sostituzioni accettate dall’owner, manifest v3.7.46 invariato, rollback privato conservato. Nessun restyling generale anticipato. Riprendi le verifiche residue 5.3/5.4, iniziando da 5.3.1 con audit in sola lettura e fixture; nessun probe reale senza consenso esplicito, 5.5, resto della macrofase 6 con mockup approvato e fase 7; i rischi P0 richiedono valutazione separata e nessun cambio hosting implicito. Coupon automatici sospesi, Segnalazioni offerte e Gift Finder ritirati; nessun nuovo provider o spesa. Misurare prima di ottimizzare, usare fixture, mantenere patch incrementali per AlterVista e Windows, rollback/manifest/checksum. Nessun deploy automatico, modifica schema, pubblicazione di file strategici o riscrittura di storia non autorizzati. Registra ogni intervento in DF-Project-Root prima della chiusura, con prove, limiti, stato e release effettive soltanto per i lavori realizzati. Rispetta la legenda permanente (✅ grassetto conclusi, 🚧 Work in progress..., ❌ esclusi, ⏸️ sospesi, ○ da avviare, ↪ ridimensionati). Calcola le percentuali dai gate documentati in AVANZAMENTO-GATE.md, non dalle ore ipotizzate; mantieni scopo, valore e criterio di chiusura per ciascun requisito. Non inventare percentuali di avanzamento o prove live. Mantieni un kit di continuità verificato e avviso prudenziale sulla saturazione della conversazione; il protocollo è nella repository.

## 4. Checklist di autonomia

- [ ] È disponibile la documentazione canonica attuale e il checkpoint dell'ultima versione accettata.
- [ ] Sono verificati l’accesso autorizzato a Draft e il sorgente completo. Il kit privato offline è scaricato e custodito come copia indipendente.
- [ ] La baseline operativa è stata riconciliata con il riferimento, senza dedurla dalla sola storia Git.
- [ ] Sono disponibili strumenti di collaudo, fixture e rollback, con eventuali limiti documentati.
- [ ] So cosa è approvato, ritirato, sospeso o ancora da verificare, e quali funzioni esistenti non perdere.
- [ ] Nessun dato sensibile sarà pubblicato; registro aggiornamenti/roadmap saranno mantenuti ad ogni ciclo.
- [ ] Il prossimo gate è concreto, misurabile e non richiede ricostruire informazioni da una conversazione cancellata.

La documentazione è una conoscenza viva: aggiornare questa guida e il kit privato ad ogni modifica rilevante e registrare il cambiamento nella repository. Nessuna cancellazione di chat o archivi è effettuata attraverso questa guida.
