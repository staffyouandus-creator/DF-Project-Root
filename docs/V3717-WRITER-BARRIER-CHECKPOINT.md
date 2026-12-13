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
