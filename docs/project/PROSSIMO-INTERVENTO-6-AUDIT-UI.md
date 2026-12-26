# Fase 6 — Audit Radix UI e Design System (26 dicembre 2026)

**Vincolo:** conservare identico l'aspetto e il comportamento attuale. Audit effettuato sul sorgente accettato, senza modifica frontend o installazione di dipendenze in produzione.

## Inventario e prove

37 CSS analizzati (33 progetto, 4 vendor; alcuni storici/compatibilità, non tutti caricati insieme), 227 nomi di custom properties, 16 condivisi tra più scope; 138 nomi con dichiarazioni/valori multipli anche per temi e breakpoint intenzionali. 50 replay Chromium di 16 superfici pubbliche campionate, 7 lingue, viewport 320, 390, 768 e 1440, incluse 8 riproduzioni dark simulate; nessun overflow nel campione. Il replay usa markup catturato e CSS locali, non esegue script commerciali né certifica tutte le interazioni o i temi reali. 

- Fondazione esistente: 19 token `--df-ui-*`, palette brand/ink/muted/line, Roboto e Lane, raggi 10/12/15/pill, spazi 4/8/12/16/24, ombre. Mantenere override e colori effettivi con contrasto approvato; non imporre retroattivamente un valore unico.
- Menu lingua: confronto offline nativo contro Radix DropdownMenu RadioGroup. 44/44 verifiche (11 per variante e viewport 390/1440: apertura/tastiera/focus/chiusura/selezione); zero violazioni axe nella fixture, delta geometrico massimo 0,25 px. Non è verifica accessibilità completa.
- Dialog Account: dialogo nativo con regole esplicite di chiusura/focus e flussi protetti; non sostituire senza necessità.
- Search/Compare: suggerimenti asincroni e combobox con tastiera, non equivalenti a Select. Mega menu, caroselli, filtri, amministrazione, lightbox: conservare i contratti esistenti; valutare nuove primitive solo in caso di beneficio.

## Compatibilità e peso

Il Next static export corrente può ospitare isole React interattive compilate in anticipo; sull'hosting PHP non si presuppone un server Node. Radix Primitives è MIT e non impone stili; Radix Themes invece cambierebbe la grafica. React 19.2.1 è già presente in alcuni bundle separati, 18.3.1 nella galleria. La condivisione runtime deve essere deliberata, non data per scontata.

| Bundle di prova standalone | gzip | Incremento rispetto a React |
|---|---:|---:|
| React + createRoot | 60.237 B | — |
| Radix Dialog | 80.607 B | 20.370 B |
| Radix Popover | 91.876 B | 31.639 B |
| Radix DropdownMenu | 97.041 B | 36.804 B |

Misure di build minificata isolata, non traffico live. Per il menu lingua nativo già funzionante, nessun vantaggio misurato che giustifichi il costo aggiuntivo; l'adozione selettiva resta possibile per nuove interazioni complesse.

## Proposta in attesa di decisione

1. Consolidare le basi Design System come alias semantici conservativi e documentare componenti/stati/breakpoint; uguaglianza dei valori effettivi rispetto alla baseline, incluse varianti intenzionali.
2. Conservare controlli attuali che superano i test; adottare Radix Primitives solo dove apporta un beneficio dimostrabile, lazy load se pertinente.
3. Prima di ogni integrazione, confronto screenshot/geometry, tastiera, focus, accessibilità, 7 lingue, tema e regressioni dei contratti; nessun cambiamento grafico generale senza approvazione.

Fonti ufficiali: [Radix Primitives](https://www.radix-ui.com/primitives/docs/overview/introduction), [styling](https://www.radix-ui.com/primitives/docs/guides/styling), [DropdownMenu](https://www.radix-ui.com/primitives/docs/components/dropdown-menu), [Dialog](https://www.radix-ui.com/primitives/docs/components/dialog), [Next static export](https://nextjs.org/docs/app/guides/static-exports).

## Pulizia separata

Quattro versioni precedenti del lightbox risultavano presenti anche live ma non referenziate dal sorgente attivo. Candidata -436.591 byte, 1.653 file dopo la rimozione; per conservare compatibilità cache, quattro URL alias 302 verso la versione attiva. 34 controlli HTTP Apache 2.4.72 (16 alias e 18 estranei) e 48 assert Chromium (3 versioni URL, 2 viewport, 8 per scenario) positivi in fixture. Attendere installazione e controllo live prima di cancellare i quattro file; nessun pacchetto rollback richiesto. Non cancellare altre risorse o dati.
