<?php

declare(strict_types=1);

use App\Repositories\AccountRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\CategoryService;
use App\Services\TransactionService;

return static function (TestRunner $t): void {
    echo "Suite: TransactionTest\n";

    $pdo = TestDb::pdo();
    TestDb::reset($pdo);

    $catRepo = new CategoryRepository($pdo);
    $catService = new CategoryService($catRepo);
    $auth = new AuthService($pdo, new UserRepository($pdo), $catService);
    $u1 = (int) $auth->register('Dika', 'dika@example.com', 'password123', 'password123')['user']['id'];
    $u2 = (int) $auth->register('Lia', 'lia@example.com', 'password123', 'password123')['user']['id'];

    $accRepo = new AccountRepository($pdo);
    $accService = new AccountService($pdo, $accRepo);
    $txRepo = new TransactionRepository($pdo);
    $txService = new TransactionService($pdo, $txRepo, $accRepo, $catRepo);

    $bri = (int) $accService->create($u1, ['name' => 'BRI', 'type' => 'bank', 'initial_balance' => 1000000])['account']['id'];
    $gopay = (int) $accService->create($u1, ['name' => 'GoPay', 'type' => 'ewallet', 'initial_balance' => 100000])['account']['id'];
    $archivedAcc = (int) $accService->create($u1, ['name' => 'Lama', 'type' => 'cash', 'initial_balance' => 0])['account']['id'];
    $accService->archive($u1, $archivedAcc);

    $u2Acc = (int) $accService->create($u2, ['name' => 'BCA Lia', 'type' => 'bank', 'initial_balance' => 500000])['account']['id'];
    $u2Cat = (int) $catService->listByUser($u2, 'expense')[0]['id'];

    $incCat = (int) $catService->findByNameAndType($u1, 'Gaji', 'income')['id'];
    $expCat = (int) $catService->findByNameAndType($u1, 'Belanja Harian', 'expense')['id'];

    $t->test('Income, expense, and transfer update balances atomically', static function () use ($t, $txService, $accRepo, $u1, $bri, $gopay, $incCat, $expCat): void {
        $r1 = $txService->create($u1, [
            'type' => 'income',
            'account_id' => $bri,
            'category_id' => $incCat,
            'amount' => '500.000',
            'transaction_date' => '2026-12-05',
            'note' => 'Bonus proyek',
        ]);
        $t->assertTrue($r1['ok']);
        $t->assertSame(1500000, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);

        $r2 = $txService->create($u1, [
            'type' => 'expense',
            'account_id' => $bri,
            'category_id' => $expCat,
            'amount' => '150.000',
            'transaction_date' => '2026-12-06',
            'note' => 'Belanja supermarket',
        ]);
        $t->assertTrue($r2['ok']);
        $t->assertSame(1350000, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);

        $r3 = $txService->create($u1, [
            'type' => 'transfer',
            'account_id' => $bri,
            'target_account_id' => $gopay,
            'amount' => '200.000',
            'transaction_date' => '2026-12-07',
            'note' => 'Top up GoPay',
        ]);
        $t->assertTrue($r3['ok']);
        $t->assertSame(1150000, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);
        $t->assertSame(300000, (int) $accRepo->findByIdForUser($gopay, $u1)['current_balance']);
    });

    $t->test('Rejects overspend, self-transfer, zero amount, archived account, and cross-user IDOR', static function () use ($t, $txService, $accRepo, $u1, $bri, $archivedAcc, $u2Acc, $u2Cat, $expCat): void {
        // Overspend
        $t->assertFalse($txService->create($u1, [
            'type' => 'expense', 'account_id' => $bri, 'category_id' => $expCat, 'amount' => 99999999, 'transaction_date' => '2026-12-08',
        ])['ok']);

        // Self-transfer (Review Focus #3)
        $t->assertFalse($txService->create($u1, [
            'type' => 'transfer', 'account_id' => $bri, 'target_account_id' => $bri, 'amount' => 50000, 'transaction_date' => '2026-12-08',
        ])['ok']);

        // Zero amount (Review Focus #3)
        $t->assertFalse($txService->create($u1, [
            'type' => 'expense', 'account_id' => $bri, 'category_id' => $expCat, 'amount' => 0, 'transaction_date' => '2026-12-08',
        ])['ok']);

        // Archived account (Review Focus #2)
        $t->assertFalse($txService->create($u1, [
            'type' => 'income', 'account_id' => $archivedAcc, 'category_id' => $expCat, 'amount' => 50000, 'transaction_date' => '2026-12-08',
        ])['ok']);

        // Cross-user IDOR account & category (Review Focus #1)
        $t->assertFalse($txService->create($u1, [
            'type' => 'expense', 'account_id' => $u2Acc, 'category_id' => $expCat, 'amount' => 10000, 'transaction_date' => '2026-12-08',
        ])['ok']);
        $t->assertFalse($txService->create($u1, [
            'type' => 'expense', 'account_id' => $bri, 'category_id' => $u2Cat, 'amount' => 10000, 'transaction_date' => '2026-12-08',
        ])['ok']);

        $t->assertSame(1150000, (int) $accRepo->findByIdForUser($bri, $u1)['current_balance']);
    });

    $t->test('Edit/delete rolls back balances cleanly and blocks reversal causing negative balance', static function () use ($t, $txService, $accRepo, $u1, $bri, $incCat, $expCat): void {
        // Create fresh account with 0 balance, add 200k income, spend 150k, then try deleting the 200k income (would make balance -150k)
        $wallet = (int) (new AccountService($GLOBALS['__pdo_tmp'] ?? TestDb::pdo(), $accRepo))->create($u1, [
            'name' => 'Dompet Uji', 'type' => 'cash', 'initial_balance' => 0,
        ])['account']['id'];

        $inc = $txService->create($u1, [
            'type' => 'income', 'account_id' => $wallet, 'category_id' => $incCat, 'amount' => 200000, 'transaction_date' => '2026-12-10',
        ]);
        $exp = $txService->create($u1, [
            'type' => 'expense', 'account_id' => $wallet, 'category_id' => $expCat, 'amount' => 150000, 'transaction_date' => '2026-12-10',
        ]);
        $t->assertSame(50000, (int) $accRepo->findByIdForUser($wallet, $u1)['current_balance']);

        // Review Focus #4: deleting income would push balance to -150k -> must fail
        $badDel = $txService->delete($u1, (int) $inc['transaction']['id']);
        $t->assertFalse($badDel['ok'], 'Deleting income that was already spent must fail');
        $t->assertSame(50000, (int) $accRepo->findByIdForUser($wallet, $u1)['current_balance']);

        // Editing expense from 150k -> 100k must restore +50k (balance becomes 100k)
        $editOk = $txService->update($u1, (int) $exp['transaction']['id'], [
            'type' => 'expense', 'account_id' => $wallet, 'category_id' => $expCat, 'amount' => 100000, 'transaction_date' => '2026-12-10', 'note' => 'Koreksi',
        ]);
        $t->assertTrue($editOk['ok']);
        $t->assertSame(100000, (int) $accRepo->findByIdForUser($wallet, $u1)['current_balance']);

        // Deleting expense restores +100k (balance becomes 200k), then deleting income brings balance back to 0
        $t->assertTrue($txService->delete($u1, (int) $exp['transaction']['id'])['ok']);
        $t->assertSame(200000, (int) $accRepo->findByIdForUser($wallet, $u1)['current_balance']);
        $t->assertTrue($txService->delete($u1, (int) $inc['transaction']['id'])['ok']);
        $t->assertSame(0, (int) $accRepo->findByIdForUser($wallet, $u1)['current_balance']);
    });
};
