# Prossimo intervento richiesto — pagina Offerte per categoria e Scelte rapide

**Aggiornamento operativo 28/12/2026, 13:29 CET:** preparazione distinta nell'attesa del collaudo Smart Search. Audit esatto .29, [proposta visuale/architetturale](PROPOSTA-OFFERTE-PER-CATEGORIA-2026-12-28.md) e mockup desktop/mobile consegnati all'owner; 7/7 indici categoria osservati in prefetch, 168/252 celle snapshot scontato, nessuna richiesta provider. Raccomandata pagina `/offerte/per-categoria/` con due modalità sotto Offerte; alternativa vista `/offerte/?vista=categorie`. Slug e composizione in attesa di approvazione, nessun codice o installazione modificati, nessuna release assegnata. Fase 7 continua e 34/64 invariati.

**26 dicembre 2026 ore 19:40 CET.** Input dell'owner per la prossima conversazione dopo la chiusura della fase di sviluppo sulla baseline v3.7.47.6. Questo è un requisito di prodotto e un piano preliminare, non una funzionalità implementata, non una nuova release e non una riapertura di 6.3 o di altri gate. La fase 7 collaudo complessivo resta distinta e pendente; riconciliare la sequenza con l'owner all'avvio.

## Obiettivo
Realizzare una pagina originale del portale che consenta di individuare rapidamente le offerte disponibili raggruppate per categoria, con card chiare e navigabili. Includere anche una sezione con le **Scelte rapide** (raccolte già presenti in homepage), preferibilmente un carosello/slide scorrevole, per facilitare l'esplorazione.

## Approccio preliminare (da validare prima di scrivere codice)
- Audit dell'attuale route /offerte/, della sezione Categorie, dei componenti product-card e dei servizi Catalogo/Snapshot/Brand. Proporre la posizione nel menu e uno slug coerente; evitare duplicazione SEO e mantenere compatibilità URL. Non decidere migrazioni o nuovi slug senza il riscontro del proprietario.
- Mockup originale e coerente con design DealFinder: gruppi con titolo categoria, piccolo insieme di card di offerte realmente disponibili e link "Vedi tutte" alla selezione esistente; valutare se una griglia di accesso per categoria e righe di prodotti siano preferibili. Conservare colori, tipografia, header, footer, spacing, immagini e card approvate. Non introdurre copia del layout o del codice di terzi.
- Sezione Scelte rapide: riutilizzare i dati, le label, i link e gli asset di DF già approvati in homepage, non replicare una nuova tassonomia; preferenza per una rail orizzontale accessibile, controlli tastiera/touch, layout responsive, riduzione movimento e link funzionanti. Non duplicare nuovi flussi commerciali.
- Fonte card: leggere snapshot/catalogo esistenti, con protezioni, TTL, disponibilità e credenziali invariati; nessuna chiamata Amazon supplementare per render/hover e nessuna offerta/prezzo inventati. Trattare stato vuoto/fallback e last-known separatamente; essere trasparenti sullo stato dei dati e sull'affiliazione.
- Conservare tutte le lingue/marketplace e SEO (canonical/hreflang, link, markup semantico), performance, anti-regressione Smart Search, Brand, homepage e Search/Compare. Niente grafici, provider o nuove dipendenze imposte. Test sintetici e passivi, poi installazione manuale di sola patch incrementale su autorizzazione.

## Stato
Richiesto; audit sorgenti esatti della baseline attuale .29 e mockup/proposta visuale completati. Attesa scelta esplicita owner prima dell'implementazione incrementale. Non associare una release fino a implementazione effettiva. Fonte autorevole [checkpoint accettato](../../checkpoints/v3.7.47.6/README.md) e [roadmap](ROADMAP.md).
