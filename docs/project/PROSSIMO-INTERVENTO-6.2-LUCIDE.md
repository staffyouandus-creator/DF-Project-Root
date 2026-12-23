# Prossimo intervento approvato — 6.2 Lucide Icons

**Decisione del responsabile, 23 dicembre 2026:** il primo requisito da completare nella prossima sessione è **6.2 — 🚧 Lucide Icons · 75% (3/4 gate)**. La priorità anticipa questo intervento mirato rispetto alla sequenza 5.3/5.4; non avvia il restyling generale 6, non modifica il target complessivo né assegna una nuova release. La baseline rimane v3.7.46.

## Stato e risultato atteso

**Già acquisiti:**

- [x] Icone Lucide già adottate nell’Account Center.
- [x] Attribuzioni delle icone incluse nel sottoinsieme pubblico approvato.

**Da completare:**

- [x] Gate 3 — Inventario, provenienza, criteri di uniformazione e compatibilità preventiva verificati.
- [ ] Gate 4 — Mockup approvato e candidato integrato/collaudato sinteticamente; precheck dei byte installati, collaudo finale e accettazione dell’owner residui.

La [matrice e la checklist corrente](ROADMAP.md#checklist-per-fase) e [AVANZAMENTO-GATE](AVANZAMENTO-GATE.md) restano la fonte degli stati effettivi. I tre gate acquisiti non equivalgono a una certificazione del sito live né al 75% delle icone sostituite. Non marcarne altri conclusi senza evidenze.

## Evidenze del candidato (23 dicembre 2026)

- Baseline source-only verificata integralmente, 1.660/1.660 SHA-256; versione applicativa .46 riscontrata dall’owner. Mockup approvato, iconografia Account e icona In evidenza preservate.
- Candidato privato di 49 sostituzioni con manifest prima/dopo, precheck e rollback verificati; nessuna nuova release, nessun deploy.
- Next 16.5.1: 635/635 pagine (632 applicative, 3 tecniche), 616 frammenti byte-identici e 16 modificati solo nei glifi; 462/462 attivazioni effettive PHP e 170/170 entry valide. Prove negative di fingerprint/bundle e suite browser su fixture. Vedi [QA](QA-EVIDENZE.md).
- Portare a precheck/accettazione questo candidato, senza ripetere l’inventario e senza applicare in produzione automaticamente. L’ultima versione installata è attestata dall’owner; corrispondenza byte dei file installati e collaudo finale distinti.

## Percorso operativo (storico e regola da mantenere)

1. **Preflight e verifica della baseline.** Aprire il riferimento source-only completo in Draft privata o kit offline verificato; rispettare [guida di ripartenza](RIPARTENZA-SENZA-CHAT.md), checkpoint e vincoli. Verificare manifest e reale versione installata prima di una patch; non presumere una corrispondenza dal solo GitHub. Separare preflight da altri interventi P0, che non sono automaticamente autorizzati.
2. **Gate 3 — audit/inventario in sola lettura.** Censire include PHP, template/JS, CSS, componenti Next esportati e asset SVG/immagini. Per ciascun uso: superficie, azione, set/provenienza/diritti, stile/dimensione/stato, label accessibile, duplicazione e possibile equivalente Lucide; indicare eventuali eccezioni (loghi, bandiere, marchi e asset non sostituibili o funzionali). Coprire header, navigazione, Search/Compare, catalogo/brand/ASIN, Hub e Blog, Account e Admin dove pertinenti secondo il [registro funzionalità](REGISTRO-FUNZIONALITA.md). Conservare la mappa dettagliata privatamente, pubblicare soltanto la sintesi autorizzata. Confrontare con UI già approvata; non cancellare asset o dipendenze in questo passaggio.
3. **Proposta di uniformazione e approvazione.** Mostrare esempi concreti prima/dopo su fixture, ad es. navigazione, azioni card, preferiti, alert, controlli dialogo e lightbox. Definire convenzioni dimensionali, significato, stroke, allineamento e stati senza imporre un restyling generale; preservare l'iconografia Account approvata salvo esplicita decisione. Presentare eccezioni, impatto e compatibilità/licenze; attendere approvazione del mockup prima dell'integrazione globale del gate 4.
4. **Gate 4 — integrazione incrementale.** Solo dopo approvazione, applicare la soluzione concordata ai componenti pertinenti, riutilizzare i meccanismi esistenti, evitare nuove dipendenze o chiamate esterne non necessarie. Non alterare semantica dei comandi, link, privacy, autenticazione, prezzi, dati, LKI, tabelle, cache, provider o URL; preservare PHP e Next. Non avviare Radix UI, grafici o design system generale senza decisione distinta.
5. **QA e accettazione.** Fare confronto visivo desktop/mobile su sette lingue e percorsi rappresentativi, parità PHP/Next ove applicabile, test di azioni e stati, nomi/etichette, contrasto, tastiera, focus, controlli decorativi e assistive technology per le icone modificate. Verificare che gli asset e le attribuzioni siano autorizzati, che non manchino icone e che non siano introdotti regressioni, richieste esterne o codice strategico nella CI pubblica. Usare fixture, non dati commerciali reali; prove live distinte e autorizzate. Documentare esito, limiti ed eventuali deroghe, approvazione dell'owner e rollback.
6. **Registrazione e rilascio eventuale.** Aggiornare Draft privata con il sorgente realmente modificato e inventario; Root con evidenze sanificate, CHANGELOG, roadmap e gate effettivamente chiusi, ove occorre QA separata e pin esatto. Ricalcolare le percentuali tramite il verificatore documentale, non inventare una release. Fornire solo la patch incrementale compatibile AlterVista/Windows, manifest/hash/precheck e rollback se esistono modifiche operative. Nessun deploy automatico. Il requisito è concluso solo dopo la prova dei gate 3 e 4 e l'accettazione prevista. Successivamente riprendere 5.3/5.4, 5.5, restante fase 6 e 7 secondo le decisioni correnti.

**Vincoli:** budget incrementale €0; singola linea di sviluppo; separazione dei repository, riservatezza dei sorgenti completi, test senza regressioni; nessun avvio globale della fase 6 o nuova release attraverso il solo presente documento. Vedi [UI/UX](UI-UX.md), [QA](QA-EVIDENZE.md), [protocollo](PROTOCOLLO-AGGIORNAMENTI.md).
