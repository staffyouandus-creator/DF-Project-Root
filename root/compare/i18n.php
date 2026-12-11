<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
$it=[
 'priceObservedAt'=>'Rilevato', 'priceTimeUnknown'=>'Ora della rilevazione non disponibile', 'priceMayChange'=>'Il prezzo potrebbe essere aumentato dall’ultimo aggiornamento.',
 'fullPriceDisclaimer'=>'Prezzi e disponibilità si riferiscono alla data e all’ora indicate, quando disponibili, e possono cambiare. Fa fede quanto mostrato su Amazon al momento dell’acquisto. Un prezzo prodotto non include necessariamente spedizione, coupon o imposte: il costo finale dipende dall’offerta e dalla destinazione. Verifica i dati sul marketplace prima di acquistare.',
 'privacyLink'=>'Informativa sulla privacy', 'guideLink'=>'Guide agli acquisti', 'independence'=>'DealFinder è indipendente: non è gestito, sponsorizzato o approvato da Amazon.',
 'insightCta'=>'VEDI',
 'insightCtaAria'=>'Apri l’offerta su Amazon',
 'couponInline'=>'Coupon verificato',

 'bestPriceBadge'=>'Miglior prezzo', 'bestTotalBadge'=>'Miglior totale', 'rowOpenOffer'=>'Apri l’offerta su Amazon',
 'otherStoresLabel'=>'Cerca anche su',
 'fxUnavailable'=>'Cambio in € non disponibile',
 'priceUpdated'=>'Prezzi rilevati', 'priceMayChange'=>'Prezzi e disponibilità possono cambiare.',
 'fxReference'=>'Cambio BCE del',
 'fxIndicative'=>'Tasso di riferimento, importo effettivo al pagamento variabile',

 'compareCta'=>'Confronta prezzi',
 'shippingHeader'=>'Spedizione', 'totalHeader'=>'Totale',
 'shippingUnknown'=>'Al checkout', 'totalUnknown'=>'Al checkout',
 'totalUnknownMessage'=>'Prezzi e spedizioni non disponibili per il confronto automatico. Verifica sui marketplace.',
 'totalNotice'=>'Prezzi convertiti in euro al tasso BCE. Ordine per prezzo del prodotto quando manca la spedizione; totale finale al checkout Amazon.',
 'viewReviews'=>'Recensioni su Amazon ↗', 'unknownProduct'=>'Prodotto da verificare',
 'bestVerifiedLink'=>'Apri l’offerta con costo totale verificato minore su Amazon',
 'bestProductPriceLink'=>'Apri il prezzo prodotto più basso in €; la spedizione è esclusa e si verifica su Amazon',
 'originLink'=>'Apri su Amazon; confronto dei costi incompleto',

 'noRatings'=>'Valutazioni non disponibili',
 'noImage'=>'Immagine non disponibile',
 'galleryTitle'=>'Risultati della ricerca: confronto per ogni prodotto',
 'galleryNote'=>'Ogni card rappresenta un ASIN del catalogo originale. Le ricerche negli altri Paesi sono indicazioni da verificare: modelli, colori e condizioni possono differire. Prezzi live solo se autorizzati.',
 'galleryPending'=>'Nessun prodotto del catalogo disponibile. Verifica l’accesso SearchItems per il marketplace scelto.',
 'autocompleteLabel'=>'Suggerimenti di ricerca',
 'catalogChecking'=>'Cerco i prodotti per mostrarti tutte le card…',
 'catalogUnavailable'=>'Il catalogo automatico non è configurato per questa ricerca. Puoi cercare sul marketplace oppure usare un ASIN.',
 'notVerified'=>'Prezzo non verificato',
 'checkAsin'=>'Cerca questo ASIN',
 'batchHeading'=>'Prezzi per singolo prodotto',
 'sameAsinNote'=>'Confronto riservato allo stesso ASIN: l’equivalenza di varianti tra marketplace non è garantita.',
 'priceDisclaimerTime'=>'Prezzi aggiornati alla richiesta, soggetti a modifica. Fanno fede prezzo e disponibilità comunicati da Amazon al checkout.',
 'title'=>'Confronta i prodotti tra i marketplace Amazon',
 'tagline'=>'COMPARATORE PREZZI','heading'=>'Confronta un prodotto tra i vari marketplace europei di Amazon',
 'lead'=>'Cerca per nome, ASIN o URL Amazon. Ogni marketplace viene controllato separatamente: prezzi e identità del prodotto compaiono soltanto quando sono verificati da dati autorizzati.',
 'back'=>'Torna alla ricerca avanzata','input'=>'Nome prodotto, ASIN o URL Amazon','placeholder'=>'iPhone 17, 256 GB oppure B0GFN72RL1','submit'=>'Mostra confronto','marketLabel'=>'Marketplace','productLabel'=>'Prodotto richiesto','asinLabel'=>'Codice ASIN','keywordLabel'=>'Ricerca per parole chiave','unverified'=>'Non verificato','lookupHint'=>'Il codice ASIN è stato riconosciuto, ma non dimostra che lo stesso modello sia presente in tutti i marketplace.',
 'keywordHint'=>'I marketplace aprono ricerche per parole chiave: modelli, capacità, colori e condizioni possono differire. Prima di confrontare i prezzi, seleziona un prodotto preciso.',
 'tableTitle'=>'Marketplace a confronto','store'=>'Marketplace','price'=>'Prezzo','state'=>'Stato','action'=>'Verifica sul marketplace',
 'manual'=>'Da verificare','searchStore'=>'Cerca su Amazon','viewProduct'=>'Vedi prodotto','unavailable'=>'Non disponibile','disabled'=>'Confronto live non configurato','busy'=>'Caricamento dei dati verificabili…','seeOffers'=>'Verifica prezzi correnti','searchCandidates'=>'Trova prodotti tramite catalogo','candidateTitle'=>'Risultati candidati per la ricerca','candidateNote'=>'Seleziona solo il modello e la variante corretti. I risultati non garantiscono la corrispondenza tra Paesi.',
 'choose'=>'Seleziona ASIN','noCandidates'=>'Non è disponibile un catalogo prodotti per questa ricerca. Usa un ASIN oppure verifica manualmente sui marketplace.',
 'noPrices'=>'Nessun prezzo live è attualmente verificato. Usa i link ufficiali per controllare le offerte nello store; la presenza dell’ASIN negli altri Paesi non è confermata.',
 'delivery'=>'Prezzi prodotto e spedizione non sono equivalenti: costo consegnato, tasse, disponibilità e varianti vanno verificati direttamente su Amazon.',
 'apiDenied'=>'Il confronto automatico non è attivato o non è autorizzato per gli store selezionati. Nessun prezzo è stato inventato.',
 'apiError'=>'Dati temporaneamente non disponibili. Verifica direttamente su Amazon.',
 'asinInvalid'=>'Il link non è un URL prodotto Amazon supportato. Usa un ASIN di 10 caratteri oppure un link diretto /dp/ASIN.',
 'rateLimit'=>'Limite temporaneo di richieste: riprova più tardi.',
 'catalog'=>'Fonte: Creators API, quando abilitata','manualSource'=>'Ricerca manuale sul marketplace','affiliate'=>'Link a pagamento. In qualità di Affiliato Amazon io ricevo un guadagno dagli acquisti idonei.',
 'language'=>'Lingua','update'=>'Dato ottenuto in questa sessione','how'=>'Come funziona la tabella','howText'=>'Il totale confrontabile richiede prezzo del prodotto, spedizione verificata e valuta omogenea. In assenza di questi dati, utilizza i collegamenti ai singoli marketplace e verifica su Amazon.',
 'statusAvailable'=>'Prezzo corrente API','statusNotAvailable'=>'Prodotto non restituito','statusTemp'=>'Verifica temporaneamente non disponibile','statusDenied'=>'Store non autorizzato','statusBudget'=>'Limite locale raggiunto','kindKeyword'=>'Ricerca libera','kindAsin'=>'Prodotto per ASIN','queryEmpty'=>'Inserisci un termine di ricerca, ASIN o URL.'
];
$translations = [
 'it'=>$it,
 'en'=>array_replace($it,[
 'priceObservedAt'=>'Observed', 'priceTimeUnknown'=>'Price observation time unavailable', 'priceMayChange'=>'Prices may have increased since the last update.', 'fullPriceDisclaimer'=>'Prices and availability are accurate as of the indicated time where known, and may change. The information shown on Amazon at the time of purchase applies. Product prices may exclude delivery, coupons and import charges. The final total depends on the offer and destination.', 'privacyLink'=>'Privacy policy', 'guideLink'=>'Shopping guides', 'independence'=>'DealFinder is independent and is not operated, sponsored or endorsed by Amazon.',
 'insightCta'=>'VIEW', 'insightCtaAria'=>'Open offer on Amazon', 'couponInline'=>'Verified coupon',

 'otherStoresLabel'=>'Also search on', 'bestPriceBadge'=>'Best price', 'bestTotalBadge'=>'Best total', 'rowOpenOffer'=>'Open offer on Amazon',
 'fxUnavailable'=>'EUR exchange unavailable', 'priceUpdated'=>'Prices checked', 'priceMayChange'=>'Prices and availability may change.', 'fxReference'=>'ECB exchange rate as of', 'fxIndicative'=>'Reference rate only; checkout amount may differ',
 'compareCta'=>'Compare prices', 'shippingHeader'=>'Shipping', 'totalHeader'=>'Total',
 'shippingUnknown'=>'At checkout','totalUnknown'=>'At checkout',
 'totalUnknownMessage'=>'Automatic prices and shipping totals are not available. Check each marketplace.',
 'totalNotice'=>'Prices converted to EUR at ECB reference rates. Sorted by item price if delivery is unknown; final total at Amazon checkout.',
 'viewReviews'=>'Reviews on Amazon ↗', 'unknownProduct'=>'Product to verify',
 'bestVerifiedLink'=>'Open lowest verified total on Amazon',
 'bestProductPriceLink'=>'Open lowest product price in EUR; shipping excluded', 'originLink'=>'Open Amazon; total price comparison incomplete',

 'noRatings'=>'Ratings unavailable', 'noImage'=>'Image unavailable',
 'galleryTitle'=>'Search results: comparison for every product',
 'galleryNote'=>'Every card refers to a source-market ASIN. Other markets need verification: models and variants can differ. Live prices only where permitted.',
 'galleryPending'=>'No catalog results available. Verify SearchItems access for this marketplace.',
 'autocompleteLabel'=>'Search suggestions',
 'catalogChecking'=>'Finding products for the comparison cards…',
 'catalogUnavailable'=>'Automatic product catalog not configured. Search on Amazon or use an ASIN.',
 'notVerified'=>'Price not verified',
 'checkAsin'=>'Search this ASIN',
 'batchHeading'=>'Prices for this product',
 'sameAsinNote'=>'Same ASIN only: equivalent variants across countries are not guaranteed.',

 'title'=>'Compare Amazon products across marketplaces','tagline'=>'Price comparison','heading'=>'Compare a product across Amazon’s European marketplaces','lead'=>'Search by name, ASIN or Amazon URL. Product identity and prices are shown only when verified by permitted catalog data.', 'back'=>'Back to advanced search', 'input'=>'Product name, ASIN or Amazon URL', 'placeholder'=>'iPhone 17, 256GB or B0GFN72RL1','submit'=>'Show comparison','marketLabel'=>'Marketplace','productLabel'=>'Requested product','asinLabel'=>'ASIN','keywordLabel'=>'Keyword search','unverified'=>'Not verified','lookupHint'=>'An ASIN was recognized, but this does not prove that an identical variant exists in every marketplace.', 'keywordHint'=>'Keyword searches may include different models, capacities, colors and conditions. Select an exact item before comparing prices.','tableTitle'=>'Marketplace comparison','store'=>'Marketplace','price'=>'Price','state'=>'Status','action'=>'Check marketplace','manual'=>'Unverified','searchStore'=>'Search on Amazon','viewProduct'=>'View item','unavailable'=>'Not available','disabled'=>'Live comparison not enabled','busy'=>'Loading permitted data…','seeOffers'=>'Check current prices','searchCandidates'=>'Find catalog products','candidateTitle'=>'Possible matching products','candidateNote'=>'Choose the exact model and variant. Results do not guarantee a match across countries.','choose'=>'Select ASIN','noCandidates'=>'No authorized product catalog is available for this search. Use an ASIN or check marketplaces directly.','noPrices'=>'No live prices are currently verified. Check the linked marketplaces directly; cross-country product identity has not been confirmed.','delivery'=>'Product price is not delivered price. Check shipping, taxes, availability and variants on Amazon.','apiDenied'=>'Automatic comparison is disabled or not authorized for the selected stores. No prices have been invented.','apiError'=>'Data temporarily unavailable. Please check on Amazon.','asinInvalid'=>'Unsupported URL. Use a 10-character ASIN or a direct Amazon /dp/ASIN link.','rateLimit'=>'Request limit reached. Try again later.','catalog'=>'Source: Creators API, where enabled','manualSource'=>'Manual marketplace search','affiliate'=>'Paid link. As an Amazon Associate I earn from qualifying purchases.','language'=>'Language','update'=>'Retrieved during this session','how'=>'How to read this table','howText'=>'“Search on Amazon” opens a marketplace search, not proof of an identical product. Only authorized API results can show prices.','statusAvailable'=>'Current API price','statusNotAvailable'=>'Product not returned','statusTemp'=>'Temporarily unavailable','statusDenied'=>'Marketplace not authorized','statusBudget'=>'Local quota reached','kindKeyword'=>'Keyword search','kindAsin'=>'Product by ASIN','queryEmpty'=>'Enter a product name, ASIN or URL.'
 ]),
 'de'=>array_replace($it,['tagline'=>'Preisvergleich','priceObservedAt'=>'Erfasst', 'priceTimeUnknown'=>'Zeitpunkt der Preisermittlung unbekannt', 'priceMayChange'=>'Der Preis kann seit der letzten Aktualisierung gestiegen sein.', 'fullPriceDisclaimer'=>'Preise und Verfügbarkeit gelten zum angegebenen Zeitpunkt, sofern bekannt, und können sich ändern. Maßgeblich sind die Angaben von Amazon zum Kaufzeitpunkt. Produktpreise können Versand, Coupons und Importkosten ausschließen. Der Endbetrag hängt vom Angebot und Lieferland ab.', 'privacyLink'=>'Datenschutzerklärung', 'guideLink'=>'Einkaufsratgeber', 'independence'=>'DealFinder ist unabhängig und wird nicht von Amazon betrieben oder unterstützt.', 'heading'=>'Vergleiche ein Produkt auf den europäischen Amazon-Marktplätzen','back'=>'Zur erweiterten Suche','lead'=>'Suche mit Produktname, ASIN oder Amazon-URL. Preise werden nur mit erlaubten, geprüften Daten gezeigt.','input'=>'Produktname, ASIN oder Amazon-URL','submit'=>'Vergleich anzeigen','tableTitle'=>'Marktplätze im Vergleich','store'=>'Marktplatz','price'=>'Preis','state'=>'Status','action'=>'Auf Marktplatz prüfen','manual'=>'Nicht überprüft','searchStore'=>'Auf Amazon suchen','viewProduct'=>'Produkt ansehen','seeOffers'=>'Aktuelle Preise prüfen','searchCandidates'=>'Produkte im Katalog suchen','choose'=>'ASIN wählen','unverified'=>'Nicht überprüft','apiDenied'=>'Der automatische Vergleich ist nicht aktiviert oder nicht autorisiert. Keine Preise werden erfunden.','noPrices'=>'Keine bestätigten Live-Preise vorhanden. Prüfe die Angebote direkt auf Amazon.','delivery'=>'Versand, Steuern, Verfügbarkeit und Varianten bitte direkt bei Amazon prüfen.','affiliate'=>'Bezahlter Link. Als Amazon-Partner verdiene ich an qualifizierten Verkäufen.','queryEmpty'=>'Bitte Produktname, ASIN oder URL eingeben.']),
 'es'=>array_replace($it,['tagline'=>'Comparador de precios','priceObservedAt'=>'Consultado', 'priceTimeUnknown'=>'Hora de consulta no disponible', 'priceMayChange'=>'El precio puede haber aumentado desde la última actualización.', 'fullPriceDisclaimer'=>'Los precios y la disponibilidad corresponden a la fecha indicada, cuando se conoce, y pueden cambiar. Se aplica el precio mostrado por Amazon en el momento de compra. El precio del producto puede excluir envío, cupones e impuestos; el total final depende de la oferta y del destino.', 'privacyLink'=>'Política de privacidad', 'guideLink'=>'Guías de compra', 'independence'=>'DealFinder es independiente; Amazon no lo gestiona ni patrocina.', 'heading'=>'Compara un producto entre los marketplaces europeos de Amazon','back'=>'Volver a la búsqueda avanzada','lead'=>'Busca por nombre, ASIN o URL Amazon. Solo mostramos precios verificados con datos autorizados.','input'=>'Producto, ASIN o URL de Amazon','submit'=>'Mostrar comparación','tableTitle'=>'Comparación de marketplaces','store'=>'Marketplace','price'=>'Precio','state'=>'Estado','action'=>'Verificar en la tienda','manual'=>'Sin verificar','searchStore'=>'Buscar en Amazon','viewProduct'=>'Ver producto','seeOffers'=>'Consultar precios actuales','searchCandidates'=>'Buscar productos de catálogo','choose'=>'Seleccionar ASIN','unverified'=>'Sin verificar','apiDenied'=>'La comparación automática está desactivada o no autorizada. No se inventan precios.','noPrices'=>'No hay precios verificados. Comprueba los resultados directamente en Amazon.','delivery'=>'Verifica envío, impuestos, disponibilidad y variantes directamente en Amazon.','affiliate'=>'Enlace remunerado. Como Afiliado de Amazon, recibo ingresos por las compras adscritas.','queryEmpty'=>'Introduce un producto, ASIN o URL.']),
 'fr'=>array_replace($it,['tagline'=>'Comparateur de prix','priceObservedAt'=>'Relevé', 'priceTimeUnknown'=>'Heure du relevé inconnue', 'priceMayChange'=>'Le prix peut avoir augmenté depuis sa dernière mise à jour.', 'fullPriceDisclaimer'=>'Les prix et disponibilités sont ceux de la date indiquée, lorsqu’elle est connue, et peuvent changer. Les informations d’Amazon au moment de l’achat prévalent. Le prix peut exclure la livraison, les coupons et les taxes; le total dépend de l’offre et de la destination.', 'privacyLink'=>'Confidentialité', 'guideLink'=>'Guides d’achat', 'independence'=>'DealFinder est indépendant et n’est ni exploité ni parrainé par Amazon.', 'heading'=>'Comparez un produit sur les marketplaces européens d’Amazon','back'=>'Retour à la recherche avancée','lead'=>'Recherchez par nom, ASIN ou URL Amazon. Les prix ne sont affichés que s’ils proviennent de données autorisées et vérifiées.','input'=>'Produit, ASIN ou URL Amazon','submit'=>'Afficher la comparaison','tableTitle'=>'Comparaison des places de marché','store'=>'Place de marché','price'=>'Prix','state'=>'État','action'=>'Vérifier sur le site','manual'=>'Non vérifié','searchStore'=>'Rechercher sur Amazon','viewProduct'=>'Voir le produit','seeOffers'=>'Vérifier les prix actuels','searchCandidates'=>'Chercher des produits du catalogue','choose'=>'Choisir l’ASIN','unverified'=>'Non vérifié','apiDenied'=>'La comparaison automatique est désactivée ou non autorisée. Aucun prix n’est inventé.','noPrices'=>'Aucun prix en direct vérifié. Consultez directement Amazon.','delivery'=>'Vérifiez la livraison, les taxes, la disponibilité et les variantes directement sur Amazon.','affiliate'=>'Lien rémunéré. En tant que Partenaire Amazon, je réalise un bénéfice sur les achats remplissant les conditions requises.','queryEmpty'=>'Saisissez un produit, ASIN ou URL.'])
];
$extra = require __DIR__.'/i18n-extra.php';
foreach ($extra as $lang=>$terms) {
    if (isset($translations[$lang])) $translations[$lang] = array_replace($translations[$lang],$terms);
}
foreach ((require __DIR__.'/i18n-nl-pl.php') as $compareLang=>$terms) {
    $translations[$compareLang] = array_replace($translations['en'], $terms);
}
return $translations;
