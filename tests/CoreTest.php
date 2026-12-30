<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Env;
use App\Core\Format;
use App\Core\Request;
use App\Core\Router;
use App\Core\Session;

return static function (TestRunner $t): void {
    echo "Suite: CoreTest\n";

    $t->test('Format::rupiah formats positive and negative IDR cleanly', static function () use ($t): void {
        $t->assertSame('Rp1.500.000', Format::rupiah(1500000));
        $t->assertSame('Rp0', Format::rupiah(0));
        $t->assertSame('-Rp25.000', Format::rupiah(-25000, true));
        $t->assertSame('+Rp50.000', Format::rupiah(50000, true));
    });

    $t->test('Format::parseRupiah parses formatted strings and rejects invalid input', static function () use ($t): void {
        $t->assertSame(1500000, Format::parseRupiah('1.500.000'));
        $t->assertSame(250000, Format::parseRupiah('Rp 250.000'));
        $t->assertSame(0, Format::parseRupiah('0'));
        $t->assertSame(null, Format::parseRupiah('-100'));
        $t->assertSame(null, Format::parseRupiah('abc'));
        $t->assertSame(null, Format::parseRupiah(''));
    });

    $t->test('Format::csvSafe neutralizes formula prefixes', static function () use ($t): void {
        $t->assertSame("'=SUM(A1)", Format::csvSafe('=SUM(A1)'));
        $t->assertSame("'+100", Format::csvSafe('+100'));
        $t->assertSame("'-50", Format::csvSafe('-50'));
        $t->assertSame("'@cmd", Format::csvSafe('@cmd'));
        $t->assertSame('Belanja Harian', Format::csvSafe('Belanja Harian'));
    });

    $t->test('Csrf generates and verifies token', static function () use ($t): void {
        Session::start();
        $token = Csrf::token();
        $t->assertTrue(strlen($token) >= 32, 'Token should be at least 32 chars');
        $t->assertTrue(Csrf::verify($token));
        $t->assertFalse(Csrf::verify('invalid-token'));
        $t->assertFalse(Csrf::verify(null));
    });

    $t->test('Router matches static and dynamic route parameters', static function () use ($t): void {
        $router = new Router();
        $captured = null;

        $router->get('/accounts', static function () use (&$captured): void {
            $captured = ['route' => 'index'];
        });
        $router->get('/accounts/{id}/edit', static function (Request $req, array $params) use (&$captured): void {
            $captured = ['route' => 'edit', 'id' => $params['id']];
        });

        $router->dispatch(Request::fake('GET', '/accounts'));
        $t->assertSame(['route' => 'index'], $captured);

        $router->dispatch(Request::fake('GET', '/accounts/42/edit'));
        $t->assertSame(['route' => 'edit', 'id' => '42'], $captured);
    });

    $t->test('Env loads key-value pairs from .env file cleanly', static function () use ($t): void {
        Env::load(dirname(__DIR__) . '/.env', true);
        $t->assertSame('XeonFinancePHP', Env::get('APP_NAME'));
        $t->assertSame(3306, Env::int('DB_PORT'));
        $t->assertSame('xeon_finance', Env::get('DB_NAME'));
    });
};
