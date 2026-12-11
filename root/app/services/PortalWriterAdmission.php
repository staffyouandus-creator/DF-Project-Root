<?php
declare(strict_types=1);
require_once __DIR__.'/PortalWriterBarrier.php';
/**
 * Runtime admission for mutating services that may be reached outside the
 * commercial front controllers. HTTP requests join the shared fence. CLI
 * processes are denied unless the entry point explicitly calls admitCli().
 * Unknown hosting cron/processes remain an external audit gate.
 */
final class DF_PortalWriterAdmission {
    private static bool $cliOptedIn = false;

    /** Explicit opt-in for a trusted CLI writer; acquires the same shared lock. */
    public static function admitCli(?string $root = null): bool {
        if (PHP_SAPI !== 'cli') return false;
        $root = $root ?? (defined('DF_ROOT') ? DF_ROOT : dirname(__DIR__, 2));
        if (!is_string($root) || $root === '' || !DF_PortalWriterBarrier::admit($root)) return false;
        self::$cliOptedIn = true;
        return true;
    }

    public static function allowed(): bool {
        if (PHP_SAPI === 'cli') {
            // Also recognize an explicit direct admission by a CLI entry point.
            return self::$cliOptedIn || DF_PortalWriterBarrier::isAdmitted();
        }
        $root = defined('DF_ROOT') ? DF_ROOT : dirname(__DIR__, 2);
        return DF_PortalWriterBarrier::admit($root);
    }

    public static function assertAllowed(): void {
        if (!self::allowed()) throw new RuntimeException('Writer temporarily unavailable');
    }
}
