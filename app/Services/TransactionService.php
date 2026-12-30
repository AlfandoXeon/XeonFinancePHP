<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Format;
use App\Core\Validator;
use App\Repositories\AccountRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\TransactionRepository;
use PDO;
use Throwable;

final class TransactionService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly TransactionRepository $transactions,
        private readonly AccountRepository $accounts,
        private readonly CategoryRepository $categories
    ) {
    }

    public function findForUser(int $userId, int $txId): ?array
    {
        return $this->transactions->findByIdForUser($txId, $userId);
    }

    public function listFiltered(int $userId, array $filters, int $page = 1, int $perPage = 20): array
    {
        return $this->transactions->listFiltered($userId, $filters, $page, $perPage);
    }

    public function create(int $userId, array $data): array
    {
        $validated = $this->validateInput($userId, $data);
        if (!$validated['ok']) {
            return $validated;
        }
        $input = $validated['data'];

        $lockIds = [$input['account_id']];
        if ($input['target_account_id'] !== null) {
            $lockIds[] = $input['target_account_id'];
        }

        $this->pdo->beginTransaction();
        try {
            $locked = $this->accounts->lockManyForUser($lockIds, $userId);
            $source = $locked[$input['account_id']] ?? null;
            if ($source === null || (int) $source['is_archived'] === 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening sumber tidak ditemukan atau sudah diarsipkan.'];
            }

            $target = null;
            if ($input['type'] === 'transfer') {
                $target = $locked[$input['target_account_id']] ?? null;
                if ($target === null || (int) $target['is_archived'] === 1) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Rekening tujuan tidak ditemukan atau sudah diarsipkan.'];
                }
            }

            $sourceBalance = (int) $source['current_balance'];
            $amount = $input['amount'];

            if ($input['type'] === 'income') {
                $this->accounts->updateBalance($input['account_id'], $sourceBalance + $amount);
            } elseif ($input['type'] === 'expense') {
                if ($sourceBalance < $amount) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Saldo rekening tidak mencukupi untuk pengeluaran ini.'];
                }
                $this->accounts->updateBalance($input['account_id'], $sourceBalance - $amount);
            } elseif ($input['type'] === 'transfer') {
                if ($sourceBalance < $amount) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Saldo rekening sumber tidak mencukupi untuk transfer ini.'];
                }
                $this->accounts->updateBalance($input['account_id'], $sourceBalance - $amount);
                $this->accounts->updateBalance($input['target_account_id'], (int) $target['current_balance'] + $amount);
            }

            $txId = $this->transactions->create([
                'user_id' => $userId,
                'account_id' => $input['account_id'],
                'target_account_id' => $input['target_account_id'],
                'category_id' => $input['category_id'],
                'type' => $input['type'],
                'amount' => $amount,
                'transaction_date' => $input['transaction_date'],
                'note' => $input['note'],
                'reference_type' => 'manual',
                'reference_id' => null,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'transaction' => $this->transactions->findByIdForUser($txId, $userId)];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function update(int $userId, int $txId, array $data): array
    {
        $validated = $this->validateInput($userId, $data);
        if (!$validated['ok']) {
            return $validated;
        }
        $input = $validated['data'];

        $this->pdo->beginTransaction();
        try {
            $old = $this->transactions->findByIdForUser($txId, $userId, true);
            if ($old === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Transaksi tidak ditemukan.'];
            }
            if ($old['reference_type'] !== 'manual' || $old['type'] === 'adjustment') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Transaksi otomatis (target, utang, atau penyesuaian) tidak dapat diubah dari sini.'];
            }

            $lockIds = [(int) $old['account_id'], $input['account_id']];
            if ($old['target_account_id'] !== null) {
                $lockIds[] = (int) $old['target_account_id'];
            }
            if ($input['target_account_id'] !== null) {
                $lockIds[] = $input['target_account_id'];
            }

            $locked = $this->accounts->lockManyForUser($lockIds, $userId);
            $newSource = $locked[$input['account_id']] ?? null;
            if ($newSource === null || (int) $newSource['is_archived'] === 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening sumber baru tidak ditemukan atau sudah diarsipkan.'];
            }
            if ($input['type'] === 'transfer') {
                $newTarget = $locked[$input['target_account_id']] ?? null;
                if ($newTarget === null || (int) $newTarget['is_archived'] === 1) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Rekening tujuan baru tidak ditemukan atau sudah diarsipkan.'];
                }
            }

            // Compute in-memory balances after reversing old tx and applying new tx
            $balances = [];
            foreach ($locked as $accId => $row) {
                $balances[$accId] = (int) $row['current_balance'];
            }

            $this->applyEffect($balances, (string) $old['type'], (int) $old['account_id'], $old['target_account_id'] !== null ? (int) $old['target_account_id'] : null, (int) $old['amount'], true);
            $this->applyEffect($balances, $input['type'], $input['account_id'], $input['target_account_id'], $input['amount'], false);

            foreach ($balances as $bal) {
                if ($bal < 0) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Perubahan gagal karena akan menyebabkan saldo rekening menjadi negatif.'];
                }
            }

            foreach ($balances as $accId => $bal) {
                $this->accounts->updateBalance($accId, $bal);
            }

            $this->transactions->update($txId, $userId, $input);
            $this->pdo->commit();
            return ['ok' => true, 'transaction' => $this->transactions->findByIdForUser($txId, $userId)];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $userId, int $txId): array
    {
        $this->pdo->beginTransaction();
        try {
            $old = $this->transactions->findByIdForUser($txId, $userId, true);
            if ($old === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Transaksi tidak ditemukan.'];
            }
            if ($old['reference_type'] !== 'manual' || $old['type'] === 'adjustment') {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Transaksi otomatis dikelola dari modul Target atau Utang terkait.'];
            }

            $lockIds = [(int) $old['account_id']];
            if ($old['target_account_id'] !== null) {
                $lockIds[] = (int) $old['target_account_id'];
            }
            $locked = $this->accounts->lockManyForUser($lockIds, $userId);

            $balances = [];
            foreach ($locked as $accId => $row) {
                $balances[$accId] = (int) $row['current_balance'];
            }

            $this->applyEffect($balances, (string) $old['type'], (int) $old['account_id'], $old['target_account_id'] !== null ? (int) $old['target_account_id'] : null, (int) $old['amount'], true);

            foreach ($balances as $bal) {
                if ($bal < 0) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Transaksi tidak dapat dihapus karena dananya sudah terpakai (saldo akan negatif).'];
                }
            }

            foreach ($balances as $accId => $bal) {
                $this->accounts->updateBalance($accId, $bal);
            }

            $this->transactions->deleteForUser($txId, $userId);
            $this->pdo->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    /** @param array<int, int> $balances */
    private function applyEffect(array &$balances, string $type, int $accountId, ?int $targetId, int $amount, bool $reverse): void
    {
        $sign = $reverse ? -1 : 1;
        if ($type === 'income') {
            $balances[$accountId] += $sign * $amount;
        } elseif ($type === 'expense') {
            $balances[$accountId] -= $sign * $amount;
        } elseif ($type === 'transfer' && $targetId !== null) {
            $balances[$accountId] -= $sign * $amount;
            $balances[$targetId] += $sign * $amount;
        }
    }

    private function validateInput(int $userId, array $data): array
    {
        $type = (string) ($data['type'] ?? 'expense');
        if (!in_array($type, ['income', 'expense', 'transfer'], true)) {
            return ['ok' => false, 'error' => 'Jenis transaksi tidak valid.'];
        }

        $accountId = (int) ($data['account_id'] ?? 0);
        if ($accountId <= 0) {
            return ['ok' => false, 'error' => 'Rekening wajib dipilih.'];
        }

        $amount = Format::parseRupiah($data['amount'] ?? '');
        if ($amount === null || $amount <= 0) {
            return ['ok' => false, 'error' => 'Nominal transaksi harus lebih dari Rp0.'];
        }

        $date = (string) ($data['transaction_date'] ?? date('Y-m-d'));
        if (!Validator::isValidDate($date)) {
            return ['ok' => false, 'error' => 'Tanggal transaksi tidak valid.'];
        }

        $targetAccountId = null;
        $categoryId = null;

        if ($type === 'transfer') {
            $targetAccountId = (int) ($data['target_account_id'] ?? 0);
            if ($targetAccountId <= 0) {
                return ['ok' => false, 'error' => 'Rekening tujuan wajib dipilih untuk transfer.'];
            }
            if ($targetAccountId === $accountId) {
                return ['ok' => false, 'error' => 'Rekening sumber dan rekening tujuan tidak boleh sama.'];
            }
        } else {
            $rawCat = (int) ($data['category_id'] ?? 0);
            if ($rawCat <= 0) {
                return ['ok' => false, 'error' => 'Kategori transaksi wajib dipilih.'];
            }
            $cat = $this->categories->findByIdForUser($rawCat, $userId);
            if ($cat === null || $cat['type'] !== $type) {
                return ['ok' => false, 'error' => 'Kategori tidak ditemukan atau tidak sesuai jenis transaksi.'];
            }
            $categoryId = $rawCat;
        }

        $note = Validator::cleanString((string) ($data['note'] ?? ''), 255);

        return [
            'ok' => true,
            'data' => [
                'type' => $type,
                'account_id' => $accountId,
                'target_account_id' => $targetAccountId,
                'category_id' => $categoryId,
                'amount' => $amount,
                'transaction_date' => $date,
                'note' => $note !== '' ? $note : null,
            ],
        ];
    }
}
