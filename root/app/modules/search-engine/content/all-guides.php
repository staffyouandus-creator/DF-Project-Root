<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
$guides=require __DIR__.'/guides.php';
$extra=require __DIR__.'/guide-expansions.php';
// Each article has one dedicated editorial visual; no reused stock collage.
$images=[
 'migliori-tagliacapelli-2026'=>'migliori-tagliacapelli-2026',
 'migliori-aspirapolvere-senza-filo-2026'=>'migliori-aspirapolvere-senza-filo-2026',
 'migliori-rasoi-elettrici-2026'=>'migliori-rasoi-elettrici-2026',
 'recensione-ugreen-nasync-dxp8800-ultra'=>'recensione-ugreen-nasync-dxp8800-ultra',
 'recensione-amazfit-active-max'=>'recensione-amazfit-active-max',
 'recensione-mova-z70-roller-ultra'=>'recensione-mova-z70-roller-ultra',
 'recensione-huawei-freebuds-neo'=>'recensione-huawei-freebuds-neo',
 'recensione-switchbot-lock-ultra'=>'recensione-switchbot-lock-ultra',
 'recensione-ugreen-nasync-dxp4800-pro'=>'recensione-ugreen-nasync-dxp4800-pro',
 'recensione-roborock-qrevo-s-pro'=>'recensione-roborock-qrevo-s-pro',
 'che-cosa-e-asin'=>'che-cosa-e-asin',
 'varianti-identiche'=>'varianti-identiche',
 'prezzo-spedizione-totale'=>'prezzo-spedizione-totale',
 'cambi-bce'=>'cambi-bce',
 'acquisti-extra-ue'=>'acquisti-extra-ue',
 'nuovo-usato-renewed'=>'nuovo-usato-renewed',
 'coupon-sconti'=>'coupon-sconti',
 'disponibilita-venditori'=>'disponibilita-venditori',
 'resi-garanzia'=>'resi-garanzia',
 'checklist-acquisto'=>'checklist-acquisto',
 'prime-in-europa'=>'prime-in-europa',
 'storico-prezzi-offerte'=>'storico-prezzi-offerte',
 'cuffie-bluetooth-guida'=>'cuffie-bluetooth-guida',
 'ssd-archiviazione'=>'ssd-archiviazione',
 'recensioni-amazon'=>'recensioni-amazon',
 'sicurezza-account-amazon'=>'sicurezza-account-amazon',
 'black-friday-offerte'=>'black-friday-offerte',
 'amazon-nl-consegna-in-giornata'=>'amazon-nl-consegna-in-giornata',
 'come-scegliere-ereader'=>'come-scegliere-ereader',
 'amazon-resi-seconda-vita'=>'amazon-resi-seconda-vita',
 'amazon-imballaggi-europa'=>'amazon-imballaggi-europa',
 'recensione-kindle-2024'=>'recensione-kindle-2024',
 'recensione-fire-tv-stick-4k'=>'recensione-fire-tv-stick-4k',
 'casa-autunno-essenziali'=>'casa-autunno-essenziali',
 'friggitrice-aria-compatta-cosa-valutare'=>'friggitrice-aria-compatta-cosa-valutare',
 'prodotti-popolari-come-valutarli'=>'prodotti-popolari-come-valutarli',
 'nuovi-arrivi-amazon-verifica-modello'=>'nuovi-arrivi-amazon-verifica-modello',
 'casa-calda-autunno'=>'casa-calda-autunno',
 'cucina-elettrodomestici'=>'cucina-elettrodomestici',
 'accessori-scrivania'=>'accessori-scrivania',
 'accessori-ricarica'=>'accessori-ricarica',
 'organizzare-resi'=>'organizzare-resi',
 'imballaggi-responsabili'=>'imballaggi-responsabili',
 'lettura-digitale'=>'lettura-digitale',

];
foreach(($extra['expand']??[]) as $key=>$sections){
 if(isset($guides[$key]))$guides[$key]['sections']=array_merge($guides[$key]['sections'],$sections);
}
foreach(($extra['new']??[]) as $key=>$data){
 if(!isset($guides[$key]))$guides[$key]=$data;
}
foreach((require __DIR__.'/guide-new-438.php') as $key=>$data)if(!isset($guides[$key]))$guides[$key]=$data;
foreach((require __DIR__.'/guide-new-439.php') as $key=>$data)if(!isset($guides[$key]))$guides[$key]=$data;
foreach((require __DIR__.'/guide-new-440.php') as $key=>$data)if(!isset($guides[$key]))$guides[$key]=$data;
// Programmazione semestrale: non esporre pagine o link prima di publishDate.
$futureSixMonths = require __DIR__.'/scheduled-six-months-438.php';
foreach ($futureSixMonths as $key => $article) {
    if (!empty($article['illustrationSlug'])) {
        $images[$key] = (string)$article['illustrationSlug'];
    }
}
// Only published entries are exposed to the catalog, search or page templates.
$today=(new DateTimeImmutable('now',new DateTimeZone('Europe/Rome')))->format('Y-m-d');
$includeFuture=!empty($dfEditorialIncludeFuture);$reservedEditorial=[];
foreach((require __DIR__.'/scheduled-posts.php') as $key=>$data){
 $reservedEditorial[$key]=true;
 if(($includeFuture||$data['publishDate']<=$today) && !isset($guides[$key]))$guides[$key]=$data;
}
foreach((require __DIR__.'/scheduled-reviews-425.php') as $key=>$data){
 $reservedEditorial[$key]=true;
 if(($includeFuture||$data['publishDate']<=$today) && !isset($guides[$key]))$guides[$key]=$data;
}

foreach((require __DIR__.'/scheduled-buyers-guides-426.php') as $key=>$data){
 $reservedEditorial[$key]=true;
 if(($includeFuture||$data['publishDate']<=$today) && !isset($guides[$key]))$guides[$key]=$data;
}

// Nessun cron necessario: ogni richiesta pubblica solo gli articoli già maturati.
foreach ($futureSixMonths as $key => $article) {
    $reservedEditorial[$key]=true;
    if (($includeFuture||($article['publishDate'] ?? '9999-12-31') <= $today) && !isset($guides[$key])) {
        $guides[$key] = $article;
    }
}
unset($futureSixMonths);

// Extra practical reading material for broader non-tool-specific subjects.
$deepDives=[
'prime-in-europa'=>[
 ['Account e preferenze locali','Un account utilizzabile per navigare su un marketplace estero non implica automaticamente che tutte le impostazioni commerciali siano identiche a quelle del sito italiano. Indirizzo, carta selezionata, valuta proposta e preferenze di consegna meritano sempre una verifica. Prima di procedere con un ordine, controlla in particolare la pagina che riassume le condizioni effettive applicate a quel prodotto e al tuo recapito.'],
 ['Checklist rapida prima del carrello','Annota se la pagina indica davvero una consegna per l’Italia, se la promozione richiede un requisito specifico e quale soggetto gestirà l’eventuale reso. Se il sistema propone più venditori, confronta i costi soltanto a parità di articolo e condizione. Queste verifiche sono utili anche quando l’importo del prodotto appare molto simile su più Amazon nazionali.'] ],
'storico-prezzi-offerte'=>[
 ['Non tutte le curve sono confrontabili','Uno storico rilevato in euro su Amazon.it e una curva di Amazon.co.uk espressa in sterline non descrivono automaticamente lo stesso prezzo finale. Le date di conversione, le spese per ricevere la merce e gli eventuali coupon possono cambiare il confronto. Soprattutto, una media di prezzi non dice da sola se il prodotto fosse acquistabile con la stessa spedizione. Per una decisione completa distinguere mercato, condizione e variante rimane indispensabile.'],
 ['Quando lo storico è più utile','È particolarmente informativo quando hai già scelto il modello esatto e non hai urgenza. Puoi definire un intervallo di spesa accettabile e osservare se il prezzo corrente rientra nelle tue aspettative, ma senza considerare l’andamento futuro prevedibile. Non c’è alcuna garanzia che un prezzo passato ritorni. Utilizza lo storico come contesto e non come promessa di convenienza.'] ],
'cuffie-bluetooth-guida'=>[
 ['Comfort e stabilità prima della scheda tecnica','Una prova di ascolto, quando possibile, rivela aspetti che le specifiche non mostrano: pressione sulla testa, aderenza dei gommini, calore dei padiglioni e praticità dei comandi. Se prevedi molte riunioni, prova idealmente il microfono nell’ambiente in cui lavori. Se ti muovi spesso, valuta custodia, resistenza e facilità di trasporto. Nessuna cifra di autonomia massima riassume completamente queste esperienze.'],
 ['Confrontare cuffie internazionali senza errori','Una confezione estera può includere manuali o accessori differenti. Verifica modello, versione, garanzia e compatibilità del software con il tuo dispositivo. Non confondere versioni con nomi quasi uguali: variazioni nei suffissi identificano spesso generazioni diverse. Per confrontare un prezzo Amazon di un altro Paese, accertati che la condizione sia nuova e che la spedizione al tuo indirizzo sia effettivamente disponibile.'] ],
'ssd-archiviazione'=>[
 ['Backup e affidabilità nel tempo','Quando l’SSD custodisce dati importanti, la differenza fra due offerte non si valuta soltanto tramite la velocità. Considera garanzia dichiarata, eventuali limiti di scrittura, compatibilità con il sistema e possibilità di effettuare backup. Nessuna unità elimina il rischio di perdita dei dati. Una copia aggiuntiva su un dispositivo indipendente resta una pratica essenziale, soprattutto se conservi foto o documenti difficili da ricostruire.'],
 ['Una checklist prima del montaggio','Verifica lo spazio fisico disponibile, il protocollo supportato, la temperatura e gli strumenti necessari all’installazione. Nei portatili controlla anche eventuali vincoli di accesso e garanzia. Se compri un modello con dissipatore, assicurati che il componente aggiuntivo entri nello chassis. La scheda di un SSD con lo stesso nome commerciale può proporre capacità o varianti differenti: ricontrolla la selezione prima del pagamento.'] ],
'recensioni-amazon'=>[
 ['Quando confrontare recensioni vecchie e nuove','La data conta soprattutto quando un prodotto riceve aggiornamenti software o cambiamenti di produzione. Una segnalazione ripetuta nelle recensioni più recenti può essere più utile di molti commenti datati; al contrario, un difetto di una versione precedente potrebbe non riguardare l’articolo attuale. Per questo è importante distinguere gli aggiornamenti del prodotto dalle esperienze generiche, senza presumere che ogni critica sia valida per tutte le configurazioni.'],
 ['Creare una valutazione personale','Scegli tre caratteristiche per te essenziali e prova a individuare recensioni che descrivano proprio quelle. Leggi poi commenti di persone con esigenze differenti: spesso aiutano a capire quali svantaggi sono tollerabili per il tuo uso. Completa sempre il quadro con dati tecnici del produttore, politiche del venditore e garanzia applicabile. Le stelle sono un punto di partenza, non l’unico criterio.'] ],
'sicurezza-account-amazon'=>[
 ['Segnali di attenzione nella comunicazione','Diffida dei messaggi che richiedono di correggere immediatamente un pagamento seguendo un link sconosciuto, soprattutto quando utilizzano toni allarmistici. Accedi direttamente dall’app o digitando l’indirizzo del marketplace anziché usare il collegamento ricevuto. Non comunicare codici temporanei, password o dati della carta a interlocutori che ti contattano senza una tua richiesta.'],
 ['Sicurezza e convenienza possono andare insieme','Il prezzo migliore è inutile se il percorso di acquisto non è affidabile. Verificare URL, venditore e riepilogo ordine richiede pochi istanti e riduce il rischio di errori. Se un’offerta cambia condizioni quando arrivi al pagamento, interrompi la procedura e ricontrolla la fonte. DealFinder aiuta a individuare pagine Amazon: non è un intermediario nei pagamenti e non deve chiederti credenziali dell’account.'] ],
'black-friday-offerte'=>[
 ['Budget e priorità sono la tua protezione','Classifica gli articoli in indispensabili, utili e opzionali prima che inizino le promozioni. Per ogni prodotto annota la variante precisa e il massimo che sei disposto a spendere. Se una promozione riguarda un modello diverso, non adattare le tue esigenze all’offerta. Il confronto tra marketplace ha senso solo dopo aver accertato che gli articoli siano realmente equivalenti e che il costo finale sia verificabile.'],
 ['Dopo l’acquisto: controlli da non dimenticare','Conserva conferma ordine, riepilogo di prezzo e termini applicabili. Verifica la data prevista e controlla periodicamente lo stato della spedizione sul sito ufficiale. Se un articolo non corrisponde alla descrizione, documenta il problema e segui le procedure del venditore e del marketplace. Un acquisto fatto durante una campagna promozionale richiede la stessa attenzione ai resi e all’assistenza di qualsiasi altro ordine.'] ],
];
foreach($deepDives as $key=>$sections) if(isset($guides[$key]))$guides[$key]['sections']=array_merge($guides[$key]['sections'],$sections);
// Curated authoritative sources for claims where a primary reference adds user value.
$readings=[
 'cambi-bce'=>[['BCE: tassi di riferimento ufficiali','https://www.ecb.europa.eu/stats/policy_and_exchange_rates/euro_reference_exchange_rates/html/index.em.html']],
 'resi-garanzia'=>[['Unione europea: restituzioni e diritto di recesso','https://europa.eu/youreurope/citizens/consumers/shopping/returns/index_it.htm'],['Unione europea: garanzie e diritti','https://europa.eu/youreurope/citizens/consumers/shopping/guarantees/faq/index_it.htm']],
 'nuovo-usato-renewed'=>[['Unione europea: acquisti di articoli usati','https://europa.eu/youreurope/citizens/consumers/shopping/shopping-consumer-rights/'],['Amazon Europe: prodotti restituiti','https://www.aboutamazon.eu/news/retail/what-happens-to-returned-products-at-amazon']],
 'recensioni-amazon'=>[['Amazon Europe: controlli sulle recensioni','https://www.aboutamazon.eu/news/policy/how-amazon-is-using-ai-to-ensure-authentic-customer-reviews'],['Amazon Europe: contrasto alle recensioni false','https://www.aboutamazon.eu/news/press-lounge/amazon-continues-legal-actions-to-protect-customers-from-fake-reviews']],
 'acquisti-extra-ue'=>[['Unione europea: garanzie e regole applicabili','https://europa.eu/youreurope/citizens/consumers/shopping/shopping-consumer-rights/']],
 'checklist-acquisto'=>[['Unione europea: acquisti e tutela dei consumatori','https://europa.eu/youreurope/citizens/consumers/shopping/shopping-consumer-rights/'],['Unione europea: resi online','https://europa.eu/youreurope/citizens/consumers/shopping/returns/index_it.htm']],
 'amazon-nl-consegna-in-giornata'=>[['Amazon Europe: annuncio consegna Same-Day in Olanda','https://www.aboutamazon.eu/news/company-/news/amazon-nl-fastest-same-day-delivery']],
 'come-scegliere-ereader'=>[['Amazon.it: specifiche Kindle 2024','https://www.amazon.it/kindle-2024/dp/B0CP32JG8B']],
 'sicurezza-account-amazon'=>[['Amazon Europe: come riconoscere pratiche commerciali scorrette nelle recensioni','https://www.aboutamazon.eu/news/policy/how-amazon-is-using-ai-to-ensure-authentic-customer-reviews']],
];
foreach($readings as $key=>$sources)if(isset($guides[$key])&&!isset($guides[$key]['sources']))$guides[$key]['sources']=$sources;
// v4.1.41: hand-edited openings and substantive technical details for every article.
// Existing section titles, structure, sources and affiliate policy remain untouched.
$revisions=require __DIR__.'/editorial-revision-441.php';
foreach($revisions as $key=>$revision){
 if(!isset($guides[$key])||!is_array($revision))continue;
 if(is_string($revision['intro']??null))$guides[$key]['intro']=$revision['intro'];
 foreach(($revision['additions']??[]) as $sectionIndex=>$paragraph){
  if(!is_int($sectionIndex)||!isset($guides[$key]['sections'][$sectionIndex])||!is_string($paragraph))continue;
  $guides[$key]['sections'][$sectionIndex][1].="\n\n".$paragraph;
 }
}
// Four stable top-level blog themes (old detailed taxonomy was too fragmented).
$groups=[
 'News'=>['amazon-nl-consegna-in-giornata','amazon-resi-seconda-vita','amazon-imballaggi-europa'],
 'Prodotti'=>['friggitrice-aria-compatta-cosa-valutare','nuovi-arrivi-amazon-verifica-modello','nuovo-usato-renewed','cuffie-bluetooth-guida','ssd-archiviazione','come-scegliere-ereader','recensione-kindle-2024','recensione-fire-tv-stick-4k'],
 'Risparmio'=>['prezzo-spedizione-totale','cambi-bce','acquisti-extra-ue','coupon-sconti','storico-prezzi-offerte','black-friday-offerte','prime-in-europa'],
];
foreach($guides as $key=>&$item){
 $item['category']=isset($item['publishDate'])?($item['category']??'Guide'):'Guide';
 if(!isset($item['publishDate']))foreach($groups as $group=>$slugs)if(in_array($key,$slugs,true)){$item['category']=$group;break;}
 $item['image']='/search/assets/img/editorial/'.($images[$key]??'amazon-confronto').'.webp?v=4.3.17';
 $item['imageAlt']=$item['imageAlt']??match($key){
  'che-cosa-e-asin'=>'Mockup 3D editoriale con confezione prodotto, etichetta identificativa e codice utile a distinguere l\'ASIN corretto',
  'varianti-identiche'=>'Due notebook con tastiere, alimentatori e accessori diversi per confrontare le varianti',
  'prezzo-spedizione-totale'=>'Mockup 3D di confronto tra prezzo prodotto, spese di spedizione e totale finale, con pacco e indicatori di pagamento; importi illustrativi.',
  'cambi-bce'=>'Illustrazione finanziaria delle valute euro, sterlina e dollaro',
  'acquisti-extra-ue'=>'Pacco in partenza e mappa illustrata dei tragitti europei',
  'nuovo-usato-renewed'=>'Cuffie in diverse colorazioni a illustrare varianti e condizioni',
  'coupon-sconti'=>'Illustrazione grafica di cartellini sconto senza prezzi commerciali reali',
  'disponibilita-venditori'=>'Mappa europea e pacchi come metafora dei diversi marketplace',
  'resi-garanzia'=>'Mockup 3D di un pacco per il reso con etichetta, frecce circolari e simboli di assistenza e garanzia',
  'checklist-acquisto'=>'Quaderno con una lista di controllo accanto a un computer',
  'prime-in-europa'=>'Scena 3D editoriale con consegne in Europa e indicatori di servizio premium; condizioni e vantaggi dipendono dal prodotto e dalla destinazione.',
  'storico-prezzi-offerte'=>'Scrivania editoriale con grafico dei prezzi, prodotto e richiami promozionali per leggere lo storico delle offerte',
  'cuffie-bluetooth-guida'=>'Auricolari Bluetooth con custodia di ricarica',
  'ssd-archiviazione'=>'Unità SSD all’interno di un dispositivo elettronico',
  'recensioni-amazon'=>'Mockup editoriale generico di una scheda prodotto con valutazioni e recensioni simulate, osservate attraverso una lente.',
  'sicurezza-account-amazon'=>'Home office 3D con interfaccia di sicurezza account, lucchetto e verifiche d\'accesso per acquisti online più sicuri.',
  'black-friday-offerte'=>'Carrello e cartellini di sconto durante una promozione',
  'amazon-nl-consegna-in-giornata'=>'Mappa delle spedizioni europee illustrata sullo schermo di un tablet',
  'come-scegliere-ereader'=>'Lettore ebook accanto a libri e occhiali in un ambiente tranquillo',
  'amazon-resi-seconda-vita'=>'Scatola di un reso e materiale per la preparazione della spedizione',
  'amazon-imballaggi-europa'=>'Imballaggi riciclabili in carta e cartone accanto a una pianta',
  'recensione-kindle-2024'=>'Due lettori di ebook su una scrivania con libri e tazza',
  'recensione-fire-tv-stick-4k'=>'Telecomando, dispositivo di streaming e televisore in salotto',
  'casa-autunno-essenziali'=>'Soggiorno caldo e accogliente con cuscini, tessili e decorazioni autunnali',
  'friggitrice-aria-compatta-cosa-valutare'=>'Friggitrice ad aria compatta accanto a piccoli elettrodomestici da cucina',
  'prodotti-popolari-come-valutarli'=>'Computer portatile con griglia illustrativa di categorie di prodotti',
  'nuovi-arrivi-amazon-verifica-modello'=>'Accessori elettronici, auricolari e alimentatori su un piano di lavoro',
  'black-friday-checklist-2026'=>'Lista di controllo e cartellini per pianificare gli acquisti del Black Friday',
  'ssd-esterno-foto-backup'=>'Unità SSD esterna accanto a un computer portatile',
  'robot-aspirapolvere-o-scopa'=>'Scopa elettrica cordless che raccoglie polvere da un pavimento domestico',
  'regali-tech-compatibilita'=>'Confezioni di prodotti tecnologici diversi da verificare per compatibilità',
  'consumi-elettrodomestici-etichetta'=>'Calcolo dei costi e dei consumi domestici su documenti e calcolatrice',
  'smartwatch-salute-dati'=>'Smartwatch e telefono con grafici illustrativi di attività e dati di benessere',
  'cuffie-microfono-videoriunioni'=>'Cuffie over-ear da valutare per comfort e microfono durante le videoriunioni',
  'friggitrice-aria-famiglia'=>'Friggitrice ad aria da cucina per preparare pasti in famiglia',
  'deumidificatore-casa'=>'Deumidificatore domestico con serbatoio e indicatore di umidità',
  'ecosistemi-ereader-ebook'=>'Due lettori digitali e-ink con illuminazione differente',
  'organizzare-garanzie-scontrini'=>'Quaderno e documenti per organizzare scontrini, fatture e garanzie',
  'offerte-estate-budget'=>'Portafoglio, euro e calcolatrice per pianificare il budget degli acquisti',
  'presa-smart-consumi'=>'Presa intelligente e accessori connessi per monitorare i consumi elettrici',
  'cavi-usb-c-differenze'=>'Cavi USB-C e connettori a confronto per distinguere ricarica e trasferimento dati',
  'fotografia-smartphone-accessori'=>'Smartphone su treppiede con luce circolare per fotografia e video',
  'tracker-bluetooth-privacy'=>'Dispositivo tracker Bluetooth vicino a uno smartphone con segnale di localizzazione',
  'sedia-ergonomica-scrivania'=>'Sedia da ufficio ergonomica con supporto lombare e regolazioni',
  'mini-pc-casa-lavoro'=>'Mini PC compatto collegato a monitor e tastiera su una scrivania',
  'mirrorless-prima-fotocamera'=>'Fotocamera mirrorless con obiettivo intercambiabile',
  'coupon-sconti'=>'Cartellini promozionali e calcolatrice per valutare il risparmio effettivo',
  'disponibilita-venditori'=>'Catalogo di prodotti su computer: la disponibilità va verificata per ogni venditore',
  'black-friday-checklist-2026'=>'Cartellini promozionali e calcolatrice per pianificare gli acquisti del Black Friday',
  'ssd-esterno-foto-backup'=>'Unità SSD esterna accanto a un computer portatile',
  'robot-aspirapolvere-o-scopa'=>'Scopa elettrica cordless che raccoglie polvere da un pavimento domestico',
  'regali-tech-compatibilita'=>'Confezioni di prodotti tecnologici diversi da verificare per compatibilità',
  'consumi-elettrodomestici-etichetta'=>'Calcolo dei costi e dei consumi domestici su documenti e calcolatrice',
  'smartwatch-salute-dati'=>'Smartwatch e telefono con grafici illustrativi di attività e dati di benessere',
  'cuffie-microfono-videoriunioni'=>'Cuffie over-ear da valutare per comfort e microfono durante le videoriunioni',
  'friggitrice-aria-famiglia'=>'Friggitrice ad aria da cucina per preparare pasti in famiglia',
  'deumidificatore-casa'=>'Deumidificatore domestico con serbatoio e indicatore di umidità',
  'ecosistemi-ereader-ebook'=>'Due lettori digitali e-ink con illuminazione differente',
  'organizzare-garanzie-scontrini'=>'Quaderno e documenti per organizzare scontrini, fatture e garanzie',
  'offerte-estate-budget'=>'Portafoglio, euro e calcolatrice per pianificare il budget degli acquisti',
  'presa-smart-consumi'=>'Presa intelligente e accessori connessi per monitorare i consumi elettrici',

  default=>'Illustrazione editoriale dell’argomento',
 };
 $item['imageCaption']=$item['imageCaption']??match($key){
  'che-cosa-e-asin'=>'Immagine editoriale illustrativa: identificativi, etichette e confezione non corrispondono a un prodotto reale specifico.',
  'prezzo-spedizione-totale'=>'Immagine illustrativa: importi e spese mostrati sono simulati e non rappresentano prezzi o tariffe correnti.',
  'prime-in-europa'=>'Illustrazione generica di un servizio di consegna premium: costi, vantaggi e tempi vanno verificati per ogni prodotto e destinazione.',
  'resi-garanzia'=>'Immagine editoriale illustrativa: procedure, etichette e simboli di assistenza non sostituiscono le condizioni effettive del venditore o della garanzia.',
  'storico-prezzi-offerte'=>'Grafico e valori sono illustrativi: per valutare un\'offerta occorre verificare storico reale, prezzo finale e condizioni del momento.',
  'recensioni-amazon'=>'Interfacce, punteggi e commenti sono simulati a scopo illustrativo e non rappresentano recensioni reali.',
  'sicurezza-account-amazon'=>'Interfacce e simboli sono illustrativi e non riproducono la schermata di uno specifico marketplace.',
  default=>'',
 };
 $plain=($item['intro']??'').' '.implode(' ',array_map(static fn($section)=>implode(' ', $section),$item['sections'])).' '.implode(' ',$item['checklist']??[]);
 $count=count(preg_split('/\s+/u',trim($plain)));
 $item['minutes']=max(3,(int)ceil($count/185));
 $item['wordCount']=$count;
}
unset($item);
// v3.7.0.3: scoped editorial revision; future visibility is still decided above.
// The supplemental editorial layer must not take the public catalogue offline.
// A missing, incomplete or invalid deployment falls back to the original records.
$dfRestyle3702 = [];
try {
 $dfRestylePath = __DIR__.'/editorial-restyle-3702.php';
 if (!is_file($dfRestylePath) || !is_readable($dfRestylePath)) {
  throw new RuntimeException('Editorial restyle file unavailable');
 }
 $dfRestyleCandidate = require $dfRestylePath;
 if (!is_array($dfRestyleCandidate)) throw new UnexpectedValueException('Invalid editorial restyle map');
 foreach ($dfRestyleCandidate as $dfRestyleSlug=>$dfRestyleRecord) {
  if (!is_string($dfRestyleSlug) || !is_array($dfRestyleRecord) || !is_string($dfRestyleRecord['intro']??null) || !is_array($dfRestyleRecord['sections']??null) || !is_array($dfRestyleRecord['checklist']??[])) {
   throw new UnexpectedValueException('Invalid editorial restyle record');
  }
  foreach ($dfRestyleRecord['sections'] as $dfRestyleSection) {
   if (!is_array($dfRestyleSection) || array_keys($dfRestyleSection)!==[0,1] || !is_string($dfRestyleSection[0]) || !is_string($dfRestyleSection[1])) throw new UnexpectedValueException('Invalid editorial restyle section');
  }
  foreach (($dfRestyleRecord['checklist']??[]) as $dfRestyleStep) {
   if (!is_string($dfRestyleStep)) throw new UnexpectedValueException('Invalid editorial restyle checklist');
  }
 }
 $dfRestyle3702 = $dfRestyleCandidate;
} catch (Throwable $dfRestyleError) {
 error_log('DealFinder editorial restyle 3702 unavailable; using original catalogue ('.get_class($dfRestyleError).')');
}
foreach ($dfRestyle3702 as $key=>$revision) {
 if (!isset($guides[$key])) continue;
 $guides[$key]=array_replace($guides[$key],$revision);
 $plain=$guides[$key]['intro'].' '.implode(' ',array_map(static fn($section)=>implode(' ', $section),$guides[$key]['sections'])).' '.implode(' ',$guides[$key]['checklist']??[]);
 $guides[$key]['wordCount']=count(preg_split('/\s+/u',trim($plain)));
 $guides[$key]['minutes']=max(3,(int)ceil($guides[$key]['wordCount']/185));
}
// Explicit historical publication dates, not an inferred fallback.
$historicalDates=require __DIR__.'/article-dates.php';
foreach($guides as $key=>&$item){
 if(!isset($item['publishDate'])&&isset($historicalDates[$key]))$item['publishDate']=$historicalDates[$key];
 // When no verified material edit exists, dateModified remains datePublished.
 if(isset($item['publishDate'])&&!isset($item['dateModified']))$item['dateModified']=$item['publishDate'];
}
unset($item);
require_once dirname(__DIR__).'/shared/EditorialPublications.php';
if(empty($dfEditorialSkipNew))$guides=DF_EditorialPublications::append($guides,$includeFuture,null,$reservedEditorial);
if(empty($dfEditorialBaseOnly)){require_once dirname(__DIR__).'/shared/EditorialOverrides.php';$guides=DF_EditorialOverrides::apply($guides,'it');}
// Optional checklist remains in the source for rollback/editorial use; do not count hidden text.
foreach($guides as &$item){
 if(($item['closingMode']??'')!=='conclusion')continue;
 $plain=($item['intro']??'').' '.implode(' ',array_map(static fn($section)=>implode(' ', $section),$item['sections']));
 $item['wordCount']=count(preg_split('/\s+/u',trim($plain)));
 $item['minutes']=max(3,(int)ceil($item['wordCount']/185));
}
unset($item);
return $guides;
