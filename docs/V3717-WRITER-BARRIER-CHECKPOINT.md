# DealFinder v3.7.17 — checkpoint barriera writer e rilascio controllato

Data: 13 dicembre 2026  
Branch: `work/v3.7.17`  
Baseline produzione confermata dall'utente: **v3.7.16**.  
Candidata: **v3.7.17**, non installata.

## Contesto live confermato

- La v3.7.16 è stata installata dall'utente; il footer del portale riporta v3.7.16.
- Il pannello Admin ha completato la riconciliazione read-only di sette residui, revisione 2. Tutti sono classificati «Differente, SQL autorevole». Nessuna cancellazione è stata eseguita o autorizzata. I sette file devono rimanere conservati.
- Search e Compare hanno mostrato la risposta fail-closed durante una manutenzione perché `app/config/portal-writers.pause` era ancora presente. Il proprietario ha chiarito che il marker non era stato ancora rimosso. Il messaggio non è una regressione dei motori né giustifica modifiche ai loro endpoint.
- Il marker di pausa e il lock stabile hanno ruoli diversi. Il marker `portal-writers.pause` sospende l'ammissione cooperativa; `app/cache/portal-writer-barrier.lock` è il lock stabile che coordina l'accesso. **Non cancellare, rinominare o sostituire il lock stabile.**

## Obiettivo v3.7.17

Rendere il blocco manutentivo osservabile e il suo rilascio amministrativo esplicito, sicuro e auditabile. Non rimuovere automaticamente il marker al termine di una singola operazione: potrebbero esserci altre verifiche o transizioni da completare.

### Modifiche previste

Delta cumulativo: **quattro file sostituiti, nessuna aggiunta o rimozione, nessun DDL**.

1. `app/services/PortalWriterBarrier.php`
   - `adminStatus()` osserva marker e lock senza crearli o modificarli.
   - Distingue operatività aperta, pausa drenata, richieste ancora in corso, lock non verificabile, marker non sicuro e stato indisponibile.
   - `resumeAdmin()` richiede contesto interno, marker regolare a collegamento singolo, directory di configurazione sicura e lock stabile esistente.
   - Acquisisce il lock stabile in esclusiva, verifica che il marker sia ancora lo stesso file (device/inode), rimuove soltanto il marker e verifica che il lock stabile sia rimasto invariato.
   - Rifiuta symlink, directory, hardlink, lock assente/non sicuro, marker cambiato e richieste cooperative ancora attive.

2. `app/modules/admin/AdminController.php`
   - Sposta il gate di manutenzione alla release stabile v3.7.17.
   - Aggiunge l'operazione `resume-writers` nel percorso amministrativo protetto.
   - Richiede sessione Admin valida, MFA, CSRF, password riconfermata e conferma esplicita che backup/verifiche siano conclusi e non ci siano writer esterni in esecuzione.
   - Registra audit SQL di intento prima del rilascio e di esito dopo, correlati da operation ID casuale. Se l'audit dell'esito non è confermato, la UI lo segnala senza suggerire un replay automatico.

3. `app/modules/admin/AdminScreen.php`
   - Mostra stato e motivazione nella pagina Autorità runtime, raggiungibile dalla sezione API & Cache.
   - Il comando «Ripristina operatività» compare soltanto quando il marker è un file regolare e la barriera è drenata.
   - Il modulo di rilascio è separato dal modulo runtime preesistente, mantenendo invariata la selezione dei form e delle operazioni già presenti.
   - Dopo il rilascio ricorda di verificare Search/Compare prima di riattivare cron o writer esterni.

4. `app/config/release-manifest.php`
   - Aggiorna la release Portal/Blog a v3.7.17.

## Regole di sicurezza permanenti

- Il comando non rimuove cache, lock, token, marker di altri servizi, registry o file di stato.
- Non rimuove `portal-writer-barrier.lock` e non ne sostituisce l'inode.
- La barriera coordina soltanto i componenti che vi aderiscono. Cron e writer esterni non cooperativi devono rimanere sospesi durante la manutenzione e possono essere riattivati solo dopo il collaudo.
- Se lo stato è «richieste in corso», «non verificabile» o «marker non sicuro», nessun pulsante di rilascio viene mostrato.
- Nessuna pulizia automatica, nessun DDL, nessuna migrazione di autorità, nessun cambio Vault, quote o credenziali.
- I sette residui già riconciliati restano intatti.

## QA disponibile

- Overlay v3.7.17 applicato localmente al candidato ricostruito dal kit v3.7.16.
- PHP lint mirato dei quattro file modificati: superato nell'ambiente locale disponibile.
- Test sintetico dedicato `test-v3717-writer-barrier.php`: **21/21 asserzioni superate**, incluse richieste ancora attive, rilascio corretto, conservazione dell'inode, marker symlink/directory/hardlink, lock symlink/assente e directory config mancante.
- Test HTTP Admin cumulativo `test-v3717-admin-http.py`: predisposto per eseguire le regressioni precedenti e verificare rilascio, replay innocuo, audit e stato nel cockpit.
- Workflow GitHub Actions v3.7.17: [run 49121313712](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49121313712), in corso. Audit cronologia: [run 49121313688](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49121313688), superato.
- Il run deve terminare verde in tutti i job, compreso packaging, prima di generare o usare il KIT-RILASCIO. I test sintetici locali non sostituiscono la QA completa della ROOT, il collaudo live o la conferma dell'utente.

## Installazione futura

Solo dopo QA e packaging verdi:

1. Backup aggiornato di ROOT e database.
2. Arrestare cron/writer esterni, creare `app/config/portal-writers.pause` e verificare nel cockpit che la barriera sia «Pausa attiva · writer drenati».
3. Caricare la sola patch v3.7.17 nella ROOT, senza eseguire SQL.
4. Verificare Admin e stato barriera mantenendo sospesi i writer esterni. Search e Compare restano intenzionalmente bloccati fino al rilascio del marker.
5. In API & Cache > Autorità runtime MySQL, usare «Ripristina operatività» solo se la barriera è drenata e tutti i controlli sono conclusi.
6. Verificare che il marker sia assente e che il lock stabile sia conservato; quindi riattivare manualmente i writer esterni.

Se il rilascio è bloccato o non verificabile, non cancellare file manualmente e non forzare il lock: conservare la pausa e fare una nuova diagnosi.

## Roadmap sequenziale

Il punto 2 (Persistenza MySQL) resta aperto. Il sotto-gate di riconciliazione dei sette residui è superato; restano le verifiche di writer effettivi, CMS/Newsletter e autorità live. I punti 3–6 restano in attesa. Il punto 7 (replatform Next.js) non deve iniziare prima della chiusura verificata dei primi sei punti.

## Rettifica collaudo del 13 dicembre 2026 — ultima sessione

Il run 49126512957 ha superato otto contratti ma ha fallito il test HTTP Admin con stato 503 nella vista dei residui legacy. L'analisi dei sorgenti v3.7.16 distribuiti (quattro file confrontati con i rispettivi SHA-256 nel manifest di QA, tutti coincidenti) ha identificato un inserimento del modulo di ripristino nella vista residuale anziché nella sola runtimeMaintenance. Corretto il selettore del corpo del metodo; aggiunto un gate di assemblaggio che richiede uguaglianza byte-per-byte dei quattro metodi Admin adiacenti e un'unica chiamata al modulo di ripristino dentro runtimeMaintenance. Aggiunti test HTTP negativi per CSRF e fase diversa da execute. Rimossa dal packaging la richiesta di un report lint storico non prodotto dal run corrente. Installazione: verificare Search/Compare dopo il rilascio del marker, prima di riattivare writer esterni. Il delta resta quattro file e nessun DDL. Nessun aggiornamento live. La QA corrente è [49141119925](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49141119925), commit `7f9601ca2c4a36bdf69abceb726b38420d723d41`; non certificata al momento di questa annotazione. Non distribuire ZIP di run falliti o superati.


## Aggiornamento successivo — QA cumulativa completata

Data verifica: 14 dicembre 2026.  
Commit di codice sottoposto alla pipeline: `7f9601ca2c4a36bdf69abceb726b38420d723d41`.  
Workflow: [49141119925](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49141119925).

La pipeline è terminata con successo. Sono verdi i contratti Next.js, i controlli MySQL/Newsletter/Vault/cache/transizioni, il test Admin HTTP cumulativo, la verifica della barriera su filesystem isolato, la ROOT completa, la parità browser e il job di packaging.

Risultati consolidati:
- ROOT: 1.528 file, 522 sorgenti PHP; lint PHP 8.0 522/522.
- Sitemap HTTP: 749/749, nessun errore server rilevato nei fixture.
- Browser DOM/visual desktop e mobile: 18/18.
- Admin/MFA/rilascio barriera: 114/114.
- Autorità MySQL: 83/83.
- Creators Vault: 54/54 cutover sintetico, 11/11 roundtrip cifrato, 8/8 isolamento chiave.
- Cache 34/34; drain 13/13; transizioni 31/31; Newsletter 19/19.
- Pulizia controllata 29/29; riconciliazione stati 22/22; pool lock limitato 19/19; barriera writer 21/21.

Artifact kit GitHub: `DealFinder-v3.7.17-KIT-RILASCIO`, ID `16690236548`.  
SHA-256 dell'archivio scaricato: `af1dc49d392105143873b565f7e0472480363bba4ee6388f6d86e410f9955561`.  
SHA-256 del kit interno: `dc42c1c05682d1a0e7749e35b0f95c13b34a5efc873fb20fb79fc244044f0693`.  
SHA-256 patch: `0e9087826a5660cd29e611a9b7b072cd6376c5bb9d9a73b8566436772bacc628`.  
SHA-256 rollback: `0e74968eb190d2d4001116fd8b3845a24884423e7ba301565143e7746b435c5d`.

Gli archivi sono stati scaricati e controllati: CRC, SHA-256, percorsi interni, compressione DEFLATE DOS compatibile e assenza di ZIP64 sono verificati. La patch contiene esattamente i quattro file previsti; il rollback ripristina gli stessi quattro file della baseline v3.7.16.

**Distinzione obbligatoria:** i test sono stati eseguiti in ambiente isolato con database sintetico. I report HTTP/browser mantengono `release_certified: false` e il manifest dichiara `installation_requires_live_preflight: true`. Il packaging CI è superato, ma non certifica il server AlterVista. La v3.7.17 non è installata e non è stato effettuato alcun deploy, DDL, cambio di autorità o cancellazione live.

Prima dell'installazione occorrono backup aggiornato, sospensione di cron/writer esterni, marker di manutenzione e verifica live che la barriera della v3.7.16 sia drenata. Dopo il caricamento della patch, il nuovo comando Admin può rimuovere esclusivamente il marker regolare, mantenendo intatto il lock stabile. Search/Compare vanno verificati prima di riattivare manualmente i writer esterni.

Il punto 2 della roadmap MySQL resta aperto per le verifiche residue di writer effettivi, CMS/Newsletter, autorità e retention. I punti 3–6 restano successivi in ordine; la replatform Next.js non va anticipata.


## Audit finale della cronologia Git — 14 dicembre 2026

Il run [49141119834](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49141119834) è stato rieseguito dopo che il primo tentativo era stato cancellato durante l'installazione di Gitleaks. Il job è terminato con successo.

- Gitleaks 8.30.1.
- Checkout completo di tutti i ref e scansione di tutta la cronologia raggiungibile.
- Redazione al 100%; report ridotto a soli metadati.
- **0 finding**.
- Artifact riepilogo metadata-only: ID `16722551971`, SHA-256 `9c42a2357c0bb71e839a0d9d9292a4cccea468357a8159e4b85207e28699ceae`.
- Il riepilogo conferma che non contiene valori segreti.

L'esito chiude il controllo Gitleaks della cronologia raggiungibile al momento della scansione; non certifica file mai versionati, credenziali esterne o valori non riconosciuti dalle regole abilitate. Non è stata eseguita alcuna revoca, rotazione di chiavi o modifica live.


## Accettazione live successiva — 14 dicembre 2026

L'utente ha confermato l'installazione della v3.7.17 e il funzionamento corretto di homepage, Blog, Search, Compare e Hub. Lo screenshot Admin mostra versione v3.7.17, MFA verificata, stato «Operativo», barriera «Operatività aperta» e nessun marker di pausa presente.

L'utente ha precisato che cron e writer esterni non sono stati sospesi durante la sostituzione dei quattro file. La sequenza differisce quindi dalla procedura raccomandata nel kit, che richiedeva sospensione dei writer esterni e verifica di drenaggio prima dell'upload. Non è stato segnalato alcun errore o regressione e la barriera ora risulta aperta; tuttavia non si deve dichiarare che i writer fossero drenati durante il caricamento. La QA sintetica 21/21 e la QA ROOT CI non provano retroattivamente tale condizione live.

Non eseguire una pausa retroattiva, non premere il comando di rilascio quando il marker è assente, non cancellare o sostituire il lock stabile e non modificare endpoint Search/Compare. Non sono richiesti DDL, migrazioni o cambi di autorità. Registrare l'installazione come effettuata e funzionalmente verificata dall'utente, con deviazione procedurale esplicita.

Il punto 2 MySQL rimane aperto: la ROOT triage allegata al kit ha analizzato 402 sorgenti PHP, individuato 84 file con indicatori di scrittura, 18 domini e 14 file con indicatori senza dominio assegnato. Il rapporto dichiara `database_authority_verified=false` e `writer_coverage_verified=false`. Questi risultati sono statici e richiedono revisione contestuale e verifica live read-only; non autorizzano DDL o cancellazioni.


## Tentativo di preflight SQL dopo l'installazione — 14 dicembre 2026

L'utente ha riferito di aver selezionato la casella di conferma dei writer esterni sospesi e di aver inserito la password amministrativa prima di premere «Verifica operazione» per «Verifica preparazione SQL». La schermata immediatamente precedente mostrava però la barriera in stato «Operatività aperta» e nessun marker di pausa presente. La casella è un'attestazione dell'operatore, non un comando che sospende cron/writer esterni o crea il marker: le condizioni dichiarate non risultavano dimostrate dalla schermata.

Il risultato mostrato è «Anteprima non disponibile». Nel flusso Admin v3.7.17 l'anteprima e l'esecuzione sono fasi separate; il risultato non costituisce conferma di esecuzione o di transizione dell'autorità. Non ripetere il tentativo, non creare una pausa retroattiva e non eseguire rollback/DDL. Non è stato riferito alcun cambiamento del Vault o dell'autorità MySQL. Mantenere lo stato operativo corrente: barriera aperta, marker assente.

