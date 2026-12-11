<?php
/** Extension Hub routes. Legacy /lang/... URLs remain valid without redirects. */
declare(strict_types=1);
require_once __DIR__ . '/../../bootstrap.php';
require_once __DIR__ . '/../../templates/renderer.php';
require_once __DIR__ . '/ContentCatalog.php';

function df_hub_dispatch(string $path, string $base): bool {
    if ($path === '/hub/') {
        $page = require __DIR__ . '/content/home/it.php';
        $page['canonical'] = $base . '/hub/';
        if (isset($page['og']) && is_array($page['og'])) $page['og']['url'] = $base . '/hub/';
        df_render_page($page);
        return true;
    }
    if ($path === '/lang/it/') {
        header('Location: ' . $base . '/hub/', true, 301);
        return true;
    }
    $cfg=df_config();
    foreach ($cfg['languages'] as $lang) {
        if ($path === df_page_path($lang,'home')) {
            $file = df_hub_content_path('home', $lang);
            if ($file === null) return false;
            $page = require $file;
            df_render_page($page);
            return true;
        }
        if ($path === df_page_path($lang,'webapp')) {
            $file = df_hub_content_path('webapp', $lang);
            if ($file === null) return false;
            $page = require $file;
            df_render_page($page);
            return true;
        }
        $segment=$cfg['extension_segment'][$lang];
        if (preg_match('~^/lang/' . preg_quote($lang,'~') . '/' . preg_quote($segment,'~') . '/([a-z0-9-]+)/$~D', $path, $match)) {
            $slug=$match[1];
            if (!df_extension_by_slug($slug)) return false;
            $file=df_hub_content_path('extension', $lang, $slug);
            if ($file === null) return false;
            $page=require $file;
            if(in_array($lang,['nl','pl'],true)){
                require_once __DIR__.'/EnrichLocalizedDetail.php';
                $page=df_hub_enrich_localized_detail($page,$lang);
            }
            df_render_page($page);
            return true;
        }
    }
    return false;
}
