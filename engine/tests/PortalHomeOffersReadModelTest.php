<?php
declare(strict_types=1);

require_once __DIR__ . '/../patches/r15-home-offers-api/app/services/PortalHomeOffersReadModel.php';

final class PortalHomeOffersReadModelTest
{
    private static function assert(bool $condition, string $message): void
    {
        if (!$condition) throw new RuntimeException($message);
    }

    private static function item(int $now, array $overrides = []): array
    {
        return array_merge([
            'asin' => 'B012345678',
            'title' => 'Cuffie wireless di test',
            'image' => 'https://m.media-amazon.com/images/I/12345.jpg',
            'url' => 'https://www.amazon.it/dp/B012345678',
            'query' => 'Cuffie wireless di test',
            'store' => 'Amazon.it',
            'verified' => true,
            'preview' => false,
            'retrieved_at' => $now - 120,
            'discount' => '-25%',
            'discount_pct' => 25,
            'price' => '29,99 €',
            'price_amount' => 29.99,
            'price_currency' => 'EUR',
            'review_rating' => 4.5,
            'review_count' => 120,
            'review_link' => 'https://www.amazon.it/product-reviews/B012345678',
            'selection_theme' => 'internal-only',
            'provider_debug' => 'must-not-leak',
        ], $overrides);
    }

    public static function run(): int
    {
        $now = 1800000000;
        $tests = 0;

        $ready = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now)], $now);
        self::assert($ready['status'] === 'ready' && $ready['count'] === 1, 'Expected one ready offer');
        self::assert($ready['offers'][0]['price_currency'] === 'EUR', 'Expected EUR currency');
        self::assert(!isset($ready['offers'][0]['selection_theme']) && !isset($ready['offers'][0]['provider_debug']), 'Internal fields must not leak');
        self::assert($ready['offers'][0]['review_link'] !== '', 'Expected valid review URL');
        $tests++;

        $disabled = DF_PortalHomeOffersReadModel::build('IT', false, [self::item($now)], $now);
        self::assert($disabled['status'] === 'disabled' && $disabled['count'] === 0, 'Disabled marketplace must not expose cached items');
        $tests++;

        $stale = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now, ['retrieved_at' => $now - 3301])], $now);
        self::assert($stale['status'] === 'empty', 'Stale offer must be excluded');
        $tests++;

        $preview = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now, ['preview' => true])], $now);
        self::assert($preview['count'] === 0, 'Preview offer must be excluded');
        $tests++;

        $wrongHost = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now, ['url' => 'https://example.com/dp/B012345678'])], $now);
        self::assert($wrongHost['count'] === 0, 'Non-Amazon product URL must be excluded');
        $tests++;

        $wrongCurrency = DF_PortalHomeOffersReadModel::build('UK', true, [self::item($now)], $now);
        self::assert($wrongCurrency['count'] === 0, 'Cross-market currency must be excluded');
        $tests++;

        $wrongImage = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now, ['image' => 'https://example.com/product.jpg'])], $now);
        self::assert($wrongImage['count'] === 0, 'Non-Amazon image host must be excluded');
        $tests++;

        $duplicate = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now), self::item($now)], $now);
        self::assert($duplicate['count'] === 1, 'Duplicate ASIN must be emitted once');
        $tests++;

        $invalidReview = DF_PortalHomeOffersReadModel::build('IT', true, [self::item($now, ['review_link' => 'https://example.com/reviews'])], $now);
        self::assert($invalidReview['offers'][0]['review_link'] === '', 'Invalid review URL must be removed');
        $tests++;

        $marketRejected = false;
        try {
            DF_PortalHomeOffersReadModel::build('US', true, [], $now);
        } catch (InvalidArgumentException $error) {
            $marketRejected = true;
        }
        self::assert($marketRejected, 'Unsupported marketplace must be rejected');
        $tests++;

        return $tests;
    }
}
