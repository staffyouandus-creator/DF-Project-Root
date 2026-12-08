# R15 — Piano d'implementazione e gate

## Principio

Non ripetere audit già conclusi. Ogni tranche deve produrre codice eseguibile, un test riproducibile e un risultato verificabile. Il frontend pubblico resta invariato; l'Admin Center può essere esteso soltanto con strumenti tecnici strettamente necessari al backend, senza ridisegni o regressioni dei flussi esistenti.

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

## Tranche F — Riconciliazione read-only (R15.3)

- Esporre un comando autonomo in Admin → API & Cache → Diagnostica, senza passare dall'inventario generale.
- Confrontare `app/cache` e Search runtime/state con le righe SQL omonime, includendo il namespace `search:creators-budget.json`.
- Produrre un report bounded con stato complete/partial/error, examined, identical, missing, different, skipped, SQL-only, byte, durata e conteggi per origine/tipologia.
- Directory Search assente/non leggibile = errore, mai scansione completa vuota.
- Nessuna importazione, correzione, cancellazione o pulizia; file autorevoli, SQL shadow.
- La scansione non è atomica con writer attivi e non autorizza cutover.
- Il frontend pubblico resta byte-identico; l'unica estensione UI è il pannello tecnico dell'Admin concordato.

## Tranche G — Repository shadow unificato (R15.4, dopo revisione del report)

- Unificare i writer shadow dietro repository e contratti comuni, preservando la lettura stabile del file sotto lock.
- Testare payload invalidi, DB non disponibile, advisory lock busy/release, generazione stale, hash mismatch e scrittura file non bloccata da SQL.
- Aggiungere circuit breaker solo dopo aver implementato e testato delete/tombstone semantics.
- Mantenere esclusi IP/client rate-limit state, token, segreti e lock inode.
- Definire nuovi modelli prodotti/offerte/storico/coupon solo dopo l'analisi dei dati reali Creators API.

## Tranche H — Lock cutover e accettazione

- Inventario di tutti i writer, inclusi cron e processi esterni.
- Prove concorrenti su connessioni MySQL indipendenti.
- Test timeout, rilascio, perdita connessione, crash e rollback.
- Riconciliazione completa e quiescenza dei writer.
- Approvazione esplicita prima di cambiare l'autorità.

## Criteri di accettazione

- Nessuna variazione non approvata al frontend pubblico, CSS, JS, asset, URL o SEO; l'Admin può ricevere soltanto le estensioni tecniche approvate.
- API same-origin e read-only verificata.
- Nessun segreto o dato reale nel repository o nel bundle browser.
- PHP 8.4 e MySQL 8.0/InnoDB verificati.
- Build Next.js e typecheck isolati superati.
- Nessuna modifica live senza autorizzazione esplicita.
