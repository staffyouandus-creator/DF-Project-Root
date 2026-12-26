# DealFinder — Roadmap congelata, revisione 2026-12-16

> Nota documentale del 23 dicembre: sono state aggiornate esclusivamente le denominazioni delle repository. Il perimetro congelato, i 34 requisiti originari e la pianificazione storica restano invariati.

Stato: APPROVATA dall'utente, sviluppo non iniziato. Baseline produzione v3.7.41 confermata. Macrofasi 1–4 concluse nell'architettura ibrida concordata (limiti del collaudo browser locale conservati nel checkpoint v3.7.41). Nessun cambiamento runtime in questa revisione.

## Macrofasi
1. Sviluppo v3.7.31 — concluso.
2. Collaudo e installazione — concluso.
3. Consolidamento definitivo backend — concluso.
4. Replatform Next.js — concluso.
5. Evoluzione tecnologica e AI-Native — approvata, da avviare.
6. Frontend definitivo ispirato a benchmark UX riservato — approvata, dopo 5.
7. Collaudo finale e conclusione — dopo 6.

## Requisiti approvati (34)
| ID | Requisito | Risultato atteso | Release obiettivo |
|---|---|---|---|
| 5.1.1 | OpenAPI 3.1 | Documentazione interattiva API | 3.7.42 |
| 5.1.2 | llms.txt | Informazioni editoriali e navigazione per agenti | 3.7.42 |
| 5.1.3 | Documentazione API esistenti | Contratti ricerca/comparazione con esempi sintetici | 3.7.42 |
| 5.1.4 | Accesso controllato alle risorse | Gateway PHP con scope, rate limit, revoca | 3.7.42 |
| 5.1.5 | MCP Gateway | Interrogazioni di risorse editoriali autorizzate | 3.7.42 |
| 5.2.1 | AI Product Enrichment | Titoli sintetici, attributi e tag verificabili su fonti autorizzate | 3.7.43 |
| 5.2.2 | AI Semantic Search | Ricerca per intento, con fallback testuale | 3.7.44 |
| 5.2.3 | Gift Finder | Filtri età, interessi, budget | 3.7.44 |
| 5.2.4 | Orama / Fuse.js | Ricerca approssimata/ibrida, scegliere motore adeguato | 3.7.44 |
| 5.2.5 | Traduzione contestuale AI | Contenuti editoriali in sette lingue | 3.7.43 |
| 5.2.6 | Guide d'acquisto intelligenti | Raccomandazioni fondate e filtri su offerte attuali | 3.7.44 |
| 5.2.7 | GitHub Actions AI Pipeline | Elaborazione incrementale validata | 3.7.43 |
| 5.2.8 | AI Code Review | Revisione AI di diff autorizzati, non sostitutiva dei test | 3.7.43 |
| 5.3.1 | Ricerca intelligente MySQL | Brand, categoria, budget, ranking | 3.7.44 |
| 5.3.2 | Directory dei brand | Navigazione per marchio con contenuti autorizzati | 3.7.45 |
| 5.3.3 | Schede prodotto dedicate | Pagina ASIN con informazioni consentite e CTA Amazon | 3.7.45 |
| 5.3.4 | Coupon evoluti | Copia codici verificati e validità | 3.7.45 |
| 5.3.5 | Segnalazione delle offerte | Segnalazioni utente moderate e rate-limited | 3.7.45 |
| 5.3.6 | Prodotti simili | Alternative pertinenti con dati aggiornati | 3.7.45 |
| 5.4.1 | Service Worker | Cache versionata solo di asset e contenuti consentiti | 3.7.46 |
| 5.4.2 | Web Push e VAPID | Notifiche opt-in, revoca e scadenza subscription | 3.7.46 |
| 5.4.3 | Preferiti sincronizzati | Sincronizzazione autenticata tra dispositivi | 3.7.46 |
| 5.4.4 | Alert personalizzati | Soglie utente su prezzo attuale autorizzato | 3.7.46 |
| 5.5.1 | Core Web Vitals | Misure LCP, INP, CLS aggregate | 3.7.47 |
| 5.5.2 | SEO strutturata | JSON-LD coerente con contenuto e ruolo affiliato | 3.7.47 |
| 5.5.3 | Monitoraggio errori | Diagnostica PHP/JS sanificata | 3.7.47 |
| 5.5.4 | Collaudi browser e accessibilità | Test interazioni, responsive, tastiera | 3.7.47 |
| 5.5.5 | Analytics first-party | Statistiche aggregate, privacy by design | 3.7.47 |
| 5.5.6 | Ottimizzazione immagini proprie | WebP/AVIF per asset proprietari | 3.7.47 |
| 6.1 | Radix UI | Primitive accessibili selezionate | 3.7.48 |
| 6.2 | Lucide Icons | Iconografia coerente | 3.7.48 |
| 6.3 | Grafici SVG / Chart.js | Comparazioni attuali, non storico prezzi | 3.7.48 |
| 6.4 | Design System DealFinder | Token, card, tipografia, pulsanti | 3.7.48 |
| 6.5 | Restyling ispirato a benchmark UX riservato | Responsive, originale, senza copia di asset | 3.7.48 |

Release obiettivo: 3.7.42–3.7.49 (3.7.49 QA finale). Raggruppare ulteriormente se compatibile; numeri indicativi, non nuove macrofasi. Non ampliare il perimetro. Deal Score e storico prezzi permanente NON approvati. Nessuna riscrittura del backend o nuova autorità dati.

## Vincoli e gate trasversali
- Budget operativo 0 EUR incrementali; per esplicita decisione dell'utente, esclusivamente GitHub Actions su repository pubbliche e runner standard gratuiti (DF-Project-Root e DF-Project-QA). Nessuna repository privata dealfinder-ai da creare o attivare in questa fase; nessun piano a pagamento, runner premium, overage o servizio a pagamento. Usare toolchain offline esistente. Su runner e artefatti pubblici solo fixture sintetiche e contenuti di proprietà esplicitamente pubblicabili; mai dati reali riservati, credenziali, log sensibili, ROOT operativa o contenuti commerciali non autorizzati. L'elaborazione di dati che non possono essere pubblicati rimane locale o su AlterVista, ove consentito; in caso di incompatibilità sospendere il relativo ramo operativo senza fingere il completamento. Eventuale modifica di questo vincolo richiede autorizzazione dell'utente.
- GitHub Actions: usare runner standard pubblici gratuiti entro condizioni e limiti del servizio; evitare artefatti ridondanti, configurare retention minima e limiti di esecuzione. Le quote private non fanno parte del piano operativo corrente. https://docs.github.com/en/billing/concepts/product-billing/github-actions
- Gemini non è presupposto gratuito in produzione: termini effettivi 23 marzo 2026 richiedono Paid Services per API client messi a disposizione nello SEE/CH/UK. Valutare solo uso offline/editoriale ammesso, e preferire inferenza locale su runner (modello e pesi con licenza commerciale compatibile, da verificare prima di adozione); nessun servizio a pagamento attivato. https://ai.google.dev/gemini-api/terms
- Amazon: contenuti non immagini normalmente cache max 24 ore e aggiornamento; immagini non archiviate, link immagini max 24 ore; limiti a trasferimento, riutilizzo/analisi e training. Non inviare dati Amazon a LLM terzi, non costruire embeddings/cataloghi persistenti derivati, non redistribuire contenuto via MCP/API o notifiche senza diritto esplicito applicabile. Gate di licenza per marketplace, fonte, campi, finalità, conservazione, destinatari. In caso di mancata autorizzazione partire da contenuti propri/fixture e tassonomie; mantenere originale e separazione derivati, niente dati inventati. https://programma-affiliazione.amazon.it/help/operating/policies
- MCP: gateway PHP HTTP compatibile con versione del protocollo/client scelta e testata, read-only iniziale, scope minimali, autenticazione conforme quando richiesta, origin validation, rate limit, nessuna esposizione Admin o di dati riservati. Risorse editoriali proprie; nessuna affermazione di compatibilità con tutti gli assistenti prima di test. https://php.sdk.modelcontextprotocol.io/run/authorization/
- Librerie: Orama e Fuse.js Apache-2.0; Radix MIT; Lucide ISC con note MIT per alcuni asset; Chart.js MIT. Verificare versioni esatte, transitive, SBOM, notices, compatibilità e vulnerabilità prima di installazione. Scegliere Orama o Fuse secondo benchmark, evitare doppioni.
- Privacy: preferiti e account separati da Admin, controllo accessi e CSRF, revoca/opt-in notifiche, minimizzazione, retention e cancellazione. Analytics aggregata, niente profilazione nascosta; informativa e consenso dove richiesto. https://www.gpdp.it/faq/cookie
- PWA: escludere Admin, autenticazione, MFA, CSRF, API private, risposte personalizzate e dati commerciali scaduti. iOS Web Push per web app Home Screen compatibili. https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/
- llms.txt non promette ranking Google; Google non lo usa per le sue funzioni generative di Search. https://developers.google.com/search/docs/fundamentals/ai-optimization-guide
- Nessuna modifica grafica generale prima di macrofase 6 (nuove superfici coerenti con stile attuale). Natale collezione in In evidenza. Preservare URL, SEO, API, MySQL, Admin/MFA/CSRF, quote e tutti i bridge Next.js; no deploy automatico, no ROOT sanificata installabile. Ogni patch: incrementale, rollback, manifest, SHA-256, istruzioni, test e checkpoint. DDL solo se necessario per nuovi requisiti e con migrazione/rollback espliciti, non riapertura backend.
- AI Control Center: solo controlli operativi strettamente necessari alle integrazioni approvate (quote, switch, errori, approvazione, fallback); non un nuovo prodotto o macrofase. Output schema-validati, idempotenza, dati di provenienza, scadenze, fail-closed; AI non scrive prezzi, ASIN, partner tag o badge ufficiali.
- Collaudi con fixture e dati consentiti, benchmark ricerca e browser, security/privacy gates; stato reale distinto da approvazione. Un requisito condizionato non si dichiara completato se non soddisfatto nel perimetro autorizzato. Chiusura fase 5 dopo tutte le integrazioni e relative prove o decisione esplicita dell'utente sui blocchi.
- Preavviso prudenziale all'80% e kit vicino all'85% stimato, non kit a ogni release; saturazione esatta non disponibile.

## Addendum operativo a budget zero — 16 dicembre 2026
Il secondo audit allegato (PDF 1920, pp. 9–16) è una proposta tecnica, non una prova di fattibilità o autorizzazione contrattuale. Nessun nuovo requisito rispetto ai 34 approvati.
- Niente cron AlterVista a pagamento. Valutare GitHub Actions schedule su runner standard pubblici come trigger HTTP remoto per attività ammesse, non come hosting permanente; verificare condizioni GitHub, ritardi, disattivazione per inattività e limiti hosting. Eventuale cron-job.org solo dopo verifica condizioni/quote e senza attivazione automatica. Preferire riuso scheduler/writer esistenti, idempotenza, lock, micro-lotti, timeout e quote. Nessun token in URL; HTTPS POST, Authorization, scope minimo, protezione replay, segreti protetti, log redatti. Non affidare la scadenza dati esclusivamente al cron.
- AI offline: candidati multilingual-e5-small e Qwen2.5-1.5B quantizzato, Transformers.js/ONNX; licenza dei pesi, prestazioni CPU, qualità multilingue e condizioni runner da verificare. Nessuna promessa di gratuità illimitata o compatibilità automatica. Nessun nuovo provider cloud necessario.
- Public runner/remote payload non autorizza il trasferimento di dati riservati o Amazon. Per ora solo contenuti propri pubblicabili e fixture, niente payload commerciale non autorizzato anche se cifrato, temporaneo o elaborato in RAM. Segreti GitHub non sostituiscono controllo di accesso, pinning azioni e restrizioni trigger.
- Non presumere che titoli riscritti, tag o embeddings derivati da Amazon siano metadati proprietari liberamente conservabili. Gate licenza invariato. TTL verificato in lettura, cache, API e indici; mantenere policy esistenti e non alterare quote.
- Ricerca: indice compresso/segmentato Orama o Fuse, query e indice compatibili; per ricerca vettoriale servono embedding query coerenti, benchmark e fallback. MCP HTTP in PHP deve implementare protocollo/trasporto e sicurezza, non solo JSON-RPC POST.
- Nessun deploy FTP automatico. Ingest eventuale soltanto per contenuti autorizzati, validazione schema, idempotenza, staging logico e pubblicazione controllata. Nessun nuovo servizio attivato. AI Control Center resta controllo operativo, non requisito aggiuntivo.
- Release 3.7.43 include valutazione/implementazione del cron remoto come dipendenza della pipeline e 3.7.46 riusa il meccanismo per alert. Tutte le altre release e i 34 requisiti restano invariati.

## Next action
v3.7.42: audit contratti API senza riscrivere endpoint; OpenAPI 3.1, llms.txt, docs con esempi sintetici, gateway e MCP limitato a risorse proprie. Prove schema, scope/revoca/rate-limit, sicurezza Admin, bridge e regressioni. Nessuna implementazione iniziata in questo commit.

## Precisazioni operative — budget zero, PDF audit 19:20
- Nessun nuovo cron nativo AlterVista a pagamento. Per i job approvati, valutare scheduler GitHub Actions pubblico su branch predefinito e runner standard, con workflow_dispatch manuale di recupero; frequenza iniziale AI ogni quattro ore da collaudare, non SLA. Scheduler GitHub può ritardare e disattivarsi dopo 60 giorni di inattività del repository pubblico. Non sostituire i writer esistenti o aumentare le quote Creators. https://docs.github.com/en/actions/reference/workflows-and-actions/events-that-trigger-workflows
- Endpoint PHP a micro-lotti solo se necessari: HTTPS POST, token in Authorization e non URL, scope e revoca, idempotenza, lock, replay protection, rate limit, timeout misurati e fail-closed. Nessun deploy FTP automatico. Eventuale job operativo esterno si limita ai trigger autorizzati, non al prelievo di dati riservati su runner pubblico. Non affidarsi a set_time_limit o a background PHP dopo risposta. Nessun servizio esterno cron-job.org, Groq o Cloudflare Workers AI attivato; alternative solo previa verifica e approvazione.
- GitHub Secrets non autorizza il trasferimento di payload Amazon e non garantisce assenza di esposizione in log o artefatti. Non eseguire codice PR non fidato con secret; pin delle azioni, permessi minimi, runner pubblico solo con contenuti pubblicabili/fixture. https://docs.github.com/en/actions/reference/security/secure-use
- Modelli candidati: multilingual-e5-small per embedding di contenuti autorizzati; Qwen2.5-1.5B quantizzato per tag/testi; Transformers.js/ONNX. Verificare licenza esatta di pesi/conversione e benchmark CPU/RAM, qualità delle sette lingue, disponibilità e dimensione. Nessuna adozione automatica. Derivati da contenuti Amazon non diventano automaticamente proprietari perché prodotti dall'AI; inferenza locale, ASIN e TTL non bastano a conferire diritti. Scadenza rispettata anche a lettura, non solo cleanup schedulato; riuso dei guard già attivi. Per ricerca vettoriale occorre embedding query compatibile (oppure ricerca lessicale sui tag), indice separato per mercato/lingua e scadenza, nessun catalogo persistente non autorizzato nel browser.
- Il PDF suggerisce queste tecniche, non introduce nuove funzionalità approvate. Restano 34 requisiti, esclusi Deal Score e storico prezzi permanente. Nessuna v3.7.42 iniziata.
