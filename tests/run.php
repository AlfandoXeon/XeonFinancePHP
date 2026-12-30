<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only.');
}

require_once __DIR__ . '/TestRunner.php';
require_once __DIR__ . '/TestDb.php';

$autoloaderPath = dirname(__DIR__) . '/app/Core/Autoloader.php';
if (is_file($autoloaderPath)) {
    require_once $autoloaderPath;
    App\Core\Autoloader::register(dirname(__DIR__) . '/app');
}

$runner = new TestRunner();

$suites = [
    __DIR__ . '/CoreTest.php',
    __DIR__ . '/AuthAndCategoryTest.php',
    __DIR__ . '/AccountTest.php',
    __DIR__ . '/TransactionTest.php',
    __DIR__ . '/PlanningModulesTest.php',
    __DIR__ . '/ReportTest.php',
];

foreach ($suites as $suiteFile) {
    if (is_file($suiteFile)) {
        $suite = require $suiteFile;
        $suite($runner);
    }
}

exit($runner->summary());
