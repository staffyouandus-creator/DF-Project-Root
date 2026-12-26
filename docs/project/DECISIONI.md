# Registro sintetico delle decisioni (ADR)

**Aggiornamento corrente, 26/12/2026 ore 12:41 CET:** v3.7.46 installata e verificata nel perimetro documentato, 1.610 file source-only, pin privato `34b818430ef8db53dfcab81c20423efe2ff1b3a9` (tree sorgente `dcb7f99d293ebba2f7d2906b6f3a8ba78cd2b2d5`). 5.5: 75%; Browser e accessibilità 100% (4/4) nel perimetro Chromium esplicitamente accettato dall’owner alle 11:48, 15/15 sonde live; 18 scansioni automatiche senza violazioni riportate, 593 incomplete; Firefox/WebKit e lettori di schermo reali non attestati. 5.5.5 Analytics first-party 50% (2/4), patch installata disattivata, 13 file (9 sostituzioni + 4 nuovi), 15/15 sonde live; pin tecnico installato 86dc4279c841a440e616723f11e534932d3dd35f (tree 0e48b9d4f4c627e8850ed35670e2f0d0a7d08c85, 1.614 file), 263/263 controlli PHP 8.0.30 e 36/36 Chromium in fixture; raccolta disattivata, nessuna nuova tabella creata, GA4 invariata; entrambe le informative aggiornate e verificate, import schema riferito dall’owner, configurazione locale di attivazione e disattivazione consegnata; attesa installazione, verifica Admin/DB e collaudo. SEO strutturata e monitoraggio errori 4/4 ciascuno nel perimetro documentato; 13/13 Blog, 15/15 HTTPS e 11/11 controlli HTTP monitoraggio live. Core Web Vitals 100% (4/4) nel perimetro documentato: 20/20 HTTP live; LCP mobile replay mediana 2.900 → 1.652 ms. CrUX desktop prepatch periodo 22/11–19/12: LCP p75 463 ms, CLS 0,00, INP N/D; nessun dato mobile separato. CDN effettivo 1/7 giorni; follow-up campo 28/01/2027. 5.4 100% (19/19) invariata; 5.3.1 C/R. Nessun deploy automatico, modifica DB o nuova chiamata provider di test; email/rinnovo LKI non generalizzati. Kit continuità esclusivamente su richiesta dell’owner. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/5077b0123fdbe5231421da8aa7382581025229e1).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

Gli identificativi di seguito organizzano le decisioni del dossier. Non riassegnano gli ID dei requisiti né riscrivono i documenti storici. Ogni decisione è limitata al perimetro accettato, salvo diversa indicazione.

| ADR | Decisione | Motivo / implicazione | Stato |
|---|---|---|---|
| ADR-01 | Conservare l'hosting PHP/MySQL e budget incrementale €0 | Nessuna migrazione di servizio o runtime a pagamento implicita | Vincolante |
| ADR-02 | Frontend ibrido: Next.js/React statico con backend PHP | Modernizzare le superfici preservando funzionamento e URL; il POC non equivaleva al go-live | Consolidata nelle macrofasi 1–4 |
| ADR-03 | Separare verifica mirror, autorità e cutover dei dati | La parità non dimostra l'avvenuta migrazione; gate per scrittori, transazioni e rollback prima di promozione | Storica, seguita dalla consolidazione MySQL |
| ADR-04 | Monolite modulare C invece di nuova frammentazione/microservizi | Responsabilità, deployment unico e transazioni; riduzione del rischio su hosting esistente | Scelta accettata; .24–.27 consegnate |
| ADR-05 | Conservare compatibilità URL e interfaccia approvata | Routing pubblico distinto dalla struttura fisica; niente restyling generale anticipato | Vincolante |
| ADR-06 | Limitazione delle risorse interoperabili e accesso controllato | Non esporre risorse non autorizzate, Admin o dati personali tramite contratti pubblici | Fase 5.1 chiusa nel perimetro approvato |
| ADR-07 | AI mirata, conservativa, verificabile e senza nuovo servizio a pagamento | Smart Product Titles Advanced e autocomplete adottati; modelli, embedding e altri candidati sono ipotesi distinte | Fase 5.2 chiusa nel perimetro ridotto |
| ADR-08 | Rimuovere Gift Finder | Evitare complessità e regressioni; non reinserirlo implicitamente | Escluso |
| ADR-09 | Separare intenti Account dalle informazioni commerciali temporanee | Il preferito/alert non deve sparire perché non esiste uno snapshot fresco | LKI consolidata |
| ADR-10 | Informazioni LKI condivise e aggiornate su richiesta | Evitare duplicazione, rispettare quota e scadenza; limite di tentativi configurabile entro perimetro approvato | Decisione accettata; live del singolo limite non attestato qui |
| ADR-11 | Scheduler esterno entro budget e vincoli applicabili | Evitare cron aggiuntivi a pagamento; nessun pubblico runner come archivio di dati commerciali o log privati | Manutenzione LKI riscontrata, senza promessa di SLA |
| ADR-12 | Una repository canonica e QA pubblica separata | Storia Git conservata, laboratorio distinto, implementazioni strategiche non pubblicate | Merge e pipeline verificati |
| ADR-13 | Pubblicazione selettiva: 128 originali autorizzati e adattamenti sintetici | Non ripubblicare sorgenti riservati o asset di diritti ignoti; adattamenti non sono copie del motore | Entrambi i subset pubblicati e collaudati |
| ADR-14 | Rilasci incrementali manuali, manifest e rollback | Precheck, niente deploy automatico, niente installazione del kit | Vincolante |
| ADR-15 | Frontend definitivo dopo mockup approvato | Benchmark come ispirazione, non copia di codice, contenuti o asset | Macrofase 6 aperta |
| ADR-16 | Dati e fonti commerciali: uso solo autorizzato | Scadenze, provenienza, minimizzazione, no storico permanente, no trasferimento a elaboratori non autorizzati | Vincolante |
| ADR-17 | Roadmap originaria congelata con stato aggiornato | Conservare identificativi, esclusioni, evidenze, decisioni ridotte e gate residui | Vincolante |
| ADR-18 | Continuità tramite kit privato e documentazione centrale | Non dipendere dalla lunghezza delle conversazioni; non divulgare link privati o file operativi | Consolidata |
| ADR-19 | Coupon automatici sospesi | Non riattivare senza fonte e diritto verificati, conservare implementazioni parziali documentate | Sospesa per decisione utente |
| ADR-20 | Segnalazioni offerte ritirate | Richiesta di rimozione e intervento confermato; non riaprirle come requisito residuo | Esclusa |
| ADR-21 | Registrare ogni aggiornamento nel progetto canonico | Protocollo e CHANGELOG, evidenze, stati e release effettive; repository Root, QA e Draft distinte | Vincolante |

| ADR-22 | Draft privata per sorgenti completi | Root e QA pubbliche restano sanificate; fonte di sviluppo privata, kit offline indipendente, storia preservata; nessun costo o CI privata implicita | Approvata il 23 dicembre 2026 |

| ADR-23 | Completare 6.2 Lucide Icons come primo requisito del prossimo ciclo | 50% (2/4 gate); anticipare soltanto l'inventario e l'integrazione approvata delle icone, con test e salvaguardia, prima di 5.3/5.4 | Priorità approvata il 23 dicembre 2026; [piano mirato](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) |

| ADR-24 | Approvazione mockup Lucide 6.2 | Mantenere iconografia Account, asset In evidenza, marchi e UI; candidato 49 sostituzioni, 3/4 gate, niente promozione prima di precheck e accettazione | Approvata il 23 dicembre 2026; [piano mirato](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) |

| ADR-25 | Accettazione e chiusura di 6.2 Lucide Icons | Precheck e collaudo finale confermati dal responsabile; 4/4 gate; 49 sostituzioni nella base privata v3.7.46, manifest invariato; riprendere 5.3.1 e 5.4. | Accettata il 23 dicembre 2026, [evidenze](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) |

| ADR-26 | Persistenza MySQL della preferenza notifiche Account distinta dall’iscrizione del dispositivo | Conservare la scelta oltre cookie, logout e scadenza delle iscrizioni; migrazione additiva dedicata esplicitamente autorizzata, opt-in esistente preservato, opt-out globale vincolante. Il consenso browser e i dispositivi restano separati. | Approvata e migrata il 23 dicembre 2026, accettazione complessiva owner; non ripetere DDL/backfill |

| ADR-27 | Linguaggio al consumatore senza dettagli tecnici interni | Spiegare azione e conseguenza nell’esperienza di acquisto; preservare avvisi verificabili, riservare diagnostica a Admin e Developer; nessun cambio dei contratti sottostanti. | Vincolante dal 23 dicembre 2026 |

| ADR-28 | Chiusura del ciclo correttivo Account Center | Consolidare sorgente privato accettato senza nuova release e senza riaprire LKI salvo evidenze; salvaguardare preferenza notifiche, audit, retention e testi consumatore; riprendere 5.3.1 | Accettata 23 dicembre 2026 alle 13:54 CET |

| ADR-29 | Uniformare «Altre occasioni da non perdere» nelle pagine con snapshot, esclusa homepage | Necessità dichiarata dall’owner; offerte Brand effettivamente della marca, conteggio complessivo coerente, nessun duplicato. Applicazione alle selezioni commerciali pubbliche, superfici con intenti diversi da valutare senza modifiche implicite; nessuna nuova quota o rilassamento dei controlli. | Regola registrata il 23 dicembre 2026; audit concluso, ordine deduplicazione → Brand approvato; candidato in attesa di accettazione |
| ADR-30 | Alimentazione Brand programmata e permanente, separata dalle visite | Rotazione controllata di marchi/market verificati, budget e riserva Search condivisi, scadenze invariate; nessun uso di preferiti privati come analytics, nessuna nuova quota o deploy implicito. | Sviluppo autorizzato dall’owner il 23 dicembre; candidato inizialmente disattivato; attivazione Worker riferita dall’owner, primo collaudo operativo non confermato |
| ADR-31 | Scoperta automatica dei marchi nel catalogo | Supera la necessità di un elenco manuale prevista dal primo candidato ADR-30: solo catalogo verificato e abilitazioni esistenti, identità di instradamento private e limitate, rotazione equa, nessuna modifica alle quote, scadenze o regole di pubblicazione. | Richiesta esplicita 23 dicembre 2026; candidato sintetico verificato, accettazione e prova operativa pendenti |
| ADR-32 | Tetto dedicato Brand anche senza cap giornaliero generale, con prova contabile | Autorizzazione owner: cap iniziale massimo 12 al giorno solo Brand in modalità esplicitamente senza cap locale; stato ignoto o non confermato bloccato. Cap finito e riserva numerica quando calcolabile invariati, TPS, circuiti e tutte le altre applicazioni conservati. | Approvato il 23 dicembre 2026; candidato sintetico verificato, prova operativa pendente |

| ADR-33 | Alimentazione Brand ibrida e soglie dedicate configurabili, hero SEO | Integra ADR-30–32: le visite a marchi verificati danno precedenza senza trasporto pubblico, la rotazione equa resta. 24 ore/12 richieste valori consigliati, non massimi tecnici; 0 rimuove il solo limite dedicato per esplicita scelta Admin, non le protezioni generali. Segnalare i termini Amazon, nessun cambio automatico; test oltre 24h senza pubblicazione obsoleta. Dati e configurazioni protetti, nessuna nuova spesa o DDL. | Approvata 23 dicembre 2026; candidato sintetico verificato, collaudo owner pendente |


| ADR-34 | Alimentazione contestuale in tempo reale per Brand, con rotazione permanente | Integra ADR-30–33: una pagina verificata può chiedere aggiornamento contestuale con autorizzazione circoscritta; GET e letture di verifica restano senza trasporto, una sola acquisizione potenziale, budget condiviso e guardie esistenti, nessun pubblico input arbitrario. Non duplicare chiamate concorrenti, conservare offerte esistenti e focus, aggiornare solo su nuova evidenza. Durate separate, hero scelto e indice sticky dopo soglia. | Approvata 23 dicembre 2026, candidato sintetico verificato; owner riferisce collaudo funzionante 17:52 CET e accetta l’intero ciclo 19:13 CET |

| ADR-35 | Priorità al restyling mirato Admin Center | Stessa qualità UX/UI dell’Account Center, audit in sola lettura, mockup approvato, intervento incrementale e parità funzionale/sicurezza. Nessuna estensione del perimetro pubblico, schema o backend. 5.3.1 sospeso, gate invariati. | Decisione owner 23 dicembre ore 19:13; piano predisposto, audit e mockup non ancora eseguiti |

| ADR-36 | Chiusura Admin Center 08 e ripresa 5.3.1 | Restyling accettato, editor Blog nativo unificato, SunEditor esterno rinviato. Fonte privata consolidata v3.7.46; 5.3.1 20% (1/5 gate) invariato. Nessun DB, frontend grafico o deploy. | Owner 24 dicembre 12:23 CET; [chiusura](CHIUSURA-ADMIN-CENTER-2026-12-24.md) |

| ADR-37 | Audit globale e razionalizzazione sorgenti come prossima priorità | Evoluzione da app distinte a portale integrato: censimento e prove per conflitti, duplicati, wrapper, redirect e file obsoleti. Riduzione solo dopo perimetro approvato e QA; 5.3.1 20% invariato, da riprendere dopo. | Owner 24 dicembre ore 12:30; [piano](PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md) |

Nota successiva a ADR-33: 24h è il massimo di cache previsto per contenuti coperti dalle condizioni Amazon.it, non una semplice raccomandazione. 12 è il default locale. Non usare valori Brand di test 0/>1440 con contenuti coperti in produzione; sorgente usa TTL effettivo anche in lettura/proiezione/retention. Nessuna verifica configurazione live o modifica automatica.

## Alternative non selezionate / non attivate

Microservizi distribuiti e nuovi database o infrastrutture non sono necessari per l'obiettivo attuale. Ricerche semantiche avanzate, librerie alternative, modelli AI, cron/service provider e design system di terze parti sono valutazioni storiche o future subordinate ai gate, non dipendenze obbligatorie già introdotte. Deal Score e storico prezzi permanente sono esplicitamente fuori perimetro. Il mantenimento della storia Git non autorizza l'esposizione di nuovi materiali strategici né la cancellazione del repository storico.

Le idee, i miglioramenti e le loro condizioni di ammissibilità sono nel [quadro d’insieme](QUADRO-AVANZAMENTO.md). Sono proposte di metodo, non nuove decisioni di implementazione.

Documentazione di riferimento: [roadmap approvata](../ROADMAP-APPROVATA-2026-12-16.md), [stato consolidato](../ROADMAP-STATO-2026-12-22.md), [checkpoint](../../checkpoints/v3.7.46/README.md).


## 26 dicembre — Analytics first-party

Nuova misurazione first-party separata dal tracciamento preesistente: opt-in operatore dopo informativa/CMP/schema, consenso utente espresso alla finalità 4; nove sezioni, sette lingue, contatori SQL giornalieri. Nessun utente, URL, ricerca, ASIN o id; non modificare GA4/GTM senza decisione distinta, non sommare i dati. Non usare dati commerciali o preferiti per analytics. Nessuna raccolta attiva nella candidata.
