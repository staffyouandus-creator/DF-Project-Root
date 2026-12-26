# Smart Search — proposta di evoluzione mirata

26/12/2026. Owner approva Smart Search autonomo nell'header globale; le fonti commerciali restano opzionali e non integrate. v3.7.47.5 installata con mega-menu 560px, badge discreti e zoom miniature; Worker attivato. Candidata v3.7.47.6 riguarda esclusivamente il focus Contatti. Verifica fonti dinamiche pendente. Il dossier pubblico descrive esclusivamente requisiti e scelte del progetto DealFinder.

## Funzionalità

- Testo di invito rotante ogni 3 secondi, sospeso durante digitazione, focus, pagina nascosta e impostazione movimento ridotto; il valore del form resta invariato.
- Pannello di ricerca a campo vuoto, con suggerimenti cliccabili e miniature editoriali proprie per categorie e collezioni; localizzazioni nelle sette lingue e corretti marketplace.
- Lista di completamento durante digitazione, con riuso dell'attuale contratto di ricerca, annullamento richieste obsolete, gestione errori e selezione accessibile.
- Invio singolo, collegamenti a pagine esistenti, nessuna modifica al layout dell'header chiuso, ai prezzi, alle query commerciali o alle funzionalità Search/Compare.
- Dati discovery piccoli e per lingua/mercato, aggiornati tramite snapshot senza chiamate provider durante apertura o rotazione; fallback locale, nessuna attribuzione di popolarità su Amazon senza fonte verificata.
- Evitare dipendenze duplicate e nuove infrastrutture. Compatibilità PHP/MySQL e integrazione progressiva coerente con Next.js precompilato, form nativo funzionante senza JS. Usare componenti e token del progetto.
- Ricerca per intenti/semantica avanzata e cronologia opzionale sono ampliamenti indipendenti, soggetti a verifica di pertinenza, privacy, costi e autorizzazioni.

## Gate prima della patch

1. Requisiti definitivi e prototipo sul vero header, desktop/mobile, UI invariata fuori dal nuovo pannello.
2. Contratto dati, fonti consentite, fallback, no richieste provider non necessarie.
3. Controlli di accessibilità, keyboard/focus, zoom, forced colors, sette lingue, viewport 320–1440 e desktop ampio.
4. Performance e sicurezza: assenza di CLS imputabile al pannello, limiti misurati di payload e JS aggiuntivi, no duplicazione o esposizione dati riservati.
5. QA su baseline accettata (PHP 8.0.30), verifica route, asset, versioni e parità Search/Compare. Rilascio incrementale installato manualmente solo a seguito di collaudo.

Le analisi comparative, i riferimenti di mercato e la documentazione di fornitori restano nella documentazione interna riservata. La matrice dei 34 requisiti originari conserva ID e stati; l'eventuale aggiornamento del perimetro del 6.5 sarà registrato dopo la verifica delle fonti.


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
