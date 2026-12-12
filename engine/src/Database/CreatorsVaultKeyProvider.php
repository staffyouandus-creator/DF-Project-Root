<?php
declare(strict_types=1);
if (!defined('DF_INTERNAL')) { http_response_code(403); exit; }
final class DF_CreatorsVaultKeyProvider
{
    public static function loadHex(): string
    {
        require_once dirname(__DIR__) . '/config/ConfigLocator.php';
        $env = getenv('DF_CREATORS_VAULT_KEY_HEX');
        $envHex = is_string($env) ? strtolower(trim($env)) : '';
        if ($envHex !== '' && !preg_match('/^[a-f0-9]{64}$/D', $envHex)) {
            throw new RuntimeException('Creators vault dedicated key unavailable');
        }
        $expectedPath = dirname(__DIR__) . '/config/creators-vault-key.local.php';
        if (is_link($expectedPath)) {
            throw new RuntimeException('Creators vault dedicated key unavailable');
        }
        $path = DF_ConfigLocator::privatePath('creators-vault-key.local.php');
        $fileHex = null;
        if ($path !== null && is_file($path)) {
            $config = require $path;
            if (!is_array($config) || !is_string($config['key_hex'] ?? null)) {
                throw new RuntimeException('Creators vault dedicated key unavailable');
            }
            $fileHex = strtolower(trim($config['key_hex']));
            if (!preg_match('/^[a-f0-9]{64}$/D', $fileHex)) {
                throw new RuntimeException('Creators vault dedicated key unavailable');
            }
        }
        if ($envHex !== '' && $fileHex !== null && !hash_equals($envHex, $fileHex)) {
            throw new RuntimeException('Creators vault key sources disagree');
        }
        $hex = $envHex !== '' ? $envHex : ($fileHex ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/D', $hex)) {
            throw new RuntimeException('Creators vault dedicated key unavailable');
        }
        return $hex;
    }
}
