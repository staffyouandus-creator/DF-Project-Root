# Cronologia e provenienza della conoscenza

**Aggiornamento corrente, 26/12/2026 ore 09:56 CET:** v3.7.46 installata e verificata nel perimetro documentato, 1.608 file source-only, pin privato `b8d236959a52babca6adffdf09ad5e414e9253a3` (tree sorgente `db2a032cb2a88e4e0236a9fbd72fa8ddf3ed6260`). SEO strutturata: 3/4 gate, 75%; resta l’accettazione globale del perimetro campionario. 5.5: 25%; 5.4 100% (19/19) invariata. 13/13 controlli Blog live e 15/15 redirect HTTPS live positivi, senza seguire destinazioni commerciali. Nessun deploy automatico, modifica DB o nuova chiamata provider di test; email/rinnovo LKI non generalizzati. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/fef236e352282a956ca360a0ad5484eddd79a0b1).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

La ricostruzione sintetizza **44 conversazioni di sviluppo reperite nel progetto indicato**, oltre al checkpoint corrente e alla consolidazione del repository. Non vengono inclusi testi integrali, link privati, allegati riservati, conversazioni esterne al progetto o sorgenti operativi. I singoli capitoli specificano i limiti delle fonti e distinguono le conferme dell'owner dalle affermazioni storiche di collaudo. Non si presume che ogni allegato storico sia stato riesaminato o che ogni micro-release fosse effettivamente installata.

| Capitolo | Periodo / famiglia release | Centro di gravità |
|---|---|---|
| [01 Origini](history/01-origini.md) | 18–30 novembre 2026; v2.x – v3.7.0.2 | Nascita portale, integrazione moduli, amministrazione, editorialità, design e performance |
| [02 Consolidamento](history/02-consolidamento.md) | Fine novembre – inizio dicembre; famiglia v3.7.0 e primi checkpoint .10 | Consolidamento UI, promozioni, organizzazione dati, mirror, sicurezza, candidati |
| [03 Evoluzione](history/03-evoluzione.md) | 7–11 dicembre; .10.6 e .11 – .12 | Laboratorio React, revisione architettura, passaggio progressivo alle autorità SQL |
| [04 Replatform](history/04-replatform.md) | Metà dicembre; .12 – .38 | Backend, recuperi regressioni, QA separata, migrazione progressiva delle superfici |
| [05 Roadmap macrofase 5](history/05-roadmap-macrofase5.md) | 16–22 dicembre; .39 – .45.23 | Replatform concluso, 34 requisiti approvati, interoperabilità, AI ridotta, catalogo, Account |
| [06 Stabilizzazione](history/06-stabilizzazione-v3.7.46.md) | 22 dicembre; .45.24 – .46 | Monolite modulare, LKI, release stabile e consolidamento GitHub |

## Navigare la documentazione pubblica precedente

I checkpoint storici disponibili sul branch canonico mantengono il proprio valore documentale, non sono da reinstallare: [v3.7.33](../../checkpoints/v3.7.33/README.md), [v3.7.35](../../checkpoints/v3.7.35/README.md), [v3.7.36](../../checkpoints/v3.7.36/README.md), [v3.7.37](../../checkpoints/v3.7.37/README.md), [v3.7.38](../../checkpoints/v3.7.38/README.md), [v3.7.39](../../checkpoints/v3.7.39/README.md), [v3.7.40](../../checkpoints/v3.7.40/README.md), [v3.7.41](../../checkpoints/v3.7.41/README.md), [v3.7.46 (baseline corrente)](../../checkpoints/v3.7.46/README.md).

La [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md) conserva i 34 identificativi. La [roadmap aggiornata del dossier](ROADMAP.md) registra le decisioni intervenute e i gate residui. Lo [storico Git](../INDICE-STORICO.md) conserva la genealogia e non rende automaticamente installabile un checkout storico.

## Stato dell'archivio

Le fonti primarie private e l'indice puntuale delle evidenze rimangono in custodia dell'owner. Il dossier pubblico è una ricostruzione tecnica curata e sanificata, non un'esportazione della piattaforma di chat, non una certificazione indipendente di tutto il lavoro passato e non una copia integrale dei materiali della tesi.

## Chiusura 24 dicembre 2026 — Admin Center 08 accettato

Alle 12:23 CET l’owner ha dichiarato concluso il capitolo Admin Center e chiesto consolidamento GitHub e kit di continuità. Versione applicativa **v3.7.46** invariata, sorgente privato 1.673 file source-only, pin accettato 331ecb003840925996c4f5be098e7a88529d6dbc, tree a0cb0117811ecf4349cb85f65e08c2a5e291d268. Dal pin 03 accettato: sei sostituzioni, 1.667 file invariati, zero aggiunte/rimozioni. Verificati 1.673/1.673 blob Git, percorsi e byte sul riferimento remoto privato, e hash locali; non equivale a verifica autonoma dell'installazione FTP, runtime o DB di produzione. Le prove e i rollback privati 01–08 restano conservati, i precedenti pin restano storici. Ultima patch incrementale 08 da 07, non reinstallare sul riferimento accettato.

Admin Center chiuso nel perimetro approvato: cockpit, gerarchia e contrasto delle card, quattro colonne responsive, toolbar, guide contestuali alto destra e stampa redatta, select nativi, API & Cache con tutti i report pertinenti nella tab autorizzata, Configurazioni compatte, e Blog nativo con editor unificato e toolbar estesa senza modificare la struttura pubblica degli articoli. SunEditor esterno rinviato, nessuna nuova dipendenza. 08: 262 edizioni, 21.796 confronti parser e callback storici, 25 scenari/243 verifiche editor, 6/102 toolbar, 4 PDF/8 pagine redatte; test persistenza disposable 8/8 per PHP 8.0 e 8.4. Precheck 226/226, riproduzione e rollback 1.673/1.673, ZIP Windows classico verificato. L’accettazione dell’owner è riferita al capitolo concluso, non una certificazione autonoma del live.

Lucide (6.2: 100%, 4/4 gate), Account Center e Brand restano accettati. **5.3.1 — ricerca intelligente MySQL torna priorità operativa, 20% (1/5 gate) invariato.** Gate 2–5 ancora aperti: audit di percorso Search/Compare e condizioni di fallback, filtri/ordine/mercati, vuoti/scaduti e conteggi provider, performance e regressioni. Quindi 5.4 residue. 34 requisiti originari e 45 gate invariati; non anticipare percentuali, gate, release o prove di produzione. Nessuna modifica DB, quote, cron, acquisizione, grafica pubblica, permessi, nessun deploy o costo. Conservare il kit source-only privato e verificato; per sviluppi successivi una sola patch incrementale installabile dalla baseline verificata.

**Decisione owner successiva — 24 dicembre 2026, 12:30 CET:** prossimo intervento [audit completo e snellimento sorgenti](PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md). Prima audit in sola lettura, grafo dipendenze e evidenze, quindi proposta di consolidamento/rimozione e lotti autorizzati con rollback. 5.3.1 rimane al 20% (1/5), da riprendere dopo questa priorità; nessun gate o avanzamento implicito. Baseline 08 accettata invariata, nessuna modifica applicativa in questa registrazione.
