# DealFinder — vincolo vincolante di preservazione del frontend

**Data:** 8 dicembre 2026  
**Stato:** direttiva utente vincolante per ogni sviluppo successivo.

## Decisione

L'intero frontend DealFinder già esistente deve rimanere **visivamente e strutturalmente identico**. La modernizzazione tecnologica non autorizza un redesign, un restyling o una semplificazione dell'interfaccia.

Il sito da preservare è quello mostrato nel PDF fornito dall'utente, non il design sperimentale introdotto nel prototipo R14.

## Riferimento visuale

- File: DealFinder _ Offerte, codici promo e confronto prezzi.pdf
- SHA-256: a2c8c345830f4989e07ae8ce55c681a66cff3c27ff78989175d39be97401ecb6
- Pagine: 3
- Pagina 1: header, ricerca, navigazione, mosaico HERO, offerte del giorno e card prodotto.
- Pagina 2: scelte rapide, categorie popolari, guide e approfondimenti.
- Pagina 3: contatti, footer esistente a due colonne (Link utili / Informazioni), newsletter e collegamenti legali.

La schermata di pagina 3 mostra nel footer Portale v3.7.10.6. Questo è registrato come indizio sulla versione rappresentata dallo screenshot, ma **non modifica** la baseline operativa dichiarata dall'utente (v3.7.10.5) senza una sua conferma esplicita.

## Provenienza e integrità dei sorgenti

- Recovery R5 completo: SHA-256 09af56f29d344cc1f8b6046e5ea1e246ddb639a64aa5bd1a85d43fcb257e6ec0.
- Kit baseline v3.7.10.5: SHA-256 25d5ce2c93b6ffaa1e73d3c9ee4334550c8453fc2247edcbe703e4cde00553d0.
- ROOT v3.7.10.5: 1.497 file, 60.410.815 byte; ricostruzione verificata dal tool del kit.
- Checkpoint Recovery R5: SHA-256 15a501fe3f8f686b64e35d4f5b11190c6d08b577f80917fa3fbfdfd83a3d0464; 1.471 file, 55.334.212 byte.
- Kit FULL ROOT v3.7.10.6 RC: SHA-256 270ec7b820f7508e87d0a81ea9946c0d4762ebfd91617959148b0c970f634edc.
- ROOT v3.7.10.6 RC: SHA-256 e3f4fa0f6a867c8a822421f63ef6913586d206ef47fee9c9a1e75911a62948ad; manifest ROOT 1.471/1.471 e package 19/19 verificati.

Il Recovery R5 è stato verificato in sola lettura: manifest esterno 45/45, manifest interno 1.983/1.983, CRC e SHA-256 degli archivi annidati corretti, ricostruzione della baseline e rollback logici corrispondenti. Nessuna prova runtime o modifica live è stata eseguita.

Il QA R5 documenta 79 confronti CLI/fixture complessivi (12 R2 + 21 R3 + 22 R4 + 24 R5, con sovrapposizioni), 467/467 lint PHP e 36/36 syntax JS. Sono confronti HTML/status e caricamento selettivo su fixture: non certificano autenticazione HTTP completa, esecuzione POST, CSRF end-to-end, MySQL/InnoDB reale, browser, AlterVista o prestazioni live. Le suite commerciali storiche non sono state tutte rieseguite. Questi limiti restano aperti e non vanno confusi con i nuovi test di parità R15.

## Differenze v3.7.10.5 → v3.7.10.6 RC

Il confronto byte-per-byte delle ROOT ha rilevato 67 file modificati, 16 nuovi e 42 rimossi. Nel perimetro visuale:

- nessuna immagine cambiata;
- nessun JavaScript cambiato;
- i CSS portal-home-v2.css, portal-hero-v323.css, portal-hero-compact.css, portal-chrome-parity-v1.css e portal-mega-v1.css sono identici;
- portal-home-v2.js e gli altri script principali del portale sono identici;
- cinque file CSS di Search/Compare/Blog risultano cambiati;
- alcuni template PHP cambiano nella logica di selezione/rendering e nel caricamento degli asset, quindi il markup va comunque verificato route per route.

La ROOT .6 è una candidata RC, non una certificazione che sia installata o Stable. La baseline operativa continua a essere quella dichiarata dall'utente. Il PDF allegato è il riferimento visivo corrente.

## Elementi da preservare senza variazioni

- logo, brand, header, topbar, ricerca, pulsanti Search/Compare e selettore paese/lingua;
- menu principale, mega-menu, icone, etichette e destinazioni;
- dimensioni, posizioni, numero e ordine delle card HERO e delle sezioni;
- card prodotto: immagini, badge, prezzi, metadati, CTA, confronta prezzo e disclosure;
- carousel, scelte rapide, categorie, guide, contatti e footer;
- tipografia, font, colori, gradienti, bordi, ombre, raggi, spaziature e altezze;
- animazioni, transizioni, stati hover/focus, controlli e comportamento da tastiera;
- temi chiaro/scuro, responsive, breakpoint e comportamento mobile;
- URL pubblici, query string, redirect, canonical, hreflang, metadata, JSON-LD, sitemap e robots;
- frontend di Search, Compare, Blog, Hub, categorie, collezioni, offerte, pagine prodotto e interfacce Admin.

Non introdurre nuovi design token, reset CSS, Tailwind, componenti grafici sostitutivi o una nuova gerarchia di pagina. I nomi e le classi CSS originali sono parte del contratto di compatibilità.

## R14 — stato

R14 è un prototipo tecnico con un design autonomo e dati sintetici. Il suo frontend **non è approvato** come nuova interfaccia DealFinder. Resta conservato nel repository per storico e per riutilizzare soltanto codice tecnologico indipendente dalla grafica.

- PR #4 resta nel registro storico come merge del prototipo, non come approvazione del design.
- PR #6 (scroll fix del prototipo) è stata chiusa senza merge.
- Le overlay ci/overlays non sono una fonte grafica approvata per R15.

## Regola di accettazione

Ogni route migrata deve riprodurre l'interfaccia esistente usando gli stessi asset, font, CSS, classi, struttura DOM, ordine dei blocchi, dimensioni e interazioni. Se la parità non è dimostrata, la route PHP originale resta quella attiva e la candidata Next.js non viene promossa.

Nessuna modifica alla produzione, al database, alla cache, ai lock o alle configurazioni live è autorizzata da questo documento.
