# DealFinder — quadro unico della versione

**Produzione installata:** v3.7.12.  
**Candidata in sviluppo:** v3.7.13, non installata e non ancora rilasciata.

## Un solo prodotto, una sola release

Portale, Search, Compare, Hub, Blog, Administration Center, Amazon Forward, CMS, API/Cache, Newsletter, Creators, Promotion Studio, Offerte, Categorie/Collezioni e componenti React fanno parte di DealFinder e seguono una sola versione applicativa del prodotto.

- Non creare sottoversioni, RC visibili o release autonome per le normali correzioni interne.
- Incrementare la versione di prodotto solo quando un blocco funzionale cumulativo è completato e collaudato.
- I branch, i commit, i job CI, gli schemi e le versioni delle librerie sono metadati tecnici, non versioni di prodotto.
- La prossima versione stabile sarà v3.7.13 solo dopo il completamento delle verifiche e il rilascio installabile.

## Inventario delle applicazioni nel cockpit Admin

Il cockpit mantiene lo specchietto richiesto con le versioni effettivamente installate delle cinque applicazioni. Queste sono informazioni di inventario/compatibilità, non release autonome del prodotto.

| Applicazione | Versione installata |
|---|---:|
| Portal | v3.7.12 |
| Blog | v3.7.12 |
| Search | v4.3.16 |
| Compare | v4.3.16 |
| Hub | v9.4.0 |

La tabella va aggiornata leggendo le fonti di versione effettive del runtime; non duplicare numeri in configurazioni parallele né dedurli dal numero della release DealFinder.

## Impostazioni e autorità già consolidate

Preservare le autorità MySQL già migrate e verificate per configurazioni, SEO, Blog, campagne HERO, stati e dati commerciali, secondo le rispettive decisioni e i test già completati. Non ripetere migrazioni, DDL, cutover o reset di tabelle già consolidati.

I residui non ancora coperti vanno inventariati e classificati prima di ogni intervento. Distinguere dati persistenti da lock OS, sessioni e altri artefatti effimeri. Nessuna cancellazione automatica o modifica di autorità è implicita in questa release.

## Sviluppo v3.7.13

- Branch di lavoro: `work/v3.7.13`.
- Next.js App Router, React e TypeScript in output statico.
- API PHP same-origin e fallback PHP durante la migrazione.
- Laboratorio catalogo: snapshot primario, filtri locali, ricerca, ordinamento, caricamento progressivo, scadenza, stato URL condivisibile e ripristino dopo reload.
- Schede prodotto con dati commerciali e link soltanto se verificati.
- I laboratori Next sono ambienti tecnici isolati: non sono pagine pubbliche e non vengono attivati automaticamente in produzione.
- AlterVista resta invariato; nessun runtime Node persistente è richiesto.

## QA e rilascio

La QA della ROOT v3.7.12 e quella dei componenti Next sono gate distinti. I risultati di fixture/CI non equivalgono a un collaudo live.

La v3.7.13 sarà consegnata solo con:
1. parità completa delle pagine pubbliche interessate: URL, HTML/DOM, grafica desktop/mobile, lingue, SEO, metadati, link, interazioni e accessibilità;
2. test PHP compatibile con il runtime AlterVista, contratti/API, MySQL, autenticazione, rollback e browser;
3. PATCH ROOT cumulativa realmente installabile;
4. ROLLBACK ROOT corrispondente;
5. manifest SHA-256 e ZIP Windows/AlterVista verificato;
6. istruzioni essenziali di preflight, installazione e post-check.

I pacchetti di laboratorio, gli export Next, i bundle React e i kit con dicitura `NON-INSTALLARE` non devono essere caricati sul server.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, non soltanto homepage e Blog.
- Nessun deploy automatico, DDL, cambio di autorità o cancellazione live.
- Nessuna installazione di software sul PC salvo necessità dimostrata.
- Una sola patch cumulativa per blocco funzionale, non patch intermedie da installare.
