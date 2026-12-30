<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Validator;
use App\Repositories\BudgetRepository;
use App\Repositories\CategoryRepository;

final class BudgetService
{
    public function __construct(
        private readonly BudgetRepository $budgets,
        private readonly CategoryRepository $categories
    ) {
    }

    public function upsert(int $userId, int $categoryId, string $month, int $limitAmount): array
    {
        if (!Validator::isValidMonth($month)) {
            return ['ok' => false, 'error' => 'Format bulan anggaran tidak valid.'];
        }
        if ($limitAmount <= 0) {
            return ['ok' => false, 'error' => 'Batas anggaran harus lebih dari Rp0.'];
        }

        $cat = $this->categories->findByIdForUser($categoryId, $userId);
        if ($cat === null || $cat['type'] !== 'expense') {
            return ['ok' => false, 'error' => 'Kategori pengeluaran tidak ditemukan.'];
        }

        $this->budgets->upsert($userId, $categoryId, $month, $limitAmount);
        return ['ok' => true];
    }

    /** @return list<array> */
    public function listForMonth(int $userId, string $month): array
    {
        if (!Validator::isValidMonth($month)) {
            $month = date('Y-m');
        }

        $rows = $this->budgets->listForMonthWithSpent($userId, $month);
        foreach ($rows as &$row) {
            $limit = (int) $row['limit_amount'];
            $spent = (int) $row['spent_amount'];
            $pct = $limit > 0 ? round(($spent / $limit) * 100, 1) : 0.0;
            $status = 'safe';
            if ($spent > $limit) {
                $status = 'exceeded';
            } elseif ($pct >= 80.0) {
                $status = 'warning';
            }
            $row['spent_amount'] = $spent;
            $row['limit_amount'] = $limit;
            $row['remaining_amount'] = $limit - $spent;
            $row['percent'] = $pct;
            $row['status'] = $status;
        }
        unset($row);

        return $rows;
    }

    public function delete(int $userId, int $budgetId): array
    {
        $deleted = $this->budgets->deleteForUser($budgetId, $userId);
        return $deleted
            ? ['ok' => true]
            : ['ok' => false, 'error' => 'Anggaran tidak ditemukan.'];
    }
}
