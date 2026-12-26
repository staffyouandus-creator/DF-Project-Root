# Audit mirato — ricerca globale e mega-menu DealSeek

**26 dicembre 2026 | Stato: audit concluso; proposta di sviluppo, nessuna implementazione.** Baseline DealFinder v3.7.46 accettata (Design System). Perimetro: header globale, ricerca assistita, scoperta delle categorie e architettura tecnologica. Non si introduce un restyling generale né si modifica la matrice storica dei 34 requisiti. Il punto 6.3 resta escluso.

## 1. Metodo ed evidenze

- Analisi HTTP della [homepage italiana](https://it.dealseek.com/) (200): circa 1.022.057 byte HTML decompressi, 63 asset JavaScript con URL distinti referenziati, 7 stylesheet iniziali. Si tratta di una fotografia del documento pubblico, non del peso trasferito né del costo del solo campo di ricerca. Nove blocchi Flight nel documento; header Next prerender, Vercel cache HIT/APIs distinte e variazione per RSC. Non è stato eseguito alcun test di carico.
- Chrome anonimo con cookie opzionali rifiutati, test funzionali: placeholder inattivo; focus a campo vuoto; digitazione pubblica di «cuff»; attesa dei suggerimenti; chiusura Escape; riapertura; selezione suggerimento; pagina risultati; ritorno Home e cronologia. Nessun acquisto, login o accesso riservato.
- Lettura locale dei soli asset JavaScript/CSS pubblicamente distribuiti dalla pagina, per individuare firme tecnologiche e contratti del client. Nessuna chiamata diretta a API del concorrente, nessuna riproduzione del suo codice, grafica o dati; non sono stati dedotti segreti o ricostruiti servizi non pubblici. I nomi delle operazioni descrivono contratti osservabili, non autorizzano a riusarli.
- Confronto con i sorgenti accettati di DealFinder e relative [specifiche ufficiali Creators API](https://affiliate-program.amazon.com/creatorsapi/docs/en-us/api-reference), [Next static export](https://nextjs.org/docs/app/guides/static-exports) e [WAI-ARIA Combobox](https://www.w3.org/WAI/ARIA/apg/patterns/combobox/).

[Evidenze aggregate QA](https://github.com/staffyouandus-creator/DF-Project-QA/commit/36c5176f64a61314ca581b5bff1025c5e8e3e846).

## 2. Esperienza di ricerca effettivamente verificata

| Stato | DealSeek | Opportunità DealFinder |
|---|---|---|
| Vuoto e non attivo | Frasi di invito e prodotti/esigenze alternati; il valore del form resta vuoto | Overlay decorativo con testo localizzato e rotazione ogni 3 s, senza ridimensionare il campo |
| Focus su campo vuoto | L'animazione si ferma, compare suggerimento statico e si apre un pannello ancorato al campo | Pannello identico per funzione, stile DealFinder; apertura anche da tastiera |
| Ricerca esplorativa | Otto tag (prime tre in evidenza); 11 tessere illustrate: 3 raccolte e 8 sottocategorie nel campione IT | 8 tag, fino a 12 destinazioni reali distintamente categorizzate; contenuti propri |
| Digitazione | Il pannello si riconfigura in lista; «cuff» ha generato 10 suggerimenti nel campione (alcuni in inglese); stato attesa | Conservare suggerimenti esistenti, integrare corrispondenze di brand/categorie dal catalogo locale, senza confondere le fonti |
| Cancellazione/Escape | Pulsante + chiusura Escape verificati; il focus è rimosso con Escape nel campione | Chiudere senza cancellare query, mantenere/ripristinare focus, gestione del tocco esterno |
| Selezione | Click su suggerimento ha effettuato ricerca e navigazione interna con filtri e risultati | Tag/keyword eseguono il form nativo esattamente una volta; categorie e raccolte aprono pagine interne esistenti |
| Cronologia | Dopo la ricerca e ritorno Home appare una voce «Recenti» rimovibile; codice pubblico indica massimo 3 per marketplace in localStorage | Opzionale e solo locale con gestione privacy/CMP; mai memorizzare digitazione non confermata o dati potenzialmente sensibili |

Il campione di categorie mischia raccolte editoriali/prezzo/sconto e categorie merceologiche; non è dimostrato che le 11 voci siano una classifica di Amazon. Alcune etichette sono in inglese anche nella locale IT: DealFinder dovrebbe superare questo limite con localizzazione completa. Nel campione il textbox non esponeva ruolo combobox, aria-expanded, aria-autocomplete; è preferibile conservare e rafforzare l'accessibilità esistente di DealFinder. Una singola pressione ArrowDown non ha evidenziato in modo osservabile una voce selezionata: non costituisce un audit WCAG esaustivo.

## 3. Tecnologia: confermato, dedotto, non conoscibile

| Componente | Evidenza | Esito |
|---|---|---|
| Framework | runtime pubblico identifica Next.js 16.4.6 con App Router; HTML con Flight/RSC e asset _next | Confermato nel campione |
| Libreria UI | runtime dichiara React 19.3.0 canary datato ottobre 2026 | Confermato; non è raccomandato copiare la canary |
| Build/hosting | asset Turbopack, header server Vercel e prerender/cache | Confermato per questa distribuzione |
| Design | classi utility, CSS custom properties, SVG Lucide e ID Radix su controlli della pagina | Confermato come segnali; non provato che il campo di ricerca dipenda direttamente da Radix né quale versione Tailwind sia in uso |
| Rotazione | intervallo client di 3.000 ms quando Home, campo vuoto e non in focus; pulizia timer | Confermato dal bundle e comportamento |
| Autocomplete | valori predefiniti pubblici: 3 caratteri minimi, debounce 150 ms, timeout richiesta 3 s; AbortController e controllo sequenza/market | Confermato nel client; eventuali override e latenze di rete non misurati |
| Tendenze | operazione GET dedicata alle ricerche di tendenza, con fallback; stato per mercato e potenziale cache/riuso di 5 minuti | Confermato nel client, non la formula, frequenza di generazione server o fonte Amazon |
| Suggerimenti | operazione POST dedicata; risposta gestisce testo, immagini, brand, raccolte e metadati di variante/reranking; funzionalità condizionate da feature flag | Confermato nel client; non tutti i payload sono visibili per IT |
| Ricerca | URL osservata: parametri aisearch, aiquery, query, semantic_search e sort_by=recommended; client prevede parsing query e suggerimenti correlati | Ricerca esposta come semantica; non prova modello o algoritmo effettivo |
| Backend | Nessuna prova pubblica sufficiente di database, Algolia, Elasticsearch, Typesense, Meilisearch, embeddings, provider AI o fonte di ranking | Non determinabile; nessuna affermazione di equivalenza algoritmica |

Evidenza primaria: [homepage DealSeek](https://it.dealseek.com/), chunk pubblici [runtime](https://it.dealseek.com/_next/static/immutable/chunks/20gqb_nwoj6y9.js), [stato ricerca](https://it.dealseek.com/_next/static/immutable/chunks/3gw5who_0s2a7.js), [UI ricerca](https://it.dealseek.com/_next/static/immutable/chunks/2dizngt7e4in8.js) e [client servizi](https://it.dealseek.com/_next/static/immutable/chunks/2ek_u3jir_782.js). Link a risorse immutabili osservate nel giorno di audit; disponibilità futura non garantita.

## 4. Gap analysis di DealFinder

Il form condiviso ha già input reale, invio GET di ricerca, parametri corretti di marketplace/lingua e attivazione esplicita nella pagina Search. L'autocomplete attuale già possiede debounce 350 ms a 2 caratteri, abort, controllo delle risposte obsolete, IME, frecce e Invio, limite otto voci, filtraggio query speciali, rate limit/cache lato server per marketplace (TTL 300 s positivo / 30 s negativo, 60 miss/minuto/IP) e fallback. Il portale ha tassonomia e immagini editoriali proprie, token CSS, Lucide, pilota Radix e componenti Next precompilati. C'è quindi una solida base: sostituirla integralmente sarebbe regressivo.

Gap reali: apertura a query vuota; sistema di suggerimenti rotanti; dati di scoperta dinamici e trasparenti per marketplace; pannello multiplo con immagini; UX integrata con ricerca e categorie/collezioni; eventuale cronologia e ricerca per intenti. L'attuale endpoint usa un servizio di completamento Amazon distinto dalle operazioni ufficiali Creators API: la disponibilità tecnica non equivale a prova di accesso documentato alle tendenze. Non aumentare richieste a tale servizio o nuove integrazioni prima di verificare ambito e autorizzazioni.

## 5. Proposta architetturale (vincolo Altervista, budget incrementale €0)

### A. Smart Search Discovery — primo rilascio consigliato

- Un unico controller per l'header condiviso, con stati idle / discovery / autocomplete / pending / error. Non toccare Search/Compare interni, header geometria, navigazione o hero.
- Componente TypeScript/React precompilato, riutilizzabile da Next App Router, con eventuale primitive Radix Popover non modale controllata dopo verifica di peso e semantica, import a richiesta; mantenere form HTML PHP e invio senza JS. Alternativa più leggera: modulo JS esistente evoluto con stesso contratto. Nessun nuovo framework duplicato in pagina, nessun runtime Node imposto ad Altervista. Non confondere il framework UI con il motore di ricerca.
- Testo decorativo 3 s, statico con prefers-reduced-motion, invisibile agli screen reader; nome accessibile e valore input fissi. Stop su focus, valore, pagina nascosta. Pannello ancorato, misura reale header, breakpoint e scroll mobile, nessuna variazione al layout chiuso. Stili dai token correnti, icone Lucide, miniature WebP proprie e dimensionate; desktop 6 per riga se capienza, mobile 3/2 in base allo spazio.
- Campi vuoti: otto tag, fino a dodici tile reali (categorie e collezioni), eventualmente tre recenti rimovibili in futuro. Focus, touch e tastiera; pannello misto con link/button nativi, non un listbox contenente controlli interattivi. Digitazione: listbox corretto con aria-expanded, aria-controls, aria-activedescendant; Tab/Escape, frecce, Invio e focus testati. Non sottrarre focus a un altro menu, account o selettore lingua.
- Dati discovery piccoli, per coppia marketplace/lingua, serviti da snapshot locale/configurazione editoriale; nessuna chiamata Creators o Amazon all'apertura/rotazione. I tag avviano Search con gli attuali parametri; categorie/collezioni aprono URL propri preesistenti. Se provider indisponibile o snapshot scaduto, fallback editoriale esplicitamente «Suggeriti» o «Da esplorare», senza dichiararli tendenza.

### B. Trend Engine — dati aggiornati senza falsa promessa

La documentazione ufficiale Creators API espone SearchItems per query/filtri e browse node, GetItems, GetVariations e GetBrowseNodes, non un feed generale delle keyword di tendenza nazionali. Il sales rank dei prodotti restituiti non misura il volume di ricerca. Le API di Amazon non vanno chiamate con prefissi vuoti o al solo ciclo di un placeholder. Non usare dati o endpoint proprietari di DealSeek, non effettuare scraping Amazon o raccolta non autorizzata. Se in futuro un feed documentato/licenziato fosse disponibile per un marketplace, validarne copertura, aggiornamento e condizioni prima di definirlo «tendenze su Amazon».

MVP: lista editoriale ammissibile per mercato e stagionalità; denominazione onesta «Ricerche suggerite». Poi ranking interno DealFinder per query esplicitamente inviate, solo dopo valutazione privacy/consenso, soglia minima di frequenza, filtro termini personali/URL/ASIN e anti-bot, aggregazione breve per mercati, nessun IP o identità nello snapshot, retention limitata. Prima che esista sufficiente volume non dichiarare popolarità. Le categorie possono essere ordinate da click/ricerche aggregate e copertura offerte già pubblicabili; niente nuove richieste Amazon soltanto per misurare trend. Per ranking verificabile: frequenza recente, crescita rispetto alla finestra precedente, copertura e disponibilità del catalogo, attualità editoriale, diversificazione categorie; formula e pesi da validare in fixture. Aggiornamento programmatico ogni 1–6 h come obiettivo, snapshot con origine, data e fallback. Controllo manuale e preview in Admin solo se necessario; non alterare pannelli esistenti. Separare budget operativo e rate limit dalla ricerca reale.

### C. Ricerca semantica (successiva, indipendente)

DealSeek presenta ricerca intent-based, ma non è dimostrato come calcola la rilevanza. DealFinder può migliorare senza licenze/hosting: normalizzazione per lingua, sinonimi editoriali, mapping categorie, marche e intervalli di prezzo espliciti, faccette esistenti, ranking lessicale su catalogo locale consentito. Non creare filtri nascosti o applicare intenti non confermati. Valutare Full-Text MySQL 8 su dati propri o già autorizzati con fixture e piani EXPLAIN; non promette equivalenza semantica. Un modello AI/ricerca vettoriale richiede separata validazione economica, tecnica, normativa e delle condizioni dati; non è requisito per replica mega-menu. DealFinder deve continuare a distinguere disponibilità documentata da semplice ricerca/redirect.

## 6. Gate proposti prima della patch

1. **UX prototipo** desktop e mobile sul vero header attuale, IT e poi 7 locale/market map; owner approva esclusivamente la nuova superficie.
2. **Contratti**: snapshot valido/assente/scaduto, click keyword 1 invio, link categoria/collezione corretti, back/forward, mercato e lingua indipendenti Search/Compare, nessuna richiesta per animazione, race e timeout.
3. **Accessibilità**: tastiera, focus, reduced motion, forced colors, zoom 200%, 320/390/768/1024/1440 e desktop ampio, leggibilità label in EN/DE/FR/ES/NL/PL, nessun overflow, collisioni con mega-menu/nav/account.
4. **Performance**: closed header zero CLS attribuibile, zero chiamate esterne discovery; budget target iniziale payload JSON ≤10 KiB, immagini ottimizzate caricabili all'apertura, misura JS compresso incrementalmente, p95 apertura locale <100 ms in fixture; non dichiarare questi target già misurati.
5. **Sicurezza/fallback**: encoding, allowlist URL interni, controllo input e snapshot, CSP/SRI/versioni, rate limit esistente, niente invio automatico delle query suggerite; protezione consenso e assenza di JS, funzionalità Search/Compare intatte.
6. **QA reale e rilascio**: sintassi PHP 8.0.30, parità con baseline accettata, check 7 lingue/viewport, test browser in fixture senza chiamate provider, verifica route/asset/revisioni; patch incrementale DOS/Windows solo dopo gate. Installazione manuale e accettazione owner. Niente migrazione hosting o nuovo servizio a pagamento.

**Raccomandazione:** realizzare il mega-menu come evoluzione funzionale circoscritta, non come restyling generale. Prima prototipo fedele allo stile approvato, poi implementazione con discovery propria e fallback; tendenze effettive e ricerca semantica come step separati. La roadmap storica rimane invariata finché il perimetro non viene formalmente approvato; nessun gate di implementazione è stato marcato concluso.
