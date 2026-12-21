<?php
declare(strict_types=1);

/**
 * PDO Database Connection (Laragon MariaDB/MySQL)
 * Hard rule: utf8mb4, exceptions enabled, native prepared statements (emulate prepares OFF).
 */
function load_local_env(string $envPath): array
{
    $vars = [];
    if (!is_file($envPath) || !is_readable($envPath)) {
        return $vars;
    }

    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return $vars;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val);
        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '') {
            $vars[$key] = $val;
        }
    }
    return $vars;
}

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $env = load_local_env(dirname(__DIR__) . '/.env');

    $host    = !empty($env['DB_HOST']) ? $env['DB_HOST'] : (getenv('DB_HOST') ?: '127.0.0.1');
    $port    = !empty($env['DB_PORT']) ? $env['DB_PORT'] : (getenv('DB_PORT') ?: '3306');
    $dbName  = !empty($env['DB_NAME']) ? $env['DB_NAME'] : (getenv('DB_NAME') ?: 'celestia_travels');
    $user    = !empty($env['DB_USER']) ? $env['DB_USER'] : (getenv('DB_USER') ?: 'root');
    $pass    = array_key_exists('DB_PASS', $env) ? $env['DB_PASS'] : (getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : 'Wr@3t_Pl0tu1');
    $charset = 'utf8mb4';

    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $host, $port, $dbName, $charset);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, $user, $pass, $options);
    $pdo->exec("SET time_zone = '+08:00'");

    return $pdo;
}
