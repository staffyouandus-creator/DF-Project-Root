<?php
declare(strict_types=1);
/**
 * Manifesto tecnico dei CSS condivisi: un solo URL e una sola revisione per risorsa.
 * I gruppi definiscono l'ordine di caricamento, che è parte del comportamento grafico.
 * [TECNICO] Non riordinare i gruppi senza verifica della cascata CSS.
 * Le revisioni sono i primi 12 caratteri SHA-256 dei file: aggiornarle quando
 * cambia il contenuto, insieme agli @import di compatibilità dei vecchi bundle.
 * Non sono personalizzazioni grafiche: modificare i fogli di stile pertinenti.
 */
return [
    'assets' => [
        'portal-home-v2' => ['path' => '/assets/css/portal-home-v2.css', 'revision' => '30d458e62f39'],
        'portal-mega-v1' => ['path' => '/assets/css/portal-mega-v1.css', 'revision' => 'fd21223ce602'],
        'portal-chrome-parity-v1' => ['path' => '/assets/css/portal-chrome-parity-v1.css', 'revision' => '80812bd7671b'],
        'portal-hero-compact' => ['path' => '/assets/css/portal-hero-compact.css', 'revision' => 'd71a3a8597c2'],
        'bootstrap' => ['path' => '/search/assets/vendor/bootstrap/bootstrap.min.css', 'revision' => 'a31a97d0b41c'],
        'guides' => ['path' => '/search/assets/css/guides.css', 'revision' => '120cbd38b126'],
        'chrome' => ['path' => '/search/assets/css/chrome.css', 'revision' => 'ed427b42c12d'],
        'contact' => ['path' => '/search/assets/css/contact-hub.css', 'revision' => '5d1c8a87d498'],
        'blog-site' => ['path' => '/search/assets/css/site.css', 'revision' => 'eff03c19eadf'],
        'blog-tail' => ['path' => '/blog/assets/css/blog-runtime-tail.css', 'revision' => '59bc0dab1e2d'],
        'compare-local' => ['path' => '/compare/assets/css/compare-runtime-local.css', 'revision' => 'cbf0e9bd143f'],
    ],
    'groups' => [
        'search-bootstrap' => ['bootstrap'],
        'search-chrome-contact' => ['chrome', 'contact'],
        'blog' => ['bootstrap', 'blog-site', 'guides', 'chrome', 'contact', 'blog-tail'],
        'compare' => ['bootstrap', 'compare-local', 'contact'],
    ],
];
