# DF-Project-Root — repository canonica del progetto

**Aggiornamento corrente, 26/12/2026 ore 17:54 CET:** v3.7.47.2 installata, 19/19 verifiche passive (14 viste e 5 asset byte-identici), pin privato 1e5c0e9a6729cf329d9289a95a04613b67a33fe7 (tree sorgente 4fd5c8d729a25b12929ab1df756443d93a70640f, 1.668 sorgenti). Candidata v3.7.47.3: pool dinamico di suggerimenti autorizzati per marketplace con snapshot e fallback editoriale; titolo «Di tendenza» solo con snapshot completo e fresco. Pannello desktop 640 px, mobile invariato; ripristino arancione newsletter con contrasto AA, pulsante Contatti coordinato, dissolvenza placeholder con rispetto movimento ridotto. Tree sorgente ff7ee00e624134f9cc2407194ca2df5f2f5ec2a4, 1.672 sorgenti, 21 file patch, 4 nuovi, nessuna cancellazione; 5.922/5.922 verifiche PHP, 462/462 Next attivi e immutati, 1.889/1.889 verifiche browser integrate, 2.682/2.682 complessive incluse mirate, 72/72 verifiche scheduler su fixture, 8/8 Worker mock, 4/4 ingress. Sonda isolata nominale senza retry non completata (timeout); verifica provider dal sito dopo installazione e attivazione owner. Worker indipendente e disabilitato senza configurazione privata; nessuna chiave nel repository. 6.5 C/R concluso nel perimetro mirato Smart Search 4/4, fase 6 100% (4/4 attivi; 6.3 escluso), 24/34 requisiti originari conclusi (21 integrali, 3 ridotti), 24/24 attivi accettati, 6 ridimensionati, 1 sospeso, 3 esclusi. Fase 7 collaudo complessivo ancora da avviare. Pulizia quattro asset obsoleti distinta, alias/rimozione non ancora confermati. CrUX 28/01/2027. Kit esclusivamente su richiesta. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/4c0a41acb3e619d9f01af86d52be98ccc4ee20f9).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](docs/project/ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

**Rilascio stabile di riferimento: v3.7.47.2 (26 dicembre 2026).** Accettato dall'owner come nuova base di sviluppo. Questo è il repository pubblico di documentazione, checkpoint e materiali pubblicabili; non è una ROOT installabile e non contiene il rilascio operativo integrale.

## Dossier di progetto

**[Documentazione completa sanificata e roadmap](docs/project/README.md)**: storia dello sviluppo, architettura corrente, requisiti, ADR, UI/UX, QA, operatività e [piano verso la conclusione](docs/project/ROADMAP.md). Il dossier integra le conoscenze recuperate dal progetto senza pubblicare conversazioni integrali o materiale operativo riservato. La roadmap congelata rimane invariata.

**[Ripartire senza chat](docs/project/RIPARTENZA-SENZA-CHAT.md)** · **[Quadro d’insieme](docs/project/QUADRO-AVANZAMENTO.md)** · [Audit di completezza](docs/project/AUDIT-COMPLETEZZA-2026-12-23.md) · [Funzionalità da preservare](docs/project/REGISTRO-FUNZIONALITA.md)

**Ciclo concluso:** [audit e razionalizzazione sorgenti](docs/project/PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md). Ciclo snellimento v3.7.46 accettato e concluso dall’owner il 24 dicembre 2026 alle 20:06 CET: 1.595 file source-only. Ritiro dei dati legacy completato, coordinamento protetto; compattazione MySQL verificata senza variazioni logiche o cancellazioni. 5.3.1 chiusa 5/5 nel perimetro approvato il 25 dicembre; hotfix localizzazione Search/Compare e titoli Search accettato dall’owner; 5.4 conclusa 100% (19/19 gate); notifica reale a schede chiuse e destinazione Amazon confermate il 25/12. [6.2 Lucide](docs/project/PROSSIMO-INTERVENTO-6.2-LUCIDE.md) 4/4 accettato.

**Nuovo approfondimento richiesto:** [proposta Smart Search](docs/project/SMART-SEARCH-PIANO.md), v3.7.47.2 installata; candidata v3.7.47.3 con snapshot opzionali da autocomplete.

## Stato corrente

- Macrofasi 1–4 e 5.1 concluse; 5.2 chiusa nel perimetro ridotto approvato (Smart Product Titles Advanced, niente Gift Finder).
- Transizione C al monolite modulare completata nelle quattro tranche v3.7.45.24–.27. Il portale mantiene PHP/MySQL e le superfici Next.js già consolidate.
- Problema LKI risolto e collaudato sul sito nella famiglia v3.7.45.28; v3.7.46 consolida l'architettura, la gestione dei preferiti e degli alert e le ultime rifiniture UI. Nessuna verifica continua del prezzo in tempo reale promessa.
- 632 modelli Next.js (170 superfici pubbliche e 462 catalogo); la promozione .46 ha ricostruito la parte interessata e verificato la parità.
- Account Center e Brand accettati il 23 dicembre; cron LKI ripristinato, migrazione preferenza notifiche verificata secondo owner. Admin Center 08 accettato 24 dicembre ore 12:23 CET: 1.673 file source-only consolidati nella repository privata, nessuna nuova versione applicativa o verifica autonoma FTP.
- Snellimento e repliche commerciali SQL-only accettati, 1.618 file source-only consolidati nella repository privata. Verifica finale dei residui ancora aperta; non rimuovere elementi protetti per il solo conteggio.
- [Checkpoint v3.7.46](checkpoints/v3.7.46/README.md) e [roadmap corrente con requisiti e spunte](docs/project/ROADMAP.md).
- [Roadmap storica approvata, 16 dicembre](docs/ROADMAP-APPROVATA-2026-12-16.md), mantenuta invariata; [checkpoint storico v3.7.41](checkpoints/v3.7.41/README.md).

## Regola permanente di sviluppo e tracciabilità

**Ogni aggiornamento del progetto deve essere registrato in DF-Project-Root** prima di considerare concluso l’intervento. Aggiornare [CHANGELOG](CHANGELOG.md), roadmap e checkpoint pertinenti; registrare esito dei test, limiti, modifiche, decisioni e release solo se effettivamente assegnata. Le istruzioni per ogni nuovo ciclo o agente sono in [AGENTS.md](AGENTS.md) e nel [protocollo di aggiornamento](docs/project/PROTOCOLLO-AGGIORNAMENTI.md). Includere solo materiale pubblico autorizzato; custodire separatamente sorgenti completi, segreti e dati privati.

## Repository e continuità

**Nomi verificati il 24 dicembre 2026 (Draft rinominata Private):** [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root), [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA), [DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private) (privata). Identità GitHub e storia dei tre repository conservate. Il nome del prodotto resta DealFinder.

- [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root) è l'unico punto di riferimento corrente per **stato, roadmap e indice delle release**.
- [DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private) è la repository privata dei sorgenti completi, accessibile soltanto con autorizzazione. La genealogia originale già pubblicabile è raggiungibile da Root tramite il merge verificato; i rami e gli asset storici rimangono separati dalla linea attiva. Vedi [indice di provenienza](docs/INDICE-STORICO.md).
- [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA) rimane separato per i collaudi sintetici e la CI pubblica gratuita.
- I sorgenti completi source-only e i riferimenti di rilascio sono custoditi nella repository privata DF-Project-Private. Le ROOT operative, i backup live, i dati reali, i segreti e il kit offline rimangono in custodia privata dell'owner; non pubblicarli in Root o QA né committare segreti o dump in DF-Project-Private.

## Organizzazione

- [`public-source/v3.7.46/`](public-source/v3.7.46/README.md): 128 file source-only approvati dall’owner, con inventario SHA-256 e attribuzioni. **Non è una ROOT installabile**; le implementazioni strategiche non sono incluse.
- [`public-adapted/v3.7.46/`](public-adapted/v3.7.46/README.md): 138 candidati adattati in 80 file autonomi di laboratorio, con dati sintetici e inventario; non riproducono il motore operativo.
- `checkpoints/`: cronologia delle release e integrità documentale.
- `docs/`: roadmap, stato corrente e provenienza.
- `app/replatform/`, `replatform/`, `source/`, `ci/`: materiali/laboratori storici; non sono la ROOT corrente e non vanno installati al posto del rilascio.
- Nessun deploy automatico, nessun accesso di CI ai dati privati o ai provider reali, budget incrementale €0.

La chiusura architetturale e LKI non chiude automaticamente tutti i requisiti commerciali, di performance, privacy, accessibilità o UX del progetto di laurea. La roadmap distingue ciò che è verificato da ciò che richiede ancora evidenze.

Audit 5.5 anticipato il 25/12 su richiesta owner: inventario SEO e precheck qualità acquisiti (21%, mentre 5.4 era in collaudo). [Evidenze](docs/project/QA-EVIDENZE.md). Nessuna nuova release.

**Chiusura 5.4:** consegna reale, destinazione e deduplicazione del campione confermate; prossimo intervento 5.5 (21%). [Evidenze](docs/project/QA-EVIDENZE.md).
