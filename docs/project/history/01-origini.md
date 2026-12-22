# DealFinder — Origini, integrazione e consolidamento iniziale

**Periodo documentato:** 18–30 novembre 2026. **Perimetro:** evoluzione storica fino alla famiglia v3.7.0.2. Questo capitolo ricostruisce le decisioni e i traguardi, non costituisce documentazione di installazione, non descrive configurazioni operative e non contiene sorgenti, dati di produzione o materiali di terzi.

Le qualifiche usate nel seguito sono: **approvazione utente** (decisione o collaudo espresso dal committente); **risultato riportato** (rilascio, misura o verifica dichiarati durante lo sviluppo, non rieseguiti per questo dossier); **pianificazione** (proposta o attività senza prova di completamento nella documentazione del periodo). L'accettazione di una build non equivale a un collaudo esaustivo di ogni funzione.

## 1. Visione iniziale — 18 novembre 2026

Il progetto è nato da una richiesta di studio tecnico dettagliato di un portale europeo di scoperta offerte e confronto commerciale. Il benchmark serviva a capire la gerarchia di navigazione, le sezioni, l'esperienza di ricerca e confronto, la qualità delle schede, l'organizzazione editoriale, l'indicizzazione e il modello di affiliazione. Le osservazioni sul frontend di un sito di riferimento non costituivano prova del suo backend o licenza di riutilizzare codice, contenuti o marchi.

Il proprietario aveva già un sito funzionante su AlterVista, strumenti di ricerca, confronti, contenuti ed estensioni, nonché accesso alla Creator API e possibilità di utilizzare MySQL. La proposta cambiò quindi da costruzione integrale di una nuova piattaforma a integrazione progressiva di quanto esisteva: **DealFinder come unico ecosistema di shopping intelligence**, con homepage, offerte, categorie e collezioni, Search, Compare, Blog e Hub.

Il primo studio considerò stack moderni, un'architettura modulare e un eventuale CMS. La scelta effettiva del periodo fu valorizzare PHP/MySQL e le capacità dell'hosting, senza presumere l'introduzione di un server Node o una riscrittura. WordPress e altri stack rimasero possibilità da valutare. L'obiettivo commerciale era dare utilità e comprensibilità alla scoperta delle offerte, non riprodurre contenuto di terzi né divulgare la logica interna dei sistemi di acquisizione.

## 2. Integrazione delle applicazioni e maturazione del portale — 20–23 novembre

### 20–21 novembre: struttura e prime iterazioni v2.x

**Approvazione utente:** separare Compare e Blog dalla struttura del motore di ricerca e affiancarli a Hub; conservare una navigazione integrata e mantenere compatibilità con i collegamenti storici. Il disegno del portale fu centralizzato senza interrompere i moduli esistenti. Durante una verifica, l'utente confermò la funzionalità dei collegamenti, ma segnalò che l'aspetto era ancora lontano dal concept concordato.

La serie v2.x introdusse progressivamente una homepage con mosaico/slider promozionali, sezioni offerte, categorie e guide. Le richieste ricorrenti riguardarono la proporzione dei blocchi, la gerarchia visiva, il rispetto del marchio, la spaziatura verticale, immagini editoriali a pieno riquadro e tipografia leggibile. L'utente richiese esplicitamente testi e CTA in HTML anziché incorporati nelle immagini, controllo dei caroselli e immagini di formato adatto al visual approvato.

**Risultati riportati:** v2.3, v2.4 e v2.5 furono consegnate per ambiente di test, con patch e pacchetti completi. Nella v2.4 si riportarono CTA HTML, interventi sulle anteprime editoriali, controlli tastiera/touch e predisposizione del connettore ufficiale per offerte. La richiesta di importare dieci prodotti reali non fu confusa con la disponibilità effettiva: il resoconto precisò che non erano ancora state importate dieci offerte reali, che le anteprime erano illustrative e che le chiamate autenticate non erano state verificate. Non si adottò lo scraping non autorizzato. Un problema di risorse grafiche/font mancanti e diagnosi divergenti fra browser confermarono la necessità di verificare le dipendenze effettivamente installate: il recupero dei file fu riportato in modo separato dalla valutazione della loro licenza.

### 22–23 novembre: v2.8–v2.9 e Search come parte del portale

L'utente volle distinguere categorie da collezioni, evitando tassonomie ridondanti: le categorie orientano per ambito, le collezioni per temi commerciali. V2.8.8–v2.9.2 sono riportate come iterazioni di organizzazione di menu, sezioni e ricerca. Il principio fu integrare Search nel portale senza perdere strumenti consolidati né modificare inutilmente la sua identità pubblica.

L'integrazione iniziale provocò regressioni funzionali osservate dall'utente. V2.9.4 e v2.9.5 sono riportate come correzioni di ripristino; il problema non fu trattato come semplice restyling. Nelle versioni successive furono richiesti header sempre disponibile, eliminazione delle azioni obsolete, campi coerenti, filtri compatti e sidebar solo quando utile. L'invio esplicito dei filtri sostituì gli aggiornamenti non richiesti ad ogni variazione; l'assistente riportò test con risposte simulate, da non confondere con prove commerciali live.

Tra v2.9.8 e v2.9.15 fu affinata l'interazione di ricerca e confronto: coerenza di pulsanti, scala sconti leggibile, allineamento dei controlli, peso tipografico, card risultati, navigazione collapsible e separazione della CTA di confronto. L'utente accolse positivamente v2.9.15 e passò alla revisione del footer e all'integrazione di Compare sullo stesso modello. Chiese due gruppi di informazioni al posto di tre colonne ridondanti. Rimaneva il criterio di non mostrare nel frontend dettagli decisionali interni o tecnici del provider.

Un primo prompt di continuità del 23 novembre riportava, per la precedente v2.6, 1.092→723 file, centralizzazione della configurazione, razionalizzazione cache e rimozione di risorse obsolete. Sono **risultati storicamente dichiarati**, non un inventario verificato nel presente dossier. Nello stesso passaggio si documentò la difficoltà di recuperare una conversazione precedente: nacque l'esigenza di un documento unico di continuità, oltre alla necessità di ripartire sempre dai sorgenti esatti e non da una descrizione astratta.

## 3. Passaggio alla ROOT e multilingua — 24–25 novembre

Il 24 novembre, dopo il passaggio in produzione, l'utente rilevò problemi di Compare e Blog. Le release correttive v2.9.23 RC3–RC7 sono riportate come ripristino di stili, riferimenti, impaginazione, pagina di errore coerente, spaziature e sezioni multilingua. Un primo intervento su una spaziatura non risolse il problema visivo reale: gli screenshot utente motivarono un'ulteriore correzione. A seguito del ripristino, l'utente riferì che il portale sembrava funzionare e approvò la transizione alla numerazione **v3.0.0**. Dopo il caricamento dei sorgenti completi, riferì nuovamente apparente corretto funzionamento; successivamente chiese il rilascio stabile v3.0.0.

**Pianificazione approvata:** completare traduzioni integrali del Blog, ampliare la copertura NL/PL di Search e Hub e allineare la SEO delle varianti linguistiche. La famiglia v3.1.0 introdusse iterazioni sul Blog e Hub multilingue, con richiesta esplicita di paginazione in fondo come nella versione italiana, non anche in alto. Il 24 novembre l'utente chiese di considerare stabile la release col traguardo dichiarato di 25 articoli tradotti su 47. **Non significa copertura integrale di tutti gli articoli in sette lingue.** La lingua dell'interfaccia, il marketplace e la lingua dei contenuti rimasero concetti distinti.

Il 25 novembre si intervenne sul disegno delle hero di collezioni, categorie, offerte, Blog e pagina di errore. L'utente approvò il concetto di hero orizzontale più compatta, gradiente, bordo ondulato e illustrazione 3D tematica diversa per ogni pagina; chiese immagini realistiche e sfondo esterno coerente, onda superiore leggera e inferiore più evidente. Le release v3.2.1–v3.2.3 in variante RC furono riportate con pacchetti locali. L'utente tuttavia respinse più volte la resa effettiva rispetto ai mockup, compresa la seconda candidata. Il resoconto successivo distinse i mockup dalla resa prodotta dai sorgenti reali. L'ultima indicazione fu estendere la logica a tutte le pagine, senza replicare immagini e senza suffissi RC non richiesti. Il completamento dell'intero insieme non può essere dedotto dal solo mockup.

## 4. Refactoring strutturale e standard frontend — 26 novembre

L'utente osservò di avere finalmente raggiunto la base del portale desiderato e chiese una revisione globale del codice e delle risorse. Si confermò l'unica linea di sviluppo per tutte le applicazioni, evitando di frammentare le baseline; le correzioni di compatibilità dei collegamenti e della navigazione proseguirono fino alla v3.2.22, senza esporre meccanismi di affiliazione o routing riservati.

L'audit organizzò la fase **Structural Refactoring & Optimization** in tranche, distinguendo misure effettive e interventi futuri. L'utente valutò esplicitamente l'opportunità di eliminare Bootstrap, ma approvò il compromesso tra robustezza, costo di sviluppo e design proprietario: **Bootstrap ottimizzato, DealFinder UI e tecnologie web native**. Nel periodo la versione riportata di Bootstrap era 5.3.6. Asset compilati o strumenti moderni erano ammessi soltanto senza dipendenze server incompatibili con AlterVista.

| Release | Intervento riportato | Evidenza e stato nel periodo |
|---|---|---|
| v3.3.0 | Inventario, controlli e fondazione antiregressione | Tranche riportata come conclusa; non prova di assenza assoluta di regressioni. |
| v3.3.1 | Razionalizzazione architettura PHP e punti comuni | Riduzione duplicazioni, attenzione alle dipendenze e ai cicli storici. |
| v3.3.2 | Centralizzazione CSS | Riduzione dichiarata di circa 580 KB di CSS ridondante (29,47%), conservando ordine e differenze funzionali. |
| v3.3.3 | Centralizzazione JavaScript | Da 33 a 27 file, risparmio dichiarato di 23.928 byte (4,32%); compatibilità storica preservata secondo il rapporto. |
| v3.3.4 | Avvio Design System | 19 token di stile, 184 sostituzioni dichiarate equivalenti, nessuna richiesta aggiuntiva. |
| v3.3.5 | Ottimizzazione caricamento Bootstrap | Framework preservato, un caricamento non necessario eliminato; miglioramento di peso/traffico distinto dalle prestazioni reali. |

Il checkpoint v3.3.5 riportava 6/9 tranche completate e programmava v3.3.6 (asset), v3.3.7 (prestazioni, sicurezza, SEO), v3.4.0 (consolidamento). Questi sono numeri e stati storici della roadmap, non percentuali attuali. Le successive note di continuità riferiscono il completamento delle nove tranche, ma la copertura documentale non fornisce qui ogni singola patch e suo test. Nel checkpoint v3.3.5 venne esplicitato che le restrizioni del browser locale impedivano alcuni test visivi; equivalenza dei sorgenti, HTTP locale e simulazioni non erano sostituti completi.

**Regola di rilascio approvata dal committente:** in caso di rimozioni, spostamenti, ridenominazioni o riorganizzazioni, consegnare anche una build completa oltre alla patch e spiegare le operazioni necessarie; sovrascrivere una directory non elimina automaticamente file obsoleti. Conservare manifest, controlli di integrità, rollback e configurazioni operative fuori dai pacchetti pubblicabili.

## 5. Administration Center, affidabilità e continuità — 27–28 novembre

Con la famiglia v3.5 si lavorò sul centro amministrativo, monitoraggio API/cache, pannelli operativi, autenticazione e controlli di sicurezza. Il 27 novembre l'utente confermò di avere svolto la verifica prevista; le schermate furono interpretate nel resoconto come prova di installazione v3.5.0 e funzionamento in modalità di collaudo. L'attivazione avveniva gradualmente, distinguendo dati sintetici e lettura effettiva. Si riscontrò un errore nell'accesso alla lettura operativa; un hotfix fu riportato come risolutivo in quella sessione. V3.5.1 fu presentata come miglioramento della comprensibilità e dell'intelligenza operativa delle API e della cache.

**Principi emersi:** l'accesso a un marketplace non implica automaticamente accesso equivalente altrove; più credenziali non provano quote indipendenti; abilitazioni e affidabilità richiedono evidenza. La distribuzione di chiamate, le strategie interne, i contatori e le configurazioni rimangono riservati. Alla fine di questa fase il bilanciamento automatico era ancora subordinato a verifiche, non da considerare operativo.

L'evoluzione v3.5.2–v3.5.4 integrò interventi di affidabilità semantica, cache, Compare, diagnostica e autenticazione. La documentazione riporta una serie di hotfix e verifiche in laboratorio. L'utente segnalò una regressione che rendeva indisponibili funzioni pubbliche, poi confermò il ripristino del frontend il 27 novembre. Il 28 novembre dichiarò di avere installato il pacchetto completo v3.5.4, ma l'accesso amministrativo risultava ancora indisponibile: **la situazione del frontend e quella dell'Admin erano distinte**. V3.5.4 risultava baseline da diagnosticare; non si poteva concludere il collaudo dell'intero backend.

Il 28 novembre il committente chiese esplicitamente un documento di continuità. Furono riportati un primo Master Project Documentation e aggiornamenti R2/R3 che integravano, secondo il resoconto, due archivî di conversazioni precedenti e i prompt storici. I quattro documenti costituivano la memoria permanente: Master Prompt, Technical Baseline, Changelog e Roadmap. Fu formalizzata la distinzione tra decisioni storiche e funzionalità effettivamente adottate: tra gli esempi, WordPress rinviato, stack Next/React ancora valutato in quel momento, storico prezzi subordinato ad autorizzazioni e programmi esterni al perimetro non approvati. Nessuna nuova prova live derivava automaticamente dall'aggiornamento della documentazione.

La stessa giornata proseguì con la serie v3.5.6 e v3.5.7: miglioramento dell'interfaccia amministrativa, SEO ed editorialità, filtri del calendario, consolidamento della build, contrasto e coerenza delle schede. L'utente ribadì la versione PHP effettivamente disponibile su AlterVista, la compatibilità dei collegamenti storici e il consolidamento dei pacchetti. La documentazione descrive interventi e controlli locali, non pubblica dettagli di configurazione.

## 6. Serie v3.6 — editorialità, cache e qualità (28 novembre)

Il 28 novembre l'utente confermò l'installazione pulita di **v3.6.0**. La famiglia v3.6.1 gestì il Blog multilingua, le funzioni del centro amministrativo e l'editor; l'assistente riportò il collaudo delle schermate di v3.6.1 installata, ma l'utente segnalò la funzione immagini editoriali poco evidente. Con un eventuale CMS futuro ancora incerto, l'utente preferì evitare una pesante riscrittura dell'editor. Le normali operazioni editoriali dovevano avere una UX proporzionata; sicurezza e protezione degli interventi critici non dovevano essere indebolite. V3.6.2 fu riportata come editor leggero e stabilizzazione.

| Release | Evoluzione riportata | Stato documentato |
|---|---|---|
| v3.6.3 | Performance e cache, riduzione delle operazioni ridondanti | Rapporto locale e osservazione dichiarata della versione installata; monitoraggio ulteriore necessario. |
| v3.6.4 | Analisi multilivello dell'efficienza della cache | Candidata sviluppata; non prova di risparmi commerciali misurati indipendentemente. |
| v3.6.5 | Core Web Vitals e priorità di caricamento delle risorse senza cambiamenti al design | Il resoconto del 28 novembre rilevò il footer della versione 3.6.5 su più pagine pubbliche. |
| v3.6.6 | Performance delle copertine editoriali, consolidamento | Sorgenti e Master Project Documentation R8 riportati pronti; la v3.6.5 rimaneva la baseline pubblica osservata. Non si equipara la preparazione alla produzione. |

La roadmap della fine di questa fase indicava come prossimo lavoro la personalizzazione avanzata del portale e il consolidamento dei controlli di qualità. L'utente richiese documentazione completa e una build di riferimento per passare alla nuova conversazione. I test locali riportati per ogni tranche erano prove storiche, non una certificazione permanente.

## 7. Personalizzazione e prime evoluzioni v3.7 — 30 novembre

Il 30 novembre si consolidarono le funzionalità di personalizzazione grafica e promozionale. La famiglia v3.7.0, attraverso iterazioni e correzioni, introdusse secondo i rapporti un editor di creatività più coerente, anteprima visuale, identità stabili delle aree promozionali, rotazione indipendente dei caroselli e catalogo delle composizioni. L'utente chiese che tecnologie di scorrimento e controlli delle hero condividessero lo stesso linguaggio visivo e funzionale, e che le creatività potessero variare senza confondere le aree. Non sono descritti criteri operativi interni o logiche riservate.

Il committente indicò di sostituire i suffissi hotfix con una numerazione progressiva della release: **v3.7.0.1** e successive. V3.7.0.1 fu presentata come avvio del Promotion Studio e uniformazione dei controlli hero. Una ricorrente difficoltà di estrazione degli ZIP su AlterVista portò a una diagnosi riferita ai metadati degli archivi; l'utente confermò positivamente la soluzione. Divenne una regola permanente distribuire ZIP compatibili con l'ambiente di destinazione e controllarne integrità e percorsi.

V3.7.0.2 fu riportata come primo lotto del restyling editoriale premium del Blog: immagini di copertina realistiche e nitide, proporzioni coerenti, niente sfocature artificiali, inclusi gli articoli programmati su esplicita richiesta. Non è documentata qui l'accettazione finale di tutto il lotto. Il desiderio del committente era proseguire con qualità visuale, usabilità, prestazioni ed indicizzazione, osservando le buone pratiche delle piattaforme di riferimento senza copiarne gli asset.

## 8. Decisioni trasversali che definiscono questa era

- **Una sola linea tecnica di sviluppo:** app integrate, configurazione univoca, moduli distinti, compatibilità degli URL, evitare spostamenti e rimozioni senza inventario delle dipendenze.
- **Qualità, non solo simulazione:** mockup e schermate sono criteri di giudizio, ma non equivalgono a rendering del codice o installazione. Correggere le discrepanze osservate e distinguere test statici, HTTP, simulati, browser e collaudo del committente.
- **Evoluzione senza riscritture inutili:** continuare con PHP/MySQL su hosting disponibile, Bootstrap e componenti proprietari dove rispettano gli obiettivi; build offline per strumenti moderni ove utile. Decisioni successive su nuovi stack appartengono ad altre epoche.
- **Coerenza UX:** navigazione e footer condivisi, hero e caroselli coerenti e accessibili, ricerca e confronto integrati, tassonomie non ridondanti, esplicito invio delle modifiche che richiedono elaborazione.
- **Dati commerciali affidabili:** usare fonti autorizzate, separare esempi sintetici da risultati reali, non inventare disponibilità/prezzi, evitare richieste inutili e rispettare le condizioni di licenza. Dati riservati e materiali di terzi restano fuori dal repository pubblico.
- **Multilingua e SEO:** lingua/interfaccia, mercato e contenuti distinti; mantenere indicizzazione e compatibilità storica, evitare promesse di ranking non provate.
- **Sicurezza e amministrazione:** separare sito pubblico e gestione operativa, distinguere demo e dati reali, proteggere le operazioni, verificare gli incidenti prima della riabilitazione.
- **Tracciabilità:** versione progressiva, manifest e checksum, pacchetti e rollback, prove riproducibili, configurazioni e segreti esclusi; mantenere documentazione, baseline e roadmap aggiornate. Le prove locali non autorizzano automaticamente un deploy.
- **Continuità del progetto:** documentare decisioni, correzioni, risultati e limiti ad ogni cambio di contesto. Un requisito storico resta una decisione storica, non istruzione operativa corrente.

## 9. Confini della ricostruzione

Le conversazioni disponibili e i loro riepiloghi di continuità non forniscono in ogni caso l'intera serie di file di rilascio, né tutte le immagini, né i dati dei test. Sono riportati gli stati e i passaggi sostanziali comprovati dal periodo, esplicitando i limiti. Le versioni candidate, le verifiche riportate dall'assistente, le conferme dell'utente e i piani rimangono separati. La roadmap del periodo non sostituisce le decisioni e gli stati più recenti descritti nei capitoli successivi.


