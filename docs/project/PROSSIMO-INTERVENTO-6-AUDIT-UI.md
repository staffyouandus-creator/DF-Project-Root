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

## 26 dicembre 2026 — candidata Radix Home

- Owner sceglie esplicitamente integrazione pilota alle 13:45 CET; scope Home, selettore lingue. Mantiene CSS e navigazione originale, fallback nativo automatico se modulo o CSS indisponibile, attivazione differita finché menu interagito. Altre pagine mantengono il comportamento nativo. 7 file patch (5 nuovi, 2 sostituiti), candidata privata 97c74c44d5268176cdb3fa6d4c6a928cc7c7e7fe, 1.662 sorgenti previsti sulla baseline accettata immagini, indipendente dalla candidata pulizia file.
- 13/13 tag PHP 8.0.30; 970/970 controlli Chromium in 59 scenari, 28 coppie 7 lingue/4 larghezze e tre fallback; geometry menu identica e screenshot IT 390/1440 pixel identici, zero violazioni axe circoscritte al selettore. Delta y chiuso massimo 2 px da posizione scroll; 15 coppie mostrano ritaglio orizzontale preesistente (conservato per parità, proporre correzione separata). Peso gzip del modulo 97.850 B, loader 723 B e CSS 290 B.
- Nessun deploy automatico, nessun DB/provider/.htaccess coinvolto, 6.1 resta 67% fino ad accettazione. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/315a630eb7834a39bf406c6c8046ed2302e5c524).


## 26 dicembre 2026 — pilota installato e correzione freccia candidata

- Owner conferma installazione alle 13:55 CET e segnala assenza effetto rotazione freccina. Pin tecnico installato 97c74c44d5268176cdb3fa6d4c6a928cc7c7e7fe; 7/7 sonde live, 5 asset nuovi byte-identici, loader Home presente e Search nativa. Non ancora accettato.
- Riproduzione precedente: angolo aperto 0°; candidata 2d5e7f756c8219d0ec01b52ae05a4e89df50837d, 3 sostituzioni CSS/loader/manifest (cache revision e SRI aggiornate, bundle intatto). Riproduce il megamenu 180°/150 ms ease, ritorno 0°, rispetto reduced motion; 294/294 verifiche dopo correzione, 28 scenari 7 lingue, 2 viewport, 2 preferenze movimento; 10/10 riproduzione precedente e 13/13 PHP 8.0.30. Nessuna modifica layout, DB, provider o .htaccess. Attesa installazione e accettazione, 6.1 resta 67%. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/a19d6d048c779b25ef9ae296d2ae1529efd2e457).

