<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/../i18n/LanguageCatalog.php';
return [
  'languageMeta' => array_map(
    static fn(array $entry): array => ['flag'=>$entry['flag'], 'label'=>$entry['label']],
    df_enabled_language_meta()
  ),
  'deviceAllCategories' => [
    'it' => 'Tutte le categorie',
    'en' => 'All categories',
    'de' => 'Alle Kategorien',
    'es' => 'Todas las categorías',
    'fr' => 'Toutes les catégories',
    'nl' => 'Alle categorieën',
    'pl' => 'Wszystkie kategorie'
  ]
];
