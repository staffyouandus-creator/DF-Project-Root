# DealFinder — Roadmap stabile v3.7.48.13, 30/12/2026

Stato: baseline ufficializzata dal proprietario; campione pubblico 9/9 pagine HTTP 200 v3.7.48.13, WebP Trends HTTP 200 con hash coincidente. Nessun nuovo sviluppo autorizzato prima della visione della roadmap e scelta dell'owner. Fasi storiche 1–7 e 6-bis chiuse nel perimetro originale, 34 requisiti/64 gate congelati; 24/24 attivi accettati (21 integralmente, 3 ridotti), 6 ridimensionati, 1 sospeso (5.3.4), 3 esclusi. Non confondere questi numeri con nuovi lavori.

| Ciclo | Stato | Evidenza e prossima azione |
|---|---|---|
| P0 Baseline | Accettato | 1749 file, freeze .48.13; versioni e hash verificati. |
| P1 Trends dati | Realizzato nel perimetro; monitoraggio | 29/12: 49/63 raccolte con prodotti, 190 tessere, 63/63 descrizioni in sette lingue. Ricondizionati 0/7 da verificare solo naturalmente; coupon volutamente editoriale. |
| P2 Smart Search | Accettato nel campione 29/12 | 7/7 × 24 parole native osservate naturalmente. Non forzare worker o refresh. |
| P3 SEO sul campo | Monitoraggio | GSC 04/01/2027 10 CET, CrUX 28/01/2027. Non duplicare automazioni. |
| P4 Non regressione | Processo permanente | Gate recenti passati nel perimetro; no certificazione totale o MySQL live. |
| P5 Continuità | Consolidamento | Pin privato, pacchetti e kit; rilascio manuale. |
| P6 Rich Push, Alert e Preferiti | Implementato e accettato nel perimetro | Preview prodotto, fallback e modifiche .48.2; owner conferma email/push arrivati con ritardo. Non inferire SLA. |
| P7 Mobile-first | In avanzamento | Audit e fondazione/header completati, Trends accettato; risultati, contrasto e collaudi più ampi da completare. |

## P7: sequenza di ripresa consigliata

1. **Completato — audit, fondazione e header.** Audit iniziale 19 pagine × 3 layout + axe, serie .48.3–.48.11. Navbar desktop/mobile unica, icone Lucide originali, layout form verticali, focus, branding restituito, CTA discreta, logotipo fluido.
2. **Completato — Trends e standard hero.** .48.12 hero canonica e H1 integrato; .48.13 tema plum originale e distinto. Audit 775 URL sitemap, 186 rappresentativi HTTP 200, 159 hero, 134 WebP univoci; 78 layout Chromium senza overflow globale nel replay. 450 controlli release, 28 Trends + 14 confronti. Minimi stimati Trends H1 7,93:1, descrizione 6,44:1, breadcrumb 9,24:1.
3. **Proposta P0 — contrasto hero.** Osservato nel campione audit: descrizione Offerte 2,75:1, Search 2,89, categoria Bellezza 2,93, Natale 2,97, Brand dettaglio 3,03/indice 3,14, Categorie indice 3,22. Rivedere overlay e gradienti ocean/citrus, garantendo testo normale ≥4,5:1 e testo grande ≥3:1. Verificare anche focus, breadcrumb, dark, orientamenti e sfondo sotto testo. Non scurire automaticamente il gradiente arancione CTA/account richiesto dal proprietario. Misure stimate, non certificazione WCAG. Presentare intervento prima del codice.
4. **P1 — Search/Compare risultati.** Audit su fixture e live passivo. Form già meglio ordinati, ma verificare filtri richiudibili, riepilogo/reset, autocomplete/accessibilità, loading/errori e card risultati con titolo lungo. Compare: preferire ibrido card per mobile e tabella desktop; mostrare mercato, prodotto, spedizione, totale, disponibilità, variante, venditore, aggiornamento. Nessuna alterazione ranking, prezzo, API o budget. Test semantic parity.
5. **P1 — catalogo e contenuti.** Brand: artwork dedicato e tema distintivo, Compare: tema teal distinto da Collezioni. Categorie, Offerte, Collezioni, scheda prodotto: titoli, prezzi e CTA, breadcrumb, liste, link contestuali. Guide/FAQ/blog: testo leggibile, semantica, focus, disclosure. Contatti, strumenti e Web App del portale: ergonomia e feedback form. Account accettato: solo regressioni comprovate. Hub ed estensioni esclusi.
6. **P2 — performance e dispositivi reali.** 91/159 hero senza srcset (campione, mediana 28,8 KiB, max 68,6 KiB); valutare varianti sui più pesanti, dimensioni e CLS, lazy load fuori viewport, rete lenta, bfcache, Lighthouse/CrUX senza false dichiarazioni, browser con riduzione movimento, zoom 200%, orientamento, screen reader/tastiera e test iOS/Android/Edge proprietario.
7. **Escluso — Hub/estensioni** e landing relative. Non uniformare al portale senza nuova decisione esplicita.

## Gate per aprire un nuovo intervento
Roadmap grafica mostrata; owner decide perimetro; osservazione pubblica passiva; baseline privata e asset hash; audit preciso del problema; obiettivo e criteri di accettazione; solo dopo code change. No nuova release in questo kit.
