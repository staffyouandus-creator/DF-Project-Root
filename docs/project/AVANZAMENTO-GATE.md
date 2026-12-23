# Avanzamento percentuale — base documentale verificabile

**Aggiornamento:** 23 dicembre 2026, baseline v3.7.46. Le percentuali della [roadmap corrente](ROADMAP.md) misurano il completamento dei gate qui elencati, non una durata stimata, quantità di codice o percentuale assoluta della funzionalità. Sono una **misura documentale a passi equivalenti**, utile a orientare lo sviluppo senza inventare stime. Ogni gate conta una volta; ✅ significa evidenza minima per quel gate specifico (anche solo codice o laboratorio se così etichettato), ○ significa prova/accettazione ancora da acquisire. Un punto P/C/P non è concluso anche se parti di esso hanno già release accettata.

Percentuale per requisito in corso = 100 × gate ✅ / gate totali, arrotondata all'intero. Per macrofase in corso, media aritmetica dei requisiti **attivi**: C o C/R = 100% nel perimetro accettato, A = 0%, P/C/P = percentuale di questa tabella. E, R puro e sospesi espliciti esclusi dal denominatore, non dichiarati realizzati. Non sommare le suite o confondere l'assenza di prove con assenza di codice.

| ID | Gate | Stato | Evidenza minima o prova residua |
|---|---|---|---|
| 5.3.1 | 1 | ✅ | Implementazione ricerca su snapshot MySQL riscontrata nel sorgente ricostruito; [audit](AUDIT-COMPLETEZZA-2026-12-23.md) |
| 5.3.1 | 2 | ○ | Tracciare percorso attivo e condizioni di selezione nel contesto autorizzato; distinzione Search/Compare |
| 5.3.1 | 3 | ○ | Verificare brand, categorie, budget, input identificatore, locale/market e ranking su fixture |
| 5.3.1 | 4 | ○ | Verificare risultati vuoti/scaduti, fallback e assenza di incremento delle richieste al provider |
| 5.3.1 | 5 | ○ | Misurare query e latenza, registrare esito e regressioni; accettazione o decisione esplicita sul perimetro |
| 5.4.1 | 1 | ✅ | Worker implementato e versione documentata; cache limitata a risorse proprie autorizzate; [QA](QA-EVIDENZE.md) |
| 5.4.1 | 2 | ✅ | Verifica del sorgente ricostruito: esclusione di navigazione commerciale, risposte personali e risorse non ammesse; non prova di un browser reale |
| 5.4.1 | 3 | ○ | Prova browser installazione/aggiornamento, invalidazione cache, comportamento offline limitato e recupero |
| 5.4.1 | 4 | ○ | Confermare su client compatibili e baseline effettiva l'attivazione, senza regressioni sulle superfici riservate |
| 5.4.2 | 1 | ✅ | Componenti Web Push/VAPID documentati nella famiglia .45; [cronologia](history/05-roadmap-macrofase5.md) |
| 5.4.2 | 2 | ✅ | Gestione opt-in, subscription e revoca documentata a livello funzionale; [roadmap e QA](QA-EVIDENZE.md) |
| 5.4.2 | 3 | ○ | Verificare consegna autorizzata anche a pagina chiusa su client compatibile e relativo esito |
| 5.4.2 | 4 | ○ | Verificare revoca, deduplicazione, scadenze, errore e recupero della sottoscrizione |
| 5.4.2 | 5 | ○ | Documentare copertura client/locale/mercato e apertura corretta della destinazione; accettazione |
| 5.4.3 | 1 | ✅ | Intenzione di preferito persistente indipendente dalle informazioni commerciali; [checkpoint .46](../../checkpoints/v3.7.46/README.md) |
| 5.4.3 | 2 | ✅ | Superficie Account/Preferiti esistente e UI documentata nella famiglia .45–.46; [QA](QA-EVIDENZE.md) |
| 5.4.3 | 3 | ✅ | Separazione concettuale e implementativa dagli snapshot temporanei, test locali LKI/Account; senza attestazione cross-device live |
| 5.4.3 | 4 | ○ | Verificare autenticazione e isolamento degli intenti tra account/mercati, in sessioni autorizzate |
| 5.4.3 | 5 | ○ | Verificare sincronizzazione reale tra dispositivi/sessioni, aggiornamento/rimozione e accettazione |
| 5.4.4 | 1 | ✅ | Soglie e intenti persistenti; controlli salva/rimuovi e distinzione alert configurati; [checkpoint](../../checkpoints/v3.7.46/README.md) |
| 5.4.4 | 2 | ✅ | UI e casi con informazioni indisponibili/precedenti collaudati con fixture in sette lingue; [QA](QA-EVIDENZE.md) |
| 5.4.4 | 3 | ✅ | Separazione identità/quotazione e scadenza fisica quote riscontrata nel controllo operativo, intenti intatti nel campione; [audit](AUDIT-COMPLETEZZA-2026-12-23.md) |
| 5.4.4 | 4 | ○ | Documentare naturale scadenza identità, limite manuale effettivo, ritardi manutenzione e valutazione soglia solo su prezzo ammissibile |
| 5.4.4 | 5 | ○ | Prova autorizzata del ciclo di notifica, deduplicazione e assenza di falsi alert; accettazione |
| 5.5.2 | 1 | ✅ | Base SEO preesistente e parità delle superfici renderizzate documentate; [replatform](history/04-replatform.md), [QA](QA-EVIDENZE.md) |
| 5.5.2 | 2 | ○ | Inventario canoniche, hreflang, sitemap, metadata, stato HTTP e redirect per superfici/locali |
| 5.5.2 | 3 | ○ | Validare dati strutturati coerenti con contenuti realmente visibili e ruolo affiliato |
| 5.5.2 | 4 | ○ | Documentare confronto e regressioni SEO, eseguire verifiche e accettazione globale |
| 5.5.3 | 1 | ✅ | Diagnostica applicativa e amministrativa presente, collaudi e interventi di recupero storici documentati; [audit](AUDIT-COMPLETEZZA-2026-12-23.md) |
| 5.5.3 | 2 | ○ | Censire eventi PHP/JS utili, severità e comportamento in errore senza invadere il perimetro privato |
| 5.5.3 | 3 | ○ | Testare redazione, minimizzazione, accesso e conservazione corretta dei log |
| 5.5.3 | 4 | ○ | Verificare flusso di rilevazione/sintesi e regressioni sui percorsi rappresentativi; accettazione |
| 5.5.4 | 1 | ✅ | Suite Account browser sintetica 1.454/1.454, sette lingue, desktop/mobile; [QA](QA-EVIDENZE.md) |
| 5.5.4 | 2 | ✅ | Build Next, controlli di parità e attivazione 462/462, fallback/regressioni documentati; [checkpoint .46](../../checkpoints/v3.7.46/README.md) |
| 5.5.4 | 3 | ○ | Completare suite trasversale sui percorsi del registro, viewport e browser supportati |
| 5.5.4 | 4 | ○ | Verifica accessibilità globale: tastiera, focus, contrasto, semantica, screen reader e accettazione |
| 6.2 | 1 | ✅ | Iconografia Account già adottata, [UI/UX](UI-UX.md) e baseline .46 |
| 6.2 | 2 | ✅ | Attribuzioni delle icone incluse nel sottoinsieme pubblico approvato; [public-source](../../public-source/v3.7.46/README.md) |
| 6.2 | 3 | ○ | Inventario e criteri di uso uniforme delle icone, provenienza e compatibilità di tutte le superfici |
| 6.2 | 4 | ○ | Approvazione design, integrazione sistematica e regressioni accessibilità/UI |
| 6.4 | 1 | ✅ | Fondazioni storiche di token/componenti e razionalizzazione UI documentate; [origini](history/01-origini.md) |
| 6.4 | 2 | ✅ | Rifiniture coerenti del sottoinsieme Account/Alert accettate nella .46; [checkpoint](../../checkpoints/v3.7.46/README.md) |
| 6.4 | 3 | ○ | Inventario globale dei token, componenti, stati, breakpoints e varianti delle sette lingue |
| 6.4 | 4 | ○ | Mockup e design system unitario approvati, prima delle implementazioni generali |
| 6.4 | 5 | ○ | Integrazione incrementale e parità funzionale/visuale sulle superfici; accettazione |

## Regola permanente di aggiornamento

La checklist espandibile nel [cruscotto della roadmap](ROADMAP.md#cruscotto-di-avanzamento) è derivata da questa tabella e dalla matrice corrente. Dopo aver aggiornato le evidenze e le percentuali, eseguire dalla root `python3 ci/verify-project-governance.py --write-dashboard`. La CI rifiuta discrepanze tra gate, spunte, residui e riepilogo; la lista non introduce nuovi requisiti.

Ad ogni modifica, aggiornare i gate soltanto se esiste evidenza coerente con l'ambiente e il perimetro richiesti. Ricalcolare le percentuali dei punti in corso e della relativa macrofase; collegare la prova al checkpoint o al report. Se un requisito viene concluso o sospeso, riclassificarlo solo a fronte di evidenza/decisione approvata; non cancellare la storia. Questa tabella è una base di misurazione del lavoro, non nuovi requisiti o nuove release assegnate. L'elenco originale dei 34 ID resta congelato.
