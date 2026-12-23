# Visione, requisiti e perimetro

## Problema e obiettivi

Il progetto sviluppa un punto di accesso web per la scoperta di prodotti e offerte, la comparazione tra mercati e la navigazione di contenuti editoriali. La qualità del servizio dipende dalla correttezza e dalla provenienza delle informazioni, dalla chiarezza della loro attualità e dalla fruizione su diversi dispositivi. Le integrazioni con fonti commerciali sono subordinate ai diritti d'uso e alle condizioni applicabili; l'identità di un prodotto non è una garanzia di prezzo o disponibilità correnti.

### Obiettivi di prodotto

- Navigazione pubblica: Home, ricerca, comparazione, offerte, categorie, collezioni, brand, schede prodotto, Blog, guide e Hub.
- Esperienza multilingue in sette lingue/mercati consolidati, senza attivare nuovi mercati solo perché presenti nelle risorse storiche.
- Account: preferiti e intenzioni di monitoraggio, gestione soglie e aggiornamento esplicito delle informazioni commerciali quando possibile.
- Amministrazione: controllo separato delle configurazioni e degli strumenti operativi, con accessi protetti e ruoli distinti.
- Interoperabilità: contratti e documentazione leggibili da altri client sulle risorse autorizzate.
- Qualità e sostenibilità: compatibilità con l'hosting scelto, budget operativo incrementale zero, manutenzione ripetibile, test e rollback.

### Requisiti non funzionali

| Qualità | Criterio |
|---|---|
| Compatibilità | Preservare URL, contratti pubblici, SEO, mercati/lingue, componenti grafici approvati e bridge |
| Affidabilità | Conservare gli intenti dell'utente indipendentemente da dati commerciali transitori; niente dati inventati |
| Sicurezza | Protezione dei confini tra pubblico, account e amministrazione; verifica input, scope, autorizzazione, revoca e CSRF secondo contesto |
| Privacy | Consenso e minimizzazione, scadenze, nessuna esposizione di dati reali in QA pubblica |
| Manutenibilità | Monolite modulare e responsabilità definite; modifiche cumulative, gate ripetibili con diff minimi |
| Portabilità | Frontend esportabile ove compatibile e backend PHP/MySQL sull'hosting; nessuna dipendenza runtime da Node implicita |
| Accessibilità | Interazioni tastiera, focus, stato esplicito, layout responsive e controlli distinguibili |
| Costo | Nessuna nuova spesa operativa autorizzata; se una funzione richiede budget o licenze non disponibili, fermarla e documentare il limite |

## Confini e non-obiettivi

Il perimetro approvato è quello dei [34 requisiti originari](../ROADMAP-APPROVATA-2026-12-16.md), con le successive decisioni registrate nella [roadmap](ROADMAP.md). Non include una nuova riscrittura del backend, un trasferimento automatico verso altre infrastrutture, app native, Deal Score, storico permanente dei prezzi o servizi a pagamento. Gift Finder è stato rimosso; le proposte di AI o benchmark storiche non costituiscono nuove funzionalità approvate.

Il portale non promette aggiornamenti in tempo reale, garanzia di prezzo, disponibilità o qualità delle offerte dei marketplace. Dati mancanti, scaduti o non verificati richiedono un'affordance onesta. Le notifiche e la sincronizzazione devono essere qualificate sulla base dei test reali disponibili.

## Percorsi funzionali e preservazione

Le funzionalità già sviluppate sono censite nel [registro di salvaguardia](REGISTRO-FUNZIONALITA.md). I percorsi principali sono discovery/ricerca → confronto → dettaglio → fonte commerciale; editoriale/Hub → navigazione; Account → preferito → eventuale soglia → aggiornamento/verifica → rimozione; Admin → configurazione/editorialità/diagnostica; contatti/Newsletter → consenso e revoca. Non sono nuovi requisiti ma casi di regressione per l'architettura ibrida e il frontend definitivo. La visione comprende anche [priorità, idee e vincoli](QUADRO-AVANZAMENTO.md) senza aggiunte implicite ai 34 ID.

## Deliverable

Il risultato finale previsto è un portale stabile, documentato e collaudato, insieme al corpus tecnico di progetto, cronologia release, decisioni, criteri di verifica e supporto alla riproducibilità. La documentazione pubblica è sufficiente a comprendere le scelte, non a riprodurre le implementazioni strategiche; il codice operativo e i backup rimangono distinti.
