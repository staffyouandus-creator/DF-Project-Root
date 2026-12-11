<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
return [
  'rating4Ids' => [
    'IT' => '490205031',
    'DE' => '419117031',
    'FR' => '437873031',
    'ES' => '831280031',
    'UK' => '419154031',
    'US' => '1248879011'
  ],
  'primeFilterIds' => [
    'IT' => '20930965031',
    'DE' => '20943776031',
    'FR' => '20934937031',
    'ES' => '20930978031',
    'UK' => '20930949031',
    'US' => '2470955011',
    'CA' => '5690392011',
    'BR' => '19171728011',
    'JP' => '2612322051'
  ],
  'advancedFilterCapabilities' => [
    'IT' => [
      'freeShipping' => 'p_n_free_shipping_eligible:20930967031',
      'deals' => [
        'daily' => 'p_n_deal_type:26901107031',
        'savings' => 'p_n_deal_type:26901109031'
      ],
      'globalStore' => [
        'searchAlias' => 'amazon-global-store'
      ]
    ],
    'US' => [
      'globalStore' => [
        'rh' => 'p_n_is-global-store-asin:16354393011'
      ]
    ]
  ]
];
