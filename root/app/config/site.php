<?php
declare(strict_types=1);
/**
 * SINTESI — Dominio, lingue e impostazioni generali del sito e dell'Hub.
 * DETTAGLIO — I percorsi Search sono derivati da base_url. L'elenco delle
 * lingue disponibili è distinto da quelle indicizzabili nell'Hub.
 * NL e PL sono disponibili anche senza indicizzazione editoriale Hub.
 */
return [
  // [TECNICO] Versione dell'Hub, indipendente da portal.php e search.php.
  'version' => '9.4.0',
  // [TECNICO] Dominio centrale; cambiare solo durante una migrazione coordinata.
  'base_url' => 'https://dealfinder.altervista.org',
  // [PERSONALIZZABILE] Lingua iniziale, da scegliere tra quelle disponibili.
  'default_lang' => 'it',
  // Elenco dei codici lingua disponibili; aggiungere una lingua richiede anche le traduzioni.
  'languages' => [
    'it',
    'en',
    'de',
    'es',
    'fr',
    'nl',
    'pl',
  ],
  // [TECNICO] Segmenti localizzati delle rotte Hub; modificarli può rompere i collegamenti.
  'extension_segment' => [
    'it' => 'estensioni',
    'en' => 'extensions',
    'de' => 'erweiterungen',
    'es' => 'extensiones',
    'fr' => 'extensions',
    'nl' => 'extensies',
    'pl' => 'rozszerzenia',
  ],
  // Nomi delle lingue mostrati nelle interfacce.
  'language_names' => [
    'it' => 'Italiano',
    'en' => 'English',
    'de' => 'Deutsch',
    'es' => 'Español',
    'fr' => 'Français',
    'nl' => 'Nederlands',
    'pl' => 'Polski',
  ],
  // Codici delle immagini delle bandiere; devono corrispondere alle risorse esistenti.
  'language_flags' => [
    'it' => 'it',
    'en' => 'uk',
    'de' => 'de',
    'es' => 'es',
    'fr' => 'fr',
    'nl' => 'nl',
    'pl' => 'pl',
  ],
  // [PERSONALIZZABILE] Indirizzo privacy e identificativi Iubenda; devono riferirsi al sito corretto.
  'privacy_url' => 'https://www.iubenda.com/privacy-policy/92881949',
  'iubenda_site_id' => 3771604,
  'iubenda_policy_id' => 92881949,
  // [TECNICO] Lingue indicizzabili nell'Hub; non equivale all'elenco delle interfacce disponibili.
  'indexed_languages' => [
    'it',
    'en',
    'de',
    'es',
    'fr',
  ],
];
