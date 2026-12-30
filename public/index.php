<?php

declare(strict_types=1);

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\BudgetController;
use App\Controllers\CategoryController;
use App\Controllers\DashboardController;
use App\Controllers\DebtController;
use App\Controllers\GoalController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\TransactionController;
use App\Core\Auth;
use App\Core\Autoloader;
use App\Core\Database;
use App\Core\Env;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\SecurityHeaders;
use App\Core\Session;
use App\Core\View;
use App\Repositories\AccountRepository;
use App\Repositories\BudgetRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\DebtRepository;
use App\Repositories\GoalRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\BudgetService;
use App\Services\CategoryService;
use App\Services\DebtService;
use App\Services\GoalService;
use App\Services\ReportService;
use App\Services\TransactionService;

$rootDir = dirname(__DIR__);
require_once $rootDir . '/app/Core/Autoloader.php';
Autoloader::register($rootDir . '/app');
Env::load($rootDir . '/.env');

$appConfig = require $rootDir . '/config/app.php';
$dbConfig = require $rootDir . '/config/database.php';

$isDebug = !empty($appConfig['debug']);
error_reporting(E_ALL);
ini_set('display_errors', $isDebug ? '1' : '0');
ini_set('log_errors', '1');

set_exception_handler(static function (Throwable $e) use ($isDebug): void {
    error_log('[XeonFinancePHP] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    if ($isDebug) {
        echo '<pre>' . htmlspecialchars((string) $e, ENT_QUOTES, 'UTF-8') . '</pre>';
        return;
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Terjadi Kesalahan</title></head>'
        . '<body style="font-family:sans-serif;padding:32px;max-width:540px;margin:auto;color:#141413;background:#FAF9F5;">'
        . '<h1>Terjadi Kesalahan Server</h1>'
        . '<p>Permintaan Anda tidak dapat diproses saat ini. Silakan coba beberapa saat lagi.</p>'
        . '</body></html>';
});

date_default_timezone_set($appConfig['timezone']);
SecurityHeaders::send();
Session::start($appConfig['session_name']);
View::setViewsDir($rootDir . '/app/Views');

$request = Request::fromGlobals();
Response::setBasePath($request->basePath());

try {
    $pdo = Database::connect($dbConfig);
} catch (Throwable $e) {
    http_response_code(503);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Database Belum Siap</title></head><body style="font-family:sans-serif;padding:32px;max-width:560px;margin:auto;">'
        . '<h1>Koneksi Database Gagal</h1>'
        . '<p>Pastikan layanan MySQL/MariaDB di XAMPP sudah menyala dan jalankan <code>php database/setup.php</code> untuk menginisialisasi database <code>xeon_finance</code>.</p>'
        . '</body></html>';
    exit;
}

// Repositories
$userRepo = new UserRepository($pdo);
$catRepo = new CategoryRepository($pdo);
$accountRepo = new AccountRepository($pdo);
$txRepo = new TransactionRepository($pdo);
$budgetRepo = new BudgetRepository($pdo);
$goalRepo = new GoalRepository($pdo);
$debtRepo = new DebtRepository($pdo);

// Services
$catService = new CategoryService($catRepo);
$authService = new AuthService($pdo, $userRepo, $catService);
$accountService = new AccountService($pdo, $accountRepo);
$txService = new TransactionService($pdo, $txRepo, $accountRepo, $catRepo);
$budgetService = new BudgetService($budgetRepo, $catRepo);
$goalService = new GoalService($pdo, $goalRepo, $accountRepo, $txRepo, $catRepo);
$debtService = new DebtService($pdo, $debtRepo, $accountRepo, $txRepo, $catRepo);
$reportService = new ReportService($pdo, $accountRepo, $goalRepo, $txRepo);

// Controllers
$rateLimiter = new RateLimiter($pdo, 5, 900);
$authController = new AuthController($authService, $rateLimiter);
$profileController = new ProfileController($authService, $catService);
$categoryController = new CategoryController($catService);
$dashboardController = new DashboardController($reportService, $accountRepo, $txRepo, $budgetService, $goalRepo);
$accountController = new AccountController($accountService);
$txController = new TransactionController($txService, $accountService, $catService);
$budgetController = new BudgetController($budgetService, $catService);
$goalController = new GoalController($goalService, $accountService);
$debtController = new DebtController($debtService, $accountService);
$reportController = new ReportController($reportService);

$router = new Router();

// Auth
$router->get('/login', [$authController, 'showLogin']);
$router->post('/login', [$authController, 'login']);
$router->get('/register', [$authController, 'showRegister']);
$router->post('/register', [$authController, 'register']);
$router->post('/logout', [$authController, 'logout']);

// Dashboard
$router->get('/', [$dashboardController, 'index']);

// Accounts
$router->get('/accounts', [$accountController, 'index']);
$router->get('/accounts/create', [$accountController, 'create']);
$router->post('/accounts', [$accountController, 'store']);
$router->get('/accounts/{id}/edit', [$accountController, 'edit']);
$router->post('/accounts/{id}/update', [$accountController, 'update']);
$router->post('/accounts/{id}/adjust', [$accountController, 'adjust']);
$router->post('/accounts/{id}/archive', [$accountController, 'archive']);
$router->post('/accounts/{id}/restore', [$accountController, 'restore']);

// Transactions
$router->get('/transactions', [$txController, 'index']);
$router->get('/transactions/create', [$txController, 'create']);
$router->post('/transactions', [$txController, 'store']);
$router->get('/transactions/{id}/edit', [$txController, 'edit']);
$router->post('/transactions/{id}/update', [$txController, 'update']);
$router->post('/transactions/{id}/delete', [$txController, 'delete']);

// Budgets
$router->get('/budgets', [$budgetController, 'index']);
$router->post('/budgets', [$budgetController, 'store']);
$router->post('/budgets/{id}/delete', [$budgetController, 'delete']);

// Savings Goals
$router->get('/goals', [$goalController, 'index']);
$router->post('/goals', [$goalController, 'store']);
$router->post('/goals/{id}/contribute', [$goalController, 'contribute']);
$router->post('/goals/{id}/withdraw', [$goalController, 'withdraw']);
$router->post('/goals/{id}/delete', [$goalController, 'delete']);

// Debts & Receivables
$router->get('/debts', [$debtController, 'index']);
$router->post('/debts', [$debtController, 'store']);
$router->post('/debts/{id}/pay', [$debtController, 'pay']);
$router->post('/debts/{id}/payments/{txId}/cancel', [$debtController, 'cancelPayment']);
$router->post('/debts/{id}/delete', [$debtController, 'delete']);

// Reports & Exports
$router->get('/reports', [$reportController, 'index']);
$router->get('/reports/export-csv', [$reportController, 'exportCsv']);

// Profile & Categories
$router->get('/profile', [$profileController, 'index']);
$router->post('/profile/update', [$profileController, 'updateProfile']);
$router->post('/profile/password', [$profileController, 'updatePassword']);
$router->post('/categories', [$categoryController, 'store']);
$router->post('/categories/{id}/delete', [$categoryController, 'delete']);

$router->setNotFoundHandler(static function (): void {
    View::render('errors/404', ['title' => 'Halaman Tidak Ditemukan'], Auth::check() ? 'layouts/app' : 'layouts/auth');
});

$router->dispatch($request);
