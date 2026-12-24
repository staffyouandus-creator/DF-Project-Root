# DF-Project-Root — repository canonica del progetto

**Rilascio stabile di riferimento: v3.7.46 (22 dicembre 2026).** Accettato dall'owner come nuova base di sviluppo. Questo è il repository pubblico di documentazione, checkpoint e materiali pubblicabili; non è una ROOT installabile e non contiene il rilascio operativo integrale.

## Dossier di progetto

**[Documentazione completa sanificata e roadmap](docs/project/README.md)**: storia dello sviluppo, architettura corrente, requisiti, ADR, UI/UX, QA, operatività e [piano verso la conclusione](docs/project/ROADMAP.md). Il dossier integra le conoscenze recuperate dal progetto senza pubblicare conversazioni integrali o materiale operativo riservato. La roadmap congelata rimane invariata.

**[Ripartire senza chat](docs/project/RIPARTENZA-SENZA-CHAT.md)** · **[Quadro d’insieme](docs/project/QUADRO-AVANZAMENTO.md)** · [Audit di completezza](docs/project/AUDIT-COMPLETEZZA-2026-12-23.md) · [Funzionalità da preservare](docs/project/REGISTRO-FUNZIONALITA.md)

**Prossimo intervento scelto dall’owner:** [restyling mirato Admin Center](docs/project/PIANO-PRIMO-INTERVENTO-ADMIN-CENTER.md), audit e mockup da approvare; 5.3.1 ricerca MySQL (1/5) sospeso fino a chiusura del ciclo. [6.2 — Lucide Icons, 100%, 4/4 gate](docs/project/PROSSIMO-INTERVENTO-6.2-LUCIDE.md) concluso e accettato il 23 dicembre; versione applicativa v3.7.46 invariata. Nessun avvio del restyling generale.

## Stato corrente

- Macrofasi 1–4 e 5.1 concluse; 5.2 chiusa nel perimetro ridotto approvato (Smart Product Titles Advanced, niente Gift Finder).
- Transizione C al monolite modulare completata nelle quattro tranche v3.7.45.24–.27. Il portale mantiene PHP/MySQL e le superfici Next.js già consolidate.
- Problema LKI risolto e collaudato sul sito nella famiglia v3.7.45.28; v3.7.46 consolida l'architettura, la gestione dei preferiti e degli alert e le ultime rifiniture UI. Nessuna verifica continua del prezzo in tempo reale promessa.
- 632 modelli Next.js (170 superfici pubbliche e 462 catalogo); la promozione .46 ha ricostruito la parte interessata e verificato la parità.
- Rifiniture Account Center accettate il 23 dicembre, cron LKI ripristinato e migrazione preferenza notifiche verificata secondo evidenze owner; sorgente poi consolidato con Brand in Draft privata, 1.672 file, owner conferma 19:13 CET. Nessuna nuova versione applicativa.
- Admin Center 03 accettato il 24 dicembre alle 07:38 CET; riferimento privato source-only consolidato 1.673 file. Restyling dei pannelli operativi in corso; mockup da approvare prima del codice.
- [Checkpoint v3.7.46](checkpoints/v3.7.46/README.md) e [roadmap corrente con requisiti e spunte](docs/project/ROADMAP.md).
- [Roadmap storica approvata, 16 dicembre](docs/ROADMAP-APPROVATA-2026-12-16.md), mantenuta invariata; [checkpoint storico v3.7.41](checkpoints/v3.7.41/README.md).

## Regola permanente di sviluppo e tracciabilità

**Ogni aggiornamento del progetto deve essere registrato in DF-Project-Root** prima di considerare concluso l’intervento. Aggiornare [CHANGELOG](CHANGELOG.md), roadmap e checkpoint pertinenti; registrare esito dei test, limiti, modifiche, decisioni e release solo se effettivamente assegnata. Le istruzioni per ogni nuovo ciclo o agente sono in [AGENTS.md](AGENTS.md) e nel [protocollo di aggiornamento](docs/project/PROTOCOLLO-AGGIORNAMENTI.md). Includere solo materiale pubblico autorizzato; custodire separatamente sorgenti completi, segreti e dati privati.

## Repository e continuità

**Nomi verificati il 24 dicembre 2026:** [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root), [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA), [DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private) (privata). DF-Project-Private è il nuovo nome di DF-Project-Draft; identità GitHub e storia dei tre repository conservate. Il nome del prodotto resta DealFinder.

- [DF-Project-Root](https://github.com/staffyouandus-creator/DF-Project-Root) è l'unico punto di riferimento corrente per **stato, roadmap e indice delle release**.
- [DF-Project-Private](https://github.com/staffyouandus-creator/DF-Project-Private) è la repository privata dei sorgenti completi, accessibile soltanto con autorizzazione. La genealogia originale già pubblicabile è raggiungibile da Root tramite il merge verificato; i rami e gli asset storici rimangono separati dalla linea attiva. Vedi [indice di provenienza](docs/INDICE-STORICO.md).
- [DF-Project-QA](https://github.com/staffyouandus-creator/DF-Project-QA) rimane separato per i collaudi sintetici e la CI pubblica gratuita.
- I sorgenti completi source-only e i riferimenti di rilascio sono custoditi nella repository privata Draft. Le ROOT operative, i backup live, i dati reali, i segreti e il kit offline rimangono in custodia privata dell'owner; non pubblicarli in Root o QA né committare segreti o dump in Draft.

## Organizzazione

- [`public-source/v3.7.46/`](public-source/v3.7.46/README.md): 128 file source-only approvati dall’owner, con inventario SHA-256 e attribuzioni. **Non è una ROOT installabile**; le implementazioni strategiche non sono incluse.
- [`public-adapted/v3.7.46/`](public-adapted/v3.7.46/README.md): 138 candidati adattati in 80 file autonomi di laboratorio, con dati sintetici e inventario; non riproducono il motore operativo.
- `checkpoints/`: cronologia delle release e integrità documentale.
- `docs/`: roadmap, stato corrente e provenienza.
- `app/replatform/`, `replatform/`, `source/`, `ci/`: materiali/laboratori storici; non sono la ROOT corrente e non vanno installati al posto del rilascio.
- Nessun deploy automatico, nessun accesso di CI ai dati privati o ai provider reali, budget incrementale €0.

La chiusura architetturale e LKI non chiude automaticamente tutti i requisiti commerciali, di performance, privacy, accessibilità o UX del progetto di laurea. La roadmap distingue ciò che è verificato da ciò che richiede ancora evidenze.
