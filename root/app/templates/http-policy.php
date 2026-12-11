<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/Config.php';

/** Impedisce la memorizzazione HTTP di risposte personalizzate o con token. */
function df_private_response(): void {
    if (!headers_sent()) {
        header('Cache-Control: ' . DF_ConfigRegistry::load('http-policy')['private_cache_control'], true);
        header('Pragma: no-cache', true);
        header('Expires: Thu, 01 Jan 1970 00:00:00 GMT', true);
    }
}

/** Sessione del modulo contatti: conserva cookie e token storici. */
function df_start_contact_session(): void {
    if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
        // Rifiuta identificativi di sessione arbitrari non ancora inizializzati.
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params(['httponly' => true, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'samesite' => 'Lax', 'path' => '/']);
        session_start();
    }
    df_private_response();
}
