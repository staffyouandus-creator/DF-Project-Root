# DealFinder — quadro unico della versione

**Produzione installata:** v3.7.17, installata e verificata dall'utente il 14 dicembre 2026.  
**Ultima release:** v3.7.17; nessuna candidata successiva aperta.  
**Branch:** `work/v3.7.17`.  
**Commit di codice testato:** `7f9601ca2c4a36bdf69abceb726b38420d723d41`.  
**Workflow cumulativo:** [49141119925](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49141119925), concluso con successo.

## Un solo prodotto, una sola release

Portale, Search, Compare, Hub, Blog, Administration Center, CMS, API/Cache, Newsletter, Creators, Promotion Studio, Offerte, Categorie/Collezioni e componenti React fanno parte di DealFinder e seguono una sola versione applicativa del prodotto.

- Versione pubblica a tre segmenti: v3.7.16, v3.7.17, v3.7.18…
- Non creare sottoversioni, RC visibili o release autonome per le normali correzioni interne.
- Branch, commit, job CI, fixture, schemi e versioni librerie sono metadati tecnici.
- Incrementare la versione soltanto quando un blocco funzionale cumulativo è completato e collaudato.
- La produzione resta alla versione effettivamente installata e confermata dall'utente.

## Inventario applicazioni nel cockpit Admin

| Applicazione | Produzione installata |
|---|---:|---:|
| Portal | v3.7.17 |
| Blog | v3.7.17 |
| Search | v4.3.16 |
| Compare | v4.3.16 |
| Hub | v9.4.0 |

La UI Admin legge le fonti effettive del runtime; non duplicare numeri in configurazioni parallele né dedurli dal numero della release DealFinder.

## Release v3.7.17 — barriera writer (installata)

- Baseline ricostruita: ROOT v3.7.16 esatta, 1.528 file.
- ROOT candidata: 1.528 file, 522 sorgenti PHP.
- Delta: quattro file sostituiti, nessuna aggiunta o eliminazione.
- Funzione: stato read-only della barriera e comando Admin esplicito per rimuovere esclusivamente il marker regolare `portal-writers.pause`.
- Il lock stabile `app/cache/portal-writer-barrier.lock` e il suo inode sono conservati.
- Rilascio protetto da password, MFA, CSRF, conferma esplicita, lock esclusivo e audit SQL intento/esito.
- Nessun DDL, cambio di autorità, modifica Vault o modifica ai template pubblici.
- I writer esterni non vengono riattivati automaticamente.

## QA e KIT-RILASCIO

Il workflow cumulativo 49141119925 ha completato con successo tutti i job obbligatori:

- PHP 8.0: 522/522.
- HTTP sitemap: 749/749.
- Browser desktop/mobile: 18/18.
- Admin/MFA: 114/114.
- Autorità MySQL: 83/83.
- Creators Vault: 54/54 cutover sintetico e 11/11 roundtrip cifrato.
- Barriera writer: 21/21.
- Cache 34/34, drain 13/13, transizioni 31/31, Newsletter 19/19, pulizia 29/29, riconciliazione 22/22, lock pool 19/19.

Artifact kit GitHub: ID 16690236548. SHA-256 dell'archivio scaricato: `af1dc49d392105143873b565f7e0472480363bba4ee6388f6d86e410f9955561`. Il kit interno, la patch e il rollback sono verificati con manifest SHA-256 e CRC.

**Stato:** release installata dall'utente e collaudo funzionale live delle cinque aree principali confermato. La QA CI su database sintetico resta distinta dalla certificazione di concorrenza live. L'utente non ha sospeso cron e writer esterni durante la sostituzione dei quattro file: deviazione procedurale registrata; nessun errore o regressione è stato segnalato. Lo screenshot Admin mostra MFA verificata, stato Operativo, barriera aperta e marker assente. Non è documentato il drenaggio dei writer durante il caricamento; non effettuare una pausa retroattiva.

## Baseline e persistenze

- v3.7.17 installata e confermata dall'utente; v3.7.16 è la baseline precedente.
- Creators Credentials Vault già attivo in MySQL: non ripetere schema, importazione o cutover.
- Sette residui riconciliati come «Differente, SQL autorevole»: conservare.
- La precedente risposta fail-closed di Search/Compare era dovuta al marker di manutenzione ancora presente; l'utente ha confermato il ripristino dopo averlo rimosso.
- Nessuna pulizia generalizzata di cache, lock, token, marker o copie di recupero.

## Vincoli permanenti

- Preservare tutte le pagine pubbliche, URL, SEO, lingue, affiliazioni e interazioni.
- Next.js App Router, React e TypeScript in output statico CI; API PHP same-origin e fallback PHP durante la migrazione.
- Nessun runtime Node persistente su AlterVista.
- CMS nativo DealFinder; nessun CMS esterno obbligatorio.
- Nessun deploy automatico, DDL, cambio di autorità o cancellazione live.
- Una patch cumulativa per blocco funzionale, con rollback, manifest e ZIP Windows/AlterVista DEFLATE senza ZIP64.


## Collaudo live — 14 dicembre 2026

L'utente ha verificato homepage, Blog, Search, Compare e Hub e riferisce funzionamento corretto. Il pannello Admin mostra Portal v3.7.17, MFA verificata, stato Operativo e barriera aperta senza marker. Cron e writer esterni non sono stati sospesi durante l'upload: nessuna anomalia osservata, ma il rilascio non va descritto come deploy con writer drenati. Nessun DDL o cambio di autorità è previsto dalla patch.
