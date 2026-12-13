# DealFinder — motore applicativo e replatform

Repository pubblico, reso tale su richiesta del proprietario, per modernizzare il motore applicativo DealFinder e migrare progressivamente il rendering pubblico preservando integralmente il sito esistente. Non inserire credenziali, segreti, configurazioni private, cache, lock o backup di produzione.

Ultimo aggiornamento: **13 dicembre 2026**.

## Produzione AlterVista

- Baseline di produzione confermata dall'utente: **Portale v3.7.16**.
- Riepilogo versioni Admin: Portal **v3.7.16**, Blog **v3.7.16**, Search **v4.3.16**, Compare **v4.3.16**, Hub **v9.4.0**.
- Il Vault Creators e le autorità MySQL già consolidate restano attivi; non ripetere cutover, migrazioni o importazioni già completate.
- Il 13 dicembre 2026 la riconciliazione live read-only ha osservato sette residui, tutti classificati «Differente, SQL autorevole», revisione 2. Nessuna cancellazione eseguita o autorizzata; i sette file restano conservati.
- Search e Compare hanno restituito il messaggio fail-closed durante una manutenzione perché il marker `app/config/portal-writers.pause` era ancora presente. Il proprietario ha chiarito che il marker non era stato ancora rimosso: non è una regressione dei motori Search/Compare e non richiede modifiche ai loro endpoint.
- Nessun deploy o modifica live è stata eseguita dall'assistente. L'installazione v3.7.16 è stata confermata dall'utente.

## Sviluppo corrente

- Branch operativo: `work/v3.7.13`.
- Versione candidata: **v3.7.13**, assemblata nel KIT-RILASCIO cumulativo e con QA CI superata; **non installata**.
- Baseline di partenza: ricostruzione verificata della ROOT consegnata per v3.7.12.
- Stack di laboratorio: Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js viene compilato in output statico; AlterVista non deve richiedere un processo Node persistente. Le letture dati restano same-origin verso API PHP, con fallback PHP durante la migrazione.
- Nessun deploy automatico, DDL, cambio di autorità o modifica alle pagine pubbliche.

- Branch operativo: `work/v3.7.17`.
- Versione candidata: **v3.7.17**, in QA cumulativa; **non installata**.
- Baseline: v3.7.16 confermata in produzione; ROOT di laboratorio ricostruita dal baseline esatto e dal delta v3.7.16.
- Stack di laboratorio: Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js viene compilato in output statico; AlterVista non deve richiedere un processo Node persistente. Le letture dati restano same-origin verso API PHP, con fallback PHP durante la migrazione.
- Nessun deploy automatico, DDL, cambio di autorità o modifica alle pagine pubbliche.

### QA cumulativa della candidata v3.7.17

La candidata aggiunge soltanto il controllo operativo della barriera writer:

- Stato read-only del marker e del lock stabile nel cockpit Admin API & Cache e nella pagina Autorità runtime.
- Rilascio esplicito di `portal-writers.pause` solo da Admin, con CSRF, MFA, password riconfermata, conferma esplicita, lock esclusivo e audit intento/esito.
- Il rilascio rimuove soltanto un marker regolare a collegamento singolo; il file `portal-writer-barrier.lock` e il suo inode sono conservati. Marker symlink, hardlink, directory, lock assente/non sicuro o writer ancora attivi bloccano l'operazione.
- Delta previsto: cinque file sostituiti, zero file aggiunti/rimossi, nessun DDL e nessuna modifica ai template pubblici.
- Test locale del nuovo servizio: 21 asserzioni sintetiche superate; lint PHP mirato superato. Questi test non sostituiscono la QA completa della ROOT.
- GitHub Actions v3.7.17: run [49118346821](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49118346821) e audit cronologia [49118346748](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49118346748), in corso al momento dell'aggiornamento. Nessun kit installabile va usato prima del completamento e della verifica degli artefatti.

### Sicurezza della cronologia Git

Il repository è pubblico su richiesta del proprietario. Il workflow `.github/workflows/secret-history-audit.yml` usa il CLI open-source Gitleaks 8.30.1, checkout a cronologia completa, scansione di tutti i ref e redazione al 100%. Il report caricato come artefatto contiene soltanto metadati (regola, percorso, commit, riga e fingerprint), mai i valori rilevati. Il primo run 49014221669 ha rilevato 24 falsi positivi, tutti hash SHA-256 di integrità nel manifest delle dipendenze (12 righe duplicate tra archivio sorgente e copia estratta). Sono stati aggiunti soltanto i 25 fingerprint esatti in `.gitleaksignore` e un test che verifica sia i digest sia l'assenza di esclusioni generiche. Il secondo run 49014936295 è terminato con successo: zero findings residui dopo le 25 eccezioni puntuali verificate. Il test dell'allowlist, la corrispondenza delle due copie del manifest e i digest SHA-256 sono stati verificati.

## Laboratori Next.js già presenti

- Home offers e contratti di lettura same-origin.
- Snapshot catalogo per categorie e collezioni; filtri locali, ricerca, ordinamento, caricamento progressivo e controllo di scadenza.
- Stato filtri catalogo condivisibile via URL (`q`, `brand`, `sort`, `discount`), ripristino dopo reload, parametri di route preservati e limite pagina non controllabile dal client.
- Schede prodotto responsive nel laboratorio: immagini lazy, prezzo/sconto e informazioni commerciali solo se presenti nello snapshot validato, link marketplace verificati, nessuna marca/prezzo inventati. Toolbar filtri responsive con stati accessibili, ricerca, marca, ordinamento e reset.
- Contratto Product Detail implementato e collegato al nuovo endpoint PHP read-only: identità ASIN, marketplace, offerte verificate, prezzo e sconto dichiarato dalla sorgente. Il perimetro è esplicitamente limitato allo snapshot primario corrente; nessun refresh provider, nessun catalogo globale presunto e nessuna sintesi di storico/coupon/relazioni non persistiti.
- Product Detail Lab ora legge il vero endpoint PHP same-origin. La pagina laboratorio è noindex e non viene integrata nelle pagine pubbliche. Il client non effettua richieste automatiche, usa GET same-origin/no-store, gestisce stati ready/not-found/unavailable e attiva CTA solo per offerte verificate.
- QA Next del commit **2c2d9293**: build Next.js/TypeScript superata; 24 asserzioni contratto Product Detail, 6 client API, 18 browser Product Detail live API, 40 HTTP PHP loopback; inoltre 11 Next App Router, 44 catalogo/render e 72 product rendering browser assertions. Il filtro Marca ha un nome accessibile esplicito e i viewport 390/320 px sono verificati.
- Overlay ROOT v3.7.13 assemblata: due file modificati (manifest release e gate Admin), due nuovi file (servizio Product Detail e API), nessuna modifica alle tabelle o alle autorità MySQL. Il footer Portal/Blog eredita la versione 3.7.13 dal manifest; Search/Compare restano v4.3.16 e Hub v9.4.0.
- Il workflow **v3713-release-qa.yml** ha ricostruito la ROOT v3.7.12 esatta, applicato l'overlay v3.7.13 e superato lint PHP 8.0, test delle autorità MySQL usa-e-getta, Admin/MFA, HTTP su tutte le 749 URL e parità DOM/visual desktop-mobile. Ha quindi creato PATCH ROOT, ROLLBACK ROOT e KIT-RILASCIO Windows/AlterVista con SHA-256. Il pacchetto è pronto per una eventuale installazione, ma non è stato caricato su AlterVista.
- Rendering React ProductCard confrontato con fixture HTML generate da PHP.
- Navigazione Blog React con fallback PHP.
- Rendering statico di categorie e collezioni con confronto byte-per-byte su sette lingue/marketplace.
- I laboratori sono ambienti tecnici isolati, non pagine pubbliche né componenti automaticamente attivati in produzione.

## Versionamento

- Versioni di prodotto semplici e sequenziali: **v3.7.16** installata, **v3.7.17** in sviluppo.
- Non creare sottoversioni o RC visibili per le normali correzioni interne.
- Identificativi di branch, commit, job e fixture sono metadati tecnici, non versioni da mostrare agli utenti.
- Incrementare la versione di prodotto solo per un blocco funzionale completato e collaudato.

## Roadmap prioritaria — chiusura sequenziale

1. **Architettura e infrastruttura** — chiusa per perimetro architetturale.
2. **Persistenza MySQL** — in corso: completare verifica writer effettivi, residui CMS/Newsletter, autorità e retention; preservare i sette residui già riconciliati.
3. **Sicurezza applicativa** — in attesa della chiusura del punto 2.
4. **Backend e CMS nativo** — in attesa della chiusura del punto 3.
5. **API e servizi applicativi** — in attesa della chiusura del punto 4.
6. **Automazione QA e rilasci** — in attesa della chiusura del punto 5 e della verifica live della prossima patch.
7. **Replatform Next.js** — non avviare prima della chiusura dei punti 1–6.
8. **Evoluzione frontend stile DealSeek**.
9. **Catalogo commerciale evoluto**.
10. **Storico prezzi, coupon e funzionalità commerciali aggiuntive**.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, non soltanto homepage e Blog.
- Nessun runtime Node persistente richiesto su AlterVista.
- Nessun CMS esterno aggiuntivo: proseguire con il CMS nativo già previsto.
- Evitare installazioni software sul PC, salvo necessità dimostrata.
- Nessun DDL, cambio di autorità o deploy automatico in produzione.
- Non chiedere all'utente di installare patch intermedie: consegnare una sola patch cumulativa per blocco funzionale.
- Distinguere sempre CI/fixture, QA della ROOT completa e collaudo live.
