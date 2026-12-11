# v3.4.6 — Compatibilità Altervista e preparazione integrazione (parziale)

Baseline v3.4.5 ricostruita dalla ROOT v3.4.0 e dalle cinque patch successive, archivi integri. Questa release rettifica i requisiti della v3.4.5 in base all'ambiente dichiarato dall'utente: Altervista Hosting con File Manager, Apache/CGI-FastCGI, PHP 8.0.30 64 bit, 512 MB RAM, Imagick disponibile. PHP 8.0 è fuori supporto upstream. Eventuali backport dell'hosting non garantiscono copertura completa; prima di attivare l'amministrazione verificare la politica di patch e i rischi. PHP 8.4 rimane un obiettivo futuro, non un requisito di installazione.

## Interventi

- `admin.php` minimo e target 8.0.30; Composer `require.php` >=8.0.30 e `config.platform.php` 8.0.30, con `platform-check: true`. Le estensioni richieste coincidono con il preflight. Il resolver emula PHP 8.0.30; NON è un test reale su tale versione.
- Tabler 1.7.5 e delight-im/auth 9.0.0 restano candidati, non inclusi. PHP-Auth dichiara PHP >=5.6, OpenSSL e dipendenze transitive; verificarle col resolver, audit e lockfile. Tabler distribuisce asset compilati.
- `prepare_dependencies.py`: costruzione locale in directory temporanea, controlli Composer/npm, lockfile, manifest SHA-256 e archivio di revisione non distribuibile. Nessun download lato hosting. I pacchetti integrali vengono raccolti solo per revisione, non per pubblicazione.
- `tests/altervista_probe.php`: verifica passiva opzionale e temporanea per staging, senza query DB, lettura di segreti o phpinfo. Bloccato di default, accesso solo HTTPS e POST con token casuale e scadenza. Non espone percorsi o credenziali. Il file sotto tests/ resta vietato via HTTP.
- Nessuna modifica ad autenticazione, rotte pubbliche, immagini, dati operativi o database. /admin/ resta 503. Non esistono login, MFA o RBAC operativo. Nessun file eliminato/spostato.

## Preparazione dei pacchetti (workstation, NON Altervista)

Su Linux/WSL con Python 3.9+, PHP e tutte le estensioni richieste, Composer 2 e npm installati, accesso internet e copia locale dei sorgenti:

```
python3 app/modules/admin/build/prepare_dependencies.py /percorso/DF-admin-dependencies-review.zip
```

Se si usa Windows senza WSL, si possono eseguire manualmente i comandi nella cartella `app/modules/admin/build` su una copia locale privata:

```
composer update --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts
composer audit --locked --no-dev
composer check-platform-reqs --no-dev
npm install --ignore-scripts --no-audit
npm audit --omit=dev
```

Se i lockfile esistono, usare `composer install` e `npm ci` invece di update/install iniziale. Non usare `--ignore-platform-reqs`. Non ignorare errori di audit. Conservare entrambi i lockfile. L'archivio di revisione (o, per la procedura manuale, i lockfile e le cartelle vendor e node_modules/@tabler/core con licenze) va restituito per verifica e integrazione; non caricarlo sul sito. Lo script è stato verificato sintatticamente e nella gestione di prerequisiti mancanti, non è stato eseguito con successo end-to-end: DNS non disponibile e Composer assente. Non contiene un lockfile simulato.

## Verifica temporanea su staging senza CLI (opzionale)

Se è già disponibile un elenco delle estensioni PHP nel pannello Altervista, preferire quello. Altrimenti usare il probe solo su staging riservato. Su Windows PowerShell generare un token casuale e il relativo hash:

```
$b = New-Object byte[] 32
$rng = [Security.Cryptography.RandomNumberGenerator]::Create()
$rng.GetBytes($b)
$rng.Dispose()
$token = -join ($b | ForEach-Object { $_.ToString('x2') })
$sha = [Security.Cryptography.SHA256]::Create()
$hash = -join ($sha.ComputeHash([Text.Encoding]::ASCII.GetBytes($token)) | ForEach-Object { $_.ToString('x2') })
$sha.Dispose()
$expires = [DateTime]::UtcNow.AddMinutes(15).ToString('yyyy-MM-ddTHH:mm:ssZ')
$hash; $expires
```

In una copia del file `tests/altervista_probe.php` inserire solo hash e scadenza nelle due costanti vuote. Copiare temporaneamente il file nella root dello staging (non in produzione), con nome univoco, e richiamarlo **dalla stessa sessione PowerShell**:

```
Invoke-RestMethod -Method Post -Uri 'https://INDIRIZZO-STAGING/NOME-PROBE.php' -Body @{token=$token} | ConvertTo-Json -Depth 5
```

Sostituire l'URL con quello reale. Non inviare token/hash a terzi. Non aggiungere token in query string, non disabilitare i controlli HTTPS. Se il server non segnala HTTPS tramite `$_SERVER['HTTPS']`, il probe resta chiuso: usare la diagnostica del provider, non aggirare il controllo con header proxy non verificati. Rimuovere subito il file temporaneo anche se la chiamata fallisce. Il token è riutilizzabile solo fino alla scadenza (non è monouso). Restituire solo il JSON delle capacità. Nessuna connessione al DB o prova di sessione reale viene effettuata.

## Collaudo e installazione

Applicare la patch solo a v3.4.5, preferibilmente staging, dopo backup. Nessun file da eliminare, nessuna configurazione privata da sovrascrivere. L'endpoint /admin/ deve rimanere 503. Non installare dipendenze o attivare il pannello direttamente in produzione. Nessun intervento online effettuato.

Il runtime locale è PHP 8.4.24, senza pdo_mysql, mbstring, dom. Test statici/CLI e HTTP locali non sostituiscono PHP 8.0.30 CGI-FastCGI, DB, TLS o browser su Altervista. Tabler/PHP-Auth, login, 2FA e sessioni non sono stati integrati né collaudati. Non avanzare alla fase Newsletter Manager prima di completare l'integrazione di sicurezza.

Riferimenti: https://getcomposer.org/doc/06-config.md#platform ; https://getcomposer.org/doc/03-cli.md#check-platform-reqs ; https://packagist.org/packages/delight-im/auth ; https://github.com/tabler/tabler/releases .
