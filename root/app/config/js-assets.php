<?php
declare(strict_types=1);
/**
 * Manifesto tecnico degli script condivisi. Un solo URL canonico per risorsa.
 * [TECNICO] Revisioni: primi 12 caratteri SHA-256; aggiornare dopo ogni modifica.
 * L'ordine e gli attributi di caricamento restano nei template.
 * Non modificare i percorsi senza verificare gli alias Apache storici.
 */
return [
    'portal-home-v2' => ['path' => '/assets/js/portal-home-v2.js', 'revision' => '5be6a7e4547f'],
    'portal-mega-v1' => ['path' => '/assets/js/portal-mega-v1.js', 'revision' => '61fd1dffc438'],
    'portal-quick-v1' => ['path' => '/assets/js/portal-quick-v1.js', 'revision' => '7fab2ce0be35'],
    // Bootstrap completo: si carica solo nei moduli che richiedono componenti JS.
    // [PERSONALIZZABILE] Aggiungere 'blog-localized' se in futuro si introducono
    // componenti interattivi Bootstrap negli articoli tradotti. Il CSS resta indipendente.
    'bootstrap' => ['path' => '/search/assets/vendor/bootstrap/bootstrap.bundle.min.js', 'revision' => 'cb789b7cec81', 'modules' => ['search']],
    'nav-scroll' => ['path' => '/search/assets/js/nav-scroll.js', 'revision' => '835cd3e847c7'],
    'contact-hub-exact' => ['path' => '/search/assets/js/contact-hub-exact.js', 'revision' => '33b458574d4c'],
    'compare-logic' => ['path' => '/search/assets/js/compare-logic.js', 'revision' => '26f358d37732'],
    'blog-extras' => ['path' => '/search/assets/js/blog-extras.js', 'revision' => '99200bea5101'],
    'blog-navigation-r17' => ['path' => '/blog/assets/js/portal-blog-react-r17.js', 'revision' => '618b671602f4', 'integrity' => 'sha256-YYtnFgL0tjQL+tj7u6gBvJ6FTESnE+/ZLiCvAs6GpLM='],
];
