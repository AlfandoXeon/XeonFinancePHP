<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
        private readonly ?RateLimiter $rateLimiter = null
    ) {
    }

    public function showLogin(): void
    {
        Auth::requireGuest();
        View::render('auth/login', [
            'title' => 'Masuk',
            'old' => Session::consumeOld(),
        ], 'layouts/auth');
    }

    public function login(Request $request): void
    {
        Auth::requireGuest();
        Auth::verifyCsrfOrRedirect($request, '/login');

        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $throttleKey = 'login:' . $ip . ':' . mb_strtolower(trim($email), 'UTF-8');

        if ($this->rateLimiter !== null && $this->rateLimiter->isLimited($throttleKey)) {
            Session::setOld(['email' => $email]);
            Session::flash('error', 'Terlalu banyak percobaan masuk yang gagal. Silakan tunggu 15 menit lalu coba lagi.');
            Response::redirect('/login');
        }

        $res = $this->authService->authenticate($email, $password);
        if (!$res['ok']) {
            $this->rateLimiter?->hit($throttleKey);
            Session::setOld(['email' => $email]);
            Session::flash('error', (string) $res['error']);
            Response::redirect('/login');
        }

        $this->rateLimiter?->clear($throttleKey);
        $user = $res['user'];
        Auth::login((int) $user['id'], (string) $user['name'], (string) $user['email']);
        Session::flash('success', 'Selamat datang kembali, ' . $user['name'] . '.');
        Response::redirect('/');
    }

    public function showRegister(): void
    {
        Auth::requireGuest();
        View::render('auth/register', [
            'title' => 'Buat Akun',
            'old' => Session::consumeOld(),
        ], 'layouts/auth');
    }

    public function register(Request $request): void
    {
        Auth::requireGuest();
        Auth::verifyCsrfOrRedirect($request, '/register');

        $name = (string) $request->input('name', '');
        $email = (string) $request->input('email', '');
        $password = (string) $request->input('password', '');
        $confirm = (string) $request->input('password_confirm', '');

        $res = $this->authService->register($name, $email, $password, $confirm);
        if (!$res['ok']) {
            Session::setOld(['name' => $name, 'email' => $email]);
            foreach ($res['errors'] as $err) {
                Session::flash('error', $err);
            }
            Response::redirect('/register');
        }

        $user = $res['user'];
        Auth::login((int) $user['id'], (string) $user['name'], (string) $user['email']);
        Session::flash('success', 'Akun berhasil dibuat. Mulai dengan menambahkan rekening pertama Anda.');
        Response::redirect('/accounts');
    }

    public function logout(Request $request): void
    {
        Auth::verifyCsrfOrRedirect($request, '/');
        Auth::logout();
        Session::start();
        Session::flash('info', 'Anda telah keluar dari akun.');
        Response::redirect('/login');
    }
}
