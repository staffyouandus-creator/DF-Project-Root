# DF-Project-Root — repository canonica del progetto

**Aggiornamento corrente, 26/12/2026 ore 12:41 CET:** v3.7.46 installata e verificata nel perimetro documentato, 1.610 file source-only, pin privato `34b818430ef8db53dfcab81c20423efe2ff1b3a9` (tree sorgente `dcb7f99d293ebba2f7d2906b6f3a8ba78cd2b2d5`). 5.5: 75%; Browser e accessibilità 100% (4/4) nel perimetro Chromium esplicitamente accettato dall’owner alle 11:48, 15/15 sonde live; 18 scansioni automatiche senza violazioni riportate, 593 incomplete; Firefox/WebKit e lettori di schermo reali non attestati. 5.5.5 Analytics first-party 50% (2/4), patch installata disattivata, 13 file (9 sostituzioni + 4 nuovi), 15/15 sonde live; pin tecnico installato 86dc4279c841a440e616723f11e534932d3dd35f (tree 0e48b9d4f4c627e8850ed35670e2f0d0a7d08c85, 1.614 file), 263/263 controlli PHP 8.0.30 e 36/36 Chromium in fixture; raccolta disattivata, nessuna nuova tabella creata, GA4 invariata; entrambe le informative aggiornate e verificate, import schema riferito dall’owner, configurazione locale di attivazione e disattivazione consegnata; attesa installazione, verifica Admin/DB e collaudo. SEO strutturata e monitoraggio errori 4/4 ciascuno nel perimetro documentato; 13/13 Blog, 15/15 HTTPS e 11/11 controlli HTTP monitoraggio live. Core Web Vitals 100% (4/4) nel perimetro documentato: 20/20 HTTP live; LCP mobile replay mediana 2.900 → 1.652 ms. CrUX desktop prepatch periodo 22/11–19/12: LCP p75 463 ms, CLS 0,00, INP N/D; nessun dato mobile separato. CDN effettivo 1/7 giorni; follow-up campo 28/01/2027. 5.4 100% (19/19) invariata; 5.3.1 C/R. Nessun deploy automatico, modifica DB o nuova chiamata provider di test; email/rinnovo LKI non generalizzati. Kit continuità esclusivamente su richiesta dell’owner. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/5077b0123fdbe5231421da8aa7382581025229e1).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](docs/project/ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

**Rilascio stabile di riferimento: v3.7.46 (22 dicembre 2026).** Accettato dall'owner come nuova base di sviluppo. Questo è il repository pubblico di documentazione, checkpoint e materiali pubblicabili; non è una ROOT installabile e non contiene il rilascio operativo integrale.

## Dossier di progetto

**[Documentazione completa sanificata e roadmap](docs/project/README.md)**: storia dello sviluppo, architettura corrente, requisiti, ADR, UI/UX, QA, operatività e [piano verso la conclusione](docs/project/ROADMAP.md). Il dossier integra le conoscenze recuperate dal progetto senza pubblicare conversazioni integrali o materiale operativo riservato. La roadmap congelata rimane invariata.

**[Ripartire senza chat](docs/project/RIPARTENZA-SENZA-CHAT.md)** · **[Quadro d’insieme](docs/project/QUADRO-AVANZAMENTO.md)** · [Audit di completezza](docs/project/AUDIT-COMPLETEZZA-2026-12-23.md) · [Funzionalità da preservare](docs/project/REGISTRO-FUNZIONALITA.md)

**Ciclo concluso:** [audit e razionalizzazione sorgenti](docs/project/PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md). Ciclo snellimento v3.7.46 accettato e concluso dall’owner il 24 dicembre 2026 alle 20:06 CET: 1.595 file source-only. Ritiro dei dati legacy completato, coordinamento protetto; compattazione MySQL verificata senza variazioni logiche o cancellazioni. 5.3.1 chiusa 5/5 nel perimetro approvato il 25 dicembre; hotfix localizzazione Search/Compare e titoli Search accettato dall’owner; 5.4 conclusa 100% (19/19 gate); notifica reale a schede chiuse e destinazione Amazon confermate il 25/12. [6.2 Lucide](docs/project/PROSSIMO-INTERVENTO-6.2-LUCIDE.md) 4/4 accettato.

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
