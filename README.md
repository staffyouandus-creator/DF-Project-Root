# DealFinder — motore applicativo e replatform

Repository privato per modernizzare il motore applicativo DealFinder e migrare progressivamente il rendering pubblico, preservando integralmente il sito esistente.

Ultimo aggiornamento: **12 dicembre 2026**.

## Produzione AlterVista

- Baseline di produzione confermata dall'utente: **Portale v3.7.12**.
- Riepilogo versioni Admin verificato via HTTP: Portal **v3.7.12**, Blog **v3.7.12**, Search **v4.3.16**, Compare **v4.3.16**, Hub **v9.4.0**.
- Le autorità MySQL già consolidate (configurazioni, SEO, Blog, campagne HERO, stati e dati commerciali) devono essere riutilizzate: non ripetere cutover o migrazioni già completate.
- La produzione non è stata modificata dalle attività di questa branch.

## Sviluppo corrente

- Branch operativo: `work/v3.7.13`.
- Versione applicativa candidata: **v3.7.13**, ancora in sviluppo e **non installata**.
- Baseline di partenza: ricostruzione verificata della ROOT consegnata per v3.7.12.
- Stack di laboratorio: Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js viene compilato in output statico; AlterVista non deve richiedere un processo Node persistente. Le letture dati restano same-origin verso API PHP, con fallback PHP durante la migrazione.
- Nessun deploy automatico, DDL, cambio di autorità o modifica alle pagine pubbliche.

### QA completa della baseline

Workflow GitHub Actions **48948023401**: tutti e cinque i job completati con successo.

- ROOT: 10 file modificati, 3 aggiunti, 0 rimossi; 1.506 file originali byte-identici.
- Sintassi PHP 8.0: 513/513.
- HTTP e sitemap: 749/749 URL.
- Parità browser desktop/mobile: 18/18 confronti.
- Autorità runtime: integrazione, preflight SQL, autenticazione Admin/MFA, riconciliazione MySQL e rollback su fixture isolate.
- Next.js: build TypeScript e test dei contratti, API catalogo, rendering, navigazione Blog e ProductCard.
- Catalogo: 37 test di proiezione/freschezza e 31 test browser.
- Il parametro di versione dei CSS Portal e Blog viene normalizzato solo nei punti esplicitamente autorizzati; il resto del contenuto e del DOM resta confrontato.

**Attenzione ai pacchetti:** l'artefatto `DealFinder-v3.7.12-kit-verifica-NON-INSTALLARE` è un pacchetto di verifica/ricostruzione. Non è la patch installabile v3.7.13 e non deve essere caricato su AlterVista. La release v3.7.13 sarà consegnata soltanto dopo la QA della patch cumulativa, con ZIP compatibile Windows/AlterVista, PATCH ROOT, ROLLBACK ROOT e manifest SHA-256.

## Laboratori Next.js già presenti

- Home offers e contratti di lettura same-origin.
- Snapshot catalogo per categorie e collezioni; filtri locali, ricerca, ordinamento, caricamento progressivo e controllo di scadenza.
- Stato filtri catalogo condivisibile via URL (`q`, `brand`, `sort`, `discount`), ripristino dopo reload, parametri di route preservati e limite pagina non controllabile dal client.
- Schede prodotto responsive nel laboratorio: immagini lazy, prezzo/sconto e informazioni commerciali solo se presenti nello snapshot validato, link marketplace verificati, nessuna marca/prezzo inventati. Toolbar filtri responsive con stati accessibili, ricerca, marca, ordinamento e reset.
- Contratto Product Detail aggiunto: identità canonica separata dalle offerte per marketplace, storico prezzi, coupon e prodotti correlati. Il decoder rifiuta domini non canonici, valuta/currency errate, sconti senza prezzo di riferimento, timestamp incoerenti, duplicati e coupon scaduti/non verificati. **22 asserzioni locali superate** con TypeScript strict e Node 22. Il path API è solo il contratto previsto: endpoint PHP e pagina pubblica non sono ancora implementati.
- Laboratorio Next `product-detail-lab`: scheda sintetica con identità prodotto, offerte verificate/non verificate, storico prezzi, coupon e prodotti correlati. Il CTA resta disabilitato per offerte non verificate. Fixture sintetica, nessun endpoint live e nessuna integrazione nelle pagine pubbliche. Il contratto e la pagina sono stati sottoposti a type-check locale; il build Next completo resta da eseguire in CI.
- QA del commit 80bc8a2: Next build, 12 test URL-state, 37 proiezione/freschezza, 39 catalogo/browser, 72 rendering prodotto e altre suite R17 completate con successo.
- QA ROOT/SQL più recente con artefatti completi: run **48967105563**, commit **33afa982**. I job `integration`, `next-contract`, `full-root (runtime-authorities)` e `full-root (public-parity)` hanno completato i test con successo; il solo `package-verification` non è stato assegnato a un runner, quindi il run complessivo è fallito e non ha prodotto un kit verificato. Evidenze: 513/513 PHP 8.0; 749/749 URL HTTP; 18/18 confronti browser; sitemap 749/749; 83 asserzioni di transizione SQL/rollback; 21 controlli Admin/MFA. Tutte le prove ROOT sono su fixture isolate e non certificano la produzione live.
- Confronto Git del commit **33afa982** con la revisione UI **5836ea6**: solo quattro file README/CSS/TSX/browser-test modificati; nessun file ROOT, PHP, SQL o Admin cambiato. La QA ROOT del 33afa982 resta quindi valida per il medesimo sorgente ROOT v3.7.12, non per una nuova ROOT v3.7.13.
- QA Next: l'ultima esecuzione completa riuscita è il commit **80bc8a2**. La toolbar CSS e le nuove asserzioni browser per 390/320 px sono successive e **non ancora collaudate**. I job Next delle run 48968524768, 48969845959 e 48970422653 sono terminati prima dell'avvio: `runner_id=0`, zero step e nessun log. I test Product Detail (22 asserzioni di contratto e browser QA di offerte/coupon/layout mobile) sono inclusi nella pipeline, ma non hanno ancora un esito CI. Anche la run più recente **48970795383** è terminata con `runner_id=0` e zero step: non ha eseguito il codice. Il build Next completo e il browser test del nuovo laboratorio restano da eseguire quando i runner saranno assegnati. Non considerarli errori del codice né test superati.
- Per evitare saturazione dei runner, la CI è stata separata: la QA Next parte solo con modifiche a `engine/next`, `engine/contracts`, test e dipendenze; la QA ROOT parte con modifiche a ROOT, patch, migrazioni o harness condiviso. Entrambe usano concurrency per la branch e la matrice ROOT è serializzata.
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

1. **Chiudere la persistenza e l'inventario delle autorità:** verificare eventuali residui di configurazioni Admin, stati operativi, contatori, snapshot, lock metadata, recovery e audit; MySQL resta la fonte autorevole. Distinguere i lock OS effimeri dai dati persistenti e non migrare alla cieca file che devono restare lock di sistema.
2. **Completare CMS nativo e Newsletter**, evitando duplicazioni di contenuti, configurazioni e fallback silenziosi.
3. **Completare l'integrazione sicura del vault Creators:** chiave esterna al database, importazione esplicita, MFA, audit redatto e nessuna esposizione dei segreti. La CI usa ambienti isolati; non implica una migrazione dell'autorità di produzione.
4. **Proseguire la replatform Next.js App Router, React e TypeScript**, in output statico e per blocchi riutilizzabili: catalogo, categorie/collezioni, schede prodotto, Blog, Search, Compare e homepage. API PHP same-origin e fallback PHP restano disponibili durante la transizione.
5. **Promuovere le pagine solo dopo parità completa:** URL, HTML/DOM, grafica desktop/mobile, lingue, SEO, metadati, link, interazioni, accessibilità e prestazioni. Migrazione reversibile pagina per pagina.
6. **Rilascio unico cumulativo:** patch ROOT, rollback ROOT, manifest SHA-256, ZIP compatibile AlterVista/Windows, test installazione e istruzioni essenziali.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, non soltanto homepage e Blog.
- Nessun runtime Node persistente richiesto su AlterVista.
- Nessun CMS esterno aggiuntivo: proseguire con il CMS nativo già previsto.
- Evitare installazioni software sul PC, salvo necessità dimostrata.
- Nessun DDL, cambio di autorità o deploy automatico in produzione.
- Non chiedere all'utente di installare patch intermedie: consegnare una sola patch cumulativa per blocco funzionale.
- Distinguere sempre CI/fixture, QA della ROOT completa e collaudo live.
