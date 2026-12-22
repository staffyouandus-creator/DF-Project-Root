# Consolidamento e replatform progressiva (v3.7.12–v3.7.38)

## Contesto e criteri di lettura

Questa fase ha trasformato DealFinder da un portale con componenti PHP/MySQL in consolidamento e un laboratorio React separato a un’architettura ibrida nella quale parti delle pagine originali sono generate da Next.js. L’obiettivo non era sostituire il sito con un prototipo, ma migrare la tecnologia salvaguardando il portale operativo.

La ricostruzione deriva dai checkpoint e dai collaudi riferiti durante lo sviluppo. Una **conferma operativa** indica un riscontro esplicito del committente sulla release installata; un **collaudo riportato** indica un risultato riferito nel percorso di sviluppo, non una nuova esecuzione indipendente dei test; un **piano** indica un’attività prevista, non necessariamente realizzata. I numeri dei test sono storici e relativi alle suite di quel momento, non statistiche di traffico o prestazioni del sito attuale.

## 1. Baseline e disciplina di rilascio (v3.7.12–v3.7.14)

La v3.7.12 fu confermata come baseline funzionante. Erano già presenti l’autorità MySQL per diversi domini applicativi, il backend PHP, la gestione amministrativa e un laboratorio React/Next.js. Il lavoro sulla v3.7.13 doveva proseguire senza alterare il frontend esistente, mantenendo prodotti, localizzazione, SEO, sicurezza e compatibilità con l’hosting PHP.

Il collaudo venne inizialmente ostacolato dall’infrastruttura CI: job non assegnati a runner non furono equiparati a test falliti sul codice. Per continuare a utilizzare i runner standard senza costi di esecuzione aggiuntivi, il committente autorizzò allora la visibilità pubblica del repository di sviluppo preservando branch e cronologia. Questa scelta storica non costituisce un’autorizzazione generale a rendere pubblici altri sorgenti o dati riservati.

La v3.7.13 consolidò il percorso PHP/MySQL, i contratti applicativi, il Vault e lo sviluppo del catalogo Next.js in laboratorio. Furono riportati collaudi HTTP su 749 pagine e confronti grafici desktop/mobile. Un problema di confezionamento separato dai test applicativi fu risolto prima della consegna. Il committente confermò poi la v3.7.13 funzionante. Il programma venne formalmente riordinato: completare in sequenza architettura, persistenza, sicurezza, backend/CMS, servizi/API e QA prima di impegnare altre risorse nel replatform.

Con la v3.7.14 si ampliò il censimento di sorgenti e persistenze, distinguendo gli indicatori di scrittura dalle autorità effettivamente operative. Furono riportate verifiche dello schema installato e dei domini già consolidati. La suite Newsletter coprì iscrizione/disiscrizione, duplicati, revoca del consenso, esportazione e rollback; 19 verifiche di laboratorio furono riportate positivamente. La release cumulativa fu consegnata dopo i gate CI e confermata dal committente. Le percentuali di avanzamento usate all’epoca erano stime orientative, non misure automatiche del completamento.

## 2. Persistenze e manutenzione controllata (v3.7.15–v3.7.17)

La v3.7.15 completò la migrazione operativa del Vault delle credenziali API verso una persistenza cifrata e autorevole in MySQL. La procedura separò preparazione, verifica di equivalenza, attivazione e rollback controllato. I test riportati includono 54 verifiche del Vault e 78 del pannello Admin; il committente confermò prima la patch e poi il funzionamento dopo la migrazione. Le credenziali e il materiale crittografico restano fuori da questa documentazione.

La v3.7.16 introdusse la riconciliazione dei residui e la pulizia controllata delle sole copie obsolete accertate, separando lettura, anteprima e operazione esplicita. Furono preservati i componenti di sicurezza, coordinamento, recupero e le autorità effettive: presenza di file legacy non significa automaticamente che siano cancellabili. Il lavoro incluse prevenzione dell’accumulo dei lock e rollback. La certificazione riportata comprendeva 749/749 pagine pubbliche, 18/18 confronti desktop/mobile, 522 controlli PHP 8.0, 99 verifiche Admin e sicurezza. Durante l’installazione Search e Compare apparvero temporaneamente non operativi; il committente identificò una pausa di manutenzione rimasta attiva, non un difetto delle due applicazioni.

La v3.7.17 introdusse una gestione esplicita e controllata del ripristino dell’operatività, evitando la rimozione automatica delle protezioni durante una manutenzione non ancora conclusa. Il committente confermò il funzionamento generale; non risultò però dimostrato in modo indipendente il drenaggio di tutti i processi esterni durante l’installazione. Le verifiche successive ribadirono la distinzione tra una dichiarazione di manutenzione e uno stato effettivamente verificato del sistema.

## 3. Regressione commerciale, diagnosi e recupero (v3.7.18–v3.7.22)

La v3.7.18 mirava alla standardizzazione del pannello Admin: maggiore coerenza di navigazione, azioni e configurazioni, layout adattivi e nessun cambiamento grafico delle pagine pubbliche. Il committente segnalò però che il risultato grafico non corrispondeva alle richieste e soprattutto che le offerte non risultavano più disponibili. La release non fu considerata pienamente accettata sulla sola base dei test automatici.

Le successive v3.7.19 e v3.7.20 furono tentativi di ripristinare il percorso di pubblicazione degli snapshot. L’audit della versione effettivamente installata distinse acquisizione dei dati, validazione, ammissione alla scrittura, persistenza SQL e lettura nel frontend. Il successo delle richieste al provider non implicava che i prodotti fossero visibili. Emersero problemi di pubblicazione, dati scaduti e discontinuità diagnostiche; una correzione di autorizzazione circoscritta non risolse l’intera regressione. Il committente confermò che i prodotti continuavano a mancare.

La candidata v3.7.21 conteneva una correzione del ciclo applicativo, ma un’incongruenza nel manifest la rendeva inaffidabile come release identificata. Fu conservata per audit e non considerata una baseline accettata. I kit di continuità permisero di trasferire le evidenze senza ripetere interventi o alterare dati e protezioni.

La v3.7.22 affrontò il difetto analogo nel ciclo di inizializzazione. Il principio generale consolidato fu che una normale manutenzione dello storico non deve rendere inutilizzabile un’autorità corrente già verificata. Dopo l’installazione il committente confermò la ricomparsa dei prodotti e il ripristino di Search e Compare; l’assistente riportò inoltre riscontri di nuove scritture valide. Fu quindi ripresa la roadmap sulla baseline v3.7.22. Questo passaggio evidenzia perché un collaudo tecnico positivo va integrato con un collaudo funzionale in produzione, evitando di confondere indizi, ipotesi e cause confermate.

## 4. Standardizzazione Admin (v3.7.23–v3.7.28)

Il miglioramento dell’interfaccia amministrativa venne mantenuto separato dal motore commerciale appena ripristinato. La v3.7.23 fu impostata come tranche di standardizzazione Admin, senza riaprire il backend. Le richieste successive portarono a una dashboard più compatta, griglie responsive, versioni applicative in una card, navigazione più coerente delle configurazioni e azioni meglio collocate.

La v3.7.24 sviluppò la dashboard a cinque colonne desktop e una navigazione uniforme. La v3.7.25 introdusse ulteriori refinements, ma il committente segnalò una difformità tra i layout previsti e quelli effettivamente visualizzati. La v3.7.26 corresse la regressione di presentazione: dashboard a cinque colonne, versioni su due colonne e panoramica delle configurazioni a griglia. Il committente confermò il miglioramento e la ripresa della roadmap.

La v3.7.27 proseguì il consolidamento della conservazione delle evidenze amministrative e fu confermata funzionante. Su richiesta del committente, la v3.7.28 uniformò la presentazione di date e orari al formato europeo, con fuso di visualizzazione locale coerente e senza cambiare la rappresentazione persistente o i contratti API. Anche questa release fu riconosciuta come baseline operativa.

## 5. Integrità delle autorità e chiusura del backend (v3.7.29–v3.7.31)

La v3.7.29 introdusse un registro durevole di ricevute di riconciliazione per le autorità MySQL. La migrazione additiva fu preventivamente verificata, accompagnata da backup e collaudo successivo. Vennero inizializzati cinque checkpoint, distinti dalle transizioni storiche non ricostruite. Nelle prime verifiche furono controllati struttura e collegamenti del registro; il ricalcolo crittografico effettivo venne completato in seguito. Le ricevute non erano una certificazione autonoma del funzionamento commerciale.

Dopo l’installazione, furono segnalati problemi di navigazione e disponibilità del pannello Admin, quindi una nuova regressione del catalogo. La v3.7.30 corresse il flusso amministrativo e il versionamento stabile. La ripresa operativa avvenne dopo il ripristino di un requisito d’integrità obbligatorio e la riapertura controllata: il committente confermò il ritorno di prodotti, Search, Compare e statistiche Admin. Venne successivamente riportato il controllo crittografico completo dei cinque checkpoint e la verifica applicativa del registro. Il principio emerso è la necessità di preservare i controlli d’integrità e di non confondere la loro presenza con un blocco temporaneo dei writer.

La v3.7.31 consolidò la separazione fra consultazione e scrittura, le proiezioni in sola lettura, la protezione dei writer residui, le verifiche di configurazioni, CMS, SEO, Newsletter, servizi commerciali e Vault. Fu corretta anche una criticità legata alla coerenza delle osservazioni dopo il rollback di una transazione. La certificazione usò fixture isolate e test reali MySQL/HTTP; i limiti dell’ambiente impedirono temporaneamente alcune prove e non furono presentati come risultati verdi. Il committente richiese espressamente di congelare il perimetro, evitare checkpoint intermedi e concentrarsi sulla conclusione del backend.

Venne istituito un laboratorio QA pubblico distinto dal repository di sviluppo per sfruttare CI standard gratuita con fixture sintetiche e protezione degli input riservati. Il committente autorizzò la creazione del laboratorio; furono riportati 80/80 test iniziali, oltre ai collaudi transazionali e comparativi, e la v3.7.31 fu confermata funzionante. Il consolidamento del backend venne considerato concluso ai fini della roadmap congelata, senza riaprire verifiche già passate salvo regressioni effettive. Non tutte le verifiche specifiche delle attività pianificate esterne erano documentate separatamente.

## 6. Replatform progressiva: static export e integrazione ibrida (v3.7.32–v3.7.38)

Nel passaggio alla macrofase 4, il committente ribadì il vincolo decisivo: prima migrazione tecnologica, poi aggiornamento del design. Il frontend visibile, i layout, la navigazione, le immagini, i componenti, il responsive, i CSS e la SEO dovevano rimanere invariati salvo esplicita richiesta. Non si presumeva lo stack tecnologico dei siti d’ispirazione grafica.

Il modello adottato mantenne PHP/MySQL per backend, funzioni commerciali e dati effettivi. React/Next.js e TypeScript produssero progressivamente le porzioni statiche o i componenti già esistenti, con parità del markup e fallback PHP in caso di artefatto mancante, incompatibile o non validato. Il processo di rilascio doveva verificare non soltanto il rendering di fallback, ma l’attivazione reale del nuovo percorso. Immagini, layout, prezzi e disponibilità non furono inventati per simulare il risultato del portale.

| Release | Evoluzione | Evidenza storica |
|---|---|---|
| v3.7.32 | Primo componente React della homepage, griglia delle categorie popolari, conservando il markup originale. | Conferma operativa del committente. |
| v3.7.33 | Estensione del rendering React a categorie, collezioni e guide mantenendo la struttura PHP e la parità DOM. | 28/28 test browser, 10/10 integrazione PHP, 7/7 lingue riportati; release confermata. |
| v3.7.34 | Migrazione reale dell’indice categorie tramite export Next.js, non semplice prototipo. | 7 varianti, 7/7 parità DOM, 21 confronti grafici e DOM/SEO riportati su tre viewport. Il committente confermò il funzionamento e richiese una riduzione del peso tipografico. |
| v3.7.35 | Migrazione dell’indice collezioni, preservando il precedente indice categorie; correzione tipografica concordata. | 14 varianti statiche complessive e 20 test di integrazione PHP riportati; confermata dopo riscontro visivo, con normale riserva sui controlli dei collegamenti. |
| v3.7.36 | Migrazione delle pagine di dettaglio delle collezioni a partire da modelli PHP reali, mantenendo PHP per contenuti dinamici e commerciali. | 196/196 export e confronti DOM riportati; dopo un problema Admin, hotfix accettato esplicitamente dal committente. |
| v3.7.37 | Migrazione del dettaglio delle categorie, mantenendo attive le collezioni già migrate e la correzione Admin. | 36 categorie in sette varianti, 252 export; 196 varianti collezioni preservate. User acceptance esplicita dopo installazione. |
| v3.7.38 | Migrazione delle strutture editoriali di Offerte e della raccolta stagionale; preservazione degli altri percorsi, delle offerte dinamiche, dei collegamenti e del fallback. | 14 nuove varianti, 448 precedenti preservate (462 complessive); 42/42 parità renderer, 14/14 fallback su bundle corrotto, 18/18 confronti grafici riportati. Conferma finale del committente. |

Il passaggio al vero static export richiese più di una build: timeout npm e assenza di toolchain impedirono temporaneamente la certificazione di alcuni percorsi. Non furono equiparati a test superati. I checkpoint e una toolchain verificata furono riutilizzati per compilare le varianti effettive; il laboratorio pubblico mantenne distinti gli esempi sintetici dai modelli effettivi conservati in ambiente riservato. L’archiviazione di una baseline sanificata facilitò la riproducibilità senza richiedere ogni volta una copia del sito.

La v3.7.36 evidenziò inoltre una regressione amministrativa indipendente dall’export Next.js: un validatore storico del registro dei componenti non era adeguato alla crescita dell’applicazione. Un hotfix circoscritto fu confermato dal committente, e la non regressione Admin venne mantenuta fra i gate delle release successive.

## 7. Roadmap congelata al passaggio alla v3.7.39

Al termine della v3.7.38 il progetto aveva una baseline operativa nuovamente confermata. La roadmap consegnata al checkpoint successivo era deliberatamente più breve di quella utilizzata durante il consolidamento:

1. Sviluppo v3.7.31 — concluso.
2. Collaudo e installazione — conclusi.
3. Consolidamento definitivo del backend — concluso ai fini della roadmap.
4. Replatform Next.js — da completare sui percorsi e componenti residui della homepage, Search, Compare, Blog e Hub.
5. Frontend definitivo — evoluzione grafica e UX secondo un riferimento di design approvato, solo dopo la migrazione tecnologica.
6. Collaudo complessivo e conclusione del progetto.

Questi sono gli obiettivi storici definiti alla v3.7.38; non anticipano né certificano le release successive. Le regole di continuità erano: raggruppare gli interventi compatibili, non alterare il sito in produzione per collaudi di laboratorio, non ripetere verifiche già concluse, preparare patch cumulative incrementali con manifest, checksum e rollback, e mantenere sorgenti, evidenze, artefatti installabili e ambienti di test chiaramente separati.
