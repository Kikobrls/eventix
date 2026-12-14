<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class CheckInRepository extends BaseRepository
{

    public function record(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO check_ins (ticket_id, event_id, officer_id, result, notes, ip) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['ticket_id'], $data['event_id'], $data['officer_id'], $data['result'],
            $data['notes'] ?? null, $data['ip'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function recent(int $limit = 20, ?int $eventId = null): array
    {
        $sql = 'SELECT c.*, t.code AS ticket_code, t.attendee_name, e.title AS event_title, u.name AS officer_name
                FROM check_ins c
                LEFT JOIN tickets t ON t.id = c.ticket_id
                LEFT JOIN events e ON e.id = c.event_id
                JOIN users u ON u.id = c.officer_id';
        $params = [];
        if ($eventId) {
            $sql .= ' WHERE c.event_id = ?';
            $params[] = $eventId;
        }
        $sql .= ' ORDER BY c.checked_at DESC LIMIT ?';
        $stmt = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $stmt->bindValue($index++, $param);
        }
        $stmt->bindValue($index, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countToday(?int $eventId = null): int
    {
        $sql = "SELECT COUNT(*) FROM check_ins WHERE DATE(checked_at) = CURDATE() AND result = 'valid'";
        $params = [];
        if ($eventId) {
            $sql .= ' AND event_id = ?';
            $params[] = $eventId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function recentForOfficer(int $officerId, int $limit = 20, ?int $eventId = null): array
    {
        $sql = 'SELECT c.*, t.code AS ticket_code, t.attendee_name, e.title AS event_title, u.name AS officer_name
                FROM check_ins c
                JOIN event_officers eo ON eo.event_id = c.event_id AND eo.user_id = ?
                LEFT JOIN tickets t ON t.id = c.ticket_id
                LEFT JOIN events e ON e.id = c.event_id
                JOIN users u ON u.id = c.officer_id';
        $params = [$officerId];
        if ($eventId) {
            $sql .= ' WHERE c.event_id = ?';
            $params[] = $eventId;
        }
        $sql .= ' ORDER BY c.checked_at DESC LIMIT ?';
        $stmt = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $stmt->bindValue($index++, $param, PDO::PARAM_INT);
        }
        $stmt->bindValue($index, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countTodayForOfficer(int $officerId, ?int $eventId = null): int
    {
        $sql = "SELECT COUNT(*) FROM check_ins c
                JOIN event_officers eo ON eo.event_id = c.event_id AND eo.user_id = ?
                WHERE DATE(c.checked_at) = CURDATE() AND c.result = 'valid'";
        $params = [$officerId];
        if ($eventId) {
            $sql .= ' AND c.event_id = ?';
            $params[] = $eventId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }
}
