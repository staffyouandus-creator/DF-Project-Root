# DealFinder — quadro unico della versione

**Produzione installata:** v3.7.12, confermata funzionante dall'utente.  
**Candidata installabile:** v3.7.13, KIT-RILASCIO generato e QA CI superata; non installata.

## Un solo prodotto, una sola release

Portale, Search, Compare, Hub, Blog, Administration Center, Amazon Forward, CMS, API/Cache, Newsletter, Creators, Promotion Studio, Offerte, Categorie/Collezioni e componenti React fanno parte di DealFinder e seguono una sola versione applicativa del prodotto.

- Versione pubblica a tre segmenti: v3.7.12, v3.7.13, v3.7.14…
- Non creare sottoversioni, RC visibili o release autonome per le normali correzioni interne.
- Branch, commit, job CI, fixture, schemi e versioni librerie sono metadati tecnici, non versioni del prodotto.
- Incrementare la versione soltanto quando un blocco funzionale cumulativo è completato e collaudato.
- Una candidata può ricevere commit e rebuild interni senza generare un nuovo numero di prodotto.
- La produzione resta alla versione effettivamente installata e confermata dall'utente.

## Inventario applicazioni nel cockpit Admin

Le versioni delle cinque applicazioni sono dati di inventario/compatibilità, non release autonome DealFinder.

| Applicazione | Produzione v3.7.12 | Candidata v3.7.13 |
|---|---:|---:|
| Portal | v3.7.12 | v3.7.13 |
| Blog | v3.7.12 | v3.7.13 |
| Search | v4.3.16 | v4.3.16 |
| Compare | v4.3.16 | v4.3.16 |
| Hub | v9.4.0 | v9.4.0 |

La UI Admin deve leggere le fonti effettive del runtime; non duplicare numeri in configurazioni parallele né dedurli dal numero della release DealFinder.

## Candidata v3.7.13

- Branch: work/v3.7.13.
- Baseline ricostruita: ROOT v3.7.12 esatta, 1.519 file e 513 PHP.
- ROOT candidata: 1.521 file e 515 PHP.
- Delta: due file sostituiti e due aggiunti; nessuna eliminazione.
- Aggiunte: endpoint read-only Product Detail e servizio di query sullo snapshot MySQL primario.
- Nessun DDL, migrazione, cambio di autorità o file SQL da eseguire.
- Il laboratorio Next.js non viene inserito nella ROOT pubblica.
- Nessun deploy o test live AlterVista eseguito dalla CI.

## QA e KIT-RILASCIO

Workflow completati con successo sul commit 2b84ac15a29a9e3e8c41f21db4b2babc9428be43:

- Full ROOT/MySQL/release QA: run 48997877030.
- Sviluppo/integrazione: run 48997877040.
- PHP 8.0 lint: 515/515.
- Autorità runtime su MySQL usa-e-getta: 83 asserzioni.
- Admin login/MFA/TOTP: 21 controlli.
- Sitemap HTTP: 749/749.
- Parità DOM/visual desktop-mobile: 18/18.
- Product Detail: 24 contratto, 6 client API, 18 browser API, 40 PHP loopback.

Il KIT-RILASCIO contiene PATCH ROOT, ROLLBACK ROOT, manifest SHA-256 e report QA. I test su fixture non equivalgono a un collaudo live. La candidata è installabile ma non installata; non caricarla senza decisione esplicita dell'utente.

## Architettura e persistenze

Preservare le autorità MySQL già migrate e verificate per configurazioni, SEO, Blog, campagne HERO, stati e dati commerciali. Non ripetere migrazioni, DDL, cutover o reset già consolidati.

Il successivo inventario statico della ROOT è read-only e limitato al codice PHP first-party: individua domini e indicatori di scrittura senza leggere configurazioni private, token, cache o payload runtime. Il suo risultato non prova writer coverage, schema o autorità live. Ogni dominio residuo richiede censimento di tutti i reader/writer, test su MySQL usa-e-getta e gate separato prima di qualsiasi DDL/cutover live.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, URL, SEO, lingue, affiliazioni e interazioni.
- Next.js App Router, React e TypeScript in output statico CI; API PHP same-origin e fallback PHP durante la migrazione.
- Nessun runtime Node persistente su AlterVista.
- CMS nativo DealFinder; nessun CMS esterno obbligatorio o nuovo costo.
- Nessun deploy automatico, DDL, cambio di autorità o cancellazione live.
- Una patch cumulativa per blocco funzionale, con rollback, manifest e ZIP Windows/AlterVista DEFLATE senza ZIP64.
