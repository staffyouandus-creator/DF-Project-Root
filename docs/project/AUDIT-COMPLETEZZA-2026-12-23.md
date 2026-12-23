# Audit di completezza progettuale — 23 dicembre 2026

**Baseline:** v3.7.46 accettata. **Esito:** dossier sostanzialmente coerente e roadmap completa nei 34 identificativi, ma alcune informazioni trasversali e gate operativi richiedono un'organizzazione più esplicita. Non occorre ripartire dall'architettura, non è autorizzata una nuova implementazione. Questo audit comprende revisione dei documenti canonici, checkpoint, evidenze storiche e verifiche mirate sulla baseline ricostruita; non è una nuova certificazione FTP, completa analisi code-level o collaudo del sito in produzione.

## 1. Completezza e qualità della rappresentazione

| Dimensione | Riscontro | Intervento |
|---|---|---|
| Visione e obiettivi | Perimetro principale presente; percorsi minori e funzioni storiche poco visibili | [Registro funzionalità](REGISTRO-FUNZIONALITA.md) e guida alla salvaguardia |
| Roadmap e decisioni | 34/34 ID presenti e in ordine; previsione storica separata da release effettive | Spunte solo C/C/R, nessuna spunta per lavori parziali o aperti; esplicitare sospensioni e gate |
| Architettura | Monolite C e ibrido Next/PHP chiari; diagramma troppo generale sui proprietari delle responsabilità | Confini logici distinti e dipendenze da verificare, senza ripubblicare topologia/credenziali |
| QA e avanzamento | Checkpoint e risultati disponibili; suite locali/ripetute non vanno sommate o confuse col live | [Gate misurabili](QA-EVIDENZE.md), accettazione o deroga esplicita, controllo dei riferimenti |
| Dati e privacy | Intenti Account distinti dai dati commerciali; retention e quote documentate | Evidenza naturale di scadenza, segregazione, inventario dati, rollback e policy pubblicazione |
| UX e contenuti | Rifiniture funzionali documentate; alcuni vincoli storici dispersi | Inventario UI e percorsi da preservare; locale UI ≠ traduzione integrale del catalogo editoriale |
| Hosting e continuità | Compatibilità PHP/MySQL, patch incrementali, rollback e custodia privata; runtime/versioni supportate da verificare | Analisi preventiva compatibilità, ripristino verificato, nessun cambio hosting automatico |
| Repository e CI | Tre identità rinominate, 7/7 pipeline del riallineamento verdi | Verifica automatica documentale corrente, controllo archivio e separazione delle prove operative dalla QA sintetica |

**Verifica strutturale:** 34 ID originari presenti, 8 C + 1 C/R + 3 C/P + 8 P + 6 R + 6 A + 2 E. La matrice datata è una fotografia storica; lo stato corrente è nella [roadmap canonica](ROADMAP.md). Il grassetto con spunta indica conclusione nel perimetro accettato, non percentuale di avanzamento incondizionata.

## Correzioni di governance effettuate durante l'audit

- CI Root estesa ai cambi documentali e agli inventari pubblicabili; verifica automatica dei 34 requisiti originari nelle matrici, regola visiva, release non assegnate se non realizzate, documenti richiesti, riferimenti interni e digest dei 128/80 elementi dei due subset. I controlli a pattern non sono una certificazione completa di segreti, licenze o funzionamento live.
- Nel branch principale di [DF-Project-Draft](https://github.com/staffyouandus-creator/DF-Project-Draft) è reso inattivo anche l'altro workflow storico di build privata; il relativo job non può essere eseguito dalla configurazione corrente. Nessun artifact generato. La storia rimane conservata. La politica vale per la configurazione corrente, non attesta le impostazioni amministrative e tutti i rami storici; eventuale disabilitazione a livello repository o archiviazione resta decisione separata. [Commit](https://github.com/staffyouandus-creator/DF-Project-Draft/commit/bff2c81bc2cd6994067bdb92c7a851c4141b68cc).
- In [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA) la prova negativa storica del gateway reale è esclusivamente manuale e richiede un consenso specifico nel relativo workflow; rimosso il trigger su push. Nessuna richiesta al sito in questo audit. I harness sintetici pubblici restano separati e invariati. [Commit](https://github.com/staffyouandus-creator/DF-Project-QA/commit/b5ffb5c1fc5e1ed1ebfa6c5a90bd0e71f317fefd).

Questi interventi riguardano il perimetro documentale/QA, non la release del portale.

## 2. Riscontri prioritari e rischi residui

### P0 — Salvaguardia prima di ulteriori cambi operativi

1. **Baseline:** .46 è accettata come riferimento, l'inventario privato è stato ricostruito e collaudato. Non è un confronto effettuato in questa sessione con tutti i file installati. Verificare versione e corrispondenza delle modifiche effettive prima della prossima patch; preservare manifest, rollback e stato dati. Non reinstallare pacchetti storici.
2. **LKI, prove distinte:** scadenza delle quotazioni riscontrata e intenti intatti nel campione live; l'intero intervallo naturale di scadenza delle identità, gestione ritardi/assenza del job e l'applicazione effettiva del limite manuale deciso restano da documentare separatamente. La prenotazione di un tentativo non prova che una chiamata provider sia andata a buon fine. Usare verifiche distinte e non consumare quota per dimostrare una modifica grafica.
3. **Runtime:** la compatibilità della baseline è dichiarata per PHP 8.0; la serie non è più supportata upstream. Verificare versione e patch realmente disponibili sul piano hosting, estensioni, MySQL e dipendenze, preparare prova su versione supportata (8.4 se disponibile e idonea), compatibilità/rollback e poi sottoporre l'eventuale cambio ad approvazione. Non attestare che sia già avvenuto un upgrade, né presumere che i runner abbiano la stessa versione dell'hosting. Riferimenti ufficiali consultati: [PHP EOL](https://www.php.net/eol.php), [versioni supportate](https://www.php.net/supported-versions.php), [impostazioni PHP AlterVista](https://help.altervista.org/it/PHP).
4. **Pubblicazione storica:** i subset attivi sono autorizzati e i loro test sono verdi; ciò non equivale a un audit esaustivo di ogni oggetto Git, archivio codificato, commit, asset o artifact storico. Sono presenti materiali storici preesistenti di laboratorio e release. Valutazione separata di provenienza, diritti e necessità; non riesporre contenuto riservato. Se emergesse una credenziale effettivamente esposta, revoca/rotazione e gestione incidente prima di qualunque riscrittura; nessuna affermazione di esposizione basata sul solo nome di un file.
5. **Workflow storici:** verificare che Draft non generi o pubblichi pacchetti operativi su repository pubblica; separare QA sintetica da test eccezionali contro il portale reale. Una prova negativa del gateway live è distinta dal collaudo sintetico e richiede contesto e autorizzazione. Non avviare tali job in questo audit.

### P1 — 5.3 e 5.4: recuperare evidenze, non rifare lo sviluppo

- **5.3.1 Ricerca MySQL:** presenza di implementazione ricerca su snapshot nella ricostruzione e percorso condizionale; non prova che quel percorso sia selezionato live per Search/Compare. Verificare routing/authority, query/filter/ranking, locale/market e fallback, input esatto e casi senza record; misurare latenza e numero di query su fixture. Niente nuova engine o aumento chiamate.
- **5.3.4 Coupon:** la gestione parziale è documentata; automatico sospeso. Non riattivare né introdurre nuova fonte. Chiusura tramite percorso già autorizzato e validazione del diritto/validità oppure decisione esplicita di rinvio. La 5.3.5 è ritirata; nessun gate di riattivazione.
- **5.4:** service worker per risorse proprie, opt-in/revoca, consegna notifiche e comportamento su client compatibili, click con market/lingua corretti, deduplicazione e sincronizzazione tra dispositivi su account autorizzato. Alert valutati solo con quota/condizioni e osservazione ammissibili. UI/cron non costituiscono prova di consegna E2E su tutti i client.

### P2 — 5.5: trasformare qualità in misure

Le ottimizzazioni storiche .3.x (token e asset), .6.x (performance e copertine), replatform, SEO e suite .46 costituiscono fondazioni: non implicano completamento della macrofase 5.5 né lavoro da ricominciare. Raccogliere baseline per homepage, ricerca, compare, catalogo, prodotto, editoriale, Account e Admin (ove autorizzato); distinguere persona loggata/dato mancanti, cold/warm e locale/market. Misure lab e campo non sono intercambiabili. Metriche suggerite prima/dopo: latenza, query count/p95, risorse trasferite, LCP/INP/CLS, errori aggregati con contesto sanificato, uso tastiera, contrasto e screen reader nei casi rappresentativi. Nessuna metrica numerica inventata.

**Dati:** inventario privato per categoria (intenti, osservazioni commerciali, cache tecnica, dati editoriali, diagnostica e audit), autorità, fonte/diritto, finalità, scadenza, lettori/scrittori, dipendenze e strategia di ripristino/cancellazione. Le copie legacy non promosse non sono automaticamente obsolete o cancellate. Pulizia DB in sola lettura prima di qualsiasi proposta di DDL/purge. Niente backup che prolunghi il diritto di conservare contenuti commerciali. Non includere payload, identificativi utente, chiavi o log individuali nei documenti pubblici.

**Analytics:** la presenza di integrazioni di tracciamento non dimostra l'obiettivo first-party aggregato. Verificare consenso prima della raccolta, revoca, minimizzazione, finalità e localizzazione delle sette lingue. Non rilasciare nuove integrazioni senza verifica privacy/diritti. **Immagini:** solo proprie o autorizzate, confrontare byte/dimensioni, resa responsive e LCP; niente compressione indiscriminata di dati terzi.

### P3/P4 — 6 e 7: frontend e conclusione

Prima dei mockup, congelare l'[inventario delle superfici](REGISTRO-FUNZIONALITA.md) e la [UI/UX](UI-UX.md). Inventario token, componenti, stati, responsive, lightbox, layout, feature Account e Admin, sette lingue, tastiera e fallback. Un mockup non è un'implementazione; Radix, Lucide e librerie grafici sono strumenti da valutare secondo il perimetro e le licenze già approvati, non obbligo duplicare lo stack. Grafici solo con dati ammessi, niente storico prezzo permanente.

Il progetto è concluso quando ciascun requisito applicabile ha evidenza e accettazione, risoluzione di eventuale regressione o decisione esplicita di riduzione/rinvio/ritiro; nessuna promozione da P/C/P a C per deduzione o desiderio. Le idee escluse non diventano gate obbligatori. Collaudo complessivo su baseline effettiva, manifest/rollback, evidenze separate, documentazione e kit privato verificato.

## 3. Gestione delle idee, vincoli e prossime decisioni

Il [quadro d'insieme](QUADRO-AVANZAMENTO.md) contiene priorità, suggerimenti di miglioramento e invarianti, con separazione dagli ID approvati. Nessuna modifica applicativa, accesso live, nuovo esborso, cambio hosting o cancellazione DB autorizzati da questo audit.

| Decisione da assumere soltanto a fronte di evidenza | Momento |
|---|---|
| Formula di chiusura di ricerca/ranking e coupon automatico sospeso | Gate 5.3: non duplicare ricerca esistente e non riattivare senza consenso |
| Copertura dispositivi/notifiche e prove quota/retention residue | Gate 5.4: prove sintetiche, osservazioni autorizzate e spiegazione dei limiti |
| Budget misurabili e eventuale aggiornamento PHP supportato | P0/P2 dopo inventario, compatibilità, conferma hosting e rollback |
| Eventuale pulizia DB | Audit separato, in sola lettura; intervento solo dopo prove di dipendenze e approvazione |
| Design e librerie mirate | 6: approvazione mockup, diritti e parità prima di implementare |
| Valutazione dei materiali storici e degli asset pubblici | Governance separata, non assumere via libera alla ripubblicazione |

## 4. Metodo di verifica e manutenzione

Documenti e fonti: [roadmap](ROADMAP.md), [piano congelato](../ROADMAP-APPROVATA-2026-12-16.md), [stato storico](../ROADMAP-STATO-2026-12-22.md), [architettura](ARCHITETTURA.md), [decisioni](DECISIONI.md), [visione](VISIONE-E-REQUISITI.md), [UI/UX](UI-UX.md), [cronologia](CRONOLOGIA.md), [evidenze](QA-EVIDENZE.md), [operatività](OPERATIVITA.md), [protocollo](PROTOCOLLO-AGGIORNAMENTI.md), [checkpoint .46](../../checkpoints/v3.7.46/README.md).

L'analisi ha integrato competenze architettura, PHP/prodotto, database, DevOps e QA. Revisione dei documenti, controlli delle 34 voci, delle regole di associamento release, dei confini approvati e controllo mirato di configurazioni CI e sorgenti ricostruiti pertinenti. I riferimenti operativi dettagliati restano privati. Il [registro aggiornamenti](../../CHANGELOG.md) annota gli interventi effettuati e il risultato delle verifiche. La rappresentazione è aggiornata, non implica una nuova release.
