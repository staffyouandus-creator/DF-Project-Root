# DealFinder — stato consolidato della roadmap al 22 dicembre 2026

**Baseline di sviluppo: v3.7.46 stabile, consegnata e accettata dall'owner.** Questo aggiornamento documentale non riscrive il perimetro originariamente approvato: conserva tutti i 34 identificativi della [roadmap congelata del 16 dicembre](ROADMAP-APPROVATA-2026-12-16.md), inclusi i requisiti condizionati o esclusi per decisione successiva. Le versioni obiettivo storiche sono indicative. Nessun nuovo requisito è implicito.

**Precisazione documentale:** la revisione delle decisioni storiche ha confermato il ritiro esplicito della funzione pubblica Segnalazioni offerte e il rinvio del flusso coupon automatico nella famiglia v3.7.45. Il requisito originario resta nella matrice; la correzione non introduce una nuova implementazione. Vedi la [roadmap completa del dossier](project/ROADMAP.md).

> **Fotografia storica:** per lo stato operativo corrente, le release effettive e gli aggiornamenti successivi usare la [roadmap canonica](project/ROADMAP.md). La formattazione visiva del 23 dicembre non cambia gli stati storici. Le percentuali e le descrizioni approfondite aggiornate sono nella [matrice corrente](project/ROADMAP.md) e nella [base di calcolo](project/AVANZAMENTO-GATE.md); non attribuire valori retroattivi alla fotografia storica.

## Quadro delle macrofasi

**Legenda visiva permanente:** ✅ **Grassetto** = implementato e concluso nel perimetro accettato (C o C/R). 🚧 Work in progress... = intervento in corso o con verifica residua (P/C/P); non significa necessariamente che si stia lavorando in questo momento. ❌ *Corsivo* = escluso, bocciato o ritirato (E). ⏸️ = sospeso esplicitamente; ○ = da avviare (A); ↪ = ridimensionato, non attivo nel perimetro originale (R). Nessuna spunta per gli ultimi cinque casi.

| Fase | Stato al checkpoint | Prossimo gate |
|---|---|---|
| ✅ **1–4** | Concluse; successivo consolidamento C in quattro tranche | Preservare API, URL e bridge |
| ✅ **5.1** | Conclusa nel perimetro approvato | Regressioni/compatibilità future |
| ✅ **5.2** | Chiusa nel perimetro ridotto approvato | Non riaprire senza nuova decisione |
| 🚧 5.3 | Work in progress... — Evoluzione commerciale parzialmente verificata in produzione | Evidenze residue specifiche, non reimplementazione indiscriminata |
| 🚧 5.4 | Work in progress... — Account, preferiti, PWA e alert consolidati; LKI chiusa | Verificare eventuali gate end-to-end residui per notifiche/sincronizzazione |
| 🚧 5.5 | Work in progress... — In corso; QA regressioni notevolmente rafforzata | Misure di qualità, SEO, errori, analytics, asset |
| ○ *6* | Programmata; rifiniture Account non equivalgono a restyling globale | Mockup approvato prima delle modifiche generali |
| ○ *7* | Non chiusa | Collaudo complessivo e consegna finale |

## Matrice dei requisiti approvati (34)

Legenda: **C** concluso nel perimetro verificato; **P** parziale o implementazione documentata, evidenza residua; **R** chiusura ridotta/decisione storica, non equivale a completamento integrale; **A** attività aperta; **E** escluso per decisione utente.

| ID | Requisito originale | Stato e note |
|---|---|---|
| 5.1.1 | ✅ **OpenAPI 3.1** | C — fase 5.1 accettata |
| 5.1.2 | ✅ **llms.txt** | C — fase 5.1 accettata |
| 5.1.3 | ✅ **Documentazione API** | C — fase 5.1 accettata |
| 5.1.4 | ✅ **Accesso controllato alle risorse** | C — nel perimetro della fase 5.1 |
| 5.1.5 | ✅ **MCP Gateway** | C — risorse autorizzate; non promette accesso universale |
| 5.2.1 | ✅ **AI Product Enrichment** | C/R — Smart Product Titles Advanced accettato, senza estensione indiscriminata |
| 5.2.2 | ↪ AI Semantic Search | R — Ridimensionato — fase chiusa ridotta; autocomplete globale attivo, motore semantico completo non attestato qui |
| 5.2.3 | ❌ *Gift Finder* | E — Escluso / ritirato — rimosso per decisione utente |
| 5.2.4 | ↪ Orama / Fuse.js | R — Ridimensionato — nessuna nuova adozione implicita né prestazione attestata |
| 5.2.5 | ↪ Traduzione contestuale AI | R — Ridimensionato — sette lingue collaudate; non equivale a pipeline di traduzione AI completa |
| 5.2.6 | ↪ Guide d'acquisto intelligenti | R — Ridimensionato — nessuna estensione oltre il perimetro accettato |
| 5.2.7 | ↪ GitHub Actions AI Pipeline | R — Ridimensionato — CI gratuita pubblica con fixture; non attestare elaborazione privata |
| 5.2.8 | ↪ AI Code Review | R — Ridimensionato — revisione svolta nell'iter di sviluppo, automazione completa non attestata |
| 5.3.1 | 🚧 Ricerca intelligente MySQL | P — Work in progress... — recupero commerciale documentato; verificare percorso effettivamente attivo e ranking se ancora richiesto |
| 5.3.2 | ✅ **Directory dei brand** | C — collaudata nella famiglia .44 |
| 5.3.3 | ✅ **Schede prodotto dedicate ASIN** | C — collaudate nella famiglia .44 |
| 5.3.4 | ⏸️ *Coupon evoluti* | P — Sospeso — validazione locale documentata; flusso automatico sospeso per decisione utente, fonte e gate ammessi da riscontrare senza riattivazione implicita |
| 5.3.5 | ❌ *Segnalazione delle offerte* | E — Escluso / ritirato — funzione pubblica ritirata per decisione utente e intervento confermato; moderazione storica documentata, nessuna riapertura implicita |
| 5.3.6 | ✅ **Prodotti simili** | C — collaudati nella famiglia .44 |
| 5.4.1 | 🚧 Service Worker | C/P — Work in progress... — cache limitata a risorse proprie autorizzate; mantenere regressioni/compatibilità |
| 5.4.2 | 🚧 Web Push e VAPID | P — Work in progress... — controllo opt-in e gestione subscription; non attestare consegna end-to-end su tutti i client |
| 5.4.3 | 🚧 Preferiti sincronizzati | C/P — Work in progress... — intenti persistenti e Account collaudati; sincronizzazione su più dispositivi da riscontrare ove richiesto |
| 5.4.4 | 🚧 Alert personalizzati | C/P — Work in progress... — soglie e LKI condivisa con verifica manuale; niente polling continuo Amazon o prova di notifica reale implicita |
| 5.5.1 | ○ *Core Web Vitals* | A — Da avviare — misure aggregate e budget prestazionali |
| 5.5.2 | 🚧 SEO strutturata | P — Work in progress... — base preesistente; audit complessivo di coerenza e regressioni |
| 5.5.3 | 🚧 Monitoraggio errori | P — Work in progress... — rafforzare diagnostica sanificata e gate di qualità |
| 5.5.4 | 🚧 Collaudi browser e accessibilità | P — Work in progress... — ampia suite UI/Next superata; completare verifica globale e criteri accessibilità |
| 5.5.5 | ○ *Analytics first-party* | A — Da avviare — verifica privacy, finalità e minimizzazione prima di nuove integrazioni |
| 5.5.6 | ○ *Ottimizzazione immagini proprie* | A — Da avviare — misurare e ottimizzare soli asset autorizzati |
| 6.1 | ○ *Radix UI* | A — Da avviare — valutare primitive mirate, non introdurre dipendenze inutili |
| 6.2 | 🚧 Lucide Icons | P — Work in progress... — iconografia utilizzata in alcune superfici; sistematizzazione globale da completare |
| 6.3 | ○ *Grafici SVG / Chart.js* | A — Da avviare — solo comparazioni ammesse; niente storico prezzi permanente |
| 6.4 | 🚧 Design System DealFinder | P — Work in progress... — rifiniture Account e componenti esistenti, restyling sistematico futuro |
| 6.5 | ○ *Restyling ispirato a benchmark UX riservato* | A — Da avviare — macrofase successiva, mockup approvazione preventiva |

## Risultati aggiuntivi della famiglia v3.7.45.x

- .24–.27: passaggio al monolite modulare, con compatibilità degli URL e collaudi incrementali.
- .28: risoluzione strutturale LKI con informazioni prodotto condivise e conservazione temporanea, aggiornamento su richiesta, cancellazione scadenze verificata in produzione, mantenimento di preferiti e soglie.
- .46: consolidamento stabile della famiglia; UI Account/Preferiti/Alert rifinita e bundle Next interessati rigenerati e verificati. Non costituisce dichiarazione di completamento di tutta la macrofase 5.

## Prossimo obiettivo consigliato, da confermare

1. Recuperare le evidenze residue 5.3/5.4 senza duplicare analisi già fatte. Verifiche a costo zero, solo dati autorizzati, nessuna nuova chiamata provider necessaria per un test grafico.
2. Macrofase 5.5: audit integrato di performance, qualità, sicurezza e accessibilità; misurare prima di ottimizzare. Pulizia/normalizzazione DB come intervento separato, con analisi in sola lettura, backup, migrazioni esplicite e rollback.
3. Macrofase 6: proporre mockup e design system, preservare interfaccia pubblica fino all'approvazione.
4. Macrofase 7: collaudo complessivo con evidenze reali e sintetiche distinte.

Compatibilità URL, sicurezza, quote, licenze e privacy, nessun deploy automatico, budget incrementale €0 e nessun dato riservato su repository pubbliche rimangono invarianti. Nessuna nuova scadenza o spesa è autorizzata da questo documento.
