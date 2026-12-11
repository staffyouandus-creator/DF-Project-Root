<?php
declare(strict_types=1);
require_once __DIR__ . '/../../data/portal-taxonomy.php';

$base = rtrim(df_config()['base_url'], '/');
$lang = 'it';
$marketplaces = [
        ['code' => 'IT', 'name' => 'Italia', 'domain' => 'Amazon.it', 'flag' => 'it'],
        ['code' => 'DE', 'name' => 'Germania', 'domain' => 'Amazon.de', 'flag' => 'de'],
        ['code' => 'FR', 'name' => 'Francia', 'domain' => 'Amazon.fr', 'flag' => 'fr'],
        ['code' => 'ES', 'name' => 'Spagna', 'domain' => 'Amazon.es', 'flag' => 'es'],
        ['code' => 'UK', 'name' => 'Regno Unito', 'domain' => 'Amazon.co.uk', 'flag' => 'uk'],
        ['code' => 'NL', 'name' => 'Paesi Bassi', 'domain' => 'Amazon.nl', 'flag' => 'nl'],
        ['code' => 'PL', 'name' => 'Polonia', 'domain' => 'Amazon.pl', 'flag' => 'pl'],
    ];
$requested = $_GET['market'] ?? 'IT';
$market = is_string($requested) ? strtoupper($requested) : 'IT';
if (!in_array($market, array_column($marketplaces, 'code'), true)) $market = 'IT';
if (defined('DF_PORTAL_COMMERCIAL')) { require_once __DIR__.'/../../i18n/portal-controller.php'; $market=df_portal_market_for_lang(df_portal_lang()); }
$creativeBase = dirname(__DIR__, 3) . '/assets/img/portal/mockup/';
$creativeFolder = 'it/' . $market;
if (!is_dir($creativeBase . $creativeFolder)) $creativeFolder = 'it';
$creative = '/assets/img/portal/mockup/' . $creativeFolder . '/';

return [
    'type' => 'portal',
    'lang' => $lang,
    'title' => 'DealFinder | Offerte, codici promo e confronto prezzi',
    'description' => 'Scopri le offerte selezionate da DealFinder, confronta i prezzi nei marketplace europei e trova guide e consigli per acquistare meglio.',
    'robots' => 'index,follow,max-image-preview:large',
    'canonical' => $base . '/',
    'alternates' => [
        'it' => $base . '/',
        'x-default' => $base . '/',
    ],
    'og' => [
        'type' => 'website',
        'site_name' => 'DealFinder',
        'title' => 'DealFinder | Offerte, codici promo e confronto prezzi',
        'description' => 'Offerte selezionate, ricerca prodotti, confronto tra marketplace europei e guide all’acquisto.',
        'url' => $base . '/',
        'image' => $base . '/assets/img/portal/og-dealfinder.png',
    ],
    'twitter' => [
        'card' => 'summary_large_image',
        'title' => 'DealFinder | Offerte, codici promo e confronto prezzi',
        'description' => 'Offerte selezionate, ricerca prodotti, confronto tra marketplace europei e guide all’acquisto.',
        'image' => $base . '/assets/img/portal/og-dealfinder.png',
    ],
    'iubenda' => true,
    'jsonld' => [
        [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            '@id' => $base . '/#organization',
            'name' => 'DealFinder',
            'url' => $base . '/',
            'logo' => [
                '@type' => 'ImageObject',
                'url' => $base . '/assets/img/brand/icon-512.png',
                'width' => 512,
                'height' => 512,
            ],
        ],
        [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $base . '/#website',
            'name' => 'DealFinder',
            'url' => $base . '/',
            'inLanguage' => 'it-IT',
            'publisher' => ['@id' => $base . '/#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => $base . '/search/?q={search_term_string}&market=' . $market,
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ],
    ],
    'announcement' => 'Offerte intelligenti ogni giorno: confronta prezzi, scopri sconti e risparmia in tutta Europa!',
    'hero_slides' => [
        [
            'id' => 'europe',
            'compact' => '/assets/img/portal/mockup/it/hero-clean/main-orange.webp',
            'wide' => '/assets/img/portal/mockup/it/hero-clean/main-orange.webp',
            'alt' => 'Confronta i prezzi nei marketplace europei: laptop, cuffie, fotocamera e prodotti da valutare tra diversi negozi.',
            'heading' => 'Confronta i prezzi<br>nei marketplace europei',
            'description' => 'Trova offerte in tutta Europa e confronta con più consapevolezza.',
            'button' => 'Confronta ora',
            'href' => '/compare/',
            'market' => 'IT',
        ],
        [
            'id' => 'black-friday',
            'compact' => '/assets/img/portal/mockup/it/hero-clean/main-red.webp',
            'wide' => '/assets/img/portal/mockup/it/hero-clean/main-red.webp',
            'alt' => 'Black Friday: offerte anticipate su tecnologia, cuffie, laptop, fotocamere e accessori.',
            'heading' => 'Black Friday<br>offerte anticipate',
            'description' => 'Scopri prodotti e selezioni da esplorare ogni giorno.',
            'button' => 'Scopri le offerte',
            'href' => '/offerte/?market=IT',
            'market' => 'IT',
        ],
        [
            'id' => 'studio-tech',
            'compact' => '/assets/img/portal/creative-v321/hero-tech-portrait.webp',
            'wide' => '/assets/img/portal/creative-v321/hero-tech-portrait.webp',
            'alt' => 'Fotografia editoriale di cuffie, smartphone, smartwatch e accessori tech.',
            'heading' => 'Tecnologia smart',
            'description' => 'Prodotti da esplorare nel marketplace.',
            'button' => 'Scopri ora',
            'href' => '/categorie/elettronica/?market=IT',
            'theme' => 'light',
            'market' => 'IT',
        ],
        [
            'id' => 'seasonal-ideas',
            'compact' => '/assets/img/portal/creative-v321/hero-gifts-portrait.webp',
            'wide' => '/assets/img/portal/creative-v321/hero-gifts-portrait.webp',
            'alt' => 'Fotografia editoriale di tecnologia, idee regalo e accessori per il tempo libero.',
            'heading' => 'Idee regalo<br>per ogni occasione',
            'description' => 'Scopri idee utili e confronta le offerte prima di scegliere.',
            'button' => 'Scopri le offerte',
            'href' => '/offerte/?market=IT',
            'theme' => 'light',
            'market' => 'IT',
        ],
    ],
    'hero_tiles' => [
        [
            'id' => 'top-picks',
            'image' => '/assets/img/portal/mockup/it/hero-portrait/top-picks-portrait.webp',
            'alt' => 'Scelte top di DealFinder: cuffie, smartwatch, moka e auricolari.',
            'href' => '/offerte/?market=IT',
            'heading' => 'Scelte top<br>di DealFinder', 'description' => 'Tecnologia e accessori da scoprire.', 'button' => 'Vedi la selezione',
            'label' => 'Scelte top di DealFinder',
        ],
        [
            'id' => 'discount',
            'image' => '/assets/img/portal/mockup/it/hero-portrait/discount-portrait.webp',
            'alt' => 'Occasioni e risparmio: prodotti in evidenza da esplorare.',
            'href' => '/offerte/?market=IT',
            'heading' => 'Il prezzo<br>giusto', 'description' => 'Confronta le occasioni e scegli con il tuo budget.', 'button' => 'Scopri ora',
            'label' => 'Occasioni e risparmio',
        ],
        [
            'id' => 'home',
            'image' => '/assets/img/portal/mockup/it/hero-portrait/home-portrait.webp',
            'alt' => 'Scopri idee per la casa, arredamento, decorazione e soluzioni smart.',
            'href' => '/search/?market=IT&cat=kitchen',
            'heading' => 'Scopri per<br>la tua casa', 'description' => 'Arredamento e accessori per ogni ambiente.', 'button' => 'Esplora ora',
            'label' => 'Scopri per la tua casa',
        ],
        [
            'id' => 'technology', 'image' => '/assets/img/portal/mockup/it/hero-portrait/technology-portrait.webp',
            'alt' => 'Postazione tecnologica con monitor, cuffie e accessori.',
            'heading' => 'Tecnologia smart', 'description' => 'Accessori e prodotti da esplorare.', 'button' => 'Esplora',
            'href' => '/search/?market=IT&cat=electronics', 'label' => 'Tecnologia smart',
        ],
        [
            'id' => 'kitchen', 'image' => '/assets/img/portal/mockup/it/hero-portrait/kitchen-portrait.webp',
            'alt' => 'Piccoli elettrodomestici in cucina.',
            'heading' => 'Idee per la cucina', 'description' => 'Elettrodomestici e accessori.', 'button' => 'Esplora',
            'href' => '/search/?market=IT&cat=kitchen', 'label' => 'Idee per la cucina',
        ],
        [
            'id' => 'wellness', 'image' => '/assets/img/portal/mockup/it/hero-portrait/wellness-portrait.webp',
            'alt' => 'Camera accogliente con arredamento e accessori per la casa.',
            'heading' => 'Casa e benessere', 'description' => 'Ispirazioni e comfort.', 'button' => 'Scopri',
            'href' => '/search/?market=IT&cat=garden', 'label' => 'Casa e benessere',
        ],
        [
            'id' => 'studio-smart',
            'image' => '/assets/img/portal/creative-v321/feature-smart-portrait.webp',
            'alt' => 'Fotografia editoriale di smartphone, cuffie, smartwatch e speaker.',
            'heading' => 'Ricerca e sconti',
            'description' => 'Affina le ricerche nei marketplace europei.',
            'button' => 'Scopri gli strumenti',
            'href' => '/search/?market=IT',
            'label' => 'Ricerca e sconti',
            'theme' => 'light',
        ],
        [
            'id'=>'beauty', 'image'=>'/assets/img/portal/hero-art/category-bellezza.webp', 'alt'=>'',
            'heading'=>'Bellezza e routine', 'description'=>'Cosmetici e cura quotidiana.', 'button'=>'Esplora',
            'href'=>'/categorie/bellezza/?market=IT', 'label'=>'Bellezza e routine', 'theme'=>'dark',
        ],
        [
            'id'=>'gaming', 'image'=>'/assets/img/portal/hero-art/category-gaming.webp', 'alt'=>'',
            'heading'=>'Passione gaming', 'description'=>'Console, giochi e accessori.', 'button'=>'Esplora',
            'href'=>'/categorie/gaming/?market=IT', 'label'=>'Passione gaming', 'theme'=>'dark',
        ],
    ],
    'hero_bottom' => [
        [
            'title' => 'Guide e collezioni selezionate',
            'description' => 'Approfondimenti e idee per acquisti più consapevoli.',
            'cta' => 'Leggi le guide',
            'image' => '/assets/img/portal/mockup/it/feature/banner-guides.webp',
            'alt' => 'Postazione di lavoro con computer, libreria e lampada.',
            'href' => '/blog/',
        ],
        [
            'title' => 'Ricerca e sconti',
            'description' => 'Affina le ricerche nei marketplace europei.',
            'cta' => 'Scopri gli strumenti',
            'image' => '/assets/img/portal/mockup/it/feature/banner-offers.webp',
            'alt' => 'Caricatore, hub USB e accessori elettronici su una scrivania.',
            'href' => '/search/?market=IT',
        ],
    ],
    // Nessuna scheda prodotto dimostrativa: soltanto risultati autorizzati Amazon.
    'products' => [],
    // Categorie Amazon.it ufficiali e otto vetrine editoriali popolari.
    'categories' => df_portal_amazon_categories($creative),
    'popular_categories' => df_portal_amazon_popular_categories($creative),
    'marketplaces' => $marketplaces,
    'market' => $market,
];
