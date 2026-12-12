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
- Versione applicativa candidata: **v3.7.13**, ancora in sviluppo e **non installata**.
- Baseline di partenza: ricostruzione verificata della ROOT consegnata per v3.7.12.
- Stack di laboratorio: Next.js 16.5.1, React 19.2.1 e TypeScript 5.9.3.
- Next.js viene compilato in output statico; AlterVista non deve richiedere un processo Node persistente. Le letture dati restano same-origin verso API PHP, con fallback PHP durante la migrazione.
- Nessun deploy automatico, DDL, cambio di autorità o modifica alle pagine pubbliche.

### QA completa della baseline

Workflow GitHub Actions **48967105563**, tentativo 2: tutti e cinque i job completati con successo. La pubblicazione del repository ha permesso di assegnare runner standard gratuiti ai job prima non avviati.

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
- Contratto Product Detail implementato e collegato al nuovo endpoint PHP read-only: identità ASIN, marketplace, offerte verificate, prezzo e sconto dichiarato dalla sorgente. Il perimetro è esplicitamente limitato allo snapshot primario corrente; nessun refresh provider, nessun catalogo globale presunto e nessuna sintesi di storico/coupon/relazioni non persistiti.
- Product Detail Lab ora legge il vero endpoint PHP same-origin. La pagina laboratorio è noindex e non viene integrata nelle pagine pubbliche. Il client non effettua richieste automatiche, usa GET same-origin/no-store, gestisce stati ready/not-found/unavailable e attiva CTA solo per offerte verificate.
- QA Next del commit **2c2d9293**: build Next.js/TypeScript superata; 24 asserzioni contratto Product Detail, 6 client API, 18 browser Product Detail live API, 40 HTTP PHP loopback; inoltre 11 Next App Router, 44 catalogo/render e 72 product rendering browser assertions. Il filtro Marca ha un nome accessibile esplicito e i viewport 390/320 px sono verificati.
- La nuova overlay ROOT v3.7.13 è in preparazione: due file modificati (manifest release e gate Admin), due nuovi file (servizio Product Detail e API), nessuna modifica alle tabelle o alle autorità MySQL. Il footer Portal/Blog eredita la versione 3.7.13 dal manifest; Search/Compare restano v4.3.16 e Hub v9.4.0.
- Il workflow dedicato **v3713-release-qa.yml** ricostruisce la ROOT v3.7.12 esatta, applica l'overlay v3.7.13, esegue lint PHP 8.0, test delle autorità MySQL usa-e-getta, Admin/MFA, HTTP su tutte le 749 URL e parità DOM/visual desktop-mobile. Solo dopo il successo completo crea PATCH ROOT, ROLLBACK ROOT e KIT-RILASCIO Windows/AlterVista con SHA-256. Non è ancora una release installabile e non è stata eseguita alcuna operazione su AlterVista.
- Il precedente run **48967105563** ha completato con successo il pacchetto KIT-VERIFICA v3.7.12 dopo la riassegnazione del runner; resta distinto dal futuro KIT-RILASCIO v3.7.13.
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
