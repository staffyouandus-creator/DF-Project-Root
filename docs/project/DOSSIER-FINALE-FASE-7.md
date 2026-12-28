# DealFinder — dossier conclusivo fase 7

**Stato al 28 dicembre 2026, 14:18 CET: dossier tecnico completato, esito naturale Smart Search positivo; accettazione esplicita dell’owner ancora pendente.** Non è un rilascio, non richiede caricare o eliminare file. Baseline installata v3.7.47.29, owner conferma installazione alle 12:31 CET e accesso Admin/navigazione alle 12:43 CET.

## 1. Perimetro consolidato
- Matrice originale congelata: 34 ID, tutti nello stesso ordine della roadmap approvata e dello snapshot storico. 21 conclusi integralmente, 3 nel perimetro ridotto, 6 ridimensionati, 1 sospeso (5.3.4), 3 esclusi; 24/24 attivi accettati nel perimetro documentato. 64 gate documentati, tutti marcati verificati per il rispettivo perimetro originario. Fase 7 non aggiunge né rinumera gate.
- 6-bis accettato esplicitamente il 28/12/2026, 11:47 CET; l'owner conferma la rimozione dei soli due file temporanei dell’inventario ROOT. Nessun'altra eliminazione richiesta o autorizzata.
- Fonte canonica: [ROADMAP](ROADMAP.md), [AVANZAMENTO-GATE](AVANZAMENTO-GATE.md), [checklist fase 7](COLLAUDO-FASE-7.md). Lo stato corrente prevale sui checkpoint storici, senza cancellarli.

## 2. Baseline e integrità
v3.7.47.29: 1.752 file source-only, 71.585.527 byte; sorgenti ricostruiti e tree verificato, pin privato immutato. 645/645 sorgenti compatibili alla verifica sintattica PHP 8.0.30. Patch incrementali manuali e rollback Windows/DOS con checksum verificati. La .29 ha 9 sostituzioni, zero aggiunte o eliminazioni: correzione CSS Hub, revisione asset, 462 export Next reali rigenerati e manifest. Rollback source-only byte-esatto alla .28. Nessuna attestazione di tutti i file privati live, dati o backup DB non osservati. Conservare checkpoint e backup owner; non toccare file di coordinamento/cache/configurazioni.

## 3. Esito del collaudo
| Area | Esito ed evidenza |
|---|---|
| A — Riproducibilità | ✅ Pin e ricostruzione verificati, checksum e rollback; [QA .29](https://github.com/staffyouandus-creator/DF-Project-QA/blob/a5404595bea7b39cc64976105534ccc2abea71ca/evidence/2026-12-28-v374729-hub-mobile-containment-candidate-aggregate.json). |
| B — Superfici e localizzazione | ✅ .28: 180/180 pagine HTTP 200 (75 portale, 105 Hub). .29: 96/96 sample pubbliche (75 portale, 21 Hub), 53 asset byte-identici e 565 dichiarazioni SRI; 653/653 verifiche Next, 462 main/SEO e 105 pagina/lingua. [QA live .28](https://github.com/staffyouandus-creator/DF-Project-QA/blob/81592d6fd59919a92332c0a4dd88d0af0ecd67d4/evidence/2026-12-28-v374728-installation-phase7-aggregate.json), [QA live .29](https://github.com/staffyouandus-creator/DF-Project-QA/blob/9f37a8f3dd22bb49f4e27607fd055448782afaaf/evidence/2026-12-28-v374729-installation-phase7-aggregate.json). |
| C — SEO | ✅ Sitemap 775 URL unici, 5482 alternati reciproci, 197 JSON-LD parse sulle pagine campionate .29, 5 redirect storici e 404 noindex; documenti tecnici corretti. Search Console distingue pubblicazione tecnica da inclusione nell'indice. |
| D — UX/accessibilità | ✅ 105/105 Hub mobile senza overflow in fixture; 20/20 replay HTML live a viewport 320–1440 e menu tastiera; 56/56 scenari axe WCAG 2.0/2.1 A/AA senza violazioni automatiche nella candidata .29. Owner conferma normale navigazione incluso Hub mobile. Non è certificazione WCAG né analisi manuale esaustiva. |
| E — Dati e servizi | ✅ Trends: 19/63 celle snapshot visibili in sette mercati, resto editoriale secondo policy; Google test live positivo e breadcrumb valido, URL non ancora nell'indice. Monitoraggio esterno separato, ricontrollo 4 gennaio 2027; nessuna patch. Smart Search: receipt naturale `ok` 12:00:38 CET (UK, tentativo 6), [QA](https://github.com/staffyouandus-creator/DF-Project-QA/blob/ea702fc4bad9a76e594f72502cd847e324fdab59/evidence/2026-12-28-v374729-smart-search-natural-success-aggregate.json); non prova tutti i mercati, nessun refresh forzato. |
| F — Protezione/operatività | ✅ 10/10 frontiere passive agli status attesi, owner conferma accesso admin con 2FA, Dashboard e navigazione. Non prova scritture, credenziali o header applicativi autenticati. |
| G — Dossier e decisione | 🚧 Dossier tecnico completato con E verificato; sottoporre l'accettazione finale esplicita nel perimetro dichiarato. Non scambiare installazione per accettazione globale. |

## 4. Decisioni e monitoraggi esterni
- Smart Search: .27 separa la configurazione statica dal resolver; .28/.29 non mutano lo scheduler. Il report ricevuto alle 14:16 attesta receipt `ok` del 12:00:38, tentativo 6, cursor 2 (UK). Il vecchio diagnostico delle 10:00:37 resta immutato perché conserva l'ultimo fallimento; non indica un nuovo errore. Worker info 11–14; l'esatto HTTP delle 14:00 non è mostrato, receipt invariata coerente con intervallo minimo 7200s. [Evidenza](https://github.com/staffyouandus-creator/DF-Project-QA/blob/ea702fc4bad9a76e594f72502cd847e324fdab59/evidence/2026-12-28-v374729-smart-search-natural-success-aggregate.json). Non è prova di refresh live dei sette mercati. Nessuna modifica DB/cache/Worker/quote o reset.
- Trends: test live Search Console positivo 12:57, scheda indice 13:06 URL per ora sconosciuto. La pubblicazione tecnica è verificata; indicizzazione effettiva non garantita, Google decide scansione e inclusione. Consigliata richiesta singola e riscontro sitemap; ricontrollo il 4 gennaio, non una scadenza garantita di inclusione.
- CrUX: follow-up già previsto 28 gennaio 2027. Non trasformare tempi di osservazione esterni in nuova release.
- Nessun intervento di restyling o nuovo ampliamento previsto senza decisione esplicita. Non introdurre nuove funzioni, nuove route o modifiche commerciali per il solo collaudo.

## 5. Decisione finale (da completare)
- Esito naturale Smart Search: **positivo, una pubblicazione naturale attestata**.
- Stato indicizzazione: **non ancora indicizzata; monitoraggio esterno**.
- Accettazione globale owner: **pendente**.
- In caso di esito provider negativo, documentare causa, fallback e limiti; non dichiarare refresh riuscito. L'owner può decidere sul perimetro effettivamente verificato senza falsare il dato.
