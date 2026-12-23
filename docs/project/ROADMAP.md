# Roadmap completa — percorso verso la conclusione

**Aggiornamento documentale:** 23 dicembre 2026, baseline v3.7.46. Il target operativo concordato è verso v3.7.48; la numerazione storica fino alla .49 è una previsione, non obbliga a creare una release in più. Il piano non aggiunge requisiti né anticipa nuove implementazioni.

- [Roadmap originaria congelata (34 requisiti)](../ROADMAP-APPROVATA-2026-12-16.md): invariata.
- [Stato consolidato precedente](../ROADMAP-STATO-2026-12-22.md): fotografia del checkpoint, con precisazione sul ritiro delle segnalazioni e sospensione coupon.
- [Evidenze e gate](QA-EVIDENZE.md): criteri di verifica.
- [Quadro d’insieme](QUADRO-AVANZAMENTO.md): priorità, vincoli e miglioramenti senza espansioni implicite.
- [Audit di completezza del 23 dicembre](AUDIT-COMPLETEZZA-2026-12-23.md): evidenze, rischi e interventi documentali.
- [Registro delle decisioni](DECISIONI.md): scelte vincolanti e motivazioni.

<!-- dashboard:begin -->
## Cruscotto di avanzamento

> **34 requisiti originari** · ✅ **9 conclusi** (8 integrali + 1 in perimetro ridotto) · 🚧 10 parziali · ○ 6 da avviare · ⏸️ 1 sospeso · ↪ 6 ridimensionati · ❌ 2 esclusi.

La tabella sintetizza i requisiti della matrice per fase. Le barre (10 segmenti indicativi) riportano il valore esatto arrotondato e il residuo al 100%; non sono una stima delle ore. Un requisito parziale contribuisce alla percentuale anche se non ha ancora una spunta di chiusura. Il dettaglio espandibile separa le evidenze acquisite dal lavoro residuo. Un gate verificato sul codice o in laboratorio non equivale a una funzionalità collaudata in produzione. Per la fase 6 il restyling globale non è ancora avviato: le percentuali dei singoli interventi non costituiscono un avanzamento globale.

| Fase | Avanzamento nel perimetro attivo | ✅ Conclusi | 🚧 Parziali | ○ Da avviare | Fuori dal calcolo |
|---|---|---:|---:|---:|---:|
| 5.1 — Interoperabilità | ✅ Conclusa | 5 | 0 | 0 | 0 |
| 5.2 — AI-Native | ✅ Chiusa ridotta | 1 | 0 | 0 | 7 |
| 5.3 — Evoluzione commerciale | 🟩🟩🟩🟩🟩🟩🟩🟩⬜⬜ **80%** · residuo 20% | 3 | 1 | 0 | 2 |
| 5.4 — PWA e fidelizzazione | 🟩🟩🟩🟩🟩⬜⬜⬜⬜⬜ **53%** · residuo 47% | 0 | 4 | 0 | 0 |
| 5.5 — Performance e qualità | 🟩🟩⬜⬜⬜⬜⬜⬜⬜⬜ **17%** · residuo 83% | 0 | 3 | 3 | 0 |
| 6 — Frontend definitivo | ○ Restyling da avviare | 0 | 2 | 3 | 0 |

### Checklist per fase

Apri una fase per leggere i requisiti conclusi, le checklist dei punti parziali, le attività ancora da avviare e le decisioni fuori perimetro. Nei titoli: ✅ **conclusa** (anche in perimetro ridotto), ☑︎ casella con spunta neutra per fase parzialmente completata (sfondo grigio da chiaro a più scuro con l’aumentare della percentuale 🚧, non chiusa), ☐ casella vuota per fase da avviare. Lo stato della fase è distinto da quello dei singoli requisiti. Ogni gate ha due sottopunti esplicativi: cosa significa in pratica e quale prova o risultato è acquisito (con relativo limite) oppure richiesto per chiuderlo. I sottopunti non cambiano la ponderazione del gate. I numeri dei gate rimandano alla [base di calcolo e alle evidenze](AVANZAMENTO-GATE.md).


<details>
<summary><img src="assets/roadmap-status/phase-5-1.svg" width="18" height="18" alt="✅"> <strong>5.1 — Interoperabilità</strong> · Conclusa · conclusi: 5 · parziali: 0 · da avviare: 0 · fuori perimetro: 0</summary>

#### Conclusi nel perimetro accettato

- 5.1.1 — ✅ **OpenAPI 3.1** · v3.7.42 (C)
- 5.1.2 — ✅ **llms.txt** · v3.7.42 (C)
- 5.1.3 — ✅ **Documentazione API** · v3.7.42 (C)
- 5.1.4 — ✅ **Accesso controllato alle risorse** · v3.7.42 (C)
- 5.1.5 — ✅ **MCP Gateway** · v3.7.42 (C)

</details>

<details>
<summary><img src="assets/roadmap-status/phase-5-2.svg" width="18" height="18" alt="✅"> <strong>5.2 — AI-Native</strong> · Chiusa ridotta · conclusi: 1 · parziali: 0 · da avviare: 0 · fuori perimetro: 7</summary>

#### Conclusi nel perimetro accettato

- 5.2.1 — ✅ **AI Product Enrichment** · v3.7.44.1 (Smart Titles) (C/R)

#### Sospesi, ridimensionati o esclusi

- 5.2.2 — ↪ AI Semantic Search: La fase 5.2 è chiusa ridotta con autocomplete globale, non motore semantico completo; non assegnare release né riaprire senza decisione e benchmark autorizzati.
- 5.2.3 — ❌ *Gift Finder*: Sperimentato poi rimosso per decisione utente, perché poco utile nel perimetro osservato; nessun gate di riattivazione.
- 5.2.4 — ↪ Orama / Fuse.js: Nessuna nuova adozione attestata; valutazione non obbliga a introdurre librerie, indici o motori in parallelo.
- 5.2.5 — ↪ Traduzione contestuale AI: UI multilingue documentata; pipeline AI integrale e copertura articolo per articolo non attestate. Nessun nuovo lavoro AI automatico; verificare contenuti già autorizzati.
- 5.2.6 — ↪ Guide intelligenti: Guide/editorialità presenti, ma integrazione AI completa non attestata; mantenere chiusura ridotta e diritti, niente nuove raccomandazioni generate automaticamente.
- 5.2.7 — ↪ GitHub Actions AI Pipeline: CI pubblica sintetica presente; non dimostra l’elaborazione AI di dati reali. Nessun trasferimento di payload commerciali/privati o riattivazione implicita.
- 5.2.8 — ↪ AI Code Review: Revisione assistita svolta durante sviluppo, ma automazione integrale non attestata; non sostituire i test né inviare codice riservato.

</details>

<details>
<summary><img src="assets/roadmap-status/phase-5-3.svg" width="18" height="18" alt="☑︎"> 5.3 — Evoluzione commerciale · 🚧 <strong>80%</strong> completato · conclusi: 3 · parziali: 1 · da avviare: 0 · fuori perimetro: 2</summary>

#### Conclusi nel perimetro accettato

- 5.3.2 — ✅ **Directory brand** · v3.7.44.2–.44.3 (C)
- 5.3.3 — ✅ **Schede dedicate ASIN** · v3.7.44.2–.45.x (rifiniture) (C)
- 5.3.6 — ✅ **Prodotti simili** · Famiglia v3.7.44 (C)

#### Work in progress... — evidenze e residuo

5.3.1 — 🚧 Ricerca intelligente MySQL · 🟩🟩⬜⬜⬜⬜⬜⬜⬜⬜ **20%** · residuo 80% · 1/5 gate

**Acquisito / verificato**

- [x] Gate 1 — Implementazione ricerca su snapshot MySQL riscontrata nel sorgente ricostruito; [audit](AUDIT-COMPLETEZZA-2026-12-23.md)
  - **In pratica:** Usare gli snapshot MySQL già disponibili per cercare prodotti senza dover interrogare sempre il servizio esterno; sfruttare i dati temporaneamente utilizzabili.
  - **Prova / limite:** Il percorso di ricerca è stato individuato nel sorgente ricostruito; ciò non dimostra che venga selezionato dal sito in esercizio per tutte le ricerche.

**Residuo da completare / verificare**

- [ ] Gate 2 — Tracciare percorso attivo e condizioni di selezione nel contesto autorizzato; distinzione Search/Compare
  - **In pratica:** Ricostruire quando una ricerca testuale o per identificatore usa MySQL, quando passa all'altro percorso e come differisce dalla comparazione tra mercati.
  - **Criterio di chiusura:** Tracciare casi rappresentativi di Search e Compare con dati autorizzati, registrando la scelta effettiva del percorso e le condizioni del fallback.
- [ ] Gate 3 — Verificare brand, categorie, budget, input identificatore, locale/market e ranking su fixture
  - **In pratica:** Provare query per marchio, categoria, fascia di prezzo e identificatore; confrontare ricerca in lingue e mercati diversi e ordine dei risultati.
  - **Criterio di chiusura:** Fixture deterministiche con risultati attesi per ciascun filtro; verificare pertinenza e che prodotto, paese e valuta restino coerenti.
- [ ] Gate 4 — Verificare risultati vuoti/scaduti, fallback e assenza di incremento delle richieste al provider
  - **In pratica:** Controllare cosa accade se il catalogo locale non trova corrispondenze o le informazioni sono scadute: messaggio, fallback ed eventuale richiesta esterna.
  - **Criterio di chiusura:** Testare risultati vuoti/scaduti, nessun prezzo inventato o scaduto presentato come attuale e confronto dei conteggi di richieste senza generare traffico non autorizzato.
- [ ] Gate 5 — Misurare query e latenza, registrare esito e regressioni; accettazione o decisione esplicita sul perimetro
  - **In pratica:** Capire se la strada MySQL migliora realmente rapidità e carico, senza peggiorare la qualità della ricerca o le altre funzionalità.
  - **Criterio di chiusura:** Registrare query e tempi prima/dopo su campioni ripetibili, esiti dei test di regressione e decisione esplicita sul perimetro da mantenere.


#### Sospesi, ridimensionati o esclusi

- 5.3.4 — ⏸️ *Coupon evoluti*: Flusso automatico sospeso per decisione utente; percorso parziale esistente non equivale a fonte operativa. Verificare diritto e percorso già ammesso oppure formalizzare rinvio; nessuna riattivazione.
- 5.3.5 — ❌ *Segnalazione offerte*: Funzione pubblica esplicitamente ritirata per decisione utente e intervento confermato; preservare storico della decisione, non riaprire il modulo.

</details>

<details>
<summary><img src="assets/roadmap-status/phase-5-4.svg" width="18" height="18" alt="☑︎"> 5.4 — PWA e fidelizzazione · 🚧 <strong>53%</strong> completato · conclusi: 0 · parziali: 4 · da avviare: 0 · fuori perimetro: 0</summary>

#### Work in progress... — evidenze e residuo

5.4.1 — 🚧 Service Worker · 🟩🟩🟩🟩🟩⬜⬜⬜⬜⬜ **50%** · residuo 50% · 2/4 gate

**Acquisito / verificato**

- [x] Gate 1 — Worker implementato e versione documentata; cache limitata a risorse proprie autorizzate; [QA](QA-EVIDENZE.md)
  - **In pratica:** Il Service Worker è il componente del browser che permette gestione controllata delle risorse statiche e una PWA più resiliente.
  - **Prova / limite:** Implementazione e versionamento sono documentati; i file memorizzabili sono risorse proprie consentite, non pagine commerciali generiche.
- [x] Gate 2 — Verifica del sorgente ricostruito: esclusione di navigazione commerciale, risposte personali e risorse non ammesse; non prova di un browser reale
  - **In pratica:** Evitare che il browser conservi in modo improprio pagine account, risposte personali o dati commerciali non ammessi nella cache offline.
  - **Prova / limite:** Le esclusioni sono state riscontrate nel sorgente ricostruito. L'evidenza è statica, non una prova dell'effettivo comportamento del browser.

**Residuo da completare / verificare**

- [ ] Gate 3 — Prova browser installazione/aggiornamento, invalidazione cache, comportamento offline limitato e recupero
  - **In pratica:** Provare primo accesso, aggiornamento a nuova versione, rimozione delle vecchie risorse e uso consentito senza connessione, poi ritorno online.
  - **Criterio di chiusura:** Collaudo browser con cambio versione e rete disattivata/riattivata; controllare che non restino risorse obsolete né risposte riservate in cache.
- [ ] Gate 4 — Confermare su client compatibili e baseline effettiva l'attivazione, senza regressioni sulle superfici riservate
  - **In pratica:** Verificare il comportamento sui client compatibili con il progetto effettivamente installato, comprese le superfici che non devono essere memorizzate.
  - **Criterio di chiusura:** Confrontare versione attesa ed effettiva, controllare login/Account e percorsi commerciali, registrare esito e limiti dei client testati.

5.4.2 — 🚧 Web Push e VAPID · 🟩🟩🟩🟩⬜⬜⬜⬜⬜⬜ **40%** · residuo 60% · 2/5 gate

**Acquisito / verificato**

- [x] Gate 1 — Componenti Web Push/VAPID documentati nella famiglia .45; [cronologia](history/05-roadmap-macrofase5.md)
  - **In pratica:** Predisporre la capacità di inviare notifiche push web ad un browser compatibile tramite le componenti Web Push e il meccanismo VAPID.
  - **Prova / limite:** Componenti della famiglia .45 documentati; la loro presenza non basta a dimostrare consegna sistematica sul dispositivo.
- [x] Gate 2 — Gestione opt-in, subscription e revoca documentata a livello funzionale; [roadmap e QA](QA-EVIDENZE.md)
  - **In pratica:** Consentire all'utente di scegliere se attivare le notifiche, mantenere la sottoscrizione e poterla revocare.
  - **Prova / limite:** Flussi funzionali descritti nelle evidenze della famiglia .45; correttezza delle revoche e dei casi di errore resta da testare end-to-end.

**Residuo da completare / verificare**

- [ ] Gate 3 — Verificare consegna autorizzata anche a pagina chiusa su client compatibile e relativo esito
  - **In pratica:** Verificare che un utente che ha dato il consenso riceva effettivamente una notifica sul dispositivo anche quando la pagina del portale è chiusa.
  - **Criterio di chiusura:** Prova autorizzata su browser compatibile; registrare invio, ricezione e comportamento della notifica senza dati personali nelle prove pubbliche.
- [ ] Gate 4 — Verificare revoca, deduplicazione, scadenze, errore e recupero della sottoscrizione
  - **In pratica:** Evitare notifiche duplicate, invii a chi ha revocato il consenso e uso di sottoscrizioni scadute o non più valide.
  - **Criterio di chiusura:** Provare duplicato, revoca, sottoscrizione non valida ed errore di consegna; confermare il recupero consentito e l'assenza di invii indebiti.
- [ ] Gate 5 — Documentare copertura client/locale/mercato e apertura corretta della destinazione; accettazione
  - **In pratica:** Accertare che la notifica porti alla destinazione corretta e che lingua, mercato e client supportati siano gestiti coerentemente.
  - **Criterio di chiusura:** Documentare matrice dei client/casi testati, destinazione aperta, esiti e limitazioni; ottenere accettazione per il perimetro coperto.

5.4.3 — 🚧 Preferiti sincronizzati · 🟩🟩🟩🟩🟩🟩⬜⬜⬜⬜ **60%** · residuo 40% · 3/5 gate

**Acquisito / verificato**

- [x] Gate 1 — Intenzione di preferito persistente indipendente dalle informazioni commerciali; [checkpoint .46](../../checkpoints/v3.7.46/README.md)
  - **In pratica:** Conservare il fatto che l'utente ha scelto un prodotto come preferito anche quando titolo, immagine o prezzo disponibili temporaneamente scadono.
  - **Prova / limite:** La persistenza dell'intento, distinta dai dati commerciali, è documentata nel checkpoint .46; non implica conservazione permanente delle informazioni Amazon.
- [x] Gate 2 — Superficie Account/Preferiti esistente e UI documentata nella famiglia .45–.46; [QA](QA-EVIDENZE.md)
  - **In pratica:** Offrire all'utente una sezione Preferiti nell'Account Center in cui vedere e gestire le proprie scelte.
  - **Prova / limite:** Interfaccia disponibile e documentata nella famiglia .45–.46; questo gate riguarda la superficie Account, non la sincronizzazione fra dispositivi.
- [x] Gate 3 — Separazione concettuale e implementativa dagli snapshot temporanei, test locali LKI/Account; senza attestazione cross-device live
  - **In pratica:** Separare i dati duraturi della scelta utente dalle informazioni temporanee sul prodotto, in modo che la scadenza dello snapshot non cancelli il preferito.
  - **Prova / limite:** Separazione e test locali LKI/Account documentati; non è stata ancora attestata la sincronizzazione end-to-end su dispositivi distinti.

**Residuo da completare / verificare**

- [ ] Gate 4 — Verificare autenticazione e isolamento degli intenti tra account/mercati, in sessioni autorizzate
  - **In pratica:** Verificare che ogni utente autenticato veda esclusivamente i propri preferiti, rispettando la corretta identità di prodotto e mercato.
  - **Criterio di chiusura:** Usare account e sessioni di test autorizzati per aggiunta, lettura e rimozione; controllare che non emergano preferiti di altri account o mercati errati.
- [ ] Gate 5 — Verificare sincronizzazione reale tra dispositivi/sessioni, aggiornamento/rimozione e accettazione
  - **In pratica:** Verificare che una modifica eseguita da un dispositivo o sessione si rifletta nell'altro dopo il normale aggiornamento consentito.
  - **Criterio di chiusura:** Prova autorizzata di aggiunta/rimozione e ricarica da due dispositivi o sessioni dello stesso account, registrando convergenza ed eventuali limiti.

5.4.4 — 🚧 Alert personalizzati · 🟩🟩🟩🟩🟩🟩⬜⬜⬜⬜ **60%** · residuo 40% · 3/5 gate

**Acquisito / verificato**

- [x] Gate 1 — Soglie e intenti persistenti; controlli salva/rimuovi e distinzione alert configurati; [checkpoint](../../checkpoints/v3.7.46/README.md)
  - **In pratica:** Consentire di configurare un prezzo obiettivo, salvarlo, rimuoverlo e distinguere un alert attivo dai prodotti suggeriti da configurare.
  - **Prova / limite:** Persistenza delle intenzioni e controlli UI documentati nel checkpoint .46; questo non prova ancora l'intero ciclo di consegna delle notifiche.
- [x] Gate 2 — UI e casi con informazioni indisponibili/precedenti collaudati con fixture in sette lingue; [QA](QA-EVIDENZE.md)
  - **In pratica:** Mostrare card e controlli utilizzabili anche quando manca uno snapshot commerciale recente, evitando confusione fra prezzo aggiornato e prezzo non disponibile.
  - **Prova / limite:** Test sintetici sulle card, stati e sette lingue già documentati; i dati di prova non costituiscono rilevamenti reali di prezzo.
- [x] Gate 3 — Separazione identità/quotazione e scadenza fisica quote riscontrata nel controllo operativo, intenti intatti nel campione; [audit](AUDIT-COMPLETEZZA-2026-12-23.md)
  - **In pratica:** Separare le informazioni identificative del prodotto dalle quotazioni temporanee, eliminando le quotazioni scadute senza perdere le soglie impostate.
  - **Prova / limite:** Nel campione operativo è stata osservata l'eliminazione fisica delle quote e la permanenza degli intenti; la completa scadenza naturale dell'identità resta da attestare.

**Residuo da completare / verificare**

- [ ] Gate 4 — Documentare naturale scadenza identità, limite manuale effettivo, ritardi manutenzione e valutazione soglia solo su prezzo ammissibile
  - **In pratica:** Verificare che la manutenzione rispetti la scadenza naturale dell'identità e delle quote, il limite effettivo degli aggiornamenti manuali e l'ammissibilità del prezzo.
  - **Criterio di chiusura:** Registrare prove di scadenza, limite e comportamento in caso di ritardo della manutenzione; nessun confronto della soglia su prezzo non ammissibile o obsoleto.
- [ ] Gate 5 — Prova autorizzata del ciclo di notifica, deduplicazione e assenza di falsi alert; accettazione
  - **In pratica:** Provare il passaggio da soglia salvata a soglia raggiunta e notifica, evitando invii duplicati o segnalazioni basate su informazioni non valide.
  - **Criterio di chiusura:** Test autorizzato con stati sotto/sopra soglia e prezzo mancante/scaduto, verificando esito e deduplicazione; accettazione del comportamento e limiti.


</details>

<details>
<summary><img src="assets/roadmap-status/phase-5-5.svg" width="18" height="18" alt="☑︎"> 5.5 — Performance e qualità · 🚧 <strong>17%</strong> completato · conclusi: 0 · parziali: 3 · da avviare: 3 · fuori perimetro: 0</summary>

#### Work in progress... — evidenze e residuo

5.5.2 — 🚧 SEO strutturata · 🟩🟩🟩⬜⬜⬜⬜⬜⬜⬜ **25%** · residuo 75% · 1/4 gate

**Acquisito / verificato**

- [x] Gate 1 — Base SEO preesistente e parità delle superfici renderizzate documentate; [replatform](history/04-replatform.md), [QA](QA-EVIDENZE.md)
  - **In pratica:** Preservare la base che consente ai motori di ricerca di trovare e interpretare le superfici renderizzate del portale.
  - **Prova / limite:** Replatform e prove di parità documentate; non equivalgono a un audit SEO completo né a garanzie di indicizzazione o posizionamento.

**Residuo da completare / verificare**

- [ ] Gate 2 — Inventario canoniche, hreflang, sitemap, metadata, stato HTTP e redirect per superfici/locali
  - **In pratica:** Censire per le pagine e lingue previste URL principali, varianti linguistiche, sitemap, titoli/descrizioni, codici di risposta e reindirizzamenti.
  - **Criterio di chiusura:** Inventario confrontabile con il sito autorizzato; individuare incoerenze, URL non correttamente canonici, redirect inattesi e assenze di metadati.
- [ ] Gate 3 — Validare dati strutturati coerenti con contenuti realmente visibili e ruolo affiliato
  - **In pratica:** Controllare che i dati strutturati destinati ai motori descrivano solo le informazioni effettivamente mostrate e rispettino il ruolo di affiliato del portale.
  - **Criterio di chiusura:** Confrontare markup e contenuto visibile nelle superfici campione; testare la validità senza inventare prezzi, disponibilità o attributi non presenti.
- [ ] Gate 4 — Documentare confronto e regressioni SEO, eseguire verifiche e accettazione globale
  - **In pratica:** Verificare che interventi SEO non alterino navigazione, URL pubblici, lingua o visualizzazione delle funzionalità esistenti.
  - **Criterio di chiusura:** Confronto misurabile prima/dopo sulle superfici rappresentative; registrare errori, esiti, regressioni ed eventuali limitazioni prima dell'accettazione.

5.5.3 — 🚧 Monitoraggio errori · 🟩🟩🟩⬜⬜⬜⬜⬜⬜⬜ **25%** · residuo 75% · 1/4 gate

**Acquisito / verificato**

- [x] Gate 1 — Diagnostica applicativa e amministrativa presente, collaudi e interventi di recupero storici documentati; [audit](AUDIT-COMPLETEZZA-2026-12-23.md)
  - **In pratica:** Rendere riconoscibili malfunzionamenti applicativi con strumenti di diagnostica e controlli amministrativi già utilizzati durante lo sviluppo.
  - **Prova / limite:** I precedenti interventi e la diagnostica sono documentati; ciò non attesta un monitoraggio globale automatico o continuativo.

**Residuo da completare / verificare**

- [ ] Gate 2 — Censire eventi PHP/JS utili, severità e comportamento in errore senza invadere il perimetro privato
  - **In pratica:** Definire quali errori lato server PHP e lato browser JavaScript servono per diagnosticare un guasto, distinguendo gravità e comportamento per l'utente.
  - **Criterio di chiusura:** Elenco degli eventi e delle severità rilevanti e casi di fallback/errori; niente raccolta aggiuntiva di dati personali o payload commerciali.
- [ ] Gate 3 — Testare redazione, minimizzazione, accesso e conservazione corretta dei log
  - **In pratica:** Verificare che i log contengano solo informazioni indispensabili, non credenziali o dati non necessari, e che accesso e conservazione siano controllati.
  - **Criterio di chiusura:** Prove con eventi sintetici: redazione dei campi sensibili, accessibilità solo autorizzata, minimizzazione e comportamento alla scadenza prevista.
- [ ] Gate 4 — Verificare flusso di rilevazione/sintesi e regressioni sui percorsi rappresentativi; accettazione
  - **In pratica:** Simulare errori rappresentativi e accertare che siano identificabili e riassunti utilmente senza rompere le altre funzioni.
  - **Criterio di chiusura:** Test dei flussi di segnalazione/sintesi e recupero; registrare esito, regressioni ed eventuali lacune rimaste, con accettazione.

5.5.4 — 🚧 Browser e accessibilità · 🟩🟩🟩🟩🟩⬜⬜⬜⬜⬜ **50%** · residuo 50% · 2/4 gate

**Acquisito / verificato**

- [x] Gate 1 — Suite Account browser sintetica 1.454/1.454, sette lingue, desktop/mobile; [QA](QA-EVIDENZE.md)
  - **In pratica:** Verificare che le funzionalità Account rispondano correttamente su schermi diversi e nelle sette lingue con dati sintetici.
  - **Prova / limite:** Suite documentata con 1.454/1.454 verifiche superate; il risultato riguarda i casi Account coperti e non ogni pagina o browser esistente.
- [x] Gate 2 — Build Next, controlli di parità e attivazione 462/462, fallback/regressioni documentati; [checkpoint .46](../../checkpoints/v3.7.46/README.md)
  - **In pratica:** Controllare che la build Next produca e attivi le pagine previste mantenendo la resa delle superfici già disponibili.
  - **Prova / limite:** Nel checkpoint .46 sono registrati 462/462 controlli di parità/attivazione; i test di fallback e regressione documentati non sostituiscono la copertura trasversale.

**Residuo da completare / verificare**

- [ ] Gate 3 — Completare suite trasversale sui percorsi del registro, viewport e browser supportati
  - **In pratica:** Estendere il collaudo alle principali funzioni del registro, usando viewport e browser supportati, incluse navigazione, ricerca, comparazione e accesso Account.
  - **Criterio di chiusura:** Matrice dei percorsi con risultati attesi/ottenuti, combinazioni effettivamente testate e regressioni risolte o esplicitamente registrate.
- [ ] Gate 4 — Verifica accessibilità globale: tastiera, focus, contrasto, semantica, screen reader e accettazione
  - **In pratica:** Valutare se il sito è utilizzabile anche senza mouse, con focus visibile, contrasti adeguati, semantica corretta e tecnologie assistive.
  - **Criterio di chiusura:** Prove con tastiera, controllo focus/contrasti e lettura assistita dei percorsi rappresentativi; documentare copertura e limiti, ottenere accettazione.


#### Da avviare

- [ ] 5.5.1 — ○ *Core Web Vitals*: Scelta delle superfici, misure lab/campo distinte, budget e confronto prima/dopo; nessuna percentuale o prestazione inventata.
- [ ] 5.5.5 — ○ *Analytics first-party*: L’eventuale tracciamento esistente non prova il requisito first-party. Definire metriche, minimizzazione, consenso e verifica prima di ogni adozione.
- [ ] 5.5.6 — ○ *Ottimizzazione immagini proprie*: Inventario provenienza/diritti, misure byte/resa/LCP e confronto prima/dopo; nessuna redistribuzione di asset non autorizzati.

</details>

<details>
<summary><img src="assets/roadmap-status/phase-6.svg" width="18" height="18" alt="☐"> 6 — Frontend definitivo · Da avviare · conclusi: 0 · parziali: 2 · da avviare: 3 · fuori perimetro: 0</summary>

#### Work in progress... — evidenze e residuo

6.2 — 🚧 Lucide Icons · 🟩🟩🟩🟩🟩⬜⬜⬜⬜⬜ **50%** · residuo 50% · 2/4 gate

**Acquisito / verificato**

- [x] Gate 1 — Iconografia Account già adottata, [UI/UX](UI-UX.md) e baseline .46
  - **In pratica:** Usare un linguaggio coerente di icone riconoscibili per i comandi e le sezioni: le icone Account costituiscono il primo sottoinsieme.
  - **Prova / limite:** L'adozione nell'Account Center è documentata nella baseline .46; non è stata attestata la sostituzione di tutte le icone del portale.
- [x] Gate 2 — Attribuzioni delle icone incluse nel sottoinsieme pubblico approvato; [public-source](../../public-source/v3.7.46/README.md)
  - **In pratica:** Conservare le indicazioni di provenienza e attribuzione necessarie quando si includono le icone nei materiali autorizzati.
  - **Prova / limite:** Attribuzioni presenti nel sottoinsieme pubblico approvato; non equivale a verifica globale della provenienza di ogni asset del frontend.

**Residuo da completare / verificare**

- [ ] Gate 3 — Inventario e criteri di uso uniforme delle icone, provenienza e compatibilità di tutte le superfici
  - **In pratica:** Censire le icone di header, navigazione, Search/Compare, schede, Hub, Account, Blog e altre superfici applicabili; stabilire criteri coerenti di stile, dimensioni e significato.
  - **Criterio di chiusura:** Inventario degli asset e delle provenienze, mappa delle alternative Lucide e dei casi da preservare; controllare compatibilità e accessibilità prima delle sostituzioni.
- [ ] Gate 4 — Approvazione design, integrazione sistematica e regressioni accessibilità/UI
  - **In pratica:** Far approvare una proposta visiva uniforme, poi integrare le icone progressivamente preservando azioni, etichette comprensibili e comportamento responsive.
  - **Criterio di chiusura:** Mockup approvato, verifica delle azioni, resa visiva e focus/etichette nei percorsi interessati, confronto prima/dopo senza regressioni.

6.4 — 🚧 Design System · 🟩🟩🟩🟩⬜⬜⬜⬜⬜⬜ **40%** · residuo 60% · 2/5 gate

**Acquisito / verificato**

- [x] Gate 1 — Fondazioni storiche di token/componenti e razionalizzazione UI documentate; [origini](history/01-origini.md)
  - **In pratica:** Riutilizzare le basi esistenti di stile e componenti per evitare di riscrivere ogni elemento dell'interfaccia da zero.
  - **Prova / limite:** Fondazioni storiche documentate; non è ancora presente un inventario globale approvato di tutti i token e componenti.
- [x] Gate 2 — Rifiniture coerenti del sottoinsieme Account/Alert accettate nella .46; [checkpoint](../../checkpoints/v3.7.46/README.md)
  - **In pratica:** Prendere come riferimento le rifiniture coerenti di card e controlli Account/Alert accettate nella .46, senza perderne la funzionalità.
  - **Prova / limite:** Checkpoint documenta gli interventi nel sottoinsieme Account/Alert; non costituisce approvazione del design definitivo dell'intero portale.

**Residuo da completare / verificare**

- [ ] Gate 3 — Inventario globale dei token, componenti, stati, breakpoints e varianti delle sette lingue
  - **In pratica:** Censire colori, tipografia, spaziature, componenti comuni, stati dei controlli, dimensioni schermo e varianti delle sette lingue.
  - **Criterio di chiusura:** Mappa delle scelte e dei componenti esistenti, con duplicazioni e incoerenze rilevate; nessun nuovo framework introdotto automaticamente.
- [ ] Gate 4 — Mockup e design system unitario approvati, prima delle implementazioni generali
  - **In pratica:** Progettare una proposta unitaria per le superfici del portale, esempi di card, pulsanti e navigazione, verificando l'adattamento responsive.
  - **Criterio di chiusura:** Presentare mockup e regole del design system al responsabile e ottenere approvazione prima delle modifiche generali.
- [ ] Gate 5 — Integrazione incrementale e parità funzionale/visuale sulle superfici; accettazione
  - **In pratica:** Applicare il sistema approvato per gruppi di componenti, preservando comportamento, dati, percorsi e navigazione, comprese le lingue supportate.
  - **Criterio di chiusura:** Verificare parità funzionale e visiva ad ogni integrazione, con confronto prima/dopo, regressioni e accettazione del perimetro.


#### Da avviare

- [ ] 6.1 — ○ *Radix UI*: Non introdurre automaticamente una nuova libreria: valutare necessità, compatibilità, licenze, peso, mockup e test; fase 6 non avviata globalmente.
- [ ] 6.3 — ○ *Grafici SVG / Chart.js*: Definire dati ammissibili, correttezza, accessibilità e possibilità di fallback; niente storico prezzi o nuovi dataset.
- [ ] 6.5 — ○ *Restyling DealSeek-inspired*: Proporre e approvare mockup/design system prima delle modifiche generali; verificare tutte le funzioni esistenti, sette lingue, accessibilità e parità.

</details>

<!-- dashboard:end -->

## Piano macrofasi

**Legenda visiva permanente:** ✅ **Grassetto** = implementato e concluso nel perimetro accettato (C o C/R). 🚧 Work in progress... = intervento in corso o con verifica residua (P/C/P); non significa necessariamente che si stia lavorando in questo momento. ❌ *Corsivo* = escluso, bocciato o ritirato (E). ⏸️ = sospeso esplicitamente; ○ = da avviare (A); ↪ = ridimensionato, non attivo nel perimetro originale (R). Nessuna spunta per gli ultimi cinque casi. Le percentuali 🚧 misurano i gate documentati, non le ore o il completamento assoluto; la [base di calcolo e le prove residue](AVANZAMENTO-GATE.md) sono verificabili. Le percentuali di macrofase sono medie dei requisiti attivi: esclusi i ritirati/ridimensionati/sospesi.

**Release realizzata** = versione in cui l'intervento è documentato come implementato nel perimetro indicato. Una cella vuota significa che non è associata una release effettiva: attività non implementata, non attestata, ritirata o ancora da assegnare. Per i requisiti parziali indichiamo soltanto la componente effettivamente realizzata; non attribuiamo loro una chiusura. La previsione storica rimane nella [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md), senza assegnare adesso release future. Fonte: [cronologia](CRONOLOGIA.md) e [checkpoint finale](../../checkpoints/v3.7.46/README.md).

| Fase | Release realizzata | Stato al checkpoint | Gate residuo |
|---|---|---|---|
| ✅ **1 — Sviluppo famiglia v3.7.31** | v3.7.31 | Conclusa | Preservare baseline storica |
| ✅ **2 — Collaudo e installazione** | v3.7.31, accettata | Conclusa nel perimetro raggiunto | Test di regressione ogni release |
| ✅ **3 — Consolidamento backend** | v3.7.31, chiusura accettata | Conclusa nel perimetro accettato | Preservare autorità, controlli e compatibilità |
| ✅ **4 — Replatform Next.js** | v3.7.32–v3.7.41, chiusa su .41 | Conclusa nel perimetro accettato | Parità superfici e URL |
| ✅ **5.1 — Interoperabilità** | v3.7.42 | Conclusa nel perimetro approvato | Mantenere contratti e risorse consentite |
| ✅ **5.2 — AI-Native** | v3.7.43.5, perimetro ridotto; v3.7.44.1 Smart Titles | Chiusa ridotta per decisioni successive | Non riaprire automaticamente le sperimentazioni |
| 🚧 5.3 — Evoluzione commerciale | v3.7.44.2–v3.7.45.4, evidenze parziali | Work in progress... — 80% — Sostanzialmente implementata con limiti documentati | Recuperare solo evidenze residue coerenti con decisioni |
| 🚧 5.4 — PWA/Fidelizzazione | v3.7.45.1–v3.7.46, consolidata in parte | Work in progress... — 53% — Account e LKI consolidate | Prove end-to-end residue, ove applicabili |
| 🚧 5.5 — Performance/qualità |  | Work in progress... — 17% — In corso, non conclusa | Misure, audit SEO, errori, accessibilità, analytics e asset |
| ○ *6 — Frontend definitivo* |  | Programmata | Mockup approvato, design system, regressioni |
| ○ *7 — Collaudo conclusivo* |  | Da svolgere | Accettazione globale e dossier finale |

La transizione C (.24–.27) e la risoluzione LKI (.28 e .46) sono attività di consolidamento trasversali concluse nel loro perimetro. La loro chiusura non chiude automaticamente 5.3, 5.4 o 5.5.

## Matrice completa: 34 requisiti originari

La colonna Azione / gate descrive lo scopo originario, il valore aggiunto atteso e il criterio di completamento o la decisione successiva. Le descrizioni non ampliano il perimetro storico approvato.

Legenda: **C** concluso nel perimetro accettato; **P** documentato o parzialmente verificato, con gate residuo; **R** chiusura ridotta o decisione storica, non implementazione integrale; **A** aperto; **E** escluso/ritirato per decisione utente. C/P significa funzionalità consolidata ma prove end-to-end specifiche residue.

| ID | Requisito | Release realizzata | Stato | Azione / gate |
|---|---|---|---|---|
| 5.1.1 | ✅ **OpenAPI 3.1** | v3.7.42 | C | **Scopo originario:** Descrivere le API esistenti in OpenAPI 3.1, con esempi e schema leggibile da persone e strumenti. **Valore aggiunto:** Integrazioni più semplici, contratti espliciti, meno errori nell’utilizzo delle risorse consentite. **Azione / gate:** Mantenere schema e documentazione allineati ai contratti realmente esposti, con esempi sintetici e regressioni; completata nella .42. |
| 5.1.2 | ✅ **llms.txt** | v3.7.42 | C | **Scopo originario:** Pubblicare llms.txt per spiegare struttura, contenuti e navigazione editoriale consentita agli agenti. **Valore aggiunto:** Migliore orientamento dei client AI verso risorse proprie, senza promettere indicizzazione o ranking. **Azione / gate:** Mantenere i riferimenti aggiornati e separare informazioni pubbliche da riservate; completata nella .42. |
| 5.1.3 | ✅ **Documentazione API** | v3.7.42 | C | **Scopo originario:** Documentare ricerca e comparazione esistenti: input, campi, risposta, errori, lingua/mercato ed esempi sintetici. **Valore aggiunto:** Permettere a sviluppatori e client di capire e usare i contratti senza dipendere dal backend interno. **Azione / gate:** Aggiornare i contratti a ogni modifica autorizzata, verificare esempi e fallback, escludere payload reali e riservati; .42 accettata. |
| 5.1.4 | ✅ **Accesso controllato alle risorse** | v3.7.42 | C | **Scopo originario:** Regolare l’accesso alle risorse tramite gateway e controlli di scope, rate limit e revoca. **Valore aggiunto:** Consentire integrazioni controllate senza trasformare le API in accesso indiscriminato a dati, account o Admin. **Azione / gate:** Preservare verifica permessi, limiti, revoca e casi negativi; accesso limitato al perimetro approvato. |
| 5.1.5 | ✅ **MCP Gateway** | v3.7.42 | C | **Scopo originario:** Predisporre gateway MCP per interrogare risorse editoriali autorizzate con un contratto standard. **Valore aggiunto:** Interoperabilità con strumenti e assistenti, senza esporre dati commerciali o personali fuori dai diritti. **Azione / gate:** Conservare il perimetro MCP autorizzato e i test di accesso; nessuna compatibilità universale dedotta. |
| 5.2.1 | ✅ **AI Product Enrichment** | v3.7.44.1 (Smart Titles) | C/R | **Scopo originario:** Arricchire la presentazione del prodotto con titoli, attributi e metadati verificabili da fonti autorizzate. **Valore aggiunto:** Card e schede più leggibili, meno ridondanze e migliore comprensione del prodotto. **Azione / gate:** Smart Product Titles Advanced accettato nella .44.1: preservare identità, titolo originale, fonti e resa Search/Compare; nessuna generazione di prezzi/ASIN o espansione implicita. |
| 5.2.2 | ↪ AI Semantic Search |  | R — Ridimensionato | **Scopo originario:** Ricerca per intento, concetti e significato oltre alla corrispondenza testuale, con fallback. **Valore aggiunto:** Risultati potenzialmente più pertinenti per query naturali e varianti linguistiche. **Azione / gate:** La fase 5.2 è chiusa ridotta con autocomplete globale, non motore semantico completo; non assegnare release né riaprire senza decisione e benchmark autorizzati. |
| 5.2.3 | ❌ *Gift Finder* |  | E — Escluso / ritirato | **Scopo originario:** Assistente Gift Finder per trovare regali mediante destinatario, interessi e budget. **Valore aggiunto:** Orientare utenti senza un prodotto preciso verso un insieme di idee coerenti. **Azione / gate:** Sperimentato poi rimosso per decisione utente, perché poco utile nel perimetro osservato; nessun gate di riattivazione. |
| 5.2.4 | ↪ Orama / Fuse.js |  | R — Ridimensionato | **Scopo originario:** Valutare Orama o Fuse.js per ricerca approssimata, fuzzy o ibrida, scegliendo in funzione dei risultati. **Valore aggiunto:** Tolleranza a errori di digitazione e variante dei termini, potenzialmente migliore discovery senza infrastrutture aggiuntive. **Azione / gate:** Nessuna nuova adozione attestata; valutazione non obbliga a introdurre librerie, indici o motori in parallelo. |
| 5.2.5 | ↪ Traduzione contestuale AI |  | R — Ridimensionato | **Scopo originario:** Traduzione contestuale AI di contenuti editoriali in sette lingue, con controllo del significato e della lingua. **Valore aggiunto:** Copertura editoriale più ampia e comprensibile, non semplice traduzione cieca della UI. **Azione / gate:** UI multilingue documentata; pipeline AI integrale e copertura articolo per articolo non attestate. Nessun nuovo lavoro AI automatico; verificare contenuti già autorizzati. |
| 5.2.6 | ↪ Guide intelligenti |  | R — Ridimensionato | **Scopo originario:** Guide d’acquisto intelligenti con raccomandazioni pertinenti e filtri basati su contenuti/offerte ammesse e attuali. **Valore aggiunto:** Aiutare a scegliere attraverso criteri trasparenti anziché una lista generica. **Azione / gate:** Guide/editorialità presenti, ma integrazione AI completa non attestata; mantenere chiusura ridotta e diritti, niente nuove raccomandazioni generate automaticamente. |
| 5.2.7 | ↪ GitHub Actions AI Pipeline |  | R — Ridimensionato | **Scopo originario:** Pipeline incrementale di elaborazione AI su GitHub Actions per contenuti ammessi, con validazione e gate. **Valore aggiunto:** Ripetibilità e controllo delle trasformazioni con costo operativo minimo. **Azione / gate:** CI pubblica sintetica presente; non dimostra l’elaborazione AI di dati reali. Nessun trasferimento di payload commerciali/privati o riattivazione implicita. |
| 5.2.8 | ↪ AI Code Review |  | R — Ridimensionato | **Scopo originario:** Supportare la revisione del codice con AI su diff autorizzati, segnalando rischi o incongruenze. **Valore aggiunto:** Individuare prima errori o regressioni e migliorare la qualità del processo di revisione. **Azione / gate:** Revisione assistita svolta durante sviluppo, ma automazione integrale non attestata; non sostituire i test né inviare codice riservato. |
| 5.3.1 | 🚧 Ricerca intelligente MySQL |  | P — Work in progress... — 20% | **Scopo originario:** Ricerca intelligente sugli snapshot MySQL con brand, categoria, budget, ranking, locale e mercato. **Valore aggiunto:** Filtraggio più utile e pertinente sui dati già disponibili, risposta rapida senza nuove richieste al provider. **Azione / gate:** Implementazione riscontrata nel sorgente ricostruito; verificare percorso effettivamente attivo, input, filtri, ranking, fallback e latenza. Non riscrivere il motore; vedere [gate](AVANZAMENTO-GATE.md). |
| 5.3.2 | ✅ **Directory brand** | v3.7.44.2–.44.3 | C | **Scopo originario:** Directory Brand, indice e pagina del singolo marchio con prodotti e contenuti autorizzati. **Valore aggiunto:** Nuovo percorso di discovery per marchio, orientamento, navigazione e accesso alle offerte pertinenti. **Azione / gate:** Collaudata nella famiglia .44; preservare indicizzazione corretta, lingua/market, stato vuoto, SEO e UI. |
| 5.3.3 | ✅ **Schede dedicate ASIN** | v3.7.44.2–.45.x (rifiniture) | C | **Scopo originario:** Pagina dedicata per identificatore ASIN con gallery, informazioni consentite, recensioni se disponibili e CTA verso Amazon. **Valore aggiunto:** Accesso a maggiori dettagli, varianti, confronto e decisioni d’acquisto senza ridondanze o informazioni inventate. **Azione / gate:** Collaudata .44 e rifinita .45: preservare lightbox, miniature, titoli, link corretti, dati ammissibili e fallback se scaduti. |
| 5.3.4 | ⏸️ *Coupon evoluti* |  | P — Sospeso | **Scopo originario:** Coupon evoluti: mostrare e permettere la copia di codici validi verificati, con condizioni/fonte autorizzata e possibile acquisizione automatica. **Valore aggiunto:** Facilitare il risparmio reale e ridurre codici scaduti o non validi. **Azione / gate:** Flusso automatico sospeso per decisione utente; percorso parziale esistente non equivale a fonte operativa. Verificare diritto e percorso già ammesso oppure formalizzare rinvio; nessuna riattivazione. |
| 5.3.5 | ❌ *Segnalazione offerte* |  | E — Escluso / ritirato | **Scopo originario:** Consentire agli utenti di segnalare offerte, con moderazione e limitazione delle richieste. **Valore aggiunto:** Potenziale contributo della comunità alla qualità e scoperta delle offerte. **Azione / gate:** Funzione pubblica esplicitamente ritirata per decisione utente e intervento confermato; preservare storico della decisione, non riaprire il modulo. |
| 5.3.6 | ✅ **Prodotti simili** | Famiglia v3.7.44 | C | **Scopo originario:** Presentare alternative pertinenti e prodotti simili con informazioni attuali e ammissibili. **Valore aggiunto:** Agevolare confronto e discovery, senza obbligare l’utente a una nuova ricerca. **Azione / gate:** Collaudata famiglia .44; preservare rilevanza, non duplicazione, mercato, validità e fallback quando mancano dati. |
| 5.4.1 | 🚧 Service Worker | Famiglia v3.7.45; consolidata v3.7.46 | C/P — Work in progress... — 50% | **Scopo originario:** Service Worker con gestione versionata delle risorse proprie e autorizzate della PWA, invalidazione e fallback. **Valore aggiunto:** Più resilienza e caricamento coerente degli asset, evitando cache non consentite. **Azione / gate:** Worker e vincoli di esclusione documentati; verificare install/update, comportamento offline limitato e recupero su browser. Nessuna cache commerciale offline. [Gate](AVANZAMENTO-GATE.md). |
| 5.4.2 | 🚧 Web Push e VAPID | v3.7.45.4 (componenti Web Push; collaudo end-to-end ancora aperto) | P — Work in progress... — 40% | **Scopo originario:** Web Push tramite VAPID, sottoscrizioni con consenso, revoca, scadenze e consegna su client compatibili anche a pagina chiusa. **Valore aggiunto:** Notificare eventi pertinenti su richiesta dell’utente senza necessità di restare sul sito. **Azione / gate:** Componenti documentati; verificare consegna, controllo consenso/revoca, deduplicazione/scadenze e client/locale. Non promettere consegna E2E non attestata. [Gate](AVANZAMENTO-GATE.md). |
| 5.4.3 | 🚧 Preferiti sincronizzati | v3.7.45.x → v3.7.46 (Account; sincronizzazione da verificare) | C/P — Work in progress... — 60% | **Scopo originario:** Preferiti autenticati sincronizzati tra dispositivi e sessioni, con intenti durevoli indipendenti dai dati temporanei del prodotto. **Valore aggiunto:** Ritrovare prodotti e preferenze anche se si cambia dispositivo o l’informazione commerciale è scaduta. **Azione / gate:** Account e separazione intenti/LKI consolidate; verificare isolamento, sincronizzazione reale, rimozione e aggiornamento cross-device. [Gate](AVANZAMENTO-GATE.md). |
| 5.4.4 | 🚧 Alert personalizzati | v3.7.45.28 → v3.7.46 (LKI e UI) | C/P — Work in progress... — 60% | **Scopo originario:** Alert personalizzati per soglia prezzo, mercato e prodotto, configurazione/rimozione e verifica su osservazioni ammesse. **Valore aggiunto:** Permettere all’utente di seguire un obiettivo di prezzo senza perdere le soglie o presentare un dato scaduto come attuale. **Azione / gate:** LKI e UI soglie consolidate, scadenza quote osservata; verificare ciclo quota/identità, verifica soglie e notifica autorizzata, senza polling continuo. [Gate](AVANZAMENTO-GATE.md). |
| 5.5.1 | ○ *Core Web Vitals* |  | A — Da avviare | **Scopo originario:** Misurare e migliorare Core Web Vitals (LCP, INP, CLS) con baseline e confronti ripetibili. **Valore aggiunto:** Ridurre ritardi percepiti, instabilità del layout e interazioni lente, migliorando la fruibilità. **Azione / gate:** Scelta delle superfici, misure lab/campo distinte, budget e confronto prima/dopo; nessuna percentuale o prestazione inventata. |
| 5.5.2 | 🚧 SEO strutturata |  | P — Work in progress... — 25% | **Scopo originario:** Consolidare SEO tecnica e dati strutturati JSON-LD coerenti con ruolo affiliato e contenuto visibile; canonical, hreflang, sitemap e HTTP. **Valore aggiunto:** Facilitare comprensione e navigazione delle pagine da motori e utenti, senza promettere ranking. **Azione / gate:** Base SEO preesistente; audit complessivo e validazione delle singole superfici/lingue ancora residui. [Gate](AVANZAMENTO-GATE.md). |
| 5.5.3 | 🚧 Monitoraggio errori |  | P — Work in progress... — 25% | **Scopo originario:** Monitorare errori PHP/JS con diagnostica sanificata, eventi utili, contesto minimo e controllo di accesso/retention. **Valore aggiunto:** Individuare regressioni e malfunzionamenti senza esporre credenziali, dati utente o commerciali. **Azione / gate:** Diagnostica esistente; completare inventario eventi, redazione, minimizzazione, sicurezza e prove di rilevazione. [Gate](AVANZAMENTO-GATE.md). |
| 5.5.4 | 🚧 Browser e accessibilità | v3.7.46 (test browser eseguiti; accessibilità globale aperta) | P — Work in progress... — 50% | **Scopo originario:** Collaudi browser e accessibilità su interazioni, responsive, lingue, focus, tastiera, contrasto e semantica. **Valore aggiunto:** Ridurre regressioni visive/funzionali e rendere il portale utilizzabile da utenti e dispositivi diversi. **Azione / gate:** Suite Account e Next/parità superate; completare verifica globale dei percorsi, client e criteri di accessibilità. [Gate](AVANZAMENTO-GATE.md). |
| 5.5.5 | ○ *Analytics first-party* |  | A — Da avviare | **Scopo originario:** Analytics first-party con statistiche aggregate, finalità chiare, consenso/revoca e privacy by design. **Valore aggiunto:** Misurare l’uso e la qualità del portale senza raccolta sproporzionata o dipendenza implicita da tracciamento di terzi. **Azione / gate:** L’eventuale tracciamento esistente non prova il requisito first-party. Definire metriche, minimizzazione, consenso e verifica prima di ogni adozione. |
| 5.5.6 | ○ *Ottimizzazione immagini proprie* |  | A — Da avviare | **Scopo originario:** Ottimizzare solo immagini e asset proprietari/autorizzati con dimensioni e formati come WebP/AVIF quando opportuno. **Valore aggiunto:** Ridurre peso e tempi di caricamento mantenendo qualità visiva e responsive. **Azione / gate:** Inventario provenienza/diritti, misure byte/resa/LCP e confronto prima/dopo; nessuna redistribuzione di asset non autorizzati. |
| 6.1 | ○ *Radix UI* |  | A — Da avviare | **Scopo originario:** Valutare primitive Radix UI selezionate per elementi accessibili (ad esempio dialoghi, menu, controlli) dove davvero utili. **Valore aggiunto:** Interazioni più consistenti e accessibili, evitando di reinventare comportamenti complessi. **Azione / gate:** Non introdurre automaticamente una nuova libreria: valutare necessità, compatibilità, licenze, peso, mockup e test; fase 6 non avviata globalmente. |
| 6.2 | 🚧 Lucide Icons | v3.7.46 (adozione iconografia Account; non globale) | P — Work in progress... — 50% | **Scopo originario:** Rendere coerente l’iconografia Lucide nei componenti del portale, con etichette accessibili e gestione attribuzioni. **Valore aggiunto:** Linguaggio visivo riconoscibile e azioni intuitive senza accumulare set eterogenei. **Azione / gate:** Icone Account/attribuzioni presenti; inventario e sistematizzazione globale solo dopo design approvato, test di resa e accessibilità. [Gate](AVANZAMENTO-GATE.md). |
| 6.3 | ○ *Grafici SVG / Chart.js* |  | A — Da avviare | **Scopo originario:** Valutare grafici SVG o Chart.js per comparazioni attuali su osservazioni consentite, non uno storico permanente. **Valore aggiunto:** Rendere differenze e dati comparativi leggibili senza inventare serie temporali o nuove persistenze. **Azione / gate:** Definire dati ammissibili, correttezza, accessibilità e possibilità di fallback; niente storico prezzi o nuovi dataset. |
| 6.4 | 🚧 Design System |  | P — Work in progress... — 40% | **Scopo originario:** Design System unitario: token di colore/spaziatura, tipografia, card, pulsanti, stati, componenti e responsive. **Valore aggiunto:** Coerenza dell’interfaccia, modifiche meno costose e regressioni minori nel tempo. **Azione / gate:** Fondazioni e rifiniture Account presenti; inventario comune, mockup approvato e integrazione progressiva verificata. Non riscrivere il frontend prima dell’approvazione. [Gate](AVANZAMENTO-GATE.md). |
| 6.5 | ○ *Restyling DealSeek-inspired* |  | A — Da avviare | **Scopo originario:** Restyling definitivo responsive ispirato all’esperienza DealSeek, con una UI originale e senza duplicare asset o codice. **Valore aggiunto:** Portale più moderno e intuitivo, con navigazione e componenti coerenti, preservando il motore DealFinder. **Azione / gate:** Proporre e approvare mockup/design system prima delle modifiche generali; verificare tutte le funzioni esistenti, sette lingue, accessibilità e parità. |

**Riconciliazione storica:** la fotografia del 22 dicembre qualificava 5.3.5 come parziale sulla base della moderazione documentata. La revisione della decisione diretta precedente ha riscontrato che l'owner ha richiesto la rimozione della funzione pubblica e ha confermato il relativo intervento nella famiglia v3.7.45. Viene quindi registrata come ritirata nel perimetro corrente, senza cancellare il requisito originario o la sua storia. Il flusso coupon automatico è stato esplicitamente rinviato, non dichiarato operativo.

## Sequenza consigliata: lavorare sui gate, non sulle micro-release

| Tranche di lavoro | Obiettivo | Esito richiesto prima di accorpamento/rilascio |
|---|---|---|
| 0 — Baseline | Allineare .46 e distinguere evidenze già acquisite | Inventari e checkpoint, niente riapertura di LKI o C |
| 1 — Verifiche residue 5.3/5.4 | Recuperare prove su percorso ricerca, coupon già ammessi, Web Push e sincronizzazione | Esiti documentati o deroga esplicita, senza nuove integrazioni |
| 2 — 5.5 | Audit misurato e ottimizzazioni mirate | Performance, SEO, errori, accessibilità, immagini proprie, analytics minimizzata e collaudi |
| 3 — 6 | Progettare e realizzare frontend definitivo | Mockup approvato, token, transizione incrementale e parità funzionale |
| 4 — 7 | Collaudo globale e chiusura | Gate accettati, evidenze, limitazioni, documentazione e kit finale |

Questa sequenza è una proposta operativa, non un elenco di lavori già conclusi; non implica cinque release né scadenze fisse. Accorpare gli interventi compatibili per minimizzare l'impatto sull'utente, ma non comprimere i collaudi. La pulizia DB è una possibile attività separata, non autorizza DDL o cancellazioni. Nessun budget aggiuntivo, nuovo provider o produzione automatica.

## Come aggiornare

Il cruscotto è una vista derivata dalla matrice corrente e da [AVANZAMENTO-GATE](AVANZAMENTO-GATE.md). Dopo aver allineato evidenze, stati e percentuali, rigenerarlo con `python3 ci/verify-project-governance.py --write-dashboard` dalla root; la CI verifica che riepilogo, checklist e 34 requisiti coincidano.

Conservare la matrice di 34 ID. Applicare sempre la legenda visiva permanente: ✅ e grassetto solo a C e C/R accettati; 🚧 con “Work in progress...” ai P/C/P non sospesi; ❌ ai ritirati/esclusi; ⏸️ agli esplicitamente sospesi; ○ ai da avviare; ↪ ai ridimensionati. Gli stati sono basati su evidenza, non sulla sola pianificazione. Applicare ad ogni intervento il [protocollo di aggiornamento obbligatorio](PROTOCOLLO-AGGIORNAMENTI.md) e registrare il risultato nel [CHANGELOG](../../CHANGELOG.md). Per ogni modifica indicare decisione, release/checkpoint effettivo, prova e stato. Lasciare vuota la colonna release per i punti non ancora implementati o senza evidenza di implementazione; non attribuire release future. Preservare la previsione storica nel documento congelato. Non cambiare la roadmap congelata; se un requisito è sospeso o escluso annotare motivo e data, senza cancellarne la traccia. Percentuali e date storiche restano stime, non misure correnti.
