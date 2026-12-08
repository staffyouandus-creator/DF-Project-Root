# DealFinder v3.7.10.6 — audit ROOT e fondazione R15

**Data:** 8 dicembre 2026  
**Sorgente originale:** `v3.7.10.6.zip`

## Integrità e inventario

- SHA-256 archivio originale: `88adb7298eaf67198ca37ef8418edfe015b2c9f6b723f402468013fdcaca5f69`
- ZIP: 6.691 voci, 6.536 file, 56.699.031 byte estratti; CRC OK.
- PHP: 478 file; JavaScript: 36; CSS: 35; SQL: 8.
- Cache/runtime: 5.047 file (3.616 `app/cache`, 1.423 search-engine/cache, 8 search-engine/runtime).

## Verifiche statiche

- PHP 8.4.24: 478/478 file PHP superano `php -l`.
- Node 22.16.0: 36/36 file JavaScript superano `node --check`.
- SchemaInspector: 5/5 test sintetici superati.
- GitHub Actions R15: superata sul commit `19eccef33bad328e64ef28fb42e82e84a2478b0c`.
- Nessuna verifica su MySQL reale: l'ambiente di audit non dispone dell'estensione `pdo_mysql` e non è stata aperta alcuna connessione al database.

## Hosting e compatibilità

- Il `.htaccess` principale specifica `AddHandler av-php84 .php`.
- Alcuni metadati legacy dichiarano PHP 8.0.30, ma il codice usa proprietà `readonly` (PHP 8.1+): metadati da riallineare al runtime PHP 8.4.
- MySQL/InnoDB resta il target dati; nessun DDL è stato eseguito.

## Sicurezza

L'archivio originale contiene ancora una password MySQL non vuota, una chiave privata di service account Google e quattro cache token OAuth Creators. I valori non sono riportati o copiati. Se attivi, ruotare/revocare i segreti presso i rispettivi provider.

## Pacchetto source-safe

- File sorgente inclusi: 1.471.
- File esclusi: 5.065 (cache/runtime, configurazioni locali, segreti, token, rollback, diagnostica e `.htpasswd`).
- CRC e manifest SHA-256 interni verificati.
- Scan di pattern per chiavi PEM, Google service account private key, AWS key e bearer token: nessun riscontro nel pacchetto safe.
- SHA-256: `493aa8231701dbb58bf4999989884a81f0fc013f394582705a7165efda0fd946`.
- Non è un installer e non va caricato direttamente su AlterVista.

## Frontend baseline

Manifest SHA-256 creato per 941 file di asset, template e renderer UI.
- SHA-256 manifest: `d1a855cc83123fd5f50c339fefb2f54fd3701ecb38c0e04145f91e7984ee29e8`.
- File consegnato separatamente: `DealFinder-v3.7.10.6-FRONTEND-BASELINE-SHA256.txt`.
- Il manifest è un riferimento di confronto; non sono state modificate le sorgenti originali.

## Modifiche remote

- Branch: `work/r15-application-engine-foundation`.
- PR #8: https://github.com/staffyouandus-creator/dealfinder-next/pull/8.
- Stato: aperta, draft, non unita.
- Nessun deploy AlterVista e nessuna modifica al database live.