<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use Throwable;

final class Database
{
    public static function connect(array $config, bool $useTestDb = false): PDO
    {
        $dbName = $useTestDb ? $config['test_database'] : $config['database'];
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $config['host'],
            $config['port'],
            $dbName,
            $config['charset']
        );

        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        // Align session charset & WIB (+07:00) on shared hosts (e.g. InfinityFree)
        $pdo->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
        try {
            $pdo->exec("SET time_zone = '+07:00'");
        } catch (Throwable) {
            // Shared host may restrict time_zone; PHP timezone still handles dates cleanly
        }

        return $pdo;
    }
}
