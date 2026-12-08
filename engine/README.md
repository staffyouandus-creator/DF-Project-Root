# DealFinder Application Engine

Il motore server-side di produzione resta PHP sul server AlterVista. Il frontend pubblico e la UI Admin esistenti sono congelati e non vengono convertiti, ridisegnati o sostituiti.

## Architettura

- **Frontend pubblico:** template PHP, markup, CSS, JavaScript, asset, URL, SEO e comportamenti attuali, invariati.
- **Backend:** servizi PHP 8.4 modulari e API HTTP same-origin, riutilizzando i servizi commerciali, di autenticazione, newsletter, sicurezza e cache esistenti.
- **Tooling e contratti:** Next.js App Router, React e TypeScript in un workspace isolato di CI per compilare e verificare contratti applicativi. Nessun output viene distribuito sul sito pubblico e nessun runtime Node è richiesto su AlterVista.
- **Persistenza:** MySQL/InnoDB come futura fonte autorevole, con repository PDO e migrazioni esplicite; filesystem ancora autorevole fino al cutover approvato.

## Confini

- Domain: regole commerciali, identità prodotto, budget, politiche e invarianti.
- Application: casi d'uso e orchestrazione.
- Contracts: repository, clock, provider, lock e job.
- Infrastructure/MySQL: repository PDO, transazioni, migrazioni e schema inspector.
- Infrastructure/Filesystem: adapter temporanei di compatibilità e asset statici.
- HTTP: adapter per endpoint PHP esistenti e nuovi endpoint versionati.
- Jobs: manutenzione, sincronizzazione, recovery e aggiornamento catalogo.
- Admin: adapter per la dashboard esistente; UI invariata.

## Regola di integrazione

Non creare un secondo backend. I servizi PHP esistenti sono la base da riutilizzare e collegare alle API. I repository vengono introdotti dietro i servizi e gli endpoint correnti; un dominio viene migrato alla volta.

Il prototipo R14 è storico e contiene UI/dati dimostrativi: non è un riferimento approvato e non viene distribuito.

## MySQL

Le 13 tabelle esistenti sono inventariate in docs/R15-LIVE-MYSQL-FULL-EXPORT-AUDIT.md e mappate ai sorgenti PHP in docs/R15-LIVE-SOURCE-TO-MYSQL-MAP.md. Non ricreare tabelle già presenti. Le migrazioni sono versionate, esplicite e mai eseguite automaticamente dal traffico web.

La configurazione privata viene iniettata nel connection provider; nessuna credenziale viene serializzata nei log, nelle risposte API o nei bundle client.

## Primo vertical slice — homepage offers API

engine/patches/r15-home-offers-api/ contiene un patch PHP GET/HEAD read-only per esporre offerte già verificate dalla cache esistente. Non chiama Creators API, non modifica stati, lock, retry, file o MySQL e non modifica la homepage pubblica. Il contratto TypeScript condiviso è in engine/contracts/home-offers.ts.

Il workspace engine/next/ è esclusivamente CI/tooling: build App Router e typecheck, non una nuova UI del sito.

## R15.2 — operational counters mirror

R15.2 estende il mirror esistente alla contabilità Creators (search:creators-budget.json) e ai contatori diagnostici (portal-runtime-diagnostics.json). I file restano autorevoli; non vengono attivate letture decisionali SQL e non viene introdotto alcun DDL. Il CAS SQL può leggere questi record ma rifiuta esplicitamente le scritture sui kind budget e diagnostics. Lock fisici, segreti, token e rate-limit file con identificatori client restano esclusi. La suite engine/tests/r15-state-mysql-integration.php usa MySQL 8.0 usa-e-getta in CI e fixture SOURCE-SAFE v3.7.10.6.
