<?php
declare(strict_types=1);
/** Risoluzione comune dei percorsi editoriali Hub, condivisa dal router e dalla sitemap. */
function df_hub_content_path(string $type, string $lang, string $slug = ''): ?string {
    if (!preg_match('/^[a-z]{2}$/D', $lang)) return null;
    $directory = __DIR__ . '/content/';
    if ($type === 'home' || $type === 'webapp') {
        $file = $directory . $type . '/' . $lang . '.php';
    } elseif ($type === 'extension' && preg_match('/^[a-z0-9-]+$/D', $slug)) {
        $file = $directory . 'extensions/' . $lang . '/' . $slug . '.php';
    } else {
        return null;
    }
    return is_file($file) ? $file : null;
}
