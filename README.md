# DealFinder — motore applicativo e replatform

Repository pubblico, reso tale su richiesta esplicita del proprietario, per modernizzare il motore applicativo DealFinder e migrare progressivamente il rendering pubblico preservando integralmente il sito esistente. Non inserire credenziali, segreti, configurazioni private, cache, lock o backup di produzione.

Ultimo aggiornamento: **14 dicembre 2026**.

## Produzione AlterVista

- Baseline installata e confermata dall'utente: **Portale v3.7.16**.
- Riepilogo versioni Admin: Portal **v3.7.16**, Blog **v3.7.16**, Search **v4.3.16**, Compare **v4.3.16**, Hub **v9.4.0**.
- Creators Credentials Vault attivo in MySQL: credenziali cifrate AES-256-GCM, nove profili (sette associazioni marketplace), revisione autorità 1 e audit verificato. Non ripetere importazioni, cutover o migrazioni già concluse.
- La riconciliazione live read-only v3.7.16 ha classificato sette residui come «Differente, SQL autorevole», revisione 2. Nessuna cancellazione eseguita o autorizzata: i sette file restano conservati.
- La precedente verifica di Search e Compare era stata eseguita mentre era ancora presente il marker temporaneo `app/config/portal-writers.pause`. L'utente lo ha poi rimosso e ha confermato il ripristino dei due motori: non era una regressione degli endpoint.
- Non sono stati eseguiti deploy, DDL, cambi di autorità o cancellazioni live da parte dell'assistente dopo la v3.7.16.

## Sviluppo corrente — v3.7.17

- Branch operativo: `work/v3.7.17`.
- Baseline: v3.7.16 confermata in produzione.
- Candidata: **v3.7.17**, QA cumulativa GitHub superata e KIT-RILASCIO generato; **non installata**.
- Commit di codice sottoposto alla QA: `7f9601ca2c4a36bdf69abceb726b38420d723d41`.
- Workflow: [run 49141119925](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49141119925), tutti i job obbligatori completati con successo.
- Artifact kit: `DealFinder-v3.7.17-KIT-RILASCIO`, ID `16690236548`.
- SHA-256 artifact scaricato: `af1dc49d392105143873b565f7e0472480363bba4ee6388f6d86e410f9955561`.
- SHA-256 kit interno: `dc42c1c05682d1a0e7749e35b0f95c13b34a5efc873fb20fb79fc244044f0693`.
- SHA-256 patch: `0e9087826a5660cd29e611a9b7b072cd6376c5bb9d9a73b8566436772bacc628`.
- SHA-256 rollback: `0e74968eb190d2d4001116fd8b3845a24884423e7ba301565143e7746b435c5d`.

### Modifica funzionale v3.7.17

La candidata rende osservabile la barriera writer nel cockpit Admin e introduce il comando esplicito «Ripristina operatività» per rimuovere soltanto il marker regolare `portal-writers.pause`.

- Il comando richiede sessione Admin, MFA recente, CSRF, password riconfermata e conferma esplicita.
- Il rilascio è consentito soltanto quando il lock stabile dimostra che la barriera è drenata.
- Il lock `app/cache/portal-writer-barrier.lock` e il suo inode sono conservati.
- Symlink, hardlink, directory, lock assente/non sicuro e richieste ancora attive bloccano l'operazione.
- L'Admin registra intento ed esito nell'audit SQL.
- Il comando non riattiva cron o writer esterni: questi vanno riattivati manualmente dopo il controllo di Search e Compare.

Delta esatto: **4 file sostituiti, 0 aggiunti, 0 rimossi, nessun DDL, nessuna modifica ai template pubblici**.

### QA cumulativa v3.7.17

- PHP 8.0: 522/522.
- Sitemap HTTP: 749/749.
- Parità browser desktop/mobile: 18/18.
- Admin/MFA e rilascio barriera: 114/114.
- Autorità MySQL: 83/83.
- Creators Vault: 54/54 cutover sintetico, 11/11 roundtrip cifrato, 8/8 isolamento chiave.
- Cache: 34/34; drain legacy: 13/13; transizioni: 31/31.
- Pulizia controllata: 29/29; riconciliazione stati: 22/22; lock pool limitato: 19/19.
- Barriera writer: 21/21.
- Packaging: CRC, SHA-256, DEFLATE DOS compatibile Windows/AlterVista, senza ZIP64.

**Limite del collaudo:** la QA è stata eseguita in ambiente isolato con database sintetico. I report HTTP/browser riportano `release_certified: false`; il manifest richiede un preflight live. Il pacchetto è generato e integro, ma non è una certificazione del server AlterVista e non è stato installato. Prima dell'installazione occorrono backup, sospensione dei writer esterni e verifica live della barriera usando la v3.7.16.

L'artifact `v3717-cumulative-qa-NOT-INSTALLABLE` (ID `16690310114`) contiene soltanto evidenze di test: non è un pacchetto da installare.

## Sicurezza del repository pubblico

Il workflow `.github/workflows/secret-history-audit.yml` usa Gitleaks 8.30.1, checkout completo e redazione al 100%. Il report caricato contiene soltanto metadati, mai i valori rilevati.

- Il run 49014936295 è terminato con successo: zero finding residui dopo 25 eccezioni puntuali verificate per digest SHA-256 del manifest delle dipendenze.
- Il run 49141119834 ha avuto un primo tentativo cancellato durante l'installazione dello scanner; il job è stato rieseguito e completato con successo il 14 dicembre 2026.
- Esito finale: **0 finding** su tutti i ref e la cronologia raggiungibile, con report redatto al 100% e senza valori segreti nel riepilogo. Artifact riepilogo metadata-only: ID `16722551971`.
- Il controllo non certifica file mai versionati, credenziali esterne o segreti non riconosciuti dalle regole Gitleaks; le chiavi e credenziali esterne restano da gestire separatamente.

## Architettura e laboratori Next.js

- Stack di laboratorio: Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js viene compilato in output statico via CI; AlterVista non deve richiedere un processo Node persistente.
- Le letture dati restano same-origin verso API PHP, con fallback PHP durante la migrazione.
- I laboratori Home Offers, catalogo, categorie/collezioni, Product Detail e Blog navigation sono ambienti tecnici isolati, noindex e non integrati nelle pagine pubbliche.
- Product Detail legge lo snapshot primario corrente, senza refresh provider e senza inventare storico, coupon o relazioni non persistite.

## Roadmap prioritaria — chiusura sequenziale

1. **Architettura e infrastruttura** — chiusa per il perimetro architetturale concordato.
2. **Persistenza MySQL** — ancora aperta: verificare i writer effettivi, i residui CMS/Newsletter, autorità e retention; preservare i sette residui già riconciliati. Il Vault è già attivo e non va rimigrato.
3. **Sicurezza applicativa** — in attesa della chiusura del punto 2.
4. **Backend e CMS nativo** — in attesa della chiusura del punto 3.
5. **API e servizi applicativi** — in attesa della chiusura del punto 4.
6. **Automazione QA e rilasci** — in attesa della chiusura del punto 5 e del collaudo live della prossima patch.
7. **Replatform Next.js** — non avviare prima della chiusura verificata dei punti 1–6.
8. **Evoluzione frontend stile DealSeek**.
9. **Catalogo commerciale evoluto**.
10. **Storico prezzi, coupon e funzionalità commerciali aggiuntive**.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, non soltanto homepage e Blog.
- Nessun runtime Node persistente richiesto su AlterVista.
- CMS nativo DealFinder; nessun CMS esterno aggiuntivo obbligatorio.
- Evitare installazioni software sul PC, salvo necessità dimostrata.
- Nessun DDL, cambio di autorità o deploy automatico in produzione.
- Non chiedere installazioni intermedie: una sola patch cumulativa per blocco funzionale.
- Distinguere sempre CI/fixture, QA della ROOT completa e collaudo live.
- Non cancellare chiavi private, lock stabili, marker di altri servizi, residui SQL-autorevoli o copie di recupero.
