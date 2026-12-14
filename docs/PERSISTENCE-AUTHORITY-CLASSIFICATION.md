# DealFinder — classificazione aggiornata delle autorità di persistenza

**Aggiornamento:** 14 dicembre 2026  
**Produzione confermata dall'utente:** v3.7.17  
**Candidata in QA:** v3.7.18 (solo UI Admin; non installata al momento di questo checkpoint).

> Questa versione sostituisce la fotografia storica v3.7.13. Per il dettaglio degli 84 sorgenti con indicatori statici e dei 14 indicatori non assegnati, usare anche `V3718-WRITER-COVERAGE-TRIAGE.md` e `V3718-PERSISTENCE-TRIAGE-CHECKPOINT.md`.

## 1. Come leggere l'inventario

L'ultima scansione statica della ROOT v3.7.18 ha esaminato 402 sorgenti PHP first-party e rilevato 84 sorgenti con almeno un indicatore lessicale di scrittura, apertura file, lock o transazione/mutazione SQL. Questi numeri non equivalgono a 84 writer business attivi.

L'inventario include lettori, log, lock fisici, marker, repliche di recovery, migrazioni, fallback legacy, stream temporanei e falsi positivi. La presenza di un adapter o di una tabella non prova che il runtime la selezioni come autorità. La prova richiede factory/call-site, selector live, schema, writer effettivi e comportamento fail-closed.

## 2. Domini MySQL già promossi: preservare, non re-migrare

I seguenti domini risultano già promossi nei checkpoint precedenti o sono dichiarati MySQL-autorevoli nell'Admin. Non ricreare tabelle, non ripetere import e non cambiare marker/chiavi per il solo fatto che le relative classi appaiono nell'inventario:

| Dominio | Stato di progetto | Regola |
|---|---|---|
| Configurazioni tecniche Offers/Provider/Forward e Load Balancer | MySQL autorevole; la schermata Configurazioni del 14/12 mostra 34 impostazioni scalari e Load Balancer tipizzato governati dal registro MySQL. | Riutilizzare SettingsRuntime/SettingsRepository. Non riattivare il percorso legacy su file. |
| CMS, Partner Tag e personalizzazioni | Promozione SQL documentata nei checkpoint R6/R7. | Non creare repository/tabelle parallele; verificare il selector live in sola lettura. |
| SEO | Repository SQL promosso nei checkpoint R8. | Preservare metadata, revisioni, audit e autorità esistente. |
| Blog | Repository SQL promosso nei checkpoint R10 per archivi, bozze, revisioni e pubblicazioni. | Il ramo file resta compatibilità/rollback; verificare il selector live. Il contatore locale delle quote Google/DeepL è un elemento distinto e resta aperto. |
| Campagne HERO | Repository SQL promosso nei checkpoint R11; i media binari restano file. | Non migrare di nuovo il catalogo. Non spostare i file media senza un progetto separato. |
| Snapshot commerciali e stato operativo commerciale R16 | Autorità SQL promossa e confermata nel progetto. | Preservare ledger, lock, tabelle e repliche. Il perimetro R16 non comprende automaticamente budget e diagnostica. |
| Token OAuth Creators | Autorità SQL distinta dal Vault, già promossa nei checkpoint precedenti. | Non reimportare token; non confondere token authority/cache con credenziali API/client secret. |
| Browse Nodes, Marketplace Capabilities e Public Comparator | Autorità Discovery SQL già dichiarata attiva nei checkpoint precedenti. | Preservare il marker/selector e i dati. Verificare lo stato live in sola lettura; non inferire l'autorità dalla sola presenza di SqlDiscoveryRegistry. |
| Newsletter | Tabelle SQL esistenti e usate dal runtime. | Non ricreare le tabelle; verificare connessione e sameDatabase prima di manutenzioni incrociate. |
| Creators Credentials Vault | Dominio già oggetto di cutover, chiave dedicata e prove di continuità nel progetto. | Non ripetere migrazione o rigenerare la chiave. Preservare chiave esterna, audit e ciphertext; ogni verifica live deve essere read-only. |

Le righe descrivono lo stato di progetto e le promozioni precedenti, non una nuova attestazione live eseguita in questo checkpoint. Prima di qualunque modifica futura si dovranno leggere selector e schema esistenti senza DDL.

## 3. Persistenze runtime ancora aperte — non dichiarare SQL-authoritative

Le implementazioni e i commenti sorgente mostrano che alcune classi SQL sono ancora candidate e non sono una prova di autorità attiva:

| Area | Evidenza sorgente | Stato corretto |
|---|---|---|
| Budget API / Search | `ApiBudget.php` aggiorna `creators-budget.json`; il repository operativo R16 rifiuta scritture SQL per kind `budget`; la copia in `df_cache_operational_state` è shadow. | Budget ancora file-authoritative. La schermata API & Cache del 14/12 lo etichetta come budget locale. |
| Diagnostica runtime | `PortalRuntimeDiagnostics.php` dichiara il file authoritative e SQL shadow. `SqlDiagnosticCounter.php` si definisce candidato di laboratorio senza runtime factory o cambio autorità. | File-authoritative; SQL candidate/shadow, non attivo. |
| Rate limit e circuit breaker | `RequestRateLimiter.php` e `CircuitBreaker.php` hanno writer file. `SqlRequestProtection.php` richiede scope SQL pre-provisionati/importati; DDL associato marcato `NOT-FOR-DEPLOY`. | Candidate SQL non promosso; mantenere i writer esistenti finché fence/import/runtime integration/QA non siano conclusi. |
| Cache API e FX | `FileCache.php` e `EcbFxRateService.php` usano cache file. `SqlApiCache.php` è esplicitamente candidato e richiede fence dei writer legacy e import di stored_at/expires_at. DDL associato marcato `NOT-FOR-DEPLOY`. | Non attivare SQL cache né eseguire DDL candidato; classificare namespace, TTL e dati prima della promozione. |
| Quote traduzione editoriale | `AdminEditorialTranslation.php` riserva quote Google/DeepL in ledger JSON locali con lock. | Ledger operativo persistente ancora locale; decidere esplicitamente se promuoverlo a SQL e preservare conteggi/concorrenza. |
| Public price fallback / backoff comparatori | Cache e stato di retry/backoff locali in `PublicPagePriceFallback.php` e `PublicComparatorSources.php`. | Distinguere cache derivata, telemetria e stato di controllo dalla cache commerciale SQL. Non assumere che tutto sia già SQL. |
| Stati operativi non R16 | `PortalRuntimeState.php` è shadow-only per le chiavi non incluse nel perimetro R16; budget e diagnostica sono esplicitamente fuori dal sottoinsieme SQL-authoritative R16. | Conservare i file finché ogni chiave non abbia un proprio selector, import e cutover verificato. |

Le migrazioni `api-cache-candidate-NOT-FOR-DEPLOY.sql`, `runtime-authority-candidate-NOT-FOR-DEPLOY.sql` e `runtime-protection-candidate-NOT-FOR-DEPLOY.sql` sono materiale di laboratorio. Non eseguirle in produzione e non usarle per creare tabelle mancanti senza inventario, backup verificato, preflight, approvazione e QA dedicata.

## 4. File che hanno un ruolo legittimo

Non tutto ciò che scrive sul filesystem è una persistenza business da spostare in SQL:

- Lock fisici, lock inode, marker/sentinel di autorità e writer barrier: coordinano processi PHP/Apache e devono mantenere le semantiche di lock già verificate.
- Sessioni PHP: stato effimero di autenticazione, con retention e protezioni proprie.
- `php://temp`: stream temporanei per parsing e generazione CSV Newsletter.
- Media e asset binari: file immutabili; metadati e configurazioni restano nei repository SQL.
- Log tecnici e diagnostici bounded: retention/redazione esplicite; non sono automaticamente configurazioni o registrazioni business.
- Repliche di recovery: copie subordinate pubblicate solo dopo commit SQL confermato; non sono seconde autorità e non vanno cancellate come cache.
- Lettori legacy, preflight e piani di migrazione: mantenere finché esistono consumer di rollback/recovery.

## 5. Prossimi gate del punto 2

1. Eseguire verifiche live read-only di selector e schema per Blog, Newsletter, CMS, SEO, Discovery/Comparator, R16 commerciale, token/Vault e runtime cache/protection. Non leggere payload, segreti o token; non ricreare tabelle.
2. Per ogni residuo distinguere dato applicativo persistente, cache derivata, quota/contatore, log, sessione, media, lock o marker.
3. Per le aree da promuovere a SQL, inventariare ogni writer e reader/call-site; preservare conteggi, timestamp, TTL e semantica; predisporre import, fence, fail-closed, concorrenza, restart, rollback e recovery in MySQL usa-e-getta.
4. Tenere disabilitato il public-page fallback opzionale finché non abbia preflight, readiness e approvazione separati.
5. Chiudere il punto 2 solo dopo selector live, schema, copertura writer e QA completa. Non iniziare il replatform Next.js prima della chiusura sequenziale dei punti concordati.

## 6. Divieti permanenti

- Nessun DDL candidato in produzione.
- Nessun reset/reimport di domini già promossi.
- Nessuna cancellazione manuale di lock, marker, sessioni o repliche di recovery.
- Nessun fallback silenzioso a file dopo errore SQL quando MySQL è l'autorità.
- Nessun cutover, purge o cambio di autorità senza preflight separato, backup verificato e approvazione esplicita.
