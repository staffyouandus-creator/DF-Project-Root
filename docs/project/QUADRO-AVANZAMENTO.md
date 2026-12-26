# DF-Project — quadro d'insieme e priorità di avanzamento

**Aggiornamento corrente, 26/12/2026 ore 17:54 CET:** v3.7.47.2 installata, 19/19 verifiche passive (14 viste e 5 asset byte-identici), pin privato 1e5c0e9a6729cf329d9289a95a04613b67a33fe7 (tree sorgente 4fd5c8d729a25b12929ab1df756443d93a70640f, 1.668 sorgenti). Candidata v3.7.47.3: pool dinamico di suggerimenti autorizzati per marketplace con snapshot e fallback editoriale; titolo «Di tendenza» solo con snapshot completo e fresco. Pannello desktop 640 px, mobile invariato; ripristino arancione newsletter con contrasto AA, pulsante Contatti coordinato, dissolvenza placeholder con rispetto movimento ridotto. Tree sorgente ff7ee00e624134f9cc2407194ca2df5f2f5ec2a4, 1.672 sorgenti, 21 file patch, 4 nuovi, nessuna cancellazione; 5.922/5.922 verifiche PHP, 462/462 Next attivi e immutati, 1.889/1.889 verifiche browser integrate, 2.682/2.682 complessive incluse mirate, 72/72 verifiche scheduler su fixture, 8/8 Worker mock, 4/4 ingress. Sonda isolata nominale senza retry non completata (timeout); verifica provider dal sito dopo installazione e attivazione owner. Worker indipendente e disabilitato senza configurazione privata; nessuna chiave nel repository. 6.5 C/R concluso nel perimetro mirato Smart Search 4/4, fase 6 100% (4/4 attivi; 6.3 escluso), 24/34 requisiti originari conclusi (21 integrali, 3 ridotti), 24/24 attivi accettati, 6 ridimensionati, 1 sospeso, 3 esclusi. Fase 7 collaudo complessivo ancora da avviare. Pulizia quattro asset obsoleti distinta, alias/rimozione non ancora confermati. CrUX 28/01/2027. Kit esclusivamente su richiesta. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/4c0a41acb3e619d9f01af86d52be98ccc4ee20f9).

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
| ✅ Performance e qualità (5.5) | Conclusa — 100% nel perimetro accettato | Preservare esiti e verifica CrUX programmata |
| ✅ **Frontend definitivo (6)** | Chiusa ridotta — 100% nel perimetro attivo | 6.3 escluso; Smart Search 6.5 accettato, rifinitura .47.1 candidata distinta |
| ○ *Collaudo finale (7)* | Da svolgere | Accettazione globale, evidenze, dossier e kit finale |

La simbologia è la stessa della roadmap: ✅ concluso, 🚧 Work in progress..., ❌ escluso, ⏸️ sospeso, ○ da avviare, ↪ ridimensionato.

I 34 requisiti sono classificati nella [matrice](ROADMAP.md): **21 C**, **3 C/R** (conclusi nel perimetro ridotto), 0 C/P, 1 P (sospeso), 6 R, 0 A, 3 E. Le ventiquattro spunte comprendono tre chiusure ridotte e i perimetri di collaudo dichiarati; non sono ventiquattro realizzazioni integrali. I 6 R non equivalgono a nuovi lavori già autorizzati. Non esiste una percentuale verificata delle ore di sviluppo residue. Le percentuali in corso sono la media dei gate documentati per requisiti attivi, secondo [AVANZAMENTO-GATE](AVANZAMENTO-GATE.md), non stime temporali.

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
