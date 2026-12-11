<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}

/*
 * Browse Node seed candidates for Amazon.it.
 *
 * IMPORTANT:
 * These IDs are only discovery candidates. DealFinder never treats them as
 * authoritative until Amazon Creators API returns the node through
 * GetBrowseNodes or SearchRefinements. The registry stores runtime verification
 * separately under /app/runtime/state and can expire/relearn nodes safely.
 */
return [
    'IT' => [
        '2844434031' => 'Abbigliamento',
        '1571281031' => 'Auto e Moto',
        '1571287031' => 'Prima infanzia',
        '6198083031' => 'Bellezza',
        '411664031' => 'Libri',
        '412607031' => 'Film e TV',
        '412610031' => 'Elettronica',
        '433843031' => 'Libri in altre lingue',
        '635017031' => 'Giardino e giardinaggio',
        '3557018031' => 'Buoni regalo',
        '6198093031' => 'Alimentari e cura della casa',
        '9699426031' => 'Handmade',
        '1571290031' => 'Cura della persona',
        '5866069031' => 'Industria e scienza',
        '2454164031' => 'Gioielli',
        '1331141031' => 'Kindle Store',
        '524016031' => 'Casa e cucina',
        '1571293031' => 'Illuminazione',
        '2454149031' => 'Valigeria',
        '1661661031' => 'App e Giochi',
        '1748204031' => 'Musica digitale',
        '412601031' => 'CD e Vinili',
        '3628630031' => 'Strumenti musicali e DJ',
        '3606311031' => 'Cancelleria e prodotti per ufficio',
        '425917031' => 'Informatica',
        '524007031' => 'Scarpe e borse',
        '412613031' => 'Software',
        '524013031' => 'Sport e tempo libero',
        '2454161031' => 'Fai da te',
        '523998031' => 'Giochi e giocattoli',
        '412604031' => 'Videogiochi',
        '524010031' => 'Orologi',
        // Useful non-root candidates observed in the AlterVista/IconA interface.
        '2808571031' => 'Arredamento',
        '1497228031' => 'Cellulari e accessori',
    ],
];
