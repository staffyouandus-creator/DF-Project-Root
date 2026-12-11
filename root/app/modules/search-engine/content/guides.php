<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
/** Editorial material written for DealFinder. Dates reflect this release, not fictional historical posts. */
return [
 'che-cosa-e-asin'=>[
  'title'=>'ASIN Amazon: identificare il prodotto prima di confrontare i prezzi',
  'summary'=>'Dove trovare il codice, come leggerlo e quando non basta per riconoscere una variante.',
  'category'=>'Identità prodotto','minutes'=>5,'sections'=>[
   ['Cos’è un ASIN e dove trovarlo',"L’ASIN è un identificativo di catalogo Amazon composto normalmente da dieci caratteri alfanumerici. Nella pagina di un articolo compare spesso nella sezione Informazioni sul prodotto e, nei link diretti, dopo /dp/. È utile perché elimina molti equivoci dovuti a titoli abbreviati, traduzioni automatiche e parole generiche come “Pro” o “Plus”. Per una ricerca mirata puoi incollare il codice nel comparatore anziché descrivere il prodotto a parole. Non include però informazioni sufficienti per dedurre il prezzo, la disponibilità o la compatibilità con il tuo indirizzo."],
   ['Perché l’ASIN può cambiare da un Paese all’altro',"Lo stesso articolo commerciale può avere schede e ASIN diversi su Amazon.it, Amazon.de e Amazon.fr. Al contrario, non bisogna presumere che un ASIN identico in due cataloghi garantisca sempre l’identica offerta: venditore, condizione e confezione potrebbero differire. DealFinder riconosce l’ASIN richiesto e accetta corrispondenze tra cataloghi soltanto se dispone di elementi più solidi, come identificativi globali o codici di parte. Quando tali elementi mancano, la riga deve restare da verificare."],
   ['Controllo pratico prima di aprire un’offerta',"Apri la pagina ufficiale e verifica il nome preciso, il produttore, il modello, la capacità, il colore, la versione regionale e il contenuto della scatola. Non usare la sola immagine pubblicitaria come prova. Se cerchi un SSD, ad esempio, 1 TB e 2 TB possono condividere fotografie e recensioni; per un telefono possono cambiare memoria, connettività o accessori. Solo dopo aver verificato la variante ha senso confrontare i costi finali. Il link del comparatore è un punto di partenza: la scelta avviene sempre sulla pagina del marketplace."],
  ]],
 'varianti-identiche'=>[
  'title'=>'Stesso modello o solo nome simile? Come verificare le varianti',
  'summary'=>'Capacità, colore, codice del produttore, bundle e differenze regionali.',
  'category'=>'Identità prodotto','minutes'=>5,'sections'=>[
   ['Il titolo commerciale non è una prova',"Due offerte chiamate con lo stesso nome possono nascondere prodotti diversi. I produttori vendono capacità differenti, revisioni tecniche, confezioni per mercati specifici o bundle con accessori aggiuntivi. Una descrizione tradotta può non riportare tutte le differenze. Per questo un confronto attendibile parte dal codice modello e, quando disponibile, da EAN, GTIN o numero di parte del produttore. Questi dati vanno letti nelle schede originali e non indovinati dalla somiglianza dei titoli."],
   ['Confronta le caratteristiche che contano',"Per elettronica e informatica controlla memoria, standard di rete, presa e tensione, layout della tastiera e codice SKU. Per prodotti domestici verifica dimensioni, quantità inclusa, versione e tipo di alimentazione. Per fotocamere e accessori, l’obiettivo incluso può cambiare drasticamente il valore di un bundle. Confrontare un kit con un corpo macchina è fuorviante anche se il nome principale coincide. Prendi nota dei dettagli essenziali prima di ordinare."],
   ['Quando lasciare un prezzo fuori dal confronto',"Se un mercato non restituisce un’identità verificabile, il comportamento corretto è non presentare un prezzo come alternativa equivalente. DealFinder può proporre una ricerca manuale su quel mercato, ma non confermare da solo che il risultato trovato sia identico. Una riga vuota non è un difetto da colmare a qualunque costo: protegge dal confronto tra varianti diverse. Quando hai dubbi, apri entrambe le schede Amazon e confronta direttamente il codice di parte e la configurazione selezionata."],
  ]],
 'prezzo-spedizione-totale'=>[
  'title'=>'Prezzo, spedizione e totale: il confronto che evita sorprese',
  'summary'=>'Perché il prezzo del prodotto non coincide sempre con quello consegnato in Italia.',
  'category'=>'Costi','minutes'=>5,'sections'=>[
   ['Tre numeri, tre significati',"Il prezzo dell’articolo indica il costo mostrato per il prodotto, prima di eventuali oneri aggiuntivi. La spedizione riguarda il trasporto verso un indirizzo specifico; può dipendere dal venditore, dall’importo dell’ordine o da opzioni di consegna. Il totale consegnato comprende soltanto ciò che è effettivamente accertato: prezzo, spedizione, sconti applicabili ed eventuali imposte d’importazione. Se un elemento manca, non è corretto mostrare un totale certo o dichiarare un risparmio garantito."],
   ['Un esempio per evitare confronti sbagliati',"Immagina un articolo proposto a 85 € in un marketplace e a 92 € in un altro. Il primo potrebbe richiedere 12 € di spedizione, mentre il secondo potrebbe offrire il trasporto incluso: il risultato si ribalta. Non presumere che la consegna sia gratuita soltanto perché la scheda prodotto è accessibile dall’Italia. La verifica richiede la destinazione e talvolta il carrello, anche per un venditore che opera all’interno dell’Unione europea."],
   ['Come leggere la tabella di DealFinder',"Quando una spesa non è verificata, DealFinder lascia il campo relativo senza valore certo e può confrontare soltanto il prezzo del prodotto. In quel caso il prezzo nominalmente più basso non è necessariamente la scelta più conveniente. Prima dell’acquisto controlla il marketplace, il venditore effettivo, l’indirizzo di destinazione, la modalità di spedizione e il riepilogo finale di Amazon. La cifra mostrata lì al momento dell’ordine è quella rilevante per la decisione."],
  ]],
 'cambi-bce'=>[
  'title'=>'Sterlina, zloty, corona e dollaro: come leggere il cambio BCE',
  'summary'=>'Conversioni indicative in euro e differenze con il cambio della carta.',
  'category'=>'Costi','minutes'=>5,'sections'=>[
   ['Il prezzo originario resta nella valuta locale',"Amazon.co.uk può mostrare sterline, Amazon.pl zloty e Amazon.com dollari statunitensi. Per rendere le offerte più leggibili, DealFinder può convertire gli importi in euro utilizzando i tassi di riferimento della Banca centrale europea. Il risultato è utile per mettere sulla stessa scala numeri espressi in valute diverse, ma non è un preventivo bancario e non trasforma automaticamente una vendita estera in un pagamento in euro."],
   ['Perché il totale pagato può differire',"La carta, la banca, il circuito di pagamento o il marketplace possono applicare un tasso diverso e commissioni aggiuntive. Il momento in cui avviene la conversione può non coincidere con la data del tasso BCE usato come riferimento. Per importi elevati anche una variazione percentuale contenuta modifica il prezzo effettivo. Inoltre un totale in euro ricavato dal solo prodotto non comprende necessariamente consegna, imposte o eventuali resi internazionali."],
   ['Come prendere una decisione prudente',"Usa il valore convertito per individuare offerte che meritano una verifica, non per promettere un risparmio esatto. Controlla la valuta scelta durante il pagamento e l’eventuale commissione della carta. Se confronti Regno Unito, Polonia e Italia, separa il confronto valutario dai costi di spedizione e dalle condizioni del venditore. Se il tasso di riferimento non è disponibile, è preferibile non mostrare una conversione piuttosto che utilizzare un valore arbitrario."],
  ]],
 'acquisti-extra-ue'=>[
  'title'=>'Acquisti Amazon extra-UE: quali costi verificare prima di ordinare',
  'summary'=>'IVA, oneri doganali e consegna dall’estero senza stime ingannevoli.',
  'category'=>'Costi','minutes'=>6,'sections'=>[
   ['Conta la provenienza effettiva della spedizione',"Il dominio Amazon non racconta da solo l’intero percorso dell’ordine. Un prodotto su Amazon.co.uk o Amazon.com può essere venduto e spedito da soggetti diversi, mentre la merce può trovarsi in depositi differenti. Perciò non basta leggere “UK” o “USA” per calcolare le imposte. La destinazione italiana, il luogo di partenza reale, il valore dichiarato e le condizioni di vendita incidono sui costi. Anche all’interno dell’UE alcuni ordini possono avere condizioni particolari."],
   ['IVA, dazi e commissioni non sono sinonimi',"L’IVA all’importazione, gli eventuali dazi doganali e le spese di gestione del trasportatore sono voci distinte. In certi casi Amazon mostra un deposito per le spese d’importazione; in altri casi i costi sono determinati successivamente secondo il vettore e il regime applicabile. Le regole possono evolvere, quindi una guida informativa non dovrebbe inventare un importo universale o promettere che l’acquisto sotto una certa soglia sia sempre esente da ogni onere."],
   ['La verifica finale, in tre passaggi',"Apri la scheda sul marketplace scelto, imposta la destinazione italiana e controlla il venditore e il riepilogo di pagamento. Cerca indicazioni esplicite sulle spese d’importazione e sul soggetto incaricato della consegna. Se il totale non è calcolato o le condizioni restano poco chiare, non trattare l’offerta come sicuramente più conveniente. DealFinder evita intenzionalmente di stimare da solo oneri doganali non verificati."],
  ]],
 'nuovo-usato-renewed'=>[
  'title'=>'Nuovo, usato e ricondizionato: confrontare soltanto condizioni omogenee',
  'summary'=>'Come leggere la condizione dell’articolo e le differenze di garanzia.',
  'category'=>'Prodotto','minutes'=>5,'sections'=>[
   ['Perché la condizione modifica il significato del prezzo',"Un dispositivo nuovo e uno usato possono avere lo stesso modello e ASIN ma valori diversi per ragioni legittime. Nei marketplace Amazon sono presenti offerte nuove, usate, aperte o ricondizionate, con descrizioni specifiche delle condizioni. Un confronto tra prezzi che ignora queste differenze rischia di premiare l’offerta sbagliata. La presenza di un badge o di un’etichetta commerciale non sostituisce l’ispezione dei dettagli del venditore."],
   ['Che cosa controllare in ogni scheda',"Verifica condizione, eventuali segni d’uso, accessori inclusi, imballaggio, politica di restituzione, durata e soggetto della garanzia. “Ricondizionato” non garantisce automaticamente le stesse caratteristiche di un articolo nuovo, così come “usato come nuovo” non equivale a una condizione nuova. Controlla anche se il venditore è Amazon oppure un soggetto terzo e dove dovrà eventualmente essere restituito il prodotto."],
   ['Il criterio corretto nel comparatore',"Le offerte presentate da DealFinder come prezzi confrontabili sono pensate per articoli nuovi quando la fonte può verificarlo. Se la condizione non è certa, un importo non dovrebbe diventare automaticamente un prezzo di riferimento. Per cercare specificamente usato o ricondizionato puoi utilizzare i filtri del marketplace, verificando ogni scheda. La scelta migliore dipende anche dal rischio di reso e dall’effettivo stato dell’articolo, non soltanto dal prezzo. Per gli articoli aperti controlla esplicitamente se sono presenti tutte le parti essenziali e se il produttore conserva le condizioni di assistenza annunciate."],
  ]],
 'coupon-sconti'=>[
  'title'=>'Coupon, sconti e prezzo di riferimento: tre cose diverse',
  'summary'=>'Come evitare di sommare due volte promozioni o sconti non applicabili.',
  'category'=>'Costi','minutes'=>5,'sections'=>[
   ['Uno sconto visualizzato non è sempre un coupon',"La percentuale di risparmio può rappresentare una differenza rispetto a un prezzo di riferimento indicato dal marketplace. Un coupon, invece, richiede spesso condizioni specifiche di applicazione e talvolta l’attivazione sulla pagina prodotto. Altri sconti dipendono dalla quantità acquistata, dall’abbonamento, dalla categoria o da una promozione limitata nel tempo. Trattare queste informazioni come equivalenti porta facilmente a errori nel prezzo finale."],
   ['Controlli prima di considerare una promozione',"Leggi la data di validità e i requisiti del coupon, verifica che si applichi proprio alla variante e al venditore selezionati e controlla che non sia già stato incluso nel prezzo esposto. Se l’offerta termina mentre stai confrontando i mercati, non è corretto continuare a proporre un risparmio invariato. È opportuno distinguere gli sconti automatici dalle promozioni che richiedono un’azione esplicita nel carrello."],
   ['Come evitare il doppio conteggio',"DealFinder considera un coupon nel totale soltanto quando la fonte fornisce l’importo e ne permette la verifica; non lo deduce da una percentuale di sconto generica. Analogamente non somma automaticamente un “risparmio Amazon” a una riduzione già inclusa nel prezzo. Al momento dell’acquisto verifica il riepilogo del carrello: è lì che capisci se il beneficio è davvero applicato. Se i dati sono incompleti, il totale rimane non verificato. Una verifica ripetuta poche ore dopo è preferibile a un'affermazione di risparmio non sostenuta da una promozione effettivamente applicabile."],
  ]],
 'disponibilita-venditori'=>[
  'title'=>'Disponibilità, venditore e indirizzo: leggere correttamente un’offerta',
  'summary'=>'Perché un prodotto trovato su Amazon non è automaticamente acquistabile in Italia.',
  'category'=>'Acquisto','minutes'=>5,'sections'=>[
   ['La pagina del catalogo non coincide sempre con un’offerta',"Un ASIN può essere presente nel catalogo di un Paese senza un venditore che abbia disponibilità immediata. Le indicazioni di consegna dipendono dalla quantità disponibile, dalla località dell’acquirente e dall’offerta selezionata. Talvolta il pulsante di acquisto non appare finché non viene inserito un indirizzo, oppure la pagina propone condizioni e venditori diversi. L’esistenza di un link diretto al prodotto non è quindi una promessa di acquistabilità."],
   ['Che cosa verificare sul marketplace',"Controlla lo stato di magazzino, il nome del venditore, chi spedisce l’articolo, l’indirizzo di consegna e la data stimata. Le promesse di spedizione rapida o gratuita spesso dipendono da condizioni particolari, inclusa l’idoneità Prime. La disponibilità può cambiare nel corso della giornata: una rilevazione automatica di qualche ora prima potrebbe non descrivere la situazione attuale. In caso di dubbio fa fede il riepilogo finale dell’ordine."],
   ['Perché DealFinder lascia alcune righe vuote',"Le autorizzazioni API e la presenza nel catalogo non sono la stessa cosa. Alcuni marketplace sono presenti nella tabella per facilitare la ricerca manuale, ma non forniscono automaticamente prezzi verificati a DealFinder. In questo caso il sito non crea un importo presumendo che la disponibilità sia simile a quella italiana. È una scelta intenzionale: una riga senza prezzo è più utile di un risultato ingannevole che potrebbe influenzare l’acquisto."],
  ]],
 'resi-garanzia'=>[
  'title'=>'Resi e garanzia negli acquisti Amazon tra Paesi diversi',
  'summary'=>'Verifiche utili su restituzioni, assistenza e compatibilità del prodotto.',
  'category'=>'Acquisto','minutes'=>5,'sections'=>[
   ['Prima di acquistare oltreconfine',"La pagina di un prodotto può indicare un prezzo allettante, ma la convenienza dipende anche dalla gestione di un eventuale problema. Individua chiaramente il venditore contrattuale, il Paese di restituzione, i tempi e le modalità di rimborso. Le condizioni di Amazon e quelle del venditore possono variare a seconda del marketplace, della tipologia di prodotto e del luogo di spedizione. Non è prudente presumere che ogni acquisto estero segua le stesse procedure dell’ordine su Amazon.it."],
   ['Garanzia legale e garanzia commerciale',"I diritti previsti dalla normativa applicabile, l’assistenza del produttore e un’eventuale garanzia commerciale aggiuntiva sono concetti differenti. Il venditore e la sede dell’acquisto possono incidere sulla procedura di assistenza. Alcuni prodotti possono essere tecnicamente compatibili ma avere manuali, caricabatterie o componenti diversi. Prima di ordinare un dispositivo costoso, controlla documentazione, alimentazione, rete e modalità di assistenza disponibili per l’Italia."],
   ['Valuta il rischio nel costo reale',"Un risparmio modesto potrebbe non compensare tempi di consegna più lunghi, resi a pagamento o difficoltà nel supporto post-vendita. Confronta questi aspetti separatamente dal prezzo del prodotto. DealFinder aiuta a individuare le offerte e a comprenderne i limiti, ma non può promettere la durata della garanzia o le condizioni di reso di un venditore specifico. La verifica più affidabile resta quella dei termini consultabili sulla pagina Amazon al momento dell’acquisto."],
  ]],
 'checklist-acquisto'=>[
  'title'=>'Checklist per confrontare Amazon europei senza errori',
  'summary'=>'Dieci controlli pratici da eseguire prima di scegliere il prezzo più basso.',
  'category'=>'Metodo','minutes'=>6,
  'checklist'=>[
   'Verifica ASIN e nome esatto del prodotto.',
   'Confronta il codice del produttore o l’identificativo globale, quando disponibili.',
   'Controlla colore, memoria, taglia, versione e accessori inclusi.',
   'Accerta che la condizione sia quella desiderata: nuovo, usato o ricondizionato.',
   'Identifica il venditore e il soggetto che spedisce l’articolo.',
   'Imposta l’indirizzo italiano e controlla che la consegna sia possibile.',
   'Aggiungi le spese di spedizione effettive, senza presumere che siano gratuite.',
   'Conferma coupon e sconti applicati davvero alla variante scelta.',
   'Verifica cambio valutario, IVA ed eventuali oneri d’importazione.',
   'Rileggi prezzo finale, disponibilità, resi e condizioni sul sito Amazon prima di acquistare.',
  ],'sections'=>[
   ['Prima fase: identificare la variante',"Parti dal prodotto preciso, non da una categoria generica. Controlla nome del modello, ASIN, eventuale EAN/GTIN, codice del produttore, memoria, colore e accessori. Se la pagina cambia variante quando apri un colore o una capacità differente, ripeti la verifica. Non assegnare automaticamente a un prodotto il prezzo di un altro perché le schede hanno fotografie simili. Se non trovi una corrispondenza sicura, limita il confronto alle offerte confermate."],
   ['Seconda fase: calcolare ciò che è noto',"Annota il prezzo dell’articolo nella valuta originale, poi valuta un’eventuale conversione in euro. Verifica spedizione verso l’Italia, coupon applicabili, disponibilità e condizioni del venditore. Per spedizioni extra-UE considera anche le voci d’importazione effettivamente indicate. Se non puoi conoscere un costo, segnalalo come sconosciuto anziché supporre che sia zero. Solo un totale completo consente di affermare che una destinazione è economicamente più conveniente di un’altra."],
   ['Terza fase: decidere sul sito del venditore',"Apri l’offerta ufficiale Amazon e verifica che il venditore, la variante e le condizioni siano ancora quelli confrontati. Rileggi data stimata, tasse, spese di spedizione, metodo di pagamento e disponibilità. Controlla resi e assistenza soprattutto per elettronica e prodotti costosi. Non affidarti a schermate o screenshot datati: prezzi e stock possono cambiare rapidamente. Questa procedura richiede pochi minuti, ma aiuta a evitare acquisti sbagliati basati sul solo numero più basso."],
  ]],
];
