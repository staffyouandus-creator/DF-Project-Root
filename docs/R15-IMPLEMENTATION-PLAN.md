# R15 — Piano d'implementazione e gate

## Principio

La mappa dei 13 oggetti MySQL e dei relativi writer PHP è completata. Non aprire altri cicli di audit generici. Da qui in avanti ogni tranche deve produrre un incremento funzionante della piattaforma futura.

## Tranche A — Foundation (completata)

- ROOT v3.7.10.6 verificata come baseline.
- Frontend attuale congelato come riferimento visivo e funzionale.
- Inventario MySQL completo e mappa sorgenti PHP → 13 tabelle.
- SchemaInspector read-only e DDL di sviluppo per le tabelle cache e migration ledger.
- Regole di esclusione per segreti e dati runtime.
- Nessun DDL eseguito e nessuna modifica al server.

## Tranche B — Next.js build gate (prossimo gate)

- Usare Next.js App Router, React e TypeScript con versioni fissate.
- Ottenere una build Next.js autentica e riproducibile nella CI.
- Verificare static export, routing, asset e compatibilità Apache.
- Non adottare la UI dimostrativa R14; la baseline grafica resta la v3.7.10.6.
- Non installare Node sul server AlterVista e non richiedere software aggiuntivo sul PC dell'utente.

## Tranche C — Primo vertical slice: homepage e offerte

- Creare un endpoint PHP GET versionato, same-origin e strettamente read-only.
- Riutilizzare i reader/validator snapshot esistenti per esporre solo offerte già disponibili e verificate.
- Non chiamare Creators API, non modificare budget, retry, contatori, lock o file.
- Collegare la homepage Next.js con identici asset, CSS, markup, contenuti, URL e interazioni.
- Verificare i sette marketplace, freshness, payload, errori, SEO, responsive e parità visiva.
- Mantenere la homepage PHP live come riferimento e fallback.

## Tranche D — Migrazione progressiva frontend

- Catalogo, categorie e collezioni.
- Search e Compare.
- Blog e Hub.
- Admin, mantenendo identica l'interfaccia e la sicurezza esistente.
- Ogni route migra solo dopo test funzionali, visuali e SEO.

## Tranche E — Persistenza MySQL e repository

- Completare i repository per le tabelle esistenti senza duplicarle.
- Definire il modello dati per prodotti, offerte, storico prezzi e coupon sulla base dei dati reali.
- Centralizzare progressivamente contatori, budget, retry, cooldown, circuit breaker, fairness, scheduler e recovery.
- Confrontare file/SQL in modalità shadow; mismatch sempre espliciti, nessuna autocorrezione silenziosa.
- Separare configurazioni non segrete dai segreti.

## Tranche F — Lock cutover e accettazione

- Inventario di tutti i writer, inclusi cron e processi esterni.
- Prove concorrenti su connessioni MySQL indipendenti.
- Test di timeout, rilascio, perdita connessione, crash e rollback.
- Riconciliazione completa e quiescenza dei writer.
- Approvazione esplicita prima di cambiare l'autorità.

## Criteri di accettazione

- Nessuna variazione non approvata a frontend, CSS, JS, asset, URL o Admin.
- Nessuna regressione funzionale Search/Compare/Blog/Hub/Admin.
- Nessun segreto o dato reale nel repository o nel bundle browser.
- PHP 8.4, MySQL 8.0/InnoDB e API HTTP verificate.
- Build Next.js autentica, test automatizzati, manifest SHA-256, report e rollback.
- Nessuna modifica live senza autorizzazione esplicita.
