# R15 — Piano d'implementazione e gate

## Tranche A — Foundation
- Congelare formalmente il frontend.
- Allineare la documentazione alla baseline v3.7.10.6 e alla direzione backend-first.
- Inventariare writer e persistenze.
- Aggiungere DDL canonico delle tabelle cache già attese dal codice.
- Aggiungere schema migration ledger.
- Rafforzare `.gitignore` e CI per impedire l'ingresso di file runtime e segreti.
- Nessun codice collegato al runtime live; nessun DDL eseguito.

## Tranche B — Repository e migrazioni verificabili
- Schema inspector read-only per MySQL 8.0/InnoDB.
- Registro migrazioni con checksum immutabili.
- Verifica che una migrazione già applicata abbia lo stesso checksum.
- Nessun auto-migration su richieste web.
- Backup e report prima/dopo.

## Tranche C — Operational State e cache commerciali
- Estendere i repository già presenti.
- Introdurre CAS/versioning dove necessario.
- Confrontare SQL/file in staging e leggere i mismatch senza auto-correzioni.
- Migrare una famiglia di chiavi alla volta.
- Mantenere filesystem autorevole durante la fase shadow.

## Tranche D — Search/Compare runtime
- Budget API e fairness;
- rate limit endpoint/client;
- circuit breaker e cooldown;
- browse nodes e capability;
- tassi FX e cache provider;
- stato e diagnostica comparatore.

Le quote e i contatori devono usare update atomici e transazioni, non read-modify-write non protetti.

## Tranche E — Configurazioni, editoriali e job
- Separare valori non segreti da credenziali.
- Spostare configurazioni non segrete in repository SQL, mantenendo invariata la UI Admin.
- Segreti e chiavi restano in file privati protetti.
- Migrare editorial overrides/publications con revisioni e audit.
- Uniformare scheduler e manutenzione.

## Tranche F — Lock cutover e accettazione
- Inventario di tutti i writer, compresi cron e processi esterni.
- Prove concorrenti su connessioni MySQL indipendenti.
- Test di timeout, rilascio, perdita connessione, crash e rollback.
- Riconciliazione completa e quiescenza.
- Approvazione esplicita dell'utente prima di cambiare l'autorità.

## Criteri di accettazione
- Nessuna variazione al frontend, ai file CSS/JS/asset o agli URL.
- Nessuna regressione funzionale Search/Compare/Blog/Hub/Admin.
- Nessun segreto o dato reale nel repository.
- PHP 8.4, MySQL 8.0/InnoDB e API HTTP verificate.
- Test automatizzati, manifest SHA-256, report e rollback.
- Nessuna modifica live senza autorizzazione esplicita.
