# R15 — Confini di sicurezza e contenuti esclusi

## Regola
Il repository privato contiene sorgenti, asset pubblici, contratti e migrazioni. Non contiene configurazioni compilate, segreti, token, dati di produzione o stato runtime.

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
