# DF-Project — quadro d'insieme e priorità di avanzamento

**Aggiornamento corrente, 26/12/2026 ore 12:41 CET:** v3.7.46 installata e verificata nel perimetro documentato, 1.610 file source-only, pin privato `34b818430ef8db53dfcab81c20423efe2ff1b3a9` (tree sorgente `dcb7f99d293ebba2f7d2906b6f3a8ba78cd2b2d5`). 5.5: 75%; Browser e accessibilità 100% (4/4) nel perimetro Chromium esplicitamente accettato dall’owner alle 11:48, 15/15 sonde live; 18 scansioni automatiche senza violazioni riportate, 593 incomplete; Firefox/WebKit e lettori di schermo reali non attestati. 5.5.5 Analytics first-party 50% (2/4), patch installata disattivata, 13 file (9 sostituzioni + 4 nuovi), 15/15 sonde live; pin tecnico installato 86dc4279c841a440e616723f11e534932d3dd35f (tree 0e48b9d4f4c627e8850ed35670e2f0d0a7d08c85, 1.614 file), 263/263 controlli PHP 8.0.30 e 36/36 Chromium in fixture; raccolta disattivata, nessuna nuova tabella creata, GA4 invariata; entrambe le informative aggiornate e verificate, import schema riferito dall’owner, configurazione locale di attivazione e disattivazione consegnata; attesa installazione, verifica Admin/DB e collaudo. SEO strutturata e monitoraggio errori 4/4 ciascuno nel perimetro documentato; 13/13 Blog, 15/15 HTTPS e 11/11 controlli HTTP monitoraggio live. Core Web Vitals 100% (4/4) nel perimetro documentato: 20/20 HTTP live; LCP mobile replay mediana 2.900 → 1.652 ms. CrUX desktop prepatch periodo 22/11–19/12: LCP p75 463 ms, CLS 0,00, INP N/D; nessun dato mobile separato. CDN effettivo 1/7 giorni; follow-up campo 28/01/2027. 5.4 100% (19/19) invariata; 5.3.1 C/R. Nessun deploy automatico, modifica DB o nuova chiamata provider di test; email/rinnovo LKI non generalizzati. Kit continuità esclusivamente su richiesta dell’owner. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/5077b0123fdbe5231421da8aa7382581025229e1).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

**Riferimento:** baseline v3.7.46 accettata, 23 dicembre 2026. **Obiettivo:** completare il progetto verso la v3.7.48 senza regressioni, con budget incrementale €0. È il punto di orientamento: la [roadmap canonica](ROADMAP.md) resta l'unica matrice corrente autorevole dei 34 requisiti. Non è un elenco di nuove funzionalità autorizzate.

## 1. Dove siamo

Per il dettaglio visivo, aprire il [cruscotto con checklist per fase](ROADMAP.md#cruscotto-di-avanzamento): barre di avanzamento, evidenze acquisite e attività residue, senza confondere le chiusure ridotte con le realizzazioni integrali.

| Ambito | Quadro attuale | Prossimo risultato |
|---|---|---|
| ✅ **Architettura, backend e replatform (1–4)** | Monolite modulare C consolidato, PHP/MySQL e Next.js ibrido | Preservare confini, contratti pubblici, dati e parcheggio delle idee non adottate |
| ✅ **Interoperabilità (5.1)** | Risorse pubblicabili e contratti nel perimetro accettato | Manutenzione e regressioni |
| ✅ **AI-Native (5.2, perimetro ridotto)** | Smart Product Titles Advanced e autocomplete; Gift Finder ritirato | Non riaprire automaticamente semantic search, AI pipeline o altre sperimentazioni |
| ✅ **Evoluzione commerciale (5.3, perimetro ridotto)** | Brand, ASIN, simili e ricerca MySQL collaudati; coupon automatici sospesi, segnalazioni ritirate | Manutenzione e regressioni senza riaprire il perimetro |
| ✅ PWA, Account e Alert (5.4) | Conclusa — 100%, 19/19 gate; consegna reale con schede chiuse e destinazione confermate | Preservare TTL/quote, consenso e deduplicazione; affinare cache CDN nel 5.5 |
| 🚧 Performance e qualità (5.5) | Work in progress... — 75% — SEO, monitoraggio errori, CWV e accessibilità chiusi nei perimetri accettati; analytics 50%, installata disattivata | Baseline misurata, sicurezza, SEO, errori, accessibilità, analytics e asset propri |
| ○ *Frontend definitivo (6)* | Rifiniture precedenti non equivalgono a restyling globale | Mockup approvato, design system, parità funzionale |
| ○ *Collaudo finale (7)* | Da svolgere | Accettazione globale, evidenze, dossier e kit finale |

La simbologia è la stessa della roadmap: ✅ concluso, 🚧 Work in progress..., ❌ escluso, ⏸️ sospeso, ○ da avviare, ↪ ridimensionato.

I 34 requisiti sono classificati nella [matrice](ROADMAP.md): **17 C**, **2 C/R** (conclusi nel perimetro ridotto), 0 C/P, 3 P, 6 R, 4 A, 2 E. Le diciannove spunte comprendono due chiusure ridotte e i perimetri di collaudo dichiarati; non sono diciannove realizzazioni integrali. I 6 R non equivalgono a nuovi lavori già autorizzati. Non esiste una percentuale verificata delle ore di sviluppo residue. Le percentuali in corso sono la media dei gate documentati per requisiti attivi, secondo [AVANZAMENTO-GATE](AVANZAMENTO-GATE.md), non stime temporali.

## 2. Sequenza operativa raccomandata

**Ciclo concluso owner:** [audit globale sorgenti](PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md). Ciclo snellimento v3.7.46 accettato e concluso dall’owner il 24 dicembre 2026 alle 20:06 CET: 1.595 file source-only. Ritiro dei dati legacy completato, coordinamento protetto; compattazione MySQL verificata senza variazioni logiche o cancellazioni. 5.3.1 conclusa e accettata 25/12. Correzione localizzazione Search/Compare e titoli accettata alle 08:42; 5.4 conclusa 19/19 gate. [6.2 Lucide](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) 4/4 accettato. Preflight obbligatorio.

| Priorità | Lavoro | Gate / risultato verificabile |
|---|---|---|
| P0 — Salvaguardia | Identità baseline realmente installata, continuità e protezione degli asset; verifica sicurezza del runtime, legittimità delle fonti e perimetro CI | Prova privata di versione/corrispondenza, nessun accesso non autorizzato; inventario e decisione su rischi infrastrutturali senza deploy |
| ✅ 6.2 Lucide Icons | Inventario, uniformazione e integrazione approvata | 4/4 gate; QA sintetica e accettazione finale owner, [evidenze](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) |
| Chiuso — Admin Center 08 | Audit, mockup, implementazione incrementale e collaudo accettati | [Consolidamento](CHIUSURA-ADMIN-CENTER-2026-12-24.md); nessun gate aggiunto o chiuso implicitamente |
| Priorità owner — audit globale sorgenti | Censimento, contratti, conflitti, duplicati, bridge e redirect | [Piano](PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md); solo lettura, prove prima di pulizia approvata; nessun gate nuovo |
| ✅ P1 — 5.4 | Web Push reale, soglie e destinazione accettati; identità naturale live non osservata | [Gate QA](QA-EVIDENZE.md), 19/19; niente nuove acquisizioni per il solo collaudo grafico |
| P2 — 5.5 | Misurare prima di ottimizzare: runtime, query, CWV, SEO, errori, accessibilità, consenso e asset | Misure baseline/dopo su percorsi rappresentativi; obiettivi documentati; regressioni e rollback, nessun dato riservato pubblico |
| P3 — 6 | Design system e frontend definitivo | Inventario componenti e preferenze già approvate, mockup prima del codice, demo sintetica, implementazione progressiva e 7 lingue |
| P4 — 7 | Collaudo complessivo | Tutti i gate applicabili chiusi oppure deroga/ritiro esplicito, integrità patch e rollback, accettazione, documentazione finale |

P0–P4 sono priorità di audit, non release future. Accorpare soltanto dopo misure e gate. La pulizia DB e l'eventuale aggiornamento del runtime PHP sono attività tecniche separate da validare e approvare: non trattarle come presupposto di riscrittura.

## 3. Migliorie proposte, da valutare senza ampliare la roadmap

| Idea | Beneficio | Rischio / condizione |
|---|---|---|
| M01 – Inventario logico delle superfici, componenti e autorità dati | Evitare duplicazioni e regressioni durante il restyling | Conservare percorsi/configurazioni operative solo privatamente |
| M02 – Contratti di modulo e lint delle dipendenze su fixture | Individuare accoppiamento nascosto nel monolite C | Non introdurre servizi separati; test e misura prima di modificare il motore |
| M03 – Budget di performance per pagina e query | Decisioni basate su LCP/INP/CLS, latenza e dimensioni | Separare lab e campo; usare soltanto metriche aggregate consentite |
| M04 – Registro editorialità/lingua e diritti asset | Copertura effettiva del Blog, Hub e guide, invece di confondere UI localizzata con contenuto tradotto | Nessuna ripubblicazione di materiale senza provenienza |
| M05 – Checklist UI e accessibilità unica per superfici | Preservare layout, navigazione, lightbox, locale e controlli Account; ridurre il costo del mockup | Niente restyling generale anticipato |
| M06 – Verificatore documentale automatico | Preservare i 34 ID, la distinzione tra implementato e non attestato, e i collegamenti interni | Solo repository pubblicabile; non equivale a QA del portale |
| M07 – Compatibilità runtime supportato e ripristino | Ridurre rischio manutentivo; verificare disponibilità di una versione PHP supportata e prova privata di rollback | Non cambiare impostazioni hosting senza autorizzazione, compatibilità, backup e test; vedi [audit](AUDIT-COMPLETEZZA-2026-12-23.md) |
| M08 – Inventario dati e pulizia DB in sola lettura | Ridurre residui e duplicazioni, rispettare retention e backup | Nessuna cancellazione automatica; analisi separata con prova di dipendenze e rollback |
| M09 – Inventario storico Git/asset e policy pubblicazione | Preservare sicurezza pur conservando storia e repository pubbliche | Non ripubblicare archivi o dati non autorizzati; eventuale rimozione/revoca separata, non riscrivere storia implicitamente |

Queste sono **proposte di metodo o mitigazioni** collegate alle priorità già approvate, non nuovi ID né assegnazioni di release. Nessun servizio a pagamento. Idee storiche non adottate o escluse: full semantic/vector search, modelli AI esterni o training su dati commerciali, Deal Score, storico permanente prezzi, app native, nuova architettura distribuita; Gift Finder e Segnalazioni offerte non si riattivano. Le sospensioni e i vincoli sono nel [registro decisioni](DECISIONI.md).

## 4. Invarianti da rispettare

- PHP/MySQL su hosting esistente, Next statico e URL/SEO preservati. La compatibilità PHP della baseline è distinta dalla valutazione di una versione supportata.
- Budget incrementale €0, limiti/quota e condizioni dei servizi verificati prima di ogni adozione.
- Nessun polling commerciale continuo, dati inventati, conservazione eccedente i diritti, esposizione di quote/identità non autorizzate, né trasmissione di payload privati a CI/AI.
- Nessun deploy automatico, modifica schema, cancellazione o cambiamento del design generale impliciti; backup/rollback verificati.
- Pubblico: documenti sanificati, fixture e sorgenti autorizzati; Draft privata: sorgenti completi source-only e riferimenti privati; fuori da Git restano credenziali, dump, configurazioni reali, dati utente e cache. Kit offline e backup separati.
- Aggiornare sempre [CHANGELOG](../../CHANGELOG.md), roadmap e checkpoint pertinenti; registrare esito e limiti anche se il lavoro è solo documentale.
- Preservare il [registro delle superfici esistenti](REGISTRO-FUNZIONALITA.md): il prossimo frontend non deve perdere funzioni già implementate.

## 5. Per la prossima sessione

Prima di qualsiasi nuova release, leggere baseline/checkpoint, roadmap corrente, [verifiche residue](QA-EVIDENZE.md), [rischi](AUDIT-COMPLETEZZA-2026-12-23.md), [protocollo](PROTOCOLLO-AGGIORNAMENTI.md). Il requisito [6.2 Lucide](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) è concluso e accettato; audit globale sorgenti concluso; 5.3.1 conclusa nel perimetro approvato; proseguire soltanto con i residui 5.4 dopo il collaudo di laboratorio. Non è autorizzata una modifica del runtime o il restyling generale. Riutilizzare test ed evidenze attendibili; non riaprire C/LKI o replatform solo per cambiare nomi. Ogni gate deve avere esito, limite o decisione esplicita, non una percentuale presunta.
