<?php
declare(strict_types=1);
require_once __DIR__ . '/AdminCatalog.php';
require_once __DIR__ . '/AdminDependencies.php';
/** Diagnostica passiva: non carica configurazioni private, non apre DB e non interroga servizi esterni. */
final class DF_AdminPreflight {
    public static function inspect(): array {
        $config = DF_ConfigRegistry::load('admin');
        $extensions = [];
        foreach ($config['required_extensions'] as $extension) $extensions[$extension] = extension_loaded($extension);
        $mysqlDriver = class_exists('PDO', false) && in_array('mysql', PDO::getAvailableDrivers(), true);
        return [
            'php_version' => PHP_VERSION,
            'php_minimum' => $config['minimum_php'],
            'php_target' => $config['target_php'],
            'php_exact_target' => PHP_VERSION === $config['target_php'],
            'sapi' => PHP_SAPI,
            'php_supported' => version_compare(PHP_VERSION, $config['minimum_php'], '>='),
            'extensions' => $extensions,
            'pdo_mysql_driver' => $mysqlDriver,
            'catalog_valid' => DF_AdminCatalog::validate(),
            'candidate_dependencies' => $config['dependencies'],
            'dependencies_installed_by_release' => DF_AdminDependencies::verify(),
            'dependency_security_audit_completed' => false,
            'database_connection_tested' => false,
            'https_tested' => false,
            'authentication_implemented' => true,
            'authentication_end_to_end_tested' => false,
            'activation_allowed' => false,
        ];
    }
}
