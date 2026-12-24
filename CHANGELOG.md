# Registro degli aggiornamenti — DF-Project-Root

Registro incrementale canonico del progetto DealFinder. Ogni aggiornamento successivo è registrato qui secondo il [protocollo permanente](docs/project/PROTOCOLLO-AGGIORNAMENTI.md). La cronologia precedente è preservata nel [dossier](docs/project/CRONOLOGIA.md), nei checkpoint e nella storia Git. Le versioni del portale non cambiano per aggiornamenti solamente documentali.

## 24 dicembre 2026 — Admin Center 03 accettato, restyling pannelli proposto

- Il 24 dicembre 2026 alle 07:38 CET l'owner ha confermato installata e funzionante la patch Admin Center 03 (alternativa incrementale DA-ADMIN-CENTER-02). Nuovo riferimento Draft privata `6ef772bc22a31082f4375b2ce156aff562ebc7b6`, source tree `411af0e25e4611241ffe2a2adb0f9ae43e3375c1`, 1.673 file source-only; 25 sostituzioni +1 aggiunta rispetto al pin Brand, 0 rimozioni, 1.647/1.672 hash immutati. Inventario e hash Git/SHA256 corrispondenti all’albero remoto; precedente pin e archivi preservati. La versione applicativa resta v3.7.46. Accettazione dell'owner, non accesso o verifica autonoma dell'hosting in produzione.
- A seguito della valutazione multidisciplinare offline, l'owner approva la preparazione di mockup desktop/mobile per un restyling mirato dei pannelli operativi di tutte le sezioni, senza rifare la shell, la navigazione o i flussi già accettati. Priorità: gerarchia e componenti comuni, KPI senza ripetizioni, tabelle/filtri/stati, form e anteprime, pannelli specialistici; mantenere cockpit e quattro colonne delle Panoramiche, dashboard senza blocco Sicurezza, stampa fedele e redatta. Approvazione dei mockup necessaria prima di implementare la nuova patch. Nessun costo, deploy, modifica DB, configurazioni, guardie, quote, cron o acquisizione. 5.3.1 resta sospeso 20% (1/5), Admin Center ancora in corso, 34 requisiti/45 gate immutati.

## 23 dicembre 2026 — Admin Center: quattro colonne e help; Preferiti Collezioni (candidato 03)

- Alle 21:17 CET l’owner chiede quattro colonne nelle Panoramiche, guida completa dei controlli e conteggi delle collezioni nei Preferiti comprensivi delle occasioni supplementari. Candidato 03: cockpit a quattro colonne quando il workspace lo permette, due/una nei layout più stretti; quattro gruppi di Configurazioni con le stesse destinazioni e valori. Help riscritti con funzione, scopo, esempio e consiglio, senza modifiche ai contratti.
- Correzione Account Center circoscritta al conteggio Collezioni: ASIN distinti idonei nei due livelli di selezione già rilevati, nello stesso mercato, senza cambiare Brand o il frontend commerciale. Solo snapshot autorevoli, non risultati transitori o acquisizioni future. Conservate le guardie e i limiti di osservazione; in caso di troncamento esplicito, retry singolo dei soli elementi incompleti ancora visibili, altrimenti nessun retry; nessun valore fittizio. Nessuna nuova acquisizione o modifica DB, quote, cron e configurazione.
- QA offline: 37 coppie di fixture HTML (113 form, 745 campi/controlli invariati); 40 scenari browser/900 verifiche. Help: 65 chiavi operative e 302 editoriali per ciascun runtime; 280 tooltip Promozioni e 59 Configurazioni effettivi, 5 coppie renderer con 36 form e 903 controlli invariati, 12 scenari/132 controlli e 6/42 integrati. Collezioni: 184 esecuzioni differenziali PHP-WASM, 92/92 candidato; 5 scenari browser/32 controlli, Brand invariato. Ingresso senza configurazione/autorizzazione fail-closed. Fixture in isolamento, nessun MySQL o provider live; font esterni preesistenti intercettati.
- Precheck 53/53 + manifest/archivi, ZIP DOS/Windows CRC, replay 1673/1673; rollback 1673/1673 dalla 02, 1672/1672 dalla 01 o baseline. Da 02, 12 sostituzioni; cumulativo 25 sostituzioni + 1 helper interno, 0 cancellazioni. Archivio candidato e tre alternative private in Draft `12dd8a7308a8c84823a10665d764088c02317728`, pin stabile invariato; nessun deploy o promozione prima di collaudo. Budget €0; 5.3.1 sospeso 20% (1/5), 6.2 4/4 e 34 requisiti/45 gate immutati.

## 23 dicembre 2026 — Admin Center: rifinitura globale e cockpit (candidato 02)

- Alle 20:45 CET l’owner chiede caratteri più leggeri, rimozione indicatori decorativi della toolbar e sottotitoli menu, uniformità dei pulsanti, stampa grafica fedele, revisione dei pannelli obsoleti e copertura delle panoramiche. Candidato 02: cockpit per tutte le sezioni, incluse Promozioni e Newsletter; Dashboard con riepilogo Promozioni e statistiche distinte, sicurezza solo nel modulo dedicato. Nessuna metrica inventata: N/D e ambito espliciti, dati già autorizzati, letture locali del catalogo per Dashboard senza nuove acquisizioni.
- Due rappresentazioni vuote/ridondanti rimosse; controlli operativi, diagnostici, ripristini e protezioni conservati. Configurazioni include Login e notifiche e scheda specialistica Autorità e revisioni, con ancore e condizioni mantenute. Stampa locale delle tab caricate conserva colori, gerarchia, card e tabelle; omette input editabili, contenuti sensibili, azioni, anteprime multimediali e pagine server non caricate.
- Cumulativa dalla baseline: 19 sostituzioni Admin e 1 aggiunta interna protetta, zero rimozioni, 1.653/1.672 hash immutati. Alternativa incrementale dal candidato 01: 18 sostituzioni e 1 aggiunta. Precheck 43/43 + manifest e archivi in entrambe, replay 1.673/1.673, rollback 1.672/1.672, controlli negativi e ZIP DOS/Windows CRC. PHP-WASM 8.4.28: 37 coppie di fixture HTML, 113 form e 745 firme invariati; confronto guardie e sintassi su 8.0.30/8.4.28, ingresso fail-closed. Chromium integrato 40 scenari/828 verifiche; verifiche aggiuntive cockpit 24/230, stampa 14/98 e ciclo 9/154. PDF sintetici verificati. La shell 8.0 ha incompatibilità preesistente, non modificata; nessun test MySQL, provider o installazione reale.
- Archivio privato e manifest alternativi in Draft `a643bb1cd1d884c27db843213daa0c2108ca8b5c`, senza sostituire i sorgenti accettati. L’installazione della 01 non è attestata: scegliere una sola alternativa in base al precheck. La 02 resta candidata, non nuova baseline/release accettata. Frontend pubblico, database, autorizzazioni, quote, cron e acquisizione invariati, €0, nessun deploy. 5.3.1 sospeso 20% (1/5), 6.2 4/4; 34 requisiti/45 gate immutati.

## 23 dicembre 2026 — Admin Center: fondazioni, Dashboard, Configurazioni e stampa (candidato)

- L’owner approva entrambi i mockup alle 19:54 CET; alle 19:59 precisa che il blocco Sicurezza non è necessario nel cockpit, chiede visione complessiva, titoli coerenti e stampa unica delle tab di ogni sezione. Il modulo Sicurezza e indicatori di sessione restano; nessun cambiamento alle autorizzazioni.
- Candidato incrementale: shell autenticata coerente, Dashboard in gruppi operativi con indicatori API distinti, Configurazioni con 14 informazioni salvate riordinate e controlli esistenti, titoli HTML coerenti e funzione di stampa locale delle schede autorizzate già caricate, senza richieste, modifiche o esposizione di input sensibili. Le pagine server non caricate e le anteprime multimediali non fanno parte del report; flussi di accesso/step-up esclusi dal nuovo pulsante. Le altre superfici mantengono le operazioni esistenti, nessuna nuova route.
- 8 sostituzioni Admin, 0 aggiunte/rimozioni, 1.664/1.672 hash immutati. QA offline: lint PHP 6/6 in 8.0.30/8.4.28; comparazione renderer/DOM 24 fixture, 73 form, 545 campi; Dashboard isolated 400 asserzioni e 38 scenari Chromium; browser integrato 82 scenari, 593 verifiche, zero fallimenti; stampa 9 scenari 154 verifiche e quattro PDF di fixture renderizzate. Replay e rollback 1.672/1.672, precheck 24/24 + manifest e archivi, CRC classico Windows. La shell completa non è eseguibile su 8.0 per un limite preesistente; fixture PHP 8.4.28 riuscite, hosting reale non interrogato. Nessuna attestazione live o deploy.
- Archivi, manifest, QA e rollback privati nel commit Draft `3c8067a354b3da8cc242bd80ff560afc5edd5cc5`, senza variazione dei sorgenti accettati nel pin. In attesa del precheck sui file live e collaudo owner. Versione applicativa v3.7.46 e roadmap 34 requisiti/45 gate invariate; 5.3.1 resta sospeso 20% (1/5), 6.2 resta 4/4. Nessuna modifica DB/frontend pubblico/provider/cron/quote o nuovi costi.

## 23 dicembre 2026 — Admin Center: audit offline e proposta visuale (attesa approvazione)

- Riferimento v3.7.46 e kit di continuità verificati offline: inventari 499/499 file del kit, 1.672/1.672 sorgenti, Root 329/329 e QA 49/49; CRC degli archivi storici e governance 34 requisiti/45 gate superati. Riferimenti GitHub iniziali e CI documentale coerenti. La baseline installata è quella accettata dall’owner; non è stata verificata autonomamente sul sito live.
- Audit statico delle superfici Admin, dei componenti visuali e dei contratti operativi, con inventario privato. Direzione proposta: gerarchia e raggruppamento dei KPI della Dashboard; Configurazioni con separazione leggibile tra informazioni salvate, controlli operativi/avanzati e informazioni di persistenza/revisione; shell e navigazione coerenti con il lavoro Account Center. Mockup indipendenti desktop/mobile con dati sintetici, da approvare; nessun codice operativo o dettaglio riservato pubblicato.
- Sintassi JavaScript degli asset Admin: 10/10; sorgenti invariati (1.672/1.672 hash). Browser/PHP e applicazione live non collaudati in questa fase. Nessuna modifica applicativa, database, autorizzazioni, quote, cron o frontend pubblico; nessun deploy. Niente nuova release, nuovi gate o avanzamento: 5.3.1 resta sospeso 20% (1/5), 6.2 resta 4/4. Prossimo passo: approvazione della direzione visiva dell’owner e precheck live autorizzato prima della prima patch.

## 23 dicembre 2026 — Chiusura Brand, baseline consolidata e prossima priorità Admin Center

- Owner conferma realtime alle 17:52 CET e rifinitura finale alle 19:13 CET; accetta l'intero ciclo Brand. L'owner chiede consolidamento e kit completo di continuità; prossimo intervento restyling mirato Admin Center, con qualità UX/UI dell'Account Center e mockup prima dell'applicazione.
- Draft privata pin `562f0140cf3da0d2202281d6a8200d542524e343`, source tree `e61d61b760d632690e30e2d2ecd4f4b845e05de7`. 1.672/1.672 percorsi, Git blob SHA e byte verificati con l'albero remoto prospettico; SHA-256 per ciascun file. Dal precedente riferimento Account 1.661/1.661 verificati, replay di otto patch Brand con tutti i precheck nei due stati; 53 sostituzioni +11 nuovi, zero rimozioni, manifest v3.7.46 immutato. Conservati pin storici, patch, rollback e QA. Nessun deploy o probe reale.
- Distinzione importante: 24h è massimo delle condizioni di cache Amazon per i contenuti coperti non immagine e URL immagini, non soltanto una preferenza; 12 chiamate è il default locale. Il controllo dedicato autorizzato per test accetta valori oltre 24h e 0; nel sorgente consolidato quella durata viene usata da lettura, proiezione e retention Brand, dunque non è provata una barriera indipendente a 24h. Non usare detti valori con contenuti coperti in produzione; test sintetici/adeguatamente autorizzati. Ultimo default dichiarato 1440, stato corrente non verificato. Nessuna modifica di configurazione o codice in questo consolidamento. [Condizioni Amazon.it](https://programma-affiliazione.amazon.it/help/operating/policies).
- [Piano Admin Center](docs/project/PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md): audit in sola lettura, proposta visuale e approvazione, implementazione incrementale solo dopo, QA e accettazione. 5.3.1 resta 20% (1/5 gate) temporaneamente sospeso. 6.2 resta 4/4. Nessuna modifica ai 34 requisiti originari/45 gate, QA pubblica, subset autorizzati o versione applicativa.

## 23 dicembre 2026 — Rifinitura hero Brand e Confronta (candidato)

- Alle 17:52 CET l’owner conferma funzionante il realtime consegnato; chiede il testo «Non perderti le migliori offerte applicate in questo momento al marchio **[nome]**, accuratamente selezionate da DealFinder» e bandiera. Solo il nome del marchio in evidenza, dato dinamico sanificato in sette lingue. Directory e scheda prodotto invariate.
- Pulsante Confronta: bordo più tenue, hover discreto senza spostare il layout, focus e touch preservati; nessun mutamento di destinazione o azione. 560 verifiche hero, 52 browser desktop/mobile/tastiera/moto ridotto/colori forzati, 1.284 parser + 28 revisioni e fingerprint PHP WASM 8.0.30/8.4.28. 462 HTML statici byte-identici. Precheck 81/81, replay e rollback 1.672/1.672, 10 sostituzioni. Nessuna chiamata Amazon reale, modifica DB, configurazione, quota, Worker o deploy.
- Patch e prova private in Draft `4ffc9969d7087de6c241a526ecf0d745a79ed9c4`. Riscontro owner sul realtime registrato senza dedurre consumi, nuove offerte effettive o test indipendenti; chiusura complessiva Brand e consolidamento pin dopo ultimo collaudo. Nessun nuovo gate, release o kit.

## 23 dicembre 2026 — Recupero Brand in tempo reale, hero marchio e indice sticky (candidato)

- Owner mantiene separate durata generale e dedicata. Approva recupero contestuale per non perdere il visitatore, quando mancano occasioni e una nuova ricerca è ammessa, stesso budget condiviso. La navigazione GET resta di osservazione; una richiesta vincolata al marchio effettivamente verificato può avviare un'unica acquisizione da pagina visibile. Nessuna keyword arbitraria, nuovo plafond, DDL, cambio di configurazione o Worker; protezioni e rotazione cron permanente restano. Eventuale richiesta già in corso: solo letture limitate, niente chiamata duplicata; nessun rinnovo fittizio di data. I risultati nuovi confermati compaiono nella stessa pagina con conteggio coerente e azioni mantenute. Non promettere aggiornamento per ogni visita: disponibilità, limiti condivisi, lock e fonti possono impedire l'acquisizione.
- Hero marchio: formulazione scelta dall'owner, nome e bandiera dinamici, localizzazione sette lingue. Directory: indice alfabetico identico prima della soglia, aggancio sticky sotto l'header dopo lo scroll, offset dinamico agli anchor, mobile e tastiera; nessun restyling generale.
- QA sintetica PHP WASM 8.0.30/8.4.28: 126/126 nuove verifiche realtime (capability, ingressi, concorrenza simulata, factory e callback con sostituti di SQL/trasporto e pubblicazione esatta), 59/59 browser Chromium offline (aggiornamento in-place, concorrenza, focus, azioni anonime e mobile), 266/266 hero e 127/127 geometria sticky; 388/388 ibrido, 46/46 ingresso schedulato, 2.668/2.668 budget, 274/274 rotazione, 10/10 ingressi endpoint isolati, 322/322 scoperta, 250/250 Brand e 2.408/2.408 conteggi; 1.284/1.284 parser +28/28 fingerprint/revisioni. 462 HTML statici identici; precheck 81/81, replay 1.672/1.672 e rollback 1.668/1.668. Nessun MySQL live, trasporto Amazon, contesa nativa, Account autenticato live o deploy verificati. Non affermare che le offerte siano realmente aumentate prima del riscontro.
- Patch, prove e rollback privati Draft `b0302ad793926d9a168fcfd4b266f6bc967e1335`. Pin accettato, QA pubblico, release e gate invariati. In attesa dell'installazione e del collaudo operativo owner; nessun kit di continuità emesso.

## 23 dicembre 2026 — Brand ibrido, controlli Admin e descrizione SEO (candidato)

- Owner approva priorità per i marchi visitati, rotazione permanente, durata e tetto dedicato gestibili da Admin e descrizione SEO multilingue. Chiarimento finale: 24 ore e 12 richieste/giorno sono valori consigliati/iniziali, non limiti massimi imposti; configurazione positiva o 0 senza limite dedicato esplicito, avvertenze Amazon e protezioni generali conservate. Nessuna variazione automatica delle impostazioni effettive; 24 ore è la finestra consigliata dai termini Amazon, valori oltre 24h o senza durata destinati a test controllati senza pubblicazione obsoleta. Cap generale, quota remota, TPS, riserva quando calcolabile e circuiti invariati; nessuna garanzia numerica di riserva se cap generale off.
- Le visite di marchi verificati danno precedenza ai successivi turni ammessi senza chiamate provider dal percorso pubblico, senza raccolta di utenti/ASIN e senza togliere la rotazione equa. Risultati dedicati scontati non duplicati popolano le occasioni aggiuntive, eccedenza nei risultati primari; il conteggio totale resta coerente. Finestre di validità dedicate solo alle acquisizioni Brand. Le impostazioni Admin riutilizzano l'autorità esistente, senza DDL. Nuovo testo SEO nell'hero directory, sette lingue, totale dinamico e bandiera; invarianti SEO fuori scope.
- QA sintetica PHP WASM 8.0.30/8.4.28: 388/388 ibrido con record completi di prova, 46/46 ingresso schedulato con DB/lock simulati e precedenza visita, 2.668/2.668 budget, 2.720/2.720 Admin + 90/90 pattern HTML, 394/394 Brand/hero, 322/322 scoperta, 274/274 rotazione, 10/10 ingressi endpoint isolati, 250/250 regressioni Brand, 2.408/2.408 render conteggi, 1.278/1.278 parser e 28/28 fingerprint/revisioni. Replay 1.668/1.668, rollback 1.667/1.667, 73/73 precheck; 462 HTML statici identici. Nessun probe MySQL reale, richiesta Amazon, test di contesa nativa o deploy. Rollback: ripristinare prima i soli due override Admin con il nuovo codice.
- Evidenze, patch e rollback privati Draft `b3eef8461a4cbafd4c4c11a4e1d2633e7564fb10`. Pin accettato, QA pubblico, release e gate invariati. In attesa dell'installazione e del collaudo operativo owner; nessun kit di continuità emesso.

## 23 dicembre 2026 — Tetto dedicato Brand e totale nell’hero della directory (candidato)

- Riscontro operativo dell’owner: primo ciclo Worker senza errori ma HTTP 204, registro italiano generato automaticamente con 458 identità verificate e primo marchio selezionato. Nessuna nuova pubblicazione confermata. Il limite generale locale risulta esplicitamente disattivato, quota ufficiale Amazon non nota: la precedente guardia del residuo finito impedisce nuove richieste Brand in tale modalità.
- Decisione esplicita owner: in presenza del cap generale disattivato, massimo iniziale di 12 consumi Brand al giorno (o cap privato inferiore), verificati nello stesso stato condiviso e nell'aggiornamento atomico SQL. Non trasformare stato sconosciuto/corrotto o contabilizzazione incompleta in permesso; non dichiarare una riserva numerica con quota ignota. Con cap finito politica preesistente invariata; TPS, circuiti, vincoli mercato, lock e priorità degli altri consumatori invariati. Nessun mutamento del cap generale, schema, TTL o quota ufficiale.
- Directory Tutti i brand: hero con totale reale delle offerte nell'intera directory, distinto dal numero di marchi in rotazione, singolare/plurale e sola bandiera accessibile del mercato, sette lingue. Se il conteggio non è completo, descrizione senza quantità. Dettaglio Brand e altre hero invariati.
- 2.662/2.662 test budget inclusi confronto regressivo con gli altri consumatori, SQL repository con PDO sintetico, tredicesimo consumo negato e contabilità non confermata; 366/366 Brand/hero; 274/274 rotazione, 10/10 ingressi endpoint isolati, 322/322 scoperta e 42/42 ingressi acquisizione sintetici; 2.408/2.408 render dei conteggi, 1.276/1.276 parser, 28/28 fingerprint/revisioni su PHP WASM 8.0.30/8.4.28. 9 sostituzioni; replay/rollback 1.667/1.667, 59/59 precheck. 462 HTML statici identici, tre fingerprint/sidecar aggiornati. Nessuna richiesta Amazon, DB reale, contesa nativa o deploy effettuati.
- Patch ed evidenze private Draft `4d41186fb86825bea90c01aa3b962a62740e1532`. Pin accettato, QA pubblico, release e gate invariati. Attendono il precheck owner e il primo ciclo di acquisizione confermato.

## 23 dicembre 2026 — Scoperta automatica dei marchi e rotazione permanente (candidato)

- L’owner riferisce Worker Brand creato, configurato e attivo; schermata mostra la creazione, non ancora un'esecuzione registrata. Richiede espressamente la scoperta automatica, senza manutenzione di elenchi di marchi a mano.
- Per tutti i marketplace già abilitati, identificare i marchi dai dati di catalogo correnti e verificati (inclusi i risultati Brand esistenti), con attribuzione esplicita, mercato esatto e deduplicazione prima della selezione. Nessuna inferenza dai titoli o dalle ricerche/preferenze utenti. Rotazione progressiva limitata, priorità a carenza e turni equi; le identità di instradamento sono distinte dai prodotti e non diventano dati pubblici: nessun rinnovo di TTL o conservazione aggiuntiva di prezzi/ASIN. Le identità non confermate escono dalla coda dopo un periodo inattivo e possono essere riscoperte. Configurazione e Worker preesistenti compatibili, nessuna nuova quota, DDL, chiamata durante le visite o spesa. Non garantire copertura simultanea.
- 322/322 verifiche nuove di scoperta/coda/permesso con PDO sintetico (60 marchi pianificati, nessuna lista manuale), 42/42 prove di ingresso acquisizione con rifiuto lock simulato prima del trasporto, 274/274 regressioni rotazione, 10/10 ingressi endpoint isolati, 250/250 regressioni Brand, 2.408/2.408 render conteggi, 21/21 Worker, 1.276/1.276 parser e 28/28 fingerprint/revisioni su PHP WASM 8.0.30/8.4.28. 7 sostituzioni + 1 nuovo file, replay 1.667/1.667 e rollback 1.666/1.666; 58/58 precheck nei tre stati. Nessun probe MySQL reale, contesa lock nativa, chiamata Amazon o deploy effettuati.
- Patch candidata ed evidenze private in Draft `8cf7be074595dae7df19ec7d65d4216733dc4c1c`. Pin accettato, QA pubblico, release e gate invariati. In attesa di precheck, installazione controllata e conferma operativa dell’owner prima della chiusura Brand e della ripresa 5.3.1.

## 23 dicembre 2026 — Rotazione permanente Brand e conteggio complessivo (candidato, disattivato)

- Sviluppo autorizzato: nuovo compito schedulato firmato, disattivato senza configurazione privata esplicita, senza trigger pubblico o modifica dei cron esistenti. Coda persistente di marchi/market verificati, priorità a carenza/scadenza e turni equi, una ricerca per turno, limiti condivisi atomici inclusa riserva Search. Nessuna nuova quota, modifica del TTL, schema, segreto reale, uso di preferiti privati per ranking o pubblicazione LKI aggiuntiva. Capienza e cadenza iniziali conservative e configurabili entro il plafond comune; dipendono da disponibilità e budget effettivi. Configurazione e primo collaudo operativo da approvare separatamente.
- Rilevazioni mirate alimentano i primari Brand, non il solo supplemento. Marca esplicita e mercato conformi, mantenere ultimo dato valido su errore/assenza di aggiornamento valido, evitare riemersione di sconti superati o terminati; aggregazione incompleta senza falsa precisione. Directory, dettaglio, Preferiti Brand coerenti; supplemento max 11, paginazione primaria conservata. Nessuna promessa di riempimento di ogni pagina o disponibilità effettiva non verificata.
- Owner richiede totale nelle pagine con selezione e alternative, senza suffisso Amazon: conteggio ASIN distinti realmente mostrati; dicitura «offerte disponibili» dove offerte, «prodotti disponibili» ove possibili prodotti non scontati, con stato vuoto riferito alla selezione principale se esistono alternative. Sette lingue, PHP e Next; homepage esclusa dalla sezione supplementare.
- QA sintetica: 274/274 verifiche funzionali rotazione e 10/10 ingressi endpoint isolati; 1.274/1.274 parser PHP WASM 8.0.30/8.4.28; 2.408/2.408 render conteggi (7 lingue, parità PHP/Next); 250/250 regressioni Brand; 21/21 Worker HMAC/risposte simulate. 20 sostituzioni + 5 file nuovi, 1.666/1.666 replay candidato e 1.661/1.661 rollback; 57/57 precheck nei tre stati, 462 HTML statici identici. Evidenze e rollback in Draft privata `16168cc16e321adaf8c7d5787b1a09b13d2bde7e`. Nessun accesso MySQL live, trasporto Amazon, contesa lock nativa o deploy verificati. Pin accettato, QA pubblico, release e gate invariati. Attendere precheck/accettazione ed eventuale autorizzazione alla configurazione operativa.

## 23 dicembre 2026 — Rifinitura controlli e piano alimentazione permanente Brand (candidato)

- Riscontro PDF owner ore 14:22 CET: Adidas mostra una offerta primaria e nessuna aggiuntiva. Non equivale a verifica indipendente o accettazione complessiva. L’owner richiede alimentazione attiva e permanente e approva lo sviluppo della rotazione firmata, inizialmente disattivata finché non approva configurazione/collaudo. Conservare tetti, riserva Search, TTL, marketplace, limitazioni pubbliche e costo €0; niente inferenze di marca dal titolo, trigger dei visitatori o uso di dati privati per priorità.
- Soluzione proposta: riutilizzare acquisizione tematica e budget esistenti, con turno programmato indipendente dalle visite, coda persistente e limitata di marchi autorizzati, priorità a carenza/scadenza e rotazione equa, risultati pertinenti come primari, selezione supplementare distinta. Dipende da quota residua e disponibilità effettiva; nessuna promessa di riempimento totale. Sviluppo autorizzato, attivazione e call live non autorizzate.
- Candidato grafico: torna su a 70px dal basso e 35px da destra (mobile 60/16, safe area), badge Segui più compatto e arrotondato, hover/focus e touch, contorno Confronta il prezzo più leggero con testo/azione invariati. 458/458 verifiche Chromium; 633/633 parser e 14/14 controlli revisione/fingerprint per runtime PHP WASM 8.0.30 e 8.4.28. 13 sostituzioni, 1.661/1.661 replay/rollback, 42/42 precheck in tre stati, 462 HTML statici identici. Evidenze e piano privati Draft `64bfa0154dd8fcbdcff083d2075a171efd0c7b00`. Nessun deploy, DB o chiamata Amazon. Pin accettato, QA pubblico e gate invariati; non riprendere 5.3.1 prima dell’accettazione Brand.

## 23 dicembre 2026 — Occasioni aggiuntive Brand e deduplicazione (candidato)

- Owner: prima correggere la deduplicazione, poi estendere Brand; posizionare Segui accanto al titolo delle pagine già abilitate, con adattamento mobile.
- Selezionare anzitutto la rilevazione valida più recente per ASIN; escludere quote non più idonee e conflitti, prima dei filtri di sconto. Rispettare provenienza, scadenze, marketplace e criteri contestuali esistenti. Non ricostruire osservazioni non conservate o non verificabili.
- Nelle offerte Brand, selezione supplementare dello stesso marchio esplicito e mercato, separata dal catalogo primario, nessun duplicato, massimo 11 aggiuntive, prima pagina; conteggio directory e Preferiti Brand coerenti, paginazione solo primaria. Se la verifica supplementare non termina entro i limiti, conservare i prodotti primari disponibili senza dichiarare conteggio completo. Homepage esclusa, ricerca/comparazione e scheda prodotto invariate nel loro intento.
- Pulsante Segui/Non seguire più nella stessa riga del titolo quando c’è spazio, altrimenti a capo; comportamento e autorizzazioni invariati.
- 83/83 casi commerciali e 42/42 controlli sui template renderizzati per PHP WASM 8.0.30 e 8.4.28; 798/798 controlli Chromium sandboxati (7 lingue, Brand/Collezioni, 1440/768/375/320 px, stato, tastiera/focus e logout); 633/633 parser e 140/140 testi per runtime. 17 sostituzioni; 1.661/1.661 file replay e rollback; 37/37 precheck più manifest e archivi. Identici 462 record/HTML statici, fingerprint e sidecar ricalcolati. Evidenze sintetiche custodite privatamente (Draft `857b7575c1243e18c7e0e42e1b7c31fbf3090573`). Nessun probe MySQL reale, richiesta Amazon, deploy, mutamento di schema o quota. Nessuna nuova release/promozione del pin accettato, nessun gate. Attendere prova owner prima di riprendere 5.3.1.

## 23 dicembre 2026 — Audit in sola lettura «Altre occasioni da non perdere»

- Owner chiede uniformazione delle pagine con snapshot, homepage esplicitamente esclusa, con aggiunta di offerte dello stesso brand e conteggio coerente nella directory; su richiesta, eseguire prima audit approfondito e non implementare ancora.
- Riscontro sorgente: Offerte, Categorie e Collezioni (Natale inclusa) hanno una selezione supplementare distinta, con provenienza e criteri contestuali; in flusso ordinario può occupare lo slot commerciale già previsto, non una quota ulteriore. Brand usa un lettore stretto in sola osservazione, quindi non deve richiamare tale aggiornamento. Directory e Preferiti Brand attualmente condividono solo il conteggio primario.
- Rischio riprodotto sinteticamente: filtro sullo sconto prima della deduplicazione può mantenere una quotazione scontata più vecchia, malgrado una rilevazione valida più recente priva di sconto. Nessuna prova che sia avvenuto sul sito reale. Proposta Brand: lettura dei soli snapshot esistenti, marca esplicita e mercato esatto, prima selezione della rilevazione più recente, esclusione delle sovrapposizioni globali, conteggi e paginazione coerenti. Eventuale modifica trasversale dei filtri da valutare separatamente.
- [QA](docs/project/QA-EVIDENZE.md). Audit completo e fixture custoditi privatamente. Nessun sorgente modificato, deploy, richiesta provider, nuova release o gate. 5.3.1 resta sospeso su richiesta owner.

## 23 dicembre 2026 — Chiusura rifiniture Account Center (accettata)

- Alle 13:54 CET l’owner conferma il funzionamento complessivo e chiede espressamente la chiusura dell’argomento. Evidenze operative separate: cron LKI riuscito alle 13:14, migrazione additiva MySQL effettuata e postcheck strutturale positivo, preferenza notifiche attiva e browser collegato. Collaudi sintetici e finali dell’owner distinti; nessun probe autonomo o attestazione di tutti i flussi E2E reali.
- Consolidamento privato rispetto al pin Lucide: 25 sostituzioni e un nuovo SVG (1.661 file). Verificati 1.660/1.660 blob del riferimento precedente e 1.661/1.661 blob, percorsi e byte del nuovo albero remoto rispetto all'inventario locale verificato. Pin Draft accettato `b2a048bc88860d89dd29d08e94b484b897dc75b7`; albero source `82959e3345ecd6e2fb1ec5cc7f20b34e1dc15d69`. Inventario e rollback cumulativi custoditi privatamente; non installarli sul riferimento corrente. Manifest applicativo sempre v3.7.46.
- Chiusi gli interventi correttivi Account, LKI e testi pubblici nel perimetro richiesto. Non ripetere riarmo, ALTER o backfill. Conservare guardie, compatibilità hosting approvata, preferenza separata dalle iscrizioni e scelta di linguaggio per il consumatore. Nessun gate/release anticipati; roadmap invariata, prossima verifica 5.3.1 (20%, 1/5 gate) senza probe reale non autorizzato.

## 23 dicembre 2026 — Testi rivolti all’esperienza di acquisto (candidato)

- Owner: esito SQL effettivo confermato da schermate phpMyAdmin, ALTER additiva INSTANT, migrazione e postcheck coerenti, nessuna perdita di iscrizioni nel backfill. Schermata Account successiva mostra preferenza attiva e browser collegato; precedente 409 in presenza del tetto dispositivi. Nessun probe indipendente, accettazione complessiva ancora pendente.
- Decisione permanente owner: sulle superfici consumatore non esporre nomi di database, protocolli, API, snapshot, componenti interni o codici diagnostici; spiegare conseguenza e azione utile senza eliminare avvisi sulla verifica e validità dei prezzi. Admin e Developer mantengono le informazioni necessarie al loro pubblico.
- Rifiniti Notifiche, Preferiti/Avvisi, Compare, stato prodotto e raccolta Natale in sette lingue. Conferma aggiornamento conserva numero prodotti e guardie esistenti; messaggio limite dispositivi soltanto con conteggio noto. Nessuna modifica di backend, schema, quote, SEO o comportamento commerciale. Tre fingerprint/sidecar aggiornati: 462 record e HTML statici identici. [QA](docs/project/QA-EVIDENZE.md). Nessun gate o nuova release associati.

## 23 dicembre 2026 — Preferenza notifiche Account persistente MySQL (migrazione approvata, candidato)

- Approvazione esplicita dell’owner alla preparazione di una migrazione separata per salvare la scelta delle notifiche indipendentemente da cookie, sessione e iscrizioni browser. Campo dedicato nullable, nessuna preferenza inventata: si trasferisce l’opt-in precedente solo dagli endpoint registrati e non scaduti; valori espliciti non sovrascritti.
- Consenso account e collegamento del dispositivo separati, sette lingue. La preferenza non viene cancellata per scadenza, logout o revoca di sicurezza; il collegamento resta subordinato al consenso browser e non viene ricreato automaticamente. Disattivazione globale revoca le iscrizioni account e impedisce recapito successivo, mantenendo gli intenti degli avvisi prezzo. Nessuna modifica alle quote, ai Worker o ai segreti; compatibilità con schema precedente fino a migrazione.
- Migrazione additiva separata, non avviata in produzione. Precheck struttura e integrità da verificare prima di DDL, backup privato, pausa writer verificata breve, rollback non distruttivo e conservazione delle scelte effettuate. [QA](docs/project/QA-EVIDENZE.md). Nessun gate chiuso, accettazione complessiva ancora pendente.

## 23 dicembre 2026 — Ripristino operativo LKI e ritiro dei controlli straordinari (candidato)

- L’owner conferma esito positivo; evidenza Cloudflare fornita: ciclo delle 13:14:32 CET con messaggio di successo dopo il precedente 503 delle 13:12. Si tratta di riscontro dell’owner, non di probe indipendente né di collaudo dell’intera catena Account Center.
- A richiesta dell’owner, rimossi card permessi e pannello diagnostico straordinario, ripristino permessi e riarmo una tantum, incluse le relative capacità temporanee. Eventuali vecchi POST sono respinti come funzione ritirata. Rimangono audit storico protetto, compatibilità hosting approvata, autenticità e validità retention e cron firmati. Nessun altro intervento operativo, modifica schema, quote, dati o gate. [QA](docs/project/QA-EVIDENZE.md).
- Notifiche: stato delle registrazioni non scadute letto da MySQL per account anche senza endpoint locale; stato connessione browser distinto, riconnessione esplicita, sette lingue. Non è introdotta una preferenza autonoma oltre la vita delle registrazioni: richiede un cambio di schema approvato. Nessuna modifica delle revoche, scadenze o quote.
- Dodici sostituzioni incrementali sopra la compatibilità hosting, accettazione complessiva ancora pendente; riferimento Draft accettato invariato.

## 23 dicembre 2026 — Compatibilità hosting LKI approvata (candidato separato)

- Dopo due riscontri di variazione dei permessi osservati dall’owner, quest’ultimo ha autorizzato esplicitamente la compatibilità della sola configurazione LKI con il modo standard dell’hosting. Confrontato il cron Account esistente: lettura canonica e verifica file/metadati con POST firmato HMAC e timestamp; LKI mantiene dominio di firma, segreti distinti, endpoint, frequenza e tutte le altre guardie. Nessun aggiornamento dei Worker o riuso di chiavi.
- Eccezione circoscritta al file protetto canonico e al confine PHP esplicito, non attivabile da HTTP/JSON. La modalità preferita resta quella già collaudata; la compatibilità riduce la riservatezza OS, senza affermare isolamento multi-tenant equivalente. Card e diagnostica distinguono compatibilità da conformità preferita, non ripristinano inutilmente il modo accettato.
- Quattro sostituzioni sopra la candidata riarmo, oppure otto sopra la sesta con rollback dedicato; nessun cambiamento alla retention, quote, schema, runtime, dati o gate. [QA](docs/project/QA-EVIDENZE.md). Non dichiarare ripristino fino al riarmo autorizzato e al successivo cron firmato sano.

## 23 dicembre 2026 — LKI: persistenza dei permessi hosting da accertare

- Due riscontri owner distinti: configurazione con permesso conforme alle 12:37, nuovamente non conforme alle 12:59. Nessuna evidenza che l’applicazione lo abbia modificato; il meccanismo dell’hosting resta da accertare. Il riarmo autorizzato non deve forzare l’attivazione in assenza dei prerequisiti. Richiesto chiarimento sulla possibilità di mantenere il permesso collaudato o utilizzare un deposito protetto equivalente; nessun allentamento di guardie, modifica chiavi o nuova release.

## 23 dicembre 2026 — Riarmo straordinario del solo incidente prezzi LKI (candidato separato approvato)

- Evidenza owner: modalità file prevista osservata, cron ancora 503, diagnostica con ricevuta fresca e registro manutenzione leggibile. Query aggregata: incidente storico sui prezzi, nessun dato attualmente dovuto; origine puntuale del flag non determinata. Owner ha approvato un intervento di revisione circoscritto, non un reset generico.
- Candidato una tantum: operatore autenticato, conferma esplicita, autorizzazione amministrativa sensibile, lock esistente e transazione InnoDB. Verifica nuovamente ricevuta autentica, scadenze, registro e autorità; conserva audit dell’incidente e firma la sola correzione del flag storico prezzi mantenendo stato non sano e tempi originali. Solo un successivo ciclo firmato riuscito può ripristinare lo stato operativo. Eventi successivi non sono riarmabili con la stessa procedura.
- Cinque sostituzioni sopra la sesta candidata, 1.661 file. Nessuna nuova tabella, schema, modifica di dati prodotto/intenti, quote, tempo di conservazione o bypass. [QA](docs/project/QA-EVIDENZE.md). Nessuna nuova versione di produzione, deploy o gate; collaudo operativo e accettazione pendenti.

## 23 dicembre 2026 — LKI: anomalia permessi ricorrente, evidenza operativa owner

- Card Dashboard effettivamente visualizzata dall’owner; manutenzione HTTP 503 persistente e permessi nuovamente non conformi dopo ripristino riferito. Il ripristino PHP è stato rifiutato dal controllo di sicurezza delle directory previsto dalla sesta candidata; nessuna modifica eseguita da quel tentativo.
- Audit sorgente ricostruito: nessun percorso applicativo individuato che riporti la configurazione LKI alla modalità non conforme, il cron legge il file senza modificarlo. Verifica del meccanismo reale ancora pendente: richiesta prova controllata FTP, immediata e dopo un ciclo, senza modifiche directory o chiavi. Non allentare la protezione; nessun gate/release modificato.

## 23 dicembre 2026 — Card Dashboard LKI e ripristino permessi (sesta candidata)

- Superata la scelta del banner trasversale. Una singola card nel Dashboard per amministratore autenticato, stato anche quando conforme, ripristino esplicito al valore già collaudato con un pulsante; nessuna password, MFA recente o conferma aggiuntiva. Conservati la sessione ordinaria, l’ammissione writer e CSRF del controller esistente. Nessun comando pubblico.
- Il POST non accetta un percorso o permesso client; verifica file e directory canonici, rifiuta symlink, hardlink e directory non protette, verifica il medesimo inode e il permesso dopo il tentativo; fallback operativo FTP se il server non consente il ripristino in condizioni sicure. Nessuna lettura o scrittura del contenuto privato, cambiamento di chiavi, schema, retention o quote, né ripristino automatico.
- Quattro sostituzioni sopra la quinta candidata, oppure applicazione diretta sopra la quarta con rollback dedicato; [QA](docs/project/QA-EVIDENZE.md). Nessuna nuova versione di produzione, deploy, gate o prova live. Il collaudo del cron e l’accettazione dell’owner rimangono distinti.

## 23 dicembre 2026 — Allarme amministrativo permessi LKI (quinta candidata)

- Su richiesta dell’owner, controllo automatico in sola lettura dei metadati del file di attivazione LKI al caricamento di ogni pagina amministrativa per amministratore con sessione TOTP verificata. Avviso persistente se permessi diversi dalla modalità collaudata o file assente/non verificabile; link alla diagnostica esistente. Nessuna lettura del contenuto privato, modifica di permessi, nuova route, interrogazione periodica o rinnovo della sessione.
- Una sostituzione del sorgente Admin sopra la quarta candidata; nessuna modifica alle guardie LKI, al cron, al runtime, allo schema, alle quote o alla release. Estensione separata dal ripristino operativo, da confermare in produzione; nessun gate modificato. [QA](docs/project/QA-EVIDENZE.md).

## 23 dicembre 2026 — Quarta correzione candidata: Account Center, prezzo di riferimento e LKI

- Evidenza operativa riferita dall’owner: scheduler ogni due minuti con HTTP 503; diagnostica Admin segnala configurazione privata di attivazione LKI non valida o non leggibile. Il lettore precedente è byte-identico alla fondazione già collaudata. L’owner ha successivamente documentato permessi del file non conformi alla protezione prevista. Ripristino del solo permesso già collaudato richiesto; eventuali blocchi successivi e causa della variazione dei permessi ancora da accertare. Nessun azzeramento delle ricevute, alterazione di chiavi, permessi, dati o quote.
- Il contratto di conservazione è invariato: scrittura monotona, nessuna cancellazione dello snapshot ancora valido solo per fallimento di aggiornamento; scadenze e purge obbligatori, preservazione dell’intento utente. Estesa diagnostica Admin esplicita, di sola lettura, a categorie di errore configurazione, orologi e backlog dei registri; nessun aggiramento delle guardie.
- Riquadro illustrato e peso del testo coerenti nelle tre tab Preferiti; prefisso ASIN alleggerito. Corretto il tipo di riferimento accanto al prezzo sbarrato già ammesso; preservare semantica e personalizzazione, la tipologia non è una nuova quotazione. La normalizzazione Collezioni conserva il tipo esistente; nessun valore di listino inventato.
- Candidato incrementale, nessuna nuova versione di produzione, deploy, schema, TTL, quota o gate modificato. [QA ed evidenze](docs/project/QA-EVIDENZE.md). Richiesti precheck, collaudo owner e diagnosi LKI di dettaglio prima della ripresa 5.3.1.

## 23 dicembre 2026 — Account Center: terza correzione candidata e diagnostica LKI

- L’owner preferisce nascondere la funzione LKI quando non consentita. Il limite quotidiano non costituisce da solo attivazione: autorità MySQL, configurazione privata, manutenzione retention con ricevuta fresca (300 s), integrità e ledger devono risultare verificati. Aggiunta diagnostica esplicita, di sola lettura, nella pagina Impostazioni Admin per l’amministratore autorizzato; nessun rinnovo/aggiramento della retention, modifica dei limiti o richiesta provider. Causa live da accertare con il risultato dell’owner.
- Conteggi Brand tramite lettura ammessa della proiezione directory (correzione della riacquisizione del lock). Collezioni: selezione principale dagli snapshot compatibili già verificati, con limiti di lettura, deduplica e nessuna alternativa non pertinente; assenza del dato senza dicitura o zero fittizio. Nessun aggiornamento dal provider.
- Segnaposto senza ripetizione del testo ma con alt localizzato; CTA Vedi su Amazon uniforme nelle card alert; riquadro di esplorazione illustrato nella toolbar di Collezioni/Brand, senza doppioni.
- Candidato incrementale sopra la seconda patch; 10 sostituzioni senza modifica del manifest, nessuna nuova versione di produzione, deploy o nuovo gate. [Evidenze QA](docs/project/QA-EVIDENZE.md).

## 23 dicembre 2026 — Account Center: seconda correzione candidata

- Regressione segnalata dall’owner sul refresh LKI: corretto il perimetro di visualizzazione per Preferiti, Recenti e Alert (anche da configurare). Se non abilitato dal server, controllo disabilitato e spiegazione visibile. Nessun aggiramento di guardie, quote o consenso.
- CTA per tab; conteggio Brand dal catalogo autorevole preesistente, Collezioni dallo snapshot primario verificato (dato non disponibile esplicito, non zero inventato). Rimosso badge mercato mantenendo destinazione e accessibilità; placeholder e pesi tipografici affinati, Salva in riga per alert da configurare e CTA Vedi su Amazon.
- Candidato incrementale sopra il candidato precedente, 7 sostituzioni, 1.661 file; precheck/replay e rollback verificati. 1.173/1.173 asserzioni browser, 91/91 contratto conteggio, 633/633 parser PHP per runtime. Accettazione e causa live non verificate. Nessun deploy o chiamata Amazon reale; nessun gate cambiato. [QA](docs/project/QA-EVIDENZE.md).

## 23 dicembre 2026 — Account Center: correzioni e rifiniture candidate

- Per priorità indicata dall’owner, verifica e correzione prima di riprendere 5.3.1. Titoli scheda sincronizzati con le otto sezioni, testi estesi, CTA preferiti e prefisso ASIN, segnaposto vettoriale localizzato, collezioni/brand su griglia responsiva fino a quattro colonne, conteggi da snapshot disponibili e bandiere rimosse (mercato identificabile).
- Avvisi: salvataggio soglia vuota conserva l’intento come preferito da configurare, rispettando quota e atomicità, senza memorizzare soglia fittizia. Preset attivi solo con prezzo verificato, altrimenti disabilitati con spiegazione quando non impostato un valore. Gruppi distinti, identità centrata, griglia 4/3/2/1 e controllo prezzo adattivo.
- Candidato privato 7 sostituzioni + 1 asset; 1.661 file verificati con manifest, precheck e rollback a 1.660 file. **Nessuna nuova versione di produzione**, nessun deploy, schema, runtime, quote o richiesta al provider. L’installato e l’accettazione finale non sono ancora attestati.
- [QA sintetica](docs/project/QA-EVIDENZE.md): 1.514/1.514 asserzioni browser, 137/137 casi store/payload per ciascuna runtime PHP WASM, 633/633 parser PHP per runtime, fixture isolate di preset, callback e conteggi. Nessun test MySQL live. 5.3.1 resta 20% (1/5 gate); 6.2 resta concluso, nessun altro gate modificato.

## 23 dicembre 2026 — 5.3.1 ricerca MySQL: audit source-only e fixture

- Ricostruito il percorso Search/Compare: il motore snapshot MySQL è fallback Search condizionato, non motore primario né sostituzione del confronto tra mercati. La cache delle risposte API esatte è distinta.
- Fixture di proiezione e ammissibilità fallback su tutti i sette mercati: 301/301 casi distinti su PHP WASM 8.0.30 e 8.4.28 ciascuno, 602/602 esecuzioni. Nessuna prova MySQL live, nuova richiesta provider, modifica codice/schema o release.
- 5.3.1 resta **20%** (residuo 80% · 1/5 gate): verificare comportamento effettivamente attivo, criteri pubblici, contatori e prestazioni, decidere il perimetro con l’owner. [QA ed evidenze](docs/project/QA-EVIDENZE.md). Dettagli e fixture strategiche custoditi in Draft privata.

## 23 dicembre 2026 — 6.2 Lucide Icons concluso e accettato

- L’owner ha confermato precheck e collaudo finale il 23 dicembre; gate 4 acquisito. **6.2 — 100%** (residuo 0% · 4/4 gate). Accettazione dichiarata dal responsabile, distinta dal QA sintetico: nessuna verifica indipendente live.
- Sorgente privato allineato al candidato di 49 sostituzioni; 1.660 file verificati con inventario aggiornato, 1.611 invariati, manifest applicativo v3.7.46 immutato. Rollback e baseline Git precedente conservati. Nessun nuovo deploy da parte dell’agente, nessuna nuova numerazione di release.
- Root e QA mantengono i subset già autorizzati; nessuna modifica a quote, schema, runtime, dati o backend. Prossimo requisito 5.3.1 — ricerca MySQL effettiva, poi verifiche residue 5.4. Restyling generale non aperto.

## 23 dicembre 2026 — 6.2 Lucide: candidato, mockup approvato e gate 3 acquisito

- Inventario e provenienza/compatibilità preventiva verificati; gate 3 acquisito. L’owner ha approvato Lucide conservando iconografia Account e asset In evidenza. La candidata patch privata modifica soltanto 49 file di presentazione/artefatti derivati, senza nuova release o deploy.
- Build Next 635/635 pagine: 616 frammenti applicativi identici e 16 con differenze di sole icone; 462/462 attivazioni catalogo, 170/170 entry, rifiuto di bundle/fingerprint non validi, QA sintetica di navigazione, card/React, Search, Hub, lightbox, Admin e carousel. Precheck/manifest e replay patch/rollback verificati. Dettagli e limiti in [QA](docs/project/QA-EVIDENZE.md).
- 6.2 **75%** (residuo 25% · 3/4 gate), design approvato e integrazione candidata; gate 4 resta aperto per precheck dei byte installati, collaudo finale e accettazione. Nessuna modifica runtime, schema, provider, quote o deploy.

## 23 dicembre 2026 — Audit preliminare 6.2 Lucide Icons (sola lettura dei sorgenti)

- Verificati i tre riferimenti Git della baseline v3.7.46 e l'archivio inventario: 1.660/1.660 percorsi e byte coincidono; verificatore offline PASS 1.660/1.660 SHA-256; ZIP source-only con checksum atteso, byte e blob Git identici al pin privato. Verificato dossier allegato; scanner 913 file testuali, 269 candidati. Riscontro della versione installata ancora pendente; nessuna prova live.
- Inventario preliminare privato delle superfici PHP/Next, asset, controlli e famiglie iconografiche. Distinte icone Account già approvate (Lucide 1.8.0), asset di identità/editoriali e dipendenze esistenti; rilevate eccezioni legacy da preservare e verificare separatamente. Rigenerazione e verifica offline del cruscotto PASS 34 requisiti/45 gate. Verificati staticamente 170 frammenti replatform, 6 sidecar e 64 riferimenti sorgente; l'eventuale invalidazione dei fingerprint richiede ricostruzione e prove di attivazione/fallback, non sola uguaglianza visiva.
- Presentato mockup illustrativo su fixture da approvare; nessun sorgente operativo modificato, nessuna nuova dipendenza, patch, deploy, release, accesso a dati reali o spesa. 6.2 resta **50%** (residuo 50% · 2/4 gate); gate 3 e 4 non chiusi. Roadmap, 34 requisiti e 45 gate invariati. Evidenza tecnica dettagliata conservata esclusivamente nella repository privata.

## 23 dicembre 2026 — Priorità di ripartenza: 6.2 Lucide Icons

- Responsabile indica il restante 50% di 6.2 come primo requisito del prossimo ciclo; piano [mirato e verificabile](docs/project/PROSSIMO-INTERVENTO-6.2-LUCIDE.md), roadmap, guida, ADR, quadro, QA e UI aggiornati. Preflight obbligatorio e approvazione del mockup prima dell'integrazione; non implica restyling generale.
- Kit autonomo privato da riallineare al dossier corrente. Nessuna modifica ai 34 ID, ai 45 gate, alle evidenze, alle percentuali o alla baseline v3.7.46; nessuna nuova release assegnata.

## 23 dicembre 2026 — Gerarchia tipografica delle checklist

- Grassetto riservato ai titoli e alle percentuali; residuo e rapporto dei gate raggruppati tra parentesi, voci spuntate e vuote in peso normale. Generazione, regola permanente e controlli aggiornati; stati, percentuali e gate invariati.

## 23 dicembre 2026 — Titoli e voci delle checklist in grassetto

- Evidenziati titoli e singole voci delle due liste «Già acquisiti:» e «Da completare:» nei 10 requisiti parziali. Caselle e percentuali restano lo stato verificabile; la matrice conserva la sua legenda. Regola e generazione CI aggiornate.

## 23 dicembre 2026 — Checklist sintetiche con caselle per gate

- Design delle checklist per requisito: due liste «Già acquisiti:» e «Da completare:» con una voce in linguaggio semplice e una casella per ciascun gate. I 90 dettagli tecnici restano nel registro AVANZAMENTO-GATE con fonti, limiti e criteri; la nuova sintesi alimenta la vista leggibile.
- Generazione e verifica CI aggiornate; invariati tutti i 45 gate, i 34 requisiti, le percentuali e le release effettive.

## 23 dicembre 2026 — Sottopunti esplicativi dei gate

- Per tutti i 45 gate dei 10 requisiti in corso, due sottopunti: significato pratico dell'intervento e prova/limite dell'evidenza acquisita oppure criterio concreto di chiusura. I 19 gate acquisiti e i 26 residui restano distinti; nessun gate aggiunto o promosso senza prova.
- Fonte unica in AVANZAMENTO-GATE, checklist espandibile derivata automaticamente, regola permanente e verifica CI aggiornate. Matrice dei 34 requisiti, stati, percentuali e release effettive invariati.

## 23 dicembre 2026 — Percentuali evidenziate nei titoli

- Percentuali delle checklist in corso in grassetto; generatore e regola permanente allineati. Nessuna modifica agli stati o ai gate.

## 23 dicembre 2026 — Intensità visiva delle caselle di stato

- Nei titoli delle checklist le caselle quadrate SVG locali mantengono il significato: verde per fase conclusa, grigio graduato in base alla percentuale attiva per fase parziale, contorno vuoto per fase da avviare. Percentuale e testo restano espliciti, indipendentemente dal colore. Le immagini sono generate e controllate dalla stessa verifica documentale; nessuna dipendenza esterna, nessun cambiamento a gate o release.

## 23 dicembre 2026 — Caselle dei titoli allineate alle checklist

- Nei titoli espandibili si utilizzano caselle quadrate, come nei gate: ✅ concluso, ☑︎ neutra per fase parziale con percentuale 🚧, ☐ vuota per fase non avviata. La spunta neutra non equivale a chiusura; stati e percentuali invariati. Generatore e regola permanente allineati.

## 23 dicembre 2026 — Indicatori nei titoli delle checklist

- Titoli delle sezioni espandibili: ✅ e grassetto per fase conclusa (chiusura ridotta esplicita), ◐ con percentuale 🚧 per fase parziale, ○ per fase da avviare. Generazione e verifica CI dalla matrice corrente; nessun cambiamento a stati, gate, release o sorgenti.

## 23 dicembre 2026 — Cruscotto visivo e checklist di completamento

- Cruscotto in cima alla [roadmap corrente](docs/project/ROADMAP.md#cruscotto-di-avanzamento): riepilogo dei 34 requisiti, barre a dieci segmenti, percentuali completate e residue, conteggi per fase e sezioni espandibili. Per i dieci punti parziali, checklist distinte sui 45 gate documentati con collegamenti alle evidenze; attività non avviate e decisioni sospese/ridotte/ritirate separate.
- Regola permanente e verifica CI: vista derivata dalla matrice e dal registro gate, rigenerabile senza duplicare la fonte di verità. Corrette le spunte grafiche delle tranche proposte (non concluse).
- Nessun requisito, stato, percentuale effettiva, release o sorgente del portale modificato; baseline v3.7.46 invariata.

## 23 dicembre 2026 — Matrice dettagliata e percentuali verificabili

- Tutti i 34 requisiti riportano scopo originario, valore aggiunto atteso e gate/decisione specifica. Nessuna nuova funzionalità autorizzata, nessuno stato o release riassegnati.
- Percentuali 🚧 calcolate sui gate documentati (10 punti, 45 gate); macrofasi in corso come media dei soli requisiti attivi, esclusi ritirati/ridimensionati/sospesi. Vedere [base di calcolo](docs/project/AVANZAMENTO-GATE.md); non stime di ore né prove live implicite.
- Regola permanente in AGENTS, protocollo, guida di ripartenza e controllo CI; snapshot storico lasciato senza percentuali retroattive. Baseline v3.7.46 e sorgenti privati invariati.

## 23 dicembre 2026 — Legenda visiva permanente della roadmap

- Matrice dei requisiti approvati e roadmap corrente: ✅ e grassetto per C/C/R nel perimetro accettato, 🚧 “Work in progress...” per P/C/P con gate residui, ❌ per E esclusi o ritirati; ⏸️ sospeso, ○ da avviare, ↪ ridimensionato. Le macrofasi e il quadro d'insieme usano la stessa convenzione.
- Regola vincolante in AGENTS e nel protocollo di aggiornamento, guida di ripartenza e verifica automatica CI. Nessuna modifica alle 34 voci, ai loro stati, alle release associate o al runtime del portale. Baseline v3.7.46 invariata.

## 23 dicembre 2026 — Sorgente completo nella repository privata Draft

- Draft resa privata dal responsabile e visibilità verificata; Root e QA rimangono pubbliche. GitHub Actions disabilitate in Draft, nessuna build o deploy.
- Importazione fast-forward della baseline source-only v3.7.46 e dei riferimenti privati di rilascio, senza credenziali, dump, cache o dati operativi reali. Clone remoto indipendente: 1.660/1.660 percorsi, byte e SHA-256 conformi all'inventario già verificato. Il riferimento non è una copia FTP installabile.
- La genealogia storica pubblicata (quattro punte e 65 commit) era già conservata nel merge Root. I 22 residui dell'albero storico di Draft sono separati dal ramo attivo; commit, branch di archivio, tag e asset storico conservati, nessuna riscrittura o nuova pubblicazione di archivi strategici.
- La guida di ripartenza ora permette di usare Draft privata con accesso autorizzato e Root per conoscenze/roadmap, senza reinviare sorgenti o dipendere dalle chat. Il kit offline resta un backup verificato. Baseline v3.7.46 invariata, nessuna spesa aggiuntiva.

## 23 dicembre 2026 — Audit completezza, roadmap visiva e continuità indipendente dalle chat

- Conformità documentale: 34/34 requisiti e stati preservati; spunta e grassetto per C/C/R nel perimetro accettato, peso normale per parziali/ridotti senza conclusione e corsivo per aperti/ritirati. Nessuna release futura attribuita.
- [Quadro d'insieme](docs/project/QUADRO-AVANZAMENTO.md), [audit](docs/project/AUDIT-COMPLETEZZA-2026-12-23.md), [registro funzionalità](docs/project/REGISTRO-FUNZIONALITA.md) e [guida ripartenza senza chat](docs/project/RIPARTENZA-SENZA-CHAT.md). Allineati confini logici, vincoli e gate QA; idee/migliorie distinte da nuovi requisiti autorizzati. Preservata la modifica del titolo README effettuata dal responsabile.
- CI Root estesa a documenti e inventari con verifica automatica; risultati locali: 34 ID, 156 riferimenti interni, manifest 128 originali e 80 adattati superati. [CI documentale 51262463076](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/51262463076) superata. Rischi storici corretti sul branch principale: [build Draft inattiva](https://github.com/staffyouandus-creator/DF-Project-Draft/commit/bff2c81bc2cd6994067bdb92c7a851c4141b68cc), [QA live solo manuale esplicitamente autorizzata](https://github.com/staffyouandus-creator/DF-Project-QA/commit/b5ffb5c1fc5e1ed1ebfa6c5a90bd0e71f317fefd). Nessuna esecuzione dei job storici e nessuna chiamata al sito.
- Nessun deploy, DDL, nuovo servizio, modifica ai 128/80 elementi approvati o aggiornamento runtime. La baseline rimane v3.7.46. Il kit privato resta necessario per lavorare sui sorgenti completi, indipendente dalle chat.

## 23 dicembre 2026 — Allineamento delle tre repository

- Denominazioni verificate: [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root) (canonica), [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA) (collaudi pubblici separati), [DF-Project-Draft](https://github.com/staffyouandus-creator/DF-Project-Draft) (archivio storico). Identità GitHub e genealogia conservate.
- Riferimenti, workflow QA e protocollo aggiornati; workflow storico di build privata in Draft mantenuto inattivo per evitare generazione di artefatti operativi su repository pubblica.
- Nessun cambiamento runtime, schema dati, versione o deploy. La baseline rimane v3.7.46. Il nome del prodotto resta DealFinder.
- Verifica remota: tre ID GitHub e le rispettive genealogie pre-rinomina conservate; 33 file documentali/configurazioni QA allineati (19 Root, 11 QA, 3 Draft), oltre a questa registrazione degli esiti. [CI Root](https://github.com/staffyouandus-creator/DF-Project-Root/actions/runs/51260517457) superata. Tutte le sei suite QA riattivate dai cambi di riferimento sono verdi: [Curated public subset QA](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590295); [Synthetic adapted subset QA](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590348); [DealFinder v3.7.32 - unchanged UI component](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590478); [DealFinder v3.7.32 - Next frontend](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590310); [DealFinder v3.7.31 - acceptance regression](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590299); [DealFinder v3.7.33 - discovery DOM parity](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51260590326). Il collaudo dei due subset è stato ripetuto localmente e in CI sul commit Root verificato `e52fd01ce692bc895d760ddfa82ef182706cdbfd`. Nessuna build di produzione in Draft.

## 23 dicembre 2026 — Protocollo permanente di aggiornamento

- Introdotto obbligo di registrare ogni aggiornamento nel registro, nei documenti pertinenti e nel checkpoint, con verifica del commit remoto. La baseline v3.7.46 resta invariata.
- Nessun deploy, modifica runtime o database. QA separata, budget incrementale €0. La rinomina è registrata nella voce successiva sopra.

## 22 dicembre 2026 — Consolidamento v3.7.46

- Quattro tranche del monolite modulare e risoluzione LKI; baseline v3.7.46 accettata. [Checkpoint](checkpoints/v3.7.46/README.md).
- Consolidamento reale della genealogia delle repository, 128 file pubblicati dopo approvazione e 138 candidati adattati in 80 artefatti autonomi; QA sintetica separata.
- Dossier sanificato di progetto, 34 requisiti originari preservati, stato aggiornato e release associate solo agli interventi documentati come realizzati. [Roadmap](docs/project/ROADMAP.md).

