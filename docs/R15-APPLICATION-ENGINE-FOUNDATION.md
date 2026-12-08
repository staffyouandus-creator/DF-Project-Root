# R15 — DealFinder Application Engine Foundation

**Baseline:** DealFinder ROOT v3.7.10.6  
**Hosting:** AlterVista · PHP 8.4 · MySQL 8.0/InnoDB  
**Status:** development branch only; no production deployment or database cutover.

## 1. Binding direction

Il frontend pubblico è congelato: non ridisegnare, convertire, sostituire o rigenerare homepage, pagine pubbliche, template PHP pubblici, markup, CSS, JavaScript, asset, testi, URL, SEO, responsive behavior o interazioni. Il sito pubblico PHP live resta online e invariato. L'Admin Center può ricevere estensioni tecniche strettamente necessarie al backend (come report read-only), senza ridisegno e senza alterare i flussi amministrativi esistenti.

Il backend può essere modularizzato e migliorato dietro le interfacce attuali. PHP resta il runtime server-side di produzione su AlterVista. MySQL è la persistenza autorevole pianificata dopo migrazione controllata e approvazione.

Next.js, React e TypeScript sono confinati al livello di sviluppo/tooling, ai contratti API tipizzati, alla validazione delle build e agli strumenti tecnici isolati. Non vengono distribuiti come frontend pubblico e non si presume un runtime Node.js persistente su AlterVista. Un export statico Next.js non è un backend PHP e non giustifica la sostituzione del frontend esistente.

## 2. Hosting-aware architecture

- **Public UI:** current PHP templates and existing assets, unchanged.
- **Admin Center:** existing backend interface; narrowly scoped technical diagnostics may be added without redesigning or changing existing workflows.
- **Production application services:** modular PHP 8.4 services and same-origin HTTP endpoints.
- **Typed contracts/tooling:** TypeScript contracts and an isolated Next.js App Router CI workspace; no production UI output.
- **Persistence:** existing MySQL 8.0/InnoDB database my_dealfinder; preserve the 13 existing tables and their contracts.
- **Legacy adapters:** current filesystem cache/state adapters remain active until each domain passes shadow comparison, concurrency, recovery and rollback gates.

## 3. First working vertical slice — homepage offers read model

R15.1 adds a same-origin GET/HEAD endpoint at /api/v1/home/offers.php?market=IT.

The endpoint:
- reuses the existing df_portal_offers_api_enabled() and df_portal_offers_cached() readers;
- reads only already cached and verified Creators API items;
- does not call Creators API, df_portal_offers_load(), refresh admission, retry mutation or maintenance;
- does not write files, operational state or MySQL;
- returns only an explicit allowlist of public offer fields;
- validates marketplace, Amazon product URL, image host, currency, discount and freshness;
- does not access user, authentication, MFA, newsletter or audit records.

The existing homepage does not call this endpoint in this tranche. The endpoint is a stable backend contract for a later approved consumer. The public homepage therefore remains untouched by this patch.

## 4. Next.js and TypeScript build gate

The isolated engine/next App Router workspace compiles the shared TypeScript contract and documents the endpoint contract for CI verification. It is an engineering artifact only, is marked noindex, and is never copied into the public ROOT. CI reuses the repository's existing pinned Next.js/React/TypeScript dependency lock to avoid introducing another dependency set.

## 5. Persistence boundaries

- df_cache_snapshots and df_cache_operational_state already exist and contain production data. Never recreate them.
- df_engine_schema_migrations is a planned new table and has not been installed.
- Existing identity, MFA, newsletter, membership and audit tables remain unchanged.
- Filesystem remains authoritative for operational state; SQL remains mirror/guard until the owner explicitly approves cutover.
- R15.2 extends the mirror to Creators budget counters (search:creators-budget.json) and bounded portal diagnostics (portal-runtime-diagnostics.json). Both remain file-authoritative; no SQL decision reads are activated.
- The SQL CAS candidate may inspect these rows but rejects writes to budget and diagnostics with readonly.
- Lock file inodes/flock ownership are not serialized as rows. MySQL advisory locks are a separate coordination layer and require an independent, quiescent cutover.
- No migration is executed automatically from an HTTP request.

## 6. R15.2 — operational counters shadow mirror

The incremental patch adds no table and no DDL. It mirrors the Creators budget state after the existing locked file write and mirrors diagnostics after atomic file replacement. Strict validators reject malformed payloads and credential-like budget fields. CI uses an ephemeral MySQL 8.0 service to test the mirror and the existing SQL CAS repository on independent PDO connections.

The Creators budget reader remains file-based. Circuit-breaker files are deferred until explicit delete/tombstone semantics are implemented; IP/client-key rate-limit files and private configuration are excluded. Physical lock files remain in place. The bulk importer skips diagnostics because its import lock does not coordinate with the diagnostics writer; the writer itself mirrors after atomic replacement.

## 7. Release gates

1. PHP lint and read-model unit tests pass.
2. Endpoint contract and no-write boundary are checked in CI.
3. Next.js App Router static build and TypeScript strict check pass in CI.
4. A staging-only smoke test confirms response codes, ETag and market behavior.
5. Public homepage and all public routes/assets remain unchanged; existing Admin workflows pass regression checks and any explicitly approved technical diagnostic extension is verified.
6. No production upload or DB write occurs without explicit approval.
