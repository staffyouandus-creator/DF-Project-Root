<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/config/ConfigLocator.php';
require_once __DIR__.'/PortalWriterAdmission.php';
/** Repository newsletter lato server. Credenziali e SQL non sono inviati al browser. */
final class DF_Newsletter {
    public const CONSENT_VERSION = 'footer-single-opt-in-2026-11-23';

    public static function connection(): PDO {
        $file = DF_ConfigLocator::privatePath('newsletter-db.local.php');
        if ($file !== null) {
            $config = require $file;
        } else {
            $config = [
                'host' => (string)(getenv('DF_NEWSLETTER_DB_HOST') ?: ''),
                'database' => (string)(getenv('DF_NEWSLETTER_DB_NAME') ?: ''),
                'username' => (string)(getenv('DF_NEWSLETTER_DB_USER') ?: ''),
                'password' => (string)(getenv('DF_NEWSLETTER_DB_PASSWORD') ?: ''),
                'port' => (int)(getenv('DF_NEWSLETTER_DB_PORT') ?: 3306),
            ];
        }
        if (!is_array($config)) throw new RuntimeException('Newsletter config missing');
        foreach (['host', 'database', 'username'] as $required) {
            if (!is_string($config[$required] ?? null) || $config[$required] === '') throw new RuntimeException('Newsletter config incomplete');
        }
        if (!extension_loaded('pdo_mysql')) throw new RuntimeException('pdo_mysql unavailable');
        $host = (string)$config['host'];
        $database = (string)$config['database'];
        $port = (int)($config['port'] ?? 3306);
        // DSN parameters cannot inject a second parameter into the host/database.
        if (!preg_match('/^[a-zA-Z0-9._:-]+$/D', $host) || !preg_match('/^[a-zA-Z0-9_\-]+$/D', $database) || $port < 1 || $port > 65535) {
            throw new RuntimeException('Newsletter config invalid');
        }
        return new PDO('mysql:host='.$host.';port='.$port.';dbname='.$database.';charset=utf8mb4',
            (string)$config['username'], (string)($config['password'] ?? ''), [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5,
            ]);
    }

    /** Idempotent, explicit single opt-in: duplicate submissions do not create duplicate rows. */
    public static function subscribe(PDO $pdo, string $email, string $locale, string $sourcePage): void {
        $normalized = strtolower(trim($email));
        if (!self::validEmail($normalized)) throw new InvalidArgumentException('Invalid email');
        $locale = in_array($locale, ['it','en','de','fr','es','nl','pl'], true) ? $locale : 'it';
        $sourcePage = substr($sourcePage, 0, 190);
        DF_PortalWriterAdmission::assertAllowed();
        $stmt = $pdo->prepare('INSERT INTO df_newsletter_subscribers
          (email, email_sha256, locale, source_page, consent_version, status, unsubscribe_token, consent_at, created_at, updated_at)
          VALUES (:email, :hash, :locale, :page, :version, \'active\', :token, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())
          ON DUPLICATE KEY UPDATE email=VALUES(email), locale=VALUES(locale), source_page=VALUES(source_page),
            consent_version=VALUES(consent_version), status=\'active\', consent_at=UTC_TIMESTAMP(), updated_at=UTC_TIMESTAMP()');
        $stmt->execute([
            ':email' => $normalized,
            ':hash' => hash('sha256', $normalized),
            ':locale' => $locale,
            ':page' => $sourcePage,
            ':version' => self::CONSENT_VERSION,
            ':token' => bin2hex(random_bytes(32)),
        ]);
    }

    /** Idempotent unsubscribe by the opaque per-subscriber token. */
    public static function unsubscribe(PDO $pdo, string $token): void {
        if (preg_match('/^[0-9a-f]{64}$/D', $token) !== 1) {
            throw new InvalidArgumentException('Invalid unsubscribe token');
        }
        DF_PortalWriterAdmission::assertAllowed();
        $stmt = $pdo->prepare("UPDATE df_newsletter_subscribers SET status='unsubscribed', updated_at=UTC_TIMESTAMP() WHERE unsubscribe_token=:token");
        $stmt->execute([':token' => $token]);
    }

    public static function validEmail(string $email): bool {
        return $email !== '' && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && !preg_match('/[\r\n\x00-\x1f\x7f]/', $email);
    }
}
