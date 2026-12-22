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

## Cosa resta

La v3.7.46 stabilizza specifiche superfici e rifiniture Account ma **non** costituisce il restyling generale del sito. La macrofase 6 deve iniziare con inventario di token (colore, tipografia, spaziatura, componenti, icone, breakpoints), mockup distinto dalle superfici di produzione, approvazione, implementazione progressiva e verifica visiva/responsive/accessibile. Le librerie selezionate vanno motivate, mantenendo stile e compatibilità. Nessun asset di terzi va copiato senza provenienza autorizzata.

## Criteri di accettazione per modifiche UI

1. Ogni stato vuoto, errore, caricamento, record scaduto, prezzo non verificato e lingua è previsto.
2. Nessuna regressione su i18n, URL, interazioni precedentemente accettate o passaggi da preferito ad alert.
3. Controlli operabili da tastiera, testo comprensibile, CTA con azioni coerenti e label per sole icone.
4. Confronto desktop/mobile e, ove applicabile, parità con superfici Next esportate.
5. Mockup e feed sintetico non fanno promesse su prezzo o disponibilità reali.
