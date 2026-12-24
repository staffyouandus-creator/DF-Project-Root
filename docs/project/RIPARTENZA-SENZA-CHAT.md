# Ripartire da DF-Project senza cronologia delle chat

**Scopo:** la repository canonica sia la fonte di conoscenza sufficiente per orientare un nuovo ciclo di sviluppo, anche quando le conversazioni precedenti non siano disponibili.

**Importante:** DF-Project-Root è pubblico e intenzionalmente non contiene il motore operativo integrale. Per continuare davvero a modificare il portale e collaudare il codice senza regressioni usare il riferimento completo della baseline in DF-Project-Private privata, con accesso autorizzato; conservare anche il kit offline verificato come backup indipendente da GitHub. La repository pubblica non sostituisce un backup del sito o dei dati. Non eliminare le conversazioni o i file necessari prima di aver scaricato e verificato una copia del kit privato indipendente dalle chat.

## 1. Fonti necessarie e sufficienti per la ripartenza

| Fonte | Dove / funzione |
|---|---|
| Repository canonica | [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root): documentazione, decisioni, roadmap, storia e sottoinsiemi pubblicabili |
| QA separata | [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA): prove sintetiche, manifest e riferimenti immutabili |
| Sorgente privato | [DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private): albero source-only v3.7.46 + Lucide + Account Center + Brand + Admin Center 03 accettati e riferimenti privati; storico separato e conservato, non deploy automatico |
| Baseline di sviluppo v3.7.46 | Source-only consolidato: 1.673 file, inventario/manifest, prova parser 642 PHP per runtime, patch e rollback; non è una ROOT da installare |
| Ambiente reale | Hosting e configurazioni protette dell'owner; solo consultazione autorizzata per accertare la baseline realmente installata. Non inviare dati o credenziali alle repository pubbliche |
| Backup reale separato | Copie ripristinabili autorizzate di configurazioni/dati previsti, rispetto diritti e retention; il kit non è un dump DB o backup FTP live |

Conservare il kit privato su un supporto proprio, con il suo checksum e le istruzioni interne. Verificare che gli archivi si aprano, che contengano sorgenti e rollback, e che il manifesto corrisponda ai file. L'eventuale backup della storia Git è separato e non necessario per l'iter normale, visto che la genealogia è già preservata nella repository.

**Ultimo consolidamento accettato:** Admin Center 03, conferma owner 24 dicembre 07:38 CET. Ciclo di restyling non concluso: presentare i mockup dei pannelli operativi e attendere approvazione prima di codice. Brand chiuso e collaudato secondo owner alle 19:13 del 23 dicembre, realtime alle 17:52; Account Center chiuso alle 13:54. Cron LKI ripristinato, controlli straordinari ritirati; migrazione della preferenza notifiche eseguita e postcheck riuscito; non ripetere DDL/backfill o riarmo. Priorità Admin Center, quindi riprendere 5.3.1. Manifest, inventario e rollback cumulativo custoditi privatamente; non installare cumulativa sul riferimento corrente. Kit di continuità soltanto su richiesta.

### Accesso al sorgente completo

**Pin corrente Private (accesso autorizzato):** `6ef772bc22a31082f4375b2ce156aff562ebc7b6` — v3.7.46 + Lucide + Account Center + Brand + Admin Center 03 accettati, 1.673 file; source tree `411af0e25e4611241ffe2a2adb0f9ae43e3375c1`. Pin Brand storico `562f0140cf3da0d2202281d6a8200d542524e343`. Pin Account storico `b2a048bc88860d89dd29d08e94b484b897dc75b7`. Pin Lucide `69036b589200ff3a4f83e0413c721edbbd006662` e pin base `513c80a02ebd7258613e3e36faaee8fac5327d8c` storici; non ripartire dal solo kit precedente senza i delta accettati.

Verificati 1.673/1.673 blob Git, percorsi e byte dell’albero remoto privato rispetto alla baseline locale con inventario SHA-256. Non occorre riallegare il kit se il nuovo ambiente ha accesso autorizzato a Draft. Clonare la repository privata e verificare l’inventario corrente; il kit originale insieme ai delta accettati è riferimento offline, non installatore. Non trasferire file riservati in Root/QA. Draft ha GitHub Actions disabilitate; un’eventuale CI privata deve essere valutata e autorizzata entro il budget.

## 2. Ordine di lettura obbligatorio per chi riprende

1. [README Root](../../README.md), [AGENTS.md](../../AGENTS.md) e [CHANGELOG](../../CHANGELOG.md): riferimento corrente, vincoli e modifiche recenti.
2. [Checkpoint v3.7.46](../../checkpoints/v3.7.46/README.md), [quadro d'insieme](QUADRO-AVANZAMENTO.md) e [roadmap](ROADMAP.md): punto di partenza e gate.
3. [Visione](VISIONE-E-REQUISITI.md), [decisioni](DECISIONI.md), [architettura](ARCHITETTURA.md), [registro funzionalità](REGISTRO-FUNZIONALITA.md), [UI/UX](UI-UX.md): cosa preservare e perché.
4. [Audit](AUDIT-COMPLETEZZA-2026-12-23.md), [QA](QA-EVIDENZE.md), [operatività](OPERATIVITA.md), [protocollo](PROTOCOLLO-AGGIORNAMENTI.md): prove, criticità, separazione pubblico/privato, regole di rilascio.
5. [Cronologia](CRONOLOGIA.md) e [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md) per decisioni storiche; non trattare baseline candidate come attuali.
6. Documenti, sorgenti e file di verifica in Draft privata o nel kit privato offline. Verificare SHA/inventario e versione installata prima di una patch. Usare configurazioni locali gestite dall'owner, non ricostruire segreti dalla storia.

## 3. Prompt pronto per una nuova conversazione

[6.2 — Lucide Icons](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) concluso 100% (4/4 gate), precheck e collaudo finale confermati dall’owner il 23 dicembre. Il prossimo intervento è [piano Admin Center](PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md); 5.3.1 resta 1/5 fino al termine del ciclo. Draft contiene il riferimento accettato con Account Center e Brand chiusi e Admin Center 03 collaudato. Proseguire con mockup dei pannelli operativi e approvazione prima del codice; versione applicativa invariata.

> Prosegui il progetto DealFinder dalla sua repository canonica **DF-Project-Root** (https://github.com/staffyouandus-creator/DF-Project-Root) e dai sorgenti completi v3.7.46 in DF-Project-Private (repository privata, accesso autorizzato) o dal kit privato offline. Agisci come team di Software Architect, Senior PHP Engineer, Database Engineer, DevOps e QA Engineer. Leggi integralmente la guida di ripartenza, la roadmap corrente, il registro aggiornamenti, le decisioni, i gate QA e le istruzioni del kit. Verifica gli inventari e la baseline realmente installata, distinguendo accettazione, collaudo sintetico e produzione. Non chiedere di nuovo i sorgenti completi se già disponibili nel kit. Mantieni la sola linea di sviluppo approvata, monolite modulare, PHP/MySQL e frontend Next.js ibrido, URL/SEO, sicurezza, quote, licenze e privacy. Non riaprire C, LKI o replatform senza evidenze di regressione. Dopo il preflight di salvaguardia, preserva il requisito 6.2 Lucide Icons concluso 4/4: 49 sostituzioni accettate dall’owner, manifest v3.7.46 invariato, rollback privato conservato. Nessun restyling generale anticipato. Inizia dal piano Admin Center con audit in sola lettura e mockup offline da approvare; solo dopo approvazione applica il redesign incrementale Admin. Preserva ogni contratto e funzione. Dopo chiusura riprendi le verifiche residue 5.3/5.4, iniziando da 5.3.1 con audit in sola lettura e fixture; nessun probe reale senza consenso esplicito, 5.5, resto della macrofase 6 con mockup approvato e fase 7; i rischi P0 richiedono valutazione separata e nessun cambio hosting implicito. Coupon automatici sospesi, Segnalazioni offerte e Gift Finder ritirati; nessun nuovo provider o spesa. Misurare prima di ottimizzare, usare fixture, mantenere patch incrementali per AlterVista e Windows, rollback/manifest/checksum. Nessun deploy automatico, modifica schema, pubblicazione di file strategici o riscrittura di storia non autorizzati. Registra ogni intervento in DF-Project-Root prima della chiusura, con prove, limiti, stato e release effettive soltanto per i lavori realizzati. Rispetta la legenda permanente (✅ grassetto conclusi, 🚧 Work in progress..., ❌ esclusi, ⏸️ sospesi, ○ da avviare, ↪ ridimensionati). Calcola le percentuali dai gate documentati in AVANZAMENTO-GATE.md, non dalle ore ipotizzate; mantieni scopo, valore e criterio di chiusura per ciascun requisito. Non inventare percentuali di avanzamento o prove live. Mantieni un kit di continuità verificato e avviso prudenziale sulla saturazione della conversazione; il protocollo è nella repository.

## 4. Checklist di autonomia

- [ ] È disponibile la documentazione canonica attuale e il checkpoint dell'ultima versione accettata.
- [ ] Sono verificati l’accesso autorizzato a Draft e il sorgente completo. Il kit privato offline è scaricato e custodito come copia indipendente.
- [ ] La baseline operativa è stata riconciliata con il riferimento, senza dedurla dalla sola storia Git.
- [ ] Sono disponibili strumenti di collaudo, fixture e rollback, con eventuali limiti documentati.
- [ ] So cosa è approvato, ritirato, sospeso o ancora da verificare, e quali funzioni esistenti non perdere.
- [ ] Nessun dato sensibile sarà pubblicato; registro aggiornamenti/roadmap saranno mantenuti ad ogni ciclo.
- [ ] Il prossimo gate è concreto, misurabile e non richiede ricostruire informazioni da una conversazione cancellata.

La documentazione è una conoscenza viva: aggiornare questa guida e il kit privato ad ogni modifica rilevante e registrare il cambiamento nella repository. Nessuna cancellazione di chat o archivi è effettuata attraverso questa guida.


## Stato della priorità Admin Center — 23 dicembre 2026

Verifica integrale offline del kit e inventari ripetuta; audit statico e direzione visuale per Dashboard/Configurazioni predisposti in materiali privati. Attendere decisione dell’owner sui mockup prima di qualunque modifica applicativa, quindi riconciliare il manifest installato e gli hash per il precheck autorizzato. Test browser/PHP/live non eseguiti; nessun nuovo gate né modifica alla baseline v3.7.46. Non riaprire Account/Brand/Lucide in assenza di regressioni. Il precedente pin sorgente e il subset QA restano invariati.


## Candidato Admin Center — 23 dicembre 2026, approvazione grafica ricevuta

L’owner ha approvato Dashboard e Configurazioni, quindi ha richiesto la rimozione del riquadro Sicurezza dal cockpit, titoli coerenti e stampa locale unica di tutte le tab autorizzate già caricate. Prima tranche implementata e collaudata su fixture offline, candidato privato con manifest, precheck e rollback in Draft `3c8067a354b3da8cc242bd80ff560afc5edd5cc5` (`private-release/admin-center-2026-12-23`); non sostituisce il pin sorgente accettato. Verificare hash effettivi prima di installare solo PATCH-ROOT.zip; owner collaudo, poi consolidamento e prosecuzione delle restanti superfici Admin. Nessuna modifica a frontend pubblico, DB, cron, quote o autorizzazioni; 5.3.1 e gate immutati. Non installare il kit esterno, non assumere collaudo live dalle fixture.


## Aggiornamento candidato Admin Center 02 — 23 dicembre 2026

Gli otto punti della rifinitura sono stati implementati e verificati su fixture. Archivio candidato privato in Draft `a643bb1cd1d884c27db843213daa0c2108ca8b5c` (sotto cartella della release Admin Center 02). Conservati pin sorgente accettato v3.7.46 e candidato 01 nella cronologia. Installazione 01 non attestata; archivio 02 fornisce due alternative esclusive (dalla baseline oppure dalla 01), ciascuna con precheck, manifest e rollback. Non trasferire il bundle esterno; solo PATCH-ROOT.zip della cartella il cui precheck passa. Attendere collaudo owner prima di sostituire il pin, non dichiarare l’Admin Center chiuso o 5.3.1 ripresa. Nessun deploy, costo, modifica DB/frontend/quote/cron/guardie.


## Candidato Admin Center 03 + correzione Collezioni — 23 dicembre 2026

Tre rifiniture implementate e verificate su fixture; archivio privato in Draft `12dd8a7308a8c84823a10665d764088c02317728`. La 03 sostituisce le precedenti candidate senza cambiare il pin accettato. Installazioni 01 e 02 non attestate: utilizzare una sola cartella alternativa, preferibilmente dalla 02 se il precheck sulla copia reale passa, altrimenti 01 oppure baseline; rollback relativo, mai il bundle esterno sul server. Dopo collaudo owner consolidare, non dedurre lo stato live dai test. Account Center esclusivamente corretto nel conteggio Collezioni (entrambe le selezioni dagli snapshot, deduplicate; Brand resta chiuso). Nessun gate o avanzamento, 5.3.1 sospeso fino a conclusione e accettazione Admin Center.

## 24 dicembre 2026 — Admin Center 03 accettato, restyling pannelli proposto

Il 24 dicembre 2026 alle 07:38 CET l'owner ha confermato installata e funzionante la patch Admin Center 03 (alternativa incrementale DA-ADMIN-CENTER-02). Nuovo riferimento Draft privata `6ef772bc22a31082f4375b2ce156aff562ebc7b6`, source tree `411af0e25e4611241ffe2a2adb0f9ae43e3375c1`, 1.673 file source-only; 25 sostituzioni +1 aggiunta rispetto al pin Brand, 0 rimozioni, 1.647/1.672 hash immutati. Inventario e hash Git/SHA256 corrispondenti all’albero remoto; precedente pin e archivi preservati. La versione applicativa resta v3.7.46. Accettazione dell'owner, non accesso o verifica autonoma dell'hosting in produzione. A seguito della valutazione multidisciplinare offline, l'owner approva la preparazione di mockup desktop/mobile per un restyling mirato dei pannelli operativi di tutte le sezioni, senza rifare la shell, la navigazione o i flussi già accettati. Priorità: gerarchia e componenti comuni, KPI senza ripetizioni, tabelle/filtri/stati, form e anteprime, pannelli specialistici; mantenere cockpit e quattro colonne delle Panoramiche, dashboard senza blocco Sicurezza, stampa fedele e redatta. Approvazione dei mockup necessaria prima di implementare la nuova patch. Nessun costo, deploy, modifica DB, configurazioni, guardie, quote, cron o acquisizione. 5.3.1 resta sospeso 20% (1/5), Admin Center ancora in corso, 34 requisiti/45 gate immutati.

## 24 dicembre 2026 — Prima proposta dei pannelli, successivamente superata

Prototipo HTML locale navigabile e raccolta PDF di 14 schermate consegnati all’owner. Sei viste rappresentative (Dashboard, Configurazioni, API e cache, Blog, Newsletter, Promozioni): card e gerarchie leggere, tab e azioni differenziate, tabelle/filtri, letture e form separati, anteprima editoriale; SEO, Sistema e Sicurezza da recepire con gli stessi componenti. Viste parziali, dati sintetici, nessuna operazione reale. QA del solo mockup: 12 scenari Chromium 1440/390 px, nessun overflow di pagina, errore JS o richiesta esterna, corretto titolo e scroll; 2 render tema scuro, navigazione mobile, cambio tema e viewport anteprima PASS. Nessuna modifica applicativa, implementazione da autorizzare dopo approvazione visiva; baseline accettata 03 e 5.3.1 sospeso invariati, €0.

## 24 dicembre 2026 — Mockup fedele alla 03, nuova proposta

L’owner ha chiesto di rivedere la proposta grafica precedente perché la rappresentazione parziale perdeva opzioni, switch, toolbar sticky e anteprime. La prima proposta è superata; nessuna regressione della 03 installata è stata attestata da quell’osservazione. Nuovo laboratorio offline derivato dai renderer e asset reali della 03, 9 sezioni/11 pagine con varianti sintetiche (Configurazioni, Promozioni). Confronto grafico reversibile via toggle, stessi controlli; CSS isolata con superfici, tab, gerarchie e azioni più sobrie, nessun markup operativo rimosso. Catalogo Creatività popolato con due righe sintetiche, una attiva e una bozza, e nuova creatività; modalità File soltanto fixture per render, non cambio dell'autorità reale. Tutte le operazioni server e salvataggi bloccati. QA: parità statica 10/10 viste, 57 form nel contenuto, 1.172 controlli, 5.911 option, 23 iframe/280 help editoriali. Browser file locale indipendente 30/357 PASS; suite 22/294 PASS su 11 pagine incluse anteprime, risorse, interazioni e blocchi di rete; CSS integrata 20/450 PASS; QA catalogo 3/3 casi. Baseline 1.673/1.673 hash immutati; ZIP di sola consultazione e PDF 20 schermate consegnati. Nessun deploy, configurazione, DB, autorizzazioni, quote, acquisizione, frontend commerciale o gate modificato. 5.3.1 resta sospeso 20% (1/5); implementazione subordinata all’approvazione owner della nuova proposta. Archivio mockup e prove privati: commit `bb9dd475abe05cc9c33bbe1aa82b655e546c0a4f` (sorgente accettato immutato).

Il 24 dicembre il repository privato è stato rilevato con il nome DF-Project-Private (ex DF-Project-Draft), stesso ID GitHub 1499079064 e visibilità privata; pin accettato 6ef772bc22a31082f4375b2ce156aff562ebc7b6 e source tree 411af0e25e4611241ffe2a2adb0f9ae43e3375c1 confermati. I nomi storici restano nella cronologia, usare il nome corrente nei riferimenti operativi.
