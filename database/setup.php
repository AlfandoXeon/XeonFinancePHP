<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

require_once dirname(__DIR__) . '/app/Core/Autoloader.php';
App\Core\Autoloader::register(dirname(__DIR__) . '/app');
App\Core\Env::load(dirname(__DIR__) . '/.env');

$config = require dirname(__DIR__) . '/config/database.php';
$schemaPath = __DIR__ . '/schema.sql';
$schemaSql = file_get_contents($schemaPath);

if ($schemaSql === false) {
    fwrite(STDERR, "Failed to read schema.sql\n");
    exit(1);
}

$testOnly = in_array('--test-only', $argv ?? [], true);
$targets = $testOnly ? [$config['test_database']] : [$config['database'], $config['test_database']];

$dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $config['host'], $config['port'], $config['charset']);
$pdo = new PDO($dsn, $config['username'], $config['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

foreach ($targets as $dbName) {
    $safeDb = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDb}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `{$safeDb}`");
    $pdo->exec($schemaSql);
    echo "Initialized database: {$safeDb}\n";
}
