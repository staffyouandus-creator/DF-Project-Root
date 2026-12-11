<?php
declare(strict_types=1);

// Presentation-only components. No new API requests or page routing.
require_once __DIR__ . '/../config/Personalization.php';
require_once __DIR__ . '/../i18n/portal-controller.php';
require_once __DIR__ . '/../services/PortalMediaAssets.php';

function df_portal_h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function df_portal_icon(string $name, string $class = ''): string {
    $paths = [
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3.4 13.4a2 2 0 0 1-.6-1.4V5a2 2 0 0 1 2-2h7a2 2 0 0 1 1.4.6l7.4 7a2 2 0 0 1 0 2.8Z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'trophy' => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M7 6H4v2a4 4 0 0 0 4 4M17 6h3v2a4 4 0 0 1-4 4"/>',
        'ticket' => '<path d="M3 8a2 2 0 0 0 0 4v4a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-4a2 2 0 0 1 0-4V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v2Z"/><path d="M13 5v2m0 3v2m0 3v2"/>',
        'heart' => '<path d="M20.8 8.8c0 4.1-8.8 10.1-8.8 10.1S3.2 12.9 3.2 8.8A4.3 4.3 0 0 1 12 6.7a4.3 4.3 0 0 1 8.8 2.1Z"/>',
        'share' => '<circle cx="18" cy="5" r="2"/><circle cx="6" cy="12" r="2"/><circle cx="18" cy="19" r="2"/><path d="m8 11 8-5m-8 7 8 5"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8" fill="currentColor" stroke="none"/>',
        'youtube' => '<rect x="2.5" y="5" width="19" height="14" rx="4"/><path d="m10 9 5 3-5 3V9Z" fill="currentColor" stroke="none"/>',
        'facebook' => '<path d="M14 21v-8h3l.5-4H14V7c0-1.2.4-2 2-2h1.7V1.4C17 1.2 16 1 14.6 1 11.7 1 10 2.7 10 5.8V9H7v4h3v8h4Z" fill="currentColor" stroke="none"/>',
        'tiktok' => '<path d="M14 3v11.2a4.2 4.2 0 1 1-3.5-4.1"/><path d="M14 3c.5 2.7 2.2 4.4 5 4.8"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/>',
        'compare' => '<rect x="3" y="5" width="7" height="14" rx="1.5"/><rect x="14" y="5" width="7" height="14" rx="1.5"/><path d="m6 12 2 2 3-4m4 3 2 2 3-4"/>',
        'discount' => '<g stroke-width="2.2"><path d="M15.4824 4.0332C14.7956 2.81965 13.494 2 12 2C10.5059 2 9.2034 2.81942 8.5166 4.0332C8.34748 4.01139 8.17506 4 8 4C5.79086 4 4 5.79086 4 8C4 8.17506 4.01139 8.34748 4.0332 8.5166C2.81942 9.2034 2 10.5059 2 12C2 13.494 2.81965 14.7956 4.0332 15.4824C4.01131 15.6519 4 15.8246 4 16C4 18.2091 5.79086 20 8 20C8.1751 20 8.34744 19.9876 8.5166 19.9658C9.20329 21.18 10.5055 22 12 22C13.4943 22 14.7957 21.1798 15.4824 19.9658C15.6519 19.9877 15.8246 20 16 20C18.2091 20 20 18.2091 20 16C20 15.8246 19.9877 15.6519 19.9658 15.4824C21.1798 14.7957 22 13.4943 22 12C22 10.5055 21.18 9.20329 19.9658 8.5166C19.9876 8.34744 20 8.1751 20 8C20 5.79086 18.2091 4 16 4C15.8246 4 15.6519 4.01131 15.4824 4.0332Z"/><path d="M15 9L9 15"/><path d="M9.375 9.25H9.25M9.5 9.25C9.5 9.38807 9.38807 9.5 9.25 9.5C9.11193 9.5 9 9.38807 9 9.25C9 9.11193 9.11193 9 9.25 9C9.38807 9 9.5 9.11193 9.5 9.25Z"/><path d="M14.875 14.75H14.75M15 14.75C15 14.8881 14.8881 15 14.75 15C14.6119 15 14.5 14.8881 14.5 14.75C14.5 14.6119 14.6119 14.5 14.75 14.5C14.8881 14.5 15 14.6119 15 14.75Z"/></g>',
        'parcel' => '<path d="m3 7 9-4 9 4v10l-9 4-9-4V7Z"/><path d="m3 7 9 4 9-4M12 11v10M7.5 5l9 4"/>',
        'piggy' => '<path d="M4 10a7 7 0 0 1 13.2-2.5L21 7v5l-2.4 1.3A7 7 0 0 1 17 16v2h-2v-1H8v1H6v-2.5A7 7 0 0 1 4 10Z"/><circle cx="16" cy="10" r=".7" fill="currentColor" stroke="none"/><path d="M9 6.3c1.3-.6 2.5-.6 3.8-.2M4 11H2"/>',
        'sparkles' => '<path d="M12.5 2.7c.2 0 .4.1.5.3l1.6 4.2c.1.2.2.4.4.5l4.3 1.6c.2.1.3.3.3.5s-.1.4-.3.5L15 12.1c-.2.1-.3.3-.4.5L13 16.8c-.1.2-.3.3-.5.3s-.4-.1-.5-.3l-1.6-4.2c-.1-.2-.2-.4-.4-.5l-4.3-1.6c-.2-.1-.3-.3-.3-.5s.1-.4.3-.5l4.3-1.6c.2-.1.3-.3.4-.5L12 3c.1-.2.3-.3.5-.3Z"/><circle cx="5.2" cy="18.2" r="2.4"/><path d="M18.3 4.2h2.5m-1.25-1.25v2.5"/>',
    ];
    $path = $paths[$name] ?? $paths['arrow'];
    $classAttr = $class !== '' ? ' class="' . df_portal_h($class) . '"' : '';
    return '<svg' . $classAttr . ' viewBox="0 0 24 24" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . $path . '</svg>';
}

/** Shared editorial section header: one visual hierarchy across home and catalog. */
function df_portal_section_heading(
    string $id, string $title, string $kicker, string $description,
    string $actionLabel = '', string $actionUrl = '', bool $darkAction = false, int $level = 2, string $market = 'IT'
): string {
    foreach (['title','kicker','description','actionLabel'] as $field) { $$field = df_portal_translate_phrase($$field); }
    $defaultActionLabel=$actionLabel;
    if(isset(DF_Personalization::SECTION_IDS[$id])) {
        $description=DF_Personalization::sectionDescription($id,df_portal_lang(),$description);
        if($actionLabel!==''&&$actionUrl!==''){$actionLabel=DF_Personalization::sectionCta($id,df_portal_lang(),$actionLabel);$actionUrl=DF_Personalization::sectionLink($id,df_portal_lang(),$actionUrl,$market);}
    }
    $tag = $level === 1 ? 'h1' : 'h2';
    $action = $actionLabel !== '' && $actionUrl !== ''
        ? '<a class="df-view-all' . ($darkAction ? ' df-view-all-dark' : '') . ($actionLabel!==$defaultActionLabel?' df-view-all--editorial':'') . '" href="' . df_portal_h($actionUrl) . '">' . df_portal_h($actionLabel) . ' ' . df_portal_icon('arrow') . '</a>'
        : '';
    return '<div class="section-header df-portal-section-header motion-item is-visible">'
        . '<span class="section-kicker">' . df_portal_h($kicker) . '</span>'
        . '<' . $tag . ' id="' . df_portal_h($id) . '">' . df_portal_h($title) . '</' . $tag . '>'
        . '<span class="colored-line" aria-hidden="true"></span>'
        . '<p class="section-description">' . df_portal_h($description) . '</p>' . $action . '</div>';
}

/** Font Awesome Free 5.15.4 Solid glyph outlines, Fonticons, Inc.
 * CC BY 4.0: https://creativecommons.org/licenses/by/4.0/
 * https://fontawesome.com/license/free — exported from the local official font;
 * coordinates transformed for SVG. No font redistribution or CDN.
 */
function df_portal_mega_group_icon(string $slug): string {
    // In evidenza: stars.svg supplied by the project owner; original path, theme color.
    static $icons = [
        'in-evidenza' => '<svg class="df-mega-tab-icon" viewBox="0 0 512 512" aria-hidden="true" focusable="false" fill="currentColor"><path d="m208 512-52.38-139.62L16 320l139.62-52.38L208 128l52.38 139.62L400 320l-139.62 52.38zM88 176l-23.57-64.43L0 88l64.43-23.57L88 0l23.57 64.43L176 88l-64.43 23.57zm312 80-31.11-80.89L288 144l80.89-31.11L400 32l31.11 80.89L512 144l-80.89 31.11z"/></svg>',
        'promozioni' => '<svg class="df-mega-tab-icon" viewBox="0 0 1250.75 1000.75" aria-hidden="true" focusable="false" fill="currentColor"><path transform="translate(0 875) scale(1 -1)" d="M973 434 559 848C542 865 518 875 492 875H94C42 875 0 833 0 781V383C0 357 10 333 27 316L441 -98C478 -135 537 -135 574 -98L973 301C1010 338 1010 397 973 434ZM219 562C167 562 125 604 125 656C125 708 167 750 219 750C271 750 312 708 312 656C312 604 271 562 219 562ZM1223 301C1260 338 1260 397 1223 434L809 848C792 865 768 875 742 875H647L1031 492C1064 459 1082 414 1082 367C1082 320 1064 276 1031 243L691 -97V-98C728 -135 787 -135 824 -98Z"/></svg>',
        'prezzo' => '<svg class="df-mega-tab-icon" viewBox="0 0 1000.41 874" aria-hidden="true" focusable="false" fill="currentColor"><path transform="translate(0.412817 812) scale(1 -1)" d="M594 62H469C452 62 438 48 438 31V-31C438 -48 452 -62 469 -62H594C611 -62 625 -48 625 -31V31C625 48 611 62 594 62ZM344 188H250V781C250 798 236 812 219 812H156C139 812 125 798 125 781V188H31C3 188 -11 154 9 134L165 -53C171 -59 179 -62 188 -62C197 -62 204 -59 210 -53L366 134C386 154 372 188 344 188ZM844 562H469C452 562 438 548 438 531V469C438 452 452 438 469 438H844C861 438 875 452 875 469V531C875 548 861 562 844 562ZM719 312H469C452 312 438 298 438 281V219C438 202 452 188 469 188H719C736 188 750 202 750 219V281C750 298 736 312 719 312ZM969 812H469C452 812 438 798 438 781V719C438 702 452 688 469 688H969C986 688 1000 702 1000 719V781C1000 798 986 812 969 812Z"/></svg>',
        'sconti-reparto' => '<svg class="df-mega-tab-icon" viewBox="0 0 875 1000" aria-hidden="true" focusable="false" fill="currentColor"><path transform="translate(0 875) scale(1 -1)" d="M219 438C340 438 438 535 438 656C438 777 340 875 219 875C98 875 0 777 0 656C0 535 98 438 219 438ZM219 750C271 750 312 708 312 656C312 604 271 562 219 562C167 562 125 604 125 656C125 708 167 750 219 750ZM656 312C535 312 438 215 438 94C438 -27 535 -125 656 -125C777 -125 875 -27 875 94C875 215 777 312 656 312ZM656 0C604 0 562 42 562 94C562 146 604 188 656 188C708 188 750 146 750 94C750 42 708 0 656 0ZM766 875C751 875 737 868 728 855L9 -51C-13 -82 10 -125 48 -125H113C129 -125 143 -117 151 -105L866 801C888 832 866 875 828 875Z"/></svg>',
        'top-reparto' => '<svg class="df-mega-tab-icon" viewBox="0 0 1125 1000" aria-hidden="true" focusable="false" fill="currentColor"><path transform="translate(0 875) scale(1 -1)" d="M1078 750H875V828C875 854 854 875 828 875H297C271 875 250 854 250 828V750H47C21 750 0 729 0 703V594C0 524 44 452 121 397C183 353 257 325 336 316C397 214 469 172 469 172V31H375C306 31 250 -9 250 -78V-102C250 -115 260 -125 273 -125H852C865 -125 875 -115 875 -102V-78C875 -9 819 31 750 31H656V172C656 172 728 214 789 316C868 325 943 353 1004 397C1081 452 1125 524 1125 594V703C1125 729 1104 750 1078 750ZM194 498C146 532 125 571 125 594V625H250C252 561 261 506 275 457C246 467 218 480 194 498ZM1000 594C1000 563 965 523 931 498C907 480 878 467 849 457C863 506 872 561 874 625H1000Z"/></svg>',
    ];
    return $icons[$slug] ?? '';
}

/** Direct editorial video; no server fetch, no autoplay for reduced motion. */
function df_portal_campaign_video(string $url,string $class=''): string {
    require_once dirname(__DIR__).'/config/HeroCampaigns.php';
    $type=DF_HeroCampaigns::videoMime($url);if($type===null)return '';
    return '<video class="'.df_portal_h(trim('df-promo-video '.$class)).'" muted playsinline preload="none" aria-hidden="true" data-df-promo-video data-src="'.df_portal_h($url).'" data-type="'.df_portal_h($type).'"></video>';
}
function df_portal_picture(string $compact, string $wide, string $alt, string $class = '', string $loading = 'lazy', bool $highPriority = false): string {
    $classAttr = $class !== '' ? ' class="' . df_portal_h($class) . '"' : '';
    $metadata = $class === 'df-main-slide-image' && $compact === $wide ? df_hero_asset_metadata($compact) : null;
    $dimensions = $metadata !== null ? ' width="' . (int)$metadata['width'] . '" height="' . (int)$metadata['height'] . '"' : '';
    // A direct external URL is a single resource, not a srcset candidate list.
    $source = $compact === $wide && DF_Personalization::externalImageUrl($wide) !== null ? '' : '<source media="(min-width: 1300px)" srcset="' . df_portal_h(df_hero_image_revision_url($wide)) . '">';
    return '<picture>' . $source . '<img referrerpolicy="no-referrer"' . $classAttr . ' src="' . df_portal_h(df_hero_image_revision_url($compact)) . '" alt="' . df_portal_h($alt) . '"' . $dimensions . ' loading="' . df_portal_h($loading) . '" decoding="async"' . ($highPriority ? ' fetchpriority="high"' : '') . '></picture>';
}

/** Category tile shared by the homepage and catalog. Labels are supplied by the caller. */
function df_portal_category_card(string $href, string $image, string $label, string $ariaLabel): string {
    return '<a class="df-category-card" href="' . df_portal_h($href) . '" aria-label="' . df_portal_h($ariaLabel) . '"><img src="' . df_portal_h($image) . '" alt="" loading="lazy" decoding="async"><span class="df-category-label">' . df_portal_h($label) . '</span></a>';
}

/** Mega-menu panel heading; callers own the translated copy and destination. */
function df_portal_mega_toolbar(string $eyebrow, string $title, string $description, string $href, string $action): string {
    return '<div class="df-mega-toolbar"><div><span class="df-mega-eyebrow">' . df_portal_h($eyebrow) . '</span><h2>' . df_portal_h($title) . '</h2><p>' . df_portal_h($description) . '</p></div><a class="df-mega-all" href="' . df_portal_h($href) . '">' . df_portal_h($action) . '</a></div>';
}

/** Identical arrow controls with separate JS hooks and accessibility labels. */
function df_portal_carousel_controls(string $kind, string $previous, string $next): string {
    $variants = [
        'quick' => [' df-quick-controls', ''],
        'feature' => ['', ''],
        'bottom' => [' df-bottom-controls', ' data-bottom-controls hidden'],
        'products' => [' df-products-controls', ''],
    ];
    if (!isset($variants[$kind])) throw new InvalidArgumentException('Unknown carousel kind');
    [$classes, $attributes] = $variants[$kind];
    return '<div class="df-feature-controls' . $classes . '"' . $attributes . '><button class="df-feature-arrow df-feature-prev" type="button" data-' . $kind . '-prev aria-label="' . df_portal_h($previous) . '">‹</button><button class="df-feature-arrow df-feature-next" type="button" data-' . $kind . '-next aria-label="' . df_portal_h($next) . '">›</button></div>';
}

/** Render prepared editorial card data. */
function df_portal_guide_card(array $guide): string {
    return '<a class="df-guide-card" href="' . df_portal_h($guide['href']) . '"><img class="df-guide-image" src="' . df_portal_h((string)$guide['image']) . '" alt="' . df_portal_h((string)$guide['image_alt']) . '" loading="lazy" decoding="async"><span class="df-guide-shade" aria-hidden="true"></span><span class="df-guide-content"><span class="df-guide-category">' . df_portal_h($guide['category_label']) . '</span><strong>' . df_portal_h((string)$guide['title']) . '</strong><span class="df-guide-summary">' . df_portal_h((string)$guide['summary']) . '</span></span><span class="df-guide-arrow">' . df_portal_icon('arrow') . '</span></a>';
}
