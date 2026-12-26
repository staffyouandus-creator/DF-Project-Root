# DF-Project-Root — dossier canonico di DealFinder

**Aggiornamento corrente, 26/12/2026 ore 15:00 CET:** v3.7.46 accettata dall’owner 14:47 (patch Design System installata e funzionamento confermato), 1.665 sorgenti source-only, pin privato `113819c524993a155c430fa1a3e8c87dcf9576b7` (tree `f0640493390c9d52b63366fefa301c02f27109d4`). Design System 6.4 chiuso 100% (5/5): 520 equivalenze esatte, 52 replay Chromium, 462/462 Next attivi in PHP 8.0.30 e 28/28 sonde HTTP live (14 CSS byte-identici, 14 pagine con revisioni aggiornate, 7 lingue). Fase 6 al 75% (3/4 requisiti attivi conclusi), 23/34 requisiti originari conclusi, di cui 2 in perimetro ridotto. 5.4 100% (19/19), 5.5 chiusa 100%, 5.3.1 C/R. 6.3 grafici escluso esplicitamente dall’owner alle 14:59, dopo visione mockup; non implementato, tabella e indicatore attuali invariati. 6.5 eventuale restyling unico requisito attivo residuo, da valutare senza alterazioni non approvate. Preservare frontend identico: nessuna modifica grafica generale senza approvazione. Pulizia quattro asset obsoleti distinta, 404 alle sonde HEAD, alias e rimozione fisica non confermate. CrUX 28/01/2027. Kit esclusivamente su richiesta. Nessun deploy automatico, modifica DB o provider. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/98cf068045b51bdbff5783b9a1572744eb609e69).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

**Baseline:** v3.7.46 stabile, accettata come riferimento il 22 dicembre 2026. **Obiettivo di sviluppo:** chiusura del progetto verso v3.7.48, secondo i gate concordati (le numerazioni intermedie sono indicative). **Budget incrementale:** €0.

DealFinder è un portale web multilingue orientato alla ricerca, alla comparazione e alla scoperta di prodotti e offerte, sviluppato nel contesto di un progetto di tesi. Il dossier racconta l'evoluzione, il perimetro funzionale, le decisioni di progettazione, i risultati documentati e gli interventi residui. Non è un pacchetto da installare né una pubblicazione della tesi integrale.

**Prossimo intervento:** 5.5 e 5.4 concluse nei rispettivi perimetri. Fase 6: audit completato; owner autorizza pilota Radix Home, pilota e correggenda freccia accettati, 6.1 chiusa; viewport e header/hover installati, 14/14 live; 6.4 conclusa e accettata, 28/28 sonde live; 6.3 escluso dopo mockup, 6.5 da valutare prima di qualsiasi modifica grafica. Candidata rimozione mirata quattro bundle obsoleti, verifica live prima della cancellazione manuale.

**Nuovo approfondimento richiesto:** [audit ricerca e mega-menu DealSeek](AUDIT-RICERCA-DEALSEEK-2026-12-26.md), proposta in attesa di perimetro attuativo; nessuna modifica applicativa.

## Guida alla lettura

| Documento | Utilizzo |
|---|---|
| [Audit globale sorgenti](PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md) | Intervento concluso: censimento, conflitti, dipendenze, piano e QA prima di rimozioni |
| [Chiusura Admin Center 08](CHIUSURA-ADMIN-CENTER-2026-12-24.md) | Perimetro accettato, QA, baseline e ripresa 5.3.1 |
| [Piano storico Admin Center](PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md) | Metodo approvato, intervento già concluso |
| [Intervento concluso 6.2 — Lucide Icons](PROSSIMO-INTERVENTO-6.2-LUCIDE.md) | Audit, mockup, test e accettazione del requisito concluso |
| [Ripartire senza chat](RIPARTENZA-SENZA-CHAT.md) | Procedura autonoma, fonti, prompt e checklist di ripresa |
| [Quadro d’insieme e priorità](QUADRO-AVANZAMENTO.md) | Punto di ingresso per il prossimo ciclo di sviluppo, migliorie e vincoli |
| [Audit di completezza del 23 dicembre](AUDIT-COMPLETEZZA-2026-12-23.md) | Riscontri, rischi, evidenze mancanti e mitigazioni |
| [Registro funzionalità esistenti](REGISTRO-FUNZIONALITA.md) | Salvaguardia antiregressione delle superfici già sviluppate |
| [Visione, requisiti e perimetro](VISIONE-E-REQUISITI.md) | Obiettivo, utenti, moduli, funzionalità ed esclusioni |
| [Architettura attuale](ARCHITETTURA.md) | Modello C, PHP/MySQL/Next, confini e motivazioni |
| [Registro delle decisioni](DECISIONI.md) | Decisioni accettate, alternative e conseguenze |
| [Roadmap completa e gate verso la conclusione](ROADMAP.md) | Tracciabilità dei 34 requisiti, scopi, benefici e attività residue |
| [Avanzamento documentale per gate](AVANZAMENTO-GATE.md) | Passi verificati, evidenze, percentuali e metodo ripetibile |
| [UI/UX e design system](UI-UX.md) | Vincoli e preferenze di interfaccia |
| [QA ed evidenze](QA-EVIDENZE.md) | Collaudi documentati, cosa non è dimostrato e gate di accettazione |
| [Operatività, pubblicazione e continuità](OPERATIVITA.md) | Metodo di rilascio, rollback, gestione del repository pubblico |
| [Cronologia delle release](CRONOLOGIA.md) | Evoluzione storica e significato dei checkpoint |
| [Glossario](GLOSSARIO.md) | Terminologia funzionale e tecnica |
| [Protocollo permanente aggiornamenti](PROTOCOLLO-AGGIORNAMENTI.md) | Regola di registrazione di ogni intervento in DF-Project-Root |
| [Registro aggiornamenti](../../CHANGELOG.md) | Cronologia delle modifiche documentate |

## Fonti canoniche e precedenze

1. Il [checkpoint v3.7.46](../../checkpoints/v3.7.46/README.md) descrive l'ultima baseline accettata e il suo perimetro.
2. La [roadmap congelata del 16 dicembre](../ROADMAP-APPROVATA-2026-12-16.md) conserva i **34 requisiti** e le esclusioni originarie; è un documento storico, non una lista di funzionalità già implementate.
3. Lo [stato consolidato al 22 dicembre](../ROADMAP-STATO-2026-12-22.md) è una fotografia storica; la [roadmap del dossier](ROADMAP.md) è la sola matrice di stato corrente. Il [quadro d’insieme](QUADRO-AVANZAMENTO.md) ne facilita la lettura e l’avanzamento. Le decisioni approvate più recenti prevalgono se incompatibili con precedenti proposte.
4. Le schede storiche sintetizzano i checkpoint e le conversazioni di sviluppo reperite nel progetto indicato. Non sono trascrizioni e non pretendono di certificare ogni file, evento o collaudo originario. "Dichiarato" indica una testimonianza o un report dell'epoca; "accettato" una conferma del responsabile; "verificato" una prova esplicitamente descritta; "proposto" un elemento non necessariamente realizzato.
5. La [repository privata DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private) custodisce il riferimento source-only completo per gli sviluppi autorizzati. Il [subset pubblico](../../public-source/v3.7.46/README.md) contiene 128 file autorizzati; il [laboratorio di adattamenti](../../public-adapted/v3.7.46/README.md) contiene esempi autonomi per 138 candidati. Nessuno dei due equivale ai sorgenti operativi completi. I collaudi pubblici separati sono in [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA).

## Regola di continuità

Ogni aggiornamento del progetto, inclusi fix, nuove funzionalità, modifiche UI, QA, decisioni e documentazione, deve essere registrato nel repository canonico prima della chiusura. Sono ammessi solo contenuti autorizzati e sanificati.

## Perimetro pubblico

La documentazione è stata riorganizzata per preservare il significato tecnico senza pubblicare conversazioni integrali, link privati, allegati riservati, dati personali, credenziali, inventari operativi sensibili, procedure di accesso, archivi SQL, payload commerciali o algoritmi strategici. Le evidenze dettagliate e la matrice di provenienza rimangono in custodia privata. Non si autorizzano nuovi servizi, accessi o costi attraverso la sola documentazione.

La storia Git precedente resta conservata. Nessun aggiornamento del dossier modifica runtime, schema dati, hosting o release. 

**Audit anticipato 5.5:** 21%, inventario SEO live campionario acquisito; i miglioramenti semantici, cache, diagnostica e collaudi globali restano da consolidare. [Evidenze](QA-EVIDENZE.md). 5.4 oggi conclusa.
