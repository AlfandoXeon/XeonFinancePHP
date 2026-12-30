<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Format;
use App\Core\Validator;
use App\Repositories\AccountRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\GoalRepository;
use App\Repositories\TransactionRepository;
use PDO;
use Throwable;

final class GoalService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly GoalRepository $goals,
        private readonly AccountRepository $accounts,
        private readonly TransactionRepository $transactions,
        private readonly CategoryRepository $categories
    ) {
    }

    /** @return list<array> */
    public function listForUser(int $userId): array
    {
        return $this->goals->listForUser($userId);
    }

    public function create(int $userId, array $data): array
    {
        $name = Validator::cleanString((string) ($data['name'] ?? ''), 100);
        $targetAmount = Format::parseRupiah($data['target_amount'] ?? '');
        $targetDate = trim((string) ($data['target_date'] ?? ''));

        if ($name === '') {
            return ['ok' => false, 'error' => 'Nama target tabungan wajib diisi.'];
        }
        if ($targetAmount === null || $targetAmount <= 0) {
            return ['ok' => false, 'error' => 'Nominal target harus lebih dari Rp0.'];
        }
        if ($targetDate !== '' && !Validator::isValidDate($targetDate)) {
            return ['ok' => false, 'error' => 'Tanggal tenggat tidak valid.'];
        }

        $id = $this->goals->create($userId, $name, $targetAmount, $targetDate !== '' ? $targetDate : null);
        return ['ok' => true, 'goal' => $this->goals->findByIdForUser($id, $userId)];
    }

    public function contribute(int $userId, int $goalId, int $accountId, int $amount, string $date, string $note = ''): array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Nominal setoran harus lebih dari Rp0.'];
        }
        if (!Validator::isValidDate($date)) {
            return ['ok' => false, 'error' => 'Tanggal setoran tidak valid.'];
        }

        $this->pdo->beginTransaction();
        try {
            $goal = $this->goals->findByIdForUser($goalId, $userId, true);
            $account = $this->accounts->findByIdForUser($accountId, $userId, true);
            if ($goal === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Target tabungan tidak ditemukan.'];
            }
            if ($account === null || (int) $account['is_archived'] === 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening sumber tidak ditemukan atau sudah diarsipkan.'];
            }
            $accBal = (int) $account['current_balance'];
            if ($accBal < $amount) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Saldo rekening sumber tidak mencukupi.'];
            }

            $newCurrent = (int) $goal['current_amount'] + $amount;
            $status = $newCurrent >= (int) $goal['target_amount'] ? 'completed' : 'active';

            $this->accounts->updateBalance($accountId, $accBal - $amount);
            $this->goals->updateProgress($goalId, $newCurrent, $status);

            $savingsCat = $this->categories->findByNameAndType($userId, 'Tabungan', 'expense');
            $cleanNote = Validator::cleanString($note, 255);
            if ($cleanNote === '') {
                $cleanNote = 'Setoran target: ' . $goal['name'];
            }

            $this->transactions->create([
                'user_id' => $userId,
                'account_id' => $accountId,
                'target_account_id' => null,
                'category_id' => $savingsCat !== null ? (int) $savingsCat['id'] : null,
                'type' => 'expense',
                'amount' => $amount,
                'transaction_date' => $date,
                'note' => $cleanNote,
                'reference_type' => 'goal',
                'reference_id' => $goalId,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'goal' => $this->goals->findByIdForUser($goalId, $userId)];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function withdraw(int $userId, int $goalId, int $accountId, int $amount, string $date, string $note = ''): array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Nominal penarikan harus lebih dari Rp0.'];
        }
        if (!Validator::isValidDate($date)) {
            return ['ok' => false, 'error' => 'Tanggal penarikan tidak valid.'];
        }

        $this->pdo->beginTransaction();
        try {
            $goal = $this->goals->findByIdForUser($goalId, $userId, true);
            $account = $this->accounts->findByIdForUser($accountId, $userId, true);
            if ($goal === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Target tabungan tidak ditemukan.'];
            }
            if ($account === null || (int) $account['is_archived'] === 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening tujuan tidak ditemukan atau sudah diarsipkan.'];
            }
            $current = (int) $goal['current_amount'];
            if ($current < $amount) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Nominal penarikan melebihi dana yang terkumpul di target ini.'];
            }

            $newCurrent = $current - $amount;
            $status = $newCurrent >= (int) $goal['target_amount'] ? 'completed' : 'active';

            $this->goals->updateProgress($goalId, $newCurrent, $status);
            $this->accounts->updateBalance($accountId, (int) $account['current_balance'] + $amount);

            $otherIncCat = $this->categories->findByNameAndType($userId, 'Lainnya', 'income');
            $cleanNote = Validator::cleanString($note, 255);
            if ($cleanNote === '') {
                $cleanNote = 'Pencairan target: ' . $goal['name'];
            }

            $this->transactions->create([
                'user_id' => $userId,
                'account_id' => $accountId,
                'target_account_id' => null,
                'category_id' => $otherIncCat !== null ? (int) $otherIncCat['id'] : null,
                'type' => 'income',
                'amount' => $amount,
                'transaction_date' => $date,
                'note' => $cleanNote,
                'reference_type' => 'goal',
                'reference_id' => $goalId,
            ]);

            $this->pdo->commit();
            return ['ok' => true, 'goal' => $this->goals->findByIdForUser($goalId, $userId)];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $userId, int $goalId): array
    {
        $goal = $this->goals->findByIdForUser($goalId, $userId);
        if ($goal === null) {
            return ['ok' => false, 'error' => 'Target tabungan tidak ditemukan.'];
        }
        if ((int) $goal['current_amount'] > 0) {
            return ['ok' => false, 'error' => 'Cairkan seluruh dana target kembali ke rekening sebelum menghapus target ini.'];
        }
        $this->goals->deleteForUser($goalId, $userId);
        return ['ok' => true];
    }
}
