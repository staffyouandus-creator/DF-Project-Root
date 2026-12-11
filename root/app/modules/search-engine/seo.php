<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
return [
  'it' => [
    'og_locale' => 'it_IT',
    'features' => [
      '23 marketplace internazionali supportati',
      'Categorie prodotto disponibili',
      'Filtro percentuale di sconto',
      'Filtro Prime dove supportato',
      'Valutazione minima, stato, spedizione e offerte dove supportati',
      'Suggerimenti di ricerca',
      'Ricerche salvate nel browser'
    ]
  ],
  'en' => [
    'og_locale' => 'en_GB',
    'features' => [
      '23 supported international marketplaces',
      'Available product categories',
      'Percentage discount filter',
      'Prime filter where supported',
      'Minimum rating, condition, shipping and deal filters where supported',
      'Search suggestions',
      'Saved searches in the browser'
    ]
  ],
  'de' => [
    'og_locale' => 'de_DE',
    'features' => [
      '23 unterstützte internationale Marktplätze',
      'Verfügbare Produktkategorien',
      'Prozentualer Rabattfilter',
      'Prime-Filter, wo unterstützt',
      'Mindestbewertung, Zustand, Versand und Angebotsfilter, wo unterstützt',
      'Suchvorschläge',
      'Gespeicherte Suchen im Browser'
    ]
  ],
  'es' => [
    'og_locale' => 'es_ES',
    'features' => [
      '23 marketplaces internacionales compatibles',
      'Categorías de producto disponibles',
      'Filtro de porcentaje de descuento',
      'Filtro Prime donde está disponible',
      'Valoración mínima, estado, envío y ofertas donde están disponibles',
      'Sugerencias de búsqueda',
      'Búsquedas guardadas en el navegador'
    ]
  ],
  'fr' => [
    'og_locale' => 'fr_FR',
    'features' => [
      '23 places de marché internationales prises en charge',
      'Catégories de produits disponibles',
      'Filtre de pourcentage de remise',
      'Filtre Prime lorsque disponible',
      'Note minimale, état, livraison et offres lorsque disponibles',
      'Suggestions de recherche',
      'Recherches enregistrées dans le navigateur'
    ]
  ],
  // Additional fully localized Search interfaces.

  'nl' => ['og_locale'=>'nl_NL', 'features'=>[
      '23 ondersteunde internationale Amazon-marktplaatsen', 'Beschikbare productcategorieën',
      'Filter voor kortingspercentage', 'Prime-filter waar ondersteund',
      'Beoordeling, staat, verzending en aanbiedingen waar ondersteund',
      'Zoeksuggesties', 'Opgeslagen zoekopdrachten in de browser']],
  'pl' => ['og_locale'=>'pl_PL', 'features'=>[
      '23 obsługiwane międzynarodowe rynki Amazon', 'Dostępne kategorie produktów',
      'Filtr procentowego rabatu', 'Filtr Prime tam, gdzie jest obsługiwany',
      'Oceny, stan, dostawa i oferty, gdy obsługiwane',
      'Podpowiedzi wyszukiwania', 'Zapisane wyszukiwania w przeglądarce']],
];
