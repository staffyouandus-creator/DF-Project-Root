<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
$data = [
  'countryNames' => [
    'it' => [
      'IT' => 'Italia',
      'DE' => 'Germania',
      'FR' => 'Francia',
      'ES' => 'Spagna',
      'UK' => 'Regno Unito',
      'US' => 'Stati Uniti',
      'CA' => 'Canada',
      'MX' => 'Messico',
      'BR' => 'Brasile',
      'AU' => 'Australia',
      'IN' => 'India',
      'JP' => 'Giappone',
      'SG' => 'Singapore',
      'NL' => 'Paesi Bassi',
      'SE' => 'Svezia',
      'PL' => 'Polonia',
      'BE' => 'Belgio',
      'IE' => 'Irlanda',
      'TR' => 'Turchia',
      'EG' => 'Egitto',
      'AE' => 'Emirati Arabi Uniti',
      'SA' => 'Arabia Saudita',
      'ZA' => 'Sudafrica'
    ],
    'en' => [
      'IT' => 'Italy',
      'DE' => 'Germany',
      'FR' => 'France',
      'ES' => 'Spain',
      'UK' => 'United Kingdom',
      'US' => 'United States',
      'CA' => 'Canada',
      'MX' => 'Mexico',
      'BR' => 'Brazil',
      'AU' => 'Australia',
      'IN' => 'India',
      'JP' => 'Japan',
      'SG' => 'Singapore',
      'NL' => 'Netherlands',
      'SE' => 'Sweden',
      'PL' => 'Poland',
      'BE' => 'Belgium',
      'IE' => 'Ireland',
      'TR' => 'Turkey',
      'EG' => 'Egypt',
      'AE' => 'United Arab Emirates',
      'SA' => 'Saudi Arabia',
      'ZA' => 'South Africa'
    ],
    'de' => [
      'IT' => 'Italien',
      'DE' => 'Deutschland',
      'FR' => 'Frankreich',
      'ES' => 'Spanien',
      'UK' => 'Vereinigtes Königreich',
      'US' => 'Vereinigte Staaten',
      'CA' => 'Kanada',
      'MX' => 'Mexiko',
      'BR' => 'Brasilien',
      'AU' => 'Australien',
      'IN' => 'Indien',
      'JP' => 'Japan',
      'SG' => 'Singapur',
      'NL' => 'Niederlande',
      'SE' => 'Schweden',
      'PL' => 'Polen',
      'BE' => 'Belgien',
      'IE' => 'Irland',
      'TR' => 'Türkei',
      'EG' => 'Ägypten',
      'AE' => 'Vereinigte Arabische Emirate',
      'SA' => 'Saudi-Arabien',
      'ZA' => 'Südafrika'
    ],
    'es' => [
      'IT' => 'Italia',
      'DE' => 'Alemania',
      'FR' => 'Francia',
      'ES' => 'España',
      'UK' => 'Reino Unido',
      'US' => 'Estados Unidos',
      'CA' => 'Canadá',
      'MX' => 'México',
      'BR' => 'Brasil',
      'AU' => 'Australia',
      'IN' => 'India',
      'JP' => 'Japón',
      'SG' => 'Singapur',
      'NL' => 'Países Bajos',
      'SE' => 'Suecia',
      'PL' => 'Polonia',
      'BE' => 'Bélgica',
      'IE' => 'Irlanda',
      'TR' => 'Turquía',
      'EG' => 'Egipto',
      'AE' => 'Emiratos Árabes Unidos',
      'SA' => 'Arabia Saudí',
      'ZA' => 'Sudáfrica'
    ],
    'fr' => [
      'IT' => 'Italie',
      'DE' => 'Allemagne',
      'FR' => 'France',
      'ES' => 'Espagne',
      'UK' => 'Royaume-Uni',
      'US' => 'États-Unis',
      'CA' => 'Canada',
      'MX' => 'Mexique',
      'BR' => 'Brésil',
      'AU' => 'Australie',
      'IN' => 'Inde',
      'JP' => 'Japon',
      'SG' => 'Singapour',
      'NL' => 'Pays-Bas',
      'SE' => 'Suède',
      'PL' => 'Pologne',
      'BE' => 'Belgique',
      'IE' => 'Irlande',
      'TR' => 'Turquie',
      'EG' => 'Égypte',
      'AE' => 'Émirats arabes unis',
      'SA' => 'Arabie saoudite',
      'ZA' => 'Afrique du Sud'
    ]
  ],
  'categories' => [
    'IT' => [
      [
        'aps',
        'Tutte le categorie'
      ],
      [
        'grocery',
        'Alimentari e cura della casa'
      ],
      [
        'mobile-apps',
        'App e Giochi'
      ],
      [
        'automotive',
        'Auto e Moto'
      ],
      [
        'beauty',
        'Bellezza'
      ],
      [
        'gift-cards',
        'Buoni regalo'
      ],
      [
        'office-products',
        'Cancelleria e prodotti per ufficio'
      ],
      [
        'kitchen',
        'Casa e cucina'
      ],
      [
        'music',
        'CD e Vinili'
      ],
      [
        'industrial',
        'Commercio, Industria e Scienza'
      ],
      [
        'amazon-devices',
        'Dispositivi Amazon e Accessori'
      ],
      [
        'electronics',
        'Elettronica'
      ],
      [
        'diy',
        'Fai da te'
      ],
      [
        'dvd',
        'Film e TV'
      ],
      [
        'garden',
        'Giardino e giardinaggio'
      ],
      [
        'toys',
        'Giochi e giocattoli'
      ],
      [
        'appliances',
        'Grandi elettrodomestici'
      ],
      [
        'lighting',
        'Illuminazione'
      ],
      [
        'computers',
        'Informatica'
      ],
      [
        'digital-text',
        'Kindle Store'
      ],
      [
        'stripbooks',
        'Libri'
      ],
      [
        'fashion',
        'Moda'
      ],
      [
        'digital-music',
        'Musica Digitale'
      ],
      [
        'baby',
        'Prima infanzia'
      ],
      [
        'pets',
        'Prodotti per animali domestici'
      ],
      [
        'hpc',
        'Salute e cura della persona'
      ],
      [
        'software',
        'Software'
      ],
      [
        'sporting',
        'Sport e tempo libero'
      ],
      [
        'mi',
        'Strumenti musicali e DJ'
      ],
      [
        'videogames',
        'Videogiochi'
      ]
    ],
    'DE' => [
      [
        'aps',
        'Alle Kategorien'
      ],
      [
        'electronics',
        'Elektronik & Foto'
      ],
      [
        'computers',
        'Computer & Zubehör'
      ],
      [
        'photo',
        'Kamera & Foto'
      ],
      [
        'kitchen',
        'Küche, Haushalt & Wohnen'
      ],
      [
        'diy',
        'Baumarkt'
      ],
      [
        'beauty',
        'Kosmetik'
      ],
      [
        'grocery',
        'Lebensmittel & Getränke'
      ],
      [
        'office-products',
        'Bürobedarf & Schreibwaren'
      ],
      [
        'pets',
        'Haustier'
      ],
      [
        'sports',
        'Sport & Freizeit'
      ],
      [
        'toys',
        'Spielzeug'
      ],
      [
        'videogames',
        'Games'
      ],
      [
        'stripbooks',
        'Bücher'
      ],
      [
        'automotive',
        'Auto & Motorrad'
      ],
      [
        'fashion',
        'Fashion'
      ],
      [
        'warehouse-deals',
        'Amazon Retourenkauf'
      ],
      [
        'amazon-devices',
        'Amazon Geräte'
      ],
      [
        'appliances',
        'Elektro-Großgeräte'
      ],
      [
        'outdoor',
        'Garten'
      ],
      [
        'drugstore',
        'Drogerie & Körperpflege'
      ],
      [
        'baby',
        'Baby'
      ],
      [
        'mi',
        'Musikinstrumente'
      ]
    ],
    'FR' => [
      [
        'aps',
        'Toutes les catégories'
      ],
      [
        'electronics',
        'High-Tech'
      ],
      [
        'computers',
        'Informatique'
      ],
      [
        'kitchen',
        'Cuisine & Maison'
      ],
      [
        'diy',
        'Bricolage'
      ],
      [
        'beauty',
        'Beauté et Parfum'
      ],
      [
        'grocery',
        'Epicerie'
      ],
      [
        'office-products',
        'Fournitures de bureau'
      ],
      [
        'pets',
        'Animalerie'
      ],
      [
        'sports',
        'Sports et Loisirs'
      ],
      [
        'toys',
        'Jeux et Jouets'
      ],
      [
        'videogames',
        'Jeux vidéo'
      ],
      [
        'stripbooks',
        'Livres'
      ],
      [
        'automotive',
        'Auto et Moto'
      ],
      [
        'fashion',
        'Mode'
      ],
      [
        'warehouse-deals',
        'Amazon Seconde main'
      ],
      [
        'amazon-devices',
        'Appareils Amazon'
      ],
      [
        'appliances',
        'Gros électroménager'
      ],
      [
        'garden',
        'Jardin'
      ],
      [
        'hpc',
        'Hygiène et Santé'
      ],
      [
        'baby',
        'Bébés & Puériculture'
      ],
      [
        'mi',
        'Instruments de musique'
      ]
    ],
    'ES' => [
      [
        'aps',
        'Todas las categorías'
      ],
      [
        'electronics',
        'Electrónica'
      ],
      [
        'computers',
        'Informática'
      ],
      [
        'kitchen',
        'Hogar y cocina'
      ],
      [
        'diy',
        'Bricolaje y herramientas'
      ],
      [
        'beauty',
        'Belleza'
      ],
      [
        'grocery',
        'Alimentación y bebidas'
      ],
      [
        'office-products',
        'Oficina y papelería'
      ],
      [
        'pets',
        'Productos para mascotas'
      ],
      [
        'sporting',
        'Deportes y aire libre'
      ],
      [
        'toys',
        'Juguetes y juegos'
      ],
      [
        'videogames',
        'Videojuegos'
      ],
      [
        'stripbooks',
        'Libros'
      ],
      [
        'automotive',
        'Coche y Moto'
      ],
      [
        'fashion',
        'Moda'
      ],
      [
        'warehouse-deals',
        'Amazon Segunda mano'
      ],
      [
        'amazon-devices',
        'Dispositivos de Amazon'
      ],
      [
        'appliances',
        'Grandes electrodomésticos'
      ],
      [
        'lawngarden',
        'Jardín'
      ],
      [
        'hpc',
        'Salud y cuidado personal'
      ],
      [
        'baby',
        'Bebé'
      ],
      [
        'mi',
        'Instrumentos musicales'
      ]
    ],
    'UK' => [
      [
        'aps',
        'All categories'
      ],
      [
        'electronics',
        'Electronics & Photo'
      ],
      [
        'computers',
        'Computers & Accessories'
      ],
      [
        'photo',
        'Camera & Photo'
      ],
      [
        'kitchen',
        'Home & Kitchen'
      ],
      [
        'diy',
        'Home Improvement'
      ],
      [
        'beauty',
        'Beauty'
      ],
      [
        'grocery',
        'Grocery'
      ],
      [
        'office-products',
        'Office Products'
      ],
      [
        'pets',
        'Pet Supplies'
      ],
      [
        'sports',
        'Sports'
      ],
      [
        'toys',
        'Toys & Games'
      ],
      [
        'videogames',
        'PC & Video Games'
      ],
      [
        'stripbooks',
        'Books'
      ],
      [
        'automotive',
        'Automotive'
      ],
      [
        'fashion',
        'Fashion'
      ],
      [
        'warehouse-deals',
        'Amazon Resale'
      ],
      [
        'amazon-devices',
        'Amazon Devices'
      ],
      [
        'appliances',
        'Large Appliances'
      ],
      [
        'outdoor',
        'Garden & Outdoors'
      ],
      [
        'drugstore',
        'Health & Personal Care'
      ],
      [
        'baby',
        'Baby'
      ],
      [
        'mi',
        'Musical Instruments'
      ]
    ],
    'US' => [
      [
        'aps',
        'All departments'
      ],
      [
        'electronics',
        'Electronics'
      ],
      [
        'computers-intl-ship',
        'Computers'
      ],
      [
        'photo-video',
        'Camera & Photo'
      ],
      [
        'kitchen-intl-ship',
        'Home & Kitchen'
      ],
      [
        'tools-intl-ship',
        'Tools & Home Improvement'
      ],
      [
        'beauty-intl-ship',
        'Beauty & Personal Care'
      ],
      [
        'grocery',
        'Grocery & Gourmet Food'
      ],
      [
        'office-products',
        'Office Products'
      ],
      [
        'pets-intl-ship',
        'Pet Supplies'
      ],
      [
        'sporting-intl-ship',
        'Sports & Outdoors'
      ],
      [
        'toys-and-games-intl-ship',
        'Toys & Games'
      ],
      [
        'videogames-intl-ship',
        'Video Games'
      ],
      [
        'stripbooks-intl-ship',
        'Books'
      ],
      [
        'automotive-intl-ship',
        'Automotive'
      ],
      [
        'fashion',
        'Fashion'
      ],
      [
        'warehouse-deals',
        'Amazon Resale'
      ],
      [
        'amazon-devices',
        'Amazon Devices'
      ],
      [
        'appliances',
        'Appliances'
      ],
      [
        'lawngarden',
        'Patio, Lawn & Garden'
      ],
      [
        'hpc-intl-ship',
        'Health & Household'
      ],
      [
        'baby-products-intl-ship',
        'Baby'
      ],
      [
        'mi',
        'Musical Instruments'
      ]
    ]
  ],
  'specialCategoryParams' => [
    'IT' => [
      'amazon-renewed' => [
        'srs' => '10675215031'
      ]
    ]
  ],
  'extraCategories' => [
    'IT' => [
      [
        'handmade',
        'Handmade'
      ],
      [
        'jewelry',
        'Gioielli'
      ],
      [
        'watches',
        'Orologi'
      ],
      [
        'shoes',
        'Scarpe e borse'
      ],
      [
        'luggage',
        'Valigeria'
      ],
      [
        'warehouse-deals',
        'Amazon Seconda mano'
      ],
      [
        'amazon-renewed',
        'Amazon Renewed'
      ]
    ],
    'DE' => [
      [
        'mobile-apps',
        'Apps & Spiele'
      ],
      [
        'digital-text',
        'Kindle-Shop'
      ],
      [
        'gift-cards',
        'Geschenkgutscheine'
      ],
      [
        'industrial',
        'Gewerbe, Industrie & Wissenschaft'
      ],
      [
        'digital-music',
        'Digitale Musik'
      ],
      [
        'software',
        'Software'
      ],
      [
        'dvd',
        'DVD & Blu-ray'
      ],
      [
        'popular',
        'Musik-CDs & Vinyl'
      ]
    ],
    'FR' => [
      [
        'mobile-apps',
        'Applis & Jeux'
      ],
      [
        'digital-text',
        'Boutique Kindle'
      ],
      [
        'gift-cards',
        'Chèques-cadeaux'
      ],
      [
        'industrial',
        'Commerce, Industrie & Science'
      ],
      [
        'digital-music',
        'Musique numérique'
      ],
      [
        'software',
        'Logiciels'
      ],
      [
        'dvd',
        'DVD & Blu-ray'
      ],
      [
        'popular',
        'CD & Vinyles'
      ]
    ],
    'ES' => [
      [
        'mobile-apps',
        'Apps y Juegos'
      ],
      [
        'digital-text',
        'Tienda Kindle'
      ],
      [
        'gift-cards',
        'Cheques regalo'
      ],
      [
        'industrial',
        'Industria, empresas y ciencia'
      ],
      [
        'digital-music',
        'Música digital'
      ],
      [
        'software',
        'Software'
      ],
      [
        'dvd',
        'Películas y TV'
      ],
      [
        'music',
        'CD y vinilos'
      ]
    ],
    'UK' => [
      [
        'mobile-apps',
        'Apps & Games'
      ],
      [
        'digital-text',
        'Kindle Store'
      ],
      [
        'gift-cards',
        'Gift Cards'
      ],
      [
        'industrial',
        'Business, Industry & Science'
      ],
      [
        'digital-music',
        'Digital Music'
      ],
      [
        'software',
        'Software'
      ],
      [
        'dvd',
        'DVD & Blu-ray'
      ],
      [
        'popular',
        'CDs & Vinyl'
      ]
    ],
    'US' => [
      [
        'mobile-apps',
        'Apps & Games'
      ],
      [
        'digital-text',
        'Kindle Store'
      ],
      [
        'gift-cards',
        'Gift Cards'
      ],
      [
        'industrial',
        'Industrial & Scientific'
      ],
      [
        'digital-music',
        'Digital Music'
      ],
      [
        'software',
        'Software'
      ],
      [
        'movies-tv',
        'Movies & TV'
      ],
      [
        'popular',
        'CDs & Vinyl'
      ]
    ]
  ],
  'fallbackCategories' => [
    'it' => [
      [
        'aps',
        'Tutte le categorie'
      ],
      [
        'electronics',
        'Elettronica'
      ],
      [
        'computers',
        'Informatica'
      ],
      [
        'kitchen',
        'Casa e cucina'
      ],
      [
        'beauty',
        'Bellezza'
      ],
      [
        'office-products',
        'Ufficio'
      ],
      [
        'pets',
        'Animali'
      ],
      [
        'sporting',
        'Sport'
      ],
      [
        'toys',
        'Giochi'
      ],
      [
        'videogames',
        'Videogiochi'
      ],
      [
        'stripbooks',
        'Libri'
      ],
      [
        'fashion',
        'Moda'
      ]
    ],
    'en' => [
      [
        'aps',
        'All departments'
      ],
      [
        'electronics',
        'Electronics'
      ],
      [
        'computers',
        'Computers'
      ],
      [
        'kitchen',
        'Home & Kitchen'
      ],
      [
        'beauty',
        'Beauty'
      ],
      [
        'office-products',
        'Office Products'
      ],
      [
        'pets',
        'Pet Supplies'
      ],
      [
        'sporting',
        'Sports & Outdoors'
      ],
      [
        'toys',
        'Toys & Games'
      ],
      [
        'videogames',
        'Video Games'
      ],
      [
        'stripbooks',
        'Books'
      ],
      [
        'fashion',
        'Fashion'
      ]
    ],
    'de' => [
      [
        'aps',
        'Alle Kategorien'
      ],
      [
        'electronics',
        'Elektronik'
      ],
      [
        'computers',
        'Computer'
      ],
      [
        'kitchen',
        'Küche & Haushalt'
      ],
      [
        'beauty',
        'Beauty'
      ],
      [
        'office-products',
        'Büro'
      ],
      [
        'pets',
        'Haustier'
      ],
      [
        'sports',
        'Sport'
      ],
      [
        'toys',
        'Spielzeug'
      ],
      [
        'videogames',
        'Games'
      ],
      [
        'stripbooks',
        'Bücher'
      ],
      [
        'fashion',
        'Mode'
      ]
    ],
    'es' => [
      [
        'aps',
        'Todas las categorías'
      ],
      [
        'electronics',
        'Electrónica'
      ],
      [
        'computers',
        'Informática'
      ],
      [
        'kitchen',
        'Hogar y cocina'
      ],
      [
        'beauty',
        'Belleza'
      ],
      [
        'office-products',
        'Oficina'
      ],
      [
        'pets',
        'Mascotas'
      ],
      [
        'sporting',
        'Deportes'
      ],
      [
        'toys',
        'Juguetes'
      ],
      [
        'videogames',
        'Videojuegos'
      ],
      [
        'stripbooks',
        'Libros'
      ],
      [
        'fashion',
        'Moda'
      ]
    ],
    'fr' => [
      [
        'aps',
        'Toutes les catégories'
      ],
      [
        'electronics',
        'High-Tech'
      ],
      [
        'computers',
        'Informatique'
      ],
      [
        'kitchen',
        'Cuisine & Maison'
      ],
      [
        'beauty',
        'Beauté'
      ],
      [
        'office-products',
        'Bureau'
      ],
      [
        'pets',
        'Animalerie'
      ],
      [
        'sports',
        'Sports'
      ],
      [
        'toys',
        'Jeux & Jouets'
      ],
      [
        'videogames',
        'Jeux vidéo'
      ],
      [
        'stripbooks',
        'Livres'
      ],
      [
        'fashion',
        'Mode'
      ]
    ]
  ]
];

require_once __DIR__.'/../i18n/CategoryLocale.php';
return df_category_localizations($data);
