<?php
declare(strict_types=1);
/**
 * Punto di accesso unico alle configurazioni distribuite di DealFinder.
 * I file sono separati per responsabilità, ma caricati tramite un solo registro.
 * Le credenziali private sono volutamente escluse e lette tramite ConfigLocator.
 * Caricamento differito: legge solo la sezione richiesta, evitando effetti collaterali.
 * [TECNICO] Non inserire qui valori personalizzati: usare il file della sezione.
 */
final class DF_ConfigRegistry {
    // Associazione fra nome logico e percorso del file; mantenere coerenti i richiami dei moduli.
    private const MAP = [
        'site' => 'site.php',
        'portal' => 'portal.php',
        'release' => 'release-manifest.php',
        'admin' => 'admin.php',
        'css-assets' => 'css-assets.php',
        'js-assets' => 'js-assets.php',
        'media-assets' => 'media-assets.php',
        'hero-assets' => 'hero-assets.php',
        'hero-responsive' => 'hero-responsive.php',
        'http-policy' => 'http-policy.php',
        'search' => 'search.php',
        'ui' => 'ui.php',
        'providers' => 'providers.php',
        'amazon-forward' => 'amazon-forward.php',
        'comparison-sources' => 'comparison-sources.php',
    ];

    /** Le liste sostituiscono la lista originale; le mappe associative aggiornano ricorsivamente le chiavi.
     * Un elenco locale deve quindi contenere tutti i valori desiderati. */
    public static function mergeOverrides(array $base, array $overrides): array {
        foreach ($overrides as $key => $value) {
            if (is_array($value) && is_array($base[$key] ?? null)
                && array_filter(array_keys($base[$key]), 'is_string')
                && ($value === [] || array_filter(array_keys($value), 'is_string'))) {
                $base[$key] = self::mergeOverrides($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }
        return $base;
    }

    /** Valida il nome della sezione e memorizza il risultato per la durata della richiesta PHP. */
    public static function load(string $section): array {
        if (!isset(self::MAP[$section])) {
            throw new InvalidArgumentException('Sezione di configurazione non riconosciuta');
        }
        static $loaded = [];
        if (isset($loaded[$section])) return $loaded[$section];
        // Evita ricorsioni incontrollate quando due sezioni si richiamano per errore.
        static $loading = [];
        if (isset($loading[$section])) throw new LogicException('Dipendenza circolare: ' . $section);
        $loading[$section] = true;
        try {
            $data = require __DIR__ . '/' . self::MAP[$section];
            if (!is_array($data)) throw new RuntimeException('Configurazione non valida: ' . $section);
            return $loaded[$section] = $data;
        } finally {
            unset($loading[$section]);
        }
    }
}
