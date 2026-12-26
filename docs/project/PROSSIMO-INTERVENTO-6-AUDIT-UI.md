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


## 26 dicembre 2026 — Radix accettato e candidata bordo finestra

- Owner conferma 14:00 funzionamento della rotazione e dispone prosecuzione. 5/5 live: tre asset byte-identici e due percorsi. Pin accettato 1f8bc8e9760ace3c403a430a8f2e2dfbfd3b01f7, tree b0ac32e0965b5bdf7fbd7f35d113614eb525ac6e, 1.662 sorgenti. 6.1 100% (3/3) nel perimetro pilota Home; fase 6 52%, Design System 60%, 34 requisiti originari invariati.
- Candidata 5ce8a4ad7e1ab5ba48728ba0dc15725468ef9225 correzione bordo orizzontale menu lingua nativo/Radix, solo se fuori viewport. 823/823 Chromium (68 scenari principali + 1 CSP; 56 Home, 7 lingue, 4 viewport, Search/Compare campionati), 13/13 PHP 8.0.30; 32 posizioni corrette e 30 già visibili immutate nella matrice principale; 3 file patch, 1.663 sorgenti previsti. Attesa installazione/collaudo live; no DB/provider/.htaccess, pulizia asset distinta. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/bb08b330b93f144b469791a602f1e1307486d016).


## 26 dicembre 2026 — viewport installato, proposta header approvata e candidata

- Guard viewport 5ce8a4ad7e1ab5ba48728ba0dc15725468ef9225 installato, 3/3 live (guard byte-identico, Home Radix e Search nativa). Owner segnala bordo durante hover; riprodotto outline focus-visible sulle opzioni puntate a causa del roving focus Radix, non del riposizionamento. Correzione distingue puntatore e tastiera, conserva forced colors e indicatori di focus.
- Owner propone nuove diciture 14:05, approva mockup sette lingue 14:08 e bordo 1px discreto 14:10. 42/42 combinazioni mockup; IT 1440 form 564→491px, a 390 resta 358px; nessuna sovrapposizione. Dizionario header circoscritto, invarianti link e form; bordo token esistente e stati invariati.
- Candidata b58b007b017eb64069c199b9ca1ca04e3c7be4e0, 7 file (2 nuovi), tree 41ca4f96e5bb3745791713ee5fe83cf947076d82, 1.665 sorgenti previsti. 49/49 rendering header PHP 8.0.30 identici esclusi due label, 642/642 Chromium su 54 casi, di cui 14 hover/focus; nessuna modifica bundle, guard, fingerprint Next, DB/provider/.htaccess. Attesa installazione e accettazione. 6.1 resta conclusa nel perimetro pilota accettato; 6.4 non chiusa implicitamente. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/6fc863e166415fa2569846611c230bf5baea2fb3).


## 26 dicembre 2026 — header installato e proposta 6.4

- Conferma installazione dell’owner 14:28 CET e autorizzazione a proseguire. Pin privato 5e0d2c6019aa5e340d80c7bb47649ff25294d745, tree 41ca4f96e5bb3745791713ee5fe83cf947076d82, 1.665 sorgenti. Verifica HTTP passiva 4/4 asset byte-identici, 10/10 pagine con label e revisioni corrette (sette lingue Home; Search, Compare, Blog IT); Radix solo Home, fallback nativo nelle altre pagine. Nessuna nuova chiamata provider. Hover/focus verificati in fixture, non simulati in produzione. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/9f466577c53fa88d60fb7cae7c7ef9ca42a45287).
- Proposta 6.4: riuso dei 19 token `--df-ui-*` già definiti, mappatura soltanto per equivalenza esatta e mantenimento varianti locali: footer scuro, verde Compare, raggi speciali, contrasto accessibile, hover/focus/active, responsive, sette lingue. Mockup illustrativa prima/dopo su 1200 e 390 px: equivalenza stili e dimensioni, nessun overflow; non è patch né prova di parità globale. Attesa approvazione per l'integrazione incrementale; gate 4 non ancora chiuso. Passo successivo dopo approvazione: inventario riferimenti equivalenti, selezione per componenti e confronto stili calcolati, screenshot e comportamento con rollback tecnico di ogni modifica prima del rilascio, senza toccare il layout.
- Pulizia separata: quattro risorse obsolete 404 alle sonde HEAD; non dedurre cancellazione fisica o installazione alias. Nessuna cancellazione automatica.


## 26 dicembre 2026 — Design System approvato e candidata conservativa

- Owner approva esplicitamente la proposta alle 14:34 CET con grafica identica; 6.4 4/5 gate, 80%; fase 6 56%. Riferimento ai 19 token esistenti, solo equivalenze di valori esatti con fallback originale. 520 dichiarazioni in 11 CSS, verifica roundtrip byte-identico dopo inversione, mantenuti selettori/ordine, stati, temi, valori specifici e contrasto. Vendor, Admin e Hub separati non modificati; nessuna modifica JS, DB, provider o .htaccess. Revisioni asset e tre import compatibili aggiornati.
- Candidata privata 4a835fa6a56428cd536057519baa8bb0ae7a195c, tree f0640493390c9d52b63366fefa301c02f27109d4, 1.665 sorgenti. Patch ZIP DOS/Windows: 24 sostituzioni, 296.084 B, SHA256 90b1a9b143d0f12ef663cbbaa13ef8781cbae190f56f28f14f6fe3d7a23c004e, CRC e hash verificati. 462/462 frammenti Next attivi in PHP 8.0.30 su 7 mercati, HTML e chiavi immutati (ricalcolo solo fingerprint dei tre bundle), 63/63 revisioni PHP, sintassi 4 file PHP.
- Browser: 52 replay indipendenti Chromium su 16 superfici/7 lingue, 114.286 confronti nodo-stato, nessuna variazione geometrica. 48 casi computed identici; quattro differenze di reporting margin auto senza spostamento, risolte tramite typed CSSOM in 8 ricontrolli same-DOM. 38 screenshot byte-identici; variabilità raster residua riprodotta anche in 8 controlli baseline-only, non dichiarare parità pixel globale; nessuna regressione visiva rilevata nei campioni. Replay senza script e richieste esterne, non collaudo live/cross-browser. Attesa installazione e accettazione dell’owner per quinto gate. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/0b2cdb97dc78b64438ed151d2d9bc17ee954a92b).


## 26 dicembre 2026 — Design System accettato, pausa roadmap

- Owner conferma installazione e funzionamento 14:47 CET. 28/28 sonde HTTP passive: 14 CSS (11 tokenizzati e 3 import di compatibilità) byte-identici, 14 pagine con revisioni corrette, lingua header coerente; 7 lingue Home. Pin privato 113819c524993a155c430fa1a3e8c87dcf9576b7, tree f0640493390c9d52b63366fefa301c02f27109d4, 1.665 sorgenti. 6.4 chiusa 5/5 (100% nel perimetro approvato, nessun restyling), fase 6 60%, 23 requisiti con spunta (21 integrali, 2 ridotti). [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/dadba96a6097c0a519568d2e1a11b8befea29726).
- 14:48 owner chiede arresto e quadro roadmap. 6.3 grafici: solo lettura preliminare del comparatore, che possiede già tabella verificata e indicatore posizione prezzo corrente; nessun codice o nuovo grafico implementato. 6.5 eventuale restyling subordinato a esplicita decisione owner, grafica attuale da preservare. Collaudo complessivo fase 7 ancora da avviare; kit solo su richiesta.


## 26 dicembre 2026 — Mockup 6.3, decisione ancora aperta

- Owner chiede alle 14:54 CET un mockup prima di decidere sull'esclusione del punto 6.3. Valutazione: Compare dispone già di tabella, risparmio e indicatore posizione prezzo corrente; un secondo grafico aggiunge lettura visiva, non nuovi dati.
- Prototipo offline basato sull'effettiva card Compare, dati sintetici e SVG nativo. Grafico a barre opzionale sotto la tabella e prima dell'indicatore esistente; 5/7 mercati con prezzi simulati, due senza prezzo omessi, asse da zero, prezzo prodotto EUR separato da eventuali totali verificati, marketplace selezionato evidenziato. Desktop 1100 e mobile 390 px, nessun overflow, apertura/richiusura da tastiera, tabella e indicatore esistenti conservati; zero richieste esterne e errori JS. Non è patch, nessuna implementazione o modifica sorgente/installazione. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/98cf068045b51bdbff5783b9a1572744eb609e69).
- Decisione owner pendente: integrare solo se utile, oppure escludere esplicitamente il requisito dal perimetro, senza dichiararlo implementato. Stato 6.3 ancora A (da avviare), fase 6 60%, pin accettato v3.7.46 invariato.


## 26 dicembre 2026 — esclusione 6.3 per scelta owner

- Alle 14:59 CET, dopo visione del mockup desktop/mobile, il proprietario seleziona esplicitamente «Escludi il punto 6.3 dalla roadmap». Stato E (escluso, non implementato, nessuna release associata); requisito conservato solo nella matrice storica dei 34 per tracciabilità e fuori dal denominatore attivo. Tabella comparativa, risparmio e indicatore attuali restano invariati. [QA mockup](https://github.com/staffyouandus-creator/DF-Project-QA/commit/98cf068045b51bdbff5783b9a1572744eb609e69).
- Fase 6 al 75% (3/4 requisiti attivi); 23/24 attivi conclusi, 1 da avviare (6.5), 1 sospeso, 6 ridimensionati, 3 esclusi; 34 originari invariati. 6.5 da rivalutare alla luce del vincolo grafica identica; nessuna modifica generale autorizzata. Collaudo complessivo 7 ancora da avviare. Nessuna modifica applicativa, patch, deploy, DB o provider; pin accettato v3.7.46 invariato.



## 26 dicembre 2026 — proposta evoluzione Smart Search

- Il proprietario richiede un'evoluzione mirata del campo di ricerca globale: testo rotante, pannello esplorativo a campo vuoto e suggerimenti dinamici, mantenendo invariata la grafica esistente. Approvato il principio di implementazione, subordinato alla verifica delle fonti commerciali autorizzate.
- Riuso di autocomplete, tassonomia, asset e snapshot propri per marketplace; zero nuove chiamate provider per apertura/rotazione. Nessuna affermazione di trend di un marketplace senza fonte verificata. Nessun sorgente, patch, deploy, DB o gate modificato; roadmap 34 requisiti e fase 6 al 75% invariati. [Proposta e piano](SMART-SEARCH-PIANO.md).


## 26 dicembre 2026 — v3.7.47 candidata Smart Search

- Owner approva integrazione autonoma nell'header attuale alle 16:13 CET; alle 16:14 chiede avanzamento numerico delle release. Il nuovo componente TypeScript è precompilato senza runtime aggiuntivo, usa form nativo, sorgente editoriale interna per i sette mercati, otto keyword con rotazione 3 s, undici tile di categorie/collezioni con miniature proprie e autocomplete preesistente con fallback. Suggerimenti editoriali, non un'affermazione di classifiche di ricerca esterne. Modulo indipendente da fornitori opzionali; nessuna nuova interrogazione provider in discovery/rotazione, niente persistenza ricerche o cambi DB/CMP.
- QA in fixture: 140 casi PHP 8.0.30 / 2.968 controlli, 462/462 Next attivi e HTML/chiavi invariati (fingerprint manifest riconciliati), 65 casi Chromium / 1.430 verifiche, 53/53 header chiusi con geometria e stili registrati identici, 4 scansioni axe mirate senza violazioni, fallback asset/JS, race, IME, touch, colori forzati e movimento ridotto. Nessuna prova live o certificazione generale accessibilità. [QA aggregata](https://github.com/staffyouandus-creator/DF-Project-QA/commit/8f388a8a459226e2d16defa9fb72266c89c78838).
- Candidata privata 33ee4ad447730229479083f4e716e736c96e4438, source tree 333132140ac8e48331cba4b2c1439871e51c0521, 1.668 sorgenti. Patch v3.7.47 da v3.7.46: 16 file (3 nuovi, 0 cancellazioni), ZIP DOS/Windows 141.460 byte, SHA256 fff7e6db3a5b977c79b93dc00b4f7ebdaa75d448199ec3630293f7ffcefb579f, CRC/metadati e manifest ultimo verificati. 6.5 in corso 3/4 gate (75%), fase 6 94%. Candidata consegnata, installazione manuale e accettazione owner pendenti. Pin accettato .46 invariato.


## 26 dicembre 2026 — v3.7.47 accettata, v3.7.47.1 candidata tipografica

- Alle 16:37 owner segnala comportamento invariato; prima osservazione passiva 16:38: quattro pagine 200 con markup precedente, due nuovi file JS/CSS 404 e due JS con byte baseline .46. Nessuna evidenza di difetto applicativo; successivamente recheck 16:41–16:42 rileva 8/8: quattro pagine con template/revisioni .47, quattro asset byte-identici. Owner 16:42:29 conferma che in precedenza non aveva ancora installato la patch e ora funziona. Pin v3.7.47 accettato 054b1ed65ef51a62b21d2324e1f3e09c0ed71f95, tree 333132140ac8e48331cba4b2c1439871e51c0521, 1.668 sorgenti. 6.5 chiuso 4/4 nel perimetro mirato, senza restyling generale; fase 6 100% dei requisiti attivi, 24/24 attivi accettati, fase 7 non ancora avviata.
- Owner richiede aumento caratteri alle 16:39: candidata v3.7.47.1, 14 px desktop e 16 px mobile, solo ritocco tipografico nel campo condiviso e aggiornamento release/SRI/fingerprint; geometria e comportamento invariati. 140 casi PHP 2.968 controlli, 462/462 Next attivi (HTML e chiavi invariati), 65 casi Chromium 1.536 verifiche, 53/53 confronto geometria e solo variazioni tipografiche attese, 4 scansioni axe mirate. [QA aggregata](https://github.com/staffyouandus-creator/DF-Project-QA/commit/978ce74db81f0a138d49503aaf1bb124c92fd357).
- Candidata privata 58e428b2fe4316c02400bacc651269248ed037c4, tree 25599e1e38e87c9cb6541b1fc9960171f2be9051, 1.668 sorgenti. Patch cumulativa 16 file anche da .46, ZIP DOS/Windows 141.533 byte SHA256 5b46fff728431dc30de90cb9a8a180b1e5a9a00dd9794983b299647e0ad1f557, CRC e manifest ultimo verificati. Consegnata 16:43, in attesa di installazione e accettazione. Pin stabile .47 invariato. Nessuna chiamata provider reale o deploy automatico.

## 26 dicembre 2026 — v3.7.47.1 installata, v3.7.47.2 candidata
- Screenshot owner delle 16:56 con footer v3.7.47.1 e pannello aperto; 18/18 verifiche live passive. L’owner segnala alone interno e regressione della busta preesistente; chiede suggerimenti e card a rotazione.
- Busta: osservazione della sezione anticipava l’animazione prima dell’ingresso del pulsante nella viewport. L’osservatore ora attende il pulsante al 50% di visibilità; click riavvia le keyframe esistenti, rispetto del movimento ridotto.
- Form: stile condiviso combobox applicava la stessa ombra anche al campo interno. L’override circoscritto al campo globale conserva l’alone esterno e il focus in modalità colori forzati.
- Discovery: 24 keyword editoriali per marketplace, 24 categorie e 15 collezioni compatibili con marketplace; 8 keyword, 3 collezioni, 8 categorie per apertura, senza ripetizioni nelle aperture adiacenti; pannello stabile durante interazione. Template extra inerte, immagini selezionate solo in apertura. Nessuna fonte commerciale, dipendenza o storage nuovi.
- Candidata privata 0a03b60bb07a05fcad0b49ad3f0a232f78688a74; tree 4fd5c8d729a25b12929ab1df756443d93a70640f, 1.668 sorgenti. Patch incrementale 13 file, 135.164 B, DOS/Windows, SHA256 366427811dc3bea74ab19189e8c782939294ef8207f4c38305f214bcbd0c0be1; CRC e hash verificati, nessuna cancellazione.
- QA: PHP 8.0.30 3.388/3.388, 462/462 shell Next con route payload immutati, browser 65 casi 1.642/1.642, 53/53 geometrie invariate, rotazione 166/166, animazione 207/207 (9 riproduzioni baseline e 12 casi corretti), alone 30/30 (desktop/mobile chiaro/scuro e colori forzati). Collaudo fixture locale, installazione owner pendente; nessuna modifica DB o deploy automatico.

## 26 dicembre 2026 — v3.7.47.2 installata, v3.7.47.3 candidata
- 19/19 sonde HTTP passive confermano l'installazione di .47.2, senza dichiarare una verifica manuale owner non acquisita.
- Evoluzione autorizzata dei suggerimenti: snapshot per marketplace da autocomplete, fonte esplicita e scadenza, ingress firmato e disattivato senza configurazione privata; limite giornaliero e cadenza. Nessun aggiornamento on-demand all'apertura, nessuna dipendenza funzionale del portale, nessuna raccolta di cronologia utente; niente volumi o ranking ufficiali dichiarati. «Di tendenza» soltanto per 24 termini recenti di origine autocomplete; fallback editoriale «Ricerche suggerite». Il Worker è fornito separatamente; attivazione a cura dell'owner.
- Pannello 640 px a viewport desktop con 6 colonne, mobile/medio e risultati digitati immutati. Bottoni newsletter e contatti: arancione storico ripristinato e coordinato, contrasto AA del testo preservato, geometria e animazione busta immutate. Placeholder: dissolvenza di 220 ms a ogni cambio, annullata su focus/input e disabilitata con movimento ridotto/contrasto forzato; nessun nuovo effetto sul pannello aperto.
- Candidata privata 13ec547be06c46fd95d040b3e9e66fcb7fb1134c, tree ff7ee00e624134f9cc2407194ca2df5f2f5ec2a4, 1.672 sorgenti. Patch incrementale 21 file, 4 nuovi, nessuna cancellazione, 177.845 byte DOS/Windows, SHA256 dee078d38749f93967c40e02683126afb3e0dd46c40b1a5b69ab18573c8fea59; CRC e hash verificati.
- QA PHP 8.0.30 5.922/5.922 (210 rendering), 72/72 scheduler fixture, 4/4 HTTP ingress, Worker 8/8 mock; 462/462 shell Next attive con payload immutati. Browser 72 scenari 1.889/1.889; verifiche mirate larghezza 521/521, colori 234/234, animazione 38/38; geometrie header chiuso 53/53. Sonda nominale isolata timeout senza retry; disponibilità effettiva dal sito e attivazione owner pendenti. Nessun deploy automatico, DB o modifica dei budget Creators.
