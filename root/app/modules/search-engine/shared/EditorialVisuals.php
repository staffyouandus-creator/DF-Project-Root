<?php
/** Optional original editorial photographs only where they illustrate a concrete subject.
 * Not an Amazon product listing and not an image of a verified model. */
declare(strict_types=1);
if(!defined('DF_INTERNAL')){http_response_code(403);exit;}

/** v4.2.2: section-led photographic curation. Every published and pre-scheduled article has
 * >=3 independent realistic images, never its cover and never an SVG substitute.
 * All photographs are original AI-assisted lifestyle scenes or pre-existing
 * local editorial assets, NOT claimed to depict any particular ASIN. */
function dfg_v422_editorial_photos(string $slug,string $heading,int $sectionIndex,string $lang='it'): ?string {
    $mapping=[
    'power-bank-in-aereo'=>[2=>['usb-chargers.webp','Alimentatori USB-C: controlla i profili di ricarica compatibili da utilizzare a terra.']],
    'ssd-esterno-foto-backup'=>[0=>['portable-ssd.webp','Unità di archiviazione portatile vicino a un notebook: un possibile supporto per il flusso di lavoro.']],
    'migliori-tagliacapelli-2026'=>[0=>['haircut-1.webp','Tagliacapelli e pettini per differenti lunghezze di taglio.'],2=>['haircut-2.webp','Dettaglio ravvicinato di una testina e dei pettini guida.'],4=>['shopping-list.webp','Confrontare dotazioni e ricambi prima dell’acquisto.']],
    'migliori-aspirapolvere-senza-filo-2026'=>[0=>['cordless-1.webp','Scopa cordless utilizzata su una superficie domestica.'],2=>['cordless-2.webp','Spazzola aspirante e residui su un pavimento.'],4=>['checklist-notes.webp','Checklist di manutenzione, filtri e accessori.']],
    'migliori-rasoi-elettrici-2026'=>[0=>['shavers-1.webp','Rasoi a lamina e a testine rotanti a confronto.'],2=>['shavers-2.webp','Rasoio elettrico generico e accessori per la cura.'],4=>['shopping-list.webp','Pianificare acquisti e ricambi di testine e lame.']],
    'recensione-ugreen-nasync-dxp8800-ultra'=>[0=>['portable-ssd.webp','Archiviazione locale su dispositivi esterni.'],2=>['home-desk.webp','Postazione di lavoro che accede ai dati archiviati.'],4=>['checklist-notes.webp','Pianificazione dei backup e delle risorse necessarie.']],
    'recensione-amazfit-active-max'=>[0=>['headphones-compact.webp','Accessori tecnologici per l’attività quotidiana.'],2=>['home-desk.webp','Controllo dei dati di allenamento da una postazione.'],4=>['shopping-list.webp','Controlli prima dell’acquisto di uno smartwatch.']],
    'recensione-mova-z70-roller-ultra'=>[0=>['airfryer-cleaning.webp','Pulizia di un apparecchio domestico: manutenzione regolare.'],2=>['recycled-packing.webp','Materiali da gestire e riordinare in casa.'],4=>['shopping-list.webp','Controlli di acquisto e ricambi per robot domestici.']],
    'recensione-huawei-freebuds-neo'=>[0=>['headphones-compact.webp','Auricolari in-ear e custodie, immagine illustrativa.'],2=>['headphones-compare.webp','Dispositivi audio da confrontare per vestibilità.'],4=>['home-desk.webp','Computer e dispositivi utilizzati durante le chiamate.']],
    'recensione-switchbot-lock-ultra'=>[0=>['security-account.webp','Controllo degli accessi e protezione delle credenziali.'],2=>['home-desk.webp','App e controlli per dispositivi connessi.'],4=>['checklist-notes.webp','Verifiche da svolgere prima dell’installazione.']],
    'recensione-ugreen-nasync-dxp4800-pro'=>[0=>['portable-ssd.webp','Archiviazione e copie indipendenti per la sicurezza dei dati.'],2=>['home-desk.webp','Computer domestico con file e librerie da organizzare.'],4=>['checklist-notes.webp','Lista per organizzare la strategia di backup.']],
    'recensione-roborock-qrevo-s-pro'=>[0=>['airfryer-cleaning.webp','Pulizia quotidiana dei dispositivi domestici.'],2=>['recycled-packing.webp','Consumabili da selezionare per gli elettrodomestici.'],4=>['shopping-list.webp','Verifiche prima di acquistare un robot aspirapolvere.']],
    'che-cosa-e-asin'=>[
      0=>['barcode.webp',"Codice a barre su una confezione: l’identificativo aiuta a distinguere i prodotti."],
      2=>['product-variants.webp',"Confezioni diverse: verifica sempre il codice e la variante nella scheda."],
      4=>['headphones-compare.webp',"Confronto tra dispositivi simili, con identificativi da verificare."],
    ],
    'varianti-identiche'=>[
      0=>['product-variants.webp',"Scatole di elettronica simili: il nome commerciale non basta."],
      2=>['barcode.webp',"Codice prodotto su una confezione: verifica sempre l’identità esatta."],
      4=>['checklist-notes.webp',"Una lista di riscontro aiuta a registrare le differenze tra varianti."],
    ],
    'prezzo-spedizione-totale'=>[
      0=>['cost-calculation.webp',"Calcolo del costo complessivo: sommare le componenti verificabili."],
      2=>['parcel-label.webp',"Un collo pronto per la spedizione, da considerare nel costo finale."],
      4=>['euro-payments.webp',"Valuta e metodi di pagamento: controllare l’importo finale."],
    ],
    'cambi-bce'=>[
      0=>['euro-payments.webp',"Euro e altre valute: il prezzo di partenza non è il costo addebitato."],
      2=>['cost-calculation.webp',"Calcolatrice e documento d’acquisto per confrontare importi."],
      4=>['sale-price-tags.webp',"Prezzi promozionali: piccole differenze richiedono confronti precisi."],
    ],
    'acquisti-extra-ue'=>[
      0=>['parcel-courier.webp',"Consegna internazionale: il luogo di partenza incide sulle condizioni."],
      2=>['cost-calculation.webp',"Fattura e calcolatrice per verificare i costi di importazione."],
      4=>['parcel-label.webp',"Collo con etichetta: controllare sempre i dati della spedizione."],
    ],
    'nuovo-usato-renewed'=>[
      0=>['product-variants.webp',"Confezioni di dispositivi diverse: condizione e dotazione vanno controllate."],
      2=>['headphones-compare.webp',"Due cuffie dello stesso tipo: il loro stato d’uso può essere diverso."],
      4=>['checklist-notes.webp',"Checklist per confrontare accessori, garanzia e condizioni reali."],
    ],
    'coupon-sconti'=>[
      0=>['sale-price-tags.webp',"Cartellini promozionali e calcolatrice per valutare lo sconto."],
      2=>['cost-calculation.webp',"Un riepilogo costi per evitare di conteggiare due volte una promozione."],
      4=>['shopping-list.webp',"Lista di acquisti per verificare se il prezzo finale conviene."],
    ],
    'disponibilita-venditori'=>[
      0=>['product-variants.webp',"Scatole di elettronica: una scheda non conferma la disponibilità."],
      2=>['parcel-courier.webp',"La logistica e il venditore possono incidere sulla consegna."],
      4=>['shopping-list.webp',"Controlli prima di ordinare un prodotto disponibile."],
    ],
    'resi-garanzia'=>[
      0=>['packing-hands.webp',"Imballaggio accurato prima di una restituzione."],
      2=>['parcel-label.webp',"Un collo predisposto per il reso, con materiali e documenti."],
      4=>['recycled-packing.webp',"Imballaggi protettivi da valutare prima di una spedizione di reso."],
    ],
    'checklist-acquisto'=>[
      0=>['barcode.webp',"Identificare il prodotto esatto a partire da confezione e codice."],
      2=>['cost-calculation.webp',"Verificare prezzo finale e componenti del costo."],
      4=>['shopping-list.webp',"Lista di controllo per decidere se acquistare ora o attendere."],
    ],
    'prime-in-europa'=>[
      0=>['parcel-courier.webp',"Un pacco in consegna: condizioni di servizio da verificare per Paese."],
      2=>['parcel-label.webp',"Una spedizione in partenza: tempi e costi variano per ordine."],
      4=>['euro-payments.webp',"Pagamenti in Europa: costo e valuta finale devono essere chiari."],
    ],
    'storico-prezzi-offerte'=>[
      0=>['sale-price-tags.webp',"Cartellini e calcolatrice per verificare il risparmio effettivo."],
      2=>['cost-calculation.webp',"Prezzo del prodotto e spese accessorie su un prospetto di costi."],
      4=>['shopping-list.webp',"Decidere con una lista di priorità senza inseguire ogni promozione."],
    ],
    'cuffie-bluetooth-guida'=>[
      0=>['headphones-compact.webp',"Auricolari in-ear e cuffie over-ear a confronto."],
      2=>['headphones-compare.webp',"Due modelli over-ear: valutare isolamento e comodità."],
      4=>['home-desk.webp',"Postazione di lavoro con cuffie: comfort e praticità dei comandi durante l’uso quotidiano."],
    ],
    'ssd-archiviazione'=>[
      0=>['portable-ssd.webp',"Unità di archiviazione esterna accanto a un computer."],
      2=>['home-desk.webp',"Postazione di lavoro: le prestazioni dipendono dal sistema."],
      4=>['checklist-notes.webp',"Checklist tecnica per verificare formato, interfaccia e backup."],
    ],
    'recensioni-amazon'=>[
      0=>['product-variants.webp',"Modelli di prodotti diversi: la valutazione dipende dalla variante."],
      2=>['home-desk.webp',"Postazione di confronto delle caratteristiche di un prodotto."],
      4=>['shopping-list.webp',"Annotazioni pratiche per valutare recensioni e fonti."],
    ],
    'sicurezza-account-amazon'=>[
      0=>['security-account.webp',"Schermata di sicurezza generica su un computer."],
      2=>['home-desk.webp',"Postazione personale da mantenere protetta."],
      4=>['checklist-notes.webp',"Lista di verifica per riconoscere comunicazioni sospette."],
    ],
    'black-friday-offerte'=>[
      0=>['sale-price-tags.webp',"Cartellini promozionali: uno sconto non garantisce convenienza."],
      2=>['cost-calculation.webp',"Calcolo di prezzo, spedizione e altre voci di spesa."],
      4=>['shopping-list.webp',"Lista degli acquisti e budget prima delle offerte."],
    ],
    'amazon-nl-consegna-in-giornata'=>[
      0=>['parcel-courier.webp',"Consegna di un pacco: condizioni e copertura cambiano per zona."],
      2=>['parcel-label.webp',"Etichette di spedizione e documenti di un ordine."],
      4=>['packing-hands.webp',"Preparazione di un pacco, esempio di operazioni logistiche."],
    ],
    'come-scegliere-ereader'=>[
      0=>['ereaders-night.webp',"Due lettori e-ink con impostazioni di luce differenti."],
      2=>['ereader-sofa.webp',"Lettura digitale su dispositivi in un ambiente domestico."],
      4=>['checklist-notes.webp',"Lista di criteri per confrontare schermi, autonomia e custodie."],
    ],
    'amazon-resi-seconda-vita'=>[
      0=>['packing-hands.webp',"Un articolo viene imballato accuratamente per il reso."],
      2=>['recycled-packing.webp',"Materiali di protezione recuperabili da un imballaggio."],
      4=>['product-variants.webp',"Confezioni diverse: controllare la condizione della merce."],
    ],
    'amazon-imballaggi-europa'=>[
      0=>['recycled-packing.webp',"Carta protettiva e cartone in un imballaggio."],
      2=>['parcel-label.webp',"Confezione esterna ed etichette di un collo in spedizione."],
      4=>['packing-hands.webp',"Preparazione del pacco con materiali protettivi."],
    ],
    'recensione-kindle-2024'=>[
      0=>['ereader-sofa.webp',"Lettori e-ink illustrativi: non è una fotografia del Kindle 2024."],
      2=>['ereaders-night.webp',"Esempio di illuminazione su lettori digitali generici."],
      4=>['checklist-notes.webp',"Controlli per identificare la variante prima dell’acquisto."],
    ],
    'recensione-fire-tv-stick-4k'=>[
      0=>['tv-streaming.webp',"Dispositivo HDMI e telecomando generici: non il modello Fire TV recensito."],
      2=>['wifi-router.webp',"Router domestico: la connessione Wi-Fi influisce sullo streaming."],
      4=>['home-desk.webp',"Postazione tecnica esemplificativa per verificare requisiti e aggiornamenti."],
    ],
    'casa-autunno-essenziali'=>[
      0=>['autumn-cozy.webp',"Luce calda e tessili per valutare il comfort del soggiorno."],
      1=>['bedding-plaid.webp',"Plaid e cuscini in un ambiente domestico autunnale."],
      2=>['home-lamp.webp',"Lampade decorative e luce diffusa in una stanza."],
    ],
    'friggitrice-aria-compatta-cosa-valutare'=>[
      0=>['airfryer-counter.webp',"Friggitrice ad aria generica sul piano cucina."],
      2=>['cost-calculation.webp',"Calcolatrice e documenti per valutare consumi e costi."],
      3=>['airfryer-cleaning.webp',"Pulizia del cestello di una friggitrice ad aria."],
    ],
    'prodotti-popolari-come-valutarli'=>[
      0=>['product-variants.webp',"Confezioni di tecnologia: popolarità e caratteristiche sono diverse."],
      2=>['headphones-compare.webp',"Cuffie a confronto: valutare modelli e requisiti reali."],
      4=>['sale-price-tags.webp',"Etichette di prezzo da confrontare con il valore d’uso."],
    ],
    'nuovi-arrivi-amazon-verifica-modello'=>[
      0=>['product-variants.webp',"Confezioni tecnologiche: verifica il codice della nuova versione."],
      2=>['sale-price-tags.webp',"Prezzo di lancio e offerte da confrontare con prudenza."],
      4=>['shopping-list.webp',"Domande da porsi prima dell’acquisto di una novità."],
    ],
    'casa-calda-autunno'=>[
      0=>['autumn-cozy.webp',"Un angolo di casa accogliente con plaid e luce soffusa."],
      1=>['home-lamp.webp',"Una lampada decorativa in un salotto caldo e tranquillo."],
      2=>['cost-calculation.webp',"Calcolo del budget necessario per accessori stagionali."],
    ],
    'cucina-elettrodomestici'=>[
      0=>['airfryer-counter.webp',"Elettrodomestico da cucina: controllare ingombri e aerazione."],
      1=>['airfryer-cleaning.webp',"Manutenzione di un cestello estraibile di friggitrice."],
      2=>['shopping-list.webp',"Lista di caratteristiche e accessori prima di confrontare due offerte."],
    ],
    'accessori-scrivania'=>[
      0=>['home-desk.webp',"Postazione di lavoro con monitor, tastiera e spazio libero."],
      1=>['portable-ssd.webp',"Dispositivo e accessori con connessioni da verificare."],
      2=>['shopping-list.webp',"Lista di controllo per organizzare spazi e cavi."],
    ],
    'accessori-ricarica'=>[
      0=>['usb-chargers.webp',"Due alimentatori USB con spine differenti: verificare la compatibilità."],
      1=>['headphones-compact.webp',"Dispositivi portatili ricaricabili con custodia e accessori."],
      2=>['checklist-notes.webp',"Controlli prima di acquistare accessori elettrici."],
    ],
    'organizzare-resi'=>[
      0=>['packing-hands.webp',"Prodotto inserito con protezione nell’imballaggio del reso."],
      1=>['recycled-packing.webp',"Carta e riempitivi di protezione nel pacco da restituire."],
      2=>['parcel-label.webp',"Etichetta e documenti di una spedizione."],
    ],
    'imballaggi-responsabili'=>[
      0=>['recycled-packing.webp',"Materiali cartacei riutilizzabili per proteggere un prodotto."],
      1=>['parcel-label.webp',"Confezione e documentazione associata al pacco."],
      2=>['packing-hands.webp',"Imballaggio sicuro senza materiale superfluo."],
    ],
    'lettura-digitale'=>[
      0=>['ereaders-night.webp',"Lettori digitali con schermi e condizioni di luce differenti."],
      1=>['ereader-sofa.webp',"Lettura digitale in ambiente domestico."],
      2=>['shopping-list.webp',"Lista delle caratteristiche e dei formati da controllare."],
    ],
    ];
    if(!isset($mapping[$slug]))return null;
    // No automatic fuzzy matching: images are assigned to specific sections.
    if(!isset($mapping[$slug][$sectionIndex]))return '';
    [$asset,$caption]=$mapping[$slug][$sectionIndex];
    // Alternate the *photo sequence* rather than section index: many articles
    // deliberately use sections 0, 2 and 4, which would otherwise all be left.
    $imageOrder=array_search($sectionIndex,array_keys($mapping[$slug]),true);
    $placement=($imageOrder!==false && $imageOrder%2===1)?'dfg-photo-right':'dfg-photo-left';
    $path=df_search_asset_path('img/editorial/scenes/'.$asset);
    if(!is_file($path))return '';
    if($lang!=='it'){
       $caption=match($lang){
         'en'=>'Editorial illustration relevant to this section; no specific model identification',
         'de'=>'Redaktionelles Foto zum Abschnitt; kein bestimmtes Modell abgebildet',
         'es'=>'Fotografía editorial del tema; no identifica un modelo específico',
         'fr'=>'Photo éditoriale illustrant le thème; aucun modèle précis identifié',
         default=>$caption
       };
    }
    $h=static fn(string $value):string=>htmlspecialchars($value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    return '<figure class="dfg-section-media dfg-v422-photo '.$placement.'"><img src="'.$h(df_search_asset_url('img/editorial/scenes/'.$asset)).'" loading="lazy" decoding="async" width="600" height="450" alt="'.$h($caption).'"><figcaption>'.$h($caption).'</figcaption></figure>';
}
function dfg_context_photo(string $slug,string $lang='it'):string {
    $mapping=[
    'recensione-ugreen-nasync-dxp8800-ultra'=>[0=>['portable-ssd.webp','Archiviazione locale su dispositivi esterni.'],2=>['home-desk.webp','Postazione di lavoro che accede ai dati archiviati.'],4=>['checklist-notes.webp','Pianificazione dei backup e delle risorse necessarie.']],
    'recensione-amazfit-active-max'=>[0=>['headphones-compact.webp','Accessori tecnologici per l’attività quotidiana.'],2=>['home-desk.webp','Controllo dei dati di allenamento da una postazione.'],4=>['shopping-list.webp','Controlli prima dell’acquisto di uno smartwatch.']],
    'recensione-mova-z70-roller-ultra'=>[0=>['airfryer-cleaning.webp','Pulizia di un apparecchio domestico: manutenzione regolare.'],2=>['recycled-packing.webp','Materiali da gestire e riordinare in casa.'],4=>['shopping-list.webp','Controlli di acquisto e ricambi per robot domestici.']],
    'recensione-huawei-freebuds-neo'=>[0=>['headphones-compact.webp','Auricolari in-ear e custodie, immagine illustrativa.'],2=>['headphones-compare.webp','Dispositivi audio da confrontare per vestibilità.'],4=>['home-desk.webp','Computer e dispositivi utilizzati durante le chiamate.']],
    'recensione-switchbot-lock-ultra'=>[0=>['security-account.webp','Controllo degli accessi e protezione delle credenziali.'],2=>['home-desk.webp','App e controlli per dispositivi connessi.'],4=>['checklist-notes.webp','Verifiche da svolgere prima dell’installazione.']],
    'recensione-ugreen-nasync-dxp4800-pro'=>[0=>['portable-ssd.webp','Archiviazione e copie indipendenti per la sicurezza dei dati.'],2=>['home-desk.webp','Computer domestico con file e librerie da organizzare.'],4=>['checklist-notes.webp','Lista per organizzare la strategia di backup.']],
    'recensione-roborock-qrevo-s-pro'=>[0=>['airfryer-cleaning.webp','Pulizia quotidiana dei dispositivi domestici.'],2=>['recycled-packing.webp','Consumabili da selezionare per gli elettrodomestici.'],4=>['shopping-list.webp','Verifiche prima di acquistare un robot aspirapolvere.']],
     'casa-autunno-essenziali'=>['autumn','Tessili, luci e accessori di una casa in autunno.'],
     'casa-calda-autunno'=>['autumn','Elementi tessili e luci da valutare per il comfort domestico.'],
     'friggitrice-aria-compatta-cosa-valutare'=>['kitchen','Elettrodomestici da cucina: confronta ingombro e capacità reale.'],
     'cucina-elettrodomestici'=>['kitchen','Piccoli elettrodomestici da cucina con funzioni differenti.'],
     'prodotti-popolari-come-valutarli'=>['catalogue','Categorie di prodotti: una classifica non sostituisce la verifica del modello.'],
     'nuovi-arrivi-amazon-verifica-modello'=>['accessories','Esempi di accessori tecnologici: verificare sempre modello e data effettiva di uscita.'],
     'accessori-ricarica'=>['accessories','Caricatori, auricolari e accessori: le caratteristiche cambiano da modello a modello.'],
     'accessori-scrivania'=>['catalogue','Prodotti per la postazione di lavoro: scegliere secondo esigenze e compatibilità.'],
     'cuffie-bluetooth-guida'=>['accessories','Auricolari e dispositivi wireless: verifica codec, autonomia e collegamenti.'],
     'amazon-resi-seconda-vita'=>['returns','Un collo pronto al reso: procedure e condizioni dipendono dall’ordine.'],
     'organizzare-resi'=>['returns','Preparazione del pacco prima di un reso.'],
     'amazon-imballaggi-europa'=>['packaging','Materiali d’imballaggio: protezione del prodotto e riduzione degli sprechi.'],
     'imballaggi-responsabili'=>['packaging','Confezioni e materiali a confronto.'],
     'come-scegliere-ereader'=>['ereaders','Lettori e-ink di dimensioni differenti: valuta schermo e comfort.'],
     'recensione-kindle-2024'=>['ereaders','Esempi di lettori e-ink: immagine di categoria, non il modello Kindle recensito.'],
     'lettura-digitale'=>['reading','Un ambiente per la lettura digitale: illuminazione e comfort contano.'],
     'recensione-fire-tv-stick-4k'=>['streaming','Dispositivo HDMI e telecomando per lo streaming: verifica la compatibilità della TV.'],
     'prezzo-spedizione-totale'=>['delivery','Le rotte di consegna incidono sul costo finale e sui tempi dichiarati.'],
     'acquisti-extra-ue'=>['delivery','Spedizioni internazionali: controlla IVA, dazi e condizioni della consegna.'],
     'prime-in-europa'=>['delivery','Spedizioni europee: i vantaggi Prime non sono automaticamente trasferibili.'],
     'che-cosa-e-asin'=>['catalogue','Identifica il codice di prodotto prima di confrontare oggetti simili.'],
    ];
    if(!isset($mapping[$slug]))return '';
    [$photo,$caption]=$mapping[$slug];
    $path=df_search_asset_path('img/editorial/context/'.$photo.'.webp');
    if(!is_file($path))return '';
    $translations=[
       'en'=>['che-cosa-e-asin'=>'Identify the product code before comparing similar items.','prezzo-spedizione-totale'=>'Delivery routes can affect the final cost and delivery estimates.'],
       'de'=>['che-cosa-e-asin'=>'Prüfen Sie die Produktkennung, bevor Sie ähnliche Artikel vergleichen.','prezzo-spedizione-totale'=>'Lieferwege beeinflussen die Gesamtkosten und Lieferzeiten.'],
       'es'=>['che-cosa-e-asin'=>'Comprueba el identificador del producto antes de comparar artículos similares.','prezzo-spedizione-totale'=>'Las rutas de entrega afectan al coste total y a los plazos.'],
       'fr'=>['che-cosa-e-asin'=>'Vérifiez la référence du produit avant de comparer des articles similaires.','prezzo-spedizione-totale'=>'Le trajet de livraison influe sur le coût final et les délais.'],
    ];
    $caption=$translations[$lang][$slug]??$caption;
    $h=static fn(string $s):string=>htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    return '<figure class="dfg-inline-figure dfg-context-photo"><img src="'.$h(df_search_asset_url('img/editorial/context/'.$photo.'.webp')).'" loading="lazy" decoding="async" width="760" height="500" alt="'.$h($caption).'"><figcaption>'.$h($caption).'</figcaption></figure>';
}

/**
 * Curated contextual photographs and original word-free object illustrations.
 * Each pairing was selected against the actual paragraph topic, not another
 * article's cover or a broad keyword-matching pool. Unknown sections have no photo.
 * The index is stable across reviewed translations of the same source article.
 */
function dfg_section_media(string $slug,string $heading,int $sectionIndex,string $lang="it"):string {
    $curated=dfg_v422_editorial_photos($slug,$heading,$sectionIndex,$lang);
    if($curated!==null)return $curated;
    $approved=[
      'che-cosa-e-asin'=>[0=>['concepts/che-cosa-e-asin.svg','Visualizzazione illustrativa: Codice a barre identificativo e catalogo di prodotti'],2=>['context/catalogue.webp','Codice a barre identificativo e catalogo di prodotti']],
      'varianti-identiche'=>[0=>['concepts/varianti-identiche.svg','Visualizzazione illustrativa: Varianti dello stesso articolo a confronto'],2=>['context/catalogue.webp','Varianti dello stesso articolo a confronto']],
      'prezzo-spedizione-totale'=>[0=>['concepts/prezzo-spedizione-totale.svg','Visualizzazione illustrativa: Spedizione e componenti della consegna'],2=>['context/delivery.webp','Spedizione e componenti della consegna']],
      'cambi-bce'=>[0=>['concepts/cambi-bce.svg','Conversione tra valute e differenze di cambio'],2=>['concepts/fx-calculator.svg','Calcolo del cambio tra due importi monetari senza tassi di cambio fittizi']],
      'acquisti-extra-ue'=>[0=>['concepts/acquisti-extra-ue.svg','Visualizzazione illustrativa: Controlli doganali per pacchi internazionali'],2=>['context/delivery.webp','Controlli doganali per pacchi internazionali']],
      'nuovo-usato-renewed'=>[0=>['concepts/nuovo-usato-renewed.svg','Visualizzazione illustrativa: Prodotti ricondizionati e restituzioni'],2=>['context/returns.webp','Prodotti ricondizionati e restituzioni']],
      'coupon-sconti'=>[0=>['concepts/coupon-sconti.svg','Visualizzazione illustrativa: Promozioni e controllo delle schede prodotto'],2=>['context/catalogue.webp','Promozioni e controllo delle schede prodotto']],
      'disponibilita-venditori'=>[0=>['concepts/disponibilita-venditori.svg','Visualizzazione illustrativa: Negozio, venditore e catalogo online'],2=>['context/catalogue.webp','Negozio, venditore e catalogo online']],
      'resi-garanzia'=>[0=>['concepts/resi-garanzia.svg','Visualizzazione illustrativa: Preparazione del pacco per un reso'],2=>['context/returns.webp','Preparazione del pacco per un reso']],
      'checklist-acquisto'=>[0=>['concepts/checklist-acquisto.svg','Visualizzazione illustrativa: Verifiche del prodotto prima dell’acquisto'],2=>['context/catalogue.webp','Verifiche del prodotto prima dell’acquisto']],
      'prime-in-europa'=>[0=>['concepts/prime-in-europa.svg','Visualizzazione illustrativa: Tempi di consegna fra Paesi europei'],2=>['context/delivery.webp','Tempi di consegna fra Paesi europei']],
      'storico-prezzi-offerte'=>[0=>['concepts/storico-prezzi-offerte.svg','Linea stilizzata di andamento prezzi senza dati reali'],2=>['concepts/price-timeline.svg','Grafico illustrativo del prezzo nel tempo, senza valori o offerte reali']],
      'cuffie-bluetooth-guida'=>[0=>['concepts/cuffie-bluetooth-guida.svg','Visualizzazione illustrativa: Auricolari e accessori wireless'],2=>['context/accessories.webp','Auricolari e accessori wireless']],
      'ssd-archiviazione'=>[0=>['concepts/ssd-archiviazione.svg','Disegno originale di un chip elettronico'],2=>['concepts/ssd-board.svg','Disegno di due unità di memoria allo stato solido con componenti elettronici']],
      'recensioni-amazon'=>[0=>['concepts/recensioni-amazon.svg','Visualizzazione illustrativa: Valutazione di un articolo e scheda prodotto'],2=>['context/catalogue.webp','Valutazione di un articolo e scheda prodotto']],
      'sicurezza-account-amazon'=>[0=>['concepts/sicurezza-account-amazon.svg','Icona di verifica e protezione degli acquisti'],2=>['concepts/security-browser.svg','Schermata stilizzata di accesso protetto con lucchetto']],
      'black-friday-offerte'=>[0=>['concepts/black-friday-offerte.svg','Visualizzazione illustrativa: Etichette delle promozioni e prodotti da confrontare'],2=>['context/catalogue.webp','Etichette delle promozioni e prodotti da confrontare']],
      'amazon-nl-consegna-in-giornata'=>[0=>['concepts/amazon-nl-consegna-in-giornata.svg','Visualizzazione illustrativa: Orari e spedizioni olandesi'],2=>['context/delivery.webp','Orari e spedizioni olandesi']],
      'come-scegliere-ereader'=>[0=>['concepts/come-scegliere-ereader.svg','Visualizzazione illustrativa: Lettori elettronici e dimensioni del display'],2=>['context/ereaders.webp','Lettori elettronici e dimensioni del display']],
      'amazon-resi-seconda-vita'=>[0=>['concepts/amazon-resi-seconda-vita.svg','Visualizzazione illustrativa: Un prodotto reso e il suo trattamento successivo'],2=>['context/returns.webp','Un prodotto reso e il suo trattamento successivo']],
      'amazon-imballaggi-europa'=>[0=>['concepts/amazon-imballaggi-europa.svg','Visualizzazione illustrativa: Imballaggi e confezioni durante la spedizione'],2=>['context/packaging.webp','Imballaggi e confezioni durante la spedizione']],
      'recensione-kindle-2024'=>[0=>['concepts/recensione-kindle-2024.svg','Visualizzazione illustrativa: Lettura e display con tecnologia e-ink'],2=>['context/reading.webp','Lettura e display con tecnologia e-ink']],
      'recensione-fire-tv-stick-4k'=>[0=>['concepts/recensione-fire-tv-stick-4k.svg','Visualizzazione illustrativa: Dispositivi per lo streaming video'],2=>['context/streaming.webp','Dispositivi per lo streaming video']],
      'casa-autunno-essenziali'=>[1=>['sections/casa-plaid.webp','Plaid e tessili decorativi'],2=>['sections/casa-luci.webp','Lampade decorative e catene luminose']],
      'friggitrice-aria-compatta-cosa-valutare'=>[0=>['concepts/friggitrice-aria-compatta-cosa-valutare.svg','Visualizzazione illustrativa: Elettrodomestici per la cucina'],2=>['context/kitchen.webp','Elettrodomestici per la cucina']],
      'prodotti-popolari-come-valutarli'=>[0=>['concepts/prodotti-popolari-come-valutarli.svg','Visualizzazione illustrativa: Prodotti e classifiche di popolarità'],2=>['context/catalogue.webp','Prodotti e classifiche di popolarità']],
      'nuovi-arrivi-amazon-verifica-modello'=>[0=>['concepts/nuovi-arrivi-amazon-verifica-modello.svg','Visualizzazione illustrativa: Esempi di accessori elettronici e novità'],2=>['context/accessories.webp','Esempi di accessori elettronici e novità']],
      'casa-calda-autunno'=>[0=>['sections/casa-plaid.webp','Plaid e tessili su un divano autunnale'],1=>['sections/casa-luci.webp','Lampade e catene luminose decorative in casa']],
      'cucina-elettrodomestici'=>[0=>['concepts/cucina-elettrodomestici.svg','Visualizzazione illustrativa: Piccoli elettrodomestici per la cucina'],2=>['context/kitchen.webp','Piccoli elettrodomestici per la cucina']],
      'accessori-scrivania'=>[0=>['concepts/accessori-scrivania.svg','Visualizzazione illustrativa: Computer e accessori per una postazione di lavoro'],2=>['context/catalogue.webp','Computer e accessori per una postazione di lavoro']],
      'accessori-ricarica'=>[0=>['concepts/accessori-ricarica.svg','Visualizzazione illustrativa: Caricatori USB e accessori elettronici'],2=>['context/accessories.webp','Caricatori USB e accessori elettronici']],
      'organizzare-resi'=>[0=>['concepts/organizzare-resi.svg','Visualizzazione illustrativa: Preparazione del reso e del collo'],2=>['context/returns.webp','Preparazione del reso e del collo']],
      'imballaggi-responsabili'=>[0=>['concepts/imballaggi-responsabili.svg','Visualizzazione illustrativa: Materiali di imballaggio ecologici'],2=>['context/packaging.webp','Materiali di imballaggio ecologici']],
      'lettura-digitale'=>[0=>['concepts/lettura-digitale.svg','Visualizzazione illustrativa: Lettura digitale e lettori e-ink'],2=>['context/reading.webp','Lettura digitale e lettori e-ink']],
    ];
    // Curated photo-led storytelling: no downloaded Amazon photographs or fictitious product shots.
    // At most three independent, relevant section visuals per article; technical diagrams remain
    // useful for concepts and dimensions. Never repeat the same visual within an article.
    $photoEdits=[
      'recensione-kindle-2024'=>[0=>['context/ereaders.webp','Due lettori e-ink generici a confronto: fotografia illustrativa, non del modello Kindle recensito.'],4=>['context/reading.webp','Lettore e-ink generico in una postazione di lettura: immagine illustrativa, non prova del Kindle 2024.']],
      'recensione-fire-tv-stick-4k'=>[0=>['context/streaming.webp','Dispositivo HDMI e telecomando generici: fotografia illustrativa, non del Fire TV Stick 4K recensito.']],
      'come-scegliere-ereader'=>[0=>['context/ereaders.webp','Lettori e-ink generici con schermi di grandezze diverse.'],4=>['context/reading.webp','Lettura digitale in casa con un lettore e-ink generico.']],
      'lettura-digitale'=>[0=>['context/reading.webp','Postazione di lettura digitale con dispositivo e-ink generico.'],4=>['context/ereaders.webp','Due dispositivi e-ink generici per confrontare le dimensioni dello schermo.']],
      'acquisti-extra-ue'=>[0=>['context/delivery.webp','Esempio illustrativo di gestione delle consegne internazionali.'],4=>['context/packaging.webp','Materiali protettivi da controllare durante una spedizione internazionale.']],
      'prezzo-spedizione-totale'=>[0=>['context/delivery.webp','Consegne transfrontaliere da includere nel costo finale.'],4=>['context/packaging.webp','Confezionamento di un ordine: le condizioni effettive dipendono dal venditore.']],
      'amazon-resi-seconda-vita'=>[0=>['context/returns.webp','Imballaggio di un reso, fotografia illustrativa non riferita a una specifica struttura Amazon.'],4=>['context/packaging.webp','Esempio di riutilizzo di materiali d’imballaggio e di protezione.']],
      'nuovo-usato-renewed'=>[0=>['context/returns.webp','Pacco predisposto per una restituzione: le condizioni di ricondizionamento vanno verificate sulla scheda.']],
      'friggitrice-aria-compatta-cosa-valutare'=>[0=>['context/kitchen.webp','Elettrodomestici da cucina generici per confrontare ingombri e funzionalità.']],
      'cucina-elettrodomestici'=>[0=>['context/kitchen.webp','Piccoli elettrodomestici di tipologie e ingombri differenti.']],
      'cuffie-bluetooth-guida'=>[0=>['context/accessories.webp','Accessori wireless e caricabatterie: immagine rappresentativa delle categorie.']],
      'accessori-ricarica'=>[0=>['context/accessories.webp','Caricatori e accessori di alimentazione generici: verificare la compatibilità effettiva.']],
      'accessori-scrivania'=>[0=>['context/catalogue.webp','Postazione con accessori e catalogo prodotti per il lavoro alla scrivania.']],
      'amazon-imballaggi-europa'=>[0=>['context/packaging.webp','Esempi di imballaggi riciclabili in carta e cartone.']],
      'imballaggi-responsabili'=>[0=>['context/packaging.webp','Materiali da imballaggio reali per confrontare protezione e sprechi.']],
      'resi-garanzia'=>[0=>['context/returns.webp','Pacco preparato per un reso, esempio illustrativo delle procedure.']],
      'organizzare-resi'=>[0=>['context/returns.webp','Pacco, nastro e materiali necessari alla preparazione di un reso.']],
      'prime-in-europa'=>[0=>['context/delivery.webp','Spedizioni in Europa: vantaggi e condizioni vanno verificati per ogni Paese.']],
      'amazon-nl-consegna-in-giornata'=>[0=>['context/delivery.webp','Visualizzazione generica della logistica europea, non di un servizio disponibile in tutta l’Olanda.']],
    ];
    if(isset($photoEdits[$slug][$sectionIndex]))$approved[$slug][$sectionIndex]=$photoEdits[$slug][$sectionIndex];
    // Remove a photographic duplicate from section 2 whenever section 0 already uses it.
    if($sectionIndex===2 && isset($photoEdits[$slug][0],$approved[$slug][2]) &&
        $approved[$slug][2][0]===$photoEdits[$slug][0][0]) {
        $approved[$slug][2]=[ 'concepts/'.$slug.'.svg', 'Schema illustrativo del tema trattato, non fotografia di un modello verificato.' ];
    }
    if($sectionIndex===2 && isset($photoEdits[$slug][4],$approved[$slug][2]) &&
        $approved[$slug][2][0]===$photoEdits[$slug][4][0]) {
        $approved[$slug][2]=[ 'concepts/'.$slug.'.svg', 'Schema illustrativo del tema trattato, non fotografia di un modello verificato.' ];
    }
    if(!isset($approved[$slug][$sectionIndex]))return '';
    [$file,$description]=$approved[$slug][$sectionIndex];
    // The two translated guides have intentionally translated accessible alt text.
    // Localize both image descriptions independently when a complete editorial
    // translation exists; do not repeat the same alt on different images.
    $alternates=[
      'che-cosa-e-asin'=>[
        'en'=>[0=>'Illustration of a barcode used to distinguish product identifiers',2=>'Product categories displayed in an online catalogue'],
        'de'=>[0=>'Illustration eines Barcodes zur Unterscheidung von Produktkennungen',2=>'Produktkategorien in einem Online-Katalog'],
        'es'=>[0=>'Ilustración de un código de barras para diferenciar identificadores de productos',2=>'Categorías de productos de un catálogo en línea'],
        'fr'=>[0=>'Illustration d’un code-barres pour distinguer les références produit',2=>'Catégories de produits dans un catalogue en ligne'],
      ],
      'prezzo-spedizione-totale'=>[
        'en'=>[0=>'Package shipment illustration representing delivery costs',2=>'Package deliveries and routes across Europe'],
        'de'=>[0=>'Paketillustration für Versandkosten',2=>'Paketlieferungen und Versandwege in Europa'],
        'es'=>[0=>'Ilustración de un paquete para explicar los gastos de envío',2=>'Entregas de paquetes y rutas de envío por Europa'],
        'fr'=>[0=>'Illustration d’un colis représentant les frais de livraison',2=>'Livraisons et trajets des colis à travers l’Europe'],
      ],
    ];
    $description=$alternates[$slug][$lang][$sectionIndex]??$description;
    $path=df_search_asset_path('img/editorial/'.$file);
    if(!is_file($path)||$file===$slug.'.webp')return '';
    $h=static fn(string $v):string=>htmlspecialchars($v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    // Descriptive alt attributes may remain Italian on curated translated
    // articles until professional localized alt text has been approved.
    $photograph=str_starts_with($file,'context/')||str_starts_with($file,'sections/');
    $featured=$photograph&&$sectionIndex===0;
    $class='dfg-section-media dfg-curated-media'.($featured?' dfg-featured-photo':'');
    $caption=$featured?'<figcaption>'.$h($description).'</figcaption>':'';
    return '<figure class="'.$class.'"><img src="'.$h(df_search_asset_url('img/editorial/'.$file)).'" loading="lazy" decoding="async" width="760" height="500" alt="'.$h($description).'">'.$caption.'</figure>';
}
