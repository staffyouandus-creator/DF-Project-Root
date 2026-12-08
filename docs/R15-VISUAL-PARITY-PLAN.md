# DealFinder R15 — integrazione Next.js con parità visuale

**Stato:** fondazione R15 avviata; solo sviluppo isolato.  
**Priorità:** preservazione integrale del frontend esistente.

## Obiettivo

Adottare Next.js App Router, React e TypeScript come base della nuova architettura DealFinder, ma fare in modo che il rendering risultante mantenga l'aspetto e il comportamento del sito attuale. Next.js è una scelta tecnologica, non un mandato a ridisegnare il prodotto.

## Architettura di riferimento

1. **Frontend attuale come golden master:** template PHP, classi DOM, CSS, JavaScript, immagini, font, contenuti, rotte e metadata originali sono la fonte di verità per la parità visuale.
2. **Next.js come nuovo framework:** i componenti React/Next devono riprodurre il markup esistente e riutilizzare il CSS/JS e gli asset già approvati. Nessun nuovo tema grafico.
3. **PHP e MySQL su AlterVista:** PHP resta il backend runtime/API e MySQL il database secondo lo stato operativo già verificato. Nessun runtime Node.js persistente è presunto disponibile sull'hosting.
4. **Static export e same-origin API:** il build Next.js viene prodotto in CI; le API PHP forniscono i dati dinamici. Le route dinamiche e SEO-critical restano PHP finché il percorso Next.js non dimostra parità di contenuti iniziali, URL, SEO, sessioni e sicurezza.
5. **Migrazione progressiva senza sostituzione prematura:** una route alla volta, mantenendo la route PHP originale come fallback fino al superamento dei gate.

## Sequenza di lavoro

### Fase 1 — baseline e inventario (avviata)
- Mappa route/template/asset: [R15-ROUTE-MAP.md](R15-ROUTE-MAP.md).
- Recupero e verifica dei kit R5, della ROOT .5 e della ROOT candidata .6.
- Manifest dei file che controllano il frontend e confronto .5/.6.
- Riconciliazione del PDF di schermate con i sorgenti disponibili.
- Le suite R5 sono CLI/fixture e non sostituiscono i test browser, HTTP autenticati, POST, MySQL/InnoDB e hosting richiesti per la nuova migrazione.
- Mappa di route, template, stylesheet, script, font, immagini, metadata e interazioni.

### Fase 2 — vertical slice Homepage
- Portare in Next.js la homepage usando la stessa gerarchia, le stesse classi CSS, gli stessi asset, gli stessi testi e lo stesso ordine dei blocchi.
- Mantenere invariati header, hero, offerte, carousel, scelte rapide, categorie, guide, contatti e footer.
- Collegare inizialmente dati sintetici deterministici o snapshot di test, senza inventare offerte reali.
- Non aggiungere CSS di redesign. Le sole regole nuove ammesse sono quelle tecniche indispensabili al mount/hydration, senza cambiare computed style o layout.

### Fase 3 — parità automatica e interattiva

Per la stessa fixture e la stessa viewport:
- confronto DOM normalizzato (struttura, ordine, classi, attributi accessibili e link);
- screenshot Playwright a desktop, tablet e mobile;
- verifica computed styles, font caricati, asset e CSS cascade;
- test di carousel, menu, filtri, CTA, tema, tastiera e touch;
- confronto metadata, canonical, hreflang, JSON-LD, status HTTP, redirect e 404.

Le differenze ammesse sono esclusivamente contenuti dinamici documentati e minime differenze di rasterizzazione del browser. Nessuna differenza intenzionale di design, spaziatura, dimensione o posizione. Un fallimento mantiene attiva la route PHP originale.

### Fase 4 — migrazione delle altre route

Dopo il superamento della homepage, applicare la stessa procedura a Offerte, Categorie, Collezioni, Search, Compare, Blog, Hub, pagine prodotto e infine Admin. Non migrare più route contemporaneamente se questo rende impossibile isolare le regressioni.

### Fase 5 — gate AlterVista e rilascio

- static export reale e routing Apache/base path;
- MIME, asset, rewrite, fallback 404, navigazione diretta e query string;
- API PHP same-origin, sessioni, CSRF, permessi, MFA e POST;
- contenuto SEO presente nell'HTML iniziale o gestito da fallback PHP adeguato;
- test MySQL isolato e separato dalla produzione;
- performance misurate a parità di dati/cache;
- backup, rollback e verifica completa degli asset.

Un solo rilascio cumulativo dopo tutti i gate e consenso esplicito. Nessuna tranche intermedia va caricata su AlterVista.

## Decisione hosting: POC comparativo obbligatorio

Il framework Next.js resta la prima opzione da provare, ma non si presume disponibile un runtime Node persistente su AlterVista. Il primo vertical slice deve confrontare due build senza cambiare la UI:

- **A — Next.js static export + PHP runtime/API + MySQL:** Node/npm solo in CI, HTML statico e Client Components con fetch verso PHP same-origin.
- **B — PHP server-rendered + React/TypeScript compilato come asset statici:** PHP mantiene l'HTML iniziale e le route SEO-critical; React gestisce soltanto le interazioni/componenti dove offre un vantaggio concreto.

Il POC deve verificare homepage/hero, catalogo con filtri, ricerca, pagina prodotto/collezione SEO, GET/POST, sessioni, CSRF, cookie, canonical, JSON-LD, sitemap, redirect, 404, HTML iniziale senza JavaScript, immagini, cache, responsive e performance misurate. Se l'export statico compromette contenuti dinamici, SEO o URL, la route resta PHP SSR con React/TypeScript compilato; non si forza una soluzione Next-only né si cambia hosting.

## Criterio di stop

Se static export non permette di mantenere la parità SEO/funzionale su una route, quella route resta PHP. Non si forza un redesign per adattarla al framework. Il vincolo AlterVista e la parità visuale prevalgono sulla completezza teorica di Next.js.

## Fuori ambito

- nessun restyling ispirato a DealSeek;
- nessuna modifica a colori, font, card, layout, HERO, spaziature o footer;
- nessun cambio di URL, dominio o hosting;
- nessun deploy, cutover MySQL, purge cache o intervento sui dati live;
- nessun software da installare sul PC dell'utente: build e test restano in cloud/CI quando possibile.

## Traguardo R15

Una homepage Next.js che, a parità di dati, sia indistinguibile dal frontend attuale e superi i test di DOM, screenshot, interazioni e SEO. Solo dopo si estende il metodo alle altre route. R15 non è una release installabile.
