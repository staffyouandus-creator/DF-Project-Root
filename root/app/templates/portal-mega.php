<?php
declare(strict_types=1);
require_once __DIR__ . '/../data/portal-taxonomy.php';
require_once __DIR__ . '/hero-visuals.php';
require_once __DIR__ . '/portal-components.php';

/** Presentation-only copy: keep the original taxonomy and source attribution elsewhere. */
function df_portal_mega_collection_text(string $source): string {
    static $keys = [
        'Offerte e selezioni ufficiali Amazon.it' => 'megaPromoIntro',
        'Selezione Offerte Top Amazon' => 'megaTopDesc',
        'Prezzo massimo indicato da Amazon' => 'megaPriceDesc',
        'Selezione storica secondo Amazon' => 'megaHistoricalDesc',
        'Ribassi elevati in specifici reparti Amazon' => 'megaDepartmentIntro',
        'Top offerte con riferimento storico Amazon' => 'megaTopHistoricalDesc',
    ];
    return isset($keys[$source]) ? df_portal_t($keys[$source]) : df_portal_catalog_text($source);
}

/** Header-wide accessible panels. Each submenu has valid links even without JavaScript. */
function df_portal_render_mega(array $categories, string $market): void {
    $h = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8');
    $t = static fn(string $v): string => df_portal_catalog_text($v);
    $suffix = '?market=' . rawurlencode($market);
    echo '<div class="df-mega-scrim" data-mega-scrim hidden></div>';
    echo '<div class="df-mega-shell df-shell">';
    echo '<section class="df-mega-panel df-mega-collections" id="df-mega-collezioni" data-mega-panel="collezioni" aria-label="' . $h(df_portal_t('collections')) . '" hidden>';
    echo df_portal_mega_toolbar(df_portal_t('megaCollectionsEyebrow'), df_portal_t('megaCollectionsTitle'), df_portal_t('megaCollectionsLead'), '/collezioni/' . $suffix, df_portal_t('browseCollections'));
    echo '<div class="df-mega-collection-layout"><div class="df-mega-tabs" role="tablist" aria-orientation="vertical" aria-label="' . $h(df_portal_t('collections')) . '">';
    $groups = df_portal_collection_groups();
    // Featured destinations may have their own canonical route. Keep them out of
    // the collection search taxonomy to avoid creating duplicate product routes.
    $natale = df_portal_collection_by_slug('natale');
    if ($natale !== null) {
        array_unshift($groups, ['slug'=>'in-evidenza','label'=>'In evidenza','intro'=>'Selezioni stagionali e occasioni del momento','links'=>[
            $natale + ['internal_path'=>'/natale/','navigation_image'=>df_portal_hero_visual_src('collection','natale').'?v=995293b3ab24'],
        ]]);
    }
    foreach ($groups as $i=>$group) {
        echo '<button type="button" role="tab" class="df-mega-tab' . ($i === 0 ? ' is-current' : '') . '" id="df-collection-tab-' . $h($group['slug']) . '" data-collection-tab="' . $h($group['slug']) . '" aria-controls="df-collection-pane-' . $h($group['slug']) . '" aria-selected="' . ($i === 0 ? 'true' : 'false') . '" tabindex="' . ($i === 0 ? '0' : '-1') . '">' . df_portal_mega_group_icon((string)$group['slug']) . '<span class="df-mega-tab-label">' . $h($t((string)$group['label'])) . '</span><span class="df-mega-tab-chevron" aria-hidden="true">›</span></button>';
    }
    echo '</div><div class="df-mega-panes">';
    foreach ($groups as $i=>$group) {
        echo '<div id="df-collection-pane-' . $h($group['slug']) . '" class="df-mega-pane" role="tabpanel" aria-labelledby="df-collection-tab-' . $h($group['slug']) . '" data-collection-pane="' . $h($group['slug']) . '"' . ($i === 0 ? '' : ' hidden') . '><h3>' . $h($t((string)$group['label'])) . '</h3><p>' . $h(df_portal_mega_collection_text((string)$group['intro'])) . '</p><div class="df-mega-links">';
        foreach ($group['links'] as $link) {
            $url = $link['internal_path'] ?? ('/collezioni/' . rawurlencode((string)$link['slug']) . '/');
            echo '<a class="df-mega-collection-card" href="' . $h($url) . '" aria-label="' . $h($t('Apri la collezione DealFinder')) . ': ' . $h($t((string)$link['label'])) . '"><img src="' . $h($link['navigation_image'] ?? df_portal_collection_image((string)$link['slug'])) . '" alt="" loading="lazy"><span class="df-mega-collection-copy"><strong>' . $h($t((string)$link['label'])) . '</strong><small>' . $h(df_portal_mega_collection_text((string)$link['description'])) . '</small></span></a>';
        }
        echo '</div></div>';
    }
    echo '</div></div></section>';
    echo '<section class="df-mega-panel df-mega-categories" id="df-mega-categorie" data-mega-panel="categorie" aria-label="' . $h(df_portal_t('categories')) . '" hidden>';
    echo df_portal_mega_toolbar($t('TROVA LE OCCASIONI'), df_portal_t('megaCategoriesTitle'), df_portal_t('megaCategoriesDesc'), '/categorie/' . $suffix, df_portal_t('allCategories'));
    echo '<label class="df-mega-search-label"><span>' . $h(df_portal_t('filterCategories')) . '</span><input type="search" data-category-filter placeholder="' . $h(df_portal_t('categoryPh')) . '" autocomplete="off" aria-label="' . $h(df_portal_t('filterCategories')) . '"></label>';
    echo '<div class="df-mega-category-grid">';
    foreach ($categories as $category) {
        $name = (string)($category['label'] ?? ''); $slug = (string)($category['slug'] ?? '');
        if (!$slug) continue;
        echo '<a class="df-mega-category" data-category-name="' . $h(strtolower($name)) . '" href="/categorie/' . rawurlencode($slug) . '/' . $suffix . '"><img src="' . $h((string)($category['image'] ?? '')) . '" alt="" loading="lazy"><strong>' . $h($t($name)) . '</strong></a>';
    }
    echo '</div><p class="df-mega-no-results" data-category-no-results hidden>' . $h(df_portal_t('noCategories')) . '</p><div class="df-mega-footer"><a href="/categorie/' . $suffix . '">' . $h(df_portal_t('allCategories')) . '</a></div></section>';
    echo '</div>';
}
