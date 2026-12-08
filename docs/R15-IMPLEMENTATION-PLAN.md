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
- Riutilizzo delle dipendenze già bloccate nel repository; nessun software richiesto sul PC dell'utente.

## Tranche C — API PHP read-only (R15.1)

- Endpoint same-origin /api/v1/home/offers.php.
- Riutilizzo dei reader e validatori snapshot esistenti.
- Nessuna chiamata Creators API, nessuna scrittura file/SQL, nessuna mutazione di retry, budget, lock o stato.
- Contratto versionato, allowlist campi, validazione market/currency/URL/freshness, ETag.
- Test unitari sintetici e controlli CI no-write.
- La homepage pubblica non viene collegata né modificata in questa tranche; anche l'Admin resta invariato.

## Tranche D — Consumer integration (solo dopo approvazione)

- Collegare un consumer tecnico isolato all'API PHP.
- Non modificare la homepage pubblica o l'Admin.
- Se un futuro consumer richiede variazioni di markup, CSS, JS, asset o comportamento, fermarsi e chiedere approvazione.

## Tranche E — Persistenza MySQL

- Completare i repository per le tabelle esistenti senza duplicarle.
- Mantenere filesystem autorevole fino a confronto completo e prove concorrenti.
- Riconciliare la differenza tra 2.716 stati/30 snapshot dell'export e il precedente checkpoint.
- Definire nuovi modelli prodotti/offerte/storico/coupon solo dopo l'analisi dei dati reali.

## Tranche F — Lock cutover e accettazione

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
