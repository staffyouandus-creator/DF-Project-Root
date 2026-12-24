# Operatività, pubblicazione e continuità

## Ciclo di sviluppo e rilascio

1. Identificare baseline stabile e perimetro approvato. Verificare hash e inventario del materiale autorizzato; non confondere un checkpoint con una release.
2. Analizzare dipendenze/rischi e definire una modifica circoscritta, con stato documentato prima e dopo. Preservare URL, contratti, interfacce e invarianti.
3. Preparare patch incrementale, manifest, checksum, rollback, ordine d'installazione e istruzioni; verificare precheck, compatibilità, sintassi e collaudi applicabili.
4. Distinguere prova locale/sintetica, candidata rilasciata, installazione e accettazione. Nessun deploy automatico implicito dalla CI. Nessun caricamento del kit di continuità sul server.
5. Con consenso operativo dell'utente, installare soltanto patch appropriata; controllare versione, percorsi essenziali, verifiche dati e UI. Ripristinare con rollback se il gate fallisce.
6. Aggiornare checkpoint, roadmap, decisioni e inventari; mantenere i due perimetri pubblico/privato separati.

La documentazione non contiene comandi di amministrazione live, indirizzi di management, configurazioni, chiavi o istruzioni per modificare direttamente dati di produzione.

## Database, manutenzione, fonte commerciale

La normalizzazione o pulizia DB deve essere un intervento separato: misurazione iniziale in sola lettura, inventario dipendenze, identificazione di tabelle e dati effettivamente in uso, verifica diritti/retention, backup ripristinabile e migrazioni esplicite con rollback. Non cancellare perché un nome sembra legacy. Non riaprire l'intero cutover senza un motivo dimostrato.

Manutenzione schedulata a costo zero ove consentita, con separazione delle responsabilità, lock/idempotenza e prove di esecuzione. Nessuna garanzia di SLA implicita. La scadenza e l'uso dei dati devono essere rispettati anche se un job è in ritardo. Utilizzare esclusivamente fonti autorizzate e verificare condizioni, licenze e limiti prima di introdurre un nuovo servizio o elaborare dati. Nessun dato commerciale non autorizzato o personale su runner, dataset o log pubblici. Non presumere che trasformare un dato ne trasferisca i diritti.

## Repository canonico e QA

- [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root): indice canonico dello stato, release, dossier, roadmap, storia e sottoinsiemi autorizzati.
- [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA): ambiente di collaudo pubblico separato, fixture e CI standard gratuita; nessun deploy.
- [DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private), repository privata dei sorgenti completi source-only e riferimenti di release. La genealogia storica è preservata nel canonico e in rami separati; non ripubblicare archivi o oggetti storici perché erano pubblici. Nessun deploy automatico o CI privata implicita, conservare backup offline.

In DF-Project-Private la baseline source-only corrente è 1.673 file, Admin Center 08 accettato 24 dicembre alle 12:23 CET, tree remoto e SHA locali verificati. Non backup FTP/live. I rami, tag e asset storici sono conservati; Actions private disattivate. Conservare kit completo in custodia privata e verificare precheck prima di ciascuna installazione manuale; niente deploy automatico.

Perimetro pubblico .46: 128 file originali autorizzati, più 80 file autonomi di adattamenti (138 candidati, con varianti consolidate), manifest e documentazione. Non installabili come ROOT. I dettagli del motore, i materiali strategici e tutti i dati privati restano fuori.

## Continuità

La [guida di ripartenza senza chat](RIPARTENZA-SENZA-CHAT.md) consente di avviare un nuovo ciclo con il dossier canonico, il sorgente DF-Project-Private privato verificato e il kit offline, senza consultare conversazioni precedenti. Prima di eliminare le chat, conservare privatamente una copia del kit scaricabile e tutti i backup operativi necessari.

Il kit di continuità include in custodia privata baseline ricostruita, manifest, patch e rollback, registro decisioni, prove, roadmap e prompt di ripartenza. L'inventario e lo stato sul GitHub canonico devono restare coerenti con il kit. In caso di conversazione lunga, avviso prudenziale all'80% e kit perentorio a ridosso del 90% stimato, senza attribuire una misurazione esatta quando non disponibile. Ogni nuova conversazione parte dal checkpoint verificato, non da supposizioni o da una release superata.

## Manutenzione della conoscenza

Regola operativa vincolante: ogni aggiornamento, anche correttivo o soltanto documentale, è registrato nel repository canonico **DF-Project-Root**. Per procedura, contenuti minimi, condizioni di chiusura e gestione dei blocchi, consultare il [protocollo permanente](PROTOCOLLO-AGGIORNAMENTI.md). Il [registro aggiornamenti](../../CHANGELOG.md) è il punto di ingresso per il lavoro successivo.

Ad ogni modifica: aggiornare solo le righe requisiti/decisioni interessate, aggiungere l'eventuale nuovo checkpoint, distinguere report e prove effettive, documentare i gate mancanti, non modificare retroattivamente la roadmap congelata. Se la decisione cambia, registrare la nuova decisione e indicare quale precedente viene superata.
