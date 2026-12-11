> **Documento storico:** dalla v3.7.5 non usare questo procedimento né lo schema di test su database operativi.

# DealFinder v3.4.9 — Altervista Security & Protected Administration

## Stato e perimetro

Baseline 3.4.8; PHP 8.0.30, MySQL 8.0.45, PDO MySQL, mbstring, DOM, OpenSSL e sessioni sono stati rilevati dall'utente su Altervista. Sodium non disponibile. L'utente ha verificato pubblicamente HTTP HEAD 301 verso HTTPS, HTTPS HEAD 401 Basic e HTTP HEAD con X-Forwarded-Proto: https ancora 301. PHP vede X-Forwarded-Proto: https e porta interna 80, non HTTPS direttamente. Queste prove non dimostrano che ogni richiesta all'origin sia protetta o che l'origin non sia raggiungibile direttamente. Nessuna attivazione automatica, nessun dato newsletter. PHP 8.0 non è più supportato upstream; audit dipendenze, garanzie provider sull'origin e test end-to-end sono ancora aperti.

La candidata consente il collaudo temporaneo solo sul percorso `/df-admin-test/`, protetto nativamente da Altervista. `/admin/` rimane chiuso (503), gli asset Tabler non sensibili rimangono sotto `/admin/assets/tabler/`. La precedente modalità staging su host separato è sostituita in questa candidata dal profilo specifico per l'hosting dell'utente. Non trattare questo come staging fisicamente isolato: filesystem, database e privilegi SQL sono condivisi con la produzione.

## 1 — Installazione senza attivazione

1. Backup dei file del portale, inclusa la `.htaccess` della ROOT e della cartella protetta, e backup SQL di `my_dealfinder`. Conservare localmente, non in cartelle web, non allegare backup con dati personali. Conservare anche configurazioni private, cache, contatori API.
2. Applicare solo la PATCH DA v3.4.8 alla ROOT, non creare una cartella con il nome dello ZIP. Se si usa la ROOT COMPLETA, sovrascrivere i file, non cancellare la directory corrente. Se `.htaccess` della ROOT è stata personalizzata, confrontare e preservare le regole operative del server/HTTPS, non sovrascriverle alla cieca. Non toccare **la `.htaccess` o i file di autenticazione creati da Altervista in `/df-admin-test/`**: il rilascio contiene solo il nuovo `index.php` in quella directory. Non caricare i pacchetti ZIP nella root pubblica se non necessario per l'estrazione; rimuoverli dopo.
3. Verificare footer v3.4.9, homepage/Search/Compare/Blog e newsletter senza inviare iscrizioni di prova non necessarie. In una finestra privata, `https://dealfinder.altervista.org/df-admin-test/` deve chiedere password di cartella; dopo l'accesso, HTTP 503 con `Servizio non disponibile.` è il risultato voluto. `https://dealfinder.altervista.org/admin/` resta 503.
4. Senza credenziali, testare anche GET e POST HTTP sul nuovo endpoint (non seguire redirect):

```
curl.exe -q -s -o NUL -D - -H "X-Forwarded-Proto: https" http://dealfinder.altervista.org/df-admin-test/index.php
curl.exe -q -s -o NUL -D - -X POST -H "X-Forwarded-Proto: https" http://dealfinder.altervista.org/df-admin-test/index.php
curl.exe -q -I https://dealfinder.altervista.org/df-admin-test/index.php
```

   I primi due devono bloccare HTTP o reindirizzare al medesimo percorso HTTPS senza richiesta di credenziali in chiaro; il terzo deve restituire 401 con WWW-Authenticate. Se qualcosa non torna, fermarsi. Questi test non dimostrano l'inaccessibilità diretta dell'origin: chiedere conferma ad Altervista prima dell'uso reale. Non accedere tramite IP, altri host, HTTP o servizi intermediari.

## 2 — Probe protetto (nessuna connessione DB)

1. Copiare `app/config/admin.local.example.php` in `app/config/admin.local.php` con File Manager. NON copiare le credenziali di altri file, né inviare il file in chat. Per la sola diagnostica impostare `mode => 'probe'`, `host => 'dealfinder.altervista.org'`, `basic_user =>` l'utente esatto della restrizione Altervista, `proxy_https_verified => true` soltanto dopo le prove pubbliche; `access_until =>` timestamp numerico fisso (max 60 minuti). Usare l'helper HTML locale separato per generare scadenza. Tutti gli altri parametri possono rimanere vuoti per probe (nessuna chiave, email o token operativo).
2. Verificare che il file privato non sia accessibile direttamente (`https://dealfinder.altervista.org/app/config/admin.local.php` deve risultare 403 o 404). Eseguire questa verifica prima di inserire qualsiasi segreto. Non fidarsi di una sola prova HEAD se il controllo GET non è disponibile. Mantenere la protezione directory.
3. Accedere via HTTPS alla cartella protetta. Esito atteso: `DF_ADMIN_TEST: OK`, `PHP extensions: OK`, `AES-256-GCM: OK`, `Basic server identity: OK`. Il probe non avvia sessioni o connessioni DB. Una risposta 503 può indicare configurazione/ora scaduta, PHP che non riceve REMOTE_USER o REDIRECT_REMOTE_USER dal server, estensione/driver assenti, hash delle dipendenze non corrispondenti o altro prerequisito. Non ripiegare su `PHP_AUTH_USER`, header HTTP client o rimuovere la guardia. Se fallisce, impostare mode=off e verificare insieme con una diagnostica minima. Inviare solo risultato non sensibile. Se ha successo, impostare mode=off prima di proseguire.

## 3 — Schema SQL, solo dopo prova positiva

Con phpMyAdmin selezionare `my_dealfinder` (non performance_schema), assicurarsi che il backup sia valido e che nessuna tabella `df_admin_test_*` sia presente. Importare **esclusivamente** `app/modules/admin/schema/install-test.sql` (non `install.sql`, conservato per storico). Lo schema è di prima installazione, crea nove tabelle InnoDB con prefisso `df_admin_test_`; nessun DROP, DELETE, ALTER, trigger o riferimento alla tabella newsletter. Se l'importazione è parziale, fermarsi; non ripeterla alla cieca né cancellare tabelle. DDL MySQL non è un'unica transazione rollbackabile. Non esiste un secondo database isolato: il codice restringe le query alle proprie tabelle, ma le credenziali MySQL potrebbero avere privilegi più ampi.

## 4 — Configurazione e primo account (solo collaudo)

- Conservare l'helper HTML localmente. Generare chiave AES 32 byte e conservarla in modo sicuro (backup privato separato dal dump SQL). Non rigenerarla dopo aver configurato TOTP. Generare token e nuove scadenze quando serve; hash e chiave vanno nel file privato, mai in chat o nell'URL. Token in chiaro va solo nel form di setup. Usare l'ora corretta del PC.
- Compilare `admin.local.php`: mode=setup, gli stessi host/basic_user/proxy, access_until scadenza setup, setup_email indirizzo di prova del proprietario, setup_token_sha256 hash dell'helper, totp_key_hex chiave esadecimale, database.host=localhost, database.name=my_dealfinder, database.user e database.password secondo le effettive credenziali MySQL Altervista. Se la configurazione DB effettiva usa una password vuota, impostarla esplicitamente; non indovinarla né usare password account Altervista. Nessun fallback automatico ai file newsletter. Usare password nuove e un account TOTP dedicato al collaudo, non riutilizzare password operative.
- Aprire `/df-admin-test/` in HTTPS, completare protezione Basic, inserire token temporaneo e password di almeno 16 caratteri, generare chiave TOTP e registrarla nell'app autenticatore. Confermare un codice a sei cifre. Conservare i codici di recupero monouso privatamente. Il seed viene cifrato prima della scrittura in DB e anche durante il setup nella sessione. La libreria verifica il seed decifrato in memoria; il seed è mostrato al proprietario per l'enrollment. Non inviare screenshot del seed, password, QR, token o recovery code.
- Dopo enrollment modificare mode=staging, cancellare setup_email e setup_token_sha256, impostare la scadenza di collaudo (max 24 ore), mantenere identica la chiave AES. Chiudere e riaprire sessione/browser; nuovo login con password e TOTP. La dashboard è dimostrativa: solo identità e moduli, nessuna lettura dei dati newsletter o chiamate Amazon.
- Eseguire i test end-to-end descritti sotto. In caso di anomalia impostare mode=off o rimuovere il file privato; non aggirare le guardie. Il browser può memorizzare temporaneamente Basic: chiudere l'intera finestra privata dopo le prove.

## 5 — Sicurezza, test e rollback

Il profilo Altervista richiede host canonico, percorso esatto, identità nativa CGI del server con nome atteso, HTTPS diretto o opt-in proxy con X-Forwarded-Proto esattamente https, finestra fissa a scadenza e Origin HTTPS esatto per POST oltre al CSRF. Referrer-Policy same-origin evita che i POST HTML dello stesso sito abbiano Origin null per effetto di no-referrer; non invia referrer verso altri siti. Nessun header client di identità accettato. Cookie Secure, HttpOnly, SameSite Strict e path `/df-admin-test/`, nome DFADMINTESTSESSID, directory `app/modules/admin/runtime/test-sessions`. Il percorso pubblico `/admin/` non consente l'accesso. L'opt-in non sostituisce una verifica dell'origin: non attivare per l'amministrazione reale in assenza di conferma provider e audit. Modalità probe/setup massimo 1 ora, staging 24 ore; interruttore mode=off. 

Verificare su Altervista: guardie 401/503, nessuna cache e noindex, CSP e cookie reali, login/password errata, MFA errata/corretta, timeout, anti-replay tra sessioni, recovery monouso, logout, account unico, scrittura seed `g1:` (controllare solo il prefisso, non esporre seed/ciphertext o altri dati), contenuto cifrato non leggibile, sessione senza seed in chiaro, dir private e accesso negato ad altri moduli, grafica e tastiera. Non eseguire richieste al catalogo Amazon per i test. Verificare orologio, backup separato, retention audit log e processo recupero/rotazione chiave prima dell'uso operativo. Il seed cifrato protegge un dump DB sottratto senza chiave; non protegge dalla compromissione completa dello stesso hosting.

La modifica di PHP-Auth è un delta locale documentato, non un upgrade ufficiale. `docs/PHP-AUTH-PATCH-3.4.9.md` e `docs/PHP-AUTH-TOTP-3.4.9.patch` ne descrivono l'esatto perimetro. Non rigenerare vendor o modificare a mano il manifesto senza rieseguire l'audit.

Per rollback impostare mode=off o rimuovere admin.local.php; ripristinare i file modificati da backup v3.4.8 preservando `.htaccess` Altervista; rimuovere soltanto `df-admin-test/index.php` se necessario, non la protezione directory. Non cancellare le tabelle o le cache operative. Conservare i test data separati o rimuoverli solo dopo verifica puntuale del prefisso e backup. Non ripristinare dump DB su produzione indiscriminatamente.

**Limitazioni:** test PHP eseguiti localmente su 8.4.24, non 8.0.30; nessun PDO MySQL reale in ambiente locale, nessun login end-to-end, nessuna attestazione di sicurezza del proxy/hosting, nessun audit completo online dipendenze, nessun collaudo visivo in browser. Nessuna modifica diretta al sito o al database dell'utente.
