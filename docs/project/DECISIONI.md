# Registro sintetico delle decisioni (ADR)

**Aggiornamento corrente, 26/12/2026 ore 19:31 CET:** v3.7.47.6 accettata dall’owner alle 19:29; 16/16 route HTTP 200, versione e revisioni Smart Search corrette, 15/15 superfici con Contatti caricano nuovo CSS (Account non include il modulo), 5/5 asset byte-identici. Baseline privata c5c463005ce31ea8b588c0b962e8b76aed56d813, tree sorgente adaf2317754cded68382d2978e0a7754f74adad9, 1.672 file source-only integralmente ricostruiti e verificati. Parità focus Contatti/Search/Compare collaudata (351/351 controlli). Worker attivato dall’owner; 7/7 marketplace ancora editoriali al controllo, popolamento snapshot non attestato; monitoraggio passivo separato. Chiusura fase di sviluppo 6 nel perimetro approvato (6.3 escluso, 6.5 C/R 4/4, fase 6 100%); 24/34 requisiti originari conclusi (21 integrali, 3 ridotti), 24/24 attivi accettati, 6 ridimensionati, 1 sospeso, 3 esclusi; 0 parziali, 0 da avviare nella matrice. Fase 7 collaudo complessivo da avviare nella prossima conversazione, separata dai 34 requisiti; alias/rimozione quattro asset obsoleti non ancora confermati. CrUX 28/01/2027. Kit richiesto esplicitamente dall’owner, non installabile. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/fd010a51ecc59dd837ea931bb578095d0b62d61d).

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

## 26 dicembre 2026 — immagini accettate, audit frontend e pulizia mirata candidata

- Owner accetta immagini alle 13:26 CET: 5.5 complessivo 100% nei perimetri documentati; 80/80 sonde live già positive, 43 varianti responsive, 22 originali immutati. Pin accettato 2f9ab56c9413a1c9dad528adeff1c707bcff90cb, tree 4c5e861ae677700b4fed2e3ebbc4d87e246b9906, 1.657 sorgenti.
- Avvio fase 6 solo audit: 6.1 2/3 (67%), 6.4 3/5 (60%), macro 45%; 34 requisiti originari invariati. [Audit frontend](PROSSIMO-INTERVENTO-6-AUDIT-UI.md). Nessuna implementazione visuale.
- Owner autorizza pulizia dei quattro bundle legacy alle 13:36, senza pacchetto rollback. Candidata 188e1fafcae846f7bfe9d8eb9052bd1dbcbcf2df, 1.653 file previsti; modifica unica regole alias e quattro rimozioni. 34 controlli Apache, 48 Chromium in fixture; non ancora collaudata live. Installare patch, verificare gli alias, poi eliminare manualmente i quattro file. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/85eac881d5cd9c045940c05e1caacf4e9f6a567c).


## 26 dicembre 2026 — candidata Radix Home

- Owner sceglie esplicitamente integrazione pilota alle 13:45 CET; scope Home, selettore lingue. Mantiene CSS e navigazione originale, fallback nativo automatico se modulo o CSS indisponibile, attivazione differita finché menu interagito. Altre pagine mantengono il comportamento nativo. 7 file patch (5 nuovi, 2 sostituiti), candidata privata 97c74c44d5268176cdb3fa6d4c6a928cc7c7e7fe, 1.662 sorgenti previsti sulla baseline accettata immagini, indipendente dalla candidata pulizia file.
- 13/13 tag PHP 8.0.30; 970/970 controlli Chromium in 59 scenari, 28 coppie 7 lingue/4 larghezze e tre fallback; geometry menu identica e screenshot IT 390/1440 pixel identici, zero violazioni axe circoscritte al selettore. Delta y chiuso massimo 2 px da posizione scroll; 15 coppie mostrano ritaglio orizzontale preesistente (conservato per parità, proporre correzione separata). Peso gzip del modulo 97.850 B, loader 723 B e CSS 290 B.
- Nessun deploy automatico, nessun DB/provider/.htaccess coinvolto, 6.1 resta 67% fino ad accettazione. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/315a630eb7834a39bf406c6c8046ed2302e5c524).


## 26 dicembre 2026 — pilota installato e correzione freccia candidata

- Owner conferma installazione alle 13:55 CET e segnala assenza effetto rotazione freccina. Pin tecnico installato 97c74c44d5268176cdb3fa6d4c6a928cc7c7e7fe; 7/7 sonde live, 5 asset nuovi byte-identici, loader Home presente e Search nativa. Non ancora accettato.
- Riproduzione precedente: angolo aperto 0°; candidata 2d5e7f756c8219d0ec01b52ae05a4e89df50837d, 3 sostituzioni CSS/loader/manifest (cache revision e SRI aggiornate, bundle intatto). Riproduce il megamenu 180°/150 ms ease, ritorno 0°, rispetto reduced motion; 294/294 verifiche dopo correzione, 28 scenari 7 lingue, 2 viewport, 2 preferenze movimento; 10/10 riproduzione precedente e 13/13 PHP 8.0.30. Nessuna modifica layout, DB, provider o .htaccess. Attesa installazione e accettazione, 6.1 resta 67%. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/a19d6d048c779b25ef9ae296d2ae1529efd2e457).


## 26 dicembre 2026 — Radix accettato e candidata bordo finestra

- Owner conferma 14:00 funzionamento della rotazione e dispone prosecuzione. 5/5 live: tre asset byte-identici e due percorsi. Pin accettato 1f8bc8e9760ace3c403a430a8f2e2dfbfd3b01f7, tree b0ac32e0965b5bdf7fbd7f35d113614eb525ac6e, 1.662 sorgenti. 6.1 100% (3/3) nel perimetro pilota Home; fase 6 52%, Design System 60%, 34 requisiti originari invariati.
- Candidata 5ce8a4ad7e1ab5ba48728ba0dc15725468ef9225 correzione bordo orizzontale menu lingua nativo/Radix, solo se fuori viewport. 823/823 Chromium (68 scenari principali + 1 CSP; 56 Home, 7 lingue, 4 viewport, Search/Compare campionati), 13/13 PHP 8.0.30; 32 posizioni corrette e 30 già visibili immutate nella matrice principale; 3 file patch, 1.663 sorgenti previsti. Attesa installazione/collaudo live; no DB/provider/.htaccess, pulizia asset distinta. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/bb08b330b93f144b469791a602f1e1307486d016).


## 26 dicembre 2026 — viewport installato, proposta header approvata e candidata

- Guard viewport 5ce8a4ad7e1ab5ba48728ba0dc15725468ef9225 installato, 3/3 live (guard byte-identico, Home Radix e Search nativa). Owner segnala bordo durante hover; riprodotto outline focus-visible sulle opzioni puntate a causa del roving focus Radix, non del riposizionamento. Correzione distingue puntatore e tastiera, conserva forced colors e indicatori di focus.
- Owner propone nuove diciture 14:05, approva mockup sette lingue 14:08 e bordo 1px discreto 14:10. 42/42 combinazioni mockup; IT 1440 form 564→491px, a 390 resta 358px; nessuna sovrapposizione. Dizionario header circoscritto, invarianti link e form; bordo token esistente e stati invariati.
- Candidata b58b007b017eb64069c199b9ca1ca04e3c7be4e0, 7 file (2 nuovi), tree 41ca4f96e5bb3745791713ee5fe83cf947076d82, 1.665 sorgenti previsti. 49/49 rendering header PHP 8.0.30 identici esclusi due label, 642/642 Chromium su 54 casi, di cui 14 hover/focus; nessuna modifica bundle, guard, fingerprint Next, DB/provider/.htaccess. Attesa installazione e accettazione. 6.1 resta conclusa nel perimetro pilota accettato; 6.4 non chiusa implicitamente. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/6fc863e166415fa2569846611c230bf5baea2fb3).


## 26 dicembre 2026 — header installato e proposta 6.4

- Conferma installazione dell’owner 14:28 CET e autorizzazione a proseguire. Pin privato 5e0d2c6019aa5e340d80c7bb47649ff25294d745, tree 41ca4f96e5bb3745791713ee5fe83cf947076d82, 1.665 sorgenti. Verifica HTTP passiva 4/4 asset byte-identici, 10/10 pagine con label e revisioni corrette (sette lingue Home; Search, Compare, Blog IT); Radix solo Home, fallback nativo nelle altre pagine. Nessuna nuova chiamata provider. Hover/focus verificati in fixture, non simulati in produzione. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/9f466577c53fa88d60fb7cae7c7ef9ca42a45287).
- Proposta 6.4: riuso dei 19 token `--df-ui-*` già definiti, mappatura soltanto per equivalenza esatta e mantenimento varianti locali: footer scuro, verde Compare, raggi speciali, contrasto accessibile, hover/focus/active, responsive, sette lingue. Mockup illustrativa prima/dopo su 1200 e 390 px: equivalenza stili e dimensioni, nessun overflow; non è patch né prova di parità globale. Attesa approvazione per l'integrazione incrementale; gate 4 non ancora chiuso. Passo successivo dopo approvazione: inventario riferimenti equivalenti, selezione per componenti e confronto stili calcolati, screenshot e comportamento con rollback tecnico di ogni modifica prima del rilascio, senza toccare il layout.
- Pulizia separata: quattro risorse obsolete 404 alle sonde HEAD; non dedurre cancellazione fisica o installazione alias. Nessuna cancellazione automatica.


## 26 dicembre 2026 — Design System approvato e candidata conservativa

- Owner approva esplicitamente la proposta alle 14:34 CET con grafica identica; 6.4 4/5 gate, 80%; fase 6 56%. Riferimento ai 19 token esistenti, solo equivalenze di valori esatti con fallback originale. 520 dichiarazioni in 11 CSS, verifica roundtrip byte-identico dopo inversione, mantenuti selettori/ordine, stati, temi, valori specifici e contrasto. Vendor, Admin e Hub separati non modificati; nessuna modifica JS, DB, provider o .htaccess. Revisioni asset e tre import compatibili aggiornati.
- Candidata privata 4a835fa6a56428cd536057519baa8bb0ae7a195c, tree f0640493390c9d52b63366fefa301c02f27109d4, 1.665 sorgenti. Patch ZIP DOS/Windows: 24 sostituzioni, 296.084 B, SHA256 90b1a9b143d0f12ef663cbbaa13ef8781cbae190f56f28f14f6fe3d7a23c004e, CRC e hash verificati. 462/462 frammenti Next attivi in PHP 8.0.30 su 7 mercati, HTML e chiavi immutati (ricalcolo solo fingerprint dei tre bundle), 63/63 revisioni PHP, sintassi 4 file PHP.
- Browser: 52 replay indipendenti Chromium su 16 superfici/7 lingue, 114.286 confronti nodo-stato, nessuna variazione geometrica. 48 casi computed identici; quattro differenze di reporting margin auto senza spostamento, risolte tramite typed CSSOM in 8 ricontrolli same-DOM. 38 screenshot byte-identici; variabilità raster residua riprodotta anche in 8 controlli baseline-only, non dichiarare parità pixel globale; nessuna regressione visiva rilevata nei campioni. Replay senza script e richieste esterne, non collaudo live/cross-browser. Attesa installazione e accettazione dell’owner per quinto gate. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/0b2cdb97dc78b64438ed151d2d9bc17ee954a92b).


## 26 dicembre 2026 — Design System accettato, pausa roadmap

- Owner conferma installazione e funzionamento 14:47 CET. 28/28 sonde HTTP passive: 14 CSS (11 tokenizzati e 3 import di compatibilità) byte-identici, 14 pagine con revisioni corrette, lingua header coerente; 7 lingue Home. Pin privato 113819c524993a155c430fa1a3e8c87dcf9576b7, tree f0640493390c9d52b63366fefa301c02f27109d4, 1.665 sorgenti. 6.4 chiusa 5/5 (100% nel perimetro approvato, nessun restyling), fase 6 60%, 23 requisiti con spunta (21 integrali, 2 ridotti). [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/dadba96a6097c0a519568d2e1a11b8befea29726).
- 14:48 owner chiede arresto e quadro roadmap. 6.3 grafici: solo lettura preliminare del comparatore, che possiede già tabella verificata e indicatore posizione prezzo corrente; nessun codice o nuovo grafico implementato. 6.5 eventuale restyling subordinato a esplicita decisione owner, grafica attuale da preservare. Collaudo complessivo fase 7 ancora da avviare; kit solo su richiesta.


## 26 dicembre 2026 — Mockup 6.3, decisione ancora aperta

- Owner chiede alle 14:54 CET un mockup prima di decidere sull'esclusione del punto 6.3. Valutazione: Compare dispone già di tabella, risparmio e indicatore posizione prezzo corrente; un secondo grafico aggiunge lettura visiva, non nuovi dati.
- Prototipo offline basato sull'effettiva card Compare, dati sintetici e SVG nativo. Grafico a barre opzionale sotto la tabella e prima dell'indicatore esistente; 5/7 mercati con prezzi simulati, due senza prezzo omessi, asse da zero, prezzo prodotto EUR separato da eventuali totali verificati, marketplace selezionato evidenziato. Desktop 1100 e mobile 390 px, nessun overflow, apertura/richiusura da tastiera, tabella e indicatore esistenti conservati; zero richieste esterne e errori JS. Non è patch, nessuna implementazione o modifica sorgente/installazione. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/98cf068045b51bdbff5783b9a1572744eb609e69).
- Decisione owner pendente: integrare solo se utile, oppure escludere esplicitamente il requisito dal perimetro, senza dichiararlo implementato. Stato 6.3 ancora A (da avviare), fase 6 60%, pin accettato v3.7.46 invariato.


## 26 dicembre 2026 — esclusione 6.3 per scelta owner

- Alle 14:59 CET, dopo visione del mockup desktop/mobile, il proprietario seleziona esplicitamente «Escludi il punto 6.3 dalla roadmap». Stato E (escluso, non implementato, nessuna release associata); requisito conservato solo nella matrice storica dei 34 per tracciabilità e fuori dal denominatore attivo. Tabella comparativa, risparmio e indicatore attuali restano invariati. [QA mockup](https://github.com/staffyouandus-creator/DF-Project-QA/commit/98cf068045b51bdbff5783b9a1572744eb609e69).
- Fase 6 al 75% (3/4 requisiti attivi); 23/24 attivi conclusi, 1 da avviare (6.5), 1 sospeso, 6 ridimensionati, 3 esclusi; 34 originari invariati. 6.5 da rivalutare alla luce del vincolo grafica identica; nessuna modifica generale autorizzata. Collaudo complessivo 7 ancora da avviare. Nessuna modifica applicativa, patch, deploy, DB o provider; pin accettato v3.7.46 invariato.



## 26 dicembre 2026 — proposta evoluzione Smart Search

- Il proprietario richiede un'evoluzione mirata del campo di ricerca globale: testo rotante, pannello esplorativo a campo vuoto e suggerimenti dinamici, mantenendo invariata la grafica esistente. Approvato il principio di implementazione, subordinato alla verifica delle fonti commerciali autorizzate.
- Riuso di autocomplete, tassonomia, asset e snapshot propri per marketplace; zero nuove chiamate provider per apertura/rotazione. Nessuna affermazione di trend di un marketplace senza fonte verificata. Nessun sorgente, patch, deploy, DB o gate modificato; roadmap 34 requisiti e fase 6 al 75% invariati. [Proposta e piano](SMART-SEARCH-PIANO.md).


## 26 dicembre 2026 — v3.7.47 candidata Smart Search

- Owner approva integrazione autonoma nell'header attuale alle 16:13 CET; alle 16:14 chiede avanzamento numerico delle release. Il nuovo componente TypeScript è precompilato senza runtime aggiuntivo, usa form nativo, sorgente editoriale interna per i sette mercati, otto keyword con rotazione 3 s, undici tile di categorie/collezioni con miniature proprie e autocomplete preesistente con fallback. Suggerimenti editoriali, non un'affermazione di classifiche di ricerca esterne. Modulo indipendente da fornitori opzionali; nessuna nuova interrogazione provider in discovery/rotazione, niente persistenza ricerche o cambi DB/CMP.
- QA in fixture: 140 casi PHP 8.0.30 / 2.968 controlli, 462/462 Next attivi e HTML/chiavi invariati (fingerprint manifest riconciliati), 65 casi Chromium / 1.430 verifiche, 53/53 header chiusi con geometria e stili registrati identici, 4 scansioni axe mirate senza violazioni, fallback asset/JS, race, IME, touch, colori forzati e movimento ridotto. Nessuna prova live o certificazione generale accessibilità. [QA aggregata](https://github.com/staffyouandus-creator/DF-Project-QA/commit/8f388a8a459226e2d16defa9fb72266c89c78838).
- Candidata privata 33ee4ad447730229479083f4e716e736c96e4438, source tree 333132140ac8e48331cba4b2c1439871e51c0521, 1.668 sorgenti. Patch v3.7.47 da v3.7.46: 16 file (3 nuovi, 0 cancellazioni), ZIP DOS/Windows 141.460 byte, SHA256 fff7e6db3a5b977c79b93dc00b4f7ebdaa75d448199ec3630293f7ffcefb579f, CRC/metadati e manifest ultimo verificati. 6.5 in corso 3/4 gate (75%), fase 6 94%. Candidata consegnata, installazione manuale e accettazione owner pendenti. Pin accettato .46 invariato.


## 26 dicembre 2026 — v3.7.47 accettata, v3.7.47.1 candidata tipografica

- Alle 16:37 owner segnala comportamento invariato; prima osservazione passiva 16:38: quattro pagine 200 con markup precedente, due nuovi file JS/CSS 404 e due JS con byte baseline .46. Nessuna evidenza di difetto applicativo; successivamente recheck 16:41–16:42 rileva 8/8: quattro pagine con template/revisioni .47, quattro asset byte-identici. Owner 16:42:29 conferma che in precedenza non aveva ancora installato la patch e ora funziona. Pin v3.7.47 accettato 054b1ed65ef51a62b21d2324e1f3e09c0ed71f95, tree 333132140ac8e48331cba4b2c1439871e51c0521, 1.668 sorgenti. 6.5 chiuso 4/4 nel perimetro mirato, senza restyling generale; fase 6 100% dei requisiti attivi, 24/24 attivi accettati, fase 7 non ancora avviata.
- Owner richiede aumento caratteri alle 16:39: candidata v3.7.47.1, 14 px desktop e 16 px mobile, solo ritocco tipografico nel campo condiviso e aggiornamento release/SRI/fingerprint; geometria e comportamento invariati. 140 casi PHP 2.968 controlli, 462/462 Next attivi (HTML e chiavi invariati), 65 casi Chromium 1.536 verifiche, 53/53 confronto geometria e solo variazioni tipografiche attese, 4 scansioni axe mirate. [QA aggregata](https://github.com/staffyouandus-creator/DF-Project-QA/commit/978ce74db81f0a138d49503aaf1bb124c92fd357).
- Candidata privata 58e428b2fe4316c02400bacc651269248ed037c4, tree 25599e1e38e87c9cb6541b1fc9960171f2be9051, 1.668 sorgenti. Patch cumulativa 16 file anche da .46, ZIP DOS/Windows 141.533 byte SHA256 5b46fff728431dc30de90cb9a8a180b1e5a9a00dd9794983b299647e0ad1f557, CRC e manifest ultimo verificati. Consegnata 16:43, in attesa di installazione e accettazione. Pin stabile .47 invariato. Nessuna chiamata provider reale o deploy automatico.

## 26 dicembre 2026 — v3.7.47.1 installata, v3.7.47.2 candidata
- Screenshot owner delle 16:56 con footer v3.7.47.1 e pannello aperto; 18/18 verifiche live passive. L’owner segnala alone interno e regressione della busta preesistente; chiede suggerimenti e card a rotazione.
- Busta: osservazione della sezione anticipava l’animazione prima dell’ingresso del pulsante nella viewport. L’osservatore ora attende il pulsante al 50% di visibilità; click riavvia le keyframe esistenti, rispetto del movimento ridotto.
- Form: stile condiviso combobox applicava la stessa ombra anche al campo interno. L’override circoscritto al campo globale conserva l’alone esterno e il focus in modalità colori forzati.
- Discovery: 24 keyword editoriali per marketplace, 24 categorie e 15 collezioni compatibili con marketplace; 8 keyword, 3 collezioni, 8 categorie per apertura, senza ripetizioni nelle aperture adiacenti; pannello stabile durante interazione. Template extra inerte, immagini selezionate solo in apertura. Nessuna fonte commerciale, dipendenza o storage nuovi.
- Candidata privata 0a03b60bb07a05fcad0b49ad3f0a232f78688a74; tree 4fd5c8d729a25b12929ab1df756443d93a70640f, 1.668 sorgenti. Patch incrementale 13 file, 135.164 B, DOS/Windows, SHA256 366427811dc3bea74ab19189e8c782939294ef8207f4c38305f214bcbd0c0be1; CRC e hash verificati, nessuna cancellazione.
- QA: PHP 8.0.30 3.388/3.388, 462/462 shell Next con route payload immutati, browser 65 casi 1.642/1.642, 53/53 geometrie invariate, rotazione 166/166, animazione 207/207 (9 riproduzioni baseline e 12 casi corretti), alone 30/30 (desktop/mobile chiaro/scuro e colori forzati). Collaudo fixture locale, installazione owner pendente; nessuna modifica DB o deploy automatico.

## 26 dicembre 2026 — v3.7.47.2 installata, v3.7.47.3 candidata
- 19/19 sonde HTTP passive confermano l'installazione di .47.2, senza dichiarare una verifica manuale owner non acquisita.
- Evoluzione autorizzata dei suggerimenti: snapshot per marketplace da autocomplete, fonte esplicita e scadenza, ingress firmato e disattivato senza configurazione privata; limite giornaliero e cadenza. Nessun aggiornamento on-demand all'apertura, nessuna dipendenza funzionale del portale, nessuna raccolta di cronologia utente; niente volumi o ranking ufficiali dichiarati. «Di tendenza» soltanto per 24 termini recenti di origine autocomplete; fallback editoriale «Ricerche suggerite». Il Worker è fornito separatamente; attivazione a cura dell'owner.
- Pannello 640 px a viewport desktop con 6 colonne, mobile/medio e risultati digitati immutati. Bottoni newsletter e contatti: arancione storico ripristinato e coordinato, contrasto AA del testo preservato, geometria e animazione busta immutate. Placeholder: dissolvenza di 220 ms a ogni cambio, annullata su focus/input e disabilitata con movimento ridotto/contrasto forzato; nessun nuovo effetto sul pannello aperto.
- Candidata privata 13ec547be06c46fd95d040b3e9e66fcb7fb1134c, tree ff7ee00e624134f9cc2407194ca2df5f2f5ec2a4, 1.672 sorgenti. Patch incrementale 21 file, 4 nuovi, nessuna cancellazione, 177.845 byte DOS/Windows, SHA256 dee078d38749f93967c40e02683126afb3e0dd46c40b1a5b69ab18573c8fea59; CRC e hash verificati.
- QA PHP 8.0.30 5.922/5.922 (210 rendering), 72/72 scheduler fixture, 4/4 HTTP ingress, Worker 8/8 mock; 462/462 shell Next attive con payload immutati. Browser 72 scenari 1.889/1.889; verifiche mirate larghezza 521/521, colori 234/234, animazione 38/38; geometrie header chiuso 53/53. Sonda nominale isolata timeout senza retry; disponibilità effettiva dal sito e attivazione owner pendenti. Nessun deploy automatico, DB o modifica dei budget Creators.

## 26 dicembre 2026 — v3.7.47.3 installata, v3.7.47.4 candidata

- Owner conferma installazione .47.3, configurazione privata e Worker. 7/7 homepage e 4/4 asset corrispondenti; primo controllo di popolamento ancora editoriale. Monitoraggio passivo senza trigger né nuove chiamate esterne.
- v3.7.47.4: Contatti arancio solo su hover (bordo/iconografia coordinati, focus conservato); newsletter gradiente del pulsante account e testo bianco per scelta cromatica esplicita, senza dichiarare conformità AA; animazione verticale/rimbalzo solo testo nel campo vuoto, interrotta al focus, digitazione o movimento ridotto; coccarde numerate nella lista finale senza alterare dati commerciali o ordine.
- QA: PHP 8.0.30 5/5 sintassi, 35/35 fixture numerazione, 384/384 controlli browser su 16 scenari (7 mercati, desktop/mobile, movimento ridotto e colori forzati), 462 payload Next invariati e fingerprint aggiornati, CRC ZIP DOS/Windows; 17 file modificati, nessuna aggiunta o rimozione. SHA-256 `3fb4e9aafef60434b188885fea67b68dfb872ba2332fcc365378fe1eb195c689`. Nessuna modifica al Worker. Installazione manuale .47.4 pendente.

## 26 dicembre 2026 — v3.7.47.4 installata, v3.7.47.5 candidata

- Installazione .47.4 verificata: 14/14 pagine HTTP 200 con versione e revisioni, 4/4 asset corrispondenti. L’owner chiede ulteriore coerenza dei controlli, non un rifacimento generale.
- Contatti: stessa palette dell'account e focus arancione dei campi, fix di visibilità/chiusura con movimento ridotto. Testo bianco su gradiente esistente replica scelta cromatica; non dichiarata conformità AA su quel testo.
- Freccine: regole centralizzate sui menu lingua (incluso fallback non Radix), Search e Compare; native select con apertura reale nei browser compatibili, fallback statico sugli altri. Nessuna modifica ai controller; comportamento Escape/focusout del marketplace Search preesistente distinto.
- Smart Search: larghezza max 560px, gutter minimo 8px; badge 32px e testo 12px desktop, 40px e 13px mobile; thumbnail 58px desktop, mobile invariato; zoom al passaggio del mouse solo nell'immagine, niente tinta o sovrapposizione, rispetto movimento ridotto, cessazione hover e focus visibile. Layout chiuso, risultati digitati e scheduler invariati.
- QA Chromium locale su markup reale catturato: 255/255 contatti, 334/334 selettori, 308/308 layout, 80/80 hover, 384/384 regressione generale; 89 scenari candidati, 1.361/1.361 controlli. PHP 8.0.30 4/4 sintassi; 462 payload Next invariati, fingerprint e sidecar aggiornati. No test Firefox/WebKit e no chiamate commerciali. Variazioni circoscritte; patch 16 file modificati, nessuna aggiunta o rimozione; ZIP DOS/Windows con CRC valido, SHA-256 `42561d0268593365f079e8ef028c04639d24d80ca1df6db24fc654661e263d60`. Installazione manuale pendente.

## 26 dicembre 2026 — v3.7.47.5 installata, v3.7.47.6 candidata

- Installazione .47.5 verificata: 14/14 viste HTTP 200 con versione e revisioni, 4/4 asset byte-identici. Owner precisa che l’alone di focus dei campi Contatti deve essere identico a Search/Compare.
- v3.7.47.6: rimozione outline aggiuntivo dei quattro campi testo; bordo `#f17800`, ombra `0 0 0 .2rem rgba(241,120,0,.18)` e outline trasparente come Search/Compare. Checkbox e colori forzati mantengono indicatori tastiera. Nessuna modifica al submit, agli altri selettori, all'apertura/chiusura o allo scheduler.
- QA Chromium 351/351 controlli, 12 scenari con HTML catturato, desktop/mobile, tema chiaro/scuro, colori forzati e movimento ridotto; parità diretta stili computed Search/Compare, mouse e tastiera. PHP8.0.30 2/2 sintassi; 462 payload Next invariati, fingerprint e sidecar riconciliati. Patch 11 file, nessuna aggiunta o rimozione; ZIP DOS/Windows con CRC valido, SHA-256 `117788961f94f8b27ce2819413d63595de19bf12ed701e9cadc945bedbf4f3a7`. Installazione manuale pendente.

## 26 dicembre 2026 — v3.7.47.6 accettata e chiusura fase di sviluppo

- Il proprietario conferma «sembra funzioni tutto» alle 19:29 CET e chiede kit di continuità completo. Controllo passivo: 16/16 route HTTP 200, 15/15 superfici con Contatti correttamente revisionate (Account non include il modulo), 5/5 asset byte-identici. Worker attivato ma popolamento commerciale dinamico ancora da verificare: 7/7 homepage editoriali al primo controllo. Nessun trigger né scrittura.
- Baseline privata accettata: `c5c463005ce31ea8b588c0b962e8b76aed56d813`, tree source-only `adaf2317754cded68382d2978e0a7754f74adad9`, 1.672 file. Ricostruzione dalla baseline .46 e catena dei delta accettati verifica esattamente il tree remoto. Il sorgente completo NON è backup FTP/DB, né pacchetto da installare in produzione; nessuna chiave locale reale o dato live incluso.
- Conclusa fase 6 ridotta, 24/24 requisiti attivi accettati; 6.3 escluso, coupon sospesi, nessuna riapertura di requisiti ridimensionati o esclusi. Fase 7 collaudo complessivo da avviare su nuova conversazione. Conservare monitoraggio Worker, evidenze campo CrUX e verifica alias asset obsoleti separati; non anticipare release future.
