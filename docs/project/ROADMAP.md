# Roadmap completa — percorso verso la conclusione

**Aggiornamento documentale:** 23 dicembre 2026, baseline v3.7.46. Il target operativo concordato è verso v3.7.48; la numerazione storica fino alla .49 è una previsione, non obbliga a creare una release in più. Il piano non aggiunge requisiti né anticipa nuove implementazioni.

- [Roadmap originaria congelata (34 requisiti)](../ROADMAP-APPROVATA-2026-12-16.md): invariata.
- [Stato consolidato precedente](../ROADMAP-STATO-2026-12-22.md): fotografia del checkpoint, con precisazione sul ritiro delle segnalazioni e sospensione coupon.
- [Evidenze e gate](QA-EVIDENZE.md): criteri di verifica.
- [Quadro d’insieme](QUADRO-AVANZAMENTO.md): priorità, vincoli e miglioramenti senza espansioni implicite.
- [Audit di completezza del 23 dicembre](AUDIT-COMPLETEZZA-2026-12-23.md): evidenze, rischi e interventi documentali.
- [Registro delle decisioni](DECISIONI.md): scelte vincolanti e motivazioni.

## Piano macrofasi

**Legenda visiva permanente:** ✅ **Grassetto** = implementato e concluso nel perimetro accettato (C o C/R). 🚧 Work in progress... = intervento in corso o con verifica residua (P/C/P); non significa necessariamente che si stia lavorando in questo momento. ❌ *Corsivo* = escluso, bocciato o ritirato (E). ⏸️ = sospeso esplicitamente; ○ = da avviare (A); ↪ = ridimensionato, non attivo nel perimetro originale (R). Nessuna spunta per gli ultimi cinque casi.

**Release realizzata** = versione in cui l'intervento è documentato come implementato nel perimetro indicato. Una cella vuota significa che non è associata una release effettiva: attività non implementata, non attestata, ritirata o ancora da assegnare. Per i requisiti parziali indichiamo soltanto la componente effettivamente realizzata; non attribuiamo loro una chiusura. La previsione storica rimane nella [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md), senza assegnare adesso release future. Fonte: [cronologia](CRONOLOGIA.md) e [checkpoint finale](../../checkpoints/v3.7.46/README.md).

| Fase | Release realizzata | Stato al checkpoint | Gate residuo |
|---|---|---|---|
| ✅ **1 — Sviluppo famiglia v3.7.31** | v3.7.31 | Conclusa | Preservare baseline storica |
| ✅ **2 — Collaudo e installazione** | v3.7.31, accettata | Conclusa nel perimetro raggiunto | Test di regressione ogni release |
| ✅ **3 — Consolidamento backend** | v3.7.31, chiusura accettata | Conclusa nel perimetro accettato | Preservare autorità, controlli e compatibilità |
| ✅ **4 — Replatform Next.js** | v3.7.32–v3.7.41, chiusa su .41 | Conclusa nel perimetro accettato | Parità superfici e URL |
| ✅ **5.1 — Interoperabilità** | v3.7.42 | Conclusa nel perimetro approvato | Mantenere contratti e risorse consentite |
| ✅ **5.2 — AI-Native** | v3.7.43.5, perimetro ridotto; v3.7.44.1 Smart Titles | Chiusa ridotta per decisioni successive | Non riaprire automaticamente le sperimentazioni |
| 🚧 5.3 — Evoluzione commerciale | v3.7.44.2–v3.7.45.4, evidenze parziali | Work in progress... — Sostanzialmente implementata con limiti documentati | Recuperare solo evidenze residue coerenti con decisioni |
| 🚧 5.4 — PWA/Fidelizzazione | v3.7.45.1–v3.7.46, consolidata in parte | Work in progress... — Account e LKI consolidate | Prove end-to-end residue, ove applicabili |
| 🚧 5.5 — Performance/qualità |  | Work in progress... — In corso, non conclusa | Misure, audit SEO, errori, accessibilità, analytics e asset |
| ○ *6 — Frontend definitivo* |  | Programmata | Mockup approvato, design system, regressioni |
| ○ *7 — Collaudo conclusivo* |  | Da svolgere | Accettazione globale e dossier finale |

La transizione C (.24–.27) e la risoluzione LKI (.28 e .46) sono attività di consolidamento trasversali concluse nel loro perimetro. La loro chiusura non chiude automaticamente 5.3, 5.4 o 5.5.

## Matrice completa: 34 requisiti originari

Legenda: **C** concluso nel perimetro accettato; **P** documentato o parzialmente verificato, con gate residuo; **R** chiusura ridotta o decisione storica, non implementazione integrale; **A** aperto; **E** escluso/ritirato per decisione utente. C/P significa funzionalità consolidata ma prove end-to-end specifiche residue.

| ID | Requisito | Release realizzata | Stato | Azione / gate |
|---|---|---|---|---|
| 5.1.1 | ✅ **OpenAPI 3.1** | v3.7.42 | C | Preservare documentazione e contratti |
| 5.1.2 | ✅ **llms.txt** | v3.7.42 | C | Mantenere allineamento editoriale |
| 5.1.3 | ✅ **Documentazione API** | v3.7.42 | C | Esempi sintetici, no risorse riservate |
| 5.1.4 | ✅ **Accesso controllato alle risorse** | v3.7.42 | C | Regressioni su limiti e accessi |
| 5.1.5 | ✅ **MCP Gateway** | v3.7.42 | C | Perimetro autorizzato, non compatibilità universale |
| 5.2.1 | ✅ **AI Product Enrichment** | v3.7.44.1 (Smart Titles) | C/R | Smart Product Titles Advanced; nessuna espansione implicita |
| 5.2.2 | ↪ AI Semantic Search |  | R — Ridimensionato | Autocomplete attivo; full semantic non attestata |
| 5.2.3 | ❌ *Gift Finder* |  | E — Escluso / ritirato | Rimosso; non riproporre salvo decisione |
| 5.2.4 | ↪ Orama / Fuse.js |  | R — Ridimensionato | Alternativa non assunta come dipendenza |
| 5.2.5 | ↪ Traduzione contestuale AI |  | R — Ridimensionato | Sette lingue collaudate, full AI translation non attestata |
| 5.2.6 | ↪ Guide intelligenti |  | R — Ridimensionato | Non espandere il perimetro |
| 5.2.7 | ↪ GitHub Actions AI Pipeline |  | R — Ridimensionato | CI pubblica sintetica, non elaborazione operativa privata |
| 5.2.8 | ↪ AI Code Review |  | R — Ridimensionato | Revisione nel processo; automazione completa non attestata |
| 5.3.1 | 🚧 Ricerca intelligente MySQL |  | P — Work in progress... | Implementazione MySQL riscontrata nella baseline ricostruita; verificare percorso/ranking/fallback attivi, senza reimplementazione |
| 5.3.2 | ✅ **Directory brand** | v3.7.44.2–.44.3 | C | Collaudo famiglia .44; preservare |
| 5.3.3 | ✅ **Schede dedicate ASIN** | v3.7.44.2–.45.x (rifiniture) | C | Collaudo famiglia .44; preservare |
| 5.3.4 | ⏸️ *Coupon evoluti* |  | P — Sospeso | SOSPESA per decisione utente, nel perimetro automatico; verificare percorso già autorizzato o formalizzare il rinvio, nessuna riattivazione implicita |
| 5.3.5 | ❌ *Segnalazione offerte* |  | E — Escluso / ritirato | Funzione pubblica esplicitamente rimossa; registrare decisione senza riaprirla |
| 5.3.6 | ✅ **Prodotti simili** | Famiglia v3.7.44 | C | Collaudo famiglia .44; preservare |
| 5.4.1 | 🚧 Service Worker | Famiglia v3.7.45; consolidata v3.7.46 | C/P — Work in progress... | Cache limitata e regressioni |
| 5.4.2 | 🚧 Web Push e VAPID | v3.7.45.4 (componenti Web Push; collaudo end-to-end ancora aperto) | P — Work in progress... | Opt-in/revoca e consegna end-to-end da documentare |
| 5.4.3 | 🚧 Preferiti sincronizzati | v3.7.45.x → v3.7.46 (Account; sincronizzazione da verificare) | C/P — Work in progress... | Intenti persistenti; prova cross-device autorizzata |
| 5.4.4 | 🚧 Alert personalizzati | v3.7.45.28 → v3.7.46 (LKI e UI) | C/P — Work in progress... | Soglie/LKI consolidate; prove-notifica residue senza polling continuo |
| 5.5.1 | ○ *Core Web Vitals* |  | A — Da avviare | Baseline prestazioni, misure e confronti |
| 5.5.2 | 🚧 SEO strutturata |  | P — Work in progress... | Audit metadata, canonical, hreflang, sitemap e structured data |
| 5.5.3 | 🚧 Monitoraggio errori |  | P — Work in progress... | Diagnostica minimizzata e sanitizzata |
| 5.5.4 | 🚧 Browser e accessibilità | v3.7.46 (test browser eseguiti; accessibilità globale aperta) | P — Work in progress... | Suite globale, tastiera, focus, contrasto e mobile |
| 5.5.5 | ○ *Analytics first-party* |  | A — Da avviare | Finalità, privacy/consenso, metriche aggregate |
| 5.5.6 | ○ *Ottimizzazione immagini proprie* |  | A — Da avviare | Misure, diritti e formati appropriati |
| 6.1 | ○ *Radix UI* |  | A — Da avviare | Valutare primitive strettamente utili |
| 6.2 | 🚧 Lucide Icons | v3.7.46 (adozione iconografia Account; non globale) | P — Work in progress... | Coerenza e attribuzioni |
| 6.3 | ○ *Grafici SVG / Chart.js* |  | A — Da avviare | Solo comparazioni consentite, no storico prezzo permanente |
| 6.4 | 🚧 Design System |  | P — Work in progress... | Token, stati, componenti e convenzioni comuni |
| 6.5 | ○ *Restyling DealSeek-inspired* |  | A — Da avviare | Mockup originale da approvare, poi implementare |

**Riconciliazione storica:** la fotografia del 22 dicembre qualificava 5.3.5 come parziale sulla base della moderazione documentata. La revisione della decisione diretta precedente ha riscontrato che l'owner ha richiesto la rimozione della funzione pubblica e ha confermato il relativo intervento nella famiglia v3.7.45. Viene quindi registrata come ritirata nel perimetro corrente, senza cancellare il requisito originario o la sua storia. Il flusso coupon automatico è stato esplicitamente rinviato, non dichiarato operativo.

## Sequenza consigliata: lavorare sui gate, non sulle micro-release

| Tranche di lavoro | Obiettivo | Esito richiesto prima di accorpamento/rilascio |
|---|---|---|
| 0 — Baseline | Allineare .46 e distinguere evidenze già acquisite | Inventari e checkpoint, niente riapertura di LKI o C |
| ✅ **1 — Verifiche residue 5.3/5.4** | Recuperare prove su percorso ricerca, coupon già ammessi, Web Push e sincronizzazione | Esiti documentati o deroga esplicita, senza nuove integrazioni |
| ✅ **2 — 5.5** | Audit misurato e ottimizzazioni mirate | Performance, SEO, errori, accessibilità, immagini proprie, analytics minimizzata e collaudi |
| ✅ **3 — 6** | Progettare e realizzare frontend definitivo | Mockup approvato, token, transizione incrementale e parità funzionale |
| ✅ **4 — 7** | Collaudo globale e chiusura | Gate accettati, evidenze, limitazioni, documentazione e kit finale |

Questa sequenza è una proposta operativa; non implica cinque release né scadenze fisse. Accorpare gli interventi compatibili per minimizzare l'impatto sull'utente, ma non comprimere i collaudi. La pulizia DB è una possibile attività separata, non autorizza DDL o cancellazioni. Nessun budget aggiuntivo, nuovo provider o produzione automatica.

## Come aggiornare

Conservare la matrice di 34 ID. Applicare sempre la legenda visiva permanente: ✅ e grassetto solo a C e C/R accettati; 🚧 con “Work in progress...” ai P/C/P non sospesi; ❌ ai ritirati/esclusi; ⏸️ agli esplicitamente sospesi; ○ ai da avviare; ↪ ai ridimensionati. Gli stati sono basati su evidenza, non sulla sola pianificazione. Applicare ad ogni intervento il [protocollo di aggiornamento obbligatorio](PROTOCOLLO-AGGIORNAMENTI.md) e registrare il risultato nel [CHANGELOG](../../CHANGELOG.md). Per ogni modifica indicare decisione, release/checkpoint effettivo, prova e stato. Lasciare vuota la colonna release per i punti non ancora implementati o senza evidenza di implementazione; non attribuire release future. Preservare la previsione storica nel documento congelato. Non cambiare la roadmap congelata; se un requisito è sospeso o escluso annotare motivo e data, senza cancellarne la traccia. Percentuali e date storiche restano stime, non misure correnti.
