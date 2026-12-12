# DealFinder — classificazione delle autorità di persistenza

**Produzione confermata:** v3.7.12.  
**Candidata analizzata:** v3.7.13, non installata.  
**Fonte:** inventario statico della ROOT esatta nel run 49009224818, checkpoint R17 R11, ADR R17.4 e codice degli adapter SQL.

## 1. Come leggere l'inventario statico

L'inventario ha analizzato 387 sorgenti PHP first-party della ROOT candidata e rilevato 75 file con indicatori di scrittura: 129 righe con mutazioni file, 55 aperture file, 83 indicatori di lock, 122 transazioni SQL e 141 mutazioni SQL.

Questi numeri **non equivalgono a 75 archivi file-based attivi**. La scansione è volutamente statica e segnala anche:
- implementazioni legacy mantenute per compatibilità;
- fallback file che non devono essere selezionati quando il marker MySQL è attivo;
- repliche di recupero generate dopo la scrittura SQL;
- lock fisici e marker di manutenzione;
- file temporanei di import/export;
- asset binari e media.

Il report non certifica da solo il ramo eseguito in produzione, la copertura di tutti i writer o l'autorità live. Non ha letto configurazioni private, token, cache, lock o payload runtime.

## 2. Domini MySQL già attivi: non ripetere migrazioni

| Dominio | Stato corrente | Conseguenza |
|---|---|---|
| Configurazioni tecniche Offers/Provider/Forward | R6, MySQL autorevole | Riutilizzare SettingsRuntime/SettingsRepository; il commit legacy su file è bloccato quando il dominio SQL è attivo. |
| Partner Tag e personalizzazioni portale | R7, CMS MySQL attivo | Non ricreare tabelle o reimportare il dominio. |
| SEO | R8, repository MySQL attivo | Preservare metadata e autorità esistente. |
| Blog (bozze, revisioni, pubblicazioni e traduzioni) | R10, MySQL attivo secondo checkpoint R17 R11 | BlogArchiveRuntime/Repository selezionano SQL; i file editoriali sono percorso legacy/rollback, non motivo per ripetere il cutover. |
| Campagne HERO | R11, MySQL autorevole | Catalogo e configurazioni in SQL; file media binari restano sul filesystem. |
| Snapshot commerciali e stato runtime R16 | MySQL autorevole, confermato dall'utente | Preservare la tabella e il ledger esistenti; le copie file sono proiezioni/recupero, non una seconda autorità. |
| Token OAuth Creators | Autorità SQL attiva, confermata dall'utente | Distinguere il token cache/authority dal vault dei client secret. Non migrare di nuovo i token. |
| Browse Nodes, Marketplace Capabilities e Public Comparator | Autorità Discovery SQL attiva, confermata dall'utente | Il marker privato `.df-discovery-sql` seleziona DF_DiscoveryPersistence/SqlDiscoveryRegistry/SqlPublicComparator; le scritture file restano nel ramo legacy. |
| Newsletter | Tabelle `df_newsletter_subscribers` e `df_newsletter_audit` già esistenti e usate dal runtime | Nessuna tabella da ricreare. La connessione Newsletter è separata dal factory Admin: verificare sameDatabase prima di manutenzioni incrociate. |
| Cache API, rate limit, circuit breaker, budget, FX e diagnostica runtime | Adapter SQL esistenti; autorità runtime MySQL già confermata | FileCache, RequestRateLimiter, CircuitBreaker, EcbFxRateService e ApiBudget conservano codice legacy, ma il runtime SQL usa i repository dedicati. Verificare sempre factory e marker, non dedurre l'autorità dai metodi file ancora presenti. |

Il documento R15 `R15-LIVE-SOURCE-TO-MYSQL-MAP.md` descrive la baseline storica v3.7.10.6 in modalità mirror/shadow. Per i domini poi promossi prevalgono i checkpoint R6/R7/R8/R10/R11/R16 e le conferme live dell'utente: non usare il documento R15 per riaprire cutover già conclusi.

## 3. Perché alcuni writer file devono rimanere nel codice

- **Fallback legacy:** BrowseNodeRegistry, MarketplaceCapabilityRegistry, PublicComparatorSources, FileCache, ApiBudget, CircuitBreaker, RequestRateLimiter, EcbFxRateService, PortalRuntimeState e PortalRuntimeDiagnostics mantengono percorsi file per compatibilità. Con l'autorità SQL selezionata, devono passare agli adapter MySQL o fallire chiusi; non devono fare fallback silenzioso dopo un errore SQL.
- **Replica/rollback:** PortalSnapshotStorage, PortalOperationalConfigShadow, BlogArchiveFiles e RuntimeRollbackPublisher possono conservare o ripubblicare copie file esplicitamente subordinate all'autorità SQL. Non eliminare queste copie senza inventario dei consumer, prova di recupero e approvazione.
- **Import/export temporaneo:** AdminNewsletterImport usa file temporanei per elaborare CSV; il dato finale e l'audit restano nelle tabelle Newsletter.
- **Media e asset:** immagini, font, video, upload e file statici di build sono binari e possono restare sul filesystem; metadati, proprietà, riferimenti e configurazioni restano in MySQL.
- **Lock e coordinamento fisico:** PortalWriterBarrier, lock atomici, marker di pausa/manutenzione e lock filesystem servono a coordinare processi PHP/Apache e non sono impostazioni applicative. Non convertirli in semplici righe DB né cancellarli manualmente. I lock logici possono usare MySQL GET_LOCK dove previsto.
- **Log tecnici:** mantenere retention e redazione; non confondere log append-only o lock di rotazione con configurazioni e registrazioni applicative.

## 4. Un dominio ancora distinto: Creators Credentials Vault

L'autorità SQL dei token OAuth non equivale alla persistenza sicura dei client secret e delle credenziali API. Il vault Creators è il prossimo dominio da chiudere:
- nessun client secret o refresh token in chiaro nel database;
- cifratura autenticata AES-256-GCM;
- chiave principale custodita fuori dal database e dal bundle;
- AAD vincolata almeno a profilo, campo e versione;
- revisioni CAS, autorizzazione Admin e MFA recente;
- audit senza valori, importazione esplicita, preflight e rollback controllato;
- nessuna attivazione live finché schema, chiave esterna dedicata (non TOTP), connessione e tutti i reader/writer non sono verificati. La candidata v3.7.13 separa il provider chiave e preserva il fallback legacy soltanto quando lo schema manca o l'autorità è file; con autorità mysql, chiave assente/errata significa fail-closed.

Il codice di laboratorio/repository già presente non dimostra che il vault sia attivo in produzione. Non confonderlo con `.df-creators-token-sql`.

## 5. Prossime verifiche e divieti

1. Completare l'audit della cronologia Git e valutare solo findings non spiegati da hash/manifest.
2. Verificare, tramite pannelli read-only e codice factory, che ogni dominio MySQL già attivo selezioni davvero il repository SQL e fallisca chiuso se indisponibile.
3. Ispezionare Creators Credentials Vault e i relativi contratti prima di proporre una patch cumulativa.
4. Per ogni residuo file, dimostrare se è fallback, replica, lock, temporaneo, media o dato applicativo ancora autorevole.
5. Nessun DDL, nuovo cutover, purge, cancellazione di cache/file, deploy o modifica live senza preflight separato e approvazione esplicita.

