<?php

declare(strict_types=1);
require_once __DIR__ . '/PortalMediaAssets.php';

if (!function_exists('df_portal_hero_data_uri')) {
    function df_portal_hero_data_uri(string $svg): string {
        return 'data:image/svg+xml;charset=UTF-8,' . rawurlencode($svg);
    }
}

if (!function_exists('df_portal_hero_palette')) {
    function df_portal_hero_palette(string $seed, string $family = 'generic'): array {
        $families = [
            'collection' => [
                ['#fff4e7', '#ffd59f', '#ff9d5b', '#ff6b2c', '#3ac19a', '#16624d'],
                ['#f4fbff', '#b6e6ff', '#6ac7ff', '#3a90ff', '#7ce3bf', '#0d5f56'],
                ['#fff7fb', '#f8d1ec', '#f2a4d1', '#f46e9d', '#ffd88b', '#704471'],
                ['#f8fff4', '#d7f6b3', '#9fe271', '#56c27c', '#ffd39e', '#1e7047'],
            ],
            'category' => [
                ['#f6fbff', '#cfe8ff', '#86c5ff', '#4b86ff', '#8de0ff', '#16396a'],
                ['#fff8f3', '#ffdcbc', '#ffb679', '#ff7f45', '#ffd86c', '#6a3b16'],
                ['#f8fff9', '#d6f7e0', '#97e8b0', '#4cc987', '#8bd9ff', '#185f43'],
                ['#fff8ff', '#edd5ff', '#cfa1ff', '#945ef5', '#ffcf8b', '#5a2871'],
            ],
            'offers' => [
                ['#fff8ef', '#ffe1ad', '#ffbf62', '#ff8a2c', '#73d7be', '#135c4a'],
                ['#f7fbff', '#d2e7ff', '#8cc8ff', '#4f98ff', '#b2e7ff', '#12456d'],
                ['#fff6f0', '#ffd8c4', '#ffab82', '#ff6f3d', '#ffe28f', '#76331e'],
            ],
            'blog' => [
                ['#f7fbff', '#dcebff', '#abcfff', '#6a99ff', '#f4d3a2', '#19355f'],
                ['#fffaf4', '#ffe1bf', '#ffc28a', '#ff915d', '#9ee4d4', '#194a5a'],
                ['#fbf8ff', '#e3d5ff', '#c0afff', '#8b71ff', '#ffd79f', '#3d2b73'],
            ],
            'generic' => [
                ['#f7fbff', '#dcebff', '#abcfff', '#6a99ff', '#9ee4d4', '#19355f'],
            ],
        ];
        $set = $families[$family] ?? $families['generic'];
        $hash = abs(crc32($seed));
        return $set[$hash % count($set)];
    }
}

if (!function_exists('df_portal_category_family')) {
    function df_portal_category_family(string $slug): string {
        $slug = strtolower($slug);
        $map = [
            'elettronica' => 'electronics', 'informatica' => 'electronics', 'gaming' => 'electronics', 'software' => 'electronics', 'app-giochi' => 'electronics',
            'moda' => 'fashion', 'abbigliamento' => 'fashion', 'scarpe-borse' => 'fashion', 'gioielli' => 'fashion', 'orologi' => 'fashion', 'valigeria' => 'fashion',
            'casa' => 'home', 'cucina' => 'home', 'elettrodomestici' => 'home', 'illuminazione' => 'home', 'fai-da-te' => 'home', 'giardino' => 'home',
            'sport' => 'sport',
            'giocattoli' => 'toys', 'prima-infanzia' => 'toys',
            'bellezza' => 'beauty', 'cura-persona' => 'beauty',
            'libri' => 'reading', 'libri-stranieri' => 'reading', 'kindle' => 'reading', 'musica-digitale' => 'reading', 'film-tv' => 'reading', 'musica' => 'reading',
            'auto-moto' => 'mobility',
            'alimentari' => 'grocery', 'animali' => 'grocery',
            'ufficio' => 'office', 'industria' => 'office', 'strumenti-musicali' => 'office', 'handmade' => 'office', 'buoni-regalo' => 'gift',
        ];
        return $map[$slug] ?? 'generic';
    }
}

if (!function_exists('df_portal_collection_family')) {
    function df_portal_collection_family(string $slug): string {
        $slug = strtolower($slug);
        if (str_contains($slug, 'coupon')) return 'coupon';
        if (str_contains($slug, 'lampo') || str_contains($slug, 'prime') || str_contains($slug, 'top')) return 'flash';
        if (str_contains($slug, 'sotto') || str_contains($slug, 'minimo') || str_contains($slug, 'oltre')) return 'discount';
        if (str_contains($slug, 'casa')) return 'home';
        if (str_contains($slug, 'tecnologia') || str_contains($slug, 'smartphone') || str_contains($slug, 'informatica')) return 'tech';
        if (str_contains($slug, 'bellezza') || str_contains($slug, 'cura')) return 'beauty';
        if (str_contains($slug, 'giocattoli')) return 'toy';
        if (str_contains($slug, 'regali')) return 'gift';
        if (str_contains($slug, 'moda')) return 'fashion';
        if (str_contains($slug, 'sport')) return 'sport';
        return 'discount';
    }
}

if (!function_exists('df_portal_icon_shapes')) {
    function df_portal_icon_shapes(string $family, array $c): string {
        [$paper, $soft, $mid, $strong, $accent, $ink] = $c;
        $shadow = '<ellipse cx="470" cy="458" rx="270" ry="34" fill="rgba(16,37,64,0.10)"/>';
        switch ($family) {
            case 'electronics':
                return $shadow.
                '<g transform="translate(146 142)"><rect x="0" y="68" rx="26" ry="26" width="310" height="182" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><rect x="22" y="90" rx="16" ry="16" width="266" height="138" fill="url(#g1)"/><rect x="123" y="250" width="64" height="18" rx="9" fill="'.$ink.'" opacity="0.28"/><rect x="96" y="264" width="118" height="14" rx="7" fill="'.$ink.'" opacity="0.16"/></g>'.
                '<g transform="translate(512 132)"><rect x="26" y="10" rx="32" ry="32" width="136" height="250" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="9"/><rect x="44" y="34" rx="26" ry="26" width="100" height="194" fill="url(#g2)"/><circle cx="94" cy="243" r="8" fill="'.$ink.'" opacity="0.22"/></g>'.
                '<g transform="translate(654 282)"><rect x="0" y="0" rx="38" ry="38" width="160" height="88" fill="url(#g3)"/><circle cx="46" cy="44" r="20" fill="#fff" opacity="0.9"/><circle cx="114" cy="44" r="20" fill="#fff" opacity="0.9"/></g>';
            case 'fashion':
                return $shadow.
                '<g transform="translate(185 124)"><path d="M70 32c0-22 18-40 40-40h50c22 0 40 18 40 40v36h20c18 0 32 14 32 32v186c0 24-19 44-43 44H72c-24 0-43-20-43-44V100c0-18 14-32 32-32h9V32Z" fill="url(#g1)"/><path d="M121 36c0-9 7-16 16-16h16c9 0 16 7 16 16v24h-48V36Z" fill="#fff" opacity="0.64"/><path d="M97 117c42 28 87 29 128 0" stroke="#fff" stroke-width="10" stroke-linecap="round" opacity="0.65"/></g>'.
                '<g transform="translate(548 144)"><path d="M64 44c32 0 48 18 63 46l28 55c11 22-4 49-29 54l-95 19c-23 5-45-15-43-39l6-80c1-12 6-25 16-34 15-14 29-21 54-21Z" fill="url(#g2)"/><path d="M62 70h50" stroke="#fff" stroke-width="8" stroke-linecap="round" opacity="0.65"/></g>'.
                '<g transform="translate(614 292)"><path d="M0 46c0-14 12-26 26-26h78c20 0 36 16 36 36v21c0 14-12 26-26 26H34C15 103 0 88 0 69V46Z" fill="url(#g3)"/><circle cx="110" cy="74" r="16" fill="#fff" opacity="0.84"/></g>';
            case 'home':
                return $shadow.
                '<g transform="translate(152 162)"><rect x="0" y="52" width="222" height="152" rx="34" fill="url(#g1)"/><rect x="36" y="8" width="150" height="104" rx="34" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><rect x="26" y="188" width="22" height="96" rx="11" fill="'.$ink.'" opacity="0.24"/><rect x="174" y="188" width="22" height="96" rx="11" fill="'.$ink.'" opacity="0.24"/></g>'.
                '<g transform="translate(472 126)"><path d="M92 0c30 0 52 21 52 49 0 16-7 31-19 41l24 126h-43l-20-104H76L56 216H14L39 91C25 81 16 66 16 49 16 21 38 0 68 0h24Z" fill="url(#g2)"/><rect x="63" y="18" width="34" height="38" rx="12" fill="#fff" opacity="0.72"/></g>'.
                '<g transform="translate(664 152)"><rect x="14" y="136" width="112" height="24" rx="12" fill="'.$ink.'" opacity="0.18"/><path d="M70 0c44 0 80 36 80 80 0 18-6 35-16 48H6C-4 115-10 98-10 80-10 36 26 0 70 0Z" fill="url(#g3)"/><rect x="59" y="128" width="22" height="104" rx="11" fill="'.$ink.'" opacity="0.2"/></g>';
            case 'sport':
                return $shadow.
                '<g transform="translate(150 250)"><rect x="0" y="26" width="114" height="44" rx="20" fill="url(#g1)"/><rect x="118" y="36" width="146" height="24" rx="12" fill="'.$ink.'" opacity="0.28"/><rect x="268" y="26" width="114" height="44" rx="20" fill="url(#g1)"/><rect x="54" y="0" width="58" height="96" rx="18" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><rect x="270" y="0" width="58" height="96" rx="18" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/></g>'.
                '<g transform="translate(532 126)"><circle cx="124" cy="124" r="104" fill="url(#g2)"/><path d="M124 41c28 42 28 125 0 166-28-41-28-124 0-166Zm-82 83c41 28 124 28 165 0-41-28-124-28-165 0Z" fill="#fff" opacity="0.75"/></g>';
            case 'toys':
                return $shadow.
                '<g transform="translate(172 170)"><rect x="0" y="0" width="130" height="130" rx="28" fill="url(#g1)"/><rect x="96" y="96" width="130" height="130" rx="28" fill="url(#g2)"/><rect x="216" y="18" width="96" height="96" rx="24" fill="url(#g3)"/></g>'.
                '<g transform="translate(586 144)"><circle cx="68" cy="68" r="64" fill="url(#g2)"/><circle cx="68" cy="68" r="30" fill="#fff" opacity="0.78"/><rect x="140" y="14" width="122" height="122" rx="26" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><path d="M203 34v82M163 75h82" stroke="'.$strong.'" stroke-width="12" stroke-linecap="round"/></g>';
            case 'beauty':
                return $shadow.
                '<g transform="translate(178 118)"><rect x="42" y="0" width="80" height="76" rx="22" fill="url(#g1)"/><rect x="12" y="70" width="140" height="214" rx="34" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><rect x="44" y="116" width="76" height="82" rx="24" fill="url(#g2)"/></g>'.
                '<g transform="translate(470 142)"><rect x="0" y="78" width="184" height="178" rx="40" fill="url(#g3)"/><rect x="52" y="0" width="80" height="88" rx="24" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><circle cx="92" cy="166" r="36" fill="#fff" opacity="0.76"/></g>'.
                '<g transform="translate(704 212)"><path d="M0 82c0-45 37-82 82-82s82 37 82 82c0 43-33 78-75 82H75C34 158 0 124 0 82Z" fill="url(#g2)"/></g>';
            case 'reading':
                return $shadow.
                '<g transform="translate(152 144)"><rect x="0" y="26" width="182" height="220" rx="28" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><rect x="28" y="54" width="126" height="16" rx="8" fill="'.$mid.'" opacity="0.8"/><rect x="28" y="86" width="112" height="12" rx="6" fill="'.$mid.'" opacity="0.45"/><rect x="28" y="110" width="120" height="12" rx="6" fill="'.$mid.'" opacity="0.45"/><rect x="28" y="134" width="102" height="12" rx="6" fill="'.$mid.'" opacity="0.45"/></g>'.
                '<g transform="translate(400 112)"><rect x="0" y="0" width="194" height="256" rx="34" fill="url(#g1)"/><rect x="28" y="28" width="138" height="166" rx="18" fill="#fff" opacity="0.84"/><rect x="60" y="214" width="74" height="10" rx="5" fill="#fff" opacity="0.68"/></g>'.
                '<g transform="translate(700 208)"><circle cx="50" cy="50" r="46" fill="url(#g2)"/><path d="M50 20v62M20 50h62" stroke="#fff" stroke-width="10" stroke-linecap="round"/></g>';
            case 'mobility':
                return $shadow.
                '<g transform="translate(132 220)"><path d="M40 86c0-28 23-51 51-51h240c22 0 41 13 49 32l22 53c6 16-6 34-24 34H74c-19 0-34-15-34-34V86Z" fill="url(#g1)"/><circle cx="126" cy="150" r="38" fill="'.$ink.'" opacity="0.3"/><circle cx="312" cy="150" r="38" fill="'.$ink.'" opacity="0.3"/><circle cx="126" cy="150" r="18" fill="#fff" opacity="0.8"/><circle cx="312" cy="150" r="18" fill="#fff" opacity="0.8"/></g>'.
                '<g transform="translate(600 132)"><circle cx="96" cy="96" r="90" fill="url(#g2)"/><path d="M96 36c33 0 60 27 60 60v96H36V96c0-33 27-60 60-60Z" fill="#fff" opacity="0.18"/></g>';
            case 'grocery':
                return $shadow.
                '<g transform="translate(178 156)"><path d="M0 58c0-18 14-32 32-32h224c18 0 32 14 32 32v146c0 18-14 32-32 32H32c-18 0-32-14-32-32V58Z" fill="url(#g1)"/><path d="M54 26V0h36v26m108 0V0h36v26" stroke="#fff" stroke-width="10" stroke-linecap="round" opacity="0.7"/></g>'.
                '<g transform="translate(580 144)"><circle cx="72" cy="72" r="68" fill="url(#g2)"/><path d="M72 28c20 18 22 58 0 88-22-30-20-70 0-88Z" fill="#fff" opacity="0.78"/></g>'.
                '<g transform="translate(706 212)"><rect x="0" y="0" width="104" height="136" rx="28" fill="url(#g3)"/><circle cx="52" cy="46" r="20" fill="#fff" opacity="0.82"/></g>';
            case 'office':
                return $shadow.
                '<g transform="translate(158 134)"><rect x="0" y="18" width="236" height="164" rx="28" fill="url(#g1)"/><path d="M26 48h184M26 84h142M26 120h160" stroke="#fff" stroke-width="10" stroke-linecap="round" opacity="0.7"/></g>'.
                '<g transform="translate(470 132)"><rect x="34" y="0" width="58" height="214" rx="22" fill="url(#g2)"/><rect x="54" y="214" width="18" height="98" rx="9" fill="'.$ink.'" opacity="0.22"/></g>'.
                '<g transform="translate(616 160)"><rect x="0" y="0" width="164" height="214" rx="34" fill="'.$paper.'" stroke="'.$soft.'" stroke-width="10"/><rect x="28" y="36" width="108" height="12" rx="6" fill="'.$strong.'" opacity="0.8"/><rect x="28" y="68" width="92" height="12" rx="6" fill="'.$strong.'" opacity="0.36"/><rect x="28" y="100" width="118" height="12" rx="6" fill="'.$strong.'" opacity="0.36"/><rect x="28" y="132" width="96" height="12" rx="6" fill="'.$strong.'" opacity="0.36"/></g>';
            case 'gift':
                return $shadow.
                '<g transform="translate(200 154)"><rect x="0" y="70" width="264" height="174" rx="34" fill="url(#g1)"/><rect x="114" y="70" width="36" height="174" rx="18" fill="#fff" opacity="0.74"/><rect x="0" y="126" width="264" height="32" rx="16" fill="#fff" opacity="0.54"/><path d="M130 70c-28-18-42-42-34-58 10-19 37-12 58 20 20-32 48-39 58-20 8 16-6 40-34 58h-48Z" fill="url(#g2)"/></g>'.
                '<g transform="translate(616 140)"><circle cx="72" cy="72" r="64" fill="url(#g3)"/><path d="M44 72h56M72 44v56" stroke="#fff" stroke-width="10" stroke-linecap="round"/></g>';
            case 'coupon':
            case 'flash':
            case 'discount':
            case 'tech':
            case 'toy':
            default:
                return $shadow.
                '<g transform="translate(182 118) rotate(-8 150 120)"><path d="M0 72c0-22 18-40 40-40h176c22 0 40 18 40 40v140c0 22-18 40-40 40H40c-22 0-40-18-40-40V72Z" fill="url(#g1)"/><circle cx="52" cy="102" r="16" fill="#fff" opacity="0.86"/><path d="M85 170l72-72m0 0h-42m42 0v42" stroke="#fff" stroke-width="14" stroke-linecap="round" stroke-linejoin="round" opacity="0.82"/></g>'.
                '<g transform="translate(486 112)"><circle cx="92" cy="92" r="88" fill="url(#g2)"/><text x="92" y="118" text-anchor="middle" font-size="98" font-family="Arial, sans-serif" font-weight="700" fill="#fff">%</text></g>'.
                '<g transform="translate(670 208)"><rect x="0" y="0" width="148" height="136" rx="30" fill="url(#g3)"/><path d="M34 94l32-38 22 20 32-42" fill="none" stroke="#fff" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" opacity="0.84"/></g>';
        }
    }
}

/** Hero art is supplied by real, separate WebP assets, not inline flat SVG primitives. */
if (!function_exists('df_portal_hero_visual_src')) {
    function df_portal_hero_visual_src(string $type, string $slug, string $label = ''): string {
        $safe = preg_replace('/[^a-z0-9-]/', '', strtolower($slug));
        // Canonical slug: translations and pagination of the same archive/article share its art.
        $artSlug = $safe;
        if ($type === 'blog') {
            if (preg_match('/^blog-l10n-article-(?:en|de|es|fr)-(.+)$/D', $safe, $m)) $artSlug = 'blog-article-' . $m[1];
            if (str_starts_with($safe, 'blog-archive-') || (str_starts_with($safe, 'blog-l10n-') && !str_starts_with($safe, 'blog-l10n-article-'))) $artSlug = 'blog-archive';
        }
        $artKey = $type === 'blog' ? $artSlug : $type . '-' . $artSlug;
        $artPath = '/assets/img/portal/hero-art/' . $artKey . '.webp';
        if (is_file(df_media_asset_path($artPath))) return $artPath;
        // Future scheduled blog posts may already have their own editorial cover.
        if ($type === 'blog' && str_starts_with($artSlug, 'blog-article-')) {
            $revisedCover = '/search/assets/img/editorial/' . substr($artSlug, strlen('blog-article-')) . '-editorial-3702.webp';
            if (is_file(df_media_asset_path($revisedCover))) return $revisedCover;
            $cover = '/search/assets/img/editorial/' . substr($artSlug, strlen('blog-article-')) . '.webp';
            if (is_file(df_media_asset_path($cover))) return $cover;
        }
        // Never silently show an unrelated gift mockup for an unknown route.
        return '';
    }
}

if (!function_exists('df_portal_hero_theme')) {
    function df_portal_hero_theme(string $type, string $slug): string {
        if ($type === 'blog') return 'editorial';
        if ($type === 'offers') return 'citrus';
        if ($type === 'tool') return $slug === 'compare' ? 'mint' : 'ocean';
        if ($type === 'category') {
            if (in_array($slug, ['elettronica','informatica','gaming','software'],true)) return 'midnight';
            if (in_array($slug, ['casa','cucina','elettrodomestici','giardino'],true)) return 'peach';
            return 'ocean';
        }
        if ($type === 'collection') {
            if ($slug === 'natale') return 'ocean';
            if ($slug === 'sotto-20' || str_starts_with($slug,'sotto-')) return 'mint';
            if (str_contains($slug,'casa') || str_contains($slug,'moda')) return 'peach';
            if (str_contains($slug,'tecnologia') || str_contains($slug,'informatica') || str_contains($slug,'smartphone')) return 'midnight';
            if (str_contains($slug,'bellezza') || str_contains($slug,'cura-persona')) return 'peach';
            return 'mint';
        }
        return 'mint';
    }
}

