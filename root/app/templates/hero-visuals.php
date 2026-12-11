<?php
declare(strict_types=1);

require_once __DIR__.'/../services/PortalHeroVisualData.php';

if (!function_exists('df_portal_render_horizontal_hero')) {
    function df_portal_render_horizontal_hero(array $args): void {
        $modifier = trim((string)($args['modifier'] ?? ''));
        $type = (string)($args['type'] ?? 'generic');
        $slug = (string)($args['slug'] ?? 'hero');
        $title = str_replace(' €', "\xc2\xa0€", (string)($args['title'] ?? ''));
        $description = (string)($args['description'] ?? '');
        $id = (string)($args['id'] ?? 'df-hero-title');
        $crumbHtml = (string)($args['breadcrumb_html'] ?? '');
        $src = (string)($args['image'] ?? df_portal_hero_visual_src($type, $slug, $title));
        $textAttrs = !empty($args['search_i18n']);
        $imageWidth = 1100; $imageHeight = 650;
        $metadata = df_hero_asset_metadata($src);
        $displaySrc = $src;
        if ($metadata !== null && str_starts_with($src, '/assets/img/portal/hero-art/')) {
            $imageWidth = $metadata['width']; $imageHeight = $metadata['height'];
            $displaySrc .= '?v=' . rawurlencode($metadata['revision']);
        } elseif ($src !== '' && (str_starts_with($src, '/assets/img/portal/hero-art/') || str_starts_with($src, '/search/assets/img/editorial/'))) {
            // Fallback per risorse editoriali o nuove hero non ancora censite.
            $dimensions = @getimagesize(df_media_asset_path($src));
            if ($dimensions !== false) { $imageWidth = $dimensions[0]; $imageHeight = $dimensions[1]; }
            if (str_starts_with($src, '/assets/img/portal/hero-art/') && is_file(df_media_asset_path($src))) {
                $displaySrc .= '?v=' . rawurlencode((string)(DF_ConfigRegistry::load('portal')['version'] ?? '3.7.10.6'));
            }
        }
        // Build-time derivatives only; keep original fallback and intrinsic aspect ratio.
        $responsive = '';
        $variants = DF_ConfigRegistry::load('hero-responsive')[$src] ?? [];
        if ($metadata !== null && $variants !== []) {
            $candidates = [];
            foreach ($variants as $width => $url) $candidates[] = $url.' '.(int)$width.'w';
            $candidates[] = $displaySrc.' '.(int)$imageWidth.'w';
            $responsive = ' srcset="'.df_portal_h(implode(', ', $candidates)).'" sizes="(max-width: 680px) 30vw, 320px"';
        }
        $priority = ($args['image_priority'] ?? 'high') === 'auto' ? 'auto' : 'high';
        $theme = df_portal_hero_theme($type, $slug);
        $sectionClass = 'df-catalog-hero df-catalog-hero--art df-hero-theme--'.$theme.($modifier !== '' ? ' '.$modifier : '').($src === '' ? ' df-catalog-hero--no-art' : '');
        echo '<section class="'.df_portal_h($sectionClass).'" aria-labelledby="'.df_portal_h($id).'">';
        echo '<div class="df-catalog-hero-copy">';
        if ($crumbHtml !== '') echo '<div class="df-catalog-hero-breadcrumb">'.$crumbHtml.'</div>';
        echo '<h1 id="'.df_portal_h($id).'"'.($textAttrs ? ' data-search-ui="headTitle"' : '').'>'.df_portal_h($title).'</h1>';
        if ($description !== '') echo '<p class="df-catalog-hero-description"'.($textAttrs ? ' data-search-ui="headLead"' : '').'>'.df_portal_h($description).'</p>';
        echo '</div>';
        if ($src !== '') echo '<div class="df-catalog-hero-visual" aria-hidden="true"><img src="'.df_portal_h($displaySrc).'" alt="" width="'.(int)$imageWidth.'" height="'.(int)$imageHeight.'" loading="eager" decoding="async" fetchpriority="'.$priority.'"'.$responsive.'></div>';
        echo '<svg class="df-hero-wave df-hero-wave--bottom" aria-hidden="true" focusable="false" viewBox="0 0 1440 40" preserveAspectRatio="none"><path d="M0 17C190 42 380 2 610 6S865 14 1030 10 1260 1 1440 13V40H0Z" fill="currentColor" opacity=".36"/><path d="M0 28C190 49 380 9 610 12S865 21 1030 17 1260 8 1440 23V40H0Z" fill="currentColor"/></svg>';
        echo '</section>';
    }
}
