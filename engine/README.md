# DealFinder Application Engine

Il backend applicativo resta PHP sul server AlterVista. Il frontend della nuova generazione è Next.js App Router, React e TypeScript.

## Architettura

- **Frontend:** Next.js centrale, static export compilato in CI e servito da Apache/AlterVista.
- **Backend:** API PHP same-origin, riuso dei servizi esistenti e contratti OpenAPI.
- **Persistenza:** MySQL/InnoDB come fonte autorevole futura, con repository PDO e migrazioni esplicite.
- **Compatibilità:** le route PHP attuali restano attive durante la migrazione; nessun Node server-side persistente è richiesto su AlterVista.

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

Il frontend pubblico e l'Admin devono mantenere la parità visiva e funzionale con v3.7.10.6. Il prototipo R14 non è il riferimento grafico.

## MySQL

Le 13 tabelle esistenti sono inventariate in docs/R15-LIVE-MYSQL-FULL-EXPORT-AUDIT.md e mappate ai sorgenti PHP in docs/R15-LIVE-SOURCE-TO-MYSQL-MAP.md. Non ricreare tabelle già presenti. Le migrazioni sono versionate, esplicite e mai eseguite automaticamente dal traffico web.

La configurazione privata viene iniettata nel connection provider; nessuna credenziale viene serializzata nei log, nelle risposte API o nei bundle client.

## Primo vertical slice

Homepage Next.js con offerte reali ottenute da un endpoint PHP GET read-only. L'endpoint riutilizza i reader/validator esistenti e non effettua refresh upstream o scritture. La UI deve riprodurre quella attuale senza redesign. Solo dopo il superamento dei gate si estende il percorso alle altre pagine.
