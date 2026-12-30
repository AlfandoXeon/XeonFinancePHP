<?php

declare(strict_types=1);

use App\Core\RateLimiter;
use App\Repositories\CategoryRepository;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\CategoryService;

return static function (TestRunner $t): void {
    echo "Suite: AuthAndCategoryTest\n";

    $pdo = TestDb::pdo();
    TestDb::reset($pdo);

    $userRepo = new UserRepository($pdo);
    $catRepo = new CategoryRepository($pdo);
    $catService = new CategoryService($catRepo);
    $authService = new AuthService($pdo, $userRepo, $catService);

    $t->test('Register creates hashed user, rejects duplicate email, and seeds 15 default categories', static function () use ($t, $authService, $catService): void {
        $res = $authService->register('Budi Santoso', 'budi@example.com', 'rahasia123', 'rahasia123');
        $t->assertTrue($res['ok'], 'Register should succeed');
        $user = $res['user'];
        $t->assertTrue(password_verify('rahasia123', $user['password_hash']), 'Password must be hashed');

        $dup = $authService->register('Budi Lain', 'budi@example.com', 'rahasia123', 'rahasia123');
        $t->assertFalse($dup['ok'], 'Duplicate email must be rejected');

        $incomeCats = $catService->listByUser((int) $user['id'], 'income');
        $expenseCats = $catService->listByUser((int) $user['id'], 'expense');
        $t->assertSame(5, count($incomeCats), 'Expected 5 default income categories');
        $t->assertSame(10, count($expenseCats), 'Expected 10 default expense categories');
    });

    $t->test('Authenticate accepts valid password and rejects wrong password', static function () use ($t, $authService): void {
        $bad = $authService->authenticate('budi@example.com', 'salah123');
        $t->assertFalse($bad['ok']);

        $good = $authService->authenticate('budi@example.com', 'rahasia123');
        $t->assertTrue($good['ok']);
        $t->assertSame('Budi Santoso', $good['user']['name']);
    });

    $t->test('CategoryService protects default categories and isolates users', static function () use ($t, $authService, $catService): void {
        $u1 = $authService->authenticate('budi@example.com', 'rahasia123')['user'];
        $u2 = $authService->register('Siti Rahma', 'siti@example.com', 'rahasia123', 'rahasia123')['user'];

        $defaults = $catService->listByUser((int) $u1['id'], 'expense');
        $delDefault = $catService->delete((int) $u1['id'], (int) $defaults[0]['id']);
        $t->assertFalse($delDefault['ok'], 'Default category cannot be deleted');

        $created = $catService->create((int) $u1['id'], 'Kopi & Nongkrong', 'expense');
        $t->assertTrue($created['ok']);
        $customId = (int) $created['category']['id'];

        $crossDel = $catService->delete((int) $u2['id'], $customId);
        $t->assertFalse($crossDel['ok'], 'User B cannot delete User A category');

        $ownDel = $catService->delete((int) $u1['id'], $customId);
        $t->assertTrue($ownDel['ok'], 'Owner can delete custom category');
    });

    $t->test('RateLimiter blocks after 5 failed attempts and resets on clear', static function () use ($t, $pdo): void {
        $limiter = new RateLimiter($pdo, 5, 900);
        $key = 'login:127.0.0.1:budi@example.com';

        for ($i = 0; $i < 4; $i++) {
            $limiter->hit($key);
            $t->assertFalse($limiter->isLimited($key));
        }
        $limiter->hit($key);
        $t->assertTrue($limiter->isLimited($key), 'Should be limited on 5th failed attempt');

        $limiter->clear($key);
        $t->assertFalse($limiter->isLimited($key), 'Should be unlocked after clear');
    });
};
