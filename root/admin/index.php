<?php
declare(strict_types=1);
// Configurazione privata assente = frontiera chiusa. Nessun accesso in assenza di autorizzazione.
ini_set('display_errors','0');
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: private, no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow, noarchive');
$unavailable=static function(): void { http_response_code(503); if (($_SERVER['REQUEST_METHOD']??'')!=='HEAD') echo "Servizio non disponibile.\n"; };
// Every mutating Admin POST joins the same shared writer fence before touching
// configuration, PDO, PHP-Auth, sessions, maintenance or legacy migration code.
// The single authenticated transition action must not acquire a shared
// writer lease: the controller validates the actor before obtaining EX.
if (($_SERVER['REQUEST_METHOD']??'') === 'POST' && ($_POST['action']??null)!=='authority_transition') {
    try {
        require_once dirname(__DIR__).'/app/services/PortalWriterBarrier.php';
        if (!DF_PortalWriterBarrier::admitHtml(dirname(__DIR__))) return;
    } catch (Throwable $e) {
        $unavailable(); return;
    }
}
try {
    require_once dirname(__DIR__).'/app/modules/admin/AdminSecurity.php';
    $config=DF_AdminSecurity::configuration();
    DF_AdminAccessDiagnostics::configure($config,$_SERVER);
    DF_AdminAccessDiagnostics::mark('gate.start');
    if (!DF_AdminSecurity::allowed($config,$_SERVER,time())) { DF_AdminAccessDiagnostics::report('gate_denied',503); $unavailable();return; }
    if (DF_AdminSecurity::permanentReady($config)) define('DF_ADMIN_PERMANENT',true);
    DF_AdminAccessDiagnostics::correlate();
    DF_AdminAccessDiagnostics::mark('gate.accepted');
    // Il percorso amministrativo è già verificato dalla guardia.
    require_once dirname(__DIR__).'/app/modules/admin/AdminPreflight.php';
    DF_AdminAccessDiagnostics::mark('preflight.inspect');
    $preflight=DF_AdminPreflight::inspect();
    if (!$preflight['php_supported'] || in_array(false,$preflight['extensions'],true) || !$preflight['pdo_mysql_driver'] || !$preflight['dependencies_installed_by_release'] || !$preflight['catalog_valid']) {
        foreach (['php_supported','pdo_mysql_driver','dependencies_installed_by_release','catalog_valid'] as $check) if (!$preflight[$check]) DF_AdminAccessDiagnostics::mark('preflight.'.$check);
        if (in_array(false,$preflight['extensions'],true)) DF_AdminAccessDiagnostics::mark('preflight.extensions');
        DF_AdminAccessDiagnostics::report('preflight_denied',503); $unavailable();return;
    }
    require_once dirname(__DIR__).'/app/modules/admin/AdminSeedCipher.php';
    DF_AdminAccessDiagnostics::mark('preflight.cipher');
    if (!DF_AdminSeedCipher::supported()) { DF_AdminAccessDiagnostics::report('cipher_unavailable',503); $unavailable();return; }
    DF_AdminSecurity::headers();
    require_once dirname(__DIR__).'/app/modules/admin/AdminController.php';
    DF_AdminSecurity::headers();
    DF_AdminAccessDiagnostics::mark('db.connect');
    $pdo=DF_AdminStore::connect($config);
    DF_AdminSecurity::start(null,$config);
    DF_AdminAccessDiagnostics::mark('controller.construct');
    $controller=new DF_AdminController($config,$pdo);
    DF_AdminAccessDiagnostics::mark('controller.run');
    $controller->run();
    if (($_SERVER['REQUEST_METHOD']??'')==='POST') DF_AdminAccessDiagnostics::report('post_completed',http_response_code()?:200);
} catch (Throwable $e) {
    // Non divulgare messaggi SQL, stack trace, DSN, token o credenziali.
    if (class_exists('DF_AdminAccessDiagnostics',false)) DF_AdminAccessDiagnostics::report('internal_exception',503,$e);
    if (class_exists('DF_AdminSecurity',false)) DF_AdminSecurity::clear();
    error_log('DealFinder admin: errore interno ('.get_class($e).')');
    if (!headers_sent()) { header_remove('Location'); header('Content-Type: text/plain; charset=UTF-8'); $unavailable(); }
}
