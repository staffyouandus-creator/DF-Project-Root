# UI/UX e design system

## Principi

- Navigazione chiara e coerenza tra Home, Search, Compare, catalogo, Blog, Hub e Account.
- Mobile e desktop: layout adattivo, controlli con area di interazione adeguata, stati di focus e tastiera.
- Gerarchia visiva: identità, titolo, informazioni utili, prezzo verificato e azione; evitare ripetizioni, badge ridondanti e dati inventati.
- Stato e disponibilità informativa devono essere comprensibili: il CTA verso la fonte è distinto dalla disponibilità di un prezzo verificato.
- Ispirazione DealSeek come benchmark di UX, non replica di sorgenti, asset, claim o grafica. Design system generale solo dopo il mockup accettato.

## Decisioni consolidate

| Superficie | Decisione di progettazione |
|---|---|
| Ricerca e comparazione | Coerenza fra card, elementi principali non centrati indiscriminatamente; metadati ridondanti separati, badge sconto distinti |
| Navigazione Brand | Voce dedicata, directory ricercabile, singolo brand con prodotti, struttura hero coerente e navigazione evidente |
| Scheda prodotto | Gallery, miniature verticali ove possibile, azioni su immagine, recensioni solo se disponibili e autorizzate; prodotti simili |
| Titoli prodotto | Smart Product Titles conservativo; distinguere titolo e dettagli evitando alterazioni semantiche e informazioni non fondate |
| Preferiti | Cuore come affordance riconoscibile; aggiornamento informativo spiegato e separato dalle soglie |
| Alert | Distinzione tra alert configurati e suggerimenti da configurare; filtro Tutti include entrambi |
| Alert, filtri | Ordine: Tutti, Raggiunti, In monitoraggio, Alert da configurare |
| Alert, card | Mostrare identità ASIN quando non sono più disponibili le informazioni prodotto; non duplicare dati laddove una scheda è disponibile |
| Alert, controlli | Prezzo obiettivo compatto; Salva e rimozione con icona in riga, con etichetta accessibile per l'icona; cuore sui preferiti da configurare |
| Alert, prezzo | Data di aggiornamento discreta e non ridondante; CTA di verifica su Amazon quando opportuno, centrata nella card e coerente con altre card |
| Guida | Chiarire differenza tra aggiornamento informazioni e verifica soglie; evitare richieste inutili al provider |

## Rifinitura Account Center del 23 dicembre (accettata)

Richiesta dell’owner: titoli browser localizzati per sezione; griglia Preferiti/collezioni/brand fino a quattro colonne, sigla mercato conservata senza bandiera, conteggio solo da snapshot disponibili, ASIN esplicito, segnaposto immagine vettoriale leggibile e localizzato, testi a piena larghezza utile. Per Avvisi di prezzo, distinguere configurati e da configurare, centrare l’identità senza fotografia, adattare la griglia 4/3/2/1 al contenitore e mantenere azioni accessibili. Svuotare e salvare una soglia mantiene la card tra quelle da configurare sfruttando i preferiti, rispettando i limiti esistenti; non impostare un prezzo fittizio. Preset effettivi soltanto in presenza di prezzo verificato. Scelta intermedia poi consolidata; non è il restyling generale.

**Seconda correzione richiesta dall’owner:** mantenere il refresh LKI visibile nelle sezioni con prodotti salvati, anche alert da configurare, disabilitato con spiegazione quando non consentito dal server. CTA Preferiti specifica per ciascuna tab, nessuna sigla mercato visibile nelle card Brand/Collezioni (destinazione e nome accessibile preservati). Conteggi solo da snapshot verificabili con disponibilità esplicita, immagine segnaposto con sottoscritta discreta, etichette a peso più leggero, Salva accanto all’input negli alert da configurare e CTA Vedi su Amazon. Scelta intermedia, superata dalle correzioni successive.

**Terza correzione richiesta dall’owner:** nascondere il refresh LKI quando non autorizzato dal server (non aggirare le guardie); verificare il motivo nell’Admin tramite diagnostica esplicita di sola lettura. Non mostrare diciture di conteggio se non verificabile; conteggi da snapshot compatibili della selezione principale. Rimuovere il testo visivo ridondante del placeholder, conservando alt e scritta interna; CTA Vedi su Amazon anche negli alert configurati. Riquadro di esplorazione illustrato nella toolbar Brand/Collezioni, in luogo della CTA duplicata. Scelta intermedia pre-accettazione.

**Quarta correzione richiesta dall’owner:** riquadro di esplorazione illustrato identico per Offerte, Collezioni e Brand, testo normale e prefisso ASIN non in grassetto. Ripristinare la tipologia del prezzo di riferimento già ammesso nelle card PHP/Next: listino solo se identificato come tale, fallback «Prezzo di riferimento» se manca l’informazione, opzione di personalizzazione conservata. Nessuna estensione dei TTL o riattivazione di dati commerciali scaduti. Scelta intermedia pre-accettazione.

**Esito finale owner (13:54):** chiusura accettata. Refresh LKI mostrato soltanto quando il server lo consente; controlli straordinari Admin rimossi dopo ripristino. In Favoriti CTA singola illustrata per tab, mercato non duplicato nelle card follow, conteggi verificabili soltanto; avvisi ordinati e modifica soglie senza perdere l’intento. Preferenza notifiche account persistente separata dal collegamento del dispositivo, scelta esplicita e nessuna nuova registrazione automatica; testi pubblici comprensibili, senza jargon. Non riaprire l’argomento senza evidenza di nuova regressione.

## Preservare le scelte accumulate

- Header/nav e footer condivisi, hero e carousel originali con CTA leggibili e controlli manuali; non modificare l'acquisizione commerciale per ottenere un cambiamento grafico.
- Search/Compare con resa coerente, filtri, card e rating solo se verificati; Brand, scheda ASIN e lightbox con miniature, zoom, frecce, chiusura e focus.
- Blog/guide: immagini editoriali autorizzate, navigazione e paginazione coerenti; verificare copertura lingua/contenuti, non presumere traduzione di ogni articolo.
- Account: aside e griglia responsive approvate, mercato distinto dalla lingua dell'interfaccia, toast/feedback, profilo, preferiti, cronologia facoltativa, soglie e azioni non ridondanti.
- Admin: conservare navigazione e sidebar approvate, flussi editoriali e Promotion Studio; anteprima distinta dall'attivazione, nessun accesso riservato da superfici pubbliche.

Riferimento: [registro funzionalità](REGISTRO-FUNZIONALITA.md). Applicare solo scelte ancora attuali; se una preferenza storica è stata superata, prevale la decisione più recente.

## Cosa resta

La v3.7.46 stabilizza specifiche superfici e rifiniture Account ma **non** costituisce il restyling generale del sito. La macrofase 6 deve iniziare con inventario di token (colore, tipografia, spaziatura, componenti, icone, breakpoints), mockup distinto dalle superfici di produzione, approvazione, implementazione progressiva e verifica visiva/responsive/accessibile. Le librerie selezionate vanno motivate, mantenendo stile e compatibilità. Nessun asset di terzi va copiato senza provenienza autorizzata.

**Intervento mirato concluso:** [6.2 Lucide Icons](PROSSIMO-INTERVENTO-6.2-LUCIDE.md), inventario, proposta visiva, integrazione progressiva, QA e accettazione owner (4/4). Preservare icone Account e In evidenza, marchi e deroghe approvate. Questo non apre il restyling generale o il design system complessivo.

## Criteri di accettazione per modifiche UI

1. Ogni stato vuoto, errore, caricamento, record scaduto, prezzo non verificato e lingua è previsto.
2. Nessuna regressione su i18n, URL, interazioni precedentemente accettate o passaggi da preferito ad alert.
3. Controlli operabili da tastiera, testo comprensibile, CTA con azioni coerenti e label per sole icone.
4. Confronto desktop/mobile e, ove applicabile, parità con superfici Next esportate.
5. Mockup e feed sintetico non fanno promesse su prezzo o disponibilità reali.

## Linguaggio rivolto al consumatore (decisione owner, 23 dicembre 2026)

La persona deve capire il vantaggio, lo stato e l'azione utile: preferire «Dispositivi associati», «Ultimo prezzo rilevato», «Verifica su Amazon» a nomi di database, API, snapshot, codici HTTP o diagnosi di sviluppo. Non eliminare le avvertenze di accuratezza, riconnessione, compatibilità, privacy e conferma delle operazioni. Riservare informazioni tecniche utili a Admin e Developer; non cambiare le guardie per semplificare il testo. Applicare questa regola alle sette lingue e verificarla nelle future iterazioni UX, senza anticipare restyling generale.

## Occasioni aggiuntive nelle superfici snapshot (decisione owner, 23 dicembre 2026)

La sezione «Altre occasioni da non perdere» deve essere coerente nelle pagine con snapshot, esplicitamente esclusa la homepage. Preservare la distinzione tra selezione primaria e supplementare e la pertinenza: Brand stesso marchio/mercato, deduplica globale, conteggio della directory comprensivo delle alternative effettivamente mostrate. Non aggiungere automaticamente griglie estranee a scheda ASIN, ricerca/comparazione e account, che hanno finalità distinte. Risultati non disponibili non inventati. Audit consegnato. Il 23 dicembre l’owner approva deduplicazione prima di Brand; candidato in attesa di collaudo. Sezione supplementare separata sotto la selezione primaria (prima pagina, max 11), mantenere prezzi verificabili e conteggio coerente con tutti i risultati mostrati; se incompleto, non mostrare un numero presunto. Segui/Non seguire più accanto al titolo della hero quando lo spazio lo consente, a capo nei layout stretti, focus e azione invariati.

**Rifinitura richiesta (23 dicembre):** scroll-top 70/35 px desktop e 60/16 px mobile con area sicura; Segui/Non seguire più compatto, arrotondato e hover, focus e touch preservati; bordo Confronta il prezzo più chiaro, testo e interazione invariati. Candidato grafico in attesa di verifica owner.

**Conteggio aggregato richiesto:** sul dettaglio delle pagine commerciali con selezione e occasioni aggiuntive, mostrare il totale degli ASIN distinti effettivamente resi, senza suffisso Amazon; non chiamare offerte i prodotti non necessariamente scontati. Conteggio non disponibile omesso, stato vuoto primario esplicito, homepage senza sezione supplementare.


**Rifinitura dopo collaudo realtime owner (17:52):** descrizione singolo marchio «Non perderti le migliori offerte applicate in questo momento al marchio **[nome]**, accuratamente selezionate da DealFinder», bandiera del mercato e solo nome in grassetto nelle sette lingue. Contorno Confronta più chiaro, hover discreto, focus visibile, comportamento touch e moto ridotto, nessun cambio di dimensioni o destinazioni. Candidato mirato, non restyling generale.


**Chiusura Brand (19:13 CET):** l’owner conferma funzionante la rifinitura finale; il prossimo intervento è il restyling Admin Center. Adottare stessa cura e grammatica Account Center, ma preservare info diagnostiche utili, nav, ruoli e flussi Admin. Prima audit e mockup da approvare secondo [piano Admin Center](PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md); nessun restyling pubblico generale.


## 23 dicembre 2026 — Prima proposta visuale Admin Center (non approvata)

Audit offline del riferimento accettato. Proposta da sottoporre all’owner: sidebar e navigazione esistenti, grammatica visiva coerente con Account Center, card e gerarchia più chiare senza ridurre la densità utile. Dashboard: indicatori operativi raggruppati ma metriche, destinazioni e significato dei dati distinti. Configurazioni: distinguere informazioni salvate e modifica, organizzare controlli quotidiani, avanzati e informazioni di autorità/revisione; preservare funzionalità, contratti, ruoli e conferme. Nessuna modifica alle sezioni pubbliche, nessuna implementazione prima dell’approvazione. La proposta e gli inventari dettagliati rimangono privati, i collaudi runtime sono pendenti.


## 23 dicembre 2026 — Approvazione e precisazioni Admin Center

Mockup Dashboard/Configurazioni approvati alle 19:54 CET. Alle 19:59 l’owner decide di rimuovere il riquadro Sicurezza ridondante dal cockpit, mantenere il modulo dedicato e gli indicatori sessione, raggruppare informazioni operative e dare titoli coerenti; richiede una stampa unica delle schede di ogni sezione e una valutazione d’insieme dell’organizzazione. Candidato: cockpit completo per famiglie, panoramica delle Configurazioni leggibile e navigazione coerente; titoli della sezione e stampa dei pannelli autorizzati già caricati, non una raccolta di dati/pagine remote. Nessun ampliamento dei privilegi o delle operazioni; revisione delle tab esistenti senza introdurre nuove route. Le altre superfici mantengono funzionalità ed esperienze già approvate. In attesa precheck e collaudo installazione owner prima di consolidare il candidato.


## 23 dicembre 2026 — Admin Center: rifinitura globale e cockpit (candidato 02)

Pesi ridotti: titoli principali 600, KPI e titoli secondari 500, corpo/menu normale; anteprime pubbliche mantengono propria tipografia. Sidebar senza sottotitoli, stato MFA nel contesto Sicurezza, tab Configurazioni allineate agli altri workspace per stati, hover e focus. Panoramiche con metrica, ambito e scorciatoie alle schede autorizzate; nuova Panoramica Promozioni e Newsletter. Dashboard aggregata senza card Sicurezza. Scheda Autorità e revisioni per funzioni specialistiche esistenti, preservando ancore e azioni. Stampa grafica A4 orizzontale con tema, card e tabelle, solo dati autorizzati già caricati, non una raccolta di dati server o anteprime. Candidato offline, collaudo owner e conferma ancora necessari.


## 23 dicembre 2026 — Admin Center: quattro colonne e help; Preferiti Collezioni (candidato 03)

Cockpit a quattro colonne desktop secondo larghezza effettiva del workspace, due o una quando non c’è spazio; mantenere altezza naturale, focus, stato delle schede, contrasto e stampa. Configurazioni: quattro gruppi pertinenti, tutti i valori e link esistenti conservati. Tooltip operatori con definizione, finalità, esempio del risultato e consiglio in blocchi leggibili, senza duplicazione, segreti o nuove azioni. Preferiti Collezioni: conteggio unico dei prodotti idonei di selezione primaria e supplementare negli snapshot, stesso significato operativo di Brand; valore non determinabile non mostrato. Candidato offline, collaudo owner ancora pendente.

## 24 dicembre 2026 — Admin Center 03 accettato, restyling pannelli proposto

A seguito della valutazione multidisciplinare offline, l'owner approva la preparazione di mockup desktop/mobile per un restyling mirato dei pannelli operativi di tutte le sezioni, senza rifare la shell, la navigazione o i flussi già accettati. Priorità: gerarchia e componenti comuni, KPI senza ripetizioni, tabelle/filtri/stati, form e anteprime, pannelli specialistici; mantenere cockpit e quattro colonne delle Panoramiche, dashboard senza blocco Sicurezza, stampa fedele e redatta. Approvazione dei mockup necessaria prima di implementare la nuova patch. Nessun costo, deploy, modifica DB, configurazioni, guardie, quote, cron o acquisizione. 5.3.1 resta sospeso 20% (1/5), Admin Center ancora in corso, 34 requisiti/45 gate immutati.

## 24 dicembre 2026 — Prima proposta dei pannelli (superata)

Prototipo HTML locale navigabile e raccolta PDF di 14 schermate consegnati all’owner. Sei viste rappresentative (Dashboard, Configurazioni, API e cache, Blog, Newsletter, Promozioni): card e gerarchie leggere, tab e azioni differenziate, tabelle/filtri, letture e form separati, anteprima editoriale; SEO, Sistema e Sicurezza da recepire con gli stessi componenti. Viste parziali, dati sintetici, nessuna operazione reale. QA del solo mockup: 12 scenari Chromium 1440/390 px, nessun overflow di pagina, errore JS o richiesta esterna, corretto titolo e scroll; 2 render tema scuro, navigazione mobile, cambio tema e viewport anteprima PASS. Nessuna modifica applicativa, implementazione da autorizzare dopo approvazione visiva; baseline accettata 03 e 5.3.1 sospeso invariati, €0.

## 24 dicembre 2026 — Mockup fedele alla 03, nuova proposta

L’owner ha chiesto di rivedere la proposta grafica precedente perché la rappresentazione parziale perdeva opzioni, switch, toolbar sticky e anteprime. La prima proposta è superata; nessuna regressione della 03 installata è stata attestata da quell’osservazione. Nuovo laboratorio offline derivato dai renderer e asset reali della 03, 9 sezioni/11 pagine con varianti sintetiche (Configurazioni, Promozioni). Confronto grafico reversibile via toggle, stessi controlli; CSS isolata con superfici, tab, gerarchie e azioni più sobrie, nessun markup operativo rimosso. Catalogo Creatività popolato con due righe sintetiche, una attiva e una bozza, e nuova creatività; modalità File soltanto fixture per render, non cambio dell'autorità reale. Tutte le operazioni server e salvataggi bloccati. QA: parità statica 10/10 viste, 57 form nel contenuto, 1.172 controlli, 5.911 option, 23 iframe/280 help editoriali. Browser file locale indipendente 30/357 PASS; suite 22/294 PASS su 11 pagine incluse anteprime, risorse, interazioni e blocchi di rete; CSS integrata 20/450 PASS; QA catalogo 3/3 casi. Baseline 1.673/1.673 hash immutati; ZIP di sola consultazione e PDF 20 schermate consegnati. Nessun deploy, configurazione, DB, autorizzazioni, quote, acquisizione, frontend commerciale o gate modificato. 5.3.1 resta sospeso 20% (1/5); implementazione subordinata all’approvazione owner della nuova proposta.

## 24 dicembre 2026 — Proposta definitiva del restyling Admin Center (in attesa di approvazione)

L'owner chiede una vera riprogettazione, non soltanto contrasto e CSS, senza regressioni. Il prototipo navigabile offline sostituisce le due precedenti proposte, conserva la shell e i controlli reali e riorganizza la gerarchia e i flussi: cockpit della Dashboard con gruppi prioritari e 12 pannelli, Configurazioni organizzate per righe e attività, Promozioni con mappa/anteprime reali e master-detail delle creatività, Blog con calendario prioritario, gli altri moduli con contesto della scheda e separazione dati/azioni. Barra superiore mobile compatta con tutte le azioni. Confronto originale 03 in scheda separata, nessuna perdita di edit locali. Tema scuro/chiaro, stampa locale e redazione delle informazioni preservati.

11 pagine (9 sezioni e 2 varianti), dati sintetici e operazioni server bloccate. 59 asset originali byte-identici e 1.673/1.673 file source-only verificati. QA finale Chromium 33/694 PASS (1440 desktop, 390 mobile, 320 mobile scuro), parità dei controlli, opzioni, form e anteprime; ulteriori 3/38 navigazione e blocchi, 8/160 Configurazioni, 6/114 editor e 27 verifiche mosaico PASS. Stampa effettiva di tre report sintetici verificata. Nota: un'intermittenza del repaint delle anteprime nello stress artificiale con caricamento simultaneo dei frame è riprodotta anche nella 03 originale; prova finale con caricamento sequenziale e normale interazione riuscita. Non è attribuita a una regressione live e resta da rivalidare in implementazione. ZIP Windows con CRC e manifest verificati, PDF 29 schermate. Prototipo non installabile consegnato all'owner, sorgenti e prove custoditi nella repository privata, archivio `4b675a4596be2d5b857b5a2d52f0e6d9e4c069f6`. Sorgente accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree immutati; nessuna modifica applicativa, database, autorizzazioni, provider, quote, cron, acquisizione, frontend commerciale, deploy o nuovi costi. Versione v3.7.46 e 34 requisiti/45 gate invariati; 5.3.1 resta sospeso 20% (1/5).

Prossimo passo: attendere l'approvazione esplicita dell'owner. Soltanto dopo, integrare nel sorgente reale a partire dalla 03 con verifica contratti ed editor, precheck, manifest, rollback, QA funzionale/visuale/accessibilità/sicurezza e collaudo owner. Non installare il laboratorio e non confondere parità offline con collaudo live.

## 24 dicembre 2026 — Revisione del prototipo Admin Center secondo indicazioni owner (attesa approvazione)

L'owner chiede toolbar con la grafica originale 03, più contrasto fra pannelli separati, revisione delle informazioni e stessa grammatica visuale. La proposta offline aggiornata sostituisce la precedente: Dashboard senza indice aggiunto né apertura API ridondante, 12 CTA puntano alle tab/ancore effettive; Newsletter con Lingue e Importazione separate in griglia 1+2 colonne e registro sempre aperto, disclosure di gestione sensibile mantenuta; API e cache con controlli in due colonne uguali. Tutte le sezioni adottano pannelli, titoli, metriche, stati e CTA discreti coerenti. I dati e le avvertenze pertinenti (ambito, stato, limiti, N/D, autorità e accesso) restano: non si inventano statistiche, non si rimuovono controlli. Audit per sezione riservato allegato al prototipo; il confronto apre la scheda originale equivalente separata, preservando edit locali. Nessuna nuova route server installata.

QA offline finale: 33 scenari / 727 verifiche PASS (1440 desktop chiaro, 390 mobile chiaro, 320 mobile scuro), parità computata delle toolbar, form, opzioni, switch, help, frame, stampa e rete bloccata. Ulteriori 6/120 collegamenti Configurazioni e confronto stessa tab, 72 verifiche Dashboard/Newsletter; suite indipendenti 8/216 Configurazioni, 32/536 moduli operativi, 6/106 editor e 27 stati tab con controlli/form/iframe e toolbar (hover incluso). 59 asset originali identici; 1.673/1.673 file sorgenti baseline immutati. Nessun errore JS nel collaudo finale; l'intermittenza di repaint nel precedente stress artificiale dei frame, riprodotta anche nella 03, resta da rivalidare durante l'implementazione dopo approvazione. ZIP Windows con CRC e manifest verificati, PDF 32 schermate effettive consegnati. Prova locale, non attestazione del sito live.

Archivio privato-only `fbe75c3f7530fdc7fa0071811ab9293833454265`; pin accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e albero sorgente immutati. Versione v3.7.46, 34 requisiti/45 gate invariate; 5.3.1 sospeso 20% (1/5). Nessuna modifica applicativa, database, autorizzazioni, quote, cron, acquisizione, frontend commerciale, deploy o nuovi costi. Attendiamo approvazione esplicita, poi precheck, implementazione reale e QA/rollback incrementali esclusivamente dalla 03, con collaudo dell'owner. Non installare il laboratorio.

## 24 dicembre 2026 — Admin Center 04: implementazione approvata, candidato consegnato (attesa collaudo)

L'owner approva esplicitamente la proposta rivista il 24 dicembre alle 09:51 CET. Integrazione nei sorgenti effettivi dalla 03 già confermata funzionante (alternativa DA-ADMIN-CENTER-02 della precedente patch). Tre sostituzioni Admin-only, 1.670/1.673 percorsi invariati, 0 aggiunte/rimozioni: asset esistenti revisionati e abilitazione della presentazione nei soli nove ingressi principali autorizzati. Toolbar originale, pannelli indipendenti e contrastati, CTA per schede realmente esistenti, Newsletter con griglia 1+2 e registro sempre aperto conservando protezioni delle azioni sensibili, API e cache in due colonne uguali. Dati/limiti/autorità significativi preservati; nessuna nuova capacità, route server o azione. Procedure di accesso/step-up e superfici specialistiche protette non alterate. 

QA offline reale: 114 esecuzioni PHP-WASM (di cui due cataloghi popolati), 43 coppie renderer/387 verifiche, 159 form e 2.336 campi invariati; 60 render shell in PHP 8.0.30 non eseguiti per incompatibilità preesistente della baseline, parser/ingresso/guard verificati su entrambe le versioni PHP. 55 scenari Chromium/996 verifiche finali PASS, 3/48 verifica dei 12 link Dashboard su tre viewport. Toolbar computata invariata, opzioni e form validati, 23 anteprime reali per stato editoriale e stampa redatta. In stato senza permesso/pannello di importazione Newsletter, solo CTA inoperante neutralizzata; due differenze raw relative al flag disabled attese e risolte in 3/54 rerun, form/permessi invariati. Suite indipendenti 21/529 Configurazioni, 104 Dashboard/Newsletter, 24 casi/54 stati e tre sessioni creative editor, 64/2628 moduli operativi (tre differenze temporali ricondotte al normale countdown MFA, confermate prima/dopo), 8 ingressi fail-closed 503. Nessuna richiesta provider o POST realmente trasmessa. ZIP DOS/Windows con CRC e manifest; precheck mirato 225/225, riproduzione esatta e rollback 1.673/1.673; quattro test negativi respinti. Nessuna prova autonoma live o installazione attribuita.

Archivio candidato privato `8730da4790059588fb7c5bb81a4a2dbda7a33b67`, albero candidato prospettico `e81b18098f376b48e294035ff72b3c441a1f6bc4`, verificato contro calcolo locale. Patch DA-ADMIN-CENTER-03, rollback e prove conservati; pin accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree stabile `411af0e25e4611241ffe2a2adb0f9ae43e3375c1` intatti. Pacchetto consegnato per installazione manuale e collaudo dell’owner; non promuovere prima della sua conferma. Versione applicativa v3.7.46, 34 requisiti/45 gate invariati, 5.3.1 ancora sospeso 20% (1/5). Nessuna modifica DB/frontend commerciale/quote/autorizzazioni/cron/acquisizione, nessun deploy, €0.

## 24 dicembre 2026 — Admin Center 05: contrasto, densità e stampa fedele al workspace (candidato)

L'owner chiede ulteriore contrasto, pannelli più compatti e grammatica visiva coerente in tutte le sezioni, e segnala che la stampa ricomponeva il layout anziché riprodurre la risoluzione visualizzata. Base di lavoro candidata 04, non ancora esplicitamente accettata: mantenute due alternative per la 05, dalla 04 se realmente installata oppure cumulativa dalla 03 (ultima baseline accettata). Intervento circoscritto alla presentazione dei pannelli, toolbar native immutate, tutti i controlli/dati/permessi e griglie responsive conservati. Misure sintetiche: Dashboard desktop −17,4% di altezza, schede operative Configurazioni fino a −16,3% desktop / −11% mobile, report Cache −10–13%. Misure di layout, non prestazioni live.

Stampa originale 04 riproducibilmente ricomponeva Dashboard in 2 colonne sia a 1440 sia a 390. 05 usa la geometria dello spazio di lavoro catturata prima della stampa, stile/colonne/colore e tipografia misurati dell'area stampabile attiva, riduzione proporzionale su A4 orizzontale, breakpoint coerenti per ricostruire le altre schede autorizzate già caricate, redazione ed esclusioni originali conservate. Nessuna fotografia raster o accesso a nuovi dati, nessun form/POST/rete, nessuna mutazione di selezioni o valori. Cache geometrica solo su eventi pertinenti, non polling. In caso di impossibilità di preparare la copia redatta, stampa autenticata fallisce chiusa. PDF nativo prova 1920/1440 4 colonne e mobile 390/320 1 colonna, colore e titolo reali; Dashboard desktop 2 pagine, mobile 4 (corretto margine che generava foglio vuoto a 320, nessun blocco testo perso o spostato). Newsletter, Settings e Promozioni popolata verificati su PDF reale, nessun contenuto fuori pagina, nessuna esposizione di marker riservati; sezioni editoriali molto lunghe restano complete anche se molte pagine. La scala fisica/sfondi dipendono anche da browser e stampante. Non si dichiara screenshot pixel-perfect di controlli, media o credenziali redatti.

QA offline 43 coppie renderer/387 verifiche, 159 form e 2.336 campi invariati; 114 esecuzioni effettive PHP-WASM più rendering sinteticamente verificati (include 2 cataloghi; skip noto shell 8.0.30 preesistente, parser/ingressi/guard in entrambi i runtime). Due suite Chromium integrate 53/1461 e 36/990 PASS, test desktop extra 1920 e controlli dello spazio catturato, stampa PDF nativa e fix finale narrow. Suite indipendenti Dashboard/Newsletter 188, Configurazioni 21/589, operazioni 56/830, Promozioni/Blog 15 stati integrati più varianti; prove locali con fixture, nessuna connessione/provider o deploy. Precheck 225/225 in entrambe le alternative, replay candidato e rollback integrali 1673/1673, prove negative e CRC ZIP classico Windows superati. Tre sostituzioni da 04, quattro cumulative da 03, nessuna aggiunta/rimozione. Versione applicativa v3.7.46 immutata.

Archivio candidato privato `6640feaed410eb1a83ab50cef535351ae374bd63`, albero candidato prospettico `03190ae8941514db0ff3013ed61ab55aeab8f8ea` verificato remoto, pin 03 accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree stabile `411af0e25e4611241ffe2a2adb0f9ae43e3375c1` intatti. Pacchetti patch/rollback e prove con due basi distinte consegnati, unica alternativa scelta via precheck; nessun deploy o collaudo autonomo live. Attendiamo installazione e conferma esplicita owner prima di consolidare. Nessuna modifica DB/frontend commerciale/quote/autorizzazioni/cron/acquisizione, €0. 5.3.1 resta sospeso 20% (1/5), 6.2 completo, 34 requisiti/45 gate invariate.
