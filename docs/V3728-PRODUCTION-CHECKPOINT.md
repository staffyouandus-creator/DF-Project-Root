# DealFinder — checkpoint produzione v3.7.28 e prossimo gate persistenze

Data: 15 dicembre 2026  
Branch di lavoro: `work/v3.7.29-authority-receipts`  
Branch base: `work/v3.7.18` @ `cdd0edebc81e582adafbdea72af6b3404c891f34`

## Stato produzione confermato

L'operatore ha installato e verificato in produzione la v3.7.28. Gli screenshot Admin del 15/12/2026, ore 12:56–12:58 locali, mostrano:
- footer e sidebar con versione `v3.7.28`;
- date e orari europei e fuso `Europe/Rome`;
- Dashboard, API & Cache e Configurazioni renderizzati correttamente;
- dashboard: 25/26 snapshot commerciali freschi, 50 pubblicazioni Blog, Newsletter 1 attivo;
- API & Cache: lettura locale, nessuna chiamata Amazon nella schermata di controllo.

La v3.7.28 è quindi la baseline di produzione dichiarata dall'operatore. Gli screenshot verificano versione e rendering, non costituiscono da soli un audit completo del database.

## Provenienza della ROOT v3.7.28

La ROOT locale è stata ricostruita in modo deterministico:
1. archivio `dealfinder_v3.7.21.zip`;
2. patch cumulative v3.7.22, v3.7.23, v3.7.24, v3.7.25, v3.7.26, v3.7.27 e v3.7.28.

Tutti i before/after SHA-256 dichiarati nei manifest delle patch 3.7.22–3.7.28 sono stati verificati contro i file effettivi della catena; nessuna discrepanza. Nota di provenienza: l'archivio chiamato v3.7.21 contiene un manifest interno che dichiara 3.7.19; non correggere né ignorare questa anomalia nei futuri audit. Il pacchetto v3.7.28 installato è stato confermato dall'operatore tramite il footer Admin.

Verifiche locali sulla ROOT ricostruita:
- 8.050 file totali, 538 file PHP;
- PHP 8.4.24 CLI lint: 538/538;
- test Runtime: 13/13;
- test Token/Discovery: 26/26;
- test retention ricevute: 14/14;
- fixture SQL retention: 3/3;
- inventario statico: 403 sorgenti PHP first-party ammissibili, 84 file con indicatori di scrittura, 14 file writer senza dominio classificato dal pattern. Nessuna sorgente ammissibile è stata saltata per dimensione.

I test sono offline/simulati: non sostituiscono il collaudo MySQL 8.0.45 live né provano ogni writer dinamico.

## Evidenze MySQL live disponibili

PDF phpMyAdmin del 15/12/2026, 08:55 UTC:
- MySQL 8.0.45;
- `df_runtime_authority`: MySQL, revisione 2;
- `df_settings_schema_version`: `r17-r8-seo-v5`, schema 5;
- Creators Vault: MySQL, revisione 1;
- Blog: MySQL, generazione 4;
- HERO: MySQL, generazione 2;
- Discovery: ledger authority presente, hash valido;
- snapshot commerciali: 9 totali, 9 freschi;
- `creators-search`: 22 cache record, 22 freschi;
- tutte le otto ricevute storiche in `df_users_audit_log` risultavano già assenti (0 righe ciascuna).

L'assenza delle otto ricevute non prova una perdita delle autorità correnti: i ledger risultavano ancora presenti. Tuttavia, se in futuro scomparisse anche un ledger, alcuni selector Blog/HERO/runtime/token/Discovery potrebbero perdere il backstop storico. La v3.7.27 protegge quelle otto tipologie dalle future pulizie ordinarie, ma non ricrea gli eventi già assenti.

## Audit statico delle autorità

Sorgenti verificati sulla ROOT v3.7.28:
- Runtime: guard file + ledger SQL; il registro audit è backstop per il caso di perdita congiunta di guard e ledger.
- Token: guard + schema + verifier HMAC; audit storico backstop legacy.
- Discovery: guard + schema + ledger; audit storico backstop legacy.
- Blog e HERO: ledger SQL con digest; in caso di schema mancante il codice consulta gli eventi di attivazione/disattivazione nel registro audit.
- Creators Vault: la v3.7.28 impedisce il fallback se lo schema è assente ma la chiave dedicata risulta configurata. Resta opportuno coprire la perdita congiunta di chiave e schema con una prova durevole indipendente.
- Settings/CMS/SEO: ledger di versione; ledger mancante o non valido blocca senza fallback implicito.
- Newsletter: l'applicazione usa una connessione privata separata (`DF_Newsletter::connection()`). La dashboard legge tale connessione; il controllo same-database è presente nel percorso di purge, ma non è ancora esposto come diagnostica read-only. La schermata con 1 iscritto non certifica da sola che la connessione Newsletter punti allo stesso database Admin.

## Prossimo obiettivo — non aprire ancora il replatform

La roadmap resta sequenziale: completare i gate di persistenza/autorità prima di riprendere Next.js.

Prossimo lavoro:
1. completare il preflight live read-only di token, Newsletter, tabelle, motori e trigger;
2. progettare un registro durevole delle ricevute separato da `df_users_audit_log`;
3. creare checkpoint nuovi soltanto a partire dai ledger attualmente verificati, con etichetta esplicita di riconciliazione: non ricostruire né simulare eventi storici mancanti;
4. integrare in transazione le future transizioni runtime, token, Discovery, Blog, HERO e Vault;
5. proteggere il registro con controllo integrità, fail-closed e backup/rollback verificati;
6. solo dopo i collaudi, preparare una patch cumulativa e la relativa migrazione SQL.

Nessun DDL, DML, reset, purge, cambio autorità o intervento sul database live è stato eseguito in questo checkpoint.

## GitHub e provenienza

Il branch GitHub precedente `work/v3.7.18` è fermo al commit `cdd0edebc81e582adafbdea72af6b3404c891f34` e la documentazione di quel branch descrive ancora la produzione v3.7.17. Il presente branch aggiorna la continuità documentale, ma non pretende che il branch precedente contenga byte per byte la ROOT di produzione v3.7.28. Non creare patch di produzione a partire da sorgenti GitHub non riconciliati con la ROOT ricostruita.

## Artefatto read-only

`ops/sql/DealFinder-v3.7.29-PRECHECK-SOLA-LETTURA.sql` contiene esclusivamente SELECT per verificare lo stato live senza esporre email, token, chiavi, verifier o payload. La query SQL non può confrontare da sola la connessione privata Newsletter con quella Admin; questa verifica dovrà essere resa disponibile nel preflight Admin.
