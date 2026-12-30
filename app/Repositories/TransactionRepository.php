<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TransactionRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByIdForUser(int $id, int $userId, bool $forUpdate = false): ?array
    {
        $sql = 'SELECT * FROM transactions WHERE id = :id AND user_id = :user_id LIMIT 1';
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO transactions (user_id, account_id, target_account_id, category_id, type, amount, transaction_date, note, reference_type, reference_id)
             VALUES (:user_id, :account_id, :target_account_id, :category_id, :type, :amount, :transaction_date, :note, :reference_type, :reference_id)'
        );
        $stmt->execute([
            'user_id' => $data['user_id'],
            'account_id' => $data['account_id'],
            'target_account_id' => $data['target_account_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'note' => $data['note'] ?? null,
            'reference_type' => $data['reference_type'] ?? 'manual',
            'reference_id' => $data['reference_id'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE transactions
             SET account_id = :account_id,
                 target_account_id = :target_account_id,
                 category_id = :category_id,
                 type = :type,
                 amount = :amount,
                 transaction_date = :transaction_date,
                 note = :note
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'id' => $id,
            'user_id' => $userId,
            'account_id' => $data['account_id'],
            'target_account_id' => $data['target_account_id'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'type' => $data['type'],
            'amount' => $data['amount'],
            'transaction_date' => $data['transaction_date'],
            'note' => $data['note'] ?? null,
        ]);
    }

    public function deleteForUser(int $id, int $userId): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM transactions WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
    }

    /** @return list<array> */
    public function listByReference(int $userId, string $referenceType, int $referenceId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, a.name AS account_name
             FROM transactions t
             JOIN accounts a ON a.id = t.account_id
             WHERE t.user_id = :user_id AND t.reference_type = :ref_type AND t.reference_id = :ref_id
             ORDER BY t.transaction_date DESC, t.id DESC'
        );
        $stmt->execute([
            'user_id' => $userId,
            'ref_type' => $referenceType,
            'ref_id' => $referenceId,
        ]);
        return $stmt->fetchAll();
    }

    /** @return list<array> */
    public function recentForUser(int $userId, int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, a.name AS account_name, ta.name AS target_account_name, c.name AS category_name
             FROM transactions t
             JOIN accounts a ON a.id = t.account_id
             LEFT JOIN accounts ta ON ta.id = t.target_account_id
             LEFT JOIN categories c ON c.id = t.category_id
             WHERE t.user_id = :user_id
             ORDER BY t.transaction_date DESC, t.id DESC
             LIMIT ' . max(1, $limit)
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /** @return array{items: list<array>, total: int, page: int, pages: int} */
    public function listFiltered(int $userId, array $filters, int $page = 1, int $perPage = 20): array
    {
        [$whereSql, $params] = $this->buildFilterClause($userId, $filters);

        $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM transactions t {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $safePage = max(1, min($page, $pages));
        $offset = ($safePage - 1) * $perPage;

        $sql = "SELECT t.*, a.name AS account_name, ta.name AS target_account_name, c.name AS category_name
                FROM transactions t
                JOIN accounts a ON a.id = t.account_id
                LEFT JOIN accounts ta ON ta.id = t.target_account_id
                LEFT JOIN categories c ON c.id = t.category_id
                {$whereSql}
                ORDER BY t.transaction_date DESC, t.id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $safePage,
            'pages' => $pages,
        ];
    }

    /** @return list<array> */
    public function listAllFiltered(int $userId, array $filters): array
    {
        [$whereSql, $params] = $this->buildFilterClause($userId, $filters);
        $sql = "SELECT t.*, a.name AS account_name, ta.name AS target_account_name, c.name AS category_name
                FROM transactions t
                JOIN accounts a ON a.id = t.account_id
                LEFT JOIN accounts ta ON ta.id = t.target_account_id
                LEFT JOIN categories c ON c.id = t.category_id
                {$whereSql}
                ORDER BY t.transaction_date DESC, t.id DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** @return array{0: string, 1: array<string, mixed>} */
    private function buildFilterClause(int $userId, array $filters): array
    {
        $where = ['t.user_id = :user_id'];
        $params = ['user_id' => $userId];

        if (!empty($filters['type']) && in_array($filters['type'], ['income', 'expense', 'transfer', 'adjustment'], true)) {
            $where[] = 't.type = :type';
            $params['type'] = $filters['type'];
        }
        if (!empty($filters['account_id'])) {
            $where[] = '(t.account_id = :acc_id OR t.target_account_id = :acc_id2)';
            $params['acc_id'] = (int) $filters['account_id'];
            $params['acc_id2'] = (int) $filters['account_id'];
        }
        if (!empty($filters['category_id'])) {
            $where[] = 't.category_id = :cat_id';
            $params['cat_id'] = (int) $filters['category_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = 't.transaction_date >= :date_from';
            $params['date_from'] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = 't.transaction_date <= :date_to';
            $params['date_to'] = $filters['date_to'];
        }
        if (!empty($filters['q'])) {
            $where[] = 't.note LIKE :q';
            $params['q'] = '%' . $filters['q'] . '%';
        }

        return ['WHERE ' . implode(' AND ', $where), $params];
    }
}
