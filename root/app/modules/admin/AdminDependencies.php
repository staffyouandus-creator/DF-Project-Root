<?php
declare(strict_types=1);
/** Pacchetti locali, isolati dal portale pubblico. Non avvia sessioni o DB. */
final class DF_AdminDependencies {
    public static function verify(): bool {
        $root = dirname(__DIR__, 3);
        $manifest = json_decode((string)file_get_contents(__DIR__.'/dependency-integrity.json'), true);
        if (!is_array($manifest) || ($manifest['tabler'] ?? '') !== '1.7.5' || empty($manifest['sha256'])) return false;
        foreach ($manifest['sha256'] as $relative => $digest) {
            if (!is_string($relative) || !preg_match('~^(?:app/modules/admin/dependencies/|admin/assets/tabler/)[A-Za-z0-9_./-]+$~D', $relative) || in_array('..', explode('/', $relative), true)) return false;
            $file = $root.'/'.$relative;
            if (!is_file($file) || !hash_equals($digest, hash_file('sha256', $file))) return false;
        }
        return true;
    }
    public static function load(): void {
        // L'autoloader mantiene il proprio platform check; il preflight verifica il runtime applicativo.
        require_once __DIR__.'/dependencies/vendor/autoload.php';
    }
}
