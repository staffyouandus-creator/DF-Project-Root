<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/config/Config.php';
/** Catalogo dei moduli e delle capacità previste; non è un meccanismo di autenticazione. */
final class DF_AdminCatalog {
    public static function modules(): array {
        return DF_ConfigRegistry::load('admin')['modules'];
    }
    public static function plannedPermissions(string $role): array {
        return DF_ConfigRegistry::load('admin')['roles'][$role] ?? [];
    }
    public static function validate(): bool {
        $seen = [];
        foreach (self::modules() as $id => $module) {
            if (!preg_match('/^[a-z][a-z0-9-]*$/D', $id) || empty($module['label']) || empty($module['permissions'])) return false;
            foreach ($module['permissions'] as $permission) {
                if (!is_string($permission) || !preg_match('/^[a-z][a-z0-9-]*\.[a-z]+$/D', $permission) || isset($seen[$permission])) return false;
                $seen[$permission] = true;
            }
        }
        foreach (DF_ConfigRegistry::load('admin')['roles'] as $role => $permissions) {
            if (count(array_unique($permissions)) !== count($permissions)) return false;
            foreach ($permissions as $permission) if (!isset($seen[$permission])) return false;
        }
        return true;
    }
}
