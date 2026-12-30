<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Format;
use App\Core\Validator;
use App\Repositories\AccountRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\DebtRepository;
use App\Repositories\TransactionRepository;
use PDO;
use Throwable;

final class DebtService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly DebtRepository $debts,
        private readonly AccountRepository $accounts,
        private readonly TransactionRepository $transactions,
        private readonly CategoryRepository $categories
    ) {
    }

    /** @return list<array> */
    public function listWithPayments(int $userId): array
    {
        $items = $this->debts->listForUser($userId);
        foreach ($items as &$item) {
            $item['payments'] = $this->transactions->listByReference($userId, 'debt', (int) $item['id']);
        }
        unset($item);
        return $items;
    }

    public function create(int $userId, array $data): array
    {
        $person = Validator::cleanString((string) ($data['person_name'] ?? ''), 100);
        $type = (string) ($data['type'] ?? 'payable');
        $principal = Format::parseRupiah($data['principal_amount'] ?? '');
        $dueDate = trim((string) ($data['due_date'] ?? ''));
        $note = Validator::cleanString((string) ($data['note'] ?? ''), 255);

        if ($person === '') {
            return ['ok' => false, 'error' => 'Nama pihak terkait wajib diisi.'];
        }
        if (!in_array($type, ['payable', 'receivable'], true)) {
            return ['ok' => false, 'error' => 'Jenis catatan harus Utang atau Piutang.'];
        }
        if ($principal === null || $principal <= 0) {
            return ['ok' => false, 'error' => 'Nominal pokok harus lebih dari Rp0.'];
        }
        if ($dueDate !== '' && !Validator::isValidDate($dueDate)) {
            return ['ok' => false, 'error' => 'Tanggal jatuh tempo tidak valid.'];
        }

        $id = $this->debts->create($userId, [
            'person_name' => $person,
            'type' => $type,
            'principal_amount' => $principal,
            'due_date' => $dueDate !== '' ? $dueDate : null,
            'note' => $note !== '' ? $note : null,
        ]);

        return ['ok' => true, 'debt' => $this->debts->findByIdForUser($id, $userId)];
    }

    public function recordPayment(int $userId, int $debtId, int $accountId, int $amount, string $date, string $note = ''): array
    {
        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'Nominal pembayaran harus lebih dari Rp0.'];
        }
        if (!Validator::isValidDate($date)) {
            return ['ok' => false, 'error' => 'Tanggal pembayaran tidak valid.'];
        }

        $this->pdo->beginTransaction();
        try {
            $debt = $this->debts->findByIdForUser($debtId, $userId, true);
            $account = $this->accounts->findByIdForUser($accountId, $userId, true);
            if ($debt === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Catatan utang/piutang tidak ditemukan.'];
            }
            if ($account === null || (int) $account['is_archived'] === 1) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening tidak ditemukan atau sudah diarsipkan.'];
            }

            $principal = (int) $debt['principal_amount'];
            $paid = (int) $debt['paid_amount'];
            if ($paid + $amount > $principal) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Nominal melebihi sisa yang belum dibayar (' . Format::rupiah($principal - $paid) . ').'];
            }

            $accBal = (int) $account['current_balance'];
            $isPayable = $debt['type'] === 'payable';

            if ($isPayable) {
                if ($accBal < $amount) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Saldo rekening tidak mencukupi untuk pembayaran utang ini.'];
                }
                $this->accounts->updateBalance($accountId, $accBal - $amount);
                $cat = $this->categories->findByNameAndType($userId, 'Cicilan & Utang', 'expense');
                $txType = 'expense';
                $defaultNote = 'Bayar utang ke ' . $debt['person_name'];
            } else {
                $this->accounts->updateBalance($accountId, $accBal + $amount);
                $cat = $this->categories->findByNameAndType($userId, 'Lainnya', 'income');
                $txType = 'income';
                $defaultNote = 'Terima piutang dari ' . $debt['person_name'];
            }

            $newPaid = $paid + $amount;
            $status = $newPaid >= $principal ? 'settled' : 'partial';
            $this->debts->updatePaid($debtId, $newPaid, $status);

            $cleanNote = Validator::cleanString($note, 255);
            $txId = $this->transactions->create([
                'user_id' => $userId,
                'account_id' => $accountId,
                'target_account_id' => null,
                'category_id' => $cat !== null ? (int) $cat['id'] : null,
                'type' => $txType,
                'amount' => $amount,
                'transaction_date' => $date,
                'note' => $cleanNote !== '' ? $cleanNote : $defaultNote,
                'reference_type' => 'debt',
                'reference_id' => $debtId,
            ]);

            $this->pdo->commit();
            return [
                'ok' => true,
                'transaction_id' => $txId,
                'debt' => $this->debts->findByIdForUser($debtId, $userId),
            ];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function cancelPayment(int $userId, int $debtId, int $transactionId): array
    {
        $this->pdo->beginTransaction();
        try {
            $debt = $this->debts->findByIdForUser($debtId, $userId, true);
            $tx = $this->transactions->findByIdForUser($transactionId, $userId, true);
            if ($debt === null || $tx === null || $tx['reference_type'] !== 'debt' || (int) $tx['reference_id'] !== $debtId) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Riwayat pembayaran tidak ditemukan.'];
            }

            $account = $this->accounts->findByIdForUser((int) $tx['account_id'], $userId, true);
            if ($account === null) {
                $this->pdo->rollBack();
                return ['ok' => false, 'error' => 'Rekening terkait tidak ditemukan.'];
            }

            $amount = (int) $tx['amount'];
            $accBal = (int) $account['current_balance'];

            if ($tx['type'] === 'expense') {
                // Reversing debt payment -> credit account back
                $newBal = $accBal + $amount;
            } else {
                // Reversing receivable receipt -> deduct account back
                $newBal = $accBal - $amount;
                if ($newBal < 0) {
                    $this->pdo->rollBack();
                    return ['ok' => false, 'error' => 'Pembatalan gagal karena dana penerimaan piutang sudah terpakai (saldo akan negatif).'];
                }
            }

            $newPaid = max(0, (int) $debt['paid_amount'] - $amount);
            $status = $newPaid === 0 ? 'open' : ($newPaid >= (int) $debt['principal_amount'] ? 'settled' : 'partial');

            $this->accounts->updateBalance((int) $account['id'], $newBal);
            $this->debts->updatePaid($debtId, $newPaid, $status);
            $this->transactions->deleteForUser($transactionId, $userId);

            $this->pdo->commit();
            return ['ok' => true, 'debt' => $this->debts->findByIdForUser($debtId, $userId)];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function delete(int $userId, int $debtId): array
    {
        $debt = $this->debts->findByIdForUser($debtId, $userId);
        if ($debt === null) {
            return ['ok' => false, 'error' => 'Catatan utang/piutang tidak ditemukan.'];
        }
        if ((int) $debt['paid_amount'] > 0) {
            return ['ok' => false, 'error' => 'Batalkan riwayat pembayaran terlebih dahulu sebelum menghapus catatan ini.'];
        }
        $this->debts->deleteForUser($debtId, $userId);
        return ['ok' => true];
    }
}
