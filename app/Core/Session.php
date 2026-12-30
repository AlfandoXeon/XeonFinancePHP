<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private static bool $cliMode = false;
    /** @var array<string, mixed> */
    private static array $memoryStore = [];
    private const IDLE_TIMEOUT_SECONDS = 7200; // 2 hours

    public static function start(string $name = 'xeon_finance_sid'): void
    {
        if (PHP_SAPI === 'cli') {
            self::$cliMode = true;
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

        session_name($name);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => $isHttps,
        ]);
        session_start();

        // Enforce idle timeout for authenticated sessions
        $now = time();
        $lastActive = isset($_SESSION['_last_active']) ? (int) $_SESSION['_last_active'] : $now;
        if (isset($_SESSION['_auth_user']) && ($now - $lastActive) > self::IDLE_TIMEOUT_SECONDS) {
            $_SESSION = [];
            session_regenerate_id(true);
            self::flash('info', 'Sesi Anda telah berakhir karena tidak aktif. Silakan masuk kembali.');
        }
        $_SESSION['_last_active'] = $now;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (self::$cliMode) {
            return self::$memoryStore[$key] ?? $default;
        }
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        if (self::$cliMode) {
            self::$memoryStore[$key] = $value;
            return;
        }
        $_SESSION[$key] = $value;
    }

    public static function remove(string $key): void
    {
        if (self::$cliMode) {
            unset(self::$memoryStore[$key]);
            return;
        }
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (!self::$cliMode && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public static function destroy(): void
    {
        if (self::$cliMode) {
            self::$memoryStore = [];
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
            session_destroy();
        }
    }

    public static function flash(string $type, string $message): void
    {
        $flashes = self::get('_flashes', []);
        if (!is_array($flashes)) {
            $flashes = [];
        }
        $flashes[] = ['type' => $type, 'message' => $message];
        self::set('_flashes', $flashes);
    }

    /** @return list<array{type: string, message: string}> */
    public static function consumeFlashes(): array
    {
        $flashes = self::get('_flashes', []);
        self::remove('_flashes');
        return is_array($flashes) ? $flashes : [];
    }

    public static function setOld(array $data): void
    {
        unset($data['password'], $data['password_confirm'], $data['current_password'], $data['new_password'], $data['_csrf']);
        self::set('_old', $data);
    }

    public static function consumeOld(): array
    {
        $old = self::get('_old', []);
        self::remove('_old');
        return is_array($old) ? $old : [];
    }
}
