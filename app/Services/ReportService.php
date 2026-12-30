<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Format;
use App\Core\Validator;
use App\Repositories\AccountRepository;
use App\Repositories\GoalRepository;
use App\Repositories\TransactionRepository;
use DateTimeImmutable;
use PDO;

final class ReportService
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly AccountRepository $accounts,
        private readonly GoalRepository $goals,
        private readonly TransactionRepository $transactions
    ) {
    }

    public function dashboardSummary(int $userId, string $month): array
    {
        if (!Validator::isValidMonth($month)) {
            $month = date('Y-m');
        }

        $accountsTotal = $this->accounts->sumActiveBalance($userId);
        $goalsTotal = $this->goals->sumCurrentAmount($userId);
        $netWorth = $accountsTotal + $goalsTotal;

        $currentFlow = $this->monthTotals($userId, $month);
        $prevMonth = (new DateTimeImmutable($month . '-01'))->modify('-1 month')->format('Y-m');
        $prevFlow = $this->monthTotals($userId, $prevMonth);

        $incomeDelta = $prevFlow['income'] > 0
            ? round((($currentFlow['income'] - $prevFlow['income']) / $prevFlow['income']) * 100, 1)
            : null;
        $expenseDelta = $prevFlow['expense'] > 0
            ? round((($currentFlow['expense'] - $prevFlow['expense']) / $prevFlow['expense']) * 100, 1)
            : null;

        return [
            'month' => $month,
            'prev_month' => $prevMonth,
            'accounts_total' => $accountsTotal,
            'goals_total' => $goalsTotal,
            'net_worth' => $netWorth,
            'month_income' => $currentFlow['income'],
            'month_expense' => $currentFlow['expense'],
            'month_net' => $currentFlow['income'] - $currentFlow['expense'],
            'prev_month_income' => $prevFlow['income'],
            'prev_month_expense' => $prevFlow['expense'],
            'income_delta_pct' => $incomeDelta,
            'expense_delta_pct' => $expenseDelta,
        ];
    }

    /** @return list<array{month: string, label: string, income: int, expense: int}> */
    public function sixMonthCashflow(int $userId, string $endMonth): array
    {
        if (!Validator::isValidMonth($endMonth)) {
            $endMonth = date('Y-m');
        }

        $endDt = new DateTimeImmutable($endMonth . '-01');
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym = $endDt->modify("-{$i} months")->format('Y-m');
            $months[$ym] = [
                'month' => $ym,
                'label' => Format::monthShortId($ym),
                'income' => 0,
                'expense' => 0,
            ];
        }

        $firstDay = array_key_first($months) . '-01';
        $lastDay = date('Y-m-t', strtotime($endMonth . '-01'));

        $stmt = $this->pdo->prepare(
            "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS ym, type, COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE user_id = :user_id
               AND type IN ('income', 'expense')
               AND transaction_date BETWEEN :start_date AND :end_date
             GROUP BY ym, type"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $firstDay,
            'end_date' => $lastDay,
        ]);

        foreach ($stmt->fetchAll() as $row) {
            $ym = (string) $row['ym'];
            if (isset($months[$ym])) {
                $months[$ym][$row['type']] = (int) $row['total'];
            }
        }

        return array_values($months);
    }

    /** @return list<array{category_name: string, total: int, percent: float}> */
    public function expenseByCategory(int $userId, string $month): array
    {
        if (!Validator::isValidMonth($month)) {
            $month = date('Y-m');
        }
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));

        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(c.name, 'Tanpa Kategori') AS category_name, COALESCE(SUM(t.amount), 0) AS total
             FROM transactions t
             LEFT JOIN categories c ON c.id = t.category_id
             WHERE t.user_id = :user_id
               AND t.type = 'expense'
               AND t.transaction_date BETWEEN :start_date AND :end_date
             GROUP BY category_name
             ORDER BY total DESC"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $start,
            'end_date' => $end,
        ]);

        $rows = $stmt->fetchAll();
        $grandTotal = array_sum(array_map(static fn (array $r): int => (int) $r['total'], $rows));

        return array_map(static function (array $r) use ($grandTotal): array {
            $total = (int) $r['total'];
            return [
                'category_name' => (string) $r['category_name'],
                'total' => $total,
                'percent' => $grandTotal > 0 ? round(($total / $grandTotal) * 100, 1) : 0.0,
            ];
        }, $rows);
    }

    /** @return array{headers: list<string>, rows: list<list<string>>} */
    public function exportTransactionsCsv(int $userId, array $filters): array
    {
        $items = $this->transactions->listAllFiltered($userId, $filters);
        $headers = ['Tanggal', 'Jenis', 'Rekening', 'Rekening Tujuan', 'Kategori', 'Nominal (IDR)', 'Catatan', 'Sumber'];
        $rows = [];

        foreach ($items as $tx) {
            $rows[] = [
                Format::csvSafe((string) $tx['transaction_date']),
                Format::csvSafe((string) $tx['type']),
                Format::csvSafe((string) $tx['account_name']),
                Format::csvSafe((string) ($tx['target_account_name'] ?? '')),
                Format::csvSafe((string) ($tx['category_name'] ?? '')),
                (string) $tx['amount'],
                Format::csvSafe((string) ($tx['note'] ?? '')),
                Format::csvSafe((string) $tx['reference_type']),
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    /** @return array{income: int, expense: int} */
    private function monthTotals(int $userId, string $month): array
    {
        $start = $month . '-01';
        $end = date('Y-m-t', strtotime($start));

        $stmt = $this->pdo->prepare(
            "SELECT type, COALESCE(SUM(amount), 0) AS total
             FROM transactions
             WHERE user_id = :user_id
               AND type IN ('income', 'expense')
               AND transaction_date BETWEEN :start_date AND :end_date
             GROUP BY type"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $start,
            'end_date' => $end,
        ]);

        $totals = ['income' => 0, 'expense' => 0];
        foreach ($stmt->fetchAll() as $row) {
            $totals[$row['type']] = (int) $row['total'];
        }
        return $totals;
    }
}
