<?php
declare(strict_types=1);
/** Curated translations for catalog text and taxonomies. Supplier data is never rewritten. */
function df_portal_catalog_extra_text(string $source, string $locale): ?string {
    if ($locale === 'it') return $source;
    static $strings = null;
    if ($strings === null) {
        $json = file_get_contents(__DIR__ . '/portal-catalog-extra.json');
        $strings = is_string($json) ? json_decode($json, true) : null;
        if (!is_array($strings)) $strings = [];
    }
    if (isset($strings[$source][$locale])) return (string)$strings[$source][$locale];
    // Editorial descriptions sometimes append a period after the translated taxonomy label.
    if (str_ends_with($source, '.') && isset($strings[substr($source, 0, -1)][$locale])) {
        return (string)$strings[substr($source, 0, -1)][$locale] . '.';
    }
    $prefixes = [
        'Come scegliere: ' => ['How to choose: ', 'So wählst du aus: ', 'Comment choisir : ', 'Cómo elegir: ', 'Zo kies je: ', 'Jak wybrać: '],
        'Cosa valutare in ' => ['What to check in ', 'Worauf achten bei ', 'Que vérifier dans ', 'Qué valorar en ', 'Waarop letten bij ', 'Na co zwrócić uwagę w '],
        'COLLEZIONI / ' => ['COLLECTIONS / ', 'KOLLEKTIONEN / ', 'COLLECTIONS / ', 'COLECCIONES / ', 'COLLECTIES / ', 'KOLEKCJE / '],
        'CATEGORIE / ' => ['CATEGORIES / ', 'KATEGORIEN / ', 'CATÉGORIES / ', 'CATEGORÍAS / ', 'CATEGORIEËN / ', 'KATEGORIE / '],
    ];
    $idx = array_search($locale, ['en','de','fr','es','nl','pl'], true);
    if ($idx === false) return null;
    foreach ($prefixes as $itPrefix=>$translations) {
        if (str_starts_with($source, $itPrefix)) {
            $suffix = substr($source, strlen($itPrefix));
            return $translations[$idx] . (df_portal_catalog_extra_text($suffix, $locale) ?? df_portal_catalog_text($suffix, $locale));
        }
    }
    if (preg_match('/^(\d+) prodotti disponibili$/u', $source, $m)) {
        $labels = ['products available','Produkte verfügbar','produits disponibles','productos disponibles','producten beschikbaar','dostępnych produktów'];
        return $m[1] . ' ' . $labels[$idx];
    }
    if (preg_match('/^(\d+) offerte disponibili su Amazon\.([a-z]{2})$/u', $source, $m)) {
        $labels = ['deals available on','Angebote verfügbar auf','offres disponibles sur','ofertas disponibles en','aanbiedingen beschikbaar op','ofert dostępnych na'];
        return $m[1] . ' ' . $labels[$idx] . ' Amazon.' . $m[2];
    }
    if (preg_match('/^In questo momento non ci sono offerte verificate disponibili per Amazon\.([a-z]{2})\. Puoi consultare le categorie o cercare prodotti sul marketplace selezionato\.$/u', $source, $m)) {
        $parts = [
            'No verified deals are currently available on Amazon.%s. Explore categories or search products on the selected marketplace.',
            'Derzeit sind keine geprüften Angebote auf Amazon.%s verfügbar. Entdecke Kategorien oder suche Produkte auf diesem Marktplatz.',
            'Aucune offre vérifiée n’est disponible sur Amazon.%s. Explorez les catégories ou recherchez des produits sur ce marché.',
            'No hay ofertas verificadas disponibles en Amazon.%s. Explora las categorías o busca productos en el mercado elegido.',
            'Er zijn momenteel geen geverifieerde aanbiedingen op Amazon.%s. Bekijk categorieën of zoek producten op deze marktplaats.',
            'Obecnie brak zweryfikowanych ofert na Amazon.%s. Przeglądaj kategorie lub szukaj produktów na wybranym rynku.',
        ];
        return sprintf($parts[$idx], $m[1]);
    }
    return null;
}
