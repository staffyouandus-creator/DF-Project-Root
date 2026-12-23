# Registro di salvaguardia delle funzionalità esistenti

Inventario funzionale ricostruito dal dossier storico e dalla baseline v3.7.46. Non è una nuova roadmap e non certifica la singola funzione in produzione. Lo scopo è rendere il collaudo trasversale e il futuro design system consapevoli del lavoro già svolto.

| Area / percorso | Funzionalità o decisione da conservare | Verifica di regressione minima |
|---|---|---|
| Global shell | Header e nav, footer comune, lingua e mercato, ricerca globale/autocomplete, responsive | URL storici, selezione locale/market indipendente, tastiera, mobile e desktop, fallback; non rinominare URL per spostamenti di moduli |
| Home / Hero | Campagne e creatività distinte, slider e controlli; titolo, descrizione e CTA in HTML, hero a tema, collezioni in evidenza | Autoplay e controlli manuali, layout mobile, contenuto approvato, no refresh provider per grafica; immagini proprie/diritti |
| Search / Compare | Query/ASIN, modalità ricerca/comparazione tra mercati, filtri, card e CTA, rating se disponibile, Smart Titles | Filtri (brand, categoria, budget), esatto identificatore, assenza/errore/record scaduto, valuta/market, niente duplicazione titolo, badge e CTA coerenti |
| Catalogo / discovery | Offerte, categorie, collezioni, Brand directory e prodotto, simili | Navigazione e metadata, brand con prodotti, occasioni supplementari pertinenti senza duplicati (homepage esclusa), conteggio aggregato delle selezioni visibili e coerente con paginazione primaria, totale dell’intera directory Brand nell’hero senza quantità inventata; rotazione Brand permanente con scoperta automatica dei marchi verificati, recupero contestuale delimitato e condiviso, nessuna acquisizione da GET o input arbitrario; durate separate e tetto dedicato configurabile da Admin, avvertenze Amazon e valori consigliati, hero directory a conteggio dinamico e hero marchio, indice alfabetico sticky dopo soglia (candidato, collaudo operativo pendente), stato vuoto/parziale, filtro, fallback PHP/Next e SEO |
| Scheda prodotto | Gallery, miniature verticali, zoom, lightbox, frecce e chiusura, azioni, breadcrumb, disponibilità e CTA | Tastiera e focus, layout mobile, attributi/diritti, CTA coerente, nessun prezzo o sconto inventato |
| Forward | Passaggi verso destinazione commerciale, URL pubblici preesistenti | Link ammesso, fallback e comportamento errore; configurazioni e dettagli commerciali restano privati |
| Blog, guide e contenuti | CMS, bozze, pianificazione, revisioni SEO, navigazione articoli/categorie; paginazione coerente, hero e copertine | Stato per articolo/lingua, immagini autorizzate, navigazione e metadati; UI in sette lingue non dimostra traduzione di ogni articolo |
| Hub e Contatti | Directory estensioni, contenuti informativi multilingue e contatto | Link autorizzati, localizzazione, consenso/validazione ove previsto; niente invii reali nei test |
| Newsletter | Iscrizione/revoca, deduplicazione, consenso, gestione/esportazione amministrativa | Idempotenza, revoca, errori, isolamento dati, controlli con fixture; nessuna newsletter reale necessaria |
| Account | Email/Google Sign-In, verifica e riautenticazione dove previsto, profilo, avatar, preferenze, locale, cronologia facoltativa, collezioni/brand seguiti | Login, sessione e logout, revoca/cancellazione controllata, persistenza preferenze e isolamento utenti, sette lingue; nessun claim di tutti i flussi E2E |
| Preferiti e Alert | Intento durevole, dati LKI temporanei, separazione suggerimenti/alert, soglia e rimozione in riga, aggiornamento esplicito, CTA verifica dalla fonte | Filtro Tutti, Raggiunti, In monitoraggio, Alert da configurare; salvataggio/rimozione e cuore, scadenze, stessa identità su mercati differenti, soglia su osservazione ammessa |
| PWA / Web Push | Worker per risorse proprie autorizzate, notifiche generiche con consenso e revoca; preferenza account persistente distinta dalle iscrizioni dei dispositivi | Nessuna navigazione commerciale offline implicita; ciclo sottoscrizione, consegna su client compatibile e click locale/market, recupero/rimozione; opt-out account revoca le iscrizioni, nuovo collegamento esplicito; migrazione eseguita e accettazione owner |
| Admin / Promotion Studio | Controlli protetti, dashboard/side navigation, configurazione, CMS, campagne e preview, toggles, strumenti quote/cache e diagnostica | Ruoli e accessi, no secret/log pubblici; preview non è deploy, controlli/raffinamenti preservati; uso solo locale o autorizzato |
| Interoperabilità | Documentazione e contratti pubblicabili | Schema/versione, scope e risorse ammesse; non aprire a terzi dati riservati |
| Trasversali | Sicurezza, SEO, accessibilità, prestazioni, osservabilità e rollback | Criteri [QA](QA-EVIDENZE.md) e frontend di [UI/UX](UI-UX.md); evidenze per versione e contesto |

Ritiro/sospensione: Gift Finder, Segnalazioni offerte e flusso coupon automatico conservano il loro storico, non sono percorsi da riattivare. Questo inventario non impone un nuovo sito, un nuovo modello AI o nuova tecnologia.

Fonti: [cronologia](CRONOLOGIA.md), [roadmap](ROADMAP.md), [checkpoint](../../checkpoints/v3.7.46/README.md), materiali di riferimento privati sanificati. Le prove storiche non attestano un nuovo collaudo di tutti i percorsi.


## Aggiornamento accettato 23 dicembre 2026

Brand: scoperta automatica e rotazione permanente, acquisizione contestuale quando ammessa, alternative esatte e deduplicate, totali verificabili, hero localizzati, indice sticky dopo soglia, badge Segui e confronto rifiniti; owner conferma tutto alle 19:13 CET. Non promettere refresh per ogni visita. Durata Brand separata dalla globale; valore test oltre massimo di cache Amazon non va usato sui contenuti coperti in produzione. Admin Center prossimo intervento secondo [piano Admin Center](PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md); nessuna funzionalità rimossa o nuova già attribuita.
