# Proposta — Offerte per categoria e Scelte rapide

**Aggiornamento operativo 28/12/2026, 14:30 CET — v3.7.47.30 candidata, patch consegnata:** dopo accettazione fase 7 sulla .29 alle 14:20, versione incrementale separata per /offerte/cat/ approvata. 19 sostituzioni + 4 aggiunte, nessuna cancellazione; 1.756 sorgenti, 71.607.585 byte. 648 PHP lint 8.0.30, 528 export Next reali (462 route/66 componenti), 462/462 gate e main/SEO con sola eccezione tab approvato, 105 confronti pagina/lingua e 700 SRI, 294 route/filtro, 56 responsive senza overflow/errori JS, 28 axe main senza violazioni rilevate (3108 nodi incompleti da verificare manualmente). [QA aggregata](https://github.com/staffyouandus-creator/DF-Project-QA/blob/096b97ac798651812383dd108bb1c2e3870eef63/evidence/2026-12-28-v374730-offers-cat-candidate-aggregate.json). ZIP patch e rollback Windows/DOS byte-esatti verificati; nessuna modifica DB/cache/Worker/provider/quote; noindex pilot fuori sitemap, nessuna nuova acquisizione. Owner deve installare manualmente solo la patch sulla .29, nessun file da eliminare. Installazione e collaudo live/accettazione pilot pendenti; .29 rimane installata e accettata. 34/64 invariati; fase 7 chiusa.

**28/12/2026, audit preliminare su v3.7.47.29.** Preparazione separata dal collaudo fase 7, pagina e layout approvati dall’owner alle 13:39 CET, slug modificato in `/offerte/cat/` alle 13:41 CET. Sviluppo isolato dalla .29; nessuna distribuzione o pubblicazione prima del collaudo e della chiusura fase 7.

## Raccomandazione
Nuova pagina **/offerte/cat/** con selettore a due modalità nella famiglia Offerte: Top offerte (attuale /offerte/) e Per categoria. Nessun nuovo elemento nella navbar principale. Decisione definitiva owner: pagina separata con slug breve `/offerte/cat/`. /categorie/ mantiene ricerca per reparto (anche prodotti senza sconto verificato); /trends/ mantiene le nove raccolte e relative evidenze. Questa pagina deve essere distinta: solo sconti verificati, raggruppati per categoria, non duplicare le pagine esistenti.

## Composizione del mockup
- Header/footer/hero già approvati e gerarchia esistente. Selettore Top offerte / Per categoria.
- Rail Scelte rapide con nove immagini, label, link, CTA Trends e semantica già approvati. Nessuna duplicazione dei dati o nuove raccolte.
- Navigatore per tutte le 36 categorie (chip/modalità "Mostra tutte") ed anteprima delle categorie con prodotti qualificati. Fino a 4 card per gruppo, 48 card iniziali al massimo (proposta: 12 righe × 4, coerente con limite della pagina Offerte), deroga solo approvata; le categorie rimanenti restano raggiungibili dal navigatore. Mobile due card per riga o rail touch secondo prova UX.
- Un gruppo senza sconto verificato non mostra falsi prezzi/sconti: stato «Nessuno sconto verificato disponibile», collegamento «Apri categoria» esistente. Dire chiaramente che la pagina Categorie può mostrare anche prodotti senza ribasso. Non aggiungere un nuovo flusso di acquisizione.
- Mockup originale offline: card/esempi privi di prezzi e offerte reali. Nessun collegamento commerciale attivo, nessuna pubblicazione. Due immagini desktop/mobile condivise privatamente con l'owner.

## Audit codice .29
- `PortalController.php`: /offerte/ già serve Top offerte; route separate categorie/collezioni, no nuova route implicita.
- `portal-catalog.php`: ramo Offerte usa massimo 50 card prodotto, alternative separate e hero/SEO Next; non cambiare il ramo esistente senza necessità.
- `portal-home.php`: helper `df_portal_render_quick_choices` riutilizzabile, dati `quick-links.php`, builder canonico `df_portal_quick_collection_href`, card Next già disponibili. Script `portal-quick-v1` condizionato Home dopo 6-bis: abilitarlo esclusivamente dove la rail esiste, senza riaggiungerlo alle altre route. NL/PL Home ha fallback quick EN; nuove label da localizzare esplicitamente con testi esistenti (Trends IT/EN/DE/FR/ES/NL/PL) e prova anti-regressione Home.
- `DF_PortalCollectionShowcase::collectCategories`: osservazione batched, stessa authority/read-only, 36 slug canonici, guardie 120 percorsi/8 MiB/2s, nessun refresh/LKI/pubblicazione/provider. Tiers primary/alternatives/available; la nuova vista usa esclusivamente offerte con sconto valido, stesso marketplace, valuta, prezzo, freschezza, provenienza; filtro soglia min risparmio già configurata e deduplica ASIN preservando competenza categoria. Non chiamare 36 volte il lettore commerciale. Budget di osservazione invariato. User-facing order e cardinalità sono da validare; fallback/editoriale non è offerta reale.
- `PortalI18nSeo.php`: allowlist di percorsi e sitemap esplicite; se scelta nuova route, aggiungere percorso/metadata/sitelinks/hreflang 7 lingue, con stato noindex in eventuale pilot e pubblicazione solo dopo collaudo. Nessun cambio a URL esistenti.
- PHP 8.0.30; riuso card/accessibilità esistente, desktop/mobile/dark, rendering PHP fallback e Next reali solo se implementato; fingerprint manifest: almeno rigenerazione dei 462 percorsi e nuovi frammenti realmente coinvolti. Nessuna manipolazione dati o soglie.

## Disponibilità osservabile oggi (prefetch passivo; 36 categorie per mercato)
| Mercato | Categorie con snapshot scontato | Senza sconto verificato | Editoriali |
|---|---:|---:|---:|
| IT | 30 | 4 | 2 |
| UK | 33 | 3 | 0 |
| DE | 29 | 4 | 3 |
| FR | 28 | 4 | 4 |
| ES | 28 | 1 | 7 |
| NL | 18 | 2 | 16 |
| PL | 2 | 16 | 18 |
| Totale | 168 | 34 | 50 |

Riguarda l'indice Categorie esistente, non una promessa di copertura della nuova pagina: soglia min saving, deduplica e dinamica degli snapshot possono abbassare il numero di card. Tutti i 7 URL HTTP200; nessuna interrogazione provider, nessun payload commerciale pubblicato. Il caso PL rende essenziale un fallback onesto, non compensare con offerte di altri mercati.

## Test prima di qualsiasi consegna
Validazione slug sconosciuti/noindex/canonical/hreflang, 7×36 filtri, 7 mercati e varianti di stato (nessun dato, parziale, scadenza, duplicati e valuta errata), prova limiti in memoria e nessuna chiamata provider, versionamento Next realmente rigenerato, UI desktop/tablet/mobile, tastiera/focus/contrast/dark e parità Top offerte/Trends/Categorie/Home/Search/Compare, ZIP Windows e rollback esatto. Non assegnata versione installabile. Implementazione su copia isolata autorizzata; consegna subordinata alla conclusione tecnica della fase 7.

## Esito dello sviluppo isolato — 28/12/2026, 14:02 CET
Slug definitivo owner `/offerte/cat/`. Candidato preliminare implementato su copia della .29, nessuna nuova versione installabile. [Risultati QA offline](https://github.com/staffyouandus-creator/DF-Project-QA/blob/67f45ea790c3234ed7873befda5c1043d227351f/evidence/2026-12-28-offers-cat-isolated-candidate-aggregate.json): 294 casi route, 462 gate e parità, 66 componenti statici (2 nuovi), 105 confronti main/SEO/asset, 56 responsive con 0 overflow/0 errori JS, 28 axe main con 0 violazioni rilevate e 3108 nodi incompleti (non certificazione). Panoramica solo gruppi qualificati, i 36 filtri consentono anche stati vuoti singoli. Nessuna cancellazione; 18 sostituzioni/4 aggiunte source-only. Pilot noindex fuori sitemap; nessun upload, richiesta Amazon o modifica produzione. Attendere esito Smart Search naturale e accettazione fase 7 prima di assegnare versione, impacchettare e consegnare.
