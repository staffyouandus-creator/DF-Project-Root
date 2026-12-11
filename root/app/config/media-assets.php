<?php
declare(strict_types=1);
/**
 * Alias delle risorse statiche binariamente identiche (SHA-256).
 * Chiave: URL pubblico storico; valore: percorso fisico canonico dalla root.
 * [TECNICO] Mantenere estensioni identiche, niente catene, URL esterni o query.
 * Non modificare per associare immagini soltanto simili: verificare i byte.
 * Dopo ogni modifica rigenerare i blocchi Apache con tests/media_assets.py --sync-rules.
 * Gli URL pubblici restano invariati; la mappa risolve anche i controlli PHP su disco.
 */
return [
    '/assets/img/brand/dealfinder-piggybank.png' => '/assets/img/brand/icon-512.png',
    '/assets/img/portal/collection-editorial/top-bellezza.webp' => '/assets/img/portal/collection-editorial/bellezza-30.webp',
    '/assets/img/portal/collection-editorial/top-minimo-365.webp' => '/assets/img/portal/collection-editorial/prime-stellari.webp',
    '/assets/img/portal/collection-editorial/top-sport.webp' => '/assets/img/portal/collection-editorial/sotto-50.webp',
    '/assets/img/portal/collection-editorial/top-tecnologia.webp' => '/assets/img/portal/collection-editorial/offerte-lampo.webp',
    '/assets/img/portal/collection-editorial/top-videogiochi.webp' => '/assets/img/portal/collection-editorial/giocattoli-30.webp',
    '/assets/img/portal/creative-v321/category-tech-photo.webp' => '/assets/img/portal/hero-v323/technology-devices.webp',
    '/assets/img/portal/creative-v321/collection-3d-tag.webp' => '/assets/img/portal/hero-v323/discount-tag-3d.webp',
    '/assets/img/portal/creative-v321/notfound-3d.webp' => '/assets/img/portal/hero-v323/notfound-alternative.webp',
    '/search/assets/img/brand/apple-touch-icon.png' => '/assets/img/brand/apple-touch-icon.png',
    '/search/assets/img/brand/favicon-32.png' => '/assets/img/brand/favicon-32.png',
    '/search/assets/img/brand/theme-moon.svg' => '/assets/img/ui/theme-moon.svg',
    '/search/assets/img/brand/theme-sun.svg' => '/assets/img/ui/theme-sun.svg',
    '/search/assets/img/editorial/context/catalogue.webp' => '/assets/img/portal/hero-tools.webp',
    '/search/assets/img/editorial/scenes/checklist-notes.webp' => '/assets/img/portal/hero-guides.webp',
    '/search/assets/img/editorial/scenes/home-lamp.webp' => '/assets/img/portal/hero-home.webp',
    '/search/assets/img/editorial/scenes/sale-price-tags.webp' => '/assets/img/portal/hero-deals.webp',
    '/search/assets/img/editorial/sections/casa-luci.webp' => '/assets/img/portal/hero-home.webp',
    '/search/assets/img/editorial/sections/casa-plaid.webp' => '/search/assets/img/editorial/scenes/bedding-plaid.webp',
    '/search/assets/img/editorial/spedizione-europa.webp' => '/assets/img/portal/hero-europe.webp',
    '/search/assets/img/flags/en.svg' => '/search/assets/img/flags/uk.svg',
];
