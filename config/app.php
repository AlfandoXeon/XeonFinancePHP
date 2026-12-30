<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'XeonFinancePHP'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::bool('APP_DEBUG', false),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    'session_name' => Env::get('APP_SESSION_NAME', 'xeon_finance_sid'),
];
