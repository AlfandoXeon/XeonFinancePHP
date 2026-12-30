<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoryRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, is_default FROM categories WHERE id = :id AND user_id = :user_id LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function findByNameAndType(int $userId, string $name, string $type): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, is_default FROM categories WHERE user_id = :user_id AND name = :name AND type = :type LIMIT 1'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
        ]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /** @return list<array> */
    public function listByUser(int $userId, ?string $type = null): array
    {
        if ($type !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT id, user_id, name, type, is_default FROM categories WHERE user_id = :user_id AND type = :type ORDER BY is_default DESC, name ASC'
            );
            $stmt->execute(['user_id' => $userId, 'type' => $type]);
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, is_default FROM categories WHERE user_id = :user_id ORDER BY type ASC, is_default DESC, name ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function create(int $userId, string $name, string $type, bool $isDefault = false): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (user_id, name, type, is_default) VALUES (:user_id, :name, :type, :is_default)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
            'is_default' => $isDefault ? 1 : 0,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteForUser(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM categories WHERE id = :id AND user_id = :user_id AND is_default = 0'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
