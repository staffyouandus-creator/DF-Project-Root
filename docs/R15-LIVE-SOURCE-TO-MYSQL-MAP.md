# R15 — Mappa dei sorgenti PHP sulle 13 tabelle MySQL

**Baseline:** DealFinder v3.7.10.6  
**Database analizzato:** my_dealfinder, export SQL dell'8 dicembre 2026  
**Perimetro:** lettura statica dei sorgenti SOURCE-SAFE e del dump SQL. Nessuna connessione o scrittura sul database live.

## 1. Esito operativo

Le 13 tabelle non sono un database inutilizzato: 11 sono già collegate ai moduli amministrativi, di autenticazione e newsletter; 2 sono integrate nel sottosistema di cache commerciale.

| Gruppo | Tabelle | Stato |
|---|---:|---|
| Cache e persistenza operativa | 2 | Già integrate; ancora in modalità mirror/shadow |
| Autenticazione, MFA e audit | 8 | Utilizzate dal runtime Admin e da PHP-Auth |
| Membership e autorizzazioni | 1 | Utilizzata dal runtime Admin |
| Newsletter e audit | 2 | Utilizzate dal frontend e dall'Admin |
| **Totale** | **13** | **Nessuna tabella da ricreare** |

Il dump non contiene una tabella normalizzata per prodotti, offerte, storico prezzi o coupon. Questi domini non devono essere attribuiti artificialmente alle tabelle esistenti: saranno progettati dopo aver definito il modello dati reale delle risposte Creators API e dei contenuti DealFinder.

## 2. Mappa completa tabella → sorgenti → responsabilità

### Cache e stato commerciale

| Tabella | Sorgenti PHP principali | Letture e scritture | Autorità attuale |
|---|---|---|---|
| **df_cache_snapshots** | app/services/PortalSnapshotStorage.php; PortalSnapshotReader.php; PortalDatabaseCacheRepository.php; PortalCacheMigration.php; PortalCacheSchema.php; app/modules/admin/AdminApiCacheOperational.php | Lettura snapshot, upsert con protezione timestamp, verifica hash, purge TTL limitato, confronto file/SQL e import amministrativo | **Mirror**: il file resta fonte primaria nella modalità mirror. La modalità mysql è prevista dal codice, ma il passaggio esclusivo non è autorizzato |
| **df_cache_operational_state** | app/services/PortalRuntimeState.php; PortalOperationalStateMigration.php; PortalRuntimeDiagnostics.php; PortalSqlOperationalStateRepository.php; PortalSqlRuntimeStateAccess.php; PortalStructuredState.php; PortalStateMutation.php; app/modules/search-engine/services/ApiBudget.php; AdminApiCacheOperational.php | Copia shadow di retry, recovery, gate, rotazione, market stamp, contatori diagnostici e budget Creators; verifica hash e mtime, confronto e import a lotti; il repository SQL offre CAS e lock per le prove isolate | **File autorevole**: il runtime legge e decide ancora dal filesystem. R15.2 estende il mirror a portal-runtime-diagnostics.json e search:creators-budget.json; non attiva letture SQL decisionali |

Dettagli decisivi:

- PortalRuntimeState è dichiaratamente shadow-only: in modalità mirror scrive prima il file e poi ne verifica la copia SQL. R15.2 aggiunge un namespace Search separato per creators-budget.json e copia i contatori diagnostici dopo la sostituzione atomica del file.
- ApiBudget continua a leggere e decidere dal file; la copia SQL viene richiesta da writeToHandle() mentre il lock esclusivo del file è ancora detenuto. Un errore SQL non cambia il risultato della scrittura locale.
- Il CAS SQL può leggere i kind budget e diagnostics ma rifiuta le scritture su entrambi: restano record shadow-only.
- PortalSqlOperationalStateRepository non è istanziato da un factory di produzione. Le integrazioni SQL di PortalStructuredState, PortalStateMutation e PortalCommercialStateDispatch sono esposte tramite factory isolate per CLI/test.
- PortalOperationalStateMigration importa e confronta dati; non effettua il cutover dell'autorità. I nuovi kind riutilizzano la tabella e lo schema esistenti: nessun DDL è richiesto.
- PortalSnapshotStorage supporta file, mirror e mysql. PortalSnapshotReader usa il filesystem nelle modalità file/mirror e SQL nella modalità mysql.
- La configurazione privata esaminata nel precedente audit indicava mirror per snapshot e stati operativi e guard per il lock marketplace. I file privati sono esclusi dal pacchetto SOURCE-SAFE: i valori vanno riconfermati dal server prima di qualunque cutover.

### Identità, autenticazione, MFA e sicurezza

| Tabella | Sorgenti PHP principali | Responsabilità |
|---|---|---|
| **df_users** | app/modules/admin/AdminAuthGateway.php; AdminStore.php; AdminAccounts.php; AdminMfaStepUp.php; AdminMfaRecovery.php | Identità, email, password hash, stato account, verifica, resettable e force_logout. PHP-Auth riceve il prefisso df_ e gestisce il ciclo di autenticazione |
| **df_members** | AdminStore.php; AdminAccounts.php; AdminMfaStepUp.php; AdminMfaRecovery.php | Ruolo applicativo e stato active. Join con df_users per autorizzare l'accesso Admin. La FK collega user_id a df_users.id con ON DELETE CASCADE |
| **df_users_2fa** | AdminAuthGateway.php; AdminStore.php; AdminAccounts.php; AdminMfaStepUp.php; AdminMfaRecovery.php | Fattori MFA/TOTP, seed cifrato tramite AdminSeedCipher, stato di enrollment e verifica del fattore attivo |
| **df_users_otps** | AdminAuthGateway.php e PHP-Auth; AdminMfaStepUp.php; AdminMfaRecovery.php; AdminDatabaseMaintenance.php | OTP, codici di recupero, marker anti-replay e relativa scadenza. La manutenzione elimina solo record scaduti secondo la policy |
| **df_users_remembered** | PHP-Auth; AdminAccounts.php; AdminMfaRecovery.php | Token di sessioni ricordate. Il gateway disabilita remember-me; le procedure di revoca eliminano comunque i token preesistenti |
| **df_users_confirmations** | PHP-Auth; AdminAccounts.php | Token di conferma email. La modifica dell'email elimina le conferme pendenti |
| **df_users_resets** | PHP-Auth; AdminAccounts.php | Token di recupero password. La modifica dell'email elimina i reset pendenti |
| **df_users_throttling** | PHP-Auth tramite AdminAuthGateway.php; AdminDatabaseMaintenance.php | Bucket e stato di throttling/rate limit. La manutenzione elimina solo bucket scaduti |

Le tabelle standard PHP-Auth non devono essere rinominate, ricreate o reinterpretate: i formati di token, gli indici e i tipi sono parte del contratto della libreria.

### Audit e newsletter

| Tabella | Sorgenti PHP principali | Responsabilità |
|---|---|---|
| **df_users_audit_log** | AdminAccounts.php; AdminMfaStepUp.php; AdminMfaRecovery.php; AdminDatabaseMaintenance.php; AdminLogMaintenance.php; PortalCacheMigration.php; PortalOperationalStateMigration.php | Audit sicurezza e operazioni amministrative, MFA, revoche, manutenzione e importazioni cache. Le scritture critiche condividono transazioni con le relative mutazioni |
| **df_newsletter_subscribers** | app/services/Newsletter.php; AdminNewsletterOperational.php; AdminNewsletterImport.php; AdminCockpit.php | Iscrizione e disiscrizione dal frontend; elenco e filtri Admin; import CSV, export, unsubscribe e cancellazione amministrativa |
| **df_newsletter_audit** | AdminNewsletterOperational.php; AdminNewsletterImport.php; AdminCockpit.php; AdminLogMaintenance.php | Registro di import, export, unsubscribe, delete e relative operazioni di manutenzione |

La newsletter usa una connessione PDO propria tramite DF_Newsletter::connection(), configurata con newsletter-db.local.php o variabili d'ambiente. L'Admin usa invece DF_AdminStore::connect() e admin.local.php. Esiste una verifica sameDatabase() utilizzata nel percorso di pulizia log; non va dato per scontato che ogni connessione abbia lo stesso database senza verificarne l'identità. Nel nuovo engine dovrà esserci un provider di connessione coerente, senza esporre credenziali.

## 3. Connessioni e confini di sicurezza

| Connessione | Factory | Configurazione | Uso |
|---|---|---|---|
| Admin | DF_AdminStore::connect() | admin.local.php | Auth, MFA, membership, audit e funzioni Admin |
| Runtime commerciale | DF_PortalRuntimeConnection::open() | admin.local.php | Copia operativa SQL e lock guard |
| Snapshot | DF_PortalSnapshotStorage::instance() | admin.local.php | Repository snapshot SQL |
| Newsletter | DF_Newsletter::connection() | newsletter-db.local.php oppure environment | Iscrizioni, disiscrizioni e modulo newsletter |

Le credenziali restano nei file privati protetti. Nessun segreto, token, seed MFA, email o contenuto di righe applicative è stato copiato in questo documento o nel repository.

## 4. Cosa non dobbiamo fare

1. Non creare altre tabelle per utenti, MFA, newsletter o cache: esistono già.
2. Non importare install-admin.sql o install-newsletter-audit.sql su un database operativo.
3. Non spostare subito l'autorità dei due archivi cache in SQL.
4. Non eliminare file lock, retry, gate, recovery o cache sulla base della sola presenza di copie SQL.
5. Non collegare il frontend pubblico alle tabelle di autenticazione, MFA o audit.
6. Non usare dati di produzione o credenziali nel bundle Next.js.
7. Non creare un secondo backend che duplichi i servizi PHP già esistenti.

## 5. Decisione architetturale e prossimo incremento

La nuova architettura deve avere Next.js come framework centrale del frontend, React e TypeScript per componenti e contratti, API PHP same-origin per il backend e MySQL/InnoDB come persistenza autorevole progressiva. Next.js sarà compilato in static export e servito da AlterVista come file statici: non richiede un processo Node persistente sul server. La compatibilità effettiva va dimostrata con build e prove Apache.

Il frontend attuale v3.7.10.6 è la baseline visiva e funzionale vincolante. Il prototipo R14 con dati sintetici e design dimostrativo non è il riferimento grafico e non va portato in produzione.

**Primo vertical slice da realizzare:**
1. Endpoint PHP GET in sola lettura per le offerte homepage, che riutilizzi il validatore e il reader snapshot già esistenti.
2. L'endpoint deve leggere solo cache già disponibili, sia da file sia da SQL secondo la modalità configurata. Non deve chiamare Creators API, aggiornare budget, cambiare retry, scrivere file o modificare MySQL.
3. Collegare a tale endpoint una prima pagina Next.js ricostruita con markup, CSS, immagini, testi e comportamento della homepage attuale, senza redesign.
4. Eseguire build Next.js reale, test del contratto API, confronto visivo e SEO. Il sito pubblico PHP resta invariato finché il confronto non è superato e il rilascio non è autorizzato.

Dopo il primo vertical slice si estende il medesimo percorso a catalogo, categorie e collezioni. Search, Compare, Blog, Hub e Admin seguono come domini successivi, senza creare un backend parallelo.

## 6. Stato delle operazioni

- Nessuna query applicativa eseguita sul database live.
- Nessun DDL/DML, import, migrazione, purge o cutover.
- Nessun file del sito AlterVista modificato.
- Nessun frontend o Admin UI modificato.
- Questa mappa è documentazione di sviluppo; non autorizza il rilascio.
