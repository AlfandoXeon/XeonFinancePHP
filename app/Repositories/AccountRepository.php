<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AccountRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByIdForUser(int $accountId, int $userId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM accounts WHERE id = :id AND user_id = :user_id LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $accountId, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * Lock multiple accounts in deterministic ascending ID order to prevent deadlocks.
     * @param list<int> $ids
     * @return array<int, array>
     */
    public function lockManyForUser(array $ids, int $userId): array
    {
        $unique = array_values(array_unique(array_map('intval', $ids)));
        sort($unique);
        if ($unique === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($unique), '?'));
        $sql = "SELECT * FROM accounts WHERE user_id = ? AND id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge([$userId], $unique));

        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['id']] = $row;
        }
        return $result;
    }

    /** @return list<array> */
    public function listForUser(int $userId, bool $includeArchived = false): array
    {
        $sql = 'SELECT * FROM accounts WHERE user_id = :user_id';
        if (!$includeArchived) {
            $sql .= ' AND is_archived = 0';
        }
        $sql .= ' ORDER BY is_archived ASC, id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function sumActiveBalance(int $userId): int
    {
        $stmt = $this->pdo->prepare('SELECT COALESCE(SUM(current_balance), 0) FROM accounts WHERE user_id = :user_id AND is_archived = 0');
        $stmt->execute(['user_id' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public function create(int $userId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO accounts (user_id, name, type, institution, account_number_last4, initial_balance, current_balance, accent_color)
             VALUES (:user_id, :name, :type, :institution, :last4, :initial_balance, :current_balance, :accent_color)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $data['name'],
            'type' => $data['type'],
            'institution' => $data['institution'],
            'last4' => $data['account_number_last4'],
            'initial_balance' => $data['initial_balance'],
            'current_balance' => $data['initial_balance'],
            'accent_color' => $data['accent_color'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateMeta(int $accountId, int $userId, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE accounts
             SET name = :name, type = :type, institution = :institution, account_number_last4 = :last4, accent_color = :accent_color
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $accountId,
            'user_id' => $userId,
            'name' => $data['name'],
            'type' => $data['type'],
            'institution' => $data['institution'],
            'last4' => $data['account_number_last4'],
            'accent_color' => $data['accent_color'],
        ]);
    }

    public function updateBalance(int $accountId, int $newBalance): void
    {
        $stmt = $this->pdo->prepare('UPDATE accounts SET current_balance = :balance WHERE id = :id');
        $stmt->execute(['id' => $accountId, 'balance' => $newBalance]);
    }

    public function setArchived(int $accountId, int $userId, bool $archived): void
    {
        $stmt = $this->pdo->prepare('UPDATE accounts SET is_archived = :archived WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $accountId, 'user_id' => $userId, 'archived' => $archived ? 1 : 0]);
    }
}
