<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BudgetRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function upsert(int $userId, int $categoryId, string $month, int $limitAmount): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO budgets (user_id, category_id, month, limit_amount)
             VALUES (:user_id, :category_id, :month, :limit_amount)
             ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'month' => $month,
            'limit_amount' => $limitAmount,
        ]);
    }

    /** @return list<array> */
    public function listForMonthWithSpent(int $userId, string $month): array
    {
        $startDate = $month . '-01';
        $endDate = date('Y-m-t', strtotime($startDate));

        $stmt = $this->pdo->prepare(
            'SELECT b.id, b.user_id, b.category_id, b.month, b.limit_amount, c.name AS category_name,
                    COALESCE((
                        SELECT SUM(t.amount)
                        FROM transactions t
                        WHERE t.user_id = b.user_id
                          AND t.category_id = b.category_id
                          AND t.type = \'expense\'
                          AND t.transaction_date BETWEEN :start_date AND :end_date
                    ), 0) AS spent_amount
             FROM budgets b
             JOIN categories c ON c.id = b.category_id
             WHERE b.user_id = :user_id AND b.month = :month
             ORDER BY c.name ASC'
        );
        $stmt->execute([
            'user_id' => $userId,
            'month' => $month,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        return $stmt->fetchAll();
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM budgets WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
