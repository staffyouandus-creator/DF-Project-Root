# v3.7.14 — Gate 2: censimento persistenze e verifiche residue
Data: 13 dicembre 2026. Baseline operativa confermata: v3.7.13. Nessun deploy, DDL, cambio autorità o eliminazione. Punto 1 chiuso per perimetro architetturale; punti 3–10 non aperti. Il proprietario autorizza prosecuzione autonoma del lavoro di sviluppo senza conferme ripetute.

## Evidenze verificate
- Workflow 49074794902, job 150956202354, commit f2afac21f8d87f5b143139e2c487ad8c3817d2fe: success, fixture ZIP/directory, redazione, completezza dell'elenco, ricostruzione esatta.
- ROOT 1522 file, digest 93665f2e3e7f3be681c08991141055c458353b0924a696aa7c0c351f6221d0b6, identico alla candidata collaudata e consegnata.
- 396 sorgenti PHP analizzati, 78 con indicatori, 78/78 elencati individualmente (prima 388 / 75, soltanto 55 elencati). Nessun sorgente richiesto mancante, nessuno saltato per dimensione/codifica. 141 righe mutazioni file, 59 aperture, 89 lock, 122 transazioni SQL, 141 mutazioni SQL. Non equivalgono a 78 writer attivi né a copertura completa delle chiamate dinamiche.
- Artefatto CI 16659073116: v3714-persistence-census-NOT-INSTALLABLE. Solo inventario redatto. Il report include writer_files e writer_files_without_domain. Non installare l'artefatto.
- Inclusi ingressi tools/ e forward/, hero-media.php, 404.php e due classi config espressamente riesaminate (HeroCampaigns, Personalization). Esclusioni dei contenuti privati e mutabili invariate.

## Classificazione dei 12 file non associati dai pattern
Otto file sotto riportati sono stati riesaminati nell'artefatto sorgenti sanificato 16631352977, con SHA-256 corrispondente al manifest ROOT v3.7.13. Gli altri quattro sono stati riesaminati nei sorgenti GitHub di riferimento: occorre ancora vincolarli al manifest esatto in sede di audit finale. La classificazione descrive la funzione del codice, non certifica l'autorità live.

| Sorgente | Funzione rilevata | Disposizione |
|---|---|---|
| app/modules/admin/AdminBlogDrafts.php | read/save delegano a BlogArchiveRuntime quando active; drafts.json ramo legacy | Preservare autorità Blog già promossa; test selettore |
| app/modules/admin/AdminNewsletterSupport.php | CSV via php://temp | Temporaneo, non archivio dati |
| app/modules/admin/AdminSecurity.php | directory sessioni PHP | Coordinamento/sessione tecnica, non migrare indiscriminatamente |
| app/modules/admin/AdminSettingsProvision.php | DDL additivo esplicito, non promozione | Provisioning; nessuna ripetizione |
| app/services/PortalAuthorityMode.php | lettura marker privato di autorità | Bootstrap/controllo, proteggere |
| app/services/PortalBusinessLockOwner.php | lock fisico e replica stamp sullo stesso inode | Coordinamento e replica subordinata |
| app/services/PortalFileCacheRepository.php | lettura repository file legacy | Verificare consumer effettivo |
| app/services/PortalMysqlLockProbe.php | prova acquisizione/contesa/rilascio lock SQL | Diagnostica, non dato persistente |
| app/services/PortalSnapshotReader.php | SQL-first sui path riconosciuti in modalità non file/mirror | Verificare key mapping e consumer; non eliminare copie |
| app/services/PortalSqlFileReplica.php | pubblicazione replica dopo commit SQL | Conservare per recovery finché autorizzata rimozione |
| app/services/SqlPublicComparator.php | cache/eventi SQL con TTL e admission | Autorità SQL esistente |
| app/services/SqlRequestProtection.php | rate limit/circuit breaker SQL con transazioni | Autorità SQL esistente |

## Residui da risolvere
- PublicPagePriceFallback (sorgente storico di riferimento): contiene cache JSON TTL di robots/offerte e diagnostica JSONL in ramo sperimentale opt-in. Non dedurre attivazione live. Verificare factory/caller, configurazione e sorgente esatto, quindi disabilitare persistenza file quando SQL è autorevole oppure riutilizzare adapter SQL appropriato, preservando comportamento e protezioni. Non attivare scraping né fetch esterni durante il test.
- Newsletter: sorgenti di riferimento mostrano subscribe/unsubscribe su SQL, CRUD Admin con transazioni/audit e import con deduplicazione. CSV php://temp non è archivio. Verificare factory separato e sameDatabase, schema live e chiamate; non ricreare tabelle.
- Creators Vault: non confondere token SQL con credenziali cifrate. La v3.7.13 introduce chiave dedicata senza attivazione. Test di otto controlli riuscito; roundtrip della nuova factory e preflight live restano necessari. Esistono test storici Admin/MySQL e script DDL manuale da riutilizzare in laboratorio; nessuna nuova chiave, schema o autorità live senza procedura sicura e autorizzazione.
- Restanti writer: completare verifica dei percorsi effettivi, inclusi dinamici e processi esterni. Non cancellare cache/lock/repliche sulla sola base del censimento.

## Verifica schema consolidata
engine/tools/v3714-persistence-schema-check.sql: singolo SELECT su information_schema.TABLES, 45 nomi di tabelle in 12 domini, senza dati applicativi. Distingue COMPLETO/ASSENTE/PARZIALE/INCOMPATIBILE/DATABASE_NON_SELEZIONATO. COMPLETO significa presenza delle tabelle attese come BASE TABLE InnoDB, non schema integrale o autorità. ASSENTE per Vault può essere previsto. Semantica verificata localmente su fixture SQLite con metadati sintetici (completo, assente, parziale, motore errato, view, altro DB, nessun DB); non dichiarare collaudo MySQL reale. Da aggiungere al controllo live unico del gate 2. Il precedente v3712-preflight.sql rimane per registro runtime/token/discovery già promossi.

## Stato
Punto 2 in lavorazione, non 100%. Prossimo intervento: chiudere verifica caller e residui di cache, testare la persistenza effettiva e raccogliere un solo insieme di evidenze live, senza riaprire cutover conclusi. Nessun pacchetto ROOT da installare in questa fase; v3.7.13 rimane invariata. Il 403 pubblico Product Detail resta al punto 5; pipeline packaging e cinque versioni al punto 6.

## DFDevelop32 — verifiche incrementali, 13 dicembre 2026

La v3.7.13 rimane la baseline operativa confermata dal proprietario; nessuna modifica runtime, pagina pubblica, migrazione, chiave, marker o file operativo è stata applicata. Il punto 1 resta chiuso per il perimetro architetturale, il punto 2 resta aperto. Il README storico non è una fonte di stato più recente di questo checkpoint.

- [Commit audit riferimenti](https://github.com/staffyouandus-creator/dealfinder-next/commit/4f5cd5172bb353f2354143bfc32afdb81384f5f4), [run 49075869964](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49075869964), job 150959642091: success. ROOT ricostruita di 1522 file con digest uguale al checkpoint sopra; 396/396 sorgenti PHP eleggibili confrontati con SHA-256 nel manifest; 12/12 sorgenti residui associati al digest esatto. I test di censimento 78/78 e redazione sono ripassati. Audit Gitleaks del commit: success.
- Artefatto 16659947774, nome v3714-persistence-census-NOT-INSTALLABLE: contiene persistence-inventory.json e persistence-reference-audit.json; scaricato e ispezionato. Mappa lessicale di nove gruppi di riferimenti con percorsi e numeri di riga, senza estratti di sorgenti o configurazioni private. Non è un call graph e non prova l'assenza di riferimenti dinamici.
- PublicPagePriceFallback: due file con riferimenti, implementazione app/modules/search-engine/services/PublicPagePriceFallback.php (riga 10) e search/api/compare-batch.php (righe 12, 79, 83). Nella ROOT storica di riferimento il chiamante crea il servizio solo con public_page_fallback.enabled true; conserva priorità provider e sanitizzazione di provenienza, protezioni same-origin e limiti. L'implementazione storica usa cache JSON TTL e diagnostica JSONL. Prima dell'overlay occorre confrontare i due sorgenti effettivi col manifest esatto, riesaminare factory/adapter cache SQL e provare i rami on/off, hit/miss/expired/negative, errore SQL senza fallback e assenza di accessi esterni nei test. Nessuna attivazione del provider sperimentale.
- PortalFileCacheRepository: i tre riferimenti sono la dichiarazione e due consumer PortalAuthorityTransition e PortalCacheMigration. Nell'artefatto sorgenti sanificato 16631352977 la classe e altri sette residui hanno SHA-256 identico al nuovo report. Non è motivo per eliminare l'adapter di migrazione o repliche di rollback. I quattro restanti richiedono ancora ispezione del contenuto effettivo (digest ora disponibile), non solo classificazione storica.
- [Commit QA schema](https://github.com/staffyouandus-creator/dealfinder-next/commit/80ca62447f80a4a49a8219541e9e2da28a2418e4), [run 49075956635](https://github.com/staffyouandus-creator/dealfinder-next/actions/runs/49075956635), job 150959923117: success. La query di sola lettura è stata realmente eseguita su MySQL 8 usa-e-getta per 45 tabelle / 12 domini, con fixture vuota, database diverso, completo, parziale, motore non InnoDB, view, database non selezionato e Vault assente. I risultati attesi coincidono. Le operazioni DDL del test riguardano esclusivamente tabelle sintetiche del container CI; la query operativa rimane invariata e read-only. Audit Gitleaks del commit: success. Non certifica colonne/indici, autorità o database live.

Prossimo lavoro del punto 2: verifica e integrazione della cache del fallback, verifica dei reader/writer Newsletter e delle connessioni, roundtrip Vault con chiave dedicata in laboratorio, classificazione finale delle copie legacy e raccolta unica di evidenze live. Conservare file protetti, quote e pagine pubbliche. Il controllo Product Detail (403 esterno) resta al punto 5. Nessun rilascio o patch intermedia.
