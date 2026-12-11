<?php
/**
 * SINTESI — Interruttori delle fonti sperimentali di confronto prezzi, condivisi con Search/Compare 4.3.16.
 * DETTAGLIO — Questi valori vengono applicati dopo providers.local.php e
 * prevalgono sulle corrispondenti opzioni dei comparatori e del recupero HTML.
 * Non contiene credenziali. Creators API e i feed autorizzati sono indipendenti.
 * Mantenere disattivate le fonti prive di autorizzazione verificata.
 */
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
return [
    // [PERSONALIZZABILE] Interruttore generale delle richieste ai comparatori terzi.
    'enabled' => false,
    // [PERSONALIZZABILE] Interruttori delle singole fonti; richiedono anche enabled=true.
    'sources' => [
        'komparzon' => false,
        'zonscope' => false,
    ],
    // [PERSONALIZZABILE] Limiti di richieste e prodotti per singolo gruppo di elaborazione.
    'max_requests_per_batch' => 2,
    'max_products_per_batch' => 1,
    // Età massima in ore del dato di prezzo accettato.
    'max_age_hours' => 24,
    // Non trattare un prezzo senza timestamp verificato come prezzo corrente.
    'accept_undated_komparzon' => false,
    // Mappa opzionale di URL prodotto della fonte Zonscope; vuota per impostazione iniziale.
    'zonscope_product_urls' => [],
    // false disattiva anche il vecchio recupero diretto dalle pagine HTML Amazon.
    // Non disabilita Creators API.
    'public_page_fallback_enabled' => false,
];
