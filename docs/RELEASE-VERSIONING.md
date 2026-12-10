# DealFinder — convenzione release FRONTEND / BACKEND

## Tre livelli distinti

1. Release di piattaforma: identificativo cumulativo comune, oggi R17 R11 in produzione e R17 R12 nella prossima candidata.
2. Release FRONTEND e BACKEND: ogni estensione espone entrambi i campi. Nella stessa distribuzione cumulativa devono coincidere con la release di piattaforma; se un modulo non cambia, è indicato come invariato/carried-forward.
3. Versione applicativa: semver autonomo del motore che implementa il modulo. Non viene alterato per uniformità nominale.

## Versioni applicative autorevoli

- Portale: 3.7.10.6 da app/config/portal.php.
- Search: 4.3.16 da app/config/search.php.
- Compare: 4.3.16, condivisa con Search.
- Hub: 9.4.0 da app/config/site.php.
- Blog, Administration Center, Amazon Forward, CMS, API/Cache, Newsletter, Promotion Studio, Offerte, Categorie e Collezioni ereditano la versione applicativa del motore sorgente.
- Creators API condivide la versione Search.
- Il catalogo estensioni browser eredita la versione applicativa Hub; le versioni publisher dei singoli prodotti restano indipendenti.

La matrice completa delle 20 estensioni first-party è in RELEASE-MATRIX.md.

## Produzione e candidata

- Produzione installata: R17 R11, confermata il 10 dicembre 2026.
- Prossima candidata: R17 R12, che introduce il registro unico e la visualizzazione Admin delle versioni FE/BE.
- R17 R12 non è installata fino al completamento CI, patch/rollback e installazione manuale.

## Registro runtime

app/config/release-manifest.php è metadato di build/deploy, non un'impostazione modificabile dall'Admin. Ogni voce dichiara frontend_release, backend_release, il motore applicativo sorgente e la relazione independent, shared o inherited. DF_AdminSystem deriva i semver reali da portal.php, search.php e site.php e blocca una matrice disallineata.

Il Dashboard e il cockpit mostrano Estensione, release FRONTEND, release BACKEND, versione applicativa effettiva e relazione/componente. Il footer Admin mostra release piattaforma e versione Portale. I report di sviluppo devono continuare a mostrare FRONTEND e BACKEND separatamente.

## Versioni non equivalenti alla release piattaforma

Non cambiare per uniformità versioni di librerie (React 19.2.1), componenti UI (Dynamic Promotion Studio 2.2), schemi (credential schema 3.2, Hub catalog schema 8.3), revisioni dei singoli file JS/CSS o versioni publisher delle estensioni browser.

## Stato di installazione

Usare esclusivamente: installata su AlterVista; candidata di sviluppo; CI superata ma non installabile; PATCH ROOT pronta in attesa di installazione. Non usare "rilasciata" come sinonimo di "CI superata". Nessun deploy automatico, DDL live o cambio autorità senza approvazione esplicita.
