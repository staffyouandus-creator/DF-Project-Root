# DealFinder Application Engine — R17

Il motore server-side di produzione resta PHP su AlterVista. La replatform del frontend procede progressivamente con Next.js, React e TypeScript, mantenendo invariati design, contenuti, SEO, URL e comportamenti pubblici.

## Release FRONTEND / BACKEND — convenzione obbligatoria

Ogni report, checkpoint, changelog e pacchetto deve mostrare separatamente release FRONTEND e release BACKEND, con versioni applicative effettive e stato installazione. Riferimento: [Release Versioning](../docs/RELEASE-VERSIONING.md).

## Stato e autorità

- Produzione: PHP 8.4, MySQL 8.0/InnoDB, hosting AlterVista.
- R16: autorità commerciale MySQL preservata.
- R6: configurazioni tecniche MySQL autorevoli sui tre domini.
- R7: CMS MySQL per Partner Tag e personalizzazioni del portale, attivazione live confermata dall'utente.
- R8: repository MySQL dei metadati SEO, attivazione live confermata dall'utente.
- R9/R10: repository Blog e collegamenti applicativi sviluppati e collaudati in laboratorio; nessuna attivazione Blog live è confermata.
- Catalogo creatività personalizzate e credenziali/configurazioni protette: migrazione ancora da completare.
- Non ripetere i cutover R6/R7/R8. Non cancellare file legacy finché ogni dominio non è migrato e verificato.

## Architettura

- **Frontend pubblico:** rendering PHP esistente e componenti React/Next.js progressivi. Nessun redesign; tutte le pagine pubbliche devono mantenere parità funzionale, SEO, URL, accessibilità e resa grafica.
- **Build e tooling:** Next.js App Router, React e TypeScript in CI. I bundle statici verificati possono essere integrati progressivamente; nessun runtime Node persistente è richiesto su AlterVista.
- **Backend:** servizi PHP 8.4 modulari e API HTTP same-origin. Riutilizzare i servizi commerciali, autenticazione, sicurezza, newsletter e cache esistenti.
- **Persistenza:** MySQL/InnoDB autorevole per i domini migrati; repository PDO, transazioni, revisioni, lock, validazione e migrazioni esplicite.
- **Filesystem:** asset statici, codice, file di bootstrap e archivi legacy non ancora migrati. Le copie legacy non sono fonte autorevole per i domini SQL già attivi.

## CMS nativo DealFinder

Il CMS nativo è integrato nell'Admin esistente e gestisce configurazioni strutturate per dominio e campo, con revisioni, storico, validazione, transazioni atomiche e controlli di concorrenza. Non usare un unico JSON indistinto come archivio di configurazioni.

Ogni scheda Admin deve indicare l'autorità effettiva (MySQL o filesystem). Messaggi, conferme, salvataggi, ripristini e diagnostica devono corrispondere al sistema di persistenza realmente utilizzato.

Le credenziali devono essere cifrate; la chiave non deve essere serializzata nei log, nelle risposte API o nei bundle client.

## Replatform e fallback

- Migrare progressivamente categorie, collezioni, schede prodotto, Blog, Search, Compare e le altre pagine.
- Conservare i contratti PHP same-origin e i servizi applicativi.
- Il renderer PHP resta fallback finché il corrispondente componente React non dimostra equivalenza.
- I test su fixture depurata non equivalgono a collaudo con ROOT completa, provider reali, flussi autenticati e runtime AlterVista.
- Nessun output CI viene distribuito automaticamente.

## CI e checkpoint R17.11

Il checkpoint R17.11 è in sviluppo. Il repository Hero Campaigns e il pannello Admin sono stati implementati nella copia locale e applicati al fixture CI esatto dopo R10; PHP lint 7/7 e validazione statica superati. Il test MySQL R11 non è ancora stato eseguito. R10 Blog resta collaudato in laboratorio ma non installato live; Vault Creators e la pagina Blog Next.js effettiva sono ancora da completare. Vedi [R17.11 status](../docs/R17.11-STATUS.md), [R17.11 plan](../docs/R17.11-PLAN.md) e [Release Versioning](../docs/RELEASE-VERSIONING.md).

## CI e checkpoint R17.10

Il branch operativo è work/r17-read-only-engine-lab. La CI R17 run 48513094429 è SUCCESS: 22 asserzioni API PHP, 20 MySQL R17, 23 repository impostazioni Offerte, 55 asserzioni SQL configurazioni, test Blog R10, 26 scenari di navigazione Blog, build Next.js e test browser/HTTP. Gli artefatti ProductCard, Blog e ROOT depurata sono materiali di laboratorio, non deploy. I dettagli e i limiti sono in docs/R17.10-CURRENT-STATUS.md.

La verifica tipografica resta aperta: la fixture CI omette il CSS pubblico e il test non produce alcun esito sui font. Non modificare i font arbitrariamente.

## Sicurezza e rilasci

- Le migrazioni sono esplicite e mai eseguite automaticamente dal traffico web.
- Nessun segreto, token OAuth, lock runtime, cache privata o backup entra nel repository.
- Nessun deploy automatico su AlterVista.
- Una release installabile richiede patch cumulativa, rollback verificato, manifest SHA-256, CRC e ZIP DOS/Windows DEFLATE non ZIP64.
- I documenti R15 descrivono l'architettura storica; lo stato corrente è nel checkpoint R17.10.
