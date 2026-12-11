<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

/*
 * SINTESI — Configurazione di base dei fornitori di dati di Search e Compare.
 * DETTAGLIO — Modalità di funzionamento (criteri introdotti nella v4.1.18):
 * legacy = solo DealFinder Core, senza chiamate Creators API;
 * hybrid = Creators API quando abilitata, supportata e nei limiti locali;
 *          in caso contrario ricorso al fornitore storico (Legacy);
 * api    = priorità all'API; se fallback_on_error=false, Search non
 *          passa a Legacy anche quando l'API non è disponibile.
 *
 * VALORI PRUDENTI DISTRIBUITI: mode=legacy, creators.enabled=false e
 * funzionalità Creators disattivate. Nessuna chiamata Creators API di default.
 * - I limiti API sono tetti di sicurezza locali, non quote assegnate da Amazon.
 * - max_tps/max_tpd a zero usano i valori prudenti 1 richiesta/s e 500/giorno.
 * - budget.enabled=false blocca esplicitamente le chiamate al catalogo.
 * - Restano attivi i controlli di frequenza, attesa, cache e blocco temporaneo.
 * - SearchItems, SearchRefinements, Browse Nodes, GetItems e confronto
 *   restano disponibili lato server; la ricerca pubblica principale non
 *   interroga automaticamente il catalogo. Core/Legacy non usa Creators API.
 * - Le credenziali e gli eventuali profili UK/ES vanno nel file privato
 *   /app/config/creators.secrets.php; creators.marketplace.secrets.php
 *   rimane supportato per la migrazione.
 * - Le personalizzazioni persistenti vanno in providers.local.php, non qui.
 *   Le autorizzazioni, le credenziali e la validità dei tag non sono provate
 *   da questi valori: Amazon può rifiutare anche una richiesta autenticata.
 */
// [TECNICO] Campi base condivisi da GetItems e Compare. Gli override locali
// restano indipendenti: possono sostituire la lista per una sola operazione.
$itemResources = [
    'images.primary.medium',
    'itemInfo.title',
    'offersV2.listings.availability',
    'offersV2.listings.condition',
    'offersV2.listings.isBuyBoxWinner',
    'offersV2.listings.merchantInfo',
    'offersV2.listings.price',
];
$dfProviderConfig = [
    // [PERSONALIZZABILE tramite providers.local.php] Modalità e ricorso al fornitore storico in caso di errore.
    'mode' => 'legacy',
    'fallback_on_error' => true,

    // Limite delle richieste all'interfaccia del servizio per finestra temporale (secondi).
    'endpoint_rate_limit' => [
        'max_requests' => 15,
        'window_seconds' => 60,
    ],
    // Limite separato per il confronto prezzi; non equivale al budget Creators API.
    'comparison_rate_limit' => [
        'max_requests' => 8,
        'window_seconds' => 300,
    ],

    // Il perimetro dell’interfaccia di confronto è indipendente dalle autorizzazioni API.
    // Il catalogo contiene 12 mercati; sette sono visibili di default.
    'comparison_ui' => [
        // Paese di consegna di riferimento per l'interfaccia del confronto.
        'delivery_country' => 'IT',
        // Mercati visibili nell'interfaccia; true non concede accesso alle API.
        'enabled_marketplaces' => [
            'IT'=>true,'DE'=>true,'FR'=>true,'ES'=>true,'UK'=>true,
            'NL'=>true,'PL'=>true,'BE'=>false,'SE'=>false,'IE'=>false,
            'TR'=>false,'US'=>false,
        ],
    ],
    // Flusso JSON locale facoltativo, con licenza indipendente: nessuna estrazione
    // da siti, richiesta HTTP o sorgente remota. Lasciare disattivato senza permessi.
    // Le tabelle sperimentali dei comparatori sono integrate nel servizio Compare;
    // restano disattivate finché non abilitate esplicitamente. Rispettare robots.txt,
    // i controlli di accesso e le condizioni delle fonti.
    'licensed_feed' => [
        'enabled' => false,
        // Deve essere true solo in presenza di permessi di ridistribuzione verificati.
        'redistribution_permitted' => false,
        // Nome del file locale, fonti ammesse e massima età del dato (minuti).
        'filename' => 'authorized-prices.json',
        'sources' => ['authorized_feed_1'=>true],
        'max_age_minutes' => 60,
    ],

    // Diagnostica: durata di conservazione in giorni e visibilità dei codici di motivazione.
    'diagnostics' => [
        'enabled' => true,
        'retention_days' => 14,
        'expose_reason_codes' => false,
    ],

    // Recupero sperimentale da pagine pubbliche, disattivato di default.
    // Attivare soltanto dopo aver verificato il permesso per ogni mercato.
    // Il valore finale di enabled è definito in comparison-sources.php.
    // Rispetta robots.txt e blocchi di accesso; non usa autenticazione, cookie,
    // reti di proxy o elusione dei sistemi anti-automazione.
    'public_page_fallback' => [
        'enabled' => false,
        'markets' => ['DE','FR','NL','BE','IE','PL','SE','TR'],
        'max_requests_per_batch' => 3,
    ],

    // Interruttore generale Creators API; i valori tecnici del protocollo non sono credenziali.
    'creators' => [
        'enabled' => false,
        // [TECNICO] Versione credenziale, indirizzo API, ambito OAuth e identificativo client HTTP.
        'credential_version' => '3.2',
        'api_base_url' => 'https://creatorsapi.amazon',
        'token_scope' => 'creatorsapi::default',
        'user_agent' => 'DealFinderTool/4.1.25 (+https://dealfinder.altervista.org/search/)',

        // [PERSONALIZZABILE] Interruttori delle singole operazioni; richiedono anche creators.enabled.
        'features' => [
            'search' => false,
            'get_items' => false,
            'browse_nodes' => false,
            'search_refinements' => false,
            'variations' => false,
            'comparison' => false,
        ],

        // Valori prudenti del rilascio: gli override privati stabiliscono quali
        // mercati approvati dall'operatore possono effettuare richieste autenticate.
        'eligible_marketplaces' => ['ES'],

        // L'elenco delle approvazioni verificate va in providers.local.php.
        // L'API controlla nuovamente l'accesso: un consenso locale non trasforma
        // una richiesta rifiutata in un'offerta verificata.
        'approved_marketplaces' => ['ES'],
        // Mercati per i quali è previsto il tentativo API; non prova di autorizzazione.
        'api_attempt_marketplaces' => [],
        // Mercati esplicitamente bloccati, anche se presenti in altri elenchi.
        'blocked_marketplaces' => [],
        // Mercati che richiedono un profilo di credenziali dedicato.
        'require_marketplace_profiles' => [],

        // Metadati tecnici dei mercati, secondo il riferimento delle lingue Creators API.
        // Queste voci rendono il mercato indirizzabile, non autorizzato: il confronto
        // richiede anche la funzione attiva, un budget e accesso API funzionante.
        'marketplace' => [
            'IT' => ['domain' => 'www.amazon.it', 'language' => 'it_IT', 'currency' => 'EUR'],
            'DE' => ['domain' => 'www.amazon.de', 'language' => 'de_DE', 'currency' => 'EUR'],
            'FR' => ['domain' => 'www.amazon.fr', 'language' => 'fr_FR', 'currency' => 'EUR'],
            'ES' => ['domain' => 'www.amazon.es', 'language' => 'es_ES', 'currency' => 'EUR'],
            'UK' => ['domain' => 'www.amazon.co.uk', 'language' => 'en_GB', 'currency' => 'GBP'],
            'US' => ['domain' => 'www.amazon.com', 'language' => 'en_US', 'currency' => 'USD'],
            'NL' => ['domain' => 'www.amazon.nl', 'language' => 'nl_NL', 'currency' => 'EUR'],
            'PL' => ['domain' => 'www.amazon.pl', 'language' => 'pl_PL', 'currency' => 'PLN'],
            'BE' => ['domain' => 'www.amazon.com.be', 'language' => 'fr_BE', 'currency' => 'EUR'],
            'IE' => ['domain' => 'www.amazon.ie', 'language' => 'en_IE', 'currency' => 'EUR'],
            'SE' => ['domain' => 'www.amazon.se', 'language' => 'sv_SE', 'currency' => 'SEK'],
            'TR' => ['domain' => 'www.amazon.com.tr', 'language' => 'tr_TR', 'currency' => 'TRY'],
        ],

        /*
         * Associazioni esatte tra gli alias locali DealFinder e i valori SearchIndex
         * ufficiali Amazon.it. Gli alias non supportati o ambigui usano Core.
         */
        'search_indexes' => [
            // 'All' è documentato per questi mercati. Gli altri alias di categoria
            // restano nella ricerca storica finché non verificati esplicitamente.
            'UK' => ['aps' => 'All'],
            'ES' => ['aps' => 'All'],
            'DE' => ['aps' => 'All'],
            'FR' => ['aps' => 'All'],
            'NL' => ['aps' => 'All'],
            'PL' => ['aps' => 'All'],
            'IT' => [
                'aps' => 'All',
                'grocery' => 'GroceryAndGourmetFood',
                'mobile-apps' => 'MobileApps',
                'automotive' => 'Automotive',
                'beauty' => 'Beauty',
                'gift-cards' => 'GiftCards',
                'office-products' => 'OfficeProducts',
                'kitchen' => 'HomeAndKitchen',
                'music' => 'Music',
                'industrial' => 'Industrial',
                'electronics' => 'Electronics',
                'diy' => 'ToolsAndHomeImprovement',
                'dvd' => 'MoviesAndTV',
                'garden' => 'GardenAndOutdoor',
                'toys' => 'ToysAndGames',
                'appliances' => 'Appliances',
                'lighting' => 'Lighting',
                'computers' => 'Computers',
                'digital-text' => 'KindleStore',
                'stripbooks' => 'Books',
                'fashion' => 'Fashion',
                'digital-music' => 'DigitalMusic',
                'baby' => 'Baby',
                'pets' => 'PetSupplies',
                'hpc' => 'HealthPersonalCare',
                'software' => 'Software',
                'sporting' => 'SportsAndOutdoors',
                'mi' => 'MusicalInstruments',
                'videogames' => 'VideoGames',
            ],
        ],

        'search' => [
            // Numero di risultati richiesti; resources indica i campi restituiti dall'API.
            'item_count' => 10,
            'resources' => [
                'images.primary.medium',
                'itemInfo.title',
                'itemInfo.externalIds',
                'itemInfo.manufactureInfo',
                'itemInfo.byLineInfo',
                'offersV2.listings.price',
            ],
        ],

        // GetItems è il prerequisito riutilizzabile su richiesta per confronto e dati aggiuntivi.
        'get_items' => [
            'resources' => $itemResources,
            // [TECNICO] Condizione richiesta al catalogo: New = nuovo.
            'condition' => 'New',
        ],


        /*
         * Registro dinamico dei nodi di navigazione (dalla v4.0.0).
         * Gli ID iniziali sono solo candidati: diventano utilizzabili dopo verifica
         * tramite Creators API o restituzione diretta da SearchRefinements.
         */
        'browse_nodes' => [
            'resources' => [
                'browseNodes.ancestor',
                'browseNodes.children',
            ],
            // Numero massimo di ID da verificare e durate della validità (secondi).
            'max_verify_ids' => 10,
            'verified_ttl_seconds' => 2592000,
            'discovered_ttl_seconds' => 604800,
        ],

        /*
         * Controllo delle capacità per mercato (dalla v3.6.0).
         * enabled  = l'amministratore consente esplicitamente i tentativi;
         * auto     = consente i tentativi fino a un errore di autorizzazione accertato;
         * disabled = blocco senza traffico OAuth o catalogo.
         */
        'capabilities' => [
            'marketplaces' => [
                'IT' => 'enabled',
                'DE' => 'auto',
                'FR' => 'auto',
                'ES' => 'auto',
                'UK' => 'auto',
                'NL' => 'auto',
                'PL' => 'auto',
                'US' => 'disabled',
            ],
            // Durata degli esiti memorizzati: successi e rifiuti (giorni/ore come indicato).
            'success_ttl_days' => 30,
            'authorization_failure_ttl_days' => 7,
            'access_denied_ttl_hours' => 24,
        ],

        /*
         * Fase 6: sono candidati solo i mercati con un Partner Tag DealFinder dedicato.
         * Si cerca lo stesso ASIN; non si presume l'equivalenza tra prodotti di mercati
         * diversi quando un ASIN non è disponibile.
         */
        'comparison' => [
            // Mostra solo prezzi ufficiali ottenuti con esito positivo. I tentativi DE/FR
            // usano i Partner Tag esistenti; solo Amazon può autorizzarli.
            // Servono modalità hybrid/api e funzioni esplicitamente abilitate.
            // L'override privato può disattivare questa opzione.
            'public_ui_enabled' => true,
            'marketplaces' => ['IT', 'DE', 'FR', 'ES', 'UK', 'NL', 'PL', 'US'],
            // Massimo numero di mercati interrogati dal vivo e limiti di attesa in millisecondi.
            'max_live_marketplaces' => 5,
            'max_wait_per_market_ms' => 1250,
            'max_total_wait_ms' => 5500,
            // Ricerche SearchItems aggiuntive facoltative per trovare ASIN equivalenti
            // verificati: richiedono identificativi globali o marca e codice esatti.
            'verified_cross_asin_search' => true,
            'max_extra_search_requests' => 2,
            'resources' => $itemResources,
            'condition' => 'New',
        ],

        /*
         * Limiti LOCALI di sicurezza DealFinder (v4.1.18).
         * Non rappresentano né pretendono di conoscere la quota Amazon corrente.
         *
         * - enabled=false: blocco locale esplicito di tutte le chiamate catalogo;
         * - max_tps/max_tpd > 0: override locale scelto dall'amministratore;
         * - max_tps/max_tpd = 0: usa automaticamente i limiti conservativi
         *   default_max_tps/default_max_tpd qui sotto.
         *
         * Il Core rimane comunque zero-API finché mode=legacy o creators.enabled=false.
         */
        // [PERSONALIZZABILE] Bilanciamento soltanto dopo verifica delle quote e autorizzazioni.
        // I tetti di gruppo NON sostituiscono il limite globale. Nessun tentativo su altri
        // profili dopo 429; nessun cambio di marketplace o Partner Tag.
        'load_balancer' => [
            'enabled' => false,
            'quotas_confirmed' => false,
            'strategy' => 'adaptive',
            'total_max_tpd' => 0, // 0 = conserva il tetto globale esistente; attivo solo con gruppi validi.
            'groups' => [], // Es. 'gruppo-a' => ['max_tpd'=>100,'max_tps'=>1.0]
            'source_groups' => [], // Es. 'IT'=>'gruppo-a' (profilo usato da IT)
            'routes' => [], // Es. 'IT'=>['IT','ES'] solo se entrambi autorizzati per IT
        ],

        'budget' => [
            'enabled' => true,
            'max_tps' => 0.0,
            'max_tpd' => 0,
            'daily_cap_disabled' => false, // true + max_tpd=0: rimuove solo il tetto giornaliero locale.
            'default_max_tps' => 1.0,
            'default_max_tpd' => 500,
            // Frazione del limite giornaliero utilizzabile (1,0 = 100% del tetto locale).
            'daily_safety_margin' => 1.0,
            // Frazione del budget giornaliero riservata alla ricerca (0,25 = 25%).
            'search_reserve_ratio' => 0.25,
            // Pesi di priorità delle operazioni; non sono quote percentuali di traffico.
            'operation_priority' => [
                'search' => 100,
                'get_items' => 60,
                'browse_nodes' => 30,
                'variations' => 20,
                'comparison' => 10,
            ],
        ],

        // Durate prudenti della cache delle risposte usate dal livello dei fornitori.
        'cache' => [
            // Durate in secondi; non confondere con la cache specifica del portale (55 minuti).
            'offers_ttl' => 3600,
            'browse_node_info_ttl' => 3600,
            'browse_nodes_ttl' => 86400, // Limite massimo della cache catalogo: 24 ore.
            'default_ttl' => 86400,
            // Anticipo in secondi per considerare prossimo alla scadenza il token OAuth.
            'token_expiry_skew' => 90,
            // Numero di elementi per la pulizia della cache e attesa del blocco (millisecondi).
            'cleanup_batch' => 80,
            'lock_wait_ms' => 2000,
        ],

        // Limiti di attesa HTTP in secondi: connessione e richiesta.
        'timeouts' => [
            'connect_seconds' => 3,
            'request_seconds' => 8,
        ],

        // Durate di sospensione temporanea dopo errori (secondi), per evitare tentativi ripetuti.
        // throttle_seconds si applica quando Amazon non comunica un Retry-After positivo.
        'circuit_breaker' => [
            'throttle_seconds' => 120,
            'auth_seconds' => 600,
            'server_error_seconds' => 60,
            'network_error_seconds' => 60,
        ],
    ],
];

/*
 * Override persistente opzionale (v4.0.1+)
 * ----------------------------------------
 * Per evitare di perdere la configurazione Creators API a ogni deploy, è
 * possibile creare app/config/providers.local.php. Il file locale NON viene
 * distribuito nello ZIP e viene fuso ricorsivamente sopra i valori prudenti predefiniti.
 *
 * Questo consente di aggiornare providers.php con le nuove release senza
 * dover riapplicare manualmente modalità, interruttori delle funzioni e budget a ogni upload.
 */
require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/ConfigLocator.php';
$localPath = DF_ConfigLocator::privatePath('providers.local.php');
require_once dirname(__DIR__).'/services/SettingsRuntime.php';
$local=$localPath===null?[]:require $localPath;
if(DF_SettingsRuntime::active('provider')&&!is_array($local))throw new RuntimeException('Invalid residual provider settings');
$dfProviderConfig=DF_ConfigRegistry::mergeOverrides($dfProviderConfig,DF_SettingsRuntime::overrides('provider',is_array($local)?$local:[]));


// v4.1.33: gli interruttori del rilascio vengono caricati DOPO le impostazioni
// private. Il pacchetto si può installare senza modificare providers.local.php.
// Questa sovrapposizione riguarda solo comparatori e recupero da pagine pubbliche.
$switches = DF_ConfigRegistry::load('comparison-sources');
$dfProviderConfig['public_page_fallback']['enabled'] = $switches['public_page_fallback_enabled'];
unset($switches['public_page_fallback_enabled']);
$dfProviderConfig['public_comparators'] = array_replace($dfProviderConfig['public_comparators'] ?? [], $switches);

return $dfProviderConfig;
