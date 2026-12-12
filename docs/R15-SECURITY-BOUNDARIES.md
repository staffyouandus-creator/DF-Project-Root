# R15 — Confini di sicurezza e contenuti esclusi

## Regola
Il repository GitHub è **pubblico** dal 12 dicembre 2026, su esplicita richiesta del proprietario. Tutti i branch e la cronologia raggiungibile sono quindi leggibili e scaricabili. Il repository deve contenere esclusivamente sorgenti, asset pubblici, contratti e migrazioni; mai configurazioni private, segreti, token, dati di produzione o stato runtime.

## Esito sicurezza dell'archivio ricevuto
L'archivio originale contiene ancora:
1. Una password MySQL non vuota in `app/config/newsletter-db.local.php`.
2. Una chiave privata di service account Google in `app/config/seo-analytics-service-account.local.json`.
3. Quattro cache token OAuth Creators con campo `access_token`.
4. Configurazioni locali e backup amministrativi.

I valori non sono riportati, copiati o versionati. Se le credenziali sono reali/attive, l'utente deve revocarle o ruotarle presso i rispettivi provider. Il repository non deve essere usato per trasferire i segreti.

## Elementi da escludere sempre
- `app/config/*.local.php` e `app/config/*.local.json`;
- `app/config/*secrets*.php`;
- `app/config/.df-admin-rollback*`;
- `app/cache/`;
- `app/modules/search-engine/cache/`;
- `app/modules/search-engine/runtime/`;
- token `creators-token-*.json`;
- diagnostica e log runtime (`*.jsonl`);
- `admin/.htpasswd` e file di autenticazione server;
- `.env*`, chiavi private, certificati privati, dump e backup DB.

I file `*.example.php` possono essere inclusi solo dopo verifica che contengano esclusivamente valori vuoti o segnaposto.

## Connessione DB
La configurazione del database deve rimanere privata e locale al server. Il nuovo engine deve ricevere una connessione PDO da un adapter protetto, senza serializzare password o segreti nei log, nelle risposte API o nei bundle client.

## Logging
Non registrare access token, refresh token, client secret, password, chiavi private, indirizzi email in chiaro non necessari, payload di autenticazione o dati sensibili. Usare codici evento e identificativi tecnici minimizzati.

## Audit della cronologia pubblica

È stato aggiunto `.github/workflows/secret-history-audit.yml`, che esegue Gitleaks CLI open-source 8.30.1 con checkout a cronologia completa, tutti i ref, `--all --full-history`, scansione archivi annidati fino al livello configurato e redazione al 100%. Non usa l'azione commerciale Gitleaks né richiede una licenza esterna.

Il workflow non stampa né carica il report grezzo. L'artefatto contiene esclusivamente regola, percorso, commit, riga e fingerprint; il test del summarizer verifica che i campi Secret/Match/Line non possano fuoriuscire. Il primo run 49014221669 ha trovato 24 falsi positivi: hash SHA-256 del manifest `dependency-integrity.json`, 12 righe replicate tra archivio sorgente e copia estratta. Le 25 eccezioni sono state limitate ai fingerprint esatti e sono verificate da un test; il secondo run 49014936295 ha completato con successo e zero findings residui.

Un risultato senza findings significa soltanto che le regole Gitleaks abilitate non hanno individuato corrispondenze nei ref e nei contenuti raggiungibili esaminati; non dimostra l'assenza assoluta di segreti. Le credenziali trovate nell'archivio originale fornito dall'utente sono un tema separato: se ancora attive, devono essere ruotate presso i rispettivi provider. Nessuna revoca, riscrittura della cronologia pubblica o modifica live è automatica.
