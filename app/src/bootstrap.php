<?php
declare(strict_types=1);

require_once __DIR__ . '/day6_security.php';
require_once __DIR__ . '/Database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('PREVERIXDEMOSESSID');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Strict',
        'path' => '/',
    ]);
    session_start();
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");

function app_config(): array
{
    static $config = null;

    if ($config !== null) {
        return $config;
    }

    $configPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Falta la configuración local de PREVERIX.');
    }

    $loadedConfig = require $configPath;
    if (!is_array($loadedConfig) || !isset($loadedConfig['database']) || !is_array($loadedConfig['database'])) {
        throw new RuntimeException('La configuración local de PREVERIX no es válida.');
    }

    $environmentMap = [
        'PREVERIX_DB_HOST' => 'host',
        'PREVERIX_DB_PORT' => 'port',
        'PREVERIX_DB_NAME' => 'name',
        'PREVERIX_DB_USER' => 'user',
        'PREVERIX_DB_PASS' => 'password',
    ];

    foreach ($environmentMap as $environmentName => $configName) {
        $value = getenv($environmentName);
        if ($value !== false && $value !== '') {
            $loadedConfig['database'][$configName] = $configName === 'port'
                ? (int) $value
                : $value;
        }
    }

    $config = $loadedConfig;
    return $config;
}

function app_database(): PDO
{
    static $connection = null;

    if (!$connection instanceof PDO) {
        $config = app_config();
        $connection = Database::connect($config['database']);
    }

    return $connection;
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_is_valid($submittedToken): bool
{
    return is_string($submittedToken)
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submittedToken);
}
