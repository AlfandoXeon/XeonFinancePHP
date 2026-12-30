<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Env;

final class TestDb
{
    public static function pdo(): PDO
    {
        Env::load(dirname(__DIR__) . '/.env');
        $config = require dirname(__DIR__) . '/config/database.php';
        return Database::connect($config, true);
    }

    public static function reset(PDO $pdo): void
    {
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        foreach (['login_attempts', 'transactions', 'budgets', 'savings_goals', 'debts', 'categories', 'accounts', 'users'] as $table) {
            $pdo->exec("TRUNCATE TABLE `{$table}`");
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    }
}
