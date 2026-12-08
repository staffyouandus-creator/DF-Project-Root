<?php
declare(strict_types=1);

/** Public, read-only projection of already verified homepage offers. */
final class DF_PortalHomeOffersReadModel
{
    public const SCHEMA_VERSION = 1;
    public const MAX_ITEMS = 50;
    public const MAX_AGE_SECONDS = 3300;

    private const MARKETS = [
        'IT' => ['domain' => 'amazon.it', 'currency' => 'EUR'],
        'DE' => ['domain' => 'amazon.de', 'currency' => 'EUR'],
        'FR' => ['domain' => 'amazon.fr', 'currency' => 'EUR'],
        'ES' => ['domain' => 'amazon.es', 'currency' => 'EUR'],
        'UK' => ['domain' => 'amazon.co.uk', 'currency' => 'GBP'],
        'NL' => ['domain' => 'amazon.nl', 'currency' => 'EUR'],
        'PL' => ['domain' => 'amazon.pl', 'currency' => 'PLN'],
    ];

    public static function markets(): array { return array_keys(self::MARKETS); }
    public static function supportsMarket(string $market): bool { return isset(self::MARKETS[strtoupper(trim($market))]); }

    public static function build(string $market, bool $enabled, array $items, int $now): array
    {
        $market = strtoupper(trim($market));
        if (!isset(self::MARKETS[$market]) || $now <= 0) {
            throw new InvalidArgumentException('Invalid homepage offers projection input');
        }

        $offers = [];
        $seen = [];
        $updatedAt = null;
        $currency = self::MARKETS[$market]['currency'];

        if ($enabled) {
            foreach ($items as $item) {
                if (!is_array($item) || empty($item['verified']) || !empty($item['preview'])) continue;

                $asin = strtoupper(trim((string)($item['asin'] ?? '')));
                $title = self::text($item['title'] ?? '', 500);
                $url = trim((string)($item['url'] ?? ''));
                $image = trim((string)($item['image'] ?? ''));
                $price = self::text($item['price'] ?? '', 100);
                $discount = trim((string)($item['discount'] ?? ''));
                $observed = (int)($item['retrieved_at'] ?? 0);
                $itemCurrency = strtoupper(trim((string)($item['price_currency'] ?? $currency)));

                if (preg_match('/^[A-Z0-9]{10}$/D', $asin) !== 1
                    || isset($seen[$asin]) || $title === '' || $price === ''
                    || !self::validAmazonUrl($url, $market) || !self::validImageUrl($image)
                    || preg_match('/^-[1-9][0-9]?%$/D', $discount) !== 1
                    || $observed <= 0 || $observed > $now
                    || ($now - $observed) > self::MAX_AGE_SECONDS
                    || $itemCurrency !== $currency) continue;

                $discountPercent = (int)($item['discount_pct'] ?? substr($discount, 1, -1));
                if ($discountPercent < 1 || $discountPercent > 99) continue;

                $priceAmount = null;
                if (isset($item['price_amount']) && is_numeric($item['price_amount'])) {
                    $amount = (float)$item['price_amount'];
                    if (is_finite($amount) && $amount > 0) $priceAmount = $amount;
                }

                $reviewRating = null;
                if (isset($item['review_rating']) && is_numeric($item['review_rating'])) {
                    $rating = (float)$item['review_rating'];
                    if (is_finite($rating) && $rating > 0 && $rating <= 5) $reviewRating = $rating;
                }

                $reviewCount = max(0, (int)($item['review_count'] ?? 0));
                $reviewLink = trim((string)($item['review_link'] ?? ''));
                if (!self::validReviewUrl($reviewLink, $market)) $reviewLink = '';

                $dealClaimed = null;
                if (isset($item['deal_claimed']) && is_numeric($item['deal_claimed'])) {
                    $claimed = (float)$item['deal_claimed'];
                    if (is_finite($claimed) && $claimed >= 0 && $claimed <= 100) $dealClaimed = $claimed;
                }

                $seen[$asin] = true;
                $updatedAt = $updatedAt === null ? $observed : max($updatedAt, $observed);
                $offers[] = [
                    'id' => $asin, 'asin' => $asin, 'title' => $title,
                    'image' => $image, 'image_alt' => self::text($item['image_alt'] ?? $title, 500),
                    'url' => $url, 'query' => self::text($item['query'] ?? $title, 500),
                    'store' => self::text($item['store'] ?? 'Amazon', 80), 'store_key' => 'amazon',
                    'verified' => true, 'preview' => false, 'rank' => count($offers) + 1,
                    'retrieved_at' => $observed, 'discount' => $discount, 'discount_pct' => $discountPercent,
                    'price' => $price, 'price_amount' => $priceAmount, 'price_currency' => $currency,
                    'old_price' => self::nullableText($item['old_price'] ?? '', 100),
                    'deal_badge' => self::nullableText($item['deal_badge'] ?? '', 100),
                    'brand' => self::nullableText($item['brand'] ?? '', 160),
                    'condition' => self::nullableText($item['condition'] ?? '', 40),
                    'unit_price' => self::nullableText($item['unit_price'] ?? '', 100),
                    'saving_display' => self::nullableText($item['saving_display'] ?? '', 100),
                    'saving_basis_label' => self::nullableText($item['saving_basis_label'] ?? '', 100),
                    'availability_message' => self::nullableText($item['availability_message'] ?? '', 240),
                    'availability_type' => self::nullableText($item['availability_type'] ?? '', 60),
                    'deal_access_type' => self::nullableText($item['deal_access_type'] ?? '', 60),
                    'offer_type' => self::nullableText($item['offer_type'] ?? '', 60),
                    'deal_end_at' => max(0, (int)($item['deal_end_at'] ?? 0)),
                    'deal_claimed' => $dealClaimed,
                    'merchant' => self::nullableText($item['merchant'] ?? '', 160),
                    'review_rating' => $reviewRating, 'review_count' => $reviewCount,
                    'review_link' => $reviewLink,
                ];

                if (count($offers) >= self::MAX_ITEMS) break;
            }
        }

        $status = !$enabled ? 'disabled' : (count($offers) > 0 ? 'ready' : 'empty');
        return [
            'schema_version' => self::SCHEMA_VERSION, 'market' => $market,
            'status' => $status, 'available' => $status === 'ready',
            'count' => count($offers), 'updated_at' => $updatedAt, 'offers' => $offers,
        ];
    }

    private static function text($value, int $maxLength): string
    {
        if (!is_string($value) && !is_numeric($value)) return '';
        $value = trim((string)$value);
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
        return function_exists('mb_substr') ? mb_substr($value, 0, $maxLength, 'UTF-8') : substr($value, 0, $maxLength);
    }

    private static function nullableText($value, int $maxLength): ?string
    {
        $value = self::text($value, $maxLength);
        return $value === '' ? null : $value;
    }

    private static function validAmazonUrl(string $url, string $market): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['port']) && (int)$parts['port'] !== 443)) return false;
        $host = strtolower((string)($parts['host'] ?? ''));
        $domain = self::MARKETS[$market]['domain'];
        return $host === $domain || $host === 'www.' . $domain;
    }

    private static function validImageUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
            || isset($parts['user']) || isset($parts['pass'])) return false;
        $host = strtolower((string)($parts['host'] ?? ''));
        return in_array($host, ['m.media-amazon.com', 'images-eu.ssl-images-amazon.com', 'images-na.ssl-images-amazon.com'], true)
            || preg_match('/^[a-z0-9-]+\.media-amazon\.com$/D', $host) === 1;
    }

    private static function validReviewUrl(string $url, string $market): bool
    {
        if (!self::validAmazonUrl($url, $market)) return false;
        return strpos((string)(parse_url($url, PHP_URL_PATH) ?: ''), '/product-reviews/') !== false;
    }
}
