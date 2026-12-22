# 02 — Consolidamento editoriale, architettura e storage

**Periodo storico: 30 novembre – 6 dicembre 2026**  
**Linea di sviluppo: v3.7.0.2–v3.7.10.6 (checkpoint sperimentale 6E.3A)**

Questo capitolo ricostruisce il percorso storico dalle prime attività di consolidamento della serie 3.7 fino alla preparazione della migrazione autorevole verso MySQL. Le versioni storiche non rappresentano istruzioni di installazione attuali. Distinguiamo: **rilascio candidato** (sviluppo riferito e collaudo locale), **riscontro operativo positivo** (conferma dell'utente o documentazione del collaudo ricevuta all'epoca) e **lavoro pianificato/staging** (nessuna installazione attestata). Le verifiche numeriche citate sono risultati riferiti nei checkpoint dell'epoca, non nuovi collaudi eseguiti per scrivere questa storia.

## 1. Stabilizzazione e qualità editoriale — v3.7.0.2–v3.7.0.25

Il progetto editoriale veniva portato avanti parallelamente allo sviluppo del portale e alla manutenzione del codice. All'inizio di questa fase, la segnalazione della scomparsa del Blog e di un errore HTTP 500 dopo la v3.7.0.2 impose di sospendere il lavoro editoriale. Anche il primo rollback non ripristinò la pagina. La diagnosi fu quindi ricondotta a una dipendenza PHP non disponibile anziché a ulteriori modifiche casuali: il successivo ripristino fu confermato dall'utente, che autorizzò la ripresa del lavoro.

- Standard editoriale concordato: testi approfonditi, verificabili, con obiettivo di 1.200–1.500 parole di corpo per articolo; date di pubblicazione preservate, distinzione tra guide, confronti, approfondimenti, recensioni e notizie. Non imporre una checklist in chiusura quando sono più adatte conclusioni o considerazioni finali.
- Standard grafico: hero coerenti con il soggetto trattato, resa 3D di alta qualità e fondo trasparente quando appropriato, cover editoriali distinte dalle hero, asset responsive e social, rispetto delle proporzioni e della stabilità del layout.
- Dalle revisioni incrementali del lotto 2B si passò alla numerazione progressiva senza suffissi di lotto (dalla v3.7.0.4). Il lavoro fu aggregato prima in blocchi da cinque articoli e successivamente, su richiesta, da dieci, mantenendo le procedure di verifica.
- Il checkpoint v3.7.0.19 riferiva 60/70 articoli revisionati sul piano testuale; il restyling grafico era molto più indietro e non fu presentato come terminato. La v3.7.0.20 e la .21 chiusero la prima passata; la .22 incluse adeguamenti di copertine e l'audit segnalato dal titolare.
- Tra .23 e .25 si affrontò sistematicamente il riallineamento dei testi più brevi. Nella .24 furono riviste le chiusure di tutti i settanta articoli italiani. La .25 riportò il raggiungimento del target testuale per 70/70 articoli, con mantenimento delle date e 115 verifiche architetturali superate. La grafica residua e parte del lavoro multilingua erano ancora aperti.

**Lezione:** una build editoriale non equivale a completamento grafico o linguistico. Le successive verifiche avrebbero dovuto includere cover, cache degli asset, responsive, metadati social, accessibilità, SEO delle immagini e stabilità del layout, preservando gli override del proprietario. Il checkpoint .25 fu accompagnato da una ROOT locale destinata al QA, non da un backup live.

## 2. Riduzione della ROOT e uniformità del portale — v3.7.0.26–v3.7.0.45

Il restyling grafico proseguì tra .26 e .28. La .28 cumulativa conteneva soltanto il lavoro terminato e verificato; le immagini ancora in corso furono esplicitamente escluse. Su decisione dell'utente, la priorità passò poi al **progetto di snellimento e pulizia della ROOT**, lasciando sospesa la parte grafica editoriale residua.

### Pulizia come migrazione conservativa, non cancellazione indiscriminata

L'audit individuò documenti storici, bozze e immagini sostituite che non erano semplicemente duplicati. Il criterio scelto fu l'utilizzo effettivo, verificando riferimenti, compatibilità, redirect e possibili dipendenze operative; i file esclusi furono prima conservati separatamente. Tra .29 e .30 vennero affrontati i riferimenti responsive e la cache degli asset versionati, l'archiviazione della documentazione storica e il consolidamento dei registri.

La v3.7.0.31 fu consegnata come **ROOT completa ottimizzata candidata**, su richiesta esplicita, anziché come catena di patch da installare separatamente. Il confronto storico riferiva 397 file obsoleti rimossi, riduzione netta di circa 10,85 MB (15,26%), 1.476 file applicativi verificati tramite SHA-256 e 1.061/1.061 confronti di rendering PHP superati. Non fu una prova di equivalenza integrale del runtime reale: rimanevano da verificare personalizzazioni amministrative, operazioni pianificate, integrazioni esterne e hosting.

### Homepage, editor promozionale e pagine catalogo

Tra .32 e .43 furono affrontate diverse richieste UI/UX: ripristino di elementi del mosaico homepage, creatività HERO indipendenti, selezione di categorie e collezioni per le varianti prodotto, titoli dinamici, gradienti, regolazione della CTA, visualizzazione coerente di prezzo e sconto, anteprime amministrative e qualità delle immagini. Le impostazioni furono organizzate in griglie compatte, con anteprima affiancata e controlli uniformi; in particolare l'editor passò a quattro colonne quando lo spazio lo consentiva. Vennero corretti problemi di allineamento e leggibilità degli elementi grafici.

La sezione stagionale Natale seguì lo stesso linguaggio visivo delle altre pagine: creatività dedicata, collocazione nell'area in evidenza delle collezioni, stato vuoto illustrato con adeguata azione di navigazione e risultati alternativi pertinenti. La v3.7.0.45 estese il principio delle alternative tematiche alle pagine di categorie e collezioni con pochi o nessun prodotto, mantenendo la distinzione tra assortimento principale e risultati integrativi. La selezione commerciale vera e propria rimane un dettaglio operativo privato.

Nel checkpoint .45 furono riferiti 569/569 asserzioni PHP, 462/462 combinazioni catalogo multilingua, 74/74 controlli Chromium e verifiche di sintassi/decodifica degli asset. Ancora una volta, non risultava un collaudo integrale autenticato sul server o delle chiamate reali ai servizi commerciali. Sul Blog venivano indicati 70 testi completati ma soltanto 12/70 articoli approvati anche sul piano grafico; il lavoro rimanente non fu cancellato né dichiarato concluso.

## 3. Editor compatto, card prodotto e internazionalizzazione — v3.7.0.46–v3.7.0.56

La linea .46–.49 introdusse una configurazione promozionale più densa ma leggibile: descrizioni accessibili, azioni esplicite, anteprime ridimensionabili, presentazione dei media più coerente e correzione di regressioni negli input immagine e CTA. La .50–.53 perfezionò le card prodotto e i controlli grafici: badge di sconto, spostamenti e allineamenti, valutazioni e numero di recensioni, coerenza dei pulsanti e correzione dei countdown anomali. Le opzioni globali e quelle localizzate dovevano rimanere distinte; le variazioni grafiche non dovevano cambiare la funzione del pulsante.

A partire dalla .54 si riprese il problema delle pagine stagionali vuote. Fu richiesta e sviluppata una più stretta coerenza tra lingua scelta e marketplace di navigazione, riconoscendo che l'esperienza internazionale riguarda anche la disponibilità e pertinenza del catalogo, non soltanto la traduzione delle etichette. Nelle versioni .55 e .56 si aggiunse diagnostica dedicata, senza confondere assenza di dati validi con indisponibilità permanente della pagina.

La v3.7.0.56 ricevette un primo riscontro operativo positivo dal titolare. Fu consolidata come checkpoint locale e fornita, su richiesta, anche come build applicativa completa. Il riscontro era preliminare: la distribuzione su tutti i marketplace e la persistenza del popolamento dovevano ancora essere osservate.

## 4. Regressioni commerciali e ritorno alla baseline — v3.7.0.57–v3.7.0.64

Tra .57 e .61 l'obiettivo era migliorare disponibilità, pertinenza e osservabilità commerciale, senza rendere visibili offerte non verificate o aumentare indiscriminatamente il consumo dei servizi esterni.

- La .57 riportò miglioramenti nelle osservazioni live, ma non una soluzione uniforme su tutti i marketplace.
- Le .58 e .59 approfondirono la diagnostica e il rapporto tra freschezza dei dati, cache e limiti di servizio. Il titolare segnalò però che nella .59 il problema delle pagine vuote si era esteso al catalogo interno.
- La .60 aggiunse strumenti di osservabilità; introdusse anche una regressione amministrativa quando il relativo modulo non trovava un'inizializzazione richiesta. L'hotfix .61 ripristinò l'accesso secondo il PDF ricevuto. Ciò non risolveva, da solo, l'anomalia commerciale. Il checkpoint .61 riferiva verifiche locali ampie, incluse 29/29 suite di antiregressione, 462 combinazioni di rendering e controlli mirati al backend.
- Di fronte al mancato ripristino generalizzato, l'utente effettuò esplicitamente il ritorno alla .56. Il nuovo confronto mostrò la ripresa di molte pagine; le modifiche successive non furono quindi riapplicate indiscriminatamente.
- Tra .62 e .63 si lavorò nuovamente sul popolamento pertinente delle collezioni, sull'adattabilità operativa dei limiti locali e sulla personalizzazione dei testi delle card. La documentazione dell'epoca riportò il ripristino delle griglie stagionali nella .63, adottata come base della .64.
- La .64 integrò l'attivazione/disattivazione individuale delle creatività senza eliminarle, la personalizzazione dei pulsanti nella griglia grafica e strumenti di adattamento e punto focale dei media.

**Decisione di metodo:** conservare la baseline funzionante, distinguere un singolo esito positivo dalla stabilità generale, non alterare contemporaneamente cache, configurazione e sorgente senza evidenze, mantenere la validazione delle informazioni commerciali ed evitare scorciatoie che sacrifichino concorrenza o sicurezza.

## 5. Dynamic Promotion Studio e Administration Center — v3.7.0.65–v3.7.0.97

### Iterazione del Dynamic Promotion Studio (.65–.79)

La .65 presentò lo Studio come ambiente professionale di configurazione delle creatività: navigazione dedicata, barra delle modifiche, anteprima, gestione dei media e comandi di attivazione. Furono conservate build recuperabili, perché l'utente voleva poter tornare alla disposizione precedente.

Il percorso non fu lineare. La prima proposta .66 fu respinta; negli sviluppi successivi si chiarì il riferimento visuale desiderato: mantenere la disposizione approvata della .65/.66, raggruppando soltanto i controlli dello stesso elemento, con coerenza semantica delle icone. Alcune prove intermedie di navigazione e accorpamento non furono accettate integralmente. Nelle .68–.74 si recuperò selettivamente il raggruppamento dei controlli, preservando stile e colori, anteprima a scala nativa con adattamento allo spazio e posizionamento durante lo scorrimento. L'utente confermò di avere finalmente raggiunto il risultato desiderato. Seguì l'estensione delle stesse logiche al Portal Configuration Manager (.75–.76), con modalità di modifica, ripristino, annullamento e aiuti coerenti, poi la rifinitura di anteprima e catalogo delle creatività (.77–.79).

### Consistenza trasversale dell'Admin (.80–.89)

La .80 e la .81 tentarono di estendere l'ambiente compatto alle altre sezioni, ma il titolare non vide le modifiche. La causa fu ricondotta alla distribuzione degli asset amministrativi; la correzione .82 ricevette conferma esplicita di funzionamento. La .83 consolidò il workspace Blog, anch'essa confermata funzionante dall'utente, e il lavoro proseguì su:

- API & Cache: spazio di lavoro unificato e diagnostica più leggibile (.84–.85).
- Dashboard e Newsletter: gruppi compatti e consistenti (.86).
- SEO Intelligence (.87), Sistema e Sicurezza (.88).
- Audit di obsolescenze amministrative e pulizia controllata (.89), conservando i componenti ancora necessari.

Il principio era uniformare le nove sezioni senza eliminare o indebolire le funzioni amministrative, i controlli di sicurezza o le personalizzazioni.

### Componenti condivisi, navigazione e dati (.90–.97)

La .90–.94 consolidò mega-menu, terminologia «Offerte per collezioni» e «Offerte per categorie», toolbar condivise, componenti riutilizzati e iconografia. La .95 approfondì l'audit delle dipendenze pubbliche e l'ottimizzazione degli asset. La .96 separò i componenti grafici riusabili dai singoli template; la .97 iniziò una separazione concreta tra preparazione dei dati e rendering HTML. Fu corretta anche una regressione multilingua che poteva mostrare contenuti editoriali in una lingua non richiesta.

Il checkpoint .97 riferiva 1.534 controlli locali superati, tra cui 504/504 combinazioni di card con HTML identico e verifiche nelle sette lingue. Non vi furono in quel collaudo chiamate esterne o operazioni autenticate live. Questa separazione costituiva la base per la futura sperimentazione di TypeScript, React e Next.js, non ancora un replatform completato.

## 6. Dalla separazione dei dati alla cache MySQL — v3.7.0.98–v3.7.9

La roadmap tecnica originaria, riesaminata in questa fase, prevedeva dopo l'unificazione dei componenti:

1. Separazione tra presentazione e dati, compresi HERO e promozioni dinamiche (.98).
2. Standardizzazione delle interfacce dati (.99) e consolidamento delle dipendenze (.1).
3. Predisposizione architetturale e prototipazione Next.js, implementando una convivenza progressiva tra il renderer corrente e la nuova superficie.
4. Collaudi prestazionali, SEO, comparazione visuale e verifica delle regressioni prima di sostituire i renderer pubblici.

Su richiesta dell'utente, la numerazione passò direttamente dalla v3.7.0.99 alla v3.7.1. Emersero contemporaneamente le difficoltà dovute alla proliferazione dei file di cache. Furono introdotti inventario, contratti dati e manutenzione automatica controllata (.2–.4), preservando i dati e gli stati operativi necessari al corretto funzionamento. Non si autorizzò lo svuotamento integrale della cache.

La v3.7.5 affrontò la normalizzazione della nomenclatura SQL, rimuovendo riferimenti a precedenti ambienti di test solo dopo l'analisi delle dipendenze. I riscontri documentati in .6 indicarono una rinomina riuscita con conservazione dei record e delle relazioni; la manutenzione automatica del database e la leggibilità della dashboard furono mantenute. La .6 predispose lo storage MySQL della cache, la .7 trasferì gli snapshot in modo controllato, la .8 introdusse il percorso progressivo di copia/lettura e ne ottenne un primo riscontro operativo. La .9 estese la migrazione agli stati operativi.

Il checkpoint .9 ricostruì localmente 1.488/1.488 file con hash corrispondenti. L'importazione degli stati operativi era iniziata ma non conclusa; il file system rimaneva ancora autorevole. Copiare un dato nel database non significa promuoverlo automaticamente a fonte autorevole.

## 7. Migrazione accompagnata e checkpoint staging — v3.7.10–v3.7.10.6

La serie v3.7.10 proseguì il percorso guidato di verifica, sincronizzazione e collaudo dei sistemi di storage e concorrenza. La .10.3, a cui si aggiunsero strumenti visivi e diagnostici, fu dichiarata installata dal titolare. Successivamente la .10.4 rese disponibili nuovi strumenti di monitoraggio. Le verifiche SQL e operative documentarono la parità al momento dei confronti e la ripresa delle scritture, distinguendo gli eventuali disallineamenti transitori dalle divergenze effettive. Vennero quindi collaudati prima il mirror degli snapshot, poi il mirror degli stati operativi.

La v3.7.10.5 introdusse un repository SQL autorevole **come componente predisposto** (fase B2a). Il titolare confermò esplicitamente l'installazione; il componente non venne però collegato automaticamente al frontend e il passaggio definitivo allo storage SQL non era autorizzato. Il checkpoint successivo documentò un primo collaudo positivo della concorrenza MySQL e del monitoraggio, senza equipararlo a un benchmark completo.

### Sviluppo cumulativo in staging: v3.7.10.6

Dalla baseline .10.5 partì la fase B2b: integrazione progressiva dei componenti in una copia di sviluppo, preservando l'ambiente operativo. La sequenza pianificata e realizzata in staging fino al checkpoint qui considerato comprendeva:

| Tranche | Ambito storico |
|---|---|
| 1–2A–2B | Predisposizione dei contratti e delle transizioni, gestione degli stati operativi e coordinamento del catalogo |
| 3A–3B | Integrazione dei confini applicativi, propagazione del contesto, isolamento e gestione degli errori |
| 4A–4B | Completamento dell'integrazione progressiva dei percorsi operativi, mantenendo la compatibilità |
| 5A–5B–5C | Separazione concettuale degli stati e della concorrenza, preparazione e verifica delle corrispondenze SQL e del mirror |
| 6A–6B | Prima integrazione commerciale della Homepage, poi categorie e alternative |
| 6C.1–6C.2–6C.3 | Collezioni locali e internazionali, stagionalità e alternative correlate |
| 6D | Estensione alle altre superfici commerciali e verifiche multirotta |
| 6E.1–6E.2–6E.3A | Lifecycle delle pagine commerciali e degli snapshot; prima integrazione del confine di storage e della Homepage |

L'utente dichiarò di non aver installato nessuna tranche e di voler attendere una patch cumulativa. La produzione rimase quindi sulla v3.7.10.5, senza cancellazioni della cache o attivazioni automatiche. Al checkpoint **6E.3A** si riferivano **3.378/3.378 asserzioni locali, 2.177/2.177 confronti antiregressione, 1.504/1.504 file candidati verificati**. La suite simulava PDO e usava operazioni locali sui file; rimanevano da eseguire i collaudi MySQL reali, il frontend autenticato e i benchmark prestazionali. La tranche 6E.3B non era stata implementata in questa sessione.

Questa tappa chiude il periodo storico qui descritto: il progetto aveva stabilito come principio la separazione tra fonte, osservazione, copia e autorità, e aveva preparato la migrazione progressiva senza dichiarare prematuramente concluso il cutover.

## 8. Pratiche di progetto consolidate

- Integrità della baseline e confronto prima/dopo tramite manifest e checksum; patch incrementali in ZIP compatibili con Windows/AlterVista, rollback verificabile e sorgenti di collaudo distinti dagli artefatti da distribuire.
- Quando un cambiamento introduce una regressione, tornare alla baseline approvata e recuperare soltanto modifiche dimostrate, non accumulare ulteriori correzioni alla cieca.
- Conservare autenticazione, autorizzazioni, personalizzazioni, SEO, navigazione pubblica e compatibilità mobile. Il restyling deve essere esplicitamente approvato e distinto dalle modifiche strutturali.
- Test tecnici locali, dati sintetici e collaudi documentati sul server hanno valore diverso; non presentare una verifica locale come certificazione del funzionamento reale in ogni condizione.
- Le migrazioni dei dati sono passaggi coordinati, reversibili e separati dall'aggiornamento dei file applicativi. I kit di continuità non sono backup live e non devono essere installati come un unico archivio.
