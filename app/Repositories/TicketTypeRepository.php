<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\TicketType;
use PDO;

class TicketTypeRepository extends BaseRepository
{

    public function find(int $id): ?TicketType
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ticket_types WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? TicketType::fromRow($row) : null;
    }

    public function findForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ticket_types WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function byEvent(int $eventId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM ticket_types WHERE event_id = ? ORDER BY sort_order ASC, id ASC');
        $stmt->execute([$eventId]);
        return $stmt->fetchAll();
    }

    /**
     * Ticket types for an event including the quantity currently reserved
     * by unpaid orders, mapped to TicketType models.
     *
     * @return TicketType[]
     */
    public function byEventWithReserved(int $eventId, bool $onlyActive = false): array
    {
        $reservedSql = "COALESCE((
            SELECT SUM(oi.qty) FROM order_items oi
            JOIN orders o ON o.id = oi.order_id
            WHERE oi.ticket_type_id = t.id
              AND o.status IN ('pending','awaiting_verification')
              AND (o.expires_at IS NULL OR o.expires_at > NOW())
        ), 0) AS reserved";

        $sql = "SELECT t.*, {$reservedSql} FROM ticket_types t WHERE t.event_id = ?";
        if ($onlyActive) {
            $sql .= ' AND t.is_active = 1';
        }
        $sql .= ' ORDER BY t.sort_order ASC, t.id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$eventId]);
        return array_map([TicketType::class, 'fromRow'], $stmt->fetchAll());
    }

    public function incrementSold(int $id, int $qty): void
    {
        $this->execute('UPDATE ticket_types SET sold = sold + ? WHERE id = ?', [$qty, $id]);
    }

    public function decrementSold(int $id, int $qty): void
    {
        $this->execute('UPDATE ticket_types SET sold = GREATEST(0, sold - ?) WHERE id = ?', [$qty, $id]);
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO ticket_types (event_id, name, description, price, quota, min_per_order, max_per_order, sales_start, sales_end, is_active, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['event_id'], $data['name'], $data['description'], $data['price'], $data['quota'],
            $data['min_per_order'], $data['max_per_order'], $data['sales_start'], $data['sales_end'],
            $data['is_active'], $data['sort_order'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE ticket_types SET name = ?, description = ?, price = ?, quota = ?, min_per_order = ?, max_per_order = ?, sales_start = ?, sales_end = ?, is_active = ?, sort_order = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['name'], $data['description'], $data['price'], $data['quota'], $data['min_per_order'],
            $data['max_per_order'], $data['sales_start'], $data['sales_end'], $data['is_active'], $data['sort_order'], $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM order_items WHERE ticket_type_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }
        $this->pdo->prepare('DELETE FROM ticket_types WHERE id = ?')->execute([$id]);
        return true;
    }

    public function reservedQty(int $ticketTypeId): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COALESCE(SUM(oi.qty),0) FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             WHERE oi.ticket_type_id = ?
               AND o.status IN ('pending','awaiting_verification')
               AND (o.expires_at IS NULL OR o.expires_at > NOW())"
        );
        $stmt->execute([$ticketTypeId]);
        return (int) $stmt->fetchColumn();
    }
}
