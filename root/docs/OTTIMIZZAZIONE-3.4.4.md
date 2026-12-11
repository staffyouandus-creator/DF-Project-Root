# DealFinder v3.4.4 — API & Cache Intelligence

## Perimetro
Baseline ricostruita dalla ROOT v3.4.0 e patch v3.4.1, v3.4.2 e v3.4.3. Nessun intervento in produzione, nessuna credenziale reale, nessuna richiesta Amazon. La v3.4.4 non modifica configurazioni private, quote configurate, TTL, cache key, selezione dei marketplace, filtri, Economy Mode, regole di refresh del portale, CSS/JS o immagini.

## Interventi
- `CreatorsApiClient.php`: HTTP 429 con Retry-After numerico positivo rispetta il valore ricevuto; se manca o vale zero viene applicato `creators.circuit_breaker.throttle_seconds` (120 s di default, prima 1 s per risposta normalizzata a zero). Non viene introdotto alcun retry automatico. La gestione dei valori Retry-After in forma di data HTTP non è stata estesa in questa release.
- `ApiBudget.php`: lettura con lock condiviso; contatori scritti in una sola sezione critica per decisione cache. Il file preesistente vuoto o non valido non viene interpretato come nuovo budget. La preflight e il consumo negano i nuovi tentativi se lo stato è corrotto o non accessibile; il reset giornaliero UTC di uno stato valido resta invariato. Scrittura verificata per numero di byte e flush. Il file viene ancora aggiornato in-place sotto lock: non è una transazione atomica contro crash/disco pieno; il fail-closed riduce il rischio di ripartenza a zero. Non eliminare il file per aggirare il tetto.
- I contatori storici `cache_hit` / `cache_miss` conservano la loro semantica (una richiesta concorrente poteva contribuire a entrambi). I nuovi contatori `cache_direct_hit`, `cache_coalesced_hit`, `cache_request_miss` sono esclusivi per richiesta arrivata al livello catalogo. `cache_lock_busy` è sottoinsieme del miss. Si registrano anche `circuit_blocked`, `budget_blocked`, `oauth_blocked` e il JSON non valido. I log JSONL usano gli eventi nuovi `api.cache_hit_after_lock`, `api.circuit_blocked`, `api.budget_blocked`, `api.oauth_blocked`; i miss vengono registrati dopo la decisione definitiva. I contatori sono best effort: un guasto di scrittura può impedire la contabilizzazione. Non contano le richieste bloccate prima della ricerca della cache, né i cache hit dei livelli a monte. I contatori del catalogo misurano tentativi locali (non la fatturazione Amazon); OAuth non consuma il tetto del catalogo. Nessun nuovo logging di payload, token o keyword.
- `ApiCacheReport.php` e `tests/api_cache_report.php`: diagnostica CLI di sola lettura. L'accesso via HTTP è negato da Apache e dalle guardie PHP. Il report non istanzia il client Amazon, non rinnova token, non esegue refresh o cleanup, non modifica il budget; nessun contenuto dei prodotti o segreti nel JSON. Legge le configurazioni provider effettive (incluse eventuali personalizzazioni locali) e i file operativi protetti. Il report non è una dashboard web.

## Uso del report
Dalla root autorizzata, con PHP CLI:

```bash
php tests/api_cache_report.php > /percorso/privato/dealfinder-api-report.json
```

Se Altervista non offre accesso CLI, eseguire su copia privata locale dei sorgenti e degli snapshot operativi. Non pubblicare il JSON e non copiare credenziali nella directory pubblica. `budget.state` distingue `missing`, `current`, `previous_day`, `invalid`, `unavailable`; in assenza di stato attendibile i campi consumo/residuo sono null. Il tetto è locale e condiviso dai mercati; la quota ufficiale Amazon non è nota. Il rapporto cache è `(cache_direct_hit + cache_coalesced_hit) / observed_cache_requests`, null senza osservazioni; le statistiche storiche non possono ricostruire questo rapporto. Il primo giorno di deploy copre solo la porzione successiva all'installazione. Il riepilogo per mercato e operazione non implica tetti separati. Gli stati dei breaker sono osservati separatamente e non costituiscono uno snapshot transazionale globale. L'inventario degli snapshot portale mostra numero ed età dichiarata dei file, non certifica la validità o la freschezza delle singole offerte. Nessun dato operativo reale è incluso nella patch.

## Sicurezza del budget
Se il report indica `invalid` o `unavailable`, verificare permessi, integrità, backup e consumo giornaliero effettivo. Ripristinare solo uno stato verificato e coerente con il giorno UTC; in caso di dubbio mantenere le chiamate sospese. Non cancellare o azzerare il budget per ripartire. I cache hit già validi sono ancora disponibili al livello client.

## Test
`php tests/api_cache.php .` usa esclusivamente trasporto fittizio e directory temporanee. Copre hit, miss, lock occupato, hit dopo lock con due processi reali (pcntl), isolamento mercati, OAuth, quota locale, 429, JSON malformato, budget corrotto/rollover UTC e report in sola lettura. Integrato in `tests/release_check.py`. Il test concorrente è indicato come skipped se pcntl non disponibile. La verifica HTTP con Apache locale usa la configurazione prudente senza API attiva. Per il dettaglio consultare i JSON allegati.

## Installazione e rollback
Backup della root e degli stati privati; applicare la PATCH sulla v3.4.3. Nessuna eliminazione, spostamento, migrazione DB o modifica .htaccess. Non sovrascrivere i file locali/privati o azzerare le cache/budget. In caso di rollback ripristinare i file modificati dalla v3.4.3, rimuovere solo i nuovi file elencati nel manifesto e conservare il budget operativo. I contatori aggiuntivi sono compatibili con il formato preesistente.

## Limiti
Non sono state misurate quote Amazon, cache hit ratio reale, riduzione di chiamate in produzione o latenza. Non è stato effettuato collaudo con credenziali/API reali o su Altervista. Nessun test browser in questa release backend; restano aperte le verifiche visive e Core Web Vitals delle fasi precedenti. Nessun nuovo endpoint web amministrativo; il report CLI è una scelta prudenziale. Non è stato cambiato l'algoritmo di deduplicazione, già esistente e testato con concorrenza reale locale. Il rapporto cache non copre i livelli portale/OAuth e non va confuso con il tasso di hit complessivo dell'intero sito.
