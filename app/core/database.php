<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) return $pdo;
    $configFile = dirname(__DIR__) . '/config/local.php';
    $config = is_file($configFile) ? require $configFile : [];
    $dsn = getenv('VENE_DB_DSN') ?: ($config['dsn'] ?? 'mysql:host=127.0.0.1;port=3306;dbname=ql-su-kien;charset=utf8mb4');
    $pdo = new PDO($dsn, getenv('VENE_DB_USER') ?: ($config['username'] ?? 'root'), getenv('VENE_DB_PASSWORD') ?: ($config['password'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        $pdo->exec("SET time_zone = '+07:00'");
    } else {
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
    }
    return $pdo;
}
