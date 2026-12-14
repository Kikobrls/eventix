<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Ticket;
use PDO;

class TicketRepository extends BaseRepository
{

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tickets (order_id, order_item_id, ticket_type_id, event_id, code, qr_token, attendee_name, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['order_id'], $data['order_item_id'], $data['ticket_type_id'], $data['event_id'],
            $data['code'], $data['qr_token'], $data['attendee_name'], $data['status'] ?? 'valid',
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function byOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, tt.name AS type_name, e.title AS event_title, e.start_date, e.end_date, e.venue_name, e.address, e.city, e.poster
             FROM tickets t
             JOIN ticket_types tt ON tt.id = t.ticket_type_id
             JOIN events e ON e.id = t.event_id
             WHERE t.order_id = ? ORDER BY t.id ASC'
        );
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function findByToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, tt.name AS type_name, e.title AS event_title, e.start_date, e.venue_name,
                o.code AS order_code, o.status AS order_status, o.customer_name
             FROM tickets t
             JOIN ticket_types tt ON tt.id = t.ticket_type_id
             JOIN events e ON e.id = t.event_id
             JOIN orders o ON o.id = t.order_id
             WHERE t.qr_token = ? LIMIT 1 FOR UPDATE'
        );
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM tickets WHERE code = ? LIMIT 1');
        $stmt->execute([$code]);
        return $stmt->fetch() ?: null;
    }

    public function countForOrder(int $orderId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM tickets WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return (int) $stmt->fetchColumn();
    }

    public function markUsed(int $id): bool
    {
        $stmt = $this->pdo->prepare("UPDATE tickets SET status = 'used', used_at = NOW() WHERE id = ? AND status = 'valid'");
        $stmt->execute([$id]);
        return $stmt->rowCount() === 1;
    }

    public function cancelForOrder(int $orderId): void
    {
        $this->pdo->prepare("UPDATE tickets SET status = 'cancelled' WHERE order_id = ? AND status = 'valid'")->execute([$orderId]);
    }

    public function refundForOrder(int $orderId): void
    {
        $this->pdo->prepare("UPDATE tickets SET status = 'refunded' WHERE order_id = ? AND status = 'valid'")->execute([$orderId]);
    }

    public function hasUsedForOrder(int $orderId): bool
    {
        return (bool) $this->fetchColumn(
            "SELECT COUNT(*) FROM tickets WHERE order_id = ? AND status = 'used'",
            [$orderId]
        );
    }

    public function ticketForUser(int $ticketId, int $orderId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.*, tt.name AS type_name, e.title AS event_title, e.start_date, e.end_date, e.venue_name, e.address, e.city
             FROM tickets t
             JOIN ticket_types tt ON tt.id = t.ticket_type_id
             JOIN events e ON e.id = t.event_id
             WHERE t.id = ? AND t.order_id = ?'
        );
        $stmt->execute([$ticketId, $orderId]);
        return $stmt->fetch() ?: null;
    }

    public function statsByEvent(int $eventId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COUNT(*) AS issued,
                SUM(status = 'used') AS used,
                SUM(status = 'valid') AS valid
             FROM tickets WHERE event_id = ?"
        );
        $stmt->execute([$eventId]);
        return $stmt->fetch() ?: ['issued' => 0, 'used' => 0, 'valid' => 0];
    }
}
