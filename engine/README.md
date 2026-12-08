# DealFinder Application Engine

Il motore applicativo è un backend PHP modulare, separato dal livello di presentazione.

## Confini previsti
- Domain: regole commerciali, identità prodotto, budget, politiche e invarianti.
- Application: casi d'uso e orchestrazione.
- Contracts: interfacce per repository, clock, provider, lock e job.
- Infrastructure/MySQL: repository PDO, transazioni, migrazioni e schema inspector.
- Infrastructure/Filesystem: adapter temporanei di compatibilità e asset statici.
- Http: adapter per gli endpoint PHP esistenti, con stessi URL e payload.
- Jobs: manutenzione, sincronizzazione, recovery e aggiornamento catalogo.
- Admin: adapter per la dashboard esistente; UI invariata.

## Prima implementazione
SchemaMetadataReader, PdoSchemaMetadataReader e SchemaInspector leggono esclusivamente information_schema. Non leggono righe applicative e non eseguono DDL/DML. I test usano metadati sintetici, senza connessione al database.

## Regola di integrazione
Il nuovo motore viene introdotto dietro gli endpoint e i template esistenti. Non si crea una nuova UI pubblica. I moduli legacy non vengono duplicati: prima si isolano i contratti, poi si sposta un dominio alla volta.

## Database
MySQL/InnoDB è la destinazione autorevole futura. La configurazione privata è iniettata nel connection provider; nessuna credenziale è hardcoded. Le migrazioni sono esplicite, versionate e mai eseguite automaticamente dal traffico web.

## Next.js e TypeScript
Restano strumenti di sviluppo, build, contratti tipizzati e test isolati. AlterVista non esegue un runtime Node server-side; il motore live rimane PHP.
