# DealFinder v3.7.29 — risultati preflight live e audit sorgenti

Data controllo: 15/12/2026, 13:18:40 Europe/Rome (12:18:40 UTC).  
Database: `my_dealfinder`; MySQL 8.0.45.  
Produzione dichiarata: v3.7.28 (confermata dal proprietario tramite screenshot Admin).

## 1. Preflight SQL live

Il PDF phpMyAdmin caricato il 15/12/2026 documenta l'esecuzione riuscita di tutte le query read-only.

- Identità database: `my_dealfinder`, MySQL 8.0.45.
- Tabelle: 23 delle 24 voci attese presenti come BASE TABLE InnoDB. L'unica assente è `df_authority_receipts`, che non è ancora stata creata ed è il nuovo componente pianificato.
- Runtime: autorità MySQL, revisione 2.
- Settings: `r17-r8-seo-v5`, schema 5.
- Creators Token: riga di autorità presente, schema 1, verifier lungo 32 byte.
- Discovery: tre domini (`authority`, `browse_nodes`, `marketplace_capabilities)); tutti gli hash payload verificati; il marker authority coincide con il valore atteso.
- Blog: autorità MySQL, generazione 4, digest non NULL.
- HERO: autorità MySQL, generazione 2, digest non NULL.
- Creators Vault: autorità MySQL, revisione 1; 9 profili e 7 associazioni marketplace.
- Newsletter: 1 iscritto attivo; 5 eventi audit; ultimo evento 09/12/2026 12:58:20.
- Snapshot commerciali: 38 totali, 35 freschi.
- Cache API: creators-items 4/4 freschi; creators-search 41/42 freschi; ECB EUR 1/1 fresco.
- Trigger sulle 11 tabelle selezionate: zero righe.

Le otto ricevute storiche protette dalla v3.7.27 risultano tutte assenti in `df_users_audit_log`: 0/8. Non ricostruire né retrodatare questi eventi.

## 2. Limiti della prova SQL

Il preflight è stato volutamente progettato per non esporre segreti. Non dimostra da solo:
- che i guard file Runtime, Token e Discovery siano presenti, validi e coerenti con il filesystem;
- che il verifier Token corrisponda crittograficamente alla chiave privata (ha verificato soltanto riga, schema e lunghezza);
- il ricalcolo applicativo completo dei digest Blog e HERO (la query ha verificato che il digest è presente, non la sua corrispondenza ai record);
- che la connessione privata `DF_Newsletter::connection()` punti allo stesso database della connessione Admin.

Questi controlli richiedono un preflight applicativo read-only, eseguito sotto le autorizzazioni e le barriere già esistenti. Non dichiarare queste verifiche superate sulla sola base del PDF.

## 3. Ricostruzione verificata della ROOT v3.7.28

La ROOT è stata ricostruita localmente dall'archivio fornito `dealfinder_v3.7.21.zip`, applicando in sequenza le patch cumulative v3.7.22–v3.7.28.

- Ogni SHA-256 BEFORE/AFTER dichiarato nei manifest delle patch 3.7.22–3.7.28 è stato verificato durante l'applicazione.
- Tutti i 13 file coperti dal manifest finale v3.7.28 coincidono con gli hash AFTER dichiarati.
- Inventario risultante: 8.050 file, 538 file PHP.
- PHP 8.4.24 lint: 538/538 senza errori.

Anomalia di provenienza da mantenere esplicita: il nome `dealfinder_v3.7.21.zip` e la patch v3.7.22 fanno riferimento a v3.7.21, ma il manifest interno della ROOT dichiara v3.7.19. La catena di patch è stata verificata sui byte effettivi; non riscrivere retroattivamente tale manifest.

## 4. Audit sorgenti v3.7.28: eventi che hanno un uso decisionale

La ricerca completa dei selettori e dei lettori di `event_type` individua otto eventi che fungono da prova di autorità o recovery:

| Dominio | Eventi letti |
|---|---|
| Runtime | `runtime.authority.activate`, `runtime.authority.rollback` |
| Token | `runtime.token.authority.activate` |
| Discovery | `runtime.discovery.authority.activate` |
| Blog | `blog.authority.activate`, `blog.authority.deactivate` |
| HERO | `hero_campaign.authority.activate`, `hero_campaign.authority.deactivate` |

Dettagli decisionali:
- Runtime usa l'ultima ricevuta di rollback e il campo `runtime_rollback_digest` per autorizzare la riconciliazione dopo rollback. La ricevuta deve mantenere integralmente i dettagli necessari.
- Token e Discovery verificano principalmente guard, schema e ledger; l'audit storico impedisce il fallback a legacy quando provisioning parziale o perdita sono rilevati. Il codice attuale contiene commenti che qualificano l'audit come prova storica.
- Blog e HERO, quando lo schema manca, consultano l'ultimo evento activate/deactivate: l'attivazione MySQL precedente blocca il fallback a file, mentre una disattivazione esplicita consente il ritorno ai file.
- Creators Vault dispone già di `df_creators_vault_audit` e di una propria autorità/guardia. Non aggiungere automaticamente i suoi eventi al nuovo registro senza un requisito distinto.
- Gli altri eventi del log Admin non risultano selector di queste cinque autorità e non vanno copiati indiscriminatamente nel registro durevole.

## 5. Progetto per il registro durevole

Il prossimo intervento è un registro separato da `df_users_audit_log`, limitato ai cinque domini Runtime, Token, Discovery, Blog e HERO.

Requisiti:
1. Tabelle InnoDB dedicate per ricevute e testa della catena; schema verificato in modo esatto, nessun trigger.
2. Ricevute append-only a livello applicativo, sequenza monotona e hash chain verificabile.
3. Le transizioni devono scrivere la ricevuta nella stessa transazione InnoDB del cambio di autorità e del log storico.
4. Le otto tipologie storiche restano protette nel log ordinario come ridondanza, ma il registro nuovo diventa la prova durevole.
5. Il primo popolamento è una riconciliazione dello stato attuale, con timestamp reale e marcatura esplicita `reconciliation`; non rappresenta né ricostruisce le transizioni passate.
6. Il record Runtime rollback conserva i dettagli e il digest richiesti dalla funzione di riconciliazione.
7. Se il nuovo guard file è presente ma il registro è mancante, parziale, non inizializzato o con catena non valida, il comportamento è fail-closed.
8. Il preflight di inizializzazione deve verificare con il codice applicativo tutti i cinque domini, compresi guard file e verifier, e deve operare con AdminStore lock, MFA/password, CSRF e barriera esclusiva writer.
9. DDL manuale separato e backup verificato; nessun DDL automatico nel codice applicativo.

## 6. Stato operativo

Nessun DDL, DML, trigger, modifica al database live o installazione v3.7.29 è stata eseguita.

Il branch `work/v3.7.29-authority-receipts` è attualmente un branch di continuità documentale derivato dal precedente branch Admin v3.7.18; non è ancora una base sorgente byte-identica alla ROOT v3.7.28. Non sviluppare né confezionare patch installabili su questo branch finché la base sorgente non viene riconciliata con la ROOT ricostruita. La produzione resta v3.7.28.
