# DealFinder — chiusura sequenziale dei primi sei obiettivi
Data: 13 dicembre 2026. Decisione del proprietario: chiudere definitivamente i primi sei obiettivi della roadmap prima di aprire il settimo (replatform Next.js). Questo checkpoint prevale sulla precedente proposta di sviluppo parallelo 80/20; non cambia lo stack né autorizza deploy, DDL, eliminazioni o cutover impliciti.

## Regola di chiusura
Il 100% significa soddisfare criteri di accettazione definiti e verificabili per il perimetro concordato, non assenza di ogni possibile miglioramento futuro. Stati: aperto, verificato in ambiente isolato, verificato live, chiuso. L'ordine è vincolante. Gli elementi già collaudati non si rifanno senza regressioni o nuove evidenze. I lavori funzionali dei punti 7–10 non sono prerequisiti dei primi sei. Una sola patch cumulativa per un blocco concluso, versionamento pubblico semplice. Ogni gate live resta distinto dal test CI. Nessun dato sensibile nei report.

## 1. Architettura e infrastruttura — chiusa per perimetro architetturale
- Stack: Next.js App Router, React, TypeScript, static export via CI; PHP same-origin + MySQL/InnoDB su AlterVista. Nessun Node persistente, secondo CMS, staging aggiuntivo o software PC obbligatorio. Separare API/servizi, persistenza, frontend e asset.
- Evidenza sorgente: engine/next/package.json (Next 16.5.1, React 19.2.1, TS 5.9.3), engine/next/next.config.mjs (output export), engine/next/tsconfig.json (strict); workflow r17-engine-lab.yml (Node 22, PHP 8.4, MySQL 8.0), v3713-release-qa.yml (PHP 8.0 lint, fixture MySQL, browser).
- Evidenza applicativa: run 49023135733 job next-contract e root riusciti; baseline 1519 file, candidata 1522; PHP 516/516; 749/749 HTTP; 18/18 DOM/visual. Produzione v3.7.13 confermata dal proprietario il 13 dicembre 2026: «La v3.7.13 appena rilasciata sembra funzioni correttamente». Riscontro operativo generale positivo, non collaudo analitico indipendente.
- Evidenza live 13 dicembre: il footer della homepage con parametro di verifica riporta Portale v3.7.13; Home, Blog, Search e Compare raggiungibili. Il proprietario ha confermato il funzionamento generale. L'endpoint Product Detail ha restituito HTTP 403 al client di verifica esterno; causa non accertata. Non modificare le protezioni per aggirarlo.
- Decisione di perimetro per accelerare: chiudere l'architettura con progettazione, build statica, QA isolata e riscontro live positivo. Trasferire le verifiche di connessione/autorità MySQL al punto 2, funzionamento same-origin dell'API al punto 5, inventario delle cinque versioni e verifica di rilascio al punto 6. Questi controlli non sono dichiarati superati né eliminati. Il 100% del punto 1 riguarda esclusivamente il perimetro architetturale, non tutti i test live.
- Stato: chiuso per perimetro architetturale; nessuna reinstallazione.

## 2. Persistenza MySQL
- Preservare configurazioni tecniche, CMS/partner tag, SEO, Blog, HERO, snapshot/stato commerciale, runtime/cache/budget, token e discovery già promossi. Non ripetere cutover. Inventario statico 388 sorgenti first-party, 75 con indicatori, non prova dei percorsi effettivi. 83 asserzioni CI runtime passate.
- Chiusura: matrice domini/reader/writer (Admin, cron, API, esterni), test di selezione SQL e fail-closed, classificazione motivata di ogni residuo (fallback, replica, temporaneo, lock, media, bootstrap o dato ancora autorevole). Verificare Newsletter e residui configurabili, vault separato dal token; includere dati applicativi persistenti realmente necessari, non migrare asset/lock fisici per principio. Nessuna cancellazione generalizzata: riconciliazione read-only, retention e procedura autorizzata per gli elementi dimostrati eliminabili. Nessuna pulizia protetta aggirando controlli. Evidenza live redatta, backup e prova di recupero per ogni nuova autorità. Se il Vault richiede una nuova migrazione, preparare e collaudare la procedura qui, attivarla solo con consenso e preflight.
- Stato: attivo. Priorità: conferma connessioni MySQL effettive e autorità, Newsletter, residui CMS, Creators Vault e copie legacy. Inventario esatto del kit v3.7.13: 388 PHP first-party, 75 con indicatori di scrittura, nessun sorgente richiesto mancante, nessun file saltato per dimensione o codifica. Non prova copertura writer o autorità live.

## 3. Sicurezza applicativa
- 21 controlli Admin/MFA/CSRF in fixture; 8 controlli separazione chiave Vault e fail-closed (non provano import o cifratura/decrittazione completa); audit storico Gitleaks run 49071589362 riuscito con regole/allowlist mirate, non garanzia assoluta.
- Chiusura: verifiche ACL/MFA/CSRF e segreti/chiavi, test roundtrip e import/rollback Vault con materiale sintetico e preflight live, verifica protezione configurazioni private, errori redatti, dipendenze e assenza di segreti nel rilascio. Confermare che eventuale chiave Google del precedente archivio sorgente, se reale/attiva, sia stata revocata/ruotata dal proprietario e controllare audit IAM senza condividere valori. Non pubblicare né riscrivere cronologia senza specifica autorizzazione.
- Stato: aperto, incluse evidenze di gestione chiavi e attivazione Vault.

## 4. Backend e CMS nativo
- Conservare CMS e autorità esistenti, pannelli Admin, pubblicazioni/revisioni/traduzioni, campagne, Newsletter e relativo audit.
- Chiusura: matrice funzionale CRUD/revisioni/rollback per le funzioni esistenti; verifica stessa base dati quando necessario, Newsletter import/export/idempotenza e permessi; copertura dei residui Admin senza nuovi CMS. Chiudere soltanto funzionalità di backend previste oggi: automazione editoriale/ranking e nuovi prodotti commerciali restano nella roadmap funzionale successiva.
- Stato: aperto per verifiche residue CMS e Newsletter.

## 5. API e servizi applicativi
- Chiusura del perimetro attuale: inventario endpoint/contratti, letture SQL same-origin per offerte home, categorie, collezioni, prodotto e integrazioni esistenti Search/Compare/Hub/Blog; versionamento, market/locale, errori/freschezza, sicurezza e test positivi/negativi. Product Detail legge lo snapshot primario, senza refresh provider. Non fingere disponibilità di storico, coupon, correlazioni, venditori o catalogo globale: servizi di nuove funzionalità sono punti successivi. Non aggiungere API duplicative se quelle esistenti soddisfano i contratti.
- Stato: aperto; necessaria verifica contratti e copertura dei servizi effettivi.

## 6. Automazione QA e rilasci
- Chiusura: build riproducibile, lint, test DB, autenticazione, interazioni/SEO/URL/lingue e parità; confronto manifest finali dopo tutti gli overlay; packaging automatico riuscito, patch/rollback SHA-256, CRC, DOS DEFLATE no ZIP64 e installazione live confermata. Gate CI obbligatorio, nessun deploy automatico.
- Evidenze: run 49023135733 next-contract e root superati; package fallito per SyntaxError. Correzioni dei due script in 6a6233919ac3898ea3a8a15fb466fbc2d8341e68; run 49071589293 pending al checkpoint. Kit locale v3.7.13 a nove file ricostruito dal digest ROOT CI 93665f2e3e7f3be681c08991141055c458353b0924a696aa7c0c351f6221d0b6; ricontrollati 17 hash del kit, CRC e formato DOS/DEFLATE di patch (9) e rollback (6). Non equivalgono a pipeline packaging verde né installazione live.
- Stato: aperto per pipeline di confezionamento; riscontro generale live positivo del proprietario, verifiche puntuali ancora da documentare.

## 7. Replatform Next.js — in attesa di gate 1–6
Nessun nuovo sviluppo funzionale finché 1–6 non sono chiusi. Poi catalogo, categorie/collezioni, dettaglio, home, Blog, Search, Compare, Hub in sequenza, conservando URL/SEO/lingue/interazioni/parità e fallback. Il prodotto mantiene le priorità DealSeek già concordate.

## Prima azione operativa
Non ripetere il rilascio: v3.7.13 è la baseline operativa. Proseguire con punto 2, senza nuovi cutover non autorizzati; verificare i writer effettivi e i residui. Conservare il 403 e i riscontri puntuali delle versioni come gate rispettivamente dei punti 5 e 6. La CI non accede al server reale.


## Aggiornamento live successivo alla v3.7.16 — 13 dicembre 2026

- Il punto 1 resta chiuso per perimetro architetturale.
- Punto 2: l'utente ha installato v3.7.16. Il pannello Admin conferma la riconciliazione read-only di tutti i sette residui, revisione 2, tutti classificati «Differente, SQL autorevole». Nessuna cancellazione eseguita o autorizzata; i sette file restano conservati. Questo chiude il sotto-gate di riconciliazione residui, non l'intero punto 2.
- La prima verifica browser ha rilevato Search e Compare in stato fail-closed. L'utente ha chiarito che il marker `app/config/portal-writers.pause` era ancora presente e non era stato rimosso al momento del test. Il comportamento era quindi quello previsto dalla barriera di manutenzione, non una regressione di Search/Compare. Non modificare gli endpoint né aggirare la barriera.
- Il marker di pausa è un interruttore operativo temporaneo; il lock stabile `app/cache/portal-writer-barrier.lock` non deve mai essere eliminato o sostituito. La procedura v3.7.16 richiede ancora la gestione manuale del marker.
- Per eliminare il rischio di dimenticare la pausa e rendere visibile lo stato, è stata avviata la candidata v3.7.17 sul branch `work/v3.7.17`. Il delta previsto riguarda cinque file: stato read-only della barriera nel cockpit Admin e nella pagina Autorità runtime, più comando esplicito di rilascio del solo marker sotto lock esclusivo. Richiede MFA, password riconfermata, CSRF, conferma esplicita, writer esterni sospesi e audit intento/esito. Non rimuove il lock stabile, non cancella cache o residui e non modifica i template pubblici.
- La rimozione non è automatica alla fine di una singola operazione: il marker resta attivo finché il proprietario non completa tutti i controlli e autorizza esplicitamente «Ripristina operatività». Se la barriera è in corso, non verificabile o il marker non è regolare, il comando resta disabilitato.
- GitHub Actions v3.7.17 run 49121313712 è in corso; audit cronologia run 49121313688 superato. La candidata non è installata e non esiste ancora un KIT-RILASCIO v3.7.17 certificato.
- Punto 2 resta aperto per le restanti verifiche di persistenza, writer effettivi, CMS/Newsletter e autorità live. Non avviare i punti 3–7 finché i primi sei non sono chiusi secondo i criteri di accettazione.



## Aggiornamento operativo — 14 dicembre 2026 (prevale sugli snapshot storici precedenti)

### Baseline e persistenza

- La v3.7.16 è installata e confermata funzionante dall'utente. Versioni Admin: Portal/Blog v3.7.16, Search/Compare v4.3.16, Hub v9.4.0.
- Creators Credentials Vault è già attivo in MySQL. La verifica live ha confermato autorità mysql, revisione 1, nove profili, nove revisioni profili, sette profili marketplace, sette revisioni marketplace e 17 registrazioni audit. Non ripetere importazione, cutover o creazione delle sei tabelle.
- La riconciliazione live read-only v3.7.16 ha classificato sette residui come «Differente, SQL autorevole», revisione 2. Nessuna cancellazione è stata eseguita o autorizzata: tutti e sette i file vanno conservati.
- L'inventario precedente ha distinto 57 file di cache API scaduti, sei residui di stato runtime e un registry. La classificazione SQL-autorevole dei sette residui runtime/registry non autorizza la loro eliminazione. Non risulta una conferma di cancellazione dei 57 file di cache: non considerarli eliminati.
- I lock, retry, gate e marker storici restano protetti. La v3.7.16 introduce un pool a numero limitato per specifici lock Creators (1.024 slot catalogo e 64 slot OAuth); non è un limite globale e non autorizza la cancellazione dei vecchi lock.
- Search e Compare erano in fail-closed perché il marker temporaneo portal-writers.pause non era stato ancora rimosso. L'utente ha rimosso il marker e confermato il ripristino dei due motori: non modificare gli endpoint per correggere quel caso.

### v3.7.17 — barriera writer

- Branch: work/v3.7.17. Baseline produzione: v3.7.16. Candidata non installata.
- Il run GitHub Actions 49141119925 è terminato con successo su commit di codice 7f9601ca2c4a36bdf69abceb726b38420d723d41. Tutti i job obbligatori, compreso il packaging, sono verdi.
- QA: PHP 522/522; HTTP sitemap 749/749; browser 18/18; Admin 114/114; autorità MySQL 83/83; Vault 54/54 cutover sintetico e 11/11 roundtrip; barriera writer 21/21.
- Il KIT-RILASCIO è stato generato e verificato per SHA-256, CRC e formato ZIP DOS/DEFLATE senza ZIP64. Il delta è quattro file sostituiti, zero aggiunti/rimossi, nessun DDL e nessuna modifica ai template pubblici.
- La funzione consente il rilascio esplicito del solo marker portal-writers.pause, esclusivamente quando la barriera è drenata, con password, MFA, CSRF, conferma e audit SQL. Il lock stabile portal-writer-barrier.lock e il suo inode restano intatti. Cron e writer esterni devono essere riattivati manualmente dopo la verifica di Search/Compare.
- I report CI sono sintetici e riportano release_certified=false; il manifest richiede il preflight live. Nessun deploy, DDL o cambio di autorità è stato effettuato su AlterVista. Non considerare v3.7.17 installata.

### Roadmap sequenziale aggiornata

1. **Architettura e infrastruttura** — chiusa per il perimetro architetturale concordato.
2. **Persistenza MySQL** — ancora aperta: completare la copertura dei writer effettivi, i residui CMS/Newsletter, le verifiche di autorità e la retention. Vault e sette residui SQL-autorevoli sono già acquisiti; non ripeterli.
3. **Sicurezza applicativa** — in attesa.
4. **Backend e CMS nativo** — in attesa.
5. **API e servizi applicativi** — in attesa.
6. **Automazione QA e rilasci** — in attesa della verifica live della prossima patch e della chiusura dei punti precedenti.
7. **Replatform Next.js** — sospesa fino alla chiusura verificata dei punti 1–6.
8–10. Evoluzione frontend DealSeek, catalogo commerciale e storico prezzi/coupon — sospesi secondo la sequenza concordata.

Non aprire il punto 7 né anticipare nuove funzionalità commerciali. Il prossimo passaggio operativo è il preflight live e l'eventuale installazione controllata della v3.7.17; successivamente si prosegue con le verifiche residue del punto 2. Nessuna migrazione o cancellazione già conclusa va ripetuta.


## Aggiornamento live successivo — 14 dicembre 2026

### v3.7.17 installata

- L'utente ha installato la v3.7.17 e ha riferito il corretto funzionamento di homepage, Blog, Search, Compare e Hub.
- Screenshot Admin: footer versione v3.7.17; MFA verificata; stato generale «Operativo»; card barriera writer «Operatività aperta» e testo «nessun marker di pausa presente».
- L'utente ha precisato che cron e writer esterni non sono stati sospesi durante la sostituzione dei quattro file. Registrare come deviazione dalla procedura di installazione prevista. Non sono stati riferiti errori o regressioni; non è però possibile attestare il drenaggio dei writer durante l'upload.
- Non creare una pausa retroattiva, non cancellare marker o lock e non eseguire procedure SQL di ripristino. Nessun DDL, cambio di autorità o cancellazione è stato richiesto o eseguito per la v3.7.17.
- Stato operativo attuale osservato: barriera aperta, marker assente. Il pulsante di rilascio non è necessario e non va usato in questo stato.

### Punto 2 — evidenza statica disponibile nel KIT v3.7.17

Il rapporto `QA/persistence-inventory.json` è un triage statico della ROOT, non una certificazione live. Rileva:
- ROOT analizzata: 1.528 file.
- Sorgenti PHP first-party analizzate: 402.
- Sorgenti con indicatori di scrittura: 84.
- Domini censiti: 18.
- File con indicatori di scrittura senza dominio assegnato: 14.
- Sorgenti mancanti richieste: 0; sorgenti saltate per dimensione: 0; sorgenti non UTF-8: 0.
- `database_authority_verified=false` e `writer_coverage_verified=false`.
- Gate residui: esaminare le posizioni sorgente segnalate nel contesto; verificare schema SQL e autorità sul server; testare tutti i writer effettivi sotto admission fence; rivedere chiamate dinamiche e sorgenti escluse; completare QA ROOT.

Questi indicatori non significano che tutti gli 84 file scrivano effettivamente dati live: sono candidati da classificare nel contesto del codice. I 14 file senza dominio non vanno ignorati né migrati automaticamente. Il lavoro deve distinguere reader, writer effettivi, file-cache, lock, repliche, temporanei, bootstrap e persistenze SQL autorevoli.

### Aggiornamento contestuale — candidata v3.7.18, 14 dicembre 2026

Il censimento della ROOT candidata v3.7.18 (1.529 file; 522 PHP totali) ha analizzato 402 sorgenti PHP eleggibili: 84 contengono almeno un indicatore lessicale e 14 erano privi di dominio assegnato. I 14 sono stati riesaminati nel contesto del codice e classificati in `docs/V3718-PERSISTENCE-TRIAGE-CHECKPOINT.md`:

- reader/fallback legacy: AdminBlogDrafts, PortalFileCacheRepository, PortalSnapshotReader;
- temporanei/sessioni/provisioning: AdminNewsletterSupport, AdminSecurity, AdminSettingsProvision;
- control plane e coordinamento: PortalAuthorityMode, PortalBusinessLockOwner, PortalMysqlLockProbe;
- replica di recupero: PortalSqlFileReplica;
- preflight read-only: PublicPageCacheDrain;
- adapter SQL di domini già noti: SqlPublicComparator e SqlRequestProtection;
- adapter opzionale non attivato: SqlPublicPageCache.

La classificazione riduce gli indicatori non contestualizzati da 14 a 0 per questo sottoinsieme; non dimostra copertura completa dei writer né autorità live. Il report continua correttamente a dichiarare `database_authority_verified=false` e `writer_coverage_verified=false`. Nessun dato live, schema, marker, lock, chiave o cache è stato letto o modificato durante questa classificazione. La patch UI v3.7.18 non modifica persistenze e non chiude il punto 2.

### Sequenza aggiornata

1. Architettura e infrastruttura — chiusa per il perimetro concordato.
2. Persistenza MySQL — ancora aperta; proseguire con inventario contestualizzato dei writer e verifica read-only di schema/autorità live. Non ripetere il Vault già attivo né la riconciliazione dei sette residui SQL-autorevoli.
3–6. Sicurezza, CMS/backend, API e QA/rilasci — da affrontare in sequenza dopo la chiusura del punto precedente.
7. Replatform Next.js — resta sospesa fino alla chiusura verificata dei punti 1–6.
