<?php
declare(strict_types=1);
/**
 * SINTESI — Impostazioni pubbliche del motore Search.
 * DETTAGLIO — Deriva dominio, percorsi e lingua predefinita da site.php;
 * il catalogo delle lingue fornisce quelle effettivamente supportate.
 * Le personalizzazioni API e le credenziali appartengono ai rispettivi file privati.
 */
if (!defined('DF_INTERNAL')) {
    http_response_code(403);
    exit;
}
require_once __DIR__ . '/Config.php';
require_once dirname(__DIR__) . '/modules/search-engine/i18n/LanguageCatalog.php';
$site = DF_ConfigRegistry::load('site');
$baseUrl = rtrim($site['base_url'], '/');
$basePath = rtrim((string)parse_url($baseUrl, PHP_URL_PATH), '/');
return [
  // [TECNICO] Versione autonoma del motore Search, distinta dal portale e dall'Hub.
  'version' => '4.3.16',
  // [TECNICO] Indirizzi derivati dal dominio centrale; non duplicare il dominio qui.
  'canonical' => $baseUrl . '/search/',
  'site_url' => $baseUrl . '/',
  // [PERSONALIZZABILE] Recapito email del servizio Search.
  'contact_email' => 'dealfinder@altervista.org',
  // [TECNICO] Lingue e cookie: coordinati con il catalogo e la navigazione.
  'default_lang' => $site['default_lang'],
  'supported_langs' => df_enabled_language_codes(),
  'language_cookie' => 'df_language',
  'language_cookie_path' => $basePath . '/',
  // [PERSONALIZZABILE] Nome del motore di ricerca mostrato dall'applicazione.
  'brand' => 'DealFinder Tool',
  // [TECNICO] Percorsi e URL delle risorse e degli altri moduli; derivati da site.php.
  'base_path' => $basePath,
  'search_path' => $basePath . '/search/',
  'compare_path' => $basePath . '/compare/',
  'blog_path' => $basePath . '/blog/',
  'assets_path' => $basePath . '/search/assets',
  'assets_url' => $baseUrl . '/search/assets',
  'compare_url' => $baseUrl . '/compare/',
  'blog_url' => $baseUrl . '/blog/'
];
