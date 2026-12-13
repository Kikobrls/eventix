<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Order;
use PDO;

class OrderRepository extends BaseRepository
{

    public function find(int $id): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    public function findByCode(string $code): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    public function items(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT oi.*, t.description AS type_description
             FROM order_items oi JOIN ticket_types t ON t.id = oi.ticket_type_id
             WHERE oi.order_id = ? ORDER BY oi.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO orders (code, event_id, user_id, customer_name, customer_email, customer_phone, channel, status, subtotal, service_fee, total, payment_method, expires_at, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['code'], $data['event_id'], $data['user_id'], $data['customer_name'], $data['customer_email'],
            $data['customer_phone'], $data['channel'], $data['status'], $data['subtotal'], $data['service_fee'],
            $data['total'], $data['payment_method'], $data['expires_at'], $data['notes'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function addItem(int $orderId, array $item): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO order_items (order_id, ticket_type_id, ticket_name, unit_price, qty, line_total)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId, $item['ticket_type_id'], $item['ticket_name'], $item['unit_price'], $item['qty'], $item['line_total'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateStatus(int $id, string $status): void
    {
        $this->pdo->prepare('UPDATE orders SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public function markPaid(int $id): void
    {
        $this->pdo->prepare("UPDATE orders SET status = 'paid', paid_at = NOW() WHERE id = ? AND status <> 'paid'")->execute([$id]);
    }

    public function list(array $filters = [], int $limit = 20, int $offset = 0): array
    {
        [$where, $params] = $this->buildFilters($filters);
        $sql = "SELECT o.*, e.title AS event_title,
                    (SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi WHERE oi.order_id = o.id) AS total_qty
                FROM orders o JOIN events e ON e.id = o.event_id
                WHERE {$where}
                ORDER BY o.created_at DESC
                LIMIT ? OFFSET ?";
        $stmt = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $stmt->bindValue($index++, $param);
        }
        $stmt->bindValue($index++, $limit, PDO::PARAM_INT);
        $stmt->bindValue($index, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function count(array $filters = []): int
    {
        [$where, $params] = $this->buildFilters($filters);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders o JOIN events e ON e.id = o.event_id WHERE {$where}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function buildFilters(array $filters): array
    {
        $where = '1=1';
        $params = [];
        if (!empty($filters['status'])) {
            $where .= ' AND o.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['event_id'])) {
            $where .= ' AND o.event_id = ?';
            $params[] = (int) $filters['event_id'];
        }
        if (!empty($filters['channel'])) {
            $where .= ' AND o.channel = ?';
            $params[] = $filters['channel'];
        }
        if (!empty($filters['user_id'])) {
            $where .= ' AND o.user_id = ?';
            $params[] = (int) $filters['user_id'];
        }
        if (!empty($filters['q'])) {
            $where .= ' AND (o.code LIKE ? OR o.customer_name LIKE ? OR o.customer_email LIKE ?)';
            $needle = '%' . $filters['q'] . '%';
            array_push($params, $needle, $needle, $needle);
        }
        if (!empty($filters['from'])) {
            $where .= ' AND DATE(o.created_at) >= ?';
            $params[] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $where .= ' AND DATE(o.created_at) <= ?';
            $params[] = $filters['to'];
        }
        return [$where, $params];
    }

    public function recent(int $limit = 8): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, e.title AS event_title FROM orders o JOIN events e ON e.id = o.event_id
             ORDER BY o.created_at DESC LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function expireOverdue(): int
    {
        $stmt = $this->pdo->prepare(
            "UPDATE orders SET status = 'expired'
             WHERE status = 'pending' AND expires_at IS NOT NULL AND expires_at < NOW()"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    public function customers(string $search = '', int $limit = 200): array
    {
        $sql = "SELECT customer_name, customer_email, customer_phone,
                    COUNT(*) AS order_count, SUM(CASE WHEN status = 'paid' THEN total ELSE 0 END) AS total_spent,
                    MAX(created_at) AS last_order_at
                FROM orders";
        $params = [];
        if ($search !== '') {
            $sql .= ' WHERE customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?';
            $needle = '%' . $search . '%';
            $params = [$needle, $needle, $needle];
        }
        $sql .= ' GROUP BY customer_email, customer_name, customer_phone ORDER BY last_order_at DESC LIMIT ?';
        $stmt = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $stmt->bindValue($index++, $param);
        }
        $stmt->bindValue($index, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findByCodeAndEmail(string $code, string $email): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE code = ? AND customer_email = ? LIMIT 1');
        $stmt->execute([$code, $email]);
        $row = $stmt->fetch();
        return $row ? Order::fromRow($row) : null;
    }

    public function cashierTodayRevenue(int $userId): float
    {
        return (float) $this->fetchColumn(
            "SELECT COALESCE(SUM(total),0) FROM orders WHERE user_id = ? AND channel = 'offline' AND status = 'paid' AND DATE(paid_at) = CURDATE()",
            [$userId]
        );
    }

    public function cashierTodayCount(int $userId): int
    {
        return (int) $this->fetchColumn(
            "SELECT COUNT(*) FROM orders WHERE user_id = ? AND channel = 'offline' AND DATE(created_at) = CURDATE()",
            [$userId]
        );
    }

    public function forCashier(int $userId, int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, e.title AS event_title,
                (SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi WHERE oi.order_id = o.id) AS total_qty
             FROM orders o JOIN events e ON e.id = o.event_id
             WHERE o.user_id = ? ORDER BY o.created_at DESC LIMIT ?"
        );
        $stmt->bindValue(1, $userId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
