# DealFinder — motore applicativo e replatform

Repository pubblico, reso tale su richiesta del proprietario, per modernizzare il motore applicativo DealFinder e migrare progressivamente il rendering pubblico preservando integralmente il sito esistente. Non inserire credenziali, segreti, configurazioni private, cache, lock o backup di produzione.

Ultimo aggiornamento: **12 dicembre 2026**.

## Produzione AlterVista

- Baseline di produzione confermata dall'utente: **Portale v3.7.12**.
- Riepilogo versioni Admin verificato via HTTP: Portal **v3.7.12**, Blog **v3.7.12**, Search **v4.3.16**, Compare **v4.3.16**, Hub **v9.4.0**.
- Le autorità MySQL già consolidate (configurazioni, SEO, Blog, campagne HERO, stati e dati commerciali) devono essere riutilizzate: non ripetere cutover o migrazioni già completate.
- La produzione non è stata modificata dalle attività di questa branch.

## Sviluppo corrente

- Branch operativo: `work/v3.7.13`.
- Versione candidata: **v3.7.13**, assemblata nel KIT-RILASCIO cumulativo e con QA CI superata; **non installata**.
- Baseline di partenza: ricostruzione verificata della ROOT consegnata per v3.7.12.
- Stack di laboratorio: Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js viene compilato in output statico; AlterVista non deve richiedere un processo Node persistente. Le letture dati restano same-origin verso API PHP, con fallback PHP durante la migrazione.
- Nessun deploy automatico, DDL, cambio di autorità o modifica alle pagine pubbliche.

### QA completa della candidata v3.7.13

Le due esecuzioni GitHub Actions sul commit `bdc4f81d54a62044d358b852e4f5c11f9caeee2d` sono terminate con successo:

- [Full ROOT, MySQL e release QA — run 49009224818](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49009224818).
- [Sviluppo, regressione v3.7.12 e Next.js QA — run 49009224838](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49009224838).

Risultati verificati in ambienti isolati:

- ROOT v3.7.12 ricostruita: 1.519 file / 513 PHP; ROOT candidata: 1.522 file / 516 PHP.
- PHP 8.0 lint: 516/516.
- Regressione autorità runtime MySQL: 83 asserzioni su database usa-e-getta.
- Admin login, MFA/TOTP e manutenzione read-only: 21 controlli.
- HTTP e sitemap: 749/749 URL.
- Parità DOM/visual desktop-mobile: 18/18; 12 screenshot pixel-identici e gli altri entro le tolleranze dichiarate.
- Product Detail: 24 asserzioni contratto, 6 client API, 18 browser con API e 40 HTTP PHP loopback.
- Build Next.js/TypeScript e contratti: superati nei job obbligatori.

I risultati CI non sono un collaudo live AlterVista: la pipeline dichiara database sintetico, nessuna certificazione live e nessun deploy.

**Inventario persistenze:** 388 sorgenti PHP first-party analizzati nella ROOT esatta; 75 contengono indicatori di scrittura. Il report redatto rileva 129 righe con mutazioni file, 55 aperture file, 83 indicatori di lock, 122 transazioni SQL e 141 mutazioni SQL. Sono riferimenti per il censimento dei writer, non prova di copertura o autorità MySQL. Nessuna configurazione privata, token o payload runtime è stato letto.

**Stato del KIT-RILASCIO:** la candidata v3.7.13 è in aggiornamento cumulativo. Il delta precedente (Product Detail) è stato ampliato con l'isolamento della chiave Creators Vault; la nuova PATCH ROOT avrà sei sostituzioni e tre aggiunte, con rollback corrispondente. Non installare il vecchio kit finché la nuova QA e il nuovo KIT-RILASCIO non sono confermati. Il manifest non prevede DDL, migrazioni, cambi di autorità o file SQL da eseguire. Il pacchetto è una candidata installabile, ma non risulta installata: la produzione resta v3.7.12.

Il precedente artefatto `DealFinder-v3.7.12-kit-verifica-NON-INSTALLARE` resta un pacchetto di verifica/ricostruzione e non deve essere caricato su AlterVista.

### Sicurezza della cronologia Git

Il repository è pubblico su richiesta del proprietario. Il workflow `.github/workflows/secret-history-audit.yml` usa il CLI open-source Gitleaks 8.30.1, checkout a cronologia completa, scansione di tutti i ref e redazione al 100%. Il report caricato come artefatto contiene soltanto metadati (regola, percorso, commit, riga e fingerprint), mai i valori rilevati. Il primo run 49014221669 ha rilevato 24 falsi positivi, tutti hash SHA-256 di integrità nel manifest delle dipendenze (12 righe duplicate tra archivio sorgente e copia estratta). Sono stati aggiunti soltanto i 24 fingerprint esatti in `.gitleaksignore` e un test che verifica sia i digest sia l'assenza di esclusioni generiche. Il secondo run 49014936295 è terminato con successo: zero findings residui dopo le 24 eccezioni puntuali verificate. Il test dell'allowlist, la corrispondenza delle due copie del manifest e i digest SHA-256 sono stati verificati.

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

- Versioni di prodotto semplici e sequenziali: **v3.7.12** installata, **v3.7.13** in sviluppo.
- Non creare sottoversioni o RC visibili per le normali correzioni interne.
- Identificativi di branch, commit, job e fixture sono metadati tecnici, non versioni da mostrare agli utenti.
- Incrementare la versione di prodotto solo per un blocco funzionale completato e collaudato.

## Roadmap prioritaria

1. **Chiudere la ricognizione delle persistenze:** usare la classificazione `docs/PERSISTENCE-AUTHORITY-CLASSIFICATION.md`; verificare i writer effettivi e distinguere fallback, repliche, lock, temporanei e media. Non ripetere i cutover R6/R7/R8/R10/R11/R16 né la promozione runtime/token/discovery già confermata.
2. **Verificare la sicurezza dell'intera cronologia Git:** attendere e valutare l'audit Gitleaks su tutti i ref. Eventuali findings richiedono rotazione delle credenziali reali e una decisione separata prima di qualsiasi riscrittura della cronologia pubblica.
3. **Verificare i residui CMS e Newsletter**, riutilizzando le autorità R7/R10 e le tabelle `df_newsletter_*` già esistenti; non ricreare tabelle né migrare di nuovo i domini già attivi.
4. **Completare l'attivazione sicura del vault Creators:** la candidata introduce la chiave AES-256-GCM dedicata, separata dal TOTP e dalle credenziali DB; lo schema e l'autorità MySQL restano inattivi finché non saranno approvati chiave esterna, migrazione manuale, MFA e preflight. La CI usa ambienti isolati; non implica una migrazione dell'autorità di produzione.
5. **Proseguire la replatform Next.js App Router, React e TypeScript**, in output statico e per blocchi riutilizzabili: catalogo, categorie/collezioni, schede prodotto, Blog, Search, Compare e homepage. API PHP same-origin e fallback PHP restano disponibili durante la transizione.
6. **Promuovere le pagine solo dopo parità completa:** URL, HTML/DOM, grafica desktop/mobile, lingue, SEO, metadati, link, interazioni, accessibilità e prestazioni. Migrazione reversibile pagina per pagina.
7. **Rilascio unico cumulativo:** patch ROOT, rollback ROOT, manifest SHA-256, ZIP compatibile AlterVista/Windows, test installazione e istruzioni essenziali.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, non soltanto homepage e Blog.
- Nessun runtime Node persistente richiesto su AlterVista.
- Nessun CMS esterno aggiuntivo: proseguire con il CMS nativo già previsto.
- Evitare installazioni software sul PC, salvo necessità dimostrata.
- Nessun DDL, cambio di autorità o deploy automatico in produzione.
- Non chiedere all'utente di installare patch intermedie: consegnare una sola patch cumulativa per blocco funzionale.
- Distinguere sempre CI/fixture, QA della ROOT completa e collaudo live.
