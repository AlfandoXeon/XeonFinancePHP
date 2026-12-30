<?php

declare(strict_types=1);

use App\Repositories\AccountRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\GoalRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\GoalService;
use App\Services\ReportService;
use App\Services\TransactionService;

return static function (TestRunner $t): void {
    echo "Suite: ReportTest\n";

    $pdo = TestDb::pdo();
    TestDb::reset($pdo);

    $catRepo = new CategoryRepository($pdo);
    $catService = new CategoryService($catRepo);
    $auth = new AuthService($pdo, new UserRepository($pdo), $catService);
    $u1 = (int) $auth->register('Fajar', 'fajar@example.com', 'password123', 'password123')['user']['id'];

    $accRepo = new AccountRepository($pdo);
    $accService = new AccountService($pdo, $accRepo);
    $txRepo = new TransactionRepository($pdo);
    $txService = new TransactionService($pdo, $txRepo, $accRepo, $catRepo);
    $goalRepo = new GoalRepository($pdo);
    $goalService = new GoalService($pdo, $goalRepo, $accRepo, $txRepo, $catRepo);
    $reportService = new ReportService($pdo, $accRepo, $goalRepo, $txRepo);

    $bri = (int) $accService->create($u1, ['name' => 'BRI', 'type' => 'bank', 'initial_balance' => 2000000])['account']['id'];
    $ovo = (int) $accService->create($u1, ['name' => 'OVO', 'type' => 'ewallet', 'initial_balance' => 500000])['account']['id'];
    $incCat = (int) $catService->findByNameAndType($u1, 'Gaji', 'income')['id'];
    $expCat = (int) $catService->findByNameAndType($u1, 'Belanja Harian', 'expense')['id'];

    $t->test('Net worth includes active accounts + savings goals and stays constant when depositing to goal', static function () use ($t, $reportService, $goalService, $u1, $bri): void {
        $before = $reportService->dashboardSummary($u1, '2026-12');
        $t->assertSame(2500000, $before['net_worth']);

        $goal = $goalService->create($u1, ['name' => 'Liburan', 'target_amount' => 1000000])['goal'];
        $goalService->contribute($u1, (int) $goal['id'], $bri, 400000, '2026-12-10', 'Tabung');

        $after = $reportService->dashboardSummary($u1, '2026-12');
        $t->assertSame(2100000, $after['accounts_total']);
        $t->assertSame(400000, $after['goals_total']);
        $t->assertSame(2500000, $after['net_worth'], 'Saving to a goal must not shrink net worth');
    });

    $t->test('Cashflow excludes transfers and adjustments and returns null delta when prev month is 0', static function () use ($t, $reportService, $txService, $accService, $u1, $bri, $ovo, $incCat, $expCat): void {
        $txService->create($u1, ['type' => 'income', 'account_id' => $bri, 'category_id' => $incCat, 'amount' => 1000000, 'transaction_date' => '2026-12-01', 'note' => '=SUM(A1)']);
        $txService->create($u1, ['type' => 'expense', 'account_id' => $bri, 'category_id' => $expCat, 'amount' => 200000, 'transaction_date' => '2026-12-05', 'note' => 'Belanja']);
        $txService->create($u1, ['type' => 'transfer', 'account_id' => $bri, 'target_account_id' => $ovo, 'amount' => 300000, 'transaction_date' => '2026-12-06']);
        $accService->adjustBalance($u1, $ovo, 850000, 'Koreksi');

        $summary = $reportService->dashboardSummary($u1, '2026-12');
        // Income = 1,000,000 (transfer & adjustment excluded)
        $t->assertSame(1000000, $summary['month_income']);
        // Expense = 400,000 (goal deposit) + 200,000 (belanja) = 600,000 (transfer excluded)
        $t->assertSame(600000, $summary['month_expense']);
        // No previous month data -> delta must be null (never fabricated)
        $t->assertSame(null, $summary['income_delta_pct']);

        // Review Focus #5: CSV export neutralizes formula cells
        $csv = $reportService->exportTransactionsCsv($u1, []);
        $foundSanitized = false;
        foreach ($csv['rows'] as $row) {
            if (in_array("'=SUM(A1)", $row, true)) {
                $foundSanitized = true;
            }
        }
        $t->assertTrue($foundSanitized, 'CSV export must neutralize formula-prefixed note');
    });
};
