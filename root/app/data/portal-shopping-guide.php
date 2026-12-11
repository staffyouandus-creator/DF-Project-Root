<?php
declare(strict_types=1);
/** Practical, stable buying considerations, not product reviews or Amazon offer claims.
 * Editorial review before production indexing is recommended.
 */
function df_portal_category_advice(string $slug): array {
    $tips = [
        'elettronica'=>['Controlla compatibilità con i dispositivi che possiedi, connettività e aggiornamenti software.','Confronta garanzia, accessori inclusi e qualità delle recensioni nel tempo.'],
        'moda'=>['Verifica tabella taglie, composizione dei tessuti e istruzioni di lavaggio.','Controlla la politica dei resi e le fotografie delle varianti di colore.'],
        'casa'=>['Misura gli spazi e confronta materiali, facilità di pulizia e montaggio.','Valuta il consumo energetico e il costo degli eventuali ricambi.'],
        'cucina'=>['Scegli dimensioni e capacità in funzione delle porzioni che prepari.','Per utensili ed elettrodomestici valuta materiali a contatto con gli alimenti e lavabilità.'],
        'sport'=>['Parti dal tipo di attività e dal livello di utilizzo, non solo dalla percentuale di sconto.','Confronta taglie, peso, regolazioni e possibilità di sostituzione dei componenti.'],
        'giocattoli'=>['Verifica fascia d’età indicata, avvertenze e presenza di piccole parti.','Considera robustezza, valore educativo e facilità di manutenzione.'],
        'gaming'=>['Controlla piattaforma, compatibilità, edizione e presenza di contenuti digitali.','Per accessori valuta connettività, ergonomia e autonomia.'],
        'bellezza'=>['Leggi ingredienti, formato e modalità d’uso prima di confrontare il prezzo.','Se hai esigenze specifiche, verifica le indicazioni del produttore e il periodo dopo l’apertura.'],
        'abbigliamento'=>['Confronta vestibilità, misure in centimetri e materiali.','Verifica istruzioni di cura e condizioni di reso.'],
        'elettrodomestici'=>['Misura ingombri, aperture e requisiti per installazione e trasporto.','Valuta consumi, rumorosità, assistenza e ricambi disponibili.'],
        'auto-moto'=>['Controlla anno, modello, motorizzazione e codici di compatibilità.','Per componenti di sicurezza e manutenzione verifica omologazioni e istruzioni.'],
        'prima-infanzia'=>['Controlla fascia d’età, standard applicabili e istruzioni d’uso.','Privilegia materiali lavabili e componenti reperibili.'],
        'libri'=>['Confronta autore, editore, lingua, ISBN e anno dell’edizione.','Distingui copertina rigida, tascabile, eBook e usato.'],
        'informatica'=>['Verifica processore, memoria, porte, espandibilità e sistema operativo.','Confronta garanzia, display e compatibilità con i software che utilizzi.'],
        'musica-digitale'=>['Controlla formato, diritti d’uso e dispositivi compatibili.','Verifica se acquisti una traccia, un album o un abbonamento.'],
        'libri-stranieri'=>['Controlla lingua originale, traduzione e codice ISBN.','Verifica edizione, formato e livello linguistico se si tratta di materiale didattico.'],
        'giardino'=>['Valuta metratura, alimentazione e manutenzione degli strumenti.','Controlla resistenza alle intemperie e disponibilità di ricambi.'],
        'buoni-regalo'=>['Verifica paese di utilizzo, eventuale scadenza e condizioni del credito.','Controlla che il destinatario possa riscattare il buono sul marketplace corretto.'],
        'alimentari'=>['Confronta prezzo per unità di misura, quantità e data di scadenza.','Leggi ingredienti, allergeni e modalità di conservazione.'],
        'handmade'=>['Controlla dimensioni reali, materiali e tempi di lavorazione.','Per oggetti personalizzati verifica possibilità di reso e dettagli dell’incisione.'],
        'cura-persona'=>['Verifica la destinazione d’uso, gli ingredienti e la quantità effettiva.','Confronta ricariche, costi per utilizzo e indicazioni del produttore.'],
        'industria'=>['Verifica specifiche tecniche, precisione, intervalli operativi e certificazioni.','Per strumenti professionali considera calibrazione, accessori e assistenza.'],
        'gioielli'=>['Controlla materiali, misure e descrizione di pietre o finiture.','Valuta certificazioni e istruzioni di manutenzione.'],
        'kindle'=>['Verifica formato e compatibilità con lettore o applicazione.','Controlla lingua, edizione, contenuto incluso e condizioni del download.'],
        'illuminazione'=>['Confronta lumen, temperatura colore, attacco e consumo in watt.','Verifica compatibilità con dimmer e ambienti umidi dove necessario.'],
        'valigeria'=>['Misura le dimensioni ammesse dal tuo vettore e confronta capacità e peso.','Controlla qualità delle ruote, serrature e garanzia.'],
        'app-giochi'=>['Controlla sistema operativo, requisiti, fascia d’età e acquisti in-app.','Leggi la descrizione di permessi, aggiornamenti e modalità offline.'],
        'film-tv'=>['Controlla formato video, regione, lingua audio e sottotitoli.','Verifica se si tratta di edizione fisica, contenuto digitale o cofanetto.'],
        'musica'=>['Verifica supporto, edizione, numero di tracce e condizioni del prodotto.','Per vinili controlla formato, velocità e ristampa.'],
        'strumenti-musicali'=>['Scegli lo strumento in base al livello e all’utilizzo previsto.','Controlla accessori, alimentazione, connettori e necessità di accordatura.'],
        'ufficio'=>['Confronta dimensioni, capienza e consumabili compatibili.','Valuta ricariche e costo per pagina o utilizzo.'],
        'animali'=>['Verifica taglia, peso dell’animale, ingredienti e indicazioni del produttore.','Per accessori controlla materiale, lavabilità e resistenza.'],
        'scarpe-borse'=>['Confronta centimetri del piede o dimensioni utili della borsa.','Valuta materiali, chiusure, capacità e condizioni di reso.'],
        'software'=>['Verifica licenza, durata, numero di dispositivi e sistema operativo supportato.','Controlla se il prodotto è un codice digitale, un rinnovo o una nuova licenza.'],
        'fai-da-te'=>['Controlla potenza, accessori, materiali lavorabili e protezioni richieste.','Per batterie e utensili senza filo verifica compatibilità con la tua piattaforma.'],
        'orologi'=>['Verifica diametro, cinturino, impermeabilità dichiarata e tipo di movimento.','Confronta materiali del vetro, alimentazione e garanzia.'],
    ];
    return $tips[$slug] ?? ['Controlla compatibilità, caratteristiche essenziali e garanzia.','Confronta le alternative e leggi le specifiche del produttore prima di acquistare.'];
}
function df_portal_collection_advice(string $slug): array {
    $bySlug = [
        'natale'=>['Scegli i regali in base agli interessi del destinatario e verifica i tempi di consegna.','Per le decorazioni controlla dimensioni, materiali, sicurezza e modalità di utilizzo.'],
        'offerte-lampo'=>['Verifica il tempo residuo dell’offerta e la disponibilità effettiva al momento dell’acquisto.','Il risparmio conta meno se il prodotto non risponde a un’esigenza reale.'],
        'offerte-top'=>['Confronta il prezzo finale con le caratteristiche dei prodotti simili, non soltanto con quello barrato.','Controlla venditore, condizioni e garanzia.'],
        'coupon'=>['Controlla nella pagina prodotto se esiste un coupon e se deve essere attivato manualmente.','Verifica l’eventuale importo minimo e il prezzo finale al checkout.'],
        'prime-stellari'=>['Verifica se l’offerta richiede un’iscrizione Prime o condizioni particolari.','Controlla disponibilità, prezzo nel carrello e spedizione per il tuo indirizzo.'],
        'sotto-20'=>['Confronta il costo totale comprensivo di consegna, non soltanto il prezzo del prodotto.','Per accessori economici valuta quantità, compatibilità e qualità dei materiali.'],
        'sotto-50'=>['Confronta più modelli nella fascia e verifica cosa è incluso nella confezione.','Valuta ricambi e costi successivi per dispositivi e piccoli elettrodomestici.'],
        'sotto-100'=>['Considera durabilità, garanzia e possibilità di reso.','Non scegliere automaticamente il prodotto con lo sconto percentuale maggiore.'],
        'minimo-365'=>['Un minimo di prezzo storico va confrontato sulla stessa variante e per lo stesso venditore.','Verifica sulla pagina Amazon la finestra temporale e le condizioni dell’indicazione.'],
        'oltre-30'=>['Una percentuale alta non significa necessariamente il prezzo finale migliore.','Confronta prestazioni e prezzo corrente di alternative simili.'],
        'bellezza-30'=>['Controlla formato e prezzo per millilitro o unità, oltre al ribasso.','Leggi ingredienti e scadenza quando applicabile.'],
        'casa-25'=>['Verifica dimensioni, materiali e compatibilità con i tuoi spazi.','Per elettrodomestici controlla consumi e accessori inclusi.'],
        'tecnologia-25'=>['Confronta specifiche, generazione del prodotto e durata del supporto software.','Verifica porte, connettività e disponibilità di aggiornamenti.'],
        'giocattoli-30'=>['Controlla l’età consigliata e le avvertenze di sicurezza.','Valuta durata, materiali e possibilità di ricambio di batterie o accessori.'],
        'cura-persona-25'=>['Verifica ingredienti, quantità e compatibilità con le tue esigenze.','Confronta confezioni e costo per utilizzo.'],
        'regali-30'=>['Pensa a interessi e preferenze del destinatario prima dello sconto.','Verifica tempi di consegna, resi ed eventuali taglie.'],
        'top-informatica'=>['Controlla memoria, porte, processore e compatibilità dei componenti.','Confronta il prezzo con modelli della stessa generazione.'],
        'top-bellezza'=>['Verifica ingredienti, capacità e accessori inclusi.','Un kit grande non è sempre più conveniente del prodotto singolo.'],
        'top-casa'=>['Controlla dimensioni, materiali e consumi prima di scegliere.','Valuta pulizia, manutenzione e disponibilità dei ricambi.'],
        'top-giocattoli'=>['Controlla fascia d’età, contenuto della confezione e avvertenze.','Valuta durata, giochi ripetibili e utilizzo in sicurezza.'],
        'top-smartphone'=>['Confronta memoria, autonomia, qualità display e supporto software.','Controlla versione regionale, connettività e accessori inclusi.'],
        'top-cura-persona'=>['Leggi ingredienti, formato e avvertenze.','Confronta il prezzo per unità e le eventuali ricariche.'],
        'top-moda'=>['Controlla composizione, taglie e politica dei resi.','Prezzi e sconti possono variare tra le diverse misure.'],
        'top-sport'=>['Verifica taglia, materiali e tipo di allenamento a cui è destinato il prodotto.','Confronta sicurezza, durata e possibilità di regolazione.'],
        'top-tecnologia'=>['Verifica compatibilità e caratteristiche aggiornate, non soltanto la marca.','Confronta prodotti equivalenti per dotazione e assistenza.'],
        'top-videogiochi'=>['Controlla piattaforma, regione, formato e contenuti inclusi.','Verifica se servono abbonamenti o acquisti aggiuntivi.'],
        'top-fai-da-te'=>['Controlla potenza, materiali lavorabili e accessori.','Per utensili a batteria verifica batterie e caricabatteria inclusi.'],
        'top-homecinema'=>['Verifica formato video, ingressi, HDR, distanza di visione e dimensioni.','Per audio controlla compatibilità con TV e sistemi esistenti.'],
        'top-minimo-365'=>['Verifica che il confronto storico riguardi lo stesso modello e la stessa variante.','Controlla sulla pagina Amazon la disponibilità e il prezzo effettivo prima di acquistare.'],
    ];
    return $bySlug[$slug] ?? ['Confronta il prezzo corrente con le caratteristiche del prodotto.','Verifica sempre le condizioni specifiche della promozione.'];
}

/** Editorial copy is published only in the reviewed locale. Never call a
 * translation provider on a public request and never mix languages silently. */
function df_portal_rich_shopping_guide(string $kind, string $slug, string $locale): ?array {
    if ($locale !== 'it') return null;
    static $guides = null;
    if ($guides === null) {
        $raw = @file_get_contents(__DIR__ . '/portal-shopping-guide-rich-it.json');
        $guides = is_string($raw) ? json_decode($raw, true) : [];
        if (!is_array($guides)) $guides = [];
    }
    $entry = $guides[$kind][$slug] ?? null;
    return is_array($entry) && count($entry) === 5 && count(array_filter($entry, 'is_string')) === 5 ? $entry : null;
}
