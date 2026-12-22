# Evoluzione 03 — dalla modernizzazione tecnologica al consolidamento SQL (7–11 dicembre 2026)

Questa ricostruzione riguarda la famiglia di sviluppo v3.7.10.5–v3.7.12. Distingue **decisione confermata** (direzione o riscontro esplicito del responsabile del progetto), **risultato riportato** (esito tecnico documentato durante lo sviluppo) e **piano/candidata** (attività non ancora dimostrata operativa). I numeri di QA sono quelli riportati al momento dei rispettivi checkpoint e non costituiscono garanzia di assenza assoluta di regressioni. Nessun dato commerciale reale, configurazione privata o materiale di terzi è incluso.

## 7 dicembre — 6E.5B2B2F e la decisione di modernizzare la piattaforma

La baseline operativa dichiarata era v3.7.10.5. Le tranche di consolidamento avevano separato responsabilità e persistenze, migliorato il coordinamento delle scritture, i cicli di aggiornamento commerciale e la reversibilità delle modifiche. Il checkpoint 6E.5B2B2F della candidata v3.7.10.6 era stato documentato come sviluppo isolato: rimanevano necessari collaudi MySQL reali e verifica di compatibilità con l'ambiente di hosting. La ricostruzione della candidata fu riportata come coincidente con il manifesto per tutti i 1.517 file; una suite cumulativa aveva raggiunto il suo limite temporale, con le verifiche residue eseguite separatamente.

**Decisione confermata:** la migrazione da file a MySQL era una fondazione, non l'obiettivo finale. Si voleva modernizzare DealFinder preservando il patrimonio funzionale, con un'esperienza di scoperta, catalogo e navigazione di qualità elevata. Il framework Next.js faceva parte della direzione già concordata. La compatibilità con l'hosting e l'assenza di costi aggiuntivi erano vincoli del progetto, non requisiti da verificare soltanto a fine sviluppo.

Furono messe a confronto due modalità: frontend statico compilato con Next.js e dati dinamici serviti da PHP/MySQL, oppure rendering PHP con componenti React/TypeScript compilati. Il piano non assumeva la disponibilità di un ambiente server-side Node.js né introdusse allora nuove dipendenze in produzione.

## 7 dicembre — Recovery R1–R5: modularizzare prima di sostituire

L'esigenza di ricostruire checkpoint recuperabili portò a consolidare il lavoro di snellimento già svolto. La sequenza Recovery R1–R5 conservò le funzioni esistenti, con particolare attenzione all'Administration Center.

- R2: separazione della presentazione della dashboard, del sistema e della diagnostica.
- R3: estrazione dei renderer relativi alle configurazioni, ai contenuti promozionali e alle campagne visive; funzioni condivise centralizzate.
- R4: caricamento selettivo dei componenti invece di includere anticipatamente tutte le dipendenze. I file PHP caricati nel bootstrap isolato scesero da 43 a 15 secondo il collaudo riportato.
- R5: separazione delle sezioni API/cache, Blog e SEO. I controlli delle autorizzazioni e le operazioni amministrative rimasero nel flusso comune.

Il checkpoint R5 fu riportato come candidato da 1.471 file contro 1.497 della baseline; il componente amministrativo precedentemente monolitico risultò ridotto del 72,4% rispetto al checkpoint R1. Furono eseguiti confronti locali di rendering, anteprime amministrative e accessi negati. Queste misure erano riferite ai file o al laboratorio, non a una riduzione dimostrata dei tempi di risposta del sito.

**Stato:** checkpoint di sviluppo e continuità, non una nuova installazione. Il responsabile chiese di preservare la strategia precedente, non ripartire da una storia incompleta. Si consolidò la regola di produrre artefatti versionati, manifest e rollback recuperabili senza trasformare la pulizia del codice legacy in un progetto senza termine.

## 8 dicembre — R14, prova tecnologica e correzione di rotta R15

Si avviò una prova con Next.js, React, TypeScript, build automatica e API PHP; era stata espressa la preferenza di evitare installazioni software superflue sul computer del responsabile. Compilazione cloud e test browser consentirono di verificare componenti dimostrativi, filtri, navigazione, dettaglio prodotto e comportamento responsive.

Il collaudo evidenziò problemi reali nel recupero del dettaglio e nello scorrimento durante la navigazione: le correzioni furono riportate come superate nei test successivi. R14 restò un prototipo nell'ambiente di sviluppo, non il sito pubblico.

**Decisione confermata decisiva:** il responsabile non approvò la riprogettazione grafica dimostrativa e precisò che tutte le pagine esistenti dovevano mantenere aspetto, layout, design e comportamento. R14 fu quindi preservata come esperienza tecnologica, non assunta come modello visivo.

Nacque R15, orientata alla parità visiva e funzionale. Furono recuperati i sorgenti della baseline e del Recovery R5, mappate le sezioni del sito e riportati i controlli di integrità: 1.471/1.471 sorgenti candidati e 468/468 lint PHP. La nuova architettura avrebbe riutilizzato presentazione e asset originari, introducendo i componenti moderni soltanto dopo verifiche di equivalenza.

## 8 dicembre — R15.2: persistenza in parallelo e diagnostica di riconciliazione

La strategia di distribuzione fu chiarita con il responsabile: nessun secondo ambiente permanente sull'hosting; collaudi isolati, aggiornamenti controllati e dichiarazione dei file sostituiti, con backup e rollback. Questa scelta non eliminava la necessità di verifiche tecniche e non autorizzava la pubblicazione indiscriminata dei checkpoint.

R15.2 introdusse copie SQL di dati diagnostici e contatori operativi, mantenendo la fonte precedente autorevole. Il responsabile confermò di avere caricato la patch. I primi riscontri non dimostrarono una sincronizzazione completa; un dato ripristinato manualmente da backup non era prova di aggiornamento automatico. Il successivo hotfix R15.2.1 risolse due problemi di integrazione del motore e, secondo il controllo riportato, la nuova copia SQL conteneva entrambi i record attesi con integrità verificata.

**Distinzione fondamentale:** presenza e integrità interna dei record non sostituivano ancora il confronto con la fonte originaria. R15.3 pianificò l'unificazione della scrittura in parallelo e un pannello di riconciliazione in sola lettura. Il team corresse anche una precedente indicazione imprecisa: la funzione di confronto esisteva nel codice, ma non era ancora esposta nell'Admin.

## 9 dicembre — R16: cambio di autorità commerciale, quindi R17

La riconciliazione degli stati e degli snapshot precedette il cambio controllato a MySQL. Un limite dell'hosting nella gestione dei metadati dei file rese necessario un adeguamento che conservasse i timestamp significativi dei dati senza richiedere la modifica dei timestamp fisici. Il laboratorio riportò 227/227 verifiche MySQL e 31/31 controlli di compatibilità/layout; attivazione e rollback furono verificati nelle condizioni riprodotte dal test.

**Produzione:** il passaggio R16 a MySQL come autorità per snapshot e stati commerciali fu riportato come riuscito dopo evidenza amministrativa; il responsabile accettò la conclusione e chiese di proseguire. Restavano necessari monitoraggio e verifiche funzionali; non si trattava ancora di una migrazione di ogni persistenza del portale.

R17 avviò un raccordo tra il motore PHP/MySQL e la replatform Next.js, con un livello applicativo di sola lettura condiviso per Homepage, Offerte, Categorie e Collezioni. La disponibilità dei dati e la validazione della freschezza restarono responsabilità del backend. Il frontend originale fu preservato; il responsabile ribadì espressamente la parità di **tutte** le pagine pubbliche. Il collaudo di R17 Release 1 riportò 797/797 scenari HTTP, 1.077/1.077 file frontend/routing/SEO preservati, 20/20 verifiche MySQL e 490/490 lint PHP, con prodotti sintetici nei test di catalogo.

Il responsabile riferì che le pagine pubbliche sembravano funzionare dopo l'installazione di R17. Release 2 affinò la diagnostica distinguendo divergenze reali nei dati da sole differenze dei timestamp fisici, senza indebolire i controlli di ripristino; migliorò inoltre il layout amministrativo, disponendo azioni e conferme accanto ai report su desktop. Il risultato fu riportato positivamente anche sul server, su evidenza amministrativa; il layout desktop non era inferibile dalla stampa PDF. Il nuovo checkpoint consolidò R17 Release 2 senza cambiare intenzionalmente la grafica pubblica.

## 9–10 dicembre — R17 R4–R10: configurazioni, CMS e SEO

La centralizzazione si estese gradualmente alle impostazioni operative e al CMS, con revisione e rollback delle modifiche, migrazioni esplicite e mantenimento dell'autorità precedente fino a verifica.

- R4: repository di configurazioni unificato, schema candidato, preflight informativo; 43/43 test repository riportati. Componenti React e contenuti statici di categorie/collezioni sviluppati in parallelo.
- R5: preparazione e importazione delle impostazioni tipizzate, ampliamento del perimetro del repository.
- R6: cambio di autorità delle configurazioni operative. Un'installazione anticipata senza schema candidato causò un blocco amministrativo; il team riconobbe l'integrazione incompleta, ripristinò la corretta sequenza e verificò prima i prerequisiti. L'attivazione venne poi riportata come positiva, con il responsabile che riferì il normale funzionamento.
- R7: CMS per personalizzazioni e configurazioni di affiliazione. Il responsabile osservò una dicitura amministrativa obsoleta; il team distinse i campi realmente migrati da quelli ancora su file.
- R8: metadati SEO personalizzati e relative revisioni in MySQL, con reset/ripristino; revisione trasversale dei messaggi di salvataggio, persistenza e diagnostica dell'Admin.
- R9/R10: repository editoriale Blog, bozze, traduzioni e pubblicazioni, più navigazione React che preservava il comportamento PHP. A questo checkpoint i test SQL/editoriali erano positivi, ma il rilascio restava bloccato da controlli di integrità e integrazione HTTP non risolti.

**Decisione e conferma:** l'utente confermò l'attivazione CMS R7 e SEO R8 e segnalò una possibile differenza di font e pesi tipografici. Il requisito divenne confrontare CSS e rendering con la baseline, non sostituire arbitrariamente i font. Il passaggio di tecnologia non doveva causare un redesign.

## 10 dicembre — R17 R11, autorità e numerazione delle release

Il lavoro riprese dal checkpoint R10 usando una baseline completa verificata e depurata. Si consolidarono Blog e catalogo delle creatività visive. Le entità editoriali e le metainformazioni furono separate dagli asset multimediali, mantenuti sul filesystem. Il responsabile confermò di aver attivato i due domini e che la presentazione pubblica era visibile come prima. La verifica di archivi candidati inizialmente vuoti non fu trattata come prova automatica di perdita di dati; un controllo post-attivazione fu necessario.

Il responsabile chiese una visibilità più chiara delle versioni frontend/backend e poi semplificò il requisito: conservare le applicazioni e le versioni esistenti, usare uno stato della release (sviluppo, candidata, collaudata o installata), e non creare registri o numerazioni autonome per ogni componente interno. La priorità tornò alla roadmap tecnologica, con una sola linea cumulativa.

Nella candidata fu inoltre predisposto un sistema di custodia delle credenziali cifrato, con separazione delle chiavi e del dato, audit senza segreti, concorrenza e migrazione esplicita. Il collaudo isolato fu riportato positivo, ma non autorizzava l'uso di credenziali reali o la modifica della produzione.

## 10 dicembre — v3.7.11 RC11: integrazione progressiva e disciplina di rilascio

Il lavoro unificò le principali funzionalità amministrative, la configurazione, il CMS, i componenti React/Next.js, il runtime di protezione e le cache. Furono costruiti repository SQL per gli stati operativi; la transizione rimaneva esplicita e nessuna assenza o errore SQL doveva azzerare i contatori o cambiare occultamente autorità. Vennero implementati coordinamento dell'importazione, diagnostica e selezione dell'autorità, prima in laboratorio, poi sui sorgenti effettivi recuperati.

La generazione delle patch e dei rollback fu automatizzata con confronto degli inventari, esclusione delle configurazioni riservate, controlli di integrità e compatibilità di archiviazione. La mancanza di alcuni sorgenti impedì temporaneamente di produrre un aggiornamento cumulativo; il rilascio fu rinviato fino al recupero della baseline completa. Il confronto di 907 percorsi pubblici fu riportato positivo offline, mentre in quella finestra il browser non era disponibile: non venne presentato come certificazione visiva.

**Candidata RC11:** repository, coordinatore di importazione e selettore furono riportati collaudati; rimanevano integrazione complessiva MySQL, completamento delle persistenze residue e attivazione protetta. Non equiparare questa fase al successivo collaudo in produzione.

## 11 dicembre — v3.7.11 installata e v3.7.12 preparata

Il capitolo successivo documenta la migrazione v3.7.11 in produzione. Il controllo finale dovette essere corretto perché uno script di verifica conteneva un alias riservato da MySQL; era un problema del postcheck di sola lettura, non un'autorizzazione a ripetere l'intera migrazione. Le verifiche successive di schema, autorità e audit vennero riportate positive; il responsabile riferì che il sito sembrava funzionare correttamente. In seguito precisò esplicitamente che **v3.7.11 era la versione installata**, mentre .12 era quella ancora da consegnare.

La v3.7.12 affrontò:
- inventario e riconciliazione filesystem/MySQL in sola lettura, distinguendo copie riconciliate, divergenze e dati protetti;
- miglioramento di dashboard, autorizzazioni visibili, ordine delle configurazioni, diagnostica e autenticazione amministrativa;
- catalogo Next.js in sviluppo, senza integrazione pubblica prematura;
- versioni delle applicazioni principali coerenti fra footer e dashboard, senza aumenti artificiali per i componenti ereditati.

La pulizia automatica dei residui storici rimase **non autorizzata/non implementata**; la nuova diagnostica non cancellava alcun file. I test cumulativi riportarono 749/749 URL HTTP, 18/18 confronti browser, 513/513 lint PHP, 83/83 verifiche SQL/recovery, 21/21 autenticazione end-to-end con identità sintetica, 26/26 test logica catalogo e 29/29 verifica rendering. Le ultime due correzioni al versionamento superarono test mirati locali (13 file, 7 lingue, cinque applicazioni), ma non fu ripetuta l'intera QA MySQL/browser dopo questi ritocchi.

La .12 fu quindi consegnata come patch installabile, con manifest, supporto e ripristino. Il kit di continuità ricostruì i sorgenti sanitizzati e documentò le riserve ancora aperte. **Non c'è conferma esplicita dell'installazione .12 all'interno di questo intervallo**: il checkpoint indica la consegna, non un collaudo live di questa release.

## Lezioni e risultato del periodo

La modernizzazione si stabilizzò su un principio duraturo: cambiare la tecnologia senza riscrivere il prodotto visibile, introdurre un'autorità dei dati con verifiche di parità, poi rilasciare patch incrementali e reversibili. I test mancanti, i risultati offline e le anomalie di integrazione furono trattati separatamente dai successi. Il periodo pose le fondamenta per il frontend modulare compilato, lasciando ai cicli successivi l'integrazione progressiva e le eventuali pulizie residue.
