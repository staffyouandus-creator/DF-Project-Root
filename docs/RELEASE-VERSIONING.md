# DealFinder — convenzione versioni Frontend / Backend

## Regola di visualizzazione
Mantenere esclusivamente i campi e la struttura già presenti nella schermata Versioni applicazioni:
- Estensione;
- Frontend;
- Backend;
- Versione applicativa;
- Relazione (autonoma, condivisa o ereditata).

Non aggiungere colonne, campi di stato, righe, registri Admin o una nuova sezione Release Manager.

Quando una release è candidata, il numero RC va aggiunto **direttamente al testo della release Frontend e Backend**. Esempio: R17 R12 RC1. Non creare un campo separato per RC o per lo stato.

## RC: uso limitato
- R17 R12 usa una sola candidata, **RC1**.
- I commit e le correzioni interne restano sulla stessa RC1.
- Non incrementare a RC2/RC3 per le normali iterazioni.
- Solo in presenza di una nuova candidata sostanzialmente diversa, e se indispensabile, si rivaluta il numero; non è il flusso ordinario.
- Alla promozione stabile si rimuove il suffisso RC1: FE/BE diventano **R17 R12**.

## Versioni applicative
Le versioni applicative sono indipendenti dalla release piattaforma e non vengono rinumerate artificialmente.

| Applicazione | Produzione attuale | Obiettivo del prossimo stabile |
|---|---:|---:|
| Portale | 3.7.10.6 | **3.7.10.7** |
| Search | 4.3.16 | 4.3.16 |
| Compare | 4.3.16 | 4.3.16 |
| Hub | 9.4.0 | 9.4.0 |

Blog, Administration Center, Amazon Forward, CMS, API/Cache, Newsletter, Promotion Studio, Offerte, Categorie e Collezioni ereditano il semver del motore sorgente. Creators condivide Search. Il catalogo estensioni browser eredita Hub; le versioni publisher restano indipendenti.

Durante la candidata R17 R12 RC1 il Portale continua a mostrare **v3.7.10.6**, perché è la versione stabile installata. La promozione finale aggiornerà il Portale a **v3.7.10.7** e rimuoverà RC1. Le versioni successive (.8, .9, …) si assegnano soltanto al completamento di blocchi funzionali stabili.

## Stato installazione
- Installata: confermata su AlterVista dall'utente.
- Candidata: in sviluppo e non installata.
- CI superata: evidenza automatizzata, non equivale a pacchetto installabile.
- Patch pronta: solo dopo QA della ROOT completa, rollback e ZIP verificato.
- Stable: solo dopo promozione e installazione manuale confermata.

## Metadati di build
Il manifest tecnico alimenta i valori mostrati nei campi già esistenti; non introduce ulteriori controlli visibili nell'Admin. Non modificare manualmente le versioni dichiarate dall'Admin: i valori provengono dal processo di build/rilascio.
