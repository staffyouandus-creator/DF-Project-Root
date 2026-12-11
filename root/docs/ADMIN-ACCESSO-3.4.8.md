# DealFinder 3.4.8 — Authentication & MFA (candidata di collaudo)

## Stato e compatibilità

Base 3.4.7. PHP target 8.0.30 (Altervista File Manager); esecuzione locale PHP 8.4.24. Nessuna nuova dipendenza, nessuna compilazione o programma da installare sul server o sul PC. Tabler e PHP-Auth restano quelli della 3.4.7. Si usa PHP-Auth per hashing, login, throttling, TOTP, codici di recupero e audit; il controller aggiunge la prova esplicita del secondo fattore, autorizzazioni applicative, CSRF e scadenze.

**Non attivare in produzione.** Non è stata eseguita una prova MySQL reale, né una verifica HTTPS/browser end-to-end, né l'audit online completo delle dipendenze. PHP 8.0 è fuori supporto upstream. La modalità predefinita senza file privato resta HTTP 503. Nessun modulo operativo o modifica della newsletter; la dashboard mostra soltanto l'identità e il catalogo autorizzato.

## Prima di collaudare

1. Conservare un backup. Applicare la patch alla 3.4.7 in uno staging separato, con host HTTPS dedicato diverso dal dominio canonico pubblico (il controller lo rifiuta) e applicazione nella root del virtual host. Non usare una sottocartella `/staging/`: i percorsi del portale sono assoluti. Non usare il sito online o il database con dati reali per il primo test.
2. Verificare la diagnostica della 3.4.6 (`tests/altervista_probe.php`, istruzioni in `docs/ADMIN-COMPATIBILITA-3.4.6.md`): PDO MySQL, mbstring, DOM, OpenSSL, sessioni. Non pubblicare phpinfo; eliminare la copia temporanea dopo il test. Verificare anche che PHP riporti HTTPS attivo direttamente; header X-Forwarded-Proto non è accettato come prova.
3. Da phpMyAdmin importare `app/modules/admin/schema/install.sql` in un database di prova vuoto. Contiene otto tabelle derivate dallo schema PHP-Auth (prefisso df_admin_, motore InnoDB) e df_admin_members. Nessun DROP, ALTER o modifica delle tabelle esistenti. È una prima installazione, non uno script ripetibile: se una tabella esiste o l'import fallisce, fermarsi e verificare; non cancellare tabelle operative. Occorre che MySQL supporti InnoDB, foreign key e GET_LOCK/RELEASE_LOCK. L'assenza di supporto determina un errore chiuso, non un fallback.
4. Aprire **in locale** l'helper HTML di generazione token consegnato a parte. Usa Web Crypto, non accede a rete e non conserva dati. Generare un token; conservare temporaneamente il token, copiare solo l'hash e il timestamp generato. Se Web Crypto non è disponibile, usare un generatore di token crittografico affidabile e il relativo SHA-256 in ambiente privato; non usare token prevedibili. Non inviare token/hash o configurazione in chat.
5. Copiare `app/config/admin.local.example.php` in `app/config/admin.local.php` nello staging, tramite File Manager. Impostare mode=setup, host esatto dello staging, access_until al timestamp fisso (massimo 60 minuti), setup_email e setup_token_sha256; inserire le credenziali del solo DB di prova. Non usare `time()+3600`: prolungherebbe la finestra ad ogni richiesta. Il file resta sotto /app/ protetto. Verificare esplicitamente che l'URL diretto del file privato risponda 403 prima di usarlo.
6. Aprire `https://HOST-STAGING/admin/`. Inviare il token e una password unica di almeno 16 caratteri. Non esiste account predefinito. Il primo account è creato soltanto se la tabella users è vuota; in caso di configurazione interrotta prima del TOTP, il token e la password dello stesso account possono riprendere la configurazione nella finestra valida. Un lock MySQL serializza le azioni di autenticazione e di setup. Il ruolo è assegnato dal server, non dal form.
7. Generare la chiave TOTP, aggiungerla manualmente all'app autenticatore (6 cifre, 30 secondi), confermare il codice. Conservare i codici di recupero mostrati una sola volta, in un luogo sicuro. Il seed è conservato dalla libreria in DB e temporaneamente nella sessione durante l'enrollment; i file di sessione sono separati sotto `app/modules/admin/runtime/sessions/` (creazione automatica se permessa, directory protetta; verificare i permessi di scrittura e la garbage collection). Il seed non è cifrato a riposo in questa release: limitare accesso e backup. La sessione viene chiusa; l'enrollment non conferisce accesso alla dashboard.
8. Rimuovere `setup_email` e `setup_token_sha256` o svuotarli e impostare mode=staging, access_until a un timestamp fisso entro le prossime 24 ore. Riaprire /admin/ e fare un nuovo login con password e secondo fattore. Attendere un nuovo codice TOTP se necessario. Non riaprire setup dopo MFA. Al termine, mode=off o rimuovere il file privato. Non attivare in produzione finché i test non sono verificati.

## Collaudo obbligatorio su staging, senza dati reali

- HTTP 503 senza configurazione, con configurazione scaduta, host errato, HTTPS non verificabile o prerequisiti mancanti. Nessun cookie nella frontiera chiusa.
- Setup: token errato, token corretto; creazione singolo account; ripetizione non crea altri utenti; concorrenza; completamento MFA, chiusura sessione, non accesso dashboard prima del nuovo login.
- Login: password errata, corretta, MFA errata e corretta; solo password non concede accesso; verifica rate limit; TOTP riusato da altra sessione non deve essere accettato; provare un codice di recupero due volte. Verificare sincronizzazione orologio.
- Sessione: cookie Secure, HttpOnly, SameSite=Strict e path /admin/; rotazione ID dopo password/MFA; cookie pubblico distinto; CSRF non valido respinto; logout invalida la sessione, timeout 15 minuti e assoluto 8 ore; disattivazione account/ruolo verificata ad ogni dashboard. Cambio/scadenza configurazione invalida la prova MFA.
- HTTP: no-store, noindex, CSP solo locale, frame-ancestors none, referrer no-referrer; nessuna esposizione delle tabelle, credenziali o sorgenti. Verificare anche eventuali differenze proxy/Apache Altervista.
- Validare il layout con tastiera, desktop e smartphone; nessun accesso ai moduli non implementati.
- Consultare le versioni e gli avvisi di sicurezza di Composer/Tabler prima di un uso reale. Non considerare una ricerca web un audit completo delle dipendenze.

## Rollback

Impostare mode=off, rimuovere il file privato e ripristinare i file della 3.4.7 da backup se necessario. Non eliminare tabelle con dati operativi. Il DB di prova può essere rimosso soltanto dopo aver verificato che sia realmente isolato e che non contenga dati da preservare. Nessuna migrazione automatica all'avvio.

## Limitazioni residue

PHP-Auth e la nostra integrazione non sono stati collaudati con un driver MySQL disponibile. L'helper è un generatore locale, non una procedura di installazione automatica. Non è disponibile il reset password self-service, la gestione utenti, il recupero amministrativo online, né un modulo per la rotazione dei seed. La modalità staging è temporanea. Il lock condiviso limita la concorrenza (una sola azione auth alla volta); verificare capacità e timeout dell'hosting. I log PHP-Auth possono contenere IP/user-agent; definire retention e privacy prima dell'uso reale. Non promettere conformità OWASP o assenza di vulnerabilità senza verifica completa.
