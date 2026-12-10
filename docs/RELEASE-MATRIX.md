# DealFinder — matrice delle release delle estensioni

**Produzione verificata:** R17 R11 · Portale v3.7.10.6.  
**Candidata cumulativa:** R17 R12 RC1 · non installata.  
**Obiettivo stabile:** R17 R12 · Portale v3.7.10.7.

La schermata Admin conserva i campi già presenti: Estensione, Frontend, Backend, versione applicativa e relazione. RC1 è un suffisso della release FE/BE, non un nuovo campo.

| Estensione / modulo | FRONTEND installato → candidato | BACKEND installato → candidato | Versione applicativa in produzione | Relazione / nota |
|---|---|---|---:|---|
| Portale | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Autonoma |
| Search | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 4.3.16 | Autonoma |
| Compare | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 4.3.16 | Condivisa con Search |
| Hub | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 9.4.0 | Autonoma |
| Blog | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; PHP SSR + navigazione React |
| Administration Center | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; matrice FE/BE |
| Amazon Forward | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale |
| CMS Partner Tag | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; MySQL autorevole |
| CMS Personalizzazione | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; MySQL autorevole |
| CMS Metadati SEO | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; MySQL autorevole |
| CMS Catalogo HERO | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; media su filesystem |
| API & Cache | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; persistenza SQL solo per i domini migrati |
| Newsletter | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; completamento persistenza ancora in roadmap |
| Creators API e credenziali | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 4.3.16 | Condivisa con Search; vault AES-256-GCM integrato nel branch, autorità file fino alla migrazione esplicita |
| Dynamic Promotion Studio | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; UI component 2.2 non è release piattaforma |
| Offerte e catalogo | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale |
| Categorie e Collezioni | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | Eredita Portale; PHP e React progressivo |
| React ProductCard | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | React 19.2.1 è versione libreria |
| React Blog Navigation | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 3.7.10.6 | React island R17 R11; payload PHP |
| Hub — catalogo estensioni browser | R17 R11 → R17 R12 RC1 | R17 R11 → R17 R12 RC1 | 9.4.0 | Eredita Hub; schema catalogo 8.3; versioni publisher non riscritte |

## Roadmap MySQL e Next.js

Già autorevoli e da preservare: R6 configurazioni tecniche, R7 Partner Tag/Personalizzazione, R8 SEO, R10 Blog, R11 HERO e R16 dati/stati commerciali. Non ripetere questi cutover.

R15.2/R15.3 hanno introdotto mirror SQL per budget Creators e diagnostica, ma quei due domini restano file-authoritative e SQL shadow-only. Non considerarli già migrati. La roadmap R17.4 richiede di completare la persistenza MySQL di configurazioni, stati operativi, contatori, snapshot, lock metadata, recovery e audit, distinguendo il possesso fisico di lock/flock dai dati persistenti.

La replatform Next.js procede progressivamente con build statiche CI, API PHP same-origin e fallback PHP. La parità richiesta riguarda tutte le pagine pubbliche, URL, SEO, lingue e interazioni.

## Promozione stabile

Al completamento dei gate e alla promozione:
- FE/BE: **R17 R12** (senza RC1);
- Portale: **v3.7.10.7**;
- Search/Compare: 4.3.16;
- Hub: 9.4.0.
Nessun'altra colonna o campo viene aggiunto alla schermata Admin.
