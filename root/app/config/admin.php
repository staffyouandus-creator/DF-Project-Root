<?php
declare(strict_types=1);
/**
 * Fondamenta del centro amministrativo. Nessuna credenziale o configurazione operativa.
 * Accesso chiuso salvo configurazione privata per accesso protetto sul dominio canonico.
 * [TECNICO] Le versioni sotto sono distribuite localmente; verificare audit e runtime prima dell’attivazione.
 * Il catalogo definisce i futuri confini di autorizzazione; non concede accesso a dati.
 * I ruoli non si ereditano implicitamente e le operazioni di modifica sono separate dalle letture.
 */
return [
    // Vincolo effettivo Altervista File Manager; non implica supporto upstream.
    'minimum_php' => '8.0.30',
    'target_php' => '8.0.30',
    'recommended_php' => '8.4',
    'required_extensions' => ['pdo', 'pdo_mysql', 'openssl', 'session', 'mbstring', 'dom'],
    // [PERSONALIZZABILE] Limiti lato server, in secondi.
    'session' => ['idle_seconds' => 900, 'absolute_seconds' => 28800],
    'dependencies' => ['tabler' => '1.7.5', 'php_auth' => '9.0.0'],
    'modules' => [
        'dashboard' => ['label' => 'Dashboard', 'permissions' => ['dashboard.read']],
        'newsletter' => ['label' => 'Newsletter', 'permissions' => ['newsletter.read', 'newsletter.export', 'newsletter.manage']],
        'api-cache' => ['label' => 'API e cache', 'permissions' => ['api.read']],
        'blog' => ['label' => 'Blog', 'permissions' => ['blog.read', 'blog.edit', 'blog.publish']],
        'settings' => ['label' => 'Configurazioni', 'permissions' => ['settings.read', 'settings.edit']],
        'seo' => ['label' => 'SEO', 'permissions' => ['seo.read', 'seo.edit']],
        'system' => ['label' => 'Sistema', 'permissions' => ['system.read']],
        'security' => ['label' => 'Sicurezza', 'permissions' => ['security.read', 'security.manage']],
    ],
    'roles' => [
        'administrator' => ['dashboard.read', 'newsletter.read', 'newsletter.export', 'newsletter.manage', 'api.read', 'blog.read', 'blog.edit', 'blog.publish', 'settings.read', 'settings.edit', 'seo.read', 'seo.edit', 'system.read', 'security.read', 'security.manage'],
        'editor' => ['dashboard.read', 'blog.read', 'blog.edit', 'seo.read'],
        'publisher' => ['dashboard.read', 'blog.read', 'blog.edit', 'blog.publish', 'seo.read', 'seo.edit'],
        'newsletter_operator' => ['dashboard.read', 'newsletter.read', 'newsletter.manage'],
        'observer' => ['dashboard.read', 'api.read', 'system.read'],
    ],
];
