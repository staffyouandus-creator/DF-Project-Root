# Cronologia e provenienza della conoscenza

**Aggiornamento corrente, 26/12/2026 ore 19:31 CET:** v3.7.47.6 accettata dall’owner alle 19:29; 16/16 route HTTP 200, versione e revisioni Smart Search corrette, 15/15 superfici con Contatti caricano nuovo CSS (Account non include il modulo), 5/5 asset byte-identici. Baseline privata c5c463005ce31ea8b588c0b962e8b76aed56d813, tree sorgente adaf2317754cded68382d2978e0a7754f74adad9, 1.672 file source-only integralmente ricostruiti e verificati. Parità focus Contatti/Search/Compare collaudata (351/351 controlli). Worker attivato dall’owner; 7/7 marketplace ancora editoriali al controllo, popolamento snapshot non attestato; monitoraggio passivo separato. Chiusura fase di sviluppo 6 nel perimetro approvato (6.3 escluso, 6.5 C/R 4/4, fase 6 100%); 24/34 requisiti originari conclusi (21 integrali, 3 ridotti), 24/24 attivi accettati, 6 ridimensionati, 1 sospeso, 3 esclusi; 0 parziali, 0 da avviare nella matrice. Fase 7 collaudo complessivo da avviare nella prossima conversazione, separata dai 34 requisiti; alias/rimozione quattro asset obsoleti non ancora confermati. CrUX 28/01/2027. Kit richiesto esplicitamente dall’owner, non installabile. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/fd010a51ecc59dd837ea931bb578095d0b62d61d).

**Checkpoint precedente, 25/12/2026 ore 22:04 CET:** baseline v3.7.46 accettata dall’owner, 1.608 file source-only, pin privato `1378d68074535703aad2ce91b9d7c558faacf5d0` (tree sorgente `07ac0f12574dc9f666c44592e0867fbaf12e0b4a`). 5.4 resta 100% (19/19), 5.5 resta 21%. Email e rinnovo LKI in modalità test; ricezione email, persistenza prezzo, limiti e UI verificati, incluse le rifiniture API e cache confermate dall’owner. Restano controllo del calendario interno dopo mezzanotte italiana e nuovo rilevamento automatico dopo 6 ore; attivazione generale solo dopo evidenze e autorizzazione. [Registro dettagliato](ESTENSIONI-ACCOUNT-ADMIN-2026-12-25.md).

La ricostruzione sintetizza **44 conversazioni di sviluppo reperite nel progetto indicato**, oltre al checkpoint corrente e alla consolidazione del repository. Non vengono inclusi testi integrali, link privati, allegati riservati, conversazioni esterne al progetto o sorgenti operativi. I singoli capitoli specificano i limiti delle fonti e distinguono le conferme dell'owner dalle affermazioni storiche di collaudo. Non si presume che ogni allegato storico sia stato riesaminato o che ogni micro-release fosse effettivamente installata.

| Capitolo | Periodo / famiglia release | Centro di gravità |
|---|---|---|
| [01 Origini](history/01-origini.md) | 18–30 novembre 2026; v2.x – v3.7.0.2 | Nascita portale, integrazione moduli, amministrazione, editorialità, design e performance |
| [02 Consolidamento](history/02-consolidamento.md) | Fine novembre – inizio dicembre; famiglia v3.7.0 e primi checkpoint .10 | Consolidamento UI, promozioni, organizzazione dati, mirror, sicurezza, candidati |
| [03 Evoluzione](history/03-evoluzione.md) | 7–11 dicembre; .10.6 e .11 – .12 | Laboratorio React, revisione architettura, passaggio progressivo alle autorità SQL |
| [04 Replatform](history/04-replatform.md) | Metà dicembre; .12 – .38 | Backend, recuperi regressioni, QA separata, migrazione progressiva delle superfici |
| [05 Roadmap macrofase 5](history/05-roadmap-macrofase5.md) | 16–22 dicembre; .39 – .45.23 | Replatform concluso, 34 requisiti approvati, interoperabilità, AI ridotta, catalogo, Account |
| [06 Stabilizzazione](history/06-stabilizzazione-v3.7.46.md) | 22 dicembre; .45.24 – .46 | Monolite modulare, LKI, release stabile e consolidamento GitHub |

## Navigare la documentazione pubblica precedente

I checkpoint storici disponibili sul branch canonico mantengono il proprio valore documentale, non sono da reinstallare: [v3.7.33](../../checkpoints/v3.7.33/README.md), [v3.7.35](../../checkpoints/v3.7.35/README.md), [v3.7.36](../../checkpoints/v3.7.36/README.md), [v3.7.37](../../checkpoints/v3.7.37/README.md), [v3.7.38](../../checkpoints/v3.7.38/README.md), [v3.7.39](../../checkpoints/v3.7.39/README.md), [v3.7.40](../../checkpoints/v3.7.40/README.md), [v3.7.41](../../checkpoints/v3.7.41/README.md), [v3.7.46 (baseline corrente)](../../checkpoints/v3.7.46/README.md).

La [roadmap congelata](../ROADMAP-APPROVATA-2026-12-16.md) conserva i 34 identificativi. La [roadmap aggiornata del dossier](ROADMAP.md) registra le decisioni intervenute e i gate residui. Lo [storico Git](../INDICE-STORICO.md) conserva la genealogia e non rende automaticamente installabile un checkout storico.

## Stato dell'archivio

Le fonti primarie private e l'indice puntuale delle evidenze rimangono in custodia dell'owner. Il dossier pubblico è una ricostruzione tecnica curata e sanificata, non un'esportazione della piattaforma di chat, non una certificazione indipendente di tutto il lavoro passato e non una copia integrale dei materiali della tesi.

## Chiusura 24 dicembre 2026 — Admin Center 08 accettato

Alle 12:23 CET l’owner ha dichiarato concluso il capitolo Admin Center e chiesto consolidamento GitHub e kit di continuità. Versione applicativa **v3.7.46** invariata, sorgente privato 1.673 file source-only, pin accettato 331ecb003840925996c4f5be098e7a88529d6dbc, tree a0cb0117811ecf4349cb85f65e08c2a5e291d268. Dal pin 03 accettato: sei sostituzioni, 1.667 file invariati, zero aggiunte/rimozioni. Verificati 1.673/1.673 blob Git, percorsi e byte sul riferimento remoto privato, e hash locali; non equivale a verifica autonoma dell'installazione FTP, runtime o DB di produzione. Le prove e i rollback privati 01–08 restano conservati, i precedenti pin restano storici. Ultima patch incrementale 08 da 07, non reinstallare sul riferimento accettato.

Admin Center chiuso nel perimetro approvato: cockpit, gerarchia e contrasto delle card, quattro colonne responsive, toolbar, guide contestuali alto destra e stampa redatta, select nativi, API & Cache con tutti i report pertinenti nella tab autorizzata, Configurazioni compatte, e Blog nativo con editor unificato e toolbar estesa senza modificare la struttura pubblica degli articoli. SunEditor esterno rinviato, nessuna nuova dipendenza. 08: 262 edizioni, 21.796 confronti parser e callback storici, 25 scenari/243 verifiche editor, 6/102 toolbar, 4 PDF/8 pagine redatte; test persistenza disposable 8/8 per PHP 8.0 e 8.4. Precheck 226/226, riproduzione e rollback 1.673/1.673, ZIP Windows classico verificato. L’accettazione dell’owner è riferita al capitolo concluso, non una certificazione autonoma del live.

Lucide (6.2: 100%, 4/4 gate), Account Center e Brand restano accettati. **5.3.1 — ricerca intelligente MySQL torna priorità operativa, 20% (1/5 gate) invariato.** Gate 2–5 ancora aperti: audit di percorso Search/Compare e condizioni di fallback, filtri/ordine/mercati, vuoti/scaduti e conteggi provider, performance e regressioni. Quindi 5.4 residue. 34 requisiti originari e 45 gate invariati; non anticipare percentuali, gate, release o prove di produzione. Nessuna modifica DB, quote, cron, acquisizione, grafica pubblica, permessi, nessun deploy o costo. Conservare il kit source-only privato e verificato; per sviluppi successivi una sola patch incrementale installabile dalla baseline verificata.

**Decisione owner successiva — 24 dicembre 2026, 12:30 CET:** prossimo intervento [audit completo e snellimento sorgenti](PIANO-AUDIT-SNELLIMENTO-SORGENTI-2026-12-24.md). Prima audit in sola lettura, grafo dipendenze e evidenze, quindi proposta di consolidamento/rimozione e lotti autorizzati con rollback. 5.3.1 rimane al 20% (1/5), da riprendere dopo questa priorità; nessun gate o avanzamento implicito. Baseline 08 accettata invariata, nessuna modifica applicativa in questa registrazione.


## 26 dicembre 2026 — accessibilità accettata e candidata Analytics first-party

- 5.5.4 100% (4/4 gate) nel perimetro Chromium: owner installazione 11:36 e accettazione 11:48 CET, 15/15 controlli live; 9 superfici 200, tre asset identici, Admin 401, app 403, alias 301 HTTPS. Pin privato `34b818430ef8db53dfcab81c20423efe2ff1b3a9`, source tree `dcb7f99d293ebba2f7d2906b6f3a8ba78cd2b2d5`, 1.610 file verificati con ricostruzione hash Git. Firefox/WebKit, lettori di schermo reali e 593 incomplete axe non chiusi come certificazione WCAG.
- 5.5.5 avviata, 2/4 gate, 50%; macro 5.5 75%, 53 gate complessivi, 34 requisiti originari invariati. Candidata disattivata per default con 9 sostituzioni e 4 nuovi file. 263/263 controlli PHP 8.0.30 (fixture) e 36/36 Chromium; schema MySQL preparato, non applicato, CMP live da verificare. Sole visualizzazioni aggregate giorno UTC/sezione/lingua per nove superfici pubbliche; non utenti unici, nessun URL/query/prodotto/Account, cookie o referrer inviato; no nuova chiamata Google/Amazon, GA4 invariata. Un POST consentito per documento visibile, stato Admin protetto, finalità misurazione esplicita. GPC/DNT rispettati; 90 giorni su prossimo evento, retention a raccolta spenta da gestire. Header non provano autenticità dei client falsificati. Nessun deploy automatico o DB modificato; attendere installazione, informativa/CMP, schema e attivazione autorizzata e collaudo. Kit solo quando richiesto. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/de3bb5a40541c02961f7fcc3ae5ca5f2a3ae0ecf).



## 26 dicembre 2026 — Analytics first-party installata, raccolta disattivata

Owner conferma 12:09 CET. 15/15 controlli live: nove superfici HTTP 200 senza script di misurazione nuovo e con CSS precedente; JS pubblico identico, endpoint 404 no-store senza body, due percorsi interni 403, Admin 401 e alias 301 HTTPS. Pin tecnico installato `86dc4279c841a440e616723f11e534932d3dd35f`, tree source-only `0e48b9d4f4c627e8850ed35670e2f0d0a7d08c85`, 1.614 file, invariato dalla candidata. Pin accettato accessibilità rimane separato fino all'accettazione funzionale analytics. Nessuna POST, credenziale, DDL, raccolta, provider o quota di test. Informativa pubblica consultata: sezione misurazione GA4, assente descrizione specifica della nuova misurazione; proporre revisione informativa/CMP, import della sola tabella dedicata e attivazione autorizzata. Admin autenticato non osservato direttamente. 5.5.5 resta 2/4 (50%), macro 5.5 75%. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/06f346c34e89c130628d430028f6c97562a9c622).



## 26 dicembre 2026 — preflight attivazione Analytics first-party

Owner conferma import dello schema dedicato e modifica Iubenda. Verifica diretta Privacy Policy e Cookie Policy entrambe HTTP 200, ultima modifica 26 dicembre 2026, servizio Statistiche first-party e descrizione di finalità, aggregazione, durata, revoca e assenza identificativi. Consegnati archivi local-only ATTIVAZIONE e DISATTIVAZIONE, un file di configurazione ciascuno, CRC e hash verificati; non modificano il source tree e non contengono segreti. Nessuna attivazione automatica; schema DB e pannello Admin autenticato ancora da verificare. Attesa conferma installazione e collaudo effettivo CMP, rifiuto, consenso e revoca. 5.5.5 resta 2/4, macro 5.5 75%. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/5077b0123fdbe5231421da8aa7382581025229e1).



## 26 dicembre 2026 — analytics attiva, correzione consenso candidata

Owner installazione configurazione attiva 12:43 CET. 13/13 HTTP: sette superfici pubbliche con script e lingua, Account e Preferiti esclusi, JS identico, GET endpoint 405 no-store, config locale 403, Admin 401. Iubenda reale in sessione sintetica: assenza/rifiuto nessuna nuova misura, Accetta generale non espone purposes; il client resta fail-closed. Candidata due soli file CMP condivisi, consenso per finalità e soglia fissa di riacquisizione al 26/12 ore 12:41 CET, senza cambiare codici GA4/GTM o dati. 130/130 PHP 8.0.30; anteprima HTML modificata in memoria, CMP reale e Chromium, 4/4 scenari: nessuna scelta zero richieste, finalità 4 vera una POST intercettata (204 simulato), revoca e reload zero ulteriori POST. Nessuna scrittura live, DB/Admin ancora da verificare. Fonte privata candidata separata, sorgente installato 1.614 file invariato. 5.5.5 resta 2/4, macro 75%. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/939c692b76e929d8a00027cd13500860d2cd9eab).



## 26 dicembre 2026 — consenso granulare installato e collaudo live

Owner conferma 12:55 CET. 13/13 sonde HTTP: nove pagine config granulare, sette incluse + due escluse dalla misura, script identico, GET 405, config 403, Admin 401. 4/4 scenari Chromium isolato, HTML live non modificato, CMP reale e trasporto curl controllato: nessuna scelta zero POST; accettazione finalità 4 vera una POST minima valida e 204 reale; revoca API rejectAll senza ulteriori POST, reload dopo revoca zero POST, CMP non pronta fail-closed. Un solo conteggio di prova su DB, nessuna richiesta Google/Amazon, nessuna DDL. Pin tecnico installato `8c75a0a747639e0772d869bb787d550bfb2f4e00`, source tree `79e67a8441de793a2726e798abe55113a60da264`, 1.614 file, hash Git ricostruito e identico alla candidata. Admin autenticato non osservato direttamente; in attesa conferma card del proprietario e accettazione. 5.5.5 resta 2/4, macro 75% in attesa di questo esito. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/0aaa8f175cb8ecbe38a1a6e40eb1bff0381691b9).



## 26 dicembre 2026 — analytics accettata e candidata immagini proprie

- 5.5.5 100% (4/4) nel perimetro documentato, owner conferma card Admin e autorizza prosecuzione ore 13:00. 13/13 HTTP, 4/4 browser live (204 reale, unica vista di prova, rifiuto/revoca senza trasmissioni ulteriori). Pin privato `0843ced341bb3c27e1a73a89a35702524abc7d5e`, source tree `79e67a8441de793a2726e798abe55113a60da264`, 1.614 file.
- 5.5.6 50% (2/4), macro 5.5 92%, 57 gate complessivi, 34 requisiti originari. Censiti 693 raster; 43 nuove varianti responsive di 22 creatività proprie selezionate, originali invariati; mobile campione -61,4% byte e desktop -43,4%, DPR alto invariato. 94 coppie browser, massimo delta geometrico 0,41px, nessuna nuova occorrenza axe in tre route campionate; 4/4 preload. LCP replay regalo 1.872→1.632 ms, handmade 1.764→1.532 ms, mediana di tre coppie, non dati campo.
- Ripristino 462/462 frammenti Next statici dopo rilevamento disallineamento già presente nei fingerprint; 83 markup modificati esclusivamente srcset/sizes, 6 chiavi input offerte rigenerate con PHP, hash di tutti i frammenti verificati; non nuova build framework. Candidata 51 file (8 sostituzioni, 43 nuovi), pin prospettico distinto 1.657 file. Nessuna risorsa commerciale modificata, DB o provider, nessun deploy automatico; attesa installazione e collaudo. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/0015fe96baae49d056dc1275a16920780790b41d).



## 26 dicembre 2026 — immagini proprie installate

Owner ore 13:18 CET conferma installazione. 80/80 sonde HTTP: 43 nuove derivate e 22 originali byte-identici, 12 superfici 200 con H1 unico; Home tre slide abilitate con srcset e preload attivo allineato, sei categorie/collezioni/offerte con markup Next reso e srcset; Search/Compare srcset, Blog, Account e Preferiti guest OK. Admin 401, app 403, alias 301 HTTPS. Slide rossa non attiva nel campione; asset integro. Nessuna POST, DB o nuova chiamata provider; URL commerciali non seguiti. Pin tecnico installato `5eb1845aba86484576b6973b3d44f14580e1e3dd`, source tree `4c5e861ae677700b4fed2e3ebbc4d87e246b9906`, 1.657 file, invariato dalla candidata. 5.5.6 3/4 (75%), macro 5.5 96%; attesa accettazione owner. LCP campo non attestato; follow-up CrUX 28 gennaio. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/346f1687ad0ee0aab938ee9e97be43326b1d4fa0).


## 26 dicembre 2026 — immagini accettate, audit frontend e pulizia mirata candidata

- Owner accetta immagini alle 13:26 CET: 5.5 complessivo 100% nei perimetri documentati; 80/80 sonde live già positive, 43 varianti responsive, 22 originali immutati. Pin accettato 2f9ab56c9413a1c9dad528adeff1c707bcff90cb, tree 4c5e861ae677700b4fed2e3ebbc4d87e246b9906, 1.657 sorgenti.
- Avvio fase 6 solo audit: 6.1 2/3 (67%), 6.4 3/5 (60%), macro 45%; 34 requisiti originari invariati. [Audit frontend](PROSSIMO-INTERVENTO-6-AUDIT-UI.md). Nessuna implementazione visuale.
- Owner autorizza pulizia dei quattro bundle legacy alle 13:36, senza pacchetto rollback. Candidata 188e1fafcae846f7bfe9d8eb9052bd1dbcbcf2df, 1.653 file previsti; modifica unica regole alias e quattro rimozioni. 34 controlli Apache, 48 Chromium in fixture; non ancora collaudata live. Installare patch, verificare gli alias, poi eliminare manualmente i quattro file. [QA pubblica](https://github.com/staffyouandus-creator/DF-Project-QA/commit/85eac881d5cd9c045940c05e1caacf4e9f6a567c).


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

## 26 dicembre 2026 — v3.7.47.3 installata, v3.7.47.4 candidata

- Owner conferma installazione .47.3, configurazione privata e Worker. 7/7 homepage e 4/4 asset corrispondenti; primo controllo di popolamento ancora editoriale. Monitoraggio passivo senza trigger né nuove chiamate esterne.
- v3.7.47.4: Contatti arancio solo su hover (bordo/iconografia coordinati, focus conservato); newsletter gradiente del pulsante account e testo bianco per scelta cromatica esplicita, senza dichiarare conformità AA; animazione verticale/rimbalzo solo testo nel campo vuoto, interrotta al focus, digitazione o movimento ridotto; coccarde numerate nella lista finale senza alterare dati commerciali o ordine.
- QA: PHP 8.0.30 5/5 sintassi, 35/35 fixture numerazione, 384/384 controlli browser su 16 scenari (7 mercati, desktop/mobile, movimento ridotto e colori forzati), 462 payload Next invariati e fingerprint aggiornati, CRC ZIP DOS/Windows; 17 file modificati, nessuna aggiunta o rimozione. SHA-256 `3fb4e9aafef60434b188885fea67b68dfb872ba2332fcc365378fe1eb195c689`. Nessuna modifica al Worker. Installazione manuale .47.4 pendente.

## 26 dicembre 2026 — v3.7.47.4 installata, v3.7.47.5 candidata

- Installazione .47.4 verificata: 14/14 pagine HTTP 200 con versione e revisioni, 4/4 asset corrispondenti. L’owner chiede ulteriore coerenza dei controlli, non un rifacimento generale.
- Contatti: stessa palette dell'account e focus arancione dei campi, fix di visibilità/chiusura con movimento ridotto. Testo bianco su gradiente esistente replica scelta cromatica; non dichiarata conformità AA su quel testo.
- Freccine: regole centralizzate sui menu lingua (incluso fallback non Radix), Search e Compare; native select con apertura reale nei browser compatibili, fallback statico sugli altri. Nessuna modifica ai controller; comportamento Escape/focusout del marketplace Search preesistente distinto.
- Smart Search: larghezza max 560px, gutter minimo 8px; badge 32px e testo 12px desktop, 40px e 13px mobile; thumbnail 58px desktop, mobile invariato; zoom al passaggio del mouse solo nell'immagine, niente tinta o sovrapposizione, rispetto movimento ridotto, cessazione hover e focus visibile. Layout chiuso, risultati digitati e scheduler invariati.
- QA Chromium locale su markup reale catturato: 255/255 contatti, 334/334 selettori, 308/308 layout, 80/80 hover, 384/384 regressione generale; 89 scenari candidati, 1.361/1.361 controlli. PHP 8.0.30 4/4 sintassi; 462 payload Next invariati, fingerprint e sidecar aggiornati. No test Firefox/WebKit e no chiamate commerciali. Variazioni circoscritte; patch 16 file modificati, nessuna aggiunta o rimozione; ZIP DOS/Windows con CRC valido, SHA-256 `42561d0268593365f079e8ef028c04639d24d80ca1df6db24fc654661e263d60`. Installazione manuale pendente.

## 26 dicembre 2026 — v3.7.47.5 installata, v3.7.47.6 candidata

- Installazione .47.5 verificata: 14/14 viste HTTP 200 con versione e revisioni, 4/4 asset byte-identici. Owner precisa che l’alone di focus dei campi Contatti deve essere identico a Search/Compare.
- v3.7.47.6: rimozione outline aggiuntivo dei quattro campi testo; bordo `#f17800`, ombra `0 0 0 .2rem rgba(241,120,0,.18)` e outline trasparente come Search/Compare. Checkbox e colori forzati mantengono indicatori tastiera. Nessuna modifica al submit, agli altri selettori, all'apertura/chiusura o allo scheduler.
- QA Chromium 351/351 controlli, 12 scenari con HTML catturato, desktop/mobile, tema chiaro/scuro, colori forzati e movimento ridotto; parità diretta stili computed Search/Compare, mouse e tastiera. PHP8.0.30 2/2 sintassi; 462 payload Next invariati, fingerprint e sidecar riconciliati. Patch 11 file, nessuna aggiunta o rimozione; ZIP DOS/Windows con CRC valido, SHA-256 `117788961f94f8b27ce2819413d63595de19bf12ed701e9cadc945bedbf4f3a7`. Installazione manuale pendente.

## 26 dicembre 2026 — v3.7.47.6 accettata e chiusura fase di sviluppo

- Il proprietario conferma «sembra funzioni tutto» alle 19:29 CET e chiede kit di continuità completo. Controllo passivo: 16/16 route HTTP 200, 15/15 superfici con Contatti correttamente revisionate (Account non include il modulo), 5/5 asset byte-identici. Worker attivato ma popolamento commerciale dinamico ancora da verificare: 7/7 homepage editoriali al primo controllo. Nessun trigger né scrittura.
- Baseline privata accettata: `c5c463005ce31ea8b588c0b962e8b76aed56d813`, tree source-only `adaf2317754cded68382d2978e0a7754f74adad9`, 1.672 file. Ricostruzione dalla baseline .46 e catena dei delta accettati verifica esattamente il tree remoto. Il sorgente completo NON è backup FTP/DB, né pacchetto da installare in produzione; nessuna chiave locale reale o dato live incluso.
- Conclusa fase 6 ridotta, 24/24 requisiti attivi accettati; 6.3 escluso, coupon sospesi, nessuna riapertura di requisiti ridimensionati o esclusi. Fase 7 collaudo complessivo da avviare su nuova conversazione. Conservare monitoraggio Worker, evidenze campo CrUX e verifica alias asset obsoleti separati; non anticipare release future.
