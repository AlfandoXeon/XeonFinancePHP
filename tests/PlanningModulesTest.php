<?php

declare(strict_types=1);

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
use App\Services\TransactionService;

return static function (TestRunner $t): void {
    echo "Suite: PlanningModulesTest\n";

    $pdo = TestDb::pdo();
    TestDb::reset($pdo);

    $catRepo = new CategoryRepository($pdo);
    $catService = new CategoryService($catRepo);
    $auth = new AuthService($pdo, new UserRepository($pdo), $catService);
    $u1 = (int) $auth->register('Nadia', 'nadia@example.com', 'password123', 'password123')['user']['id'];

    $accRepo = new AccountRepository($pdo);
    $accService = new AccountService($pdo, $accRepo);
    $txRepo = new TransactionRepository($pdo);
    $txService = new TransactionService($pdo, $txRepo, $accRepo, $catRepo);

    $budgetService = new BudgetService(new BudgetRepository($pdo), $catRepo);
    $goalService = new GoalService($pdo, new GoalRepository($pdo), $accRepo, $txRepo, $catRepo);
    $debtService = new DebtService($pdo, new DebtRepository($pdo), $accRepo, $txRepo, $catRepo);

    $bri = (int) $accService->create($u1, ['name' => 'BRI', 'type' => 'bank', 'initial_balance' => 3000000])['account']['id'];
    $foodCat = (int) $catService->findByNameAndType($u1, 'Makanan & Minuman', 'expense')['id'];

    $t->test('Budget calculates actual monthly spend and flags warning/exceeded statuses', static function () use ($t, $budgetService, $txService, $u1, $bri, $foodCat): void {
        $t->assertTrue($budgetService->upsert($u1, $foodCat, '2026-12', 1000000)['ok']);
        $txService->create($u1, [
            'type' => 'expense', 'account_id' => $bri, 'category_id' => $foodCat, 'amount' => 850000, 'transaction_date' => '2026-12-10',
        ]);
        $list = $budgetService->listForMonth($u1, '2026-12');
        $t->assertSame(1, count($list));
        $t->assertSame(850000, (int) $list[0]['spent_amount']);
        $t->assertSame('warning', $list[0]['status']);

        $txService->create($u1, [
            'type' => 'expense', 'account_id' => $bri, 'category_id' => $foodCat, 'amount' => 250000, 'transaction_date' => '2026-12-12',
        ]);
        $list2 = $budgetService->listForMonth($u1, '2026-12');
        $t->assertSame('exceeded', $list2[0]['status']);
    });

    $t->test('Goal deposit, complete, withdraw, and zero-balance delete rules work atomically', static function () use ($t, $goalService, $accRepo, $u1, $bri): void {
        $created = $goalService->create($u1, ['name' => 'Dana Darurat', 'target_amount' => '1.000.000', 'target_date' => '2027-06-01']);
        $t->assertTrue($created['ok']);
        $goalId = (int) $created['goal']['id'];

        $beforeBal = (int) $accRepo->findByIdForUser($bri, $u1)['current_balance'];
        $dep = $goalService->contribute($u1, $goalId, $bri, 1000000, '2026-12-15', 'Setor penuh');
        $t->assertTrue($dep['ok']);
        $t->assertSame($beforeBal - 1000000, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);
        $t->assertSame('completed', $dep['goal']['status']);

        // Cannot delete while balance > 0
        $t->assertFalse($goalService->delete($u1, $goalId)['ok']);

        // Withdraw 400k -> status returns to active
        $wd = $goalService->withdraw($u1, $goalId, $bri, 400000, '2026-12-16', 'Keperluan mendesak');
        $t->assertTrue($wd['ok']);
        $t->assertSame('active', $wd['goal']['status']);
        $t->assertSame(600000, (int) $wd['goal']['current_amount']);

        // Withdraw remaining 600k then delete succeeds
        $t->assertTrue($goalService->withdraw($u1, $goalId, $bri, 600000, '2026-12-17', 'Cairkan semua')['ok']);
        $t->assertSame($beforeBal, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);
        $t->assertTrue($goalService->delete($u1, $goalId)['ok']);
    });

    $t->test('Debt payment, overpayment guard, cancellation rollback, and delete guard work atomically', static function () use ($t, $debtService, $accRepo, $u1, $bri): void {
        $created = $debtService->create($u1, [
            'person_name' => 'Rama',
            'type' => 'payable',
            'principal_amount' => '500.000',
            'due_date' => '2027-01-15',
            'note' => 'Pinjaman laptop',
        ]);
        $t->assertTrue($created['ok']);
        $debtId = (int) $created['debt']['id'];

        $beforeBal = (int) $accRepo->findByIdForUser($bri, $u1)['current_balance'];

        // Overpayment rejected
        $t->assertFalse($debtService->recordPayment($u1, $debtId, $bri, 600000, '2026-12-18', 'Kelebihan')['ok']);

        // Partial payment 200k
        $pay1 = $debtService->recordPayment($u1, $debtId, $bri, 200000, '2026-12-18', 'Cicilan 1');
        $t->assertTrue($pay1['ok']);
        $t->assertSame('partial', $pay1['debt']['status']);
        $t->assertSame($beforeBal - 200000, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);

        // Delete blocked while paid_amount > 0
        $t->assertFalse($debtService->delete($u1, $debtId)['ok']);

        // Cancel payment restores balance and reverts status to open
        $cancel = $debtService->cancelPayment($u1, $debtId, (int) $pay1['transaction_id']);
        $t->assertTrue($cancel['ok']);
        $t->assertSame('open', $cancel['debt']['status']);
        $t->assertSame($beforeBal, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);

        // Now delete succeeds
        $t->assertTrue($debtService->delete($u1, $debtId)['ok']);
    });
};
