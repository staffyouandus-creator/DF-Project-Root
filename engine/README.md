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
- R10/R11: repository Blog e catalogo HERO attivati dall'utente su MySQL in produzione il 10 dicembre 2026; preflight ripetuti e pagine pubbliche verificate.
- Partner Tag/Personalizzazione R7, SEO R8 e configurazioni tecniche R6 restano autorevoli; R16 commerciale preservata.
- R17 R12 aggiunge la candidata Creators Vault AES-256-GCM con schema SQL separato, preflight Admin e cutover esplicito; non è attiva finché l'utente non importa lo schema e conferma la transizione.
- La chiave vault deriva via HKDF-SHA256 dal segreto privato in admin.local.php; backup obbligatorio e rotazione solo con ricifratura.
- Non ripetere i cutover R6/R7/R8/R10/R11. Non cancellare file legacy finché ogni dominio non è migrato e verificato.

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

## Release installata e candidata

R17 R11 è installata su AlterVista: Blog SQL R10 e Hero Campaign SQL R11 sono stati attivati dall'utente e verificati live. La candidata R17 R12 allinea tutte le estensioni con un registro FE/BE e stato RC, aggiorna la visualizzazione Admin e aggiunge il vault Creators con DDL separato e attivazione esplicita. Non esegue DDL o cambi di autorità automaticamente. Vedi [R17.11 status](../docs/R17.11-STATUS.md), [R17.12 plan](../docs/R17.12-PLAN.md), [Release Matrix](../docs/RELEASE-MATRIX.md) e [Release Versioning](../docs/RELEASE-VERSIONING.md).

## CI e checkpoint R17.10

Il branch operativo è work/r17-read-only-engine-lab. La CI R17 run 48513094429 è SUCCESS: 22 asserzioni API PHP, 20 MySQL R17, 23 repository impostazioni Offerte, 55 asserzioni SQL configurazioni, test Blog R10, 26 scenari di navigazione Blog, build Next.js e test browser/HTTP. Gli artefatti ProductCard, Blog e ROOT depurata sono materiali di laboratorio, non deploy. I dettagli e i limiti sono in docs/R17.10-CURRENT-STATUS.md.

La verifica tipografica globale resta aperta: il fixture CI non sostituisce un confronto computed-style completo del sito live. Non modificare i font arbitrariamente.

## Sicurezza e rilasci

- Le migrazioni sono esplicite e mai eseguite automaticamente dal traffico web.
- Nessun segreto, token OAuth, lock runtime, cache privata o backup entra nel repository.
- Nessun deploy automatico su AlterVista.
- Una release installabile richiede patch cumulativa, rollback verificato, manifest SHA-256, CRC e ZIP DOS/Windows DEFLATE non ZIP64.
- I documenti R15 descrivono l'architettura storica; lo stato corrente è nel checkpoint R17.10.
