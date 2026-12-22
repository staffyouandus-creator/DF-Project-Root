# 05 — Dalla conclusione del replatform alla macrofase 5

Cronologia delle decisioni e degli sviluppi della famiglia v3.7.41–v3.7.45.23. Il documento descrive le tappe storiche, non una nuova roadmap operativa. La baseline di sviluppo consolidata successivamente è **v3.7.46**, consegnata e accettata; lo stato corrente dei 34 requisiti resta nella roadmap aggiornata. Gli stati intermedi, i risultati QA e le stime dell'epoca non attestano da soli il collaudo del sito in produzione.

## Passaggio dalle v3.7.39–.40 alla v3.7.41

I checkpoint pubblici documentano la progressione finale della macrofase 4: v3.7.39 ampliò le superfici Home, Search, Compare, Blog e Hub con 141 nuove esportazioni, e la v3.7.40 aggiunse 22 modelli. Le build riportate furono rispettivamente 606 e 628 pagine, comprese le pagine tecniche. La v3.7.39 fu successivamente confermata funzionante dall'owner; la v3.7.40 era ancora candidata al relativo checkpoint, con QA offline positiva e senza certificazione universale del runtime live. La tassonomia colloca Natale tra le collezioni in evidenza e le offerte lampo/top nelle promozioni; URL e navigazione vennero preservati. La chiusura della fase resta legata alla successiva v3.7.41.

## 1. Fine delle macrofasi 1–4 e approvazione della roadmap

- **Confermato dall'owner:** v3.7.41 funzionante; non riaprire il replatform Next.js già accettato. Prima della fase 5, analisi di fattibilità delle integrazioni e ridefinizione dell'intero perimetro.
- Il 16 dicembre 2026 viene congelato un programma di **34 requisiti** nelle macrofasi 5.1–6, raggruppati per affinità e con conclusione progettuale prevista nella famiglia v3.7.48. L'obiettivo è storico: non costituisce una scadenza garantita.
- **Budget aggiuntivo 0 €**, uso delle CI pubbliche compatibili con il budget e con i dati autorizzati, nessun servizio a pagamento introdotto implicitamente, nessun deploy automatico. Restano invariati URL, SEO, autenticazione, compatibilità PHP/MySQL e percorso Next.js.
- Si valuta l'elaborazione offline per le parti editoriali di proprietà, senza assumere disponibilità gratuita illimitata né diritti di trattamento dei dati commerciali. Non tutti i modelli, tecnologie e motori considerati in questa fase sono poi stati adottati.

| Area approvata | Requisiti originali |
|---|---|
| 5.1 — Interoperabilità e AI readiness (5) | OpenAPI 3.1, llms.txt, documentazione API, accesso controllato, MCP |
| 5.2 — AI-Native Intelligence (8) | Product Enrichment, Semantic Search, Gift Finder, Orama/Fuse.js, traduzione contestuale, guide intelligenti, pipeline CI per AI, AI Code Review |
| 5.3 — Evoluzione commerciale (6) | Ricerca intelligente MySQL, Brand, schede prodotto ASIN, coupon evoluti, segnalazioni, prodotti simili |
| 5.4 — PWA e fidelizzazione (4) | Service Worker, Web Push e VAPID, preferiti sincronizzati, alert personalizzati |
| 5.5 — Performance e qualità (6) | Core Web Vitals, SEO strutturata, monitoraggio errori, browser/accessibilità, analytics first-party, immagini proprie |
| 6 — Frontend definitivo (5) | Radix UI, Lucide Icons, grafici SVG/Chart.js, design system, restyling |

Il programma originale resta preservato anche quando una funzione è ridimensionata, sospesa o rimossa: l'approvazione storica non equivale a completamento, attivazione corrente o autorizzazione alla pubblicazione di implementazioni riservate.

## 2. v3.7.42–v3.7.43.5 — Interoperabilità, ricerca e chiusura ridotta della fase 5.2

La fase **5.1** si conclude nel perimetro autorizzato: documentazione e descrizione delle risorse, interoperabilità controllata e predisposizione MCP. Non rappresenta l'apertura illimitata delle risorse a sistemi terzi.

La famiglia **v3.7.43** affronta le funzionalità AI-Native e di ricerca. L'autocompletamento globale viene mantenuto; si consolidano allineamento, UX, set di lingue e compatibilità con il portale. Non è attestata l'adozione completa di un motore semantico o di una pipeline AI sulla totalità del catalogo. Il Gift Finder, sperimentato in più candidate con percorsi integrati e grafica coerente, si rivela poco utile nell'esperienza osservata dall'owner. Si decide quindi un **rollback selettivo**, senza rimuovere l'autocompletamento o altre attività già accettate.

- **Confermato dall'owner:** v3.7.43.5 installata e funzionante dopo il rollback Gift Finder. La 5.2 viene chiusa nel perimetro ridotto.
- **Riportato durante lo sviluppo:** QA su render PHP, asset e fixture sintetiche; alcuni scenari browser erano predisposti ma non ancora eseguiti. Si rafforzano i controlli contro CSS incompatibili e asset disallineati.
- Si rifiuta l'obbligo di installare Docker Desktop sull'ambiente personale; i collaudi mancanti devono essere dichiarati, non simulati come conclusi. La CI pubblica rimane una scelta di budget, con materiale separato e privo di dati riservati.

## 3. v3.7.43.6–v3.7.44.1 — Audit, rifiniture e Smart Product Titles

Prima di riprendere la 5.3 l'owner dispone un audit straordinario e una sospensione temporanea delle macrofasi successive. L'analisi storica distingue i sorgenti dai file runtime e non autorizza cancellazioni indiscriminate. È approvato inizialmente un mockup di semplificazione Admin; la scelta successiva mantiene l'organizzazione originale. La parentesi di manutenzione viene chiusa senza stravolgere la struttura operativa.

Smart Product Titles assume priorità. Si prevede una presentazione più leggibile che mantenga i dati originali separati dalla resa grafica; non si altera il design delle card senza approvazione. Vengono concordate la separazione fra marca e condizioni, la coerenza di Search/Compare, il badge di sconto quando supportato, la valutazione con stelle e conteggio, preservando i pulsanti Compare.

- .43.7–.43.8: interventi di allineamento e rifinitura; l'owner segnala che l'effetto Smart Titles non risulta ancora visibile.
- .44.1: candidata Advanced predisposta per attivazione pubblica su esplicita decisione dell'owner. Il successivo sviluppo commerciale la assume accettata.
- **Evidenza e limite:** test locali numerosi e risultati di laboratorio sono riportati nelle release; la candidata .44.1 non era ancora attestata come installata nel suo checkpoint conclusivo. Il passaggio alla famiglia .44 non deve essere confuso con una nuova validazione legale delle trasformazioni o una licenza di riutilizzo commerciale.

## 4. v3.7.44.2–v3.7.44.5 — Recupero commerciale e restyling mirato

Si riprende il checkpoint commerciale 5.3: directory Brand, pagine del marchio, dettaglio prodotto e prodotti simili. Gli hotfix ripristinano l'accesso e la coerenza di lingua/marketplace. La directory e le schede vengono rifinite per continuità con il portale: navigazione Brand, apertura visuale comune alle pagine catalogo, immagini e impaginazione coerenti, galleria e controlli accessibili, card simili senza duplicazioni di link. Il restyling riguarda queste pagine e non autorizza una rifondazione globale della UI.

- **Confermato dall'owner:** .44.3 funzionante dopo i recuperi commerciali; il collaudo deriva dai messaggi di riscontro, non da una verifica indipendente completa di tutte le fonti.
- .44.4–.44.5: rifinitura Brand e schede prodotto. Il lavoro QA rileva che un'incompatibilità di asset potrebbe far ricadere le pagine sul renderer legacy: il mantenimento dell'attivazione Next.js diventa un gate esplicito. La .44.5 viene consegnata come candidata con collaudo sul server ancora da confermare nel checkpoint.
- La 5.3 non è dichiarata universalmente completata: ricerca MySQL, coupon e segnalazioni richiedevano evidenze specifiche. Le affermazioni storiche di avanzamento percentuale non sono metriche correnti.

## 5. v3.7.45.1–v3.7.45.4 — Decisioni commerciali e avvio fidelizzazione

La famiglia .45 prosegue il perfezionamento delle schede, della galleria e delle icone. I problemi amministrativi emersi durante i cambiamenti vengono corretti senza eludere autenticazione e controlli di sicurezza; il recupero dell'accesso Admin viene confermato dall'owner.

Sul fronte commerciale si precisa una decisione fondamentale:

- **Coupon evoluti (5.3.4):** il risultato desiderato era acquisire automaticamente coupon validi da una fonte autorizzata, non costituire una banca di codici gestiti manualmente. La fonte alternativa esplorata aveva ancora un'autorizzazione in sospeso. L'owner dispone di proseguire senza attendere: l'integrazione automatica viene **sospesa**, senza attestazione di acquisizione reale o collaudo operativo.
- **Segnalazioni offerte (5.3.5):** l'owner giudica la funzione poco utile e ne approva la **rimozione selettiva**. Conferma l'esecuzione; successivamente chiede e conferma l'intervento di pulizia degli elementi non più necessari. La funzionalità pubblica di quella specifica implementazione non è quindi da riattivare automaticamente. La voce originale resta tracciabile nella roadmap con il suo storico e le relative limitazioni, non come richiesta nuova.
- Le due decisioni sono circoscritte: non eliminano gli altri prodotti della fase commerciale, né equivalgono a un'accettazione generale di ogni requisito.

La priorità passa a **PWA e fidelizzazione**: Account Center, preferiti, cronologia facoltativa, soglie di prezzo, notifiche Web Push anche a pagina chiusa. L'owner richiede esplicitamente di non rinviare la componente Web Push; è inoltre approvato Google Sign-In con verifica lato server, controllo sull'attivazione e supporto multilingue. In questa fase si preparano e collaudano localmente i meccanismi di manutenzione e pianificazione remota. Durante l'installazione si riscontra un errore di accesso amministrativo, poi risolto, e un problema di compatibilità con HTTPS del proxy. È riportato un hotfix mirato, conservando i controlli di sicurezza. Il checkpoint .45.4 non attesta ancora completati il collaudo end-to-end delle notifiche, l'effettiva configurazione Google e tutte le verifiche di pianificazione.

## 6. v3.7.45.5–v3.7.45.23 — Account Center, qualità, prezzi e informazione storica

La fase di fidelizzazione produce una serie di correzioni incrementali. La cronologia mostra anche divergenze tra la versione in laboratorio, il footer pubblicato e le patch installate, perciò diventa essenziale verificare la provenienza di ogni baseline prima di proseguire. Una versione candidata non viene promossa soltanto per la disponibilità di un archivio.

- Funzioni Account documentate: login/registrazione e profilo, preferenze, cronologia facoltativa, prodotti preferiti, collezioni e brand seguiti, alert e notifiche. Si uniformano le sette lingue, l'iconografia, i controlli e la resa responsive.
- **Confermato dall'owner:** il problema di lingua viene superato durante le rifiniture della .45.14; la presenza di informazioni prodotto scadute rimane invece non funzionante. Le successive candidate devono mantenere entrambe le distinzioni.
- Si consolidano le anteprime di collezioni e Brand nel pannello Preferiti; dopo più correzioni, l'owner conferma il funzionamento delle immagini dei brand nella famiglia .45.20 e chiede di non riaprire quella funzione.
- .45.21: installazione esplicitamente confermata dall'owner, ma persiste il problema degli snapshot scaduti. Si richiede una griglia Alert più leggibile, azioni compatte, spiegazione dell'uso della verifica soglie e pulizia dei titoli anche nell'Account Center.
- .45.22: candidata con ulteriori rifiniture e tentativi di conservazione Last Known Product Information (LKI). Sono riportati test PHP/Chromium sintetici; l'effettiva persistenza e l'ordinaria scadenza dei dati restano da accertare. L'owner precisa che il problema non è ancora risolto.
- .45.23: candidata con gestione amministrativa più chiara delle durate di snapshot e cache, conversione delle unità, riepilogo informativo, separazione fra disponibilità del catalogo, cache e freschezza dei prezzi negli alert. La proposta storica di allungare la durata degli snapshot non equivale alla politica odierna; non costituisce un'autorizzazione di conservazione indiscriminata dei contenuti. La perdita dei metadati dei prodotti già scaduti rimane aperta nel checkpoint.

Il kit conclusivo .45.23 preserva l'inventario dei sorgenti, patch/rollback, evidenze QA e attività aperte. La versione viene inizialmente consegnata come candidata; il successivo ciclo registra la conferma di installazione.

## 7. Continuità verso v3.7.46 e lettura corretta del presente

Il ciclo seguente conclude quattro tranche di consolidamento architetturale (.24–.27), poi affronta strutturalmente LKI e verifica su richiesta (.28). La **v3.7.46** consolida i risultati accettati, comprese le rifiniture Account/Preferiti/Alert e la compatibilità Next.js. L'informazione prodotto temporanea e le scelte persistenti dell'utente sono tenute concettualmente distinte; un dato storico non vale automaticamente come prezzo corrente per una notifica. Per limiti operativi, criteri di conservazione e aggiornamento valgono le decisioni consolidate più recenti, non le proposte del checkpoint .23.

La consegna e l'accettazione della baseline sono distinte dai test di installazione indipendenti. Non si presume qui che tutte le notifiche su ogni client, tutta la sincronizzazione multi-dispositivo o tutte le prove commerciali residue siano già coperte.

**Stato corrente autorevole:** macrofasi 1–4 e 5.1 concluse, 5.2 chiusa nel perimetro ridotto, 5.3 consolidata con le condizioni e le esclusioni storiche, 5.4 consolidata con eventuali gate end-to-end residui, 5.5 in corso. Il restyling globale (6) e il collaudo conclusivo (7) restano nel programma. Non si introducono nuove attività, spese o riattivazioni con questa cronologia.

## 8. Metodo ed evidenze

Le lezioni documentate dalle release sono la necessità di una baseline dimostrabile, patch con manifest e rollback, distinzione tra test sintetici/CI e collaudo reale, controllo degli asset/renderer, protezione delle identità utente e dei dati commerciali, compatibilità URL e regressioni. I kit privati di continuità non sono pacchetti da installare e non appartengono alla pubblicazione indiscriminata dei sorgenti. Le evidenze pubbliche riportano risultati sanitizzati, senza trascrizioni, configurazioni operative o materiale commerciale reale.
