<?php
declare(strict_types=1);
/** Release-generated derivatives, only for known local original covers.
 * No processing, hashing, or remote fetching during a request. */
function dfg_editorial_cover_entry(string $src): ?array {
    static $map = null;
    if ($map === null) $map = require dirname(__DIR__, 3).'/config/editorial-responsive.php';
    $path = parse_url($src, PHP_URL_PATH);
    if (!is_string($path) || $src !== $path.'?v=4.3.17' || !isset($map[$path])) return null;
    return $map[$path];
}
/** Legacy names remain supported. New multi-digit releases must be registered and exist locally. */
function dfg_versioned_cover_stem(string $src): ?string {
    $path = parse_url($src, PHP_URL_PATH);
    if (!is_string($path)) return null;
    if (preg_match('~^/search/assets/img/editorial/([a-z0-9-]+-editorial-370[2357])\.webp$~D', $path, $m)) return $m[1];
    if (!preg_match('~^/search/assets/img/editorial/([a-z0-9-]+-editorial-370[0-9]{2,3})\.webp$~D', $path, $m)) return null;
    $entry = dfg_editorial_cover_entry($src);
    if ($entry === null || ($entry['width'] ?? 0) !== 1600 || ($entry['height'] ?? 0) !== 900 || !is_file(dirname(__DIR__, 4).$path)) return null;
    return $m[1];
}
/** Reserve intrinsic dimensions for measured covers; retain historical defaults otherwise. */
function dfg_cover_dimensions(string $src, int $fallbackWidth = 765, int $fallbackHeight = 505, bool $article = false): string {
    $entry = dfg_editorial_cover_entry($src);
    $width = (int)($entry['width'] ?? 0); $height = (int)($entry['height'] ?? 0);
    if ($width <= 0 || $height <= 0) { $width = $fallbackWidth; $height = $fallbackHeight; }
    $stem = dfg_versioned_cover_stem($src);
    $wide = $article && $stem !== null && ($width * 9 === $height * 16) ? ' data-df-editorial-wide="true"' : '';
    return ' width="'.$width.'" height="'.$height.'"'.$wide;
}
function dfg_responsive_cover_attrs(string $src, bool $preload = false, bool $card = false): string {
    $entry = dfg_editorial_cover_entry($src);
    if ($entry === null) return '';
    // Card sizes apply only to new validated assets, preserving historical requests.
    if ($card) {
        $stem = dfg_versioned_cover_stem($src);
        if ($stem === null || preg_match('/-editorial-370[0-9]{2,3}$/D', $stem) !== 1) return '';
    }
    $parts = [];
    foreach ($entry['variants'] as $width => $url) $parts[] = $url.' '.$width.'w';
    $parts[] = $src.' '.$entry['width'].'w';
    $h = static fn(string $s):string => htmlspecialchars($s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
    // Conservative maximum: retain full detail on large screens, avoid oversized mobile downloads.
    $sizes = $card ? '(max-width: 610px) calc(100vw - 28px), (max-width: 970px) calc((100vw - 64px) / 2), 380px' : '(max-width: 767px) calc(100vw - 32px), (max-width: 1199px) calc(100vw - 64px), 1140px';
    return ' '.($preload ? 'imagesrcset' : 'srcset').'="'.$h(implode(', ', $parts)).'" '.($preload ? 'imagesizes' : 'sizes').'="'.$h($sizes).'"';
}
