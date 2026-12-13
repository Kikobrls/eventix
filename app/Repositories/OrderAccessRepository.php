<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class OrderAccessRepository extends BaseRepository
{

    public function issue(int $orderId, string $email): string
    {
        $this->pdo->prepare('DELETE FROM order_access_tokens WHERE order_id = ?')->execute([$orderId]);
        $token = bin2hex(random_bytes(32));
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_access_tokens (order_id, email, token, expires_at) VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))'
        );
        $stmt->execute([$orderId, $email, $token]);
        return $token;
    }

    public function consume(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM order_access_tokens WHERE token = ? AND expires_at > NOW() LIMIT 1'
        );
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public function markUsed(int $id): void
    {
        $this->pdo->prepare('UPDATE order_access_tokens SET used_at = NOW() WHERE id = ?')->execute([$id]);
    }
}
