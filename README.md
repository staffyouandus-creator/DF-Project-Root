# DealFinder — laboratorio motore applicativo e replatform

Repository privato per modernizzare il motore applicativo DealFinder e migrare progressivamente il rendering pubblico, preservando integralmente il sito esistente.

## Release separate — obbligatorio

Ogni report e pacchetto mostra sempre FRONTEND e BACKEND separatamente. La convenzione e la baseline verificata sono in [Release Versioning](docs/RELEASE-VERSIONING.md).

## Stato corrente — 10 dicembre 2026

### Produzione AlterVista
- Versione applicativa visualizzata: **v3.7.10.6**.
- R16: autorità commerciale MySQL preservata.
- R6: configurazioni tecniche MySQL autorevoli sui tre domini.
- R7: CMS MySQL per Partner Tag e personalizzazioni del portale, attivazione confermata dall'utente.
- R8: metadati SEO personalizzati MySQL, attivazione confermata dall'utente.
- Le attivazioni R6, R7 e R8 sono state confermate dall'utente il 10 dicembre 2026. Non ripetere cutover o preflight già completati.
- Blog e catalogo delle creatività HERO sono stati attivati dall'utente su MySQL il 10 dicembre 2026; il sito pubblico è stato verificato senza regressioni visibili. Il vault Creators resta da completare.

### Sviluppo
- Branch operativo: work/r17-read-only-engine-lab.
- Release cumulativa installata: **R17 R11** (FRONTEND e BACKEND).
- FRONTEND R17 R11: React ProductCard e Blog article-navigation progressivi; Next.js non è pubblicato come runtime completo su AlterVista.
- BACKEND R17 R11: Blog SQL R10 e Hero Campaign SQL R11 attivati dall'utente; R6/R7/R8/R16 preservate.
- Prossima candidata: **R17 R12**, registro unico release per tutte le estensioni, matrice FE/BE nell'Admin e correzione dei fallback/version markers.
- Vault Creators e migrazione completa della route Blog a Next.js restano da completare.

Per lo stato installato vedere [R17.11 — stato](docs/R17.11-STATUS.md); per la candidata [R17.12 — piano](docs/R17.12-PLAN.md); per la matrice completa [Release Matrix](docs/RELEASE-MATRIX.md) e [Release Versioning](docs/RELEASE-VERSIONING.md).

## Architettura e direzione
- Hosting di produzione: AlterVista, PHP 8.4 e MySQL/InnoDB.
- Frontend: Next.js App Router, React e TypeScript nel toolchain di build/CI; rendering statico e componenti progressivi, con API PHP same-origin e fallback PHP.
- Nessun runtime Node.js persistente richiesto su AlterVista.
- MySQL è fonte autorevole per i domini già migrati; il CMS nativo DealFinder deve estendere la stessa disciplina a tutte le configurazioni e registrazioni amministrative.
- Non installare un secondo backend CMS esterno nell'attuale hosting: mantenere il CMS nativo integrato nell'Admin esistente.

## Direttive vincolanti
- Preservare grafica, UX, contenuti, SEO, URL, accessibilità, responsive e interazioni di **tutte** le pagine pubbliche: homepage, Search, Compare, Blog, Hub, categorie, collezioni, offerte, schede prodotto e tutte le lingue/marketplace.
- La replatform è progressiva: non congelare il frontend, ma non ridisegnarlo. Sostituire un componente solo dopo aver dimostrato parità; mantenere il renderer PHP come fallback.
- Sviluppare frontend e backend in parallelo; evitare refactoring fine a sé stesso e tranche preparatorie.
- Nessuna modifica live, DDL, cambio di autorità o cancellazione di copie legacy senza backup, necessità dimostrata e approvazione esplicita.
- Nessun deploy automatico. Il benestare allo sviluppo vale fino alla preparazione di una patch cumulativa installabile, non al caricamento sul server.
- Ogni release installabile deve includere PATCH ROOT, ROLLBACK ROOT, supporto separato non installabile, manifest SHA-256 e QA.
- ZIP compatibile con Windows/AlterVista: DOS/Windows, DEFLATE, directory esplicite, percorsi relativi, non ZIP64, CRC e SHA-256 verificati.
- Nessun software PC o costo aggiuntivo come requisito.

## Documentazione
I documenti R15 descrivono fasi storiche e non rappresentano più lo stato corrente delle autorità live. Per lo stato operativo usare il checkpoint R17.10 e le conferme R6/R7/R8 sopra riportate.
