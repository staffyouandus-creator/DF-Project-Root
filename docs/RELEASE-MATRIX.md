# DealFinder — matrice release di tutte le estensioni

**Produzione verificata:** R17 R11 (10 dicembre 2026).  
**Prossima candidata cumulativa:** R17 R12 — Release Candidate.  
Ogni estensione first-party espone sempre una release FRONTEND e una BACKEND. La release di piattaforma espone anche lo stato del ciclo di vita (Development, Alpha, Beta, Release Candidate o Stable); le estensioni ereditate non duplicano lo stato dell'applicazione padre. Nella stessa distribuzione cumulativa entrambe condividono l'identificativo piattaforma; la versione applicativa resta autonoma, condivisa o ereditata.

| Estensione / modulo | FRONTEND installato → candidato | BACKEND installato → candidato | Versione applicativa effettiva | Relazione / nota |
|---|---|---|---|---|
| Portale | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Autonoma |
| Search | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 4.3.16 | Autonoma |
| Compare | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 4.3.16 | Condivisa con Search |
| Hub | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 9.4.0 | Autonoma |
| Blog | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; PHP SSR + navigazione React |
| Administration Center | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; R12 espone la matrice FE/BE |
| Amazon Forward | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale |
| CMS Partner Tag | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; MySQL autorevole |
| CMS Personalizzazione | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; MySQL autorevole |
| CMS Metadati SEO | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; MySQL autorevole |
| CMS Catalogo HERO | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; media su filesystem |
| API & Cache | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; persistenza per dominio |
| Newsletter | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; connessione dati privata |
| Creators API e credenziali | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 4.3.16 | Condivisa con Search; R12 aggiunge vault SQL AES-256-GCM, ancora da attivare |
| Dynamic Promotion Studio | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; UI component 2.2 non è release piattaforma |
| Offerte e catalogo | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale |
| Categorie e Collezioni | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | Eredita Portale; PHP e React progressivo |
| React ProductCard | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | React 19.2.1 è versione libreria |
| React Blog Navigation | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 3.7.10.6 | React island R17 R11; payload PHP |
| Hub — catalogo estensioni browser | R17 R11 → R17 R12 | R17 R11 → R17 R12 | 9.4.0 | Eredita Hub; schema catalogo 8.3; versioni publisher non riscritte |

## Semver applicativi: fonte autorevole

| Registro | Versione | Ambito |
|---|---:|---|
| app/config/portal.php | 3.7.10.6 | Portale e moduli ereditati |
| app/config/search.php | 4.3.16 | Search e Compare |
| app/config/site.php | 9.4.0 | Hub |

R12 non modifica questi tre numeri: allinea il release envelope FRONTEND/BACKEND e corregge i fallback incoerenti. Non si falsificano versioni applicative indipendenti per ottenere lo stesso numero.

## Versioni non equivalenti alla release piattaforma

- React 19.2.1: versione della libreria.
- Dynamic Promotion Studio 2.2: versione del componente UI.
- Credential schema 3.2: versione del formato credenziali.
- Hub catalog schema 8.3: versione dello schema dati del catalogo.
- store-media-v9.1.0.js e altri nomi file: revisioni asset.
- Le versioni publisher delle estensioni Chrome/Edge/Firefox: versioni dei rispettivi prodotti, non della piattaforma DealFinder.

## Stato persistenza

R17 R11 ha confermato live MySQL autorevole per Partner Tag, Personalizzazione, SEO, Blog e catalogo HERO; l'autorità commerciale R16 e le configurazioni tecniche R6 restano preservate. I preflight Blog/HERO mostravano 0 record nei rispettivi archivi, senza indicare che il Blog pubblico fosse vuoto: l'utente ha verificato 49 articoli e 6 pagine visibili. R12 introduce il vault Creators come candidato installabile, con schema SQL separato e attivazione esplicita. Fino alla migrazione l'autorità resta sui file legacy; la chiave derivata resta privata e va inclusa nei backup.

## Registro runtime R12

La candidata R17 R12 aggiunge app/config/release-manifest.php. L'Admin Dashboard e il cockpit leggono il registro e mostrano, per ciascuna estensione, FRONTEND, BACKEND, versione applicativa e relazione autonoma/condivisa/ereditata. La CI fallisce se anche una sola estensione ha FE o BE diverso dalla release di piattaforma.
