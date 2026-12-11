<?php
declare(strict_types=1);

// Pure marketplace and media URL validators. No refresh or persistence.
function df_portal_offers_valid_url(string $url, string $market): bool {
    $parts = parse_url($url);
    if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https') return false;
    $host = strtolower((string)($parts['host'] ?? ''));
    $domains = ['IT'=>'amazon.it','ES'=>'amazon.es','DE'=>'amazon.de',
        'FR'=>'amazon.fr','UK'=>'amazon.co.uk','NL'=>'amazon.nl','PL'=>'amazon.pl'];
    if (!isset($domains[$market])) return false;
    return $host === $domains[$market] || $host === 'www.'.$domains[$market];
}

/** Accept only a review URL supplied and validated by the Amazon provider. */
function df_portal_offers_valid_review_url(string $url, string $market): bool {
    if (!df_portal_offers_valid_url($url, $market)) return false;
    $path = (string)(parse_url($url, PHP_URL_PATH) ?: '');
    return str_contains($path, '/product-reviews/');
}

function df_portal_offers_valid_image(string $url): bool {
    $p = parse_url($url);
    if (!is_array($p) || strtolower((string)($p['scheme'] ?? '')) !== 'https') return false;
    $h = strtolower((string)($p['host'] ?? ''));
    return in_array($h, ['m.media-amazon.com', 'images-eu.ssl-images-amazon.com', 'images-na.ssl-images-amazon.com'], true)
        || str_ends_with($h, '.media-amazon.com');
}

