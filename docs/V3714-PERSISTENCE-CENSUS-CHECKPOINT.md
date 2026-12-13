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
