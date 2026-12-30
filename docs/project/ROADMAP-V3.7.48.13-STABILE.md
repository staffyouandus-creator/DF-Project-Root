# DealFinder — Roadmap stabile v3.7.48.13, 30/12/2026

Stato: baseline ufficializzata dal proprietario; campione pubblico 9/9 pagine HTTP 200 v3.7.48.13, WebP Trends HTTP 200 con hash coincidente. Nessun nuovo sviluppo autorizzato prima della visione della roadmap e scelta dell'owner. Fasi storiche 1–7 e 6-bis chiuse nel perimetro originale, 34 requisiti/64 gate congelati; 24/24 attivi accettati (21 integralmente, 3 ridotti), 6 ridimensionati, 1 sospeso (5.3.4), 3 esclusi. Non confondere questi numeri con nuovi lavori.


## Cruscotto corrente — ciclo v3.7.48

> ✅ **v3.7.48.13 STABILE** · 30/12/2026, accettata alle 16:09 CET · 9/9 pagine pubbliche verificate · 450 controlli release superati.
>
> ✅ **24/24 requisiti storici attivi accettati** (100% nel perimetro storico approvato; 34 requisiti originari / 64 gate). Il nuovo ciclo P7 è distinto e non modifica quella matrice.

| Ambito | Avanzamento | Stato attuale |
|---|---|---|
| Fasi storiche 1–7 e 6-bis | 🟩🟩🟩🟩🟩🟩🟩🟩🟩🟩 **100%** dei requisiti attivi | ✅ **Concluse nel perimetro accettato** |
| P0 — Baseline stabile | 🟩 **Accettata** | ✅ v3.7.48.13 · sorgente esatto, 1.749 file |
| P1 — Trends / copertura dati | 🟨 **Monitoraggio** | 49/63 raccolte con prodotti (29/12); residuo Ricondizionati, coupon editoriali |
| P2 — Smart Search | 🟩 **Accettata nel campione** | ✅ 7/7 × 24 keyword native osservate (29/12) |
| P3 — SEO / performance sul campo | 🟨 **Monitoraggio** | GSC 04/01/2027 · CrUX 28/01/2027 |
| P4 — Non regressione | 🔁 **Permanente** | Gate pertinenti da ripetere a ogni release |
| P5 — Rilascio e continuità | 🟩 **Accettata** | ✅ Checkpoint Git, patch, rollback e kit consegnati |
| P6 — Web Push, Alert e Preferiti | 🟩 **Accettata nel perimetro** | ✅ v3.7.48.2; monitorare eventuali ritardi |
| P7 — Trasformazione mobile-first | 🟩🟩⬜⬜⬜⬜ **2/6 tappe concluse** | 🚧 1 proposta prioritaria, 3 da avviare · Hub escluso |

### P7 — Avanzamento per tappa

**🟩🟩⬜⬜⬜⬜ 2/6 (33%)** — 4 tappe aperte; conteggio delle tappe descritte, non stima delle ore, dei gate storici o della percentuale complessiva del progetto.

| Tappa | Avanzamento | Release effettiva / priorità |
|---|---|---|
| ✅ **A — Audit e fondazione mobile** | 🟩🟩🟩🟩🟩🟩🟩🟩🟩🟩 **Conclusa** | v3.7.48.3–.48.11 |
| ✅ **B — Coerenza visiva e Trends** | 🟩🟩🟩🟩🟩🟩🟩🟩🟩🟩 **Conclusa** | v3.7.48.12–.48.13 |
| ○ C — Contrasto delle hero | ⬜⬜⬜⬜⬜⬜⬜⬜⬜⬜ **Proposta da approvare** | **P0 — prossima priorità consigliata** |
| ○ D — Risultati Search e Compare | ⬜⬜⬜⬜⬜⬜⬜⬜⬜⬜ **Da avviare** | P1 |
| ○ E — Catalogo, contenuti e strumenti | ⬜⬜⬜⬜⬜⬜⬜⬜⬜⬜ **Da avviare** | P1 |
| ○ F — Performance e dispositivi reali | ⬜⬜⬜⬜⬜⬜⬜⬜⬜⬜ **Da avviare** | P2 |
| ❌ *Hub ed estensioni* | **Esclusi dal calcolo** | Fuori dal perimetro UI del portale |

Legenda: ✅ concluso e accettato nel perimetro · 🚧 ciclo parzialmente completato · ○ lavoro non avviato · 🟨 monitoraggio · 🔁 controllo permanente · ❌ escluso. Nessuna release futura viene assegnata.

### Checklist P7 per tappa

<details>
<summary><img src="assets/roadmap-status/phase-5-1.svg" width="18" height="18" alt="✅"> <strong>A — Audit e fondazione mobile</strong> · Conclusa · v3.7.48.3–.48.11</summary>

- [x] Audit mobile iniziale: 19 pagine × 3 layout + axe.
- [x] Navbar condivisa desktop/mobile; menu fluido e accessibile, ricerca globale a icona, icone Lucide.
- [x] Form verticali, branding arancione e focus originale; CTA homepage discrete e logotipo fluido.

</details>

<details>
<summary><img src="assets/roadmap-status/phase-5-1.svg" width="18" height="18" alt="✅"> <strong>B — Coerenza visiva e Trends</strong> · Conclusa · v3.7.48.12–.48.13</summary>

- [x] Audit hero: 775 URL sitemap, 186 pagine rappresentative, 159 hero e 78 layout Chromium senza overflow nel replay.
- [x] Hero canonica Trends, H1 integrato, tema plum distintivo e artwork responsive.
- [x] Release .48.13 accettata; 450 controlli superati, 28 layout Trends + 14 confronti, conferma online.

</details>

<details>
<summary>☐ <strong>C — Contrasto hero</strong> · P0 · proposta, da approvare</summary>

- [ ] Verificare e correggere contrasto ocean/citrus, testi, breadcrumb e focus.
- [ ] Preservare arancione originale e identità distintive delle destinazioni.
- [ ] Ripetere campioni contrasto, layout, temi e regressioni; accettazione owner.

</details>

<details>
<summary>☐ <strong>D — Risultati Search e Compare</strong> · P1 · da avviare</summary>

- [ ] Filtri richiudibili, riepilogo/reset, autocomplete, loading/errori e card.
- [ ] Confronto ibrido mobile/desktop senza perdita di mercato, prezzo, spedizione, totale, disponibilità, variante, venditore, aggiornamento.
- [ ] Parità semantica e funzionale, nessuna modifica API/provider, ranking o prezzi.

</details>

<details>
<summary>☐ <strong>E — Catalogo, contenuti e strumenti</strong> · P1 · da avviare</summary>

- [ ] Identità dedicata Brand e Compare; regola hero canonica.
- [ ] Categorie, Offerte, Collezioni, prodotto: struttura, CTA, breadcrumb e titoli.
- [ ] Guide/FAQ/blog, contatti e strumenti/Web App del portale; preservare Account già accettato.

</details>

<details>
<summary>☐ <strong>F — Performance e dispositivi reali</strong> · P2 · da avviare</summary>

- [ ] Varianti WebP responsive pertinenti, CLS, lazy loading, rete lenta.
- [ ] Zoom, orientamento, tastiera, screen reader, reduced motion; dispositivi reali.
- [ ] Distinguere verifiche laboratorio/replay da misure live e CrUX.

</details>

<details>
<summary>❌ <strong>Hub ed estensioni</strong> · Esclusi</summary>

- Portale Hub, landing e relative estensioni fuori dal perimetro degli interventi UI del portale DealFinder. Nessuna modifica senza distinta decisione esplicita.

</details>

**Prossimo punto di ripartenza:** concordare con il proprietario la tappa C (contrasto hero) prima di codice, release o deploy. [Roadmap generale](ROADMAP.md) · [Roadmap grafica PNG](ROADMAP-V3.7.48.13.png) · [QA aggregata](https://github.com/staffyouandus-creator/DF-Project-QA/blob/main/evidence/2026-12-30-v374813-stable-aggregate.json).


## Dettaglio P7 — criteri e misure

1. **Completato — audit, fondazione e header.** Audit iniziale 19 pagine × 3 layout + axe, serie .48.3–.48.11. Navbar desktop/mobile unica, icone Lucide originali, layout form verticali, focus, branding restituito, CTA discreta, logotipo fluido.
2. **Completato — Trends e standard hero.** .48.12 hero canonica e H1 integrato; .48.13 tema plum originale e distinto. Audit 775 URL sitemap, 186 rappresentativi HTTP 200, 159 hero, 134 WebP univoci; 78 layout Chromium senza overflow globale nel replay. 450 controlli release, 28 Trends + 14 confronti. Minimi stimati Trends H1 7,93:1, descrizione 6,44:1, breadcrumb 9,24:1.
3. **Proposta P0 — contrasto hero.** Osservato nel campione audit: descrizione Offerte 2,75:1, Search 2,89, categoria Bellezza 2,93, Natale 2,97, Brand dettaglio 3,03/indice 3,14, Categorie indice 3,22. Rivedere overlay e gradienti ocean/citrus, garantendo testo normale ≥4,5:1 e testo grande ≥3:1. Verificare anche focus, breadcrumb, dark, orientamenti e sfondo sotto testo. Non scurire automaticamente il gradiente arancione CTA/account richiesto dal proprietario. Misure stimate, non certificazione WCAG. Presentare intervento prima del codice.
4. **P1 — Search/Compare risultati.** Audit su fixture e live passivo. Form già meglio ordinati, ma verificare filtri richiudibili, riepilogo/reset, autocomplete/accessibilità, loading/errori e card risultati con titolo lungo. Compare: preferire ibrido card per mobile e tabella desktop; mostrare mercato, prodotto, spedizione, totale, disponibilità, variante, venditore, aggiornamento. Nessuna alterazione ranking, prezzo, API o budget. Test semantic parity.
5. **P1 — catalogo e contenuti.** Brand: artwork dedicato e tema distintivo, Compare: tema teal distinto da Collezioni. Categorie, Offerte, Collezioni, scheda prodotto: titoli, prezzi e CTA, breadcrumb, liste, link contestuali. Guide/FAQ/blog: testo leggibile, semantica, focus, disclosure. Contatti, strumenti e Web App del portale: ergonomia e feedback form. Account accettato: solo regressioni comprovate. Hub ed estensioni esclusi.
6. **P2 — performance e dispositivi reali.** 91/159 hero senza srcset (campione, mediana 28,8 KiB, max 68,6 KiB); valutare varianti sui più pesanti, dimensioni e CLS, lazy load fuori viewport, rete lenta, bfcache, Lighthouse/CrUX senza false dichiarazioni, browser con riduzione movimento, zoom 200%, orientamento, screen reader/tastiera e test iOS/Android/Edge proprietario.
7. **Escluso — Hub/estensioni** e landing relative. Non uniformare al portale senza nuova decisione esplicita.

## Gate per aprire un nuovo intervento
Roadmap grafica mostrata; owner decide perimetro; osservazione pubblica passiva; baseline privata e asset hash; audit preciso del problema; obiettivo e criteri di accettazione; solo dopo code change. No nuova release in questo kit.
