<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class GoalRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByIdForUser(int $id, int $userId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM savings_goals WHERE id = :id AND user_id = :user_id LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return list<array> */
    public function listForUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT * FROM savings_goals WHERE user_id = :user_id ORDER BY FIELD(status, 'active', 'paused', 'completed'), id DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function sumCurrentAmount(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(current_amount), 0) FROM savings_goals WHERE user_id = :user_id');
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(int $userId, string $name, int $targetAmount, ?string $targetDate): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO savings_goals (user_id, name, target_amount, current_amount, target_date, status)
             VALUES (:user_id, :name, :target_amount, 0, :target_date, \'active\')'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'target_amount' => $targetAmount,
            'target_date' => $targetDate,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateProgress(int $id, int $currentAmount, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE savings_goals SET current_amount = :amount, status = :status WHERE id = :id');
        $stmt->execute(['id' => $id, 'amount' => $currentAmount, 'status' => $status]);
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM savings_goals WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
