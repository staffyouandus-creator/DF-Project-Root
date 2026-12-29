# DealFinder — Roadmap di ripartenza v3.7.48

**Documento storico, superato dalla [roadmap di ripresa .48.1](ROADMAP-V3.7.48.1-RIPRESA.md).** La .48 e la .48.1 sono state installate; non leggere il testo originale come stato corrente.

**Checkpoint 28 dicembre 2026, ore 20:31 CET.** Il proprietario chiude il ciclo delle sotto-release v3.7.47 e indica v3.7.48 come prossimo rilascio, con priorità assoluta al popolamento delle card di Trends. Questo documento è la proposta di sequenza da presentare e concordare nella nuova chat. Non costituisce una release .48 né un'autorizzazione ad aumentare quote, creare fonti di dati, cambiare contratti o distribuire codice.

## Stato della roadmap storica
La matrice originaria di 34 requisiti e 64 gate resta congelata. Dossier fase 7: 21 requisiti conclusi integralmente, 3 nel perimetro ridotto (24/24 attivi accettati), 6 ridimensionati, 1 sospeso (5.3.4), 3 esclusi; 64 gate verificati per il rispettivo ambito originario. Il 100% nel perimetro attivo **non** significa che il nuovo backlog o tutte le prove live siano concluse. Nessuna riapertura implicita.

| Macro-fase | Stato | Release / evidenza |
|---|---|---|
| 1 Sviluppo famiglia v3.7.31 | Conclusa | Baseline storica |
| 2 Collaudo/installazione | Conclusa nel perimetro | v3.7.31 |
| 3 Consolidamento backend | Conclusa | v3.7.31 |
| 4 Replatform Next.js | Conclusa nel perimetro | v3.7.32–41 |
| 5.1 Interoperabilità | Conclusa, 5 requisiti | v3.7.42 |
| 5.2 AI-Native | Chiusa ridotta, 1 attivo | v3.7.43.5 / v3.7.44.1 |
| 5.3 Evoluzione commerciale | Chiusa ridotta, 4 attivi | v3.7.44.2–46; 5.3.4 sospeso |
| 5.4 PWA/fidelizzazione | Conclusa, 4 attivi, 19/19 gate | v3.7.45.1–46 |
| 5.5 Performance/qualità | Conclusa, 6 attivi | v3.7.46 |
| 6 Frontend | Chiusa ridotta, 4 attivi | v3.7.47; 6.3 escluso |
| 6-bis Snellimento | Accettata 28/12 ore 11:47 CET | .27; ulteriori normalizzazioni .33–.37 completate e confermate |
| 7 Collaudo conclusivo | Accettata 28/12 ore 14:20 CET | .29, dossier conclusivo |
| Rifiniture post-collaudo .30–.40 | Ciclo di sviluppo chiuso per decisione owner; residuo riallineamento live .40 | .30 ritirata; .31–.40 cumulativa; non ricreare /offerte/cat/ |

La baseline di codice finale .47 è v3.7.47.40 (1.742 file, tree source 351d27596aa5aab96c2a53eddc5612365900629e). Il proprietario ha installato e riconosciuto il problema di cache; al controllo passivo delle 20:30 CET 12/16 risposte Portal erano .40 e 4 .39, zero HTTP 500. Non è un errore della patch dimostrato e non è prova di rollout omogeneo. Non reinstallare o cancellare file alla cieca; accettazione del ciclo ≠ propagazione uniforme. Prima di distribuire .48 ottenere conferma operativa della .40 e controllo live.

## Nuovo ciclo, priorità proposte
| Priorità | Lavoro | Stato al checkpoint | Criteri di completamento |
|---|---|---|---|
| P0, prerequisito | Riallineamento produzione .40, fonte e baseline | Sorgente e rollback esatti; live misto .39/.40, nessun 500 | Versioni e modifiche approvate visibili in due controlli periodici passivi; nessuna regressione Admin, source tree conservato. Non generare una .47.41 solo per una cache temporanea. |
| **P1, primo intervento .48** | **Trends: snapshot in tutte le card** | 18/63 celle con snapshot, 45 editoriali; tutte le 63 card presenti HTTP 200 | Audit 9×7 dei dati autorizzati, specifica evidenze e fallback per card, piano budget e decisione owner; migliorare la copertura con contenuti realmente pertinenti, fino a tutte le card solo dove dati/fonti e significato lo permettono. Mai inventare membership, coupon, ranking o desideri. |
| P2 | Qualità e osservabilità delle acquisizioni esistenti, incl. Smart Search | Worker osservato attivo, 11 successi/2 errori nel report delle ultime 12h; ultimo log 20:00 CET. Pubblicazione per tutti i mercati non dimostrata | Confrontare receipt, ultimo errore diagnostico e freschezza dei sette snapshot; nessun reset, richiesta artificiale o modifica cron/budget. Correggere solo cause dimostrate con intervento distinto approvato. |
| P3, parallelo senza patch | SEO sul campo | Trends pubblicata tecnicamente; ultima verifica GSC indice ancora sconosciuto a Google; CrUX attesa aggregazione | Ricontrollo GSC 4/1/2027 ore 10 CET (scheda Indice), CrUX 28/1/2027. Non duplicare richiesta di indicizzazione; nessuna promessa di inclusione o ranking. |
| P4 | Coerenza, performance, accessibilità e manutenzione | Gate storici conclusi, ultima .40 QA offline superata | Verifiche regressione PHP/Next/HTML/asset/SRI/UI/lingue/admin, prestazioni e quote; nessuna riapertura o ritocco cosmetico senza richiesta. Pulizia solo dopo inventario e via libera dei file precisi. |
| P5 | Chiusura v3.7.48 | Non avviata | Patch e rollback incrementali, manifest, hash, collaudo dopo installazione manuale e accettazione owner; nessuna modifica automatica del server. |

### P1: sequenza di lavoro (da concordare)
1. Audit read-only del sorgente e delle evidenze già disponibili, distinguere card fondate su dati da card editoriali.
2. Verificare per ogni raccolta quali fonti e campi sono ufficialmente documentati/autorizzati; quantificare costo e budget residuo rispetto alla cadenza già approvata. Non attivare nuove acquisizioni.
3. Proporre la soluzione minima: riuso dei pool/snapshot validi già ammessi, con validazione per mercato, ASIN, timestamp, valuta, stato, prova specifica della raccolta; un piccolo strato di proiezione per Trends solo se la copertura/tempo di lettura lo giustifica.
4. Per funzioni indisponibili in fonte (coupon, crescita posizioni, desideri, regali), non chiamare "ufficiale" una selezione calcolata per altra ragione. Presentare alternative: mantenere fallback editoriale, oppure mostrare suggerimenti DealFinder **esplicitamente distinti e rinominati** se il proprietario approva (senza cambiare il collegamento ufficiale della raccolta e senza badge falsi).
5. Dopo l'accordo, implementare isolatamente e verificare 63 celle, fixture di casi assenti/scaduti/invalidi/confondenti, nessuna nuova acquisizione pubblica, costo separatamente misurato e invarianti delle altre pagine. Target: 1–4 prodotti validi per card (idealmente 4), non una garanzia prima delle verifiche. La prima release candidata si chiamerà v3.7.48 dopo approvazione del piano.

Evidenze: [dossier fase 7](DOSSIER-FINALE-FASE-7.md); [QA .40](https://github.com/staffyouandus-creator/DF-Project-QA/blob/0d1dc2b94f0283f7bc3e89381cf490ffc0be2de2/evidence/2026-12-28-v374740-home-editorial-cleanup-aggregate.json); [handoff live e Trends 28/12](https://github.com/staffyouandus-creator/DF-Project-QA/blob/96d07a1a92db2b357d3c6adb576fd77b87f1ee08/evidence/2026-12-28-v374740-closure-v3748-trends-handoff-aggregate.json).
