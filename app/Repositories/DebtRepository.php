<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class DebtRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByIdForUser(int $id, int $userId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM debts WHERE id = :id AND user_id = :user_id LIMIT 1';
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
            "SELECT * FROM debts WHERE user_id = :user_id ORDER BY FIELD(status, 'open', 'partial', 'settled'), due_date ASC, id DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO debts (user_id, person_name, type, principal_amount, paid_amount, due_date, note, status)
             VALUES (:user_id, :person_name, :type, :principal_amount, 0, :due_date, :note, \'open\')'
        );
        $stmt->execute([
            'user_id' => $userId,
            'person_name' => $data['person_name'],
            'type' => $data['type'],
            'principal_amount' => $data['principal_amount'],
            'due_date' => $data['due_date'],
            'note' => $data['note'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updatePaid(int $id, int $paidAmount, string $status): void
    {
        $stmt = $this->pdo->prepare('UPDATE debts SET paid_amount = :paid, status = :status WHERE id = :id');
        $stmt->execute(['id' => $id, 'paid' => $paidAmount, 'status' => $status]);
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM debts WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
