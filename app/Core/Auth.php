<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const SESSION_KEY = '_auth_user';

    public static function login(int $userId, string $name, string $email): void
    {
        Session::regenerate();
        Session::set(self::SESSION_KEY, [
            'id' => $userId,
            'name' => $name,
            'email' => $email,
        ]);
    }

    public static function updateSessionUser(string $name, string $email): void
    {
        $user = self::user();
        if ($user !== null) {
            $user['name'] = $name;
            $user['email'] = $email;
            Session::set(self::SESSION_KEY, $user);
        }
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    /** @return array{id: int, name: string, email: string}|null */
    public static function user(): ?array
    {
        $user = Session::get(self::SESSION_KEY);
        if (!is_array($user) || !isset($user['id'])) {
            return null;
        }
        return [
            'id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'email' => (string) $user['email'],
        ];
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::id() !== null;
    }

    public static function requireAuth(): int
    {
        $id = self::id();
        if ($id === null) {
            Session::flash('error', 'Silakan masuk terlebih dahulu untuk mengakses halaman ini.');
            Response::redirect('/login');
        }
        return $id;
    }

    public static function requireGuest(): void
    {
        if (self::check()) {
            Response::redirect('/');
        }
    }

    public static function verifyCsrfOrRedirect(Request $request, string $fallbackPath = '/'): void
    {
        if (!Csrf::verify((string) $request->input('_csrf', ''))) {
            Session::flash('error', 'Sesi formulir tidak valid atau telah kedaluwarsa. Silakan coba lagi.');
            Response::redirect($fallbackPath);
        }
    }
}
