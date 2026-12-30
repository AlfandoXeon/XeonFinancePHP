<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

final class RateLimiter
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly int $maxAttempts = 5,
        private readonly int $windowSeconds = 900
    ) {
    }

    public function isLimited(string $key): bool
    {
        $cutoff = time() - $this->windowSeconds;
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM login_attempts WHERE key_hash = :key_hash AND attempted_at >= :cutoff'
        );
        $stmt->execute([
            'key_hash' => hash('sha256', $key),
            'cutoff' => $cutoff,
        ]);
        return (int) $stmt->fetchColumn() >= $this->maxAttempts;
    }

    public function hit(string $key): void
    {
        $now = time();
        $stmt = $this->pdo->prepare(
            'INSERT INTO login_attempts (key_hash, attempted_at) VALUES (:key_hash, :attempted_at)'
        );
        $stmt->execute([
            'key_hash' => hash('sha256', $key),
            'attempted_at' => $now,
        ]);

        // Opportunistic cleanup of expired rows
        $cleanup = $this->pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :cutoff');
        $cleanup->execute(['cutoff' => $now - $this->windowSeconds]);
    }

    public function clear(string $key): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM login_attempts WHERE key_hash = :key_hash');
        $stmt->execute(['key_hash' => hash('sha256', $key)]);
    }
}
