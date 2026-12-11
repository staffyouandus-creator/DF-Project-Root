<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
return [
  'quickDefs' => [
    [
      'id' => 'deals',
      'path' => '/deals'
    ],
    [
      'id' => 'coupons',
      'path' => '/coupons'
    ],
    [
      'id' => 'renewed',
      'path' => '/renewed'
    ],
    [
      'id' => 'resale',
      'special' => 'resale'
    ],
    [
      'id' => 'best',
      'path' => '/gp/bestsellers'
    ],
    [
      'id' => 'new',
      'path' => '/gp/new-releases'
    ],
    [
      'id' => 'movers',
      'path' => '/gp/movers-and-shakers'
    ],
    [
      'id' => 'wished',
      'path' => '/gp/most-wished-for'
    ],
    [
      'id' => 'gifted',
      'path' => '/gp/most-gifted'
    ]
  ],
  'quickSvg' => [
    'deals' => '<svg viewBox="0 0 32 32"><path d="M18 2 7 18h8l-1 12 11-17h-8z"/></svg>',
    'coupons' => '<svg viewBox="0 0 32 32"><path d="M4 9a3 3 0 0 0 3-3h18a3 3 0 0 0 3 3v14a3 3 0 0 0-3 3H7a3 3 0 0 0-3-3z"/><path d="m11 21 10-10M11 12h.01M21 20h.01"/></svg>',
    'renewed' => '<svg viewBox="0 0 32 32"><path d="M25 10a11 11 0 0 0-18-1l-3 4"/><path d="M4 6v7h7M7 22a11 11 0 0 0 18 1l3-4"/><path d="M28 26v-7h-7"/></svg>',
    'resale' => '<svg viewBox="0 0 32 32"><path d="M5 10 16 4l11 6-11 6zM5 10v13l11 6 11-6V10M16 16v13"/></svg>',
    'best' => '<svg viewBox="0 0 32 32"><path d="m16 3 3.5 7 7.5 1-5.5 5.2 1.4 7.5L16 20l-6.9 3.7 1.4-7.5L5 11l7.5-1z"/></svg>',
    'new' => '<svg viewBox="0 0 32 32"><path d="M16 3l1.7 5.3L23 10l-5.3 1.7L16 17l-1.7-5.3L9 10l5.3-1.7zM25 18l1 3 3 1-3 1-1 3-1-3-3-1 3-1zM8 20l1.2 3.8L13 25l-3.8 1.2L8 30l-1.2-3.8L3 25l3.8-1.2z"/></svg>',
    'movers' => '<svg viewBox="0 0 32 32"><path d="M5 25 13 17l5 5 9-12"/><path d="M20 10h7v7"/></svg>',
    'wished' => '<svg viewBox="0 0 32 32"><path d="M16 27S5 21 5 12a6 6 0 0 1 11-3 6 6 0 0 1 11 3c0 9-11 15-11 15z"/></svg>',
    'gifted' => '<svg viewBox="0 0 32 32"><path d="M4 13h24v15H4zM3 9h26v5H3zM16 9v19"/><path d="M16 9c-5 0-7-1-7-4 0-2 2-3 4-2 2 1 3 4 3 6zM16 9c5 0 7-1 7-4 0-2-2-3-4-2-2 1-3 4-3 6z"/></svg>'
  ],
  'resalePaths' => [
    'IT' => '/Seconda-mano/b/?node=3581999031',
    'DE' => '/s?ie=UTF8&keywords=Amazon%20Retourenkauf',
    'FR' => '/s?ie=UTF8&keywords=Amazon%20Seconde%20main',
    'ES' => '/s?ie=UTF8&keywords=Amazon%20Segunda%20mano',
    'UK' => '/s?ie=UTF8&keywords=Amazon%20Resale',
    'US' => '/Warehouse-Deals/b?ie=UTF8&node=10158976011',
    'CA' => '/s?ie=UTF8&keywords=Amazon%20Resale',
    'MX' => '/s?ie=UTF8&keywords=Amazon%20Reacondicionados',
    'BR' => '/s?ie=UTF8&keywords=Amazon%20Renovados',
    'AU' => '/s?ie=UTF8&keywords=Amazon%20Resale',
    'IN' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'JP' => '/s?ie=UTF8&keywords=Amazon%20アウトレット',
    'SG' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'NL' => '/s?ie=UTF8&keywords=Amazon%20Retourenkopen',
    'SE' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'PL' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'BE' => '/s?ie=UTF8&keywords=Amazon%20Seconde%20main',
    'IE' => '/s?ie=UTF8&keywords=Amazon%20Resale',
    'TR' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'EG' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'AE' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'SA' => '/s?ie=UTF8&keywords=Amazon%20Renewed',
    'ZA' => '/s?ie=UTF8&keywords=Amazon%20Resale'
  ]
];
