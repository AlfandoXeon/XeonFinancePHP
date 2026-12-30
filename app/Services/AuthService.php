<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Repositories\UserRepository;
use PDO;
use Throwable;

final class AuthService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly UserRepository $users,
        private readonly CategoryService $categories
    ) {
    }

    public function register(string $name, string $email, string $password, string $passwordConfirm): array
    {
        $cleanName = Validator::cleanString($name, 100);
        $cleanEmail = mb_strtolower(trim($email), 'UTF-8');

        $errors = [];
        if (mb_strlen($cleanName, 'UTF-8') < 2) {
            $errors[] = 'Nama lengkap minimal 2 karakter.';
        }
        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Format alamat email tidak valid.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Kata sandi minimal 8 karakter.';
        }
        if ($password !== $passwordConfirm) {
            $errors[] = 'Konfirmasi kata sandi tidak cocok.';
        }
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'user' => null];
        }

        if ($this->users->findByEmail($cleanEmail) !== null) {
            return ['ok' => false, 'errors' => ['Email tersebut sudah terdaftar.'], 'user' => null];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $this->pdo->beginTransaction();
        try {
            $userId = $this->users->create($cleanName, $cleanEmail, $hash);
            $this->categories->seedDefaults($userId);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return [
            'ok' => true,
            'errors' => [],
            'user' => $this->users->findById($userId),
        ];
    }

    public function authenticate(string $email, string $password): array
    {
        $cleanEmail = mb_strtolower(trim($email), 'UTF-8');
        $user = $this->users->findByEmail($cleanEmail);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Email atau kata sandi salah.', 'user' => null];
        }

        return ['ok' => true, 'error' => null, 'user' => $user];
    }

    public function updateProfile(int $userId, string $name, string $email): array
    {
        $cleanName = Validator::cleanString($name, 100);
        $cleanEmail = mb_strtolower(trim($email), 'UTF-8');

        if (mb_strlen($cleanName, 'UTF-8') < 2) {
            return ['ok' => false, 'error' => 'Nama lengkap minimal 2 karakter.'];
        }
        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Format alamat email tidak valid.'];
        }

        $existing = $this->users->findByEmail($cleanEmail);
        if ($existing !== null && (int) $existing['id'] !== $userId) {
            return ['ok' => false, 'error' => 'Email tersebut sudah digunakan akun lain.'];
        }

        $this->users->updateProfile($userId, $cleanName, $cleanEmail);
        return ['ok' => true, 'user' => $this->users->findById($userId)];
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword, string $confirm): array
    {
        $user = $this->users->findById($userId);
        if ($user === null || !password_verify($currentPassword, (string) $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Kata sandi saat ini tidak sesuai.'];
        }
        if (strlen($newPassword) < 8) {
            return ['ok' => false, 'error' => 'Kata sandi baru minimal 8 karakter.'];
        }
        if ($newPassword !== $confirm) {
            return ['ok' => false, 'error' => 'Konfirmasi kata sandi baru tidak cocok.'];
        }

        $this->users->updatePassword($userId, password_hash($newPassword, PASSWORD_DEFAULT));
        return ['ok' => true];
    }
}
