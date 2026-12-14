<?php

declare(strict_types=1);

namespace App\Repositories;

class RefundRepository extends BaseRepository
{
    public function create(int $orderId, ?int $paymentId, float $amount, string $reason, int $processedBy, string $status = 'requested'): int
    {
        $this->execute(
            'INSERT INTO refunds (order_id, payment_id, amount, reason, status, processed_by, processed_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$orderId, $paymentId, $amount, $reason, $status, $processedBy, in_array($status, ['completed', 'rejected'], true) ? date('Y-m-d H:i:s') : null]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        return $this->fetchOne(
            'SELECT r.*, o.code AS order_code, o.customer_name, o.customer_email, o.total AS order_total,
                    u.name AS processed_by_name
             FROM refunds r
             JOIN orders o ON o.id = r.order_id
             LEFT JOIN users u ON u.id = r.processed_by
             WHERE r.id = ?',
            [$id]
        );
    }

    public function byOrder(int $orderId): array
    {
        return $this->fetchAll(
            'SELECT r.*, u.name AS processed_by_name
             FROM refunds r LEFT JOIN users u ON u.id = r.processed_by
             WHERE r.order_id = ? ORDER BY r.created_at DESC, r.id DESC',
            [$orderId]
        );
    }

    public function all(?string $status = null, int $limit = 200): array
    {
        $sql = 'SELECT r.*, o.code AS order_code, o.customer_name, o.customer_email, o.total AS order_total,
                       u.name AS processed_by_name
                FROM refunds r
                JOIN orders o ON o.id = r.order_id
                LEFT JOIN users u ON u.id = r.processed_by';
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE r.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC LIMIT ?';
        $params[] = $limit;

        $stmt = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $stmt->bindValue($index++, $param, is_int($param) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function updateStatus(int $id, string $status, int $processedBy): void
    {
        $this->execute(
            'UPDATE refunds SET status = ?, processed_by = ?, processed_at = NOW() WHERE id = ?',
            [$status, $processedBy, $id]
        );
    }

    public function hasRefund(int $orderId): bool
    {
        return (bool) $this->fetchColumn(
            "SELECT COUNT(*) FROM refunds WHERE order_id = ? AND status IN ('requested','approved','completed')",
            [$orderId]
        );
    }
}
