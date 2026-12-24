# QA, evidenze e criteri di accettazione

## Metodo

Il progetto separa collaudo statico, test di contratti/componenti, test integrati con fixture, parità delle superfici renderizzate, collaudo di infrastruttura e verifica operativa esplicitamente autorizzata. Un test sintetico verde dimostra il comportamento del caso testato, non l'equivalenza con marketplace, rete, account, database o notifiche in produzione. Le prove storiche possono riferirsi a versioni diverse: non sommare conteggi sovrapposti o parzialmente ripetuti.

## Checkpoint v3.7.46

Riferimento: [checkpoint stabile 22 dicembre](../../checkpoints/v3.7.46/README.md).

| Suite riportata e verificata per il rilascio | Risultato |
|---|---:|
| UI Account su browser, API sintetiche, 7 lingue, desktop/mobile | 1.454/1.454 |
| Ripetizione italiana su pacchetto combinato | 188/188 |
| Build Next delle superfici coinvolte (462 contenuto + 3 tecniche) | 465/465 |
| Parità DOM/record e attivazione PHP delle varianti coinvolte | 462/462 |
| Rifiuto fingerprint obsoleto / bundle non valido | 462/462 ciascuno |
| Controlli delle superfici Next non interessate | 170/170 |
| Source pin invariati | 64/64 |
| Lint PHP sull'inventario privato consolidato ricostruito | 633/633 |

La ricostruzione privata ha verificato l'inventario di 1.660 file e la catena delle operazioni di manifest. Questa è una prova di integrità della ricostruzione, non una nuova copia FTP né un installatore. Il rilascio stabile è accettato come baseline di sviluppo. Le verifiche effettuate con fixture non sostituiscono il collaudo del sito in produzione.

### LKI

Evidenza operativa separata: la cancellazione delle quotazioni scadute è stata riscontrata, senza perdita degli alert persistenti nel controllo effettuato. La scadenza fisica delle identità su un intero intervallo, la consegna end-to-end delle notifiche e il comportamento cross-device non sono certificati da quella singola verifica. Il limite configurato per aggiornamenti manuali è una decisione accettata; non si deduce dal solo rendering la sua effettiva applicazione live.

## 6.2 Lucide — collaudo offline e accettazione (manifest v3.7.46)

- Inventario source-only 1.660/1.660 verificato; Lucide 1.8.0 e licenze esistenti riutilizzate, eccezioni conservate.
- 633/633 parser PHP per ciascuna runtime di laboratorio 8.0.30 e 8.4.28; 7/7 JS modificati. Versione applicativa installata riscontrata dall’owner, nessun probe reale.
- Next 16.5.1: 635/635 build, 632 applicative, 616 byte-identiche e 16 con sole differenze di iconografia; 170/170 entry e 462/462 attivazioni catalogo per runtime; 462/462 rifiuti sorgente stale e 462/462 sidecar corrotto in PHP 8.0.30.
- Fixture Chromium: 84 confronti header, 21 Search con suggerimenti sintetici, 21 card PHP/React (84 handoff), 21 Hub, 60 icone contestuali Promotion Studio, 21 lightbox e 3 carousel. Nessun dato commerciale reale; rete esterna intercettata.
- Patch/rollback: 49 sostituzioni e zero aggiunte/rimozioni, replay integrale 1.660/1.660 in entrambi gli stati; precheck con rifiuto mismatch. Gate 3 acquisito; gate 4 acquisito dopo conferma dell’owner del precheck e collaudo finale il 23 dicembre. Registrazione distinta da accesso live indipendente, non certifica MySQL, autenticazione, Web Push o funzionamento globale e non modifica quei sottosistemi.

## 5.3.1 — Audit della ricerca MySQL e fixture (23 dicembre 2026)

- Nel sorgente accettato è presente un fallback Search su snapshot MySQL per guasti temporanei compatibili, non una ricerca MySQL primaria. Compare è escluso da questo fallback; i meccanismi della cache API non equivalgono alla ricerca sugli snapshot. L’effettiva configurazione/autorità in esercizio non è attestata.
- 301/301 casi distinti ciascuno in PHP WASM 8.0.30 e 8.4.28 (602/602 esecuzioni): sette mercati, query localizzate, ASIN, filtri e ranking di proiezione, scadenze, prezzi/valuta invalidi, deduplicazione, selezione o rifiuto del fallback. TTL configurato con fixture; nessuna interrogazione MySQL reale o richiesta provider.
- I filtri interni non dimostrano copertura pubblica; il fallback attuale è limitato e non sostituisce una risposta riuscita. Gate 2–5 residui: percorso effettivo con autorizzazione, copertura pubblica, integrazione MySQL e quantità richieste, misure e decisione sul perimetro. Resta 1/5, 20%; nessuna modifica applicativa. Report/fixture dettagliati solo in Draft privata.

## Account Center — candidato di rifinitura (23 dicembre 2026)

- 7 sostituzioni e 1 SVG, manifest applicativo v3.7.46 immutato; 1.661/1.661 file replay candidato, 1.660/1.660 rollback, precheck Python con rifiuto dello stato non corrispondente; PowerShell non eseguito nativamente.
- PHP WASM 8.0.30 e 8.4.28: 633/633 parser per runtime, JS syntax PASS. Store e payload con adattatore PDO sintetico: 137/137 casi per runtime, inclusi soglia vuota, limite, sessione, mismatch della soglia simulato e rollback. Callback 9/9, preset 120/120, conteggi 70/70 fixture.
- Vista PHP e JS/CSS reali in Chromium con shell semplificata e risposte sintetiche: 1.358/1.358 asserzioni su 42 combinazioni di sette lingue e sei larghezze (320–1600 px); 156/156 aggiuntive, tastiera, filtri, prezzo limite e titolo ospite. Nessun overflow riscontrato nei casi; nessuna richiesta provider ha raggiunto la rete. Non è verifica concorrente MySQL reale o collaudo di produzione.
- Candidate: titoli, preferiti, conteggi disponibili, placeholder, gruppi e soglia vuota. Nessuna nuova release; attendere precheck e collaudo finale dell’owner. Consultare solo privatamente manifest ed evidenze ripetibili; non riaprire altri gate.

## Account Center — seconda correzione candidata (23 dicembre 2026)

- 1.661/1.661 replay candidato e rollback verso il candidato precedente; sette sostituzioni e due prerequisiti invariati, precheck 9/9 più manifest e archivi nei tre stati, rifiuto di base errata. PHP WASM 8.0.30/8.4.28: 633/633 parser e 5/5 casi brand per runtime; 91/91 casi di contratto snapshot collezioni.
- 1.141/1.141 asserzioni Chromium su 42 combinazioni lingua/larghezza, più 32/32 supplementari: LKI per tutte le superfici pertinenti e mercati anche senza alert, capability falsa disabilitata esplicitamente, annullamento/consenso mock, conservazione draft, soglia vuota, CTA, conteggi e layout. Nessun overflow nelle fixture. Vista effettiva PHP con shell semplificata e risposte sintetiche, nessuna richiesta reale al portale o provider. Nessuna verifica MySQL o live indipendente.
- Conservare manifest e rapporto privati; owner deve validare precheck/collaudo. Non attribuire a questo intervento una release o un gate nuovo.

## Account Center — terza correzione candidata, diagnostica LKI (23 dicembre 2026)

- 10 sostituzioni, 4 prerequisiti invariati; replay candidato e rollback 1.661/1.661, precheck 14/14 più manifest e archivi nei tre stati, rifiuto di stato errato. PHP WASM 8.0.30/8.4.28: 633/633 parser, 14/14 casi selezione conteggi e ammissione, 83/83 diagnosi retention/renderer e 57/57 lettura diagnostica e 9/9 autorizzazione controller per ciascun runtime; fixture con PDO sintetico, non MySQL live.
- 1.525/1.525 asserzioni Chromium su 42 combinazioni lingua/larghezza, più 43/43 supplementari: refresh autorizzato/nascosto, CTA, riquadro esplora, date/label, conteggi e controlli soglia preservati. Shell semplificata, risposte sintetiche, nessun overflow nelle fixture; nessuna richiesta reale al portale o provider.
- Diagnostica mostrata solo al responsabile Admin autorizzato su richiesta esplicita, senza modifiche, purge, cambio soglia/quote o richiesta Amazon. Accertamento della causa effettiva e accettazione live ancora pendenti; mantenere sorgente e gate invariati.

## Account Center e card portale — quarta correzione candidata (23 dicembre 2026)

- 14 sostituzioni, 9 prerequisiti invariati; replay candidato e rollback 1.661/1.661 percorsi con hash, precheck 23/23 più manifest e archivi, rifiuto stato errato. PHP WASM 8.0.30 e 8.4.28: 633/633 parser e 14 viste per runtime; 2.701/2.701 asserzioni Chromium su 42 combinazioni lingua/larghezza, più 71/71 supplementari.
- LKI: 43/43 osservazione manutenzione/clock, 33/33 esecuzione scheduler simulata, 151/151 parità validatore configurazione e diagnostica redatta per ciascun runtime (454 esecuzioni). Verificati esiti 204/404/429/503, scadenze versus snapshot validi, incidenti sticky, backlog e rollback SQL sintetico; nessuna modifica ai predicati di ammissione o retention. Evidenza operativa owner: cron regolare, HTTP 503; Admin indica configurazione privata non valida/non leggibile. La verifica FTP dell’owner ha documentato permessi non conformi; ripristino richiesto e cron da ricollaudare. Nessun test o correzione live indipendente.
- Card portale: 184/184 casi PHP per runtime e 70/70 asserzioni Chromium/React su sette lingue e due viewport, 462/462 impronte route HTML; tre bundle aggiornati solo nei fingerprint di input e sidecar. Nessun nuovo prezzo, tipo fittizio, modifica TTL o policy della cache. Fixture isolate: non coinvolgono MySQL reale o provider. Attesa precheck e accettazione owner; nessun nuovo gate né release.

## Admin — allarme permessi LKI (quinta correzione candidata, 23 dicembre 2026)

- Una sostituzione, 23 prerequisiti invariati; replay candidato e rollback 1.661/1.661, precheck 24/24 più manifest e archivi. PHP WASM: 94/94 asserzioni per runtime 8.0.30 e 8.4.28 con dashboard effettiva e shell comune, file regolare e anomalo, ripristino, ruoli e sessioni simulative. Il runtime 8.0 ha richiesto un polyfill esclusivamente della fixture per una dipendenza AdminSystem preesistente (PHP 8.1); non incluso nella patch. Runtime live riferito PHP 8.4.29.
- Chromium: 64/64 asserzioni su 8 viewport/tema, visibilità, link, semantics e focus. Nessun accesso al file privato effettivo, nessuna richiesta reale al portale/provider, nessun deploy. Attesa accettazione owner e collaudo operativo del cron. Non aumentare i gate.

## Admin — card Dashboard LKI e ripristino (sesta candidata, 23 dicembre 2026)

- Quattro sostituzioni, 22 prerequisiti invariati; replay candidato e rollback 1.661/1.661 e precheck 26/26, manifest, archivi, rifiuto stato errato, anche da quarta candidata con rollback distinto. 194/194 casi dashboard e metadata/ripristino con filesystem sintetico e 72/72 casi del dispatcher POST reale con auth/PDO sintetici per ciascun runtime PHP WASM 8.0.30/8.4.28. Ripristino riuscito, codice ordinario senza MFA recente, CSRF, revoca, ruoli, file assente, symlink e directory non protette, contenuto invariato e nessuna modifica al file estraneo. PHP 8.0 usa il polyfill di fixture già documentato per la dipendenza AdminSystem.
- Chromium: 96/96 asserzioni, otto combinazioni viewport e tema, unica card nel cockpit, stato, form e payload esatto, focus e assenza overflow. Risposta di navigazione simulata; il dispatcher verifica il redirect 303 separatamente. Non è verifica PHP/FTP effettivi su AlterVista. Nessuna prova MySQL reale, richiesta Amazon, deploy o nuovo gate.

## Riarmo straordinario del solo incidente prezzi LKI (23 dicembre 2026)

- Attestazione owner separata: permesso atteso, cron 503, ricevuta fresca; query aggregata conferma flag storico prezzi e assenza di scadenze correnti. Approvazione al riarmo controllato; nessuna prova indipendente in produzione.
- Cinque sostituzioni, 22 prerequisiti invariati; replay candidato e rollback 1.661/1.661, 27/27 precheck, manifest e archivi. PHP WASM 8.0.30/8.4.28: 88/88 scheduler, riarmo e Bridge effettivi con PDO sintetico, 55/55 dispatcher Admin, renderer e protezione degli audit per runtime (286 esecuzioni). Test positivi e negativi di lock, rollback atomico, autorizzazione, flag storico, scadenze, autenticità e clock; nuovo ciclo firmato necessario, 204 simulato, nessuna cancellazione prodotto o riarmo ripetuto. SHA e script privati, nessuna prova MySQL/provider reale.
- Non dichiarare ripristino operativo prima di nuovo cron firmato, diagnostica e collaudo owner. Nessuna modifica degli altri gate.

## LKI — compatibilità hosting approvata (23 dicembre 2026)

- Entrambe le basi candidate verificate: 1.661/1.661 file replay e rollback, precheck 27/27 più manifest/archivi, rifiuto stato errato. Quattro sostituzioni dopo il riarmo oppure otto sopra la sesta; stesso candidato finale.
- PHP WASM 8.0.30/8.4.28: 198/198 casi validatore/config e HMAC dei due cron Account immutati; 89/89 casi scheduler/riarmo/Bridge con il nuovo modo esplicito, 205/205 casi Dashboard e ripristino e 55/55 dispatcher/renderer e audit per ciascun runtime. Fixture PDO sintetiche, nessun MySQL live. Preservati i rifiuti di modi non autorizzati, confine assente/ampio, path non canonico, link, chiavi/schema errati, firma invalida, e blocco indipendente hard retention.
- Eccezione accettata esplicitamente dall’owner, senza prova indipendente di isolamento OS. Non affermare equivalenza di sicurezza o ripristino lato hosting; verificare precheck, diagnostica e cron firmato. Nessun nuovo gate né release.

## LKI — ripristino riferito e ritiro delle capacità straordinarie

- Owner: screenshot Cloudflare delle 13:14:32 CET con esito positivo del ciclo ordinario; nessuna interrogazione indipendente del server. Non equivale ad accettazione di tutte le correzioni Account.
- PHP WASM 8.0.30/8.4.28: 181/181 validatore e HMAC, 37/37 scheduler con PDO sintetico, 28/28 dispatcher e protezione degli audit per ciascun runtime; 492 esecuzioni. Successo firmato 204 sintetico, rifiuto 404/429/503 nelle condizioni corrispondenti, conservazione delle violazioni storiche, rifiuto dei due POST ritirati e assenza delle capacità straordinarie. Nessun MySQL/Amazon live. Audit del riarmo già avvenuto conservato; policy hosting e tempi invariati. Accettazione del nuovo candidato pendente.
- Notifiche: 24/24 casi Store/Runtime per ciascun runtime; 23/23 asserzioni stato browser simulato (sette lingue), sintassi JavaScript verificata. Lint 633/633 PHP per runtime. Patch e rollback riprodotti 1.661/1.661; 27/27 precheck, checksum e ZIP verificati. Non costituisce prova di invio Push reale o persistenza di preferenza oltre la vita delle iscrizioni.

## Preferenza notifiche Account MySQL — migrazione candidata (23 dicembre 2026)

- 5 sostituzioni sorgente, SQL separati dalla patch. Replay e rollback 1.661/1.661; 28/28 precheck più manifest e hash degli archivi/script. Campo nullable dedicato; backfill conserva esclusivamente il consenso da iscrizioni non scadute e non altera registrazioni/consegne, nessun invio.
- PHP WASM 8.0.30/8.4.28: 51/51 per runtime Store, Runtime, job e migrazione equivalente su PDO/SQLite sintetico; 38/38 JS stato browser simulato (sette lingue), sintassi verificata. 140 verifiche sintetiche, 633/633 parser PHP per runtime. Claim autocommit durabile prima di esperire il send, nuova verifica sotto lock account immediatamente prima del provider; test fallimento commit successivo, revoca, assenza/invalidità schema, rifiuto cross-account, scadenze, backfill idempotente. Il test concorrenza è simulato, non una verifica multi-connessione MySQL.
- Tentativo MySQL locale 8.0.46 isolato: inizializzazione riuscita, avvio bloccato dall'ambiente sull'apertura del socket; nessun esito MySQL effettivo attribuito. Precheck effettivo struttura/aggregati, backup, barriera drenata, ALTER INSTANT e collaudo owner ancora necessari. Nessun accesso DB reale, deploy o provider; nessun gate chiuso.

## Testi per l’esperienza di acquisto — candidata

- Owner: postcheck MySQL effettivo via screenshot, colonna e backfill coerenti; screenshot Account con preferenza attiva e browser collegato. Non è verifica indipendente o accettazione complessiva.
- 13 sostituzioni; 1.661/1.661 replay/rollback, 32/32 precheck più manifest e checksum. 633/633 parser PHP, 140/140 controlli delle traduzioni effettive per ciascun runtime PHP WASM 8.0.30/8.4.28; JS 95/95 browser simulato, sette lingue, stati e messaggi (nessuna chiamata provider). 462/462 HTML statici e record invariati, tre fingerprint e sidecar ricalcolati. Nessun nuovo gate né prova live della candidata testi.

## Chiusura Account Center (accettazione owner 23 dicembre 2026)

- 13:54 CET: owner conferma esito complessivo soddisfacente e chiusura. Precedenti schermate attestano successo cron LKI, postcheck MySQL e connessione browser; distinguere da test end-to-end indipendenti, non eseguiti. Collaudi sintetici dei singoli candidati già riportati, senza sommare suite sovrapposte.
- Consolidamento: 1.661/1.661 file, 25 modifiche e un nuovo SVG rispetto ai 1.660 file Lucide. Verifiche complete dei blob Git/percorsi/byte sul remoto privato e inventario SHA-256 locale; replay cumulativo e rollback 1.661/1.661 e 1.660/1.660 con rimozione esplicita dell’unico nuovo file. Nessuna pubblicazione codice privato, nessun altro gate o modifica schema.

## Candidato cap dedicato Brand e hero directory — 23 dicembre 2026

- Owner: ciclo Worker HTTP 204; registro automatico IT creato e 458 identità nel JSON fornito. Prova di scoperta e selezione, non di nuovo aggiornamento Amazon. Pannello evidenzia cap locale disattivato e quota ufficiale ignota; il blocco preventivo con residuo non finito è riprodotto.
- 1.331/1.331 test budget per runtime, incluse decisioni degli altri consumatori identiche alla baseline, cap finito identico, massimo dedicato 12, TPS/UTC/hold, stato incompleto e percorso effettivo del repository SQL con PDO sintetico (commit, contesa simulata, checksum, esito non confermato). 183/183 Brand/hero per runtime; 137/137 rotazione, 5/5 ingressi endpoint isolati, 161/161 scoperta, 21/21 ingresso acquisizione e 1.204/1.204 render conteggi per runtime. 638/638 parser e 14/14 fingerprint/revisioni per PHP WASM 8.0.30 e 8.4.28. Nessuna acquisizione reale o contesa nativa.
- 9 sostituzioni, 1.667/1.667 replay e rollback, 59/59 precheck. 462 route/HTML statici identici, fingerprint/sidecar del renderer ripinnati. Artefatti privati in Draft `4d41186fb86825bea90c01aa3b962a62740e1532`. Pin accettato e gate invariati, prova operativa e accettazione pendenti.

## Candidato scoperta automatica Brand — 23 dicembre 2026

- Owner riferisce creazione/configurazione/attivazione Worker e chiede che i marchi siano scoperti automaticamente. Schermata senza prime esecuzioni visibili; non attestare attività reale o accettazione.
- 161/161 nuove verifiche per PHP WASM 8.0.30 e 8.4.28 su selezione dei marchi, provenienza e deduplica, SQL in sola lettura tramite PDO sintetico, errori/incompletezza, coda persistente distinta per mercato, turni (60 marchi oltre la finestra limitata) e capacità di pubblicazione. 21/21 per runtime sul percorso di ingresso acquisizione sintetico fermato prima del trasporto. 137/137 verifiche rotazione e 5/5 ingressi endpoint isolati per runtime; 125/125 regressioni Brand per runtime; 1.204/1.204 rendering conteggi per runtime, sette lingue. 638/638 parser e 14/14 revisioni/fingerprint per runtime; 21/21 Worker invariato.
- 7 sostituzioni, un nuovo file, inventario/rollback 1.667/1.667 e 1.666/1.666, 58/58 precheck inclusi prerequisiti; nessun template/HTML statico modificato. Artefatti e prove private Draft `8cf7be074595dae7df19ec7d65d4216733dc4c1c`; albero source accettato invariato. Nessun provider reale, MySQL live, contesa nativa o deploy verificati. Non attribuire gate aggiuntivi.

## Candidato rotazione permanente Brand e conteggi — 23 dicembre 2026

- 274/274 verifiche funzionali (137 per runtime), 10/10 ingressi endpoint simulati (5 per runtime), 1.274/1.274 parser e 14/14 revisioni/fingerprint per PHP WASM 8.0.30 e 8.4.28. 21/21 firma Worker e risposte simulate, senza trasporto effettivo.
- 2.408/2.408 fixture PHP/Next su conteggio aggregato, 7 lingue, stati vuoti/solo alternative, deduplicazione e un solo percorso di acquisizione; 250/250 regressioni Brand. 462 HTML statici invariati; replay 1.666/1.666, rollback 1.661/1.661; 57/57 precheck. Il rollback richiede rimozione esplicita dei cinque soli nuovi file dopo verifica, non dati/lock/cache/config privata.
- Verifiche isolate, non prova del MySQL reale, della contesa lock nativa o della cardinalità Amazon. Nuovo scheduler disattivato, configurazione e prima prova reale da autorizzare. Evidenze in Draft privata `16168cc16e321adaf8c7d5787b1a09b13d2bde7e`. Nessuna promozione o chiusura gate.

## Candidato controlli grafici e strategia Brand — 23 dicembre 2026

- 458/458 controlli Chromium in fixture su portal/Search/Blog, 7 lingue, desktop/mobile/touch, scroll, hover, focus e interazione. 633/633 parser e 14/14 revisioni e fingerprint con PHP WASM 8.0.30 e 8.4.28. 13 sostituzioni, 1.661/1.661 replay/rollback, 42/42 precheck, 462 HTML statici invariati.
- PDF owner: Adidas ha una sola offerta primaria e zero aggiuntive al momento osservato; dati live non verificati indipendentemente. Piano per alimentazione persistente tramite scheduler firmato, rotazione limitata e budget comune approvato per sviluppo disattivato. Test live/scheduler, configurazione, quote effettive e accettazione restano distinti. Evidenze private Draft `64bfa0154dd8fcbdcff083d2075a171efd0c7b00`.

## Candidato Brand e deduplicazione — 23 dicembre 2026

- 83/83 casi commerciali e 42/42 controlli sui template renderizzati per PHP WASM 8.0.30 e 8.4.28; 798/798 controlli Chromium sandboxati (7 lingue, Brand/Collezioni, 1440/768/375/320 px, stato, tastiera/focus e logout); 633/633 parser e 140/140 testi per runtime. 17 sostituzioni; 1.661/1.661 file replay e rollback; 37/37 precheck più manifest e archivi. Identici 462 record/HTML statici, fingerprint e sidecar ricalcolati.
- Prove sintetiche: selezione dopo deduplicazione, conflitti, scadenze, limiti, marca/mercato esatti, coerenza directory/dettaglio/Preferiti, assenza di doppioni fra pagine primarie e supplementi; stato parziale senza falsa precisione. Prove layout via fixture isolate, non sul sito operativo.
- Rilevazioni filtrate o metadati storici non conservati non sono recuperabili in sola osservazione. Conservare limiti esistenti, nessuna richiesta aggiuntiva al provider. Sorgente accettato e QA pubblico invariati, evidenze private Draft `857b7575c1243e18c7e0e42e1b7c31fbf3090573`. Precheck, prova owner e verifica effettiva dei dati rimangono distinti; gate invariati.

## Audit «Altre occasioni da non perdere» — 23 dicembre 2026

- Baseline accettata 1.661/1.661 percorsi e SHA-256 verificati, rimasta immutata. PHP WASM 8.0.30 e 8.4.28: 38/38 casi per runtime su logiche esistenti, sette lingue, Brand corrente, selezioni tematiche e filtri; seconda suite 29/29 per runtime, sovrapposta in parte, verifica il difetto filtro-sconto prima della deduplicazione e i sette mercati. TTL di fixture 4 e 12 ore, non impostazione reale verificata.
- Evidenza sintetica: un'osservazione scontata precedente può essere mantenuta pur essendovi una più recente non scontata. Non si dichiara regressione live senza prova. Proposta per Brand senza nuovi aggiornamenti commerciali e con conteggio deduplicato, non ancora implementata. Nessun DB reale, provider, deploy o nuovo gate.

## QA pubblica a budget zero

| Perimetro | Evidenza |
|---|---|
| 128 originali autorizzati | [CI 51157622544](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51157622544) — percorso, integrità, formati, sintassi e fixture |
| 138 candidati adattati | 80 file autonomi di laboratorio + README e manifest, 138/138 mappature private; [CI 51160075333](https://github.com/staffyouandus-creator/DF-Project-QA/actions/runs/51160075333) |
| Adattamenti PHP | 10 file lint complessivi, 42 test dimostrativi |
| Adattamenti JavaScript | 9 file sintassi, 21 prove di componenti/DOM sintetico |
| Adattamenti visuali | 42 SVG in inventario, 40 nuovi SVG del gruppo visuale verificati e renderizzati localmente |
| Infrastruttura sintetica | OpenAPI/contratti e 3 test di comportamento del worker locale |

La QA degli adattamenti non esegue il motore reale. Composer generato e browser reale per quel laboratorio non sono stati eseguiti; PHP 8.0 è l'obiettivo di compatibilità, non una runtime suite eseguita esattamente su 8.0 nell'ultimo laboratorio. La CI pubblica usa commit e manifest verificati, fixture e isolamento di rete per l'esecuzione.

## Verifiche documentali e distinzione delle suite

La CI Root controlla la documentazione corrente, la matrice dei 34 ID, la regola visiva, i collegamenti interni e l'integrità dei due subset. La QA sintetica rimane separata in DF-Project-QA e ancorata a commit immutabili; se cambiano i contenuti da collaudare, aggiornare il pin e attestare la nuova combinazione Root/QA. Le sei suite verdi del riallineamento dei repository sono prove specifiche, non un nuovo collaudo del portale. Le verifiche eccezionali contro il gateway reale sono distinte e manuali con consenso esplicito, non eseguite nel presente audit.

### Brand ibrido, Admin e hero SEO — 23 dicembre 2026 (candidato)

Evidenze private Draft `b3eef8461a4cbafd4c4c11a4e1d2633e7564fb10`: 388/388 verifiche su record completi sintetici (soglie esplicite, senza limite dedicato, oltre 24h, scadenze, deduplicazione, precedenza/equità); 46/46 ingressi schedulati simulati (selezione del marchio visitato senza trasporto); 2.668/2.668 budget; 2.720/2.720 validazione e rendering Admin +90/90 pattern HTML, reset dei soli nuovi override e verifica del precedente validatore; 394/394 Brand/hero, 322/322 scoperta, 274/274 rotazione, 10/10 endpoint isolati, 250/250 regressioni Brand e 2.408/2.408 conteggi; 1.278/1.278 parser +28/28 fingerprint/revisioni. PHP WASM 8.0.30 e 8.4.28, 462 HTML statici invariati. Replay 1.668/1.668, rollback sorgenti 1.667/1.667, precheck 73/73. Nessuna chiamata Amazon, acquisizione di dati reali, prova nativa della contesa, deploy o test MySQL live. Valori oltre 24h autorizzati come configurabilità di test: documentare termini Amazon e non confondere durata con aggiornamento verificato; nessun cambio ai default generali. Prima del rollback ripristinare dal nuovo Admin entrambi gli override dedicati, non rimuovere revisioni di audit. Nessun avanzamento gate attestato.


### Brand in tempo reale, hero e indice sticky — 23 dicembre 2026 (candidato)

Evidenze private Draft `b0302ad793926d9a168fcfd4b266f6bc967e1335`: 126/126 nuovi test del percorso realtime (firma circoscritta, input non autorizzato, scadenze, pacing/riserva, percorso di acquisizione effettivo con SQL/lock/trasporto simulati, pubblicazione esatta e dedup), 59/59 browser reale offline (un solo POST, letture limitate su attività concorrente, inserimento nuove card, stato, focus, preferiti anonimi, share e compare); 266/266 hero in 7 lingue, 127/127 sticky su desktop e mobile e navigazione tastiera/anchor; 388/388 regressioni ibrido, 46/46 ingresso cron, 2.668/2.668 budget, 274/274 rotazione, 10/10 endpoint isolati, 322/322 scoperta, 250/250 Brand regressioni, 2.408/2.408 conteggi, 1.284/1.284 parser e 28/28 fingerprint/revisioni. PHP WASM 8.0.30/8.4.28, 462 HTML statici immutati; 81/81 precheck, 1.672/1.672 replay e 1.668/1.668 rollback. Nessuna richiesta Amazon, DB reale/contesa nativa, Account autenticato live o installazione provati. Restano necessari precheck owner e verifica della nuova pubblicazione realmente ottenuta; cifre e quote non simulate come live. Nessun avanzamento gate attestato.


### Rifinitura hero Brand e Confronta — 23 dicembre 2026 (candidato)

Owner riferisce «funziona» per il realtime alle 17:52 CET; non costituisce un probe indipendente né una prova numerica del consumo/nuova pubblicazione. Draft privata `4ffc9969d7087de6c241a526ecf0d745a79ed9c4`: 560/560 verifiche hero in sette lingue, escaping e invarianti directory/scheda prodotto; 52/52 browser Chromium offline con card effettive sintetiche su desktop/mobile, hover, focus, touch, moto ridotto e colori forzati. PHP WASM 8.0.30/8.4.28: 1.284/1.284 parser, 28/28 revisioni/fingerprint; 462 HTML statici identici. 10 sostituzioni, precheck 81/81, replay e rollback 1.672/1.672. Nessun nuovo test live o provider; nessun cambiamento a quota, durata, schema, cron o gate. Collaudo grafico owner confermato alle 19:13 CET.

### Consolidamento finale Brand e prossima priorità — 23 dicembre 2026

Owner accetta realtime alle 17:52 e rifiniture alle 19:13 CET; source-only privato `562f0140cf3da0d2202281d6a8200d542524e343`, 1.672/1.672 blob, percorsi e byte remoti verificati sul tree prospettico. Otto precheck applicati a baseline e candidate mediante replay ordinato; inventario SHA-256 esatto. Non equivale a prova indipendente live o trasporto Amazon. 53 sostituzioni, 11 aggiunte dal pin Account, nessuna cancellazione. Riscontro sorgente su TTL Brand: 0 o >1440 può rendere leggibili generazioni oltre la finestra contrattuale, non attestata barriera indipendente. Non usare dati coperti sul live con valori di test. Non modificare la configurazione; nessuna prova provider reale. QA pubblica pin invariato. Nuovo ciclo Admin: [piano Admin Center](PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md); audit e mockup precedono il codice; gate invariati.

## Matrice dei gate residui

| Ambito | Test/criterio di chiusura |
|---|---|
| Ricerca intelligente MySQL | Tracciare percorso effettivamente attivo, parità delle ricerche, ranking e fallback con input sintetici/ammessi; non attivare nuovi provider |
| Coupon | Verificare solo percorso già autorizzato, diritto e validità oppure registrare rinvio/deroga; integrazione automatica sospesa, nessuna attivazione implicita |
| Segnalazioni offerte | Funzione pubblica ritirata per decisione utente; non riaprirla per ottenere un test verde |
| Web Push | Opt-in/revoca, deduplicazione, esito consegna autorizzata su client compatibili, stato a pagina chiusa, ciclo sottoscrizione e click con lingua/market corretti; nessuna notifica reale non autorizzata |
| Preferiti e soglie | Prova di sincronizzazione autorizzata su dispositivi/sessioni; persistenza dell'intento, scadenze e casi mancanti |
| LKI e quota | Scadenze naturali identità/quote, intenti intatti, ritardo/manutenzione, limite deciso e contatori distinti da chiamate riuscite; osservazione autorizzata, nessun consumo quota solo per QA |
| Performance | Misurare prima e dopo sui percorsi principali; distinguere sintetico/lab e campo, attenzione a LCP/INP/CLS, query count/p95, errori e byte; fissare budget dopo baseline |
| SEO | HTTP/canonical/hreflang, metadata e structured data coerenti, sitemap e redirect; nessun claim di ranking |
| Sicurezza e privacy | Accessi separati, validazione, log redatti, retention, regressioni dei controlli, consenso |
| Accessibilità | Tastiera/focus, semantica, contrasto, testo, comportamento mobile, scorrimento |
| Analytics first-party | Verificare consenso prima della raccolta, revoca, minimizzazione, aggregazione, finalità, copertura locale e assenza di dati non autorizzati; integrazione esistente non dimostra lo scopo first-party |
| Immagini proprie | Diritto/provenienza, resa e dimensioni responsive, confronto byte e LCP/visual; non ripubblicare immagini di terzi non autorizzate |
| 6.2 Lucide Icons (accettato, 4/4 gate) | Audit/inventario icone e provenienze, mockup approvato, compatibilità, integrazione progressiva, test desktop/mobile di azioni, accessibilità e regressioni; [piano mirato](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) |
| Fase 6 e design system | Mockup approvato, token/componenti/stati, librerie motivate e licenze, grafici su dati ammessi, verifica sette lingue, tastiera e parità desktop/mobile |
| Continuità e hosting | Verificare baseline effettiva, versione/estensioni runtime supportato e disponibilità hosting, prova ripristino privata, backup e rollback; nessun cambio non autorizzato |
| Rilascio | Precheck, diff e manifest, rollback, patch installata e conferma della versione e del collaudo |

**Criterio di chiusura:** per ogni requisito applicabile, documentare casi positivi e negativi, versione, ambiente, risultato, prove residue e accettazione o deroga esplicita. Per un requisito P/C/P la sola presenza del codice o il successo di una fixture non autorizzano lo stato C. Le decisioni di ritiro/riduzione/sospensione non sono gate di riattivazione. I test su tutte le superfici del [registro funzionalità](REGISTRO-FUNZIONALITA.md) devono rispettare privilegi e autorizzazioni.

Il collaudo finale deve raccogliere prove con versione, contesto, esiti e casi non eseguiti. Le percentuali di avanzamento storiche non costituiscono rilevazioni correnti. 


## 23 dicembre 2026 — Prima fase Admin Center, verifica documentale e audit statico

Verifica offline sul kit v3.7.46: integrità del kit 499/499, sorgenti 1.672/1.672, Root 329/329, QA 49/49 e archivi storici 20/20; governance 34/45. Ripetuta sintassi JS su 10 asset Admin senza errori. Confronto delle copie sorgente: nessun percorso aggiunto, rimosso o modificato. Audit visuale e funzionale basato su sorgente; prototipi isolati con dati sintetici, non prove di produzione. Non eseguiti test browser/PHP del pannello, connessioni a database, provider o sito installato. Il riferimento installato rimane dichiarato dall’owner. Dopo approvazione della proposta: prove DOM/contratti, responsive, tastiera, accessibilità, sicurezza e precheck/rollback secondo il [piano mirato](PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md). Non si aggiungono gate e non si dichiarano nuove funzionalità accettate.


## 23 dicembre 2026 — Candidato Admin Center dopo approvazione mockup

Verifica sintetica isolata: 8 sostituzioni Admin e 1.664/1.672 file invariati; lint PHP-WASM 8.0.30/8.4.28 6/6; 24 fixture HTML con confronto 73 form e 545 firme di campi/option/submit; test Dashboard renderer e browser 32 fixture, 400 assert, 38 scenari Chromium; 82 scenari integrati e 593 verifiche, zero fallimenti. Stampa locale: 9 scenari, 154 controlli, quattro PDF da fixture PHP renderizzate, schede autorizzate caricate, stato ripristinato, nessuna richiesta aggiuntiva. Nessun server/DB/provider reale; shell completa su 8.0.30 ha limite preesistente (prima e dopo), lint e fixture isolate nei due runtime come indicato; PHP 8.4.28 render PASS. Precheck 24/24 + manifest e ZIP, replay/rollback 1.672/1.672. Pacchetto privato Draft `3c8067a354b3da8cc242bd80ff560afc5edd5cc5`; attendere precheck live autorizzato e collaudo owner. Nessuna nuova release accettata, gate immutati.


## 23 dicembre 2026 — Admin Center: rifinitura globale e cockpit (candidato 02)

Candidato offline privato Draft `a643bb1cd1d884c27db843213daa0c2108ca8b5c`. Diff cumulativo 19 sostituzioni + 1 aggiunta interna, 1653 invariati; da 01, 18 + 1. Nessuna modifica di ingressi, controller, protezioni, frontend pubblico o schema. Precheck 43/43 + manifest per entrambe le alternative, replay 1673/1673, rollback 1672/1672 e controlli negativi. PHP-WASM 37 coppie HTML 8.4.28, 113 form e 745 firme invariati; sintassi e matrice guardie in 8.0.30/8.4.28, fail-closed con configurazione assente. Limite shell PHP 8.0 preesistente. Chromium 40 scenari, 828 verifiche; suite aggiuntive cockpit 24/230, stampa grafica 14/98, ciclo stampa 9/154, PDF reali da fixture. Nessun deploy o test live né azione mutativa su server. Il precheck sulla copia reale e il collaudo owner precedono il consolidamento; la versione e i gate restano invariati.


## 23 dicembre 2026 — Admin Center: quattro colonne e help; Preferiti Collezioni (candidato 03)

Candidato privato Draft `12dd8a7308a8c84823a10665d764088c02317728`. Da 02, 12 sostituzioni senza aggiunte/rimozioni; cumulativo 25+1. Precheck 53/53 + manifest e archivi, replay e rollback integrali da tutte e tre le alternative. 37 coppie di fixture PHP8.4.28, 113 form e 745 campi invariati, parser/guardie PHP8.0.30/8.4.28, ingresso fail-closed, limite shell 8.0 preesistente. Browser integrato 40/900. Help: 65+302 chiavi per runtime, 280+59 tooltip effettivi, 36 form/903 controlli invariati; 12/132 e 6/42 browser. Collezioni: confronto 184 esecuzioni con 92/92 attese post-modifica e 92 baseline, 7 mercati, duplicati/zero/dati invalidi/cap/multi-mercato, 5/32 browser, ingresso Account non autorizzato 403 invariato. Snapshot già osservati, solo dipendenze in memoria nei test, nessun trasporto o DB live. Installazione e operazioni reali non verificate; collaudo owner prima della promozione.

## 24 dicembre 2026 — Admin Center 03 accettato, restyling pannelli proposto

Il 24 dicembre 2026 alle 07:38 CET l'owner ha confermato installata e funzionante la patch Admin Center 03 (alternativa incrementale DA-ADMIN-CENTER-02). Nuovo riferimento Draft privata `6ef772bc22a31082f4375b2ce156aff562ebc7b6`, source tree `411af0e25e4611241ffe2a2adb0f9ae43e3375c1`, 1.673 file source-only; 25 sostituzioni +1 aggiunta rispetto al pin Brand, 0 rimozioni, 1.647/1.672 hash immutati. Inventario e hash Git/SHA256 corrispondenti all’albero remoto; precedente pin e archivi preservati. La versione applicativa resta v3.7.46. Accettazione dell'owner, non accesso o verifica autonoma dell'hosting in produzione. Sono conservati i test offline precedenti (37 coppie fixture, 113 form/745 controlli, 40 scenari/900 verifiche e suite specialistiche). Nessun nuovo test live, deploy, cambio gate o collaudo funzionale in questo consolidamento.

## 24 dicembre 2026 — Prima proposta dei pannelli (superata)

Prototipo HTML locale navigabile e raccolta PDF di 14 schermate consegnati all’owner. Sei viste rappresentative (Dashboard, Configurazioni, API e cache, Blog, Newsletter, Promozioni): card e gerarchie leggere, tab e azioni differenziate, tabelle/filtri, letture e form separati, anteprima editoriale; SEO, Sistema e Sicurezza da recepire con gli stessi componenti. Viste parziali, dati sintetici, nessuna operazione reale. QA del solo mockup: 12 scenari Chromium 1440/390 px, nessun overflow di pagina, errore JS o richiesta esterna, corretto titolo e scroll; 2 render tema scuro, navigazione mobile, cambio tema e viewport anteprima PASS. Nessuna modifica applicativa, implementazione da autorizzare dopo approvazione visiva; baseline accettata 03 e 5.3.1 sospeso invariati, €0.

## 24 dicembre 2026 — Mockup fedele alla 03, nuova proposta

L’owner ha chiesto di rivedere la proposta grafica precedente perché la rappresentazione parziale perdeva opzioni, switch, toolbar sticky e anteprime. La prima proposta è superata; nessuna regressione della 03 installata è stata attestata da quell’osservazione. Nuovo laboratorio offline derivato dai renderer e asset reali della 03, 9 sezioni/11 pagine con varianti sintetiche (Configurazioni, Promozioni). Confronto grafico reversibile via toggle, stessi controlli; CSS isolata con superfici, tab, gerarchie e azioni più sobrie, nessun markup operativo rimosso. Catalogo Creatività popolato con due righe sintetiche, una attiva e una bozza, e nuova creatività; modalità File soltanto fixture per render, non cambio dell'autorità reale. Tutte le operazioni server e salvataggi bloccati. QA: parità statica 10/10 viste, 57 form nel contenuto, 1.172 controlli, 5.911 option, 23 iframe/280 help editoriali. Browser file locale indipendente 30/357 PASS; suite 22/294 PASS su 11 pagine incluse anteprime, risorse, interazioni e blocchi di rete; CSS integrata 20/450 PASS; QA catalogo 3/3 casi. Baseline 1.673/1.673 hash immutati; ZIP di sola consultazione e PDF 20 schermate consegnati. Nessun deploy, configurazione, DB, autorizzazioni, quote, acquisizione, frontend commerciale o gate modificato. 5.3.1 resta sospeso 20% (1/5); implementazione subordinata all’approvazione owner della nuova proposta. Archivio mockup e prove privati: commit `bb9dd475abe05cc9c33bbe1aa82b655e546c0a4f` (sorgente accettato immutato).

## 24 dicembre 2026 — Proposta definitiva del restyling Admin Center (in attesa di approvazione)

L'owner chiede una vera riprogettazione, non soltanto contrasto e CSS, senza regressioni. Il prototipo navigabile offline sostituisce le due precedenti proposte, conserva la shell e i controlli reali e riorganizza la gerarchia e i flussi: cockpit della Dashboard con gruppi prioritari e 12 pannelli, Configurazioni organizzate per righe e attività, Promozioni con mappa/anteprime reali e master-detail delle creatività, Blog con calendario prioritario, gli altri moduli con contesto della scheda e separazione dati/azioni. Barra superiore mobile compatta con tutte le azioni. Confronto originale 03 in scheda separata, nessuna perdita di edit locali. Tema scuro/chiaro, stampa locale e redazione delle informazioni preservati.

11 pagine (9 sezioni e 2 varianti), dati sintetici e operazioni server bloccate. 59 asset originali byte-identici e 1.673/1.673 file source-only verificati. QA finale Chromium 33/694 PASS (1440 desktop, 390 mobile, 320 mobile scuro), parità dei controlli, opzioni, form e anteprime; ulteriori 3/38 navigazione e blocchi, 8/160 Configurazioni, 6/114 editor e 27 verifiche mosaico PASS. Stampa effettiva di tre report sintetici verificata. Nota: un'intermittenza del repaint delle anteprime nello stress artificiale con caricamento simultaneo dei frame è riprodotta anche nella 03 originale; prova finale con caricamento sequenziale e normale interazione riuscita. Non è attribuita a una regressione live e resta da rivalidare in implementazione. ZIP Windows con CRC e manifest verificati, PDF 29 schermate. Prototipo non installabile consegnato all'owner, sorgenti e prove custoditi nella repository privata, archivio `4b675a4596be2d5b857b5a2d52f0e6d9e4c069f6`. Sorgente accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree immutati; nessuna modifica applicativa, database, autorizzazioni, provider, quote, cron, acquisizione, frontend commerciale, deploy o nuovi costi. Versione v3.7.46 e 34 requisiti/45 gate invariati; 5.3.1 resta sospeso 20% (1/5).

Prossimo passo: attendere l'approvazione esplicita dell'owner. Soltanto dopo, integrare nel sorgente reale a partire dalla 03 con verifica contratti ed editor, precheck, manifest, rollback, QA funzionale/visuale/accessibilità/sicurezza e collaudo owner. Non installare il laboratorio e non confondere parità offline con collaudo live.

## 24 dicembre 2026 — Revisione del prototipo Admin Center secondo indicazioni owner (attesa approvazione)

L'owner chiede toolbar con la grafica originale 03, più contrasto fra pannelli separati, revisione delle informazioni e stessa grammatica visuale. La proposta offline aggiornata sostituisce la precedente: Dashboard senza indice aggiunto né apertura API ridondante, 12 CTA puntano alle tab/ancore effettive; Newsletter con Lingue e Importazione separate in griglia 1+2 colonne e registro sempre aperto, disclosure di gestione sensibile mantenuta; API e cache con controlli in due colonne uguali. Tutte le sezioni adottano pannelli, titoli, metriche, stati e CTA discreti coerenti. I dati e le avvertenze pertinenti (ambito, stato, limiti, N/D, autorità e accesso) restano: non si inventano statistiche, non si rimuovono controlli. Audit per sezione riservato allegato al prototipo; il confronto apre la scheda originale equivalente separata, preservando edit locali. Nessuna nuova route server installata.

QA offline finale: 33 scenari / 727 verifiche PASS (1440 desktop chiaro, 390 mobile chiaro, 320 mobile scuro), parità computata delle toolbar, form, opzioni, switch, help, frame, stampa e rete bloccata. Ulteriori 6/120 collegamenti Configurazioni e confronto stessa tab, 72 verifiche Dashboard/Newsletter; suite indipendenti 8/216 Configurazioni, 32/536 moduli operativi, 6/106 editor e 27 stati tab con controlli/form/iframe e toolbar (hover incluso). 59 asset originali identici; 1.673/1.673 file sorgenti baseline immutati. Nessun errore JS nel collaudo finale; l'intermittenza di repaint nel precedente stress artificiale dei frame, riprodotta anche nella 03, resta da rivalidare durante l'implementazione dopo approvazione. ZIP Windows con CRC e manifest verificati, PDF 32 schermate effettive consegnati. Prova locale, non attestazione del sito live.

Archivio privato-only `fbe75c3f7530fdc7fa0071811ab9293833454265`; pin accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e albero sorgente immutati. Versione v3.7.46, 34 requisiti/45 gate invariate; 5.3.1 sospeso 20% (1/5). Nessuna modifica applicativa, database, autorizzazioni, quote, cron, acquisizione, frontend commerciale, deploy o nuovi costi. Attendiamo approvazione esplicita, poi precheck, implementazione reale e QA/rollback incrementali esclusivamente dalla 03, con collaudo dell'owner. Non installare il laboratorio.

## 24 dicembre 2026 — Admin Center 04: implementazione approvata, candidato consegnato (attesa collaudo)

L'owner approva esplicitamente la proposta rivista il 24 dicembre alle 09:51 CET. Integrazione nei sorgenti effettivi dalla 03 già confermata funzionante (alternativa DA-ADMIN-CENTER-02 della precedente patch). Tre sostituzioni Admin-only, 1.670/1.673 percorsi invariati, 0 aggiunte/rimozioni: asset esistenti revisionati e abilitazione della presentazione nei soli nove ingressi principali autorizzati. Toolbar originale, pannelli indipendenti e contrastati, CTA per schede realmente esistenti, Newsletter con griglia 1+2 e registro sempre aperto conservando protezioni delle azioni sensibili, API e cache in due colonne uguali. Dati/limiti/autorità significativi preservati; nessuna nuova capacità, route server o azione. Procedure di accesso/step-up e superfici specialistiche protette non alterate. 

QA offline reale: 114 esecuzioni PHP-WASM (di cui due cataloghi popolati), 43 coppie renderer/387 verifiche, 159 form e 2.336 campi invariati; 60 render shell in PHP 8.0.30 non eseguiti per incompatibilità preesistente della baseline, parser/ingresso/guard verificati su entrambe le versioni PHP. 55 scenari Chromium/996 verifiche finali PASS, 3/48 verifica dei 12 link Dashboard su tre viewport. Toolbar computata invariata, opzioni e form validati, 23 anteprime reali per stato editoriale e stampa redatta. In stato senza permesso/pannello di importazione Newsletter, solo CTA inoperante neutralizzata; due differenze raw relative al flag disabled attese e risolte in 3/54 rerun, form/permessi invariati. Suite indipendenti 21/529 Configurazioni, 104 Dashboard/Newsletter, 24 casi/54 stati e tre sessioni creative editor, 64/2628 moduli operativi (tre differenze temporali ricondotte al normale countdown MFA, confermate prima/dopo), 8 ingressi fail-closed 503. Nessuna richiesta provider o POST realmente trasmessa. ZIP DOS/Windows con CRC e manifest; precheck mirato 225/225, riproduzione esatta e rollback 1.673/1.673; quattro test negativi respinti. Nessuna prova autonoma live o installazione attribuita.

Archivio candidato privato `8730da4790059588fb7c5bb81a4a2dbda7a33b67`, albero candidato prospettico `e81b18098f376b48e294035ff72b3c441a1f6bc4`, verificato contro calcolo locale. Patch DA-ADMIN-CENTER-03, rollback e prove conservati; pin accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree stabile `411af0e25e4611241ffe2a2adb0f9ae43e3375c1` intatti. Pacchetto consegnato per installazione manuale e collaudo dell’owner; non promuovere prima della sua conferma. Versione applicativa v3.7.46, 34 requisiti/45 gate invariati, 5.3.1 ancora sospeso 20% (1/5). Nessuna modifica DB/frontend commerciale/quote/autorizzazioni/cron/acquisizione, nessun deploy, €0.

## 24 dicembre 2026 — Admin Center 05: contrasto, densità e stampa fedele al workspace (candidato)

L'owner chiede ulteriore contrasto, pannelli più compatti e grammatica visiva coerente in tutte le sezioni, e segnala che la stampa ricomponeva il layout anziché riprodurre la risoluzione visualizzata. Base di lavoro candidata 04, non ancora esplicitamente accettata: mantenute due alternative per la 05, dalla 04 se realmente installata oppure cumulativa dalla 03 (ultima baseline accettata). Intervento circoscritto alla presentazione dei pannelli, toolbar native immutate, tutti i controlli/dati/permessi e griglie responsive conservati. Misure sintetiche: Dashboard desktop −17,4% di altezza, schede operative Configurazioni fino a −16,3% desktop / −11% mobile, report Cache −10–13%. Misure di layout, non prestazioni live.

Stampa originale 04 riproducibilmente ricomponeva Dashboard in 2 colonne sia a 1440 sia a 390. 05 usa la geometria dello spazio di lavoro catturata prima della stampa, stile/colonne/colore e tipografia misurati dell'area stampabile attiva, riduzione proporzionale su A4 orizzontale, breakpoint coerenti per ricostruire le altre schede autorizzate già caricate, redazione ed esclusioni originali conservate. Nessuna fotografia raster o accesso a nuovi dati, nessun form/POST/rete, nessuna mutazione di selezioni o valori. Cache geometrica solo su eventi pertinenti, non polling. In caso di impossibilità di preparare la copia redatta, stampa autenticata fallisce chiusa. PDF nativo prova 1920/1440 4 colonne e mobile 390/320 1 colonna, colore e titolo reali; Dashboard desktop 2 pagine, mobile 4 (corretto margine che generava foglio vuoto a 320, nessun blocco testo perso o spostato). Newsletter, Settings e Promozioni popolata verificati su PDF reale, nessun contenuto fuori pagina, nessuna esposizione di marker riservati; sezioni editoriali molto lunghe restano complete anche se molte pagine. La scala fisica/sfondi dipendono anche da browser e stampante. Non si dichiara screenshot pixel-perfect di controlli, media o credenziali redatti.

QA offline 43 coppie renderer/387 verifiche, 159 form e 2.336 campi invariati; 114 esecuzioni effettive PHP-WASM più rendering sinteticamente verificati (include 2 cataloghi; skip noto shell 8.0.30 preesistente, parser/ingressi/guard in entrambi i runtime). Due suite Chromium integrate 53/1461 e 36/990 PASS, test desktop extra 1920 e controlli dello spazio catturato, stampa PDF nativa e fix finale narrow. Suite indipendenti Dashboard/Newsletter 188, Configurazioni 21/589, operazioni 56/830, Promozioni/Blog 15 stati integrati più varianti; prove locali con fixture, nessuna connessione/provider o deploy. Precheck 225/225 in entrambe le alternative, replay candidato e rollback integrali 1673/1673, prove negative e CRC ZIP classico Windows superati. Tre sostituzioni da 04, quattro cumulative da 03, nessuna aggiunta/rimozione. Versione applicativa v3.7.46 immutata.

Archivio candidato privato `6640feaed410eb1a83ab50cef535351ae374bd63`, albero candidato prospettico `03190ae8941514db0ff3013ed61ab55aeab8f8ea` verificato remoto, pin 03 accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree stabile `411af0e25e4611241ffe2a2adb0f9ae43e3375c1` intatti. Pacchetti patch/rollback e prove con due basi distinte consegnati, unica alternativa scelta via precheck; nessun deploy o collaudo autonomo live. Attendiamo installazione e conferma esplicita owner prima di consolidare. Nessuna modifica DB/frontend commerciale/quote/autorizzazioni/cron/acquisizione, €0. 5.3.1 resta sospeso 20% (1/5), 6.2 completo, 34 requisiti/45 gate invariate.

## 24 dicembre 2026 — Admin Center 06: stampa fedele, guide e Configurazioni (candidato)

L’owner segnala dalla 05 disallineamento dei pannelli, stampa non fedele e richiede guide contestuali complete per tutti i pannelli, esclusione dei contenuti dei tooltip dalla stampa e quattro colonne di blocchi separati sia nelle schede operative sia nella Panoramica di Configurazioni. La 05 viene ricostruita da kit autorizzato e delta con verifica 1673/1673 SHA-256; non promossa. Corretti i due riquadri API di manutenzione autorizzati (link nativi prima esclusi dalla normalizzazione), CTA Blog e grammatica visiva; categorie Configurazioni come intestazioni e readout indipendenti, griglia 4/2/1, campi complessi con spazio adeguato. Controlli, opzioni, switch, anteprime, toolbar, dati, autorità e destinazioni invariati. Guide testuali contestuali con descrizione, utilità, esempio ipotetico e consiglio sui pannelli effettivi, incluse schermate specialistiche, preservando quelle per campo.

La stampa cattura spazio e stili effettivi dello schermo, include shell amministrativa, menu, toolbar e azioni non interattive, congela colonne e larghezze prima della scala uniforme A4 orizzontale, quindi include in appendice solo le altre schede autorizzate già caricate. **Nessun contenuto di tooltip, aperto o chiuso**; guide e valori editabili riservati esclusi, eventuale icona statica. Nessuna richiesta aggiuntiva, mutazione di configurazione o copia dei comandi; non è fotografia raster del monitor, driver/stampante e produzione non verificati. PDF nativo a 1912/1530/1440 ha 4 KPI API nella stessa riga e footer coerenti; mobile una colonna. I PDF nativi delle Configurazioni verificano anche le nuove griglie.

QA offline su renderer effettivi: 15 coppie (59 form, 1.535 campi, 46 iframe) identiche salvo cache revision e tempi dimostrativi; parser PHP 8.0.30/8.4.28 e JS, allineamento 58 scenari/1.066 verifiche; guide operazioni 25/1.598, Promozioni/Blog 51 stati, Configurazioni prima 12/156 e 64 click, poi griglia 16/232 PASS e Panoramica 16/284 PASS (22 guide aggiunte ai readout; 312 regole contestuali complessive con alias/stati, non pannelli simultanei). Stampa nativa 20 scenari/137 pagine prima degli ultimi CSS circoscritti a Configurazioni, più 4 PDF/37 pagine delle griglie e 4 PDF/41 pagine della Panoramica; nessuna pagina vuota, contenuto fuori pagina, marker riservato o tooltip nei casi verificati, zero richieste aggiuntive, stato operativo conservato. Precheck 225/225, riproduzione/rollback 1673/1673 e prove negative respinte. 4 sostituzioni, zero aggiunte/rimozioni, ZIP classico Windows validato. Candidata da 05, una sola patch direttamente installabile consegnata; manifest, precheck, rollback e QA riservati sono conservati nel riferimento privato. Verifica PHP shell 8.0 completa limitata da incompatibilità preesistente, nessun collaudo autonomo FTP/live.

Archivio candidato privato `81bea9f6c59693b1fc05d499babb9eb62c3a0c63`, albero candidato prospettico `459c3e156762cfd3049a1257f4bdd4dfc66596ee`, pin 03 accettato `6ef772bc22a31082f4375b2ce156aff562ebc7b6` e tree stabile `411af0e25e4611241ffe2a2adb0f9ae43e3375c1` immutati. Versione applicativa v3.7.46, 34 requisiti/45 gate invariati, 6.2 completo; 5.3.1 sospeso 20% (1/5). Nessun DB/frontend pubblico/quote/autorizzazioni/cron/acquisizione, deploy o nuovi costi. Attendiamo installazione e conferma esplicita dell’owner prima di consolidare.

## 24 dicembre 2026 — Admin Center 07: guide, select e Configurazioni (candidato)

Rifinitura richiesta dall’owner sulla candidata 06: help discreti nell’angolo superiore destro dei pannelli e campi pertinenti, freccia select nativa Lucide con rotazione e rispetto movimento ridotto, ripristino freccia in Configurazioni; griglia 4/2/1 compatta su tutte le schede operative (Autorità e revisioni esente); 12 marker di raggruppamento preservati senza spostare controlli reali, nessuna card fittizia. API & Cache: i sei selettori intermedi di presentazione dei report e quello del dettaglio multilivello sono rimossi, tutti i report effettivamente caricati e autorizzati della scheda sono direttamente visibili, le altre schede restano inattive; filtri, azioni, dati, anteprime, toolbar, autorizzazioni e destinazioni invariati. Stampa attiva/appendice redatta, indicatori misurati, nessun testo tooltip anche aperto; mantenute proporzioni delle definizioni etichetta/valore su carta.

QA offline: 15 coppie renderer PHP (59 form/1.535 campi/46 iframe) identiche salvo cache revision e tempi demo, parser PHP 8.0/8.4, JS sintassi; guide 18 scenari/104 stati/754 osservazioni con retest stabile editor, select 104 stati e interazioni native; Configurazioni 13 scenari/337 verifiche inclusi ruoli, input lunghi, password, ripristino e Authority invariata; API 10 casi/72 stati/518 verifiche incl. quattro dettagli simultanei e stampa senza duplicati. Retest stampa nativa con desktop/mobile/tema scuro, nessuna esposizione di testo tooltip/valori riservati o richiesta aggiuntiva, stato preservato. Precheck 225/225, replay/rollback 1673/1673, 5 negative respinte; 4 sostituzioni, zero aggiunte/rimozioni, ZIP classico Windows. Test offline, nessuna verifica autonoma FTP/live o driver stampante.

Consegnata unica patch candidata da 06, versione applicativa v3.7.46 invariata. Archivio candidato privato 6685e2b725f1e1cf423d8be30d5ad2f45b404e71, albero candidato prospettico d5d8dc62b06ffeaacd2e37b622a9135dff314c01; ultimo pin accettato 03 6ef772bc22a31082f4375b2ce156aff562ebc7b6 e tree stabile 411af0e25e4611241ffe2a2adb0f9ae43e3375c1 immutati; PDF owner della 06 coerente, nessuna accettazione esplicita né conferma hash FTP. Manifest/precheck/rollback/evidenze riservati. 34 requisiti/45 gate immutati; 6.2 completo; 5.3.1 sospeso 20% (1/5). Nessun DB/frontend pubblico/quote/autorizzazioni/cron/acquisizione, deploy o nuovi costi. Attendiamo installazione e collaudo esplicito prima del consolidamento.
