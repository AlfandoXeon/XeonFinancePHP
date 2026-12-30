<?php

declare(strict_types=1);

use App\Repositories\AccountRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\UserRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\CategoryService;

return static function (TestRunner $t): void {
    echo "Suite: AccountTest\n";

    $pdo = TestDb::pdo();
    TestDb::reset($pdo);

    $auth = new AuthService($pdo, new UserRepository($pdo), new CategoryService(new CategoryRepository($pdo)));
    $u1 = (int) $auth->register('Andi', 'andi@example.com', 'password123', 'password123')['user']['id'];
    $u2 = (int) $auth->register('Rina', 'rina@example.com', 'password123', 'password123')['user']['id'];

    $accountRepo = new AccountRepository($pdo);
    $accountService = new AccountService($pdo, $accountRepo);

    $t->test('Create account sets initial and current balance identically', static function () use ($t, $accountService, $u1): void {
        $res = $accountService->create($u1, [
            'name' => 'BRI Utama',
            'type' => 'bank',
            'institution' => 'Bank BRI',
            'account_number_last4' => '4821',
            'initial_balance' => '1.000.000',
            'accent_color' => 'yellow',
        ]);
        $t->assertTrue($res['ok']);
        $t->assertSame(1000000, (int) $res['account']['initial_balance']);
        $t->assertSame(1000000, (int) $res['account']['current_balance']);
    });

    $t->test('Archive blocks non-zero balance, adjustBalance records adjustment tx, then archive succeeds at zero', static function () use ($t, $pdo, $accountService, $accountRepo, $u1): void {
        $accounts = $accountRepo->listForUser($u1);
        $accId = (int) $accounts[0]['id'];

        $blocked = $accountService->archive($u1, $accId);
        $t->assertFalse($blocked['ok'], 'Non-zero account cannot be archived');

        $adjUp = $accountService->adjustBalance($u1, $accId, 1250000, 'Koreksi bunga');
        $t->assertTrue($adjUp['ok']);
        $updated = $accountRepo->findByIdForUser($accId, $u1);
        $t->assertSame(1250000, (int) $updated['current_balance']);

        $stmt = $pdo->prepare("SELECT type, amount, note FROM transactions WHERE user_id = :u AND account_id = :a ORDER BY id DESC LIMIT 1");
        $stmt->execute(['u' => $u1, 'a' => $accId]);
        $tx = $stmt->fetch();
        $t->assertSame('adjustment', $tx['type']);
        $t->assertSame(250000, (int) $tx['amount']);

        $adjZero = $accountService->adjustBalance($u1, $accId, 0, 'Tutup rekening');
        $t->assertTrue($adjZero['ok']);

        $archived = $accountService->archive($u1, $accId);
        $t->assertTrue($archived['ok']);
        $t->assertSame(1, (int) $accountRepo->findByIdForUser($accId, $u1)['is_archived']);
    });

    $t->test('User B cannot view, edit, adjust, or archive User A account', static function () use ($t, $accountService, $accountRepo, $u1, $u2): void {
        $accId = (int) $accountRepo->listForUser($u1, true)[0]['id'];
        $t->assertSame(null, $accountRepo->findByIdForUser($accId, $u2));
        $t->assertFalse($accountService->update($u2, $accId, ['name' => 'Hack', 'type' => 'bank', 'accent_color' => 'yellow'])['ok']);
        $t->assertFalse($accountService->adjustBalance($u2, $accId, 50000, 'Hack')['ok']);
        $t->assertFalse($accountService->archive($u2, $accId)['ok']);
    });
};
