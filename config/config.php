<?php
/**
 * Carga configuración desde .env
 * Nunca poner credenciales reales en este archivo.
 */

$envFile = dirname(__DIR__) . '/.env';

if (!file_exists($envFile)) {
    die('Archivo .env no encontrado. Copiá .env.example como .env y completá los valores.');
}

$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
        continue;
    }
    [$key, $value] = explode('=', $line, 2);
    $_ENV[trim($key)] = trim($value);
}

define('APP_ENV',        $_ENV['APP_ENV']        ?? 'desarrollo');
define('DB_HOST',        $_ENV['DB_HOST']        ?? 'localhost');
define('DB_PORT',        $_ENV['DB_PORT']        ?? '3306');
define('DB_NAME',        $_ENV['DB_NAME']        ?? '');
define('DB_USER',        $_ENV['DB_USER']        ?? '');
define('DB_PASS',        $_ENV['DB_PASS']        ?? '');
define('SESSION_SECRET', $_ENV['SESSION_SECRET'] ?? '');
define('APP_URL',        $_ENV['APP_URL']        ?? '');
