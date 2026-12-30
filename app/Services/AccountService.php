<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Format;
use App\Core\Validator;
use App\Repositories\AccountRepository;
use PDO;
use Throwable;

final class AccountService
{
    public const TYPES = [
        'bank' => 'Rekening Bank',
        'ewallet' => 'E-Wallet',
        'cash' => 'Uang Tunai',
        'investment' => 'Simpanan & Investasi',
    ];

    public const ACCENTS = [
        'yellow' => 'Kuning Neo',
        'charcoal' => 'Hitam Arang',
        'emerald' => 'Hijau Zamrud',
        'cobalt' => 'Biru Kobalt',
        'terracotta' => 'Terakota',
    ];

    public function __construct(
        private readonly PDO $pdo,
        private readonly AccountRepository $accounts
    ) {
    }

    /** @return list<array> */
    public function listForUser(int $userId, bool $includeArchived = true): array
    {
        return $this->accounts->listForUser($userId, $includeArchived);
    }

    public function findForUser(int $userId, int $accountId): ?array
    {
        return $this->accounts->findByIdForUser($accountId, $userId);
    }

    public function create(int $userId, array $data): array
    {
        $validated = $this->validateMeta($data);
        if (!$validated['ok']) {
            return $validated;
        }

        $initialBalance = Format::parseRupiah($data['initial_balance'] ?? '0');
        if ($initialBalance === null || $initialBalance < 0) {
            return ['ok' => false, 'error' => 'Saldo awal harus berupa angka Rupiah 0 atau lebih.'];
        }

        $payload = $validated['data'];
        $payload['initial_balance'] = $initialBalance;

        $id = $this->accounts->create($userId, $payload);
        return ['ok' => true, 'account' => $this->accounts->findByIdForUser($id, $userId)];
    }

    public function update(int $userId, int $accountId, array $data): array
    {
        $existing = $this->accounts->findByIdForUser($accountId, $userId);
        if ($existing === null) {
            return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
        }

        $validated = $this->validateMeta($data);
        if (!$validated['ok']) {
            return $validated;
        }

        $this->accounts->updateMeta($accountId, $userId, $validated['data']);
        return ['ok' => true, 'account' => $this->accounts->findByIdForUser($accountId, $userId)];
    }

    public function adjustBalance(int $userId, int $accountId, int $targetBalance, string $note = ''): array
    {
        if ($targetBalance < 0) {
            return ['ok' => false, 'error' => 'Saldo tujuan tidak boleh negatif.'];
        }

        $this->pdo->beginTransaction();
        try {
            $account = $this->accounts->findByIdForUser($accountId, $userId, true);
            if ($account === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
            }
            if ((int) $account['is_archived'] === 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening yang diarsipkan tidak dapat disesuaikan saldonya.'];
            }

            $current = (int) $account['current_balance'];
            $delta = $targetBalance - $current;
            if ($delta === 0) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Saldo baru sama dengan saldo saat ini.'];
            }

            $this->accounts->updateBalance($accountId, $targetBalance);

            $cleanNote = Validator::cleanString($note, 255);
            if ($cleanNote === '') {
                $cleanNote = 'Penyesuaian saldo manual';
            }

            $stmt = $this->pdo->prepare(
                'INSERT INTO transactions (user_id, account_id, target_account_id, category_id, type, amount, transaction_date, note, reference_type)
                 VALUES (:user_id, :account_id, NULL, NULL, :type, :amount, :tx_date, :note, :ref_type)'
            );
            $stmt->execute([
                'user_id' => $userId,
                'account_id' => $accountId,
                'type' => 'adjustment',
                'amount' => $delta,
                'tx_date' => date('Y-m-d'),
                'note' => $cleanNote,
                'ref_type' => 'manual',
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'delta' => $delta];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function archive(int $userId, int $accountId): array
    {
        $account = $this->accounts->findByIdForUser($accountId, $userId);
        if ($account === null) {
            return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
        }
        if ((int) $account['current_balance'] !== 0) {
            return ['ok' => false, 'error' => 'Rekening hanya dapat diarsipkan jika saldonya Rp0. Pindahkan atau sesuaikan saldo terlebih dahulu.'];
        }

        $this->accounts->setArchived($accountId, $userId, true);
        return ['ok' => true];
    }

    public function restore(int $userId, int $accountId): array
    {
        $account = $this->accounts->findByIdForUser($accountId, $userId);
        if ($account === null) {
            return ['ok' => false, 'error' => 'Rekening tidak ditemukan.'];
        }

        $this->accounts->setArchived($accountId, $userId, false);
        return ['ok' => true];
    }

    private function validateMeta(array $data): array
    {
        $name = Validator::cleanString((string) ($data['name'] ?? ''), 80);
        $type = (string) ($data['type'] ?? 'bank');
        $institution = Validator::cleanString((string) ($data['institution'] ?? ''), 80);
        $last4 = preg_replace('/\D/', '', (string) ($data['account_number_last4'] ?? ''));
        $accent = (string) ($data['accent_color'] ?? 'yellow');

        if ($name === '') {
            return ['ok' => false, 'error' => 'Nama rekening wajib diisi.'];
        }
        if (!array_key_exists($type, self::TYPES)) {
            return ['ok' => false, 'error' => 'Jenis rekening tidak valid.'];
        }
        if ($last4 !== '' && strlen($last4) !== 4) {
            return ['ok' => false, 'error' => '4 digit terakhir rekening harus terdiri dari tepat 4 angka.'];
        }
        if (!array_key_exists($accent, self::ACCENTS)) {
            $accent = 'yellow';
        }

        return [
            'ok' => true,
            'data' => [
                'name' => $name,
                'type' => $type,
                'institution' => $institution !== '' ? $institution : null,
                'account_number_last4' => $last4 !== '' ? $last4 : null,
                'accent_color' => $accent,
            ],
        ];
    }
}
