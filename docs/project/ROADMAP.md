# Roadmap completa — percorso verso la conclusione

**Aggiornamento:** 22 dicembre 2026, baseline v3.7.46. Il target operativo concordato è verso v3.7.48; la numerazione storica fino alla .49 è una previsione, non obbliga a creare una release in più. Il piano non aggiunge requisiti né anticipa nuove implementazioni.

- [Roadmap originaria congelata (34 requisiti)](../ROADMAP-APPROVATA-2026-12-16.md): invariata.
- [Stato consolidato precedente](../ROADMAP-STATO-2026-12-22.md): fotografia del checkpoint, con precisazione sul ritiro delle segnalazioni e sospensione coupon.
- [Evidenze e gate](QA-EVIDENZE.md): criteri di verifica.
- [Registro delle decisioni](DECISIONI.md): scelte vincolanti e motivazioni.

## Piano macrofasi

**Release prevista** = numerazione del piano congelato del 16 dicembre (per le fasi 1–4 già concluse, non si inventano nuove assegnazioni). **Release effettiva / evidenza** = prima famiglia o ultimo checkpoint documentato del lavoro, anche solo parziale o del ritiro di una funzione; non implica installazione di ogni candidata, né completa realizzazione. Il trattino indica assenza di una release specifica attestata per quel requisito. Le famiglie .47–.49 rimangono riferimenti storici: il target operativo verso .48 non assegna automaticamente nuove release a gate ancora aperti. Fonte: [cronologia](CRONOLOGIA.md), [checkpoint finale](../../checkpoints/v3.7.46/README.md), [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md).

| Fase | Release prevista (storica) | Release effettiva / evidenza | Stato al checkpoint | Gate residuo |
|---|---|---|---|---|
| 1 — Sviluppo famiglia v3.7.31 | v3.7.31 (riferimento storico) | v3.7.31 | Conclusa | Preservare baseline storica |
| 2 — Collaudo e installazione | Non separata nella roadmap congelata | v3.7.31, accettata | Conclusa nel perimetro raggiunto | Test di regressione ogni release |
| 3 — Consolidamento backend | Non separata nella roadmap congelata | v3.7.31, chiusura accettata | Conclusa nel perimetro accettato | Preservare autorità, controlli e compatibilità |
| 4 — Replatform Next.js | Non separata nella roadmap congelata | v3.7.32–v3.7.41, chiusa su .41 | Conclusa nel perimetro accettato | Parità superfici e URL |
| 5.1 — Interoperabilità | v3.7.42 | v3.7.42 | Conclusa nel perimetro approvato | Mantenere contratti e risorse consentite |
| 5.2 — AI-Native | v3.7.43–v3.7.44 | v3.7.43.5, perimetro ridotto; v3.7.44.1 Smart Titles | Chiusa ridotta per decisioni successive | Non riaprire automaticamente le sperimentazioni |
| 5.3 — Evoluzione commerciale | v3.7.44–v3.7.45 | v3.7.44.2–v3.7.45.4, evidenze parziali | Sostanzialmente implementata con limiti documentati | Recuperare solo evidenze residue coerenti con decisioni |
| 5.4 — PWA/Fidelizzazione | v3.7.46 | v3.7.45.1–v3.7.46, consolidata in parte | Account e LKI consolidate | Prove end-to-end residue, ove applicabili |
| 5.5 — Performance/qualità | v3.7.47 | Evidenze parziali fino a v3.7.46; nessuna chiusura | Aperta | Misure, audit SEO, errori, accessibilità, analytics e asset |
| 6 — Frontend definitivo | v3.7.48 | — (rifiniture mirate, non restyling globale) | Programmata | Mockup approvato, design system, regressioni |
| 7 — Collaudo conclusivo | v3.7.49 (previsione storica) | — (target operativo verso .48; gate finale aperto) | Da svolgere | Accettazione globale e dossier finale |

La transizione C (.24–.27) e la risoluzione LKI (.28 e .46) sono attività di consolidamento trasversali concluse nel loro perimetro. La loro chiusura non chiude automaticamente 5.3, 5.4 o 5.5.

## Matrice completa: 34 requisiti originari

Legenda: **C** concluso nel perimetro accettato; **P** documentato o parzialmente verificato, con gate residuo; **R** chiusura ridotta o decisione storica, non implementazione integrale; **A** aperto; **E** escluso/ritirato per decisione utente. C/P significa funzionalità consolidata ma prove end-to-end specifiche residue.

| ID | Requisito | Release prevista (storica) | Release effettiva / evidenza | Stato | Azione / gate |
|---|---|---|---|---|---|
| 5.1.1 | OpenAPI 3.1 | v3.7.42 | v3.7.42 | C | Preservare documentazione e contratti |
| 5.1.2 | llms.txt | v3.7.42 | v3.7.42 | C | Mantenere allineamento editoriale |
| 5.1.3 | Documentazione API | v3.7.42 | v3.7.42 | C | Esempi sintetici, no risorse riservate |
| 5.1.4 | Accesso controllato alle risorse | v3.7.42 | v3.7.42 | C | Regressioni su limiti e accessi |
| 5.1.5 | MCP Gateway | v3.7.42 | v3.7.42 | C | Perimetro autorizzato, non compatibilità universale |
| 5.2.1 | AI Product Enrichment | v3.7.43 | v3.7.44.1 (Smart Titles) | C/R | Smart Product Titles Advanced; nessuna espansione implicita |
| 5.2.2 | AI Semantic Search | v3.7.44 | v3.7.43.x (autocomplete) | R | Autocomplete attivo; full semantic non attestata |
| 5.2.3 | Gift Finder | v3.7.44 | v3.7.43.5 (rollback) | E | Rimosso; non riproporre salvo decisione |
| 5.2.4 | Orama / Fuse.js | v3.7.44 | — (adozione non attestata) | R | Alternativa non assunta come dipendenza |
| 5.2.5 | Traduzione contestuale AI | v3.7.43 | v3.7.43–.46 (lingue; non AI integrale) | R | Sette lingue collaudate, full AI translation non attestata |
| 5.2.6 | Guide intelligenti | v3.7.44 | — (AI non attestata) | R | Non espandere il perimetro |
| 5.2.7 | GitHub Actions AI Pipeline | v3.7.43 | v3.7.46 (QA pubblica; non AI operativa) | R | CI pubblica sintetica, non elaborazione operativa privata |
| 5.2.8 | AI Code Review | v3.7.43 | Iter di sviluppo fino a v3.7.46 (non automazione completa) | R | Revisione nel processo; automazione completa non attestata |
| 5.3.1 | Ricerca intelligente MySQL | v3.7.44 | Famiglia v3.7.44 (gate percorso/ranking) | P | Verificare percorso/ranking/fallback attivi se ancora richiesto |
| 5.3.2 | Directory brand | v3.7.45 | v3.7.44.2–.44.3 | C | Collaudo famiglia .44; preservare |
| 5.3.3 | Schede dedicate ASIN | v3.7.45 | v3.7.44.2–.45.x (rifiniture) | C | Collaudo famiglia .44; preservare |
| 5.3.4 | Coupon evoluti | v3.7.45 | v3.7.45.1–.45.4 (flusso automatico sospeso) | P | Fonte autorizzata e validità; flusso automatico sospeso, nessuna attivazione implicita |
| 5.3.5 | Segnalazione offerte | v3.7.45 | v3.7.45.3–.45.4 (ritiro) | E | Funzione pubblica esplicitamente rimossa; registrare decisione senza riaprirla |
| 5.3.6 | Prodotti simili | v3.7.45 | Famiglia v3.7.44 | C | Collaudo famiglia .44; preservare |
| 5.4.1 | Service Worker | v3.7.46 | Famiglia v3.7.45; consolidata v3.7.46 | C/P | Cache limitata e regressioni |
| 5.4.2 | Web Push e VAPID | v3.7.46 | v3.7.45.1–.45.4 (predisposizione; E2E residuo) | P | Opt-in/revoca e consegna end-to-end documentata |
| 5.4.3 | Preferiti sincronizzati | v3.7.46 | v3.7.45.x → v3.7.46 (Account) | C/P | Intenti persistenti; prova cross-device autorizzata |
| 5.4.4 | Alert personalizzati | v3.7.46 | v3.7.45.28 → v3.7.46 (LKI e UI) | C/P | Soglie/LKI consolidate; prove-notifica residue senza polling continuo |
| 5.5.1 | Core Web Vitals | v3.7.47 | — (gate globale non chiuso) | A | Baseline prestazioni, misure e confronti |
| 5.5.2 | SEO strutturata | v3.7.47 | v3.7.41 e baseline v3.7.46 (parità; audit residuo) | P | Audit metadata, canonical, hreflang, sitemap e structured data |
| 5.5.3 | Monitoraggio errori | v3.7.47 | Famiglia v3.7.45 e v3.7.46 (diagnostica; audit residuo) | P | Diagnostica minimizzata e sanitizzata |
| 5.5.4 | Browser e accessibilità | v3.7.47 | v3.7.46 (suite parziali documentate) | P | Suite globale, tastiera, focus, contrasto e mobile |
| 5.5.5 | Analytics first-party | v3.7.47 | — (first-party non attestato) | A | Finalità, privacy/consenso, metriche aggregate |
| 5.5.6 | Ottimizzazione immagini proprie | v3.7.47 | — (gate globale non chiuso) | A | Misure, diritti e formati appropriati |
| 6.1 | Radix UI | v3.7.48 | — (adozione da valutare) | A | Valutare primitive strettamente utili |
| 6.2 | Lucide Icons | v3.7.48 | v3.7.46 (iconografia Account; non globale) | P | Coerenza e attribuzioni |
| 6.3 | Grafici SVG / Chart.js | v3.7.48 | — (implementazione non attestata) | A | Solo comparazioni consentite, no storico prezzo permanente |
| 6.4 | Design System | v3.7.48 | v3.7.46 (UI Account; non sistema globale) | P | Token, stati, componenti e convenzioni comuni |
| 6.5 | Restyling DealSeek-inspired | v3.7.48 | — (restyling globale non avviato) | A | Mockup originale da approvare, poi implementare |

**Riconciliazione storica:** la fotografia del 22 dicembre qualificava 5.3.5 come parziale sulla base della moderazione documentata. La revisione della decisione diretta precedente ha riscontrato che l'owner ha richiesto la rimozione della funzione pubblica e ha confermato il relativo intervento nella famiglia v3.7.45. Viene quindi registrata come ritirata nel perimetro corrente, senza cancellare il requisito originario o la sua storia. Il flusso coupon automatico è stato esplicitamente rinviato, non dichiarato operativo.

## Sequenza consigliata: lavorare sui gate, non sulle micro-release

| Tranche di lavoro | Obiettivo | Esito richiesto prima di accorpamento/rilascio |
|---|---|---|
| 0 — Baseline | Allineare .46 e distinguere evidenze già acquisite | Inventari e checkpoint, niente riapertura di LKI o C |
| 1 — Verifiche residue 5.3/5.4 | Recuperare prove su percorso ricerca, coupon già ammessi, Web Push e sincronizzazione | Esiti documentati o deroga esplicita, senza nuove integrazioni |
| 2 — 5.5 | Audit misurato e ottimizzazioni mirate | Performance, SEO, errori, accessibilità, immagini proprie, analytics minimizzata e collaudi |
| 3 — 6 | Progettare e realizzare frontend definitivo | Mockup approvato, token, transizione incrementale e parità funzionale |
| 4 — 7 | Collaudo globale e chiusura | Gate accettati, evidenze, limitazioni, documentazione e kit finale |

Questa sequenza è una proposta operativa; non implica cinque release né scadenze fisse. Accorpare gli interventi compatibili per minimizzare l'impatto sull'utente, ma non comprimere i collaudi. La pulizia DB è una possibile attività separata, non autorizza DDL o cancellazioni. Nessun budget aggiuntivo, nuovo provider o produzione automatica.

## Come aggiornare

Conservare la matrice di 34 ID. Per ogni modifica indicare decisione, release/checkpoint effettivo, prova e stato; mantenere invariata la colonna della previsione storica. Aggiornare le future release operative soltanto dopo un'assegnazione o un checkpoint documentato. Non cambiare la roadmap congelata; se un requisito è sospeso o escluso annotare motivo e data, senza cancellarne la traccia. Percentuali e date storiche restano stime, non misure correnti.
