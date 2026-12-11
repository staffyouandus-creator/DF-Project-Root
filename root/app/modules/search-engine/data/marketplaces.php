<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
require_once __DIR__.'/../shared/AffiliateTags.php';
$partnerTags = df_affiliate_tags_for_module($dfAffiliateContext ?? 'search');
$catalogue = [
  'IT' => [
    'label' => 'Amazon.it',
    'domain' => 'amazon.it',
    'currency' => '€',
    'flag' => 'it',
    'autocomplete' => [
      'host' => 'completion.amazon.it',
      'mid' => 'APJ6JRA9NG5V4',
      'lop' => 'it_IT'
    ]
  ],
  'DE' => [
    'label' => 'Amazon.de',
    'domain' => 'amazon.de',
    'currency' => '€',
    'flag' => 'de',
    'autocomplete' => [
      'host' => 'completion.amazon.de',
      'mid' => 'A1PA6795UKMFR9',
      'lop' => 'de_DE'
    ]
  ],
  'FR' => [
    'label' => 'Amazon.fr',
    'domain' => 'amazon.fr',
    'currency' => '€',
    'flag' => 'fr',
    'autocomplete' => [
      'host' => 'completion.amazon.fr',
      'mid' => 'A13V1IB3VIYZZH',
      'lop' => 'fr_FR'
    ]
  ],
  'ES' => [
    'label' => 'Amazon.es',
    'domain' => 'amazon.es',
    'currency' => '€',
    'flag' => 'es',
    'autocomplete' => [
      'host' => 'completion.amazon.es',
      'mid' => 'A1RKKUPIHCS9HS',
      'lop' => 'es_ES'
    ]
  ],
  'UK' => [
    'label' => 'Amazon.co.uk',
    'domain' => 'amazon.co.uk',
    'currency' => '£',
    'flag' => 'uk',
    'autocomplete' => [
      'host' => 'completion.amazon.co.uk',
      'mid' => 'A1F83G8C2ARO7P',
      'lop' => 'en_GB'
    ]
  ],
  'US' => [
    'label' => 'Amazon.com',
    'domain' => 'amazon.com',
    'currency' => '$',
    'flag' => 'us',
    'autocomplete' => [
      'host' => 'completion.amazon.com',
      'mid' => 'ATVPDKIKX0DER',
      'lop' => 'en_US'
    ]
  ],
  'CA' => [
    'label' => 'Amazon.ca',
    'domain' => 'amazon.ca',
    'currency' => 'C$',
    'flag' => 'ca',
    'autocomplete' => [
      'host' => 'completion.amazon.ca',
      'mid' => 'A2EUQ1WTGCTBG2',
      'lop' => 'en_CA'
    ]
  ],
  'MX' => [
    'label' => 'Amazon.com.mx',
    'domain' => 'amazon.com.mx',
    'currency' => 'MX$',
    'flag' => 'mx',
    'autocomplete' => [
      'host' => 'completion.amazon.com.mx',
      'mid' => 'A1AM78C64UM0Y8',
      'lop' => 'es_MX'
    ]
  ],
  'BR' => [
    'label' => 'Amazon.com.br',
    'domain' => 'amazon.com.br',
    'currency' => 'R$',
    'flag' => 'br',
    'autocomplete' => [
      'host' => 'completion.amazon.com.br',
      'mid' => 'A2Q3Y263D00KWC',
      'lop' => 'pt_BR'
    ]
  ],
  'AU' => [
    'label' => 'Amazon.com.au',
    'domain' => 'amazon.com.au',
    'currency' => 'A$',
    'flag' => 'au',
    'autocomplete' => [
      'host' => 'completion.amazon.com.au',
      'mid' => 'A39IBJ37TRP1C6',
      'lop' => 'en_AU'
    ]
  ],
  'IN' => [
    'label' => 'Amazon.in',
    'domain' => 'amazon.in',
    'currency' => '₹',
    'flag' => 'in',
    'autocomplete' => [
      'host' => 'completion.amazon.in',
      'mid' => 'A21TJRUUN4KGV',
      'lop' => 'en_IN'
    ]
  ],
  'JP' => [
    'label' => 'Amazon.co.jp',
    'domain' => 'amazon.co.jp',
    'currency' => '¥',
    'flag' => 'jp',
    'autocomplete' => [
      'host' => 'completion.amazon.co.jp',
      'mid' => 'A1VC38T7YXB528',
      'lop' => 'ja_JP'
    ]
  ],
  'SG' => [
    'label' => 'Amazon.sg',
    'domain' => 'amazon.sg',
    'currency' => 'S$',
    'flag' => 'sg',
    'autocomplete' => [
      'host' => 'completion.amazon.sg',
      'mid' => 'A19VAU5U5O7RUS',
      'lop' => 'en_SG'
    ]
  ],
  'NL' => [
    'label' => 'Amazon.nl',
    'domain' => 'amazon.nl',
    'currency' => '€',
    'flag' => 'nl',
    'autocomplete' => [
      'host' => 'completion.amazon.nl',
      'mid' => 'A1805IZSGTT6HS',
      'lop' => 'nl_NL'
    ]
  ],
  'SE' => [
    'label' => 'Amazon.se',
    'domain' => 'amazon.se',
    'currency' => 'kr',
    'flag' => 'se',
    'autocomplete' => [
      'host' => 'completion.amazon.se',
      'mid' => 'A2NODRKZP88ZB9',
      'lop' => 'sv_SE'
    ]
  ],
  'PL' => [
    'label' => 'Amazon.pl',
    'domain' => 'amazon.pl',
    'currency' => 'zł',
    'flag' => 'pl',
    'autocomplete' => [
      'host' => 'completion.amazon.pl',
      'mid' => 'A1C3SOZRARQ6R3',
      'lop' => 'pl_PL'
    ]
  ],
  'BE' => [
    'label' => 'Amazon.com.be',
    'domain' => 'amazon.com.be',
    'currency' => '€',
    'flag' => 'be',
    'autocomplete' => [
      'host' => 'completion.amazon.com.be',
      'mid' => 'AMEN7PMS3EDWL',
      'lop' => 'fr_BE'
    ]
  ],
  'IE' => [
    'label' => 'Amazon.ie',
    'domain' => 'amazon.ie',
    'currency' => '€',
    'flag' => 'ie',
    'autocomplete' => [
      'host' => 'completion.amazon.ie',
      'mid' => 'A28R8C7NBKEWEA',
      'lop' => 'en_IE'
    ]
  ],
  'TR' => [
    'label' => 'Amazon.com.tr',
    'domain' => 'amazon.com.tr',
    'currency' => '₺',
    'flag' => 'tr',
    'autocomplete' => [
      'host' => 'completion.amazon.com.tr',
      'mid' => 'A33AVAJ2PDY3EV',
      'lop' => 'tr_TR'
    ]
  ],
  'EG' => [
    'label' => 'Amazon.eg',
    'domain' => 'amazon.eg',
    'currency' => 'E£',
    'flag' => 'eg',
    'autocomplete' => [
      'host' => 'completion.amazon.eg',
      'mid' => 'ARBP9OOSHTCHU',
      'lop' => 'en_AE'
    ]
  ],
  'AE' => [
    'label' => 'Amazon.ae',
    'domain' => 'amazon.ae',
    'currency' => 'AED',
    'flag' => 'ae',
    'autocomplete' => [
      'host' => 'completion.amazon.ae',
      'mid' => 'A2VIGQ35RCS4UG',
      'lop' => 'en_AE'
    ]
  ],
  'SA' => [
    'label' => 'Amazon.sa',
    'domain' => 'amazon.sa',
    'currency' => 'SAR',
    'flag' => 'sa',
    'autocomplete' => [
      'host' => 'completion.amazon.sa',
      'mid' => 'A17E79C6D8DWNP',
      'lop' => 'en_AE'
    ]
  ],
  'ZA' => [
    'label' => 'Amazon.co.za',
    'domain' => 'amazon.co.za',
    'currency' => 'R',
    'flag' => 'za',
    'autocomplete' => [
      'host' => 'completion.amazon.co.za',
      'mid' => 'AE08WJ6YKNBMC',
      'lop' => 'en_ZA'
    ]
  ]
];
// A missing, empty or malformed tag must NEVER fall back to another market.
foreach ($catalogue as $code => &$market) {
    $tag = $partnerTags[$code] ?? '';
    $market['tag'] = is_string($tag) && preg_match('/^[A-Za-z0-9_-]{3,45}-(?:20|21)$/D', trim($tag))
        ? trim($tag) : '';
}
unset($market);
return $catalogue;
