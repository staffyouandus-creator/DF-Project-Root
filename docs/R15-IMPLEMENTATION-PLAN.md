# R15 — Piano d'implementazione e gate

## Principio

Non ripetere audit già conclusi. Ogni tranche deve produrre codice eseguibile, un test riproducibile e un risultato verificabile. Il frontend pubblico e la UI Admin restano invariati.

## Tranche A — Foundation (completata)

- ROOT v3.7.10.6 verificata.
- Inventario completo del database live e mappa dei 13 oggetti MySQL ai writer PHP.
- SchemaInspector read-only e DDL di sviluppo; nessun DDL eseguito.
- Confini di sicurezza e baseline SHA-256 frontend.

## Tranche B — Engine contract workspace (in corso)

- Next.js App Router, React e TypeScript in un workspace isolato di CI.
- Contratti TypeScript condivisi per le API PHP.
- Build Next.js statica e typecheck strict in CI, senza deploy e senza sostituire il frontend pubblico.

## Tranche C — API PHP read-only (R15.1)

- Endpoint same-origin /api/v1/home/offers.php.
- Riutilizzo dei reader e validatori snapshot esistenti.
- Nessuna chiamata Creators API, nessuna scrittura file/SQL, nessuna mutazione di retry, budget, lock o stato.
- La homepage pubblica non viene collegata né modificata in questa tranche; anche l'Admin resta invariato.
- Contratto versionato, allowlist campi, validazione market/currency/URL/freshness, ETag.

## Tranche D — Consumer integration (solo dopo approvazione)

- Collegare un consumer tecnico isolato all'API PHP.
- Non modificare la homepage pubblica o l'Admin.

## Tranche E — Operational counters shadow mirror (R15.2/R15.2.1)

- Estende df_cache_operational_state senza DDL con i kind budget e diagnostics.
- Il Creators Budget viene specchiato dopo flush mentre il lock esclusivo file è ancora detenuto.
- Le diagnostiche vengono specchiate dopo atomic rename, sopprimendo la telemetria ricorsiva.
- Correzione R15.2.1: bootstrap condizionale per Search/Compare e path Search indipendente dalla forma storica di DF_ROOT.
- File ancora autorevoli; nessuna decisione letta da SQL e nessun cambio di modalità.
- CAS SQL legge/verifica ma rifiuta scritture su budget/diagnostics.
- Live smoke screenshot: entrambi i record presenti, JSON valido e SHA-256 self-check OK. Reconciliation completa filesystem/SQL ancora da eseguire.

## Tranche F — Reconciliation completa e repository unificato (prossimo obiettivo R15.3)

- Confrontare filesystem e SQL allo stesso timestamp, sullo stesso ROOT e con i writer quiescenti.
- Estendere il confronto alle directory operative Search senza conteggiare file lock, cache token o segreti.
- Produrre un report read-only con conteggi per kind: identical, missing, different, SQL-only, skipped e partial/error.
- Non importare o cancellare automaticamente righe durante il report.
- Unificare i writer shadow dietro repository e contratti comuni, preservando la lettura stabile del file sotto lock.
- Aggiungere circuit breaker solo dopo aver implementato e testato delete/tombstone semantics.
- Mantenere esclusi IP/client rate-limit state, token, segreti e lock inode.
- Definire nuovi modelli prodotti/offerte/storico/coupon solo dopo l'analisi dei dati reali Creators API.

## Tranche G — Lock cutover e accettazione

- Inventario di tutti i writer, inclusi cron e processi esterni.
- Prove concorrenti su connessioni MySQL indipendenti.
- Test timeout, rilascio, perdita connessione, crash e rollback.
- Riconciliazione completa e quiescenza dei writer.
- Approvazione esplicita prima di cambiare l'autorità.

## Criteri di accettazione

- Nessuna variazione non approvata a frontend, CSS, JS, asset, URL, SEO o Admin.
- API same-origin e read-only verificata.
- Nessun segreto o dato reale nel repository o nel bundle browser.
- PHP 8.4 e MySQL 8.0/InnoDB verificati.
- Build Next.js e typecheck isolati superati.
- Nessuna modifica live senza autorizzazione esplicita.
