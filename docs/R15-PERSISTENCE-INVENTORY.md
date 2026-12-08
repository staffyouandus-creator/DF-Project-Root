# R15 — Inventario delle persistenze e dei writer

## Conteggio dell'archivio ROOT
| Elemento | Quantità |
|---|---:|
| Voci ZIP complessive | 6.691 |
| File | 6.536 |
| PHP | 478 |
| JavaScript | 36 |
| CSS | 35 |
| SQL | 8 |
| File sotto `app/cache/` | 3.616 |
| File sotto `app/modules/search-engine/cache/` | 1.423 |
| File sotto `app/modules/search-engine/runtime/` | 8 |
| Totale aree cache/runtime | 5.047 |

I 5.047 file non sono tutti dati da conservare: comprendono cache effimere, lock vuoti, marker, retry, gate, token e diagnostica.

### Composizione
- `app/cache/`: 922 JSON, 913 lock, 904 gate, 876 retry, 1 file senza estensione.
- `app/modules/search-engine/cache/`: 1.423 file, prevalentemente lock per le cache provider. Sono presenti 4 file token Creators con access token OAuth.
- `app/modules/search-engine/runtime/`: 8 file fra stato, limiti, diagnostica e lock; comprende budget Creators, browse nodes, tassi FX e rate limit endpoint.

## Persistenze e writer individuati
| Dominio | Implementazione attuale | Destinazione da progettare |
|---|---|---|
| Snapshot homepage/categorie/collezioni | `PortalSnapshotStorage`, `PortalDatabaseCacheRepository` | Repository SQL già parzialmente presente; formalizzare schema e completare cutover |
| Stati commerciali retry/gate/recovery/rotation | `PortalOperationalStateMigration`, `PortalRuntimeState`, `PortalStructuredState`, `PortalStateMutation` | SQL con CAS/versioning e lock coerenti |
| Lock mercato | `PortalMarketLockGuard` + lock file | Coordinamento DB solo dopo inventario di tutti i writer |
| Writer barrier | `PortalWriterBarrier` su filesystem | Meccanismo SQL cooperativo da progettare e provare |
| Budget API Creators | `ApiBudget` su JSON + flock | Tabelle/operazioni atomiche per giornata, mercato, gruppo e contatori |
| Rate limit Search/Compare | `RequestRateLimiter` su file | Bucket SQL con scadenza e aggiornamenti atomici |
| Circuit breaker | `CircuitBreaker` su file | Stato SQL con TTL/cooldown |
| Cache API | `FileCache` e cache provider | Cache SQL/FS selezionata per dimensione, TTL e frequenza |
| Browse nodes | `BrowseNodeRegistry` | Repository SQL versionato |
| Capability marketplace | `MarketplaceCapabilityRegistry` | Stato SQL con audit |
| Tassi FX | `EcbFxRateService` | Cache SQL con timestamp e provenienza |
| Stato comparatore pubblico | `PublicComparatorSources` | Rate/state SQL; log con retention |
| Override editoriali | `EditorialOverrides` | Repository SQL con revisioni e audit |
| Pubblicazioni editoriali | `EditorialPublications` | Repository SQL con workflow e audit |
| Diagnostica runtime | `PortalRuntimeDiagnostics`, `Diagnostics` | Log strutturati con retention; mai segreti o PII non necessari |
| Configurazioni operative | `AdminOperationalConfig` e file locali | SQL per campi non segreti; segreti esclusi |
| Auth/MFA/Admin | `df_users*`, `df_members`, `df_users_audit_log` | Mantenere schema e sicurezza; migrazioni solo additive e testate |
| Newsletter | `df_newsletter_subscribers`, `df_newsletter_audit` | Mantenere dati e audit; DDL completo da recuperare/verificare |

## Configurazioni di persistenza rilevate
Nel file privato `portal-offers.local.php` dell'archivio:
- `snapshot_storage = mirror`;
- `operational_state_storage = mirror`;
- `market_lock_mode = guard`.

Il file centrale `portal.php` ha `snapshot_storage = file` come default. La configurazione locale prevale. I file locali non vanno caricati nel repository.

## Schema SQL
Il codice contiene controlli strutturali per:
- `df_cache_snapshots`: `cache_key`, `kind`, `market`, `fetched_at`, `expires_at`, `payload`, `payload_sha256`, InnoDB e indice expiry;
- `df_cache_operational_state`: `state_key`, `kind`, `payload`, `payload_sha256`, `file_mtime`, `copied_at`, InnoDB e PK.

Nel pacchetto non sono presenti i DDL canonici di queste due tabelle: i file PHP le verificano ma non le creano.

Il DDL `install-admin.sql` crea tabelle auth e `df_members`; `install-newsletter-audit.sql` crea `df_newsletter_audit`. Il DDL di `df_newsletter_subscribers` non è presente nell'archivio. Non dedurre o ricreare lo schema newsletter senza inventario del database esistente.

## Rischi e dipendenze
- `PortalWriterBarrier` copre solo i writer che vi aderiscono esplicitamente; non prova l'esclusione di cron o processi esterni.
- I lock advisory MySQL sono legati alla connessione; non sono equivalenti ai lock InnoDB transazionali né ai lock-file.
- I writer Search/Compare e i file runtime non risultano tutti migrati nel repository operativo esistente.
- Non eliminare file lock o cache sulla base del solo numero di copie SQL.
- La migrazione dei contatori budget deve preservare atomicità e fairness.
- La migrazione dei rate limit deve mantenere bucket per client e scadenza, con limiti di cardinalità e privacy.
