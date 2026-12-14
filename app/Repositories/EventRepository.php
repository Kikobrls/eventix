<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Event;
use PDO;

class EventRepository extends BaseRepository
{

    public function find(int $id): ?Event
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.*, c.name AS category_name FROM events e
             JOIN event_categories c ON c.id = e.category_id
             WHERE e.id = ? AND e.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? Event::fromRow($row) : null;
    }

    public function findBySlug(string $slug): ?Event
    {
        $stmt = $this->pdo->prepare(
            'SELECT e.*, c.name AS category_name FROM events e
             JOIN event_categories c ON c.id = e.category_id
             WHERE e.slug = ? AND e.deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ? Event::fromRow($row) : null;
    }

    public function published(): array
    {
        $rows = $this->pdo->query(
            "SELECT e.*, c.name AS category_name FROM events e
             JOIN event_categories c ON c.id = e.category_id
             WHERE e.deleted_at IS NULL AND e.status IN ('published','ongoing')
             ORDER BY e.start_date ASC"
        )->fetchAll();
        return array_map([Event::class, 'fromRow'], $rows);
    }

    public function featured(int $limit = 6): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT e.*, c.name AS category_name FROM events e
             JOIN event_categories c ON c.id = e.category_id
             WHERE e.deleted_at IS NULL AND e.status IN ('published','ongoing') AND e.is_featured = 1
             ORDER BY e.start_date ASC LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Event::class, 'fromRow'], $stmt->fetchAll());
    }

    public function search(array $filters = [], int $limit = 12, int $offset = 0): array
    {
        [$where, $params] = $this->buildPublicFilters($filters);
        $sql = "SELECT e.*, c.name AS category_name FROM events e
                JOIN event_categories c ON c.id = e.category_id
                WHERE {$where}
                ORDER BY e.start_date ASC
                LIMIT ? OFFSET ?";
        $stmt = $this->pdo->prepare($sql);
        $index = 1;
        foreach ($params as $param) {
            $stmt->bindValue($index++, $param);
        }
        $stmt->bindValue($index++, $limit, PDO::PARAM_INT);
        $stmt->bindValue($index, $offset, PDO::PARAM_INT);
        $stmt->execute();
        return array_map([Event::class, 'fromRow'], $stmt->fetchAll());
    }

    public function countSearch(array $filters = []): int
    {
        [$where, $params] = $this->buildPublicFilters($filters);
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM events e JOIN event_categories c ON c.id = e.category_id WHERE {$where}"
        );
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    private function buildPublicFilters(array $filters): array
    {
        $where = "e.deleted_at IS NULL AND e.status IN ('published','ongoing')";
        $params = [];
        if (!empty($filters['q'])) {
            $where .= ' AND (e.title LIKE ? OR e.city LIKE ? OR e.venue_name LIKE ?)';
            $needle = '%' . $filters['q'] . '%';
            $params[] = $needle;
            $params[] = $needle;
            $params[] = $needle;
        }
        if (!empty($filters['category'])) {
            $where .= ' AND c.slug = ?';
            $params[] = $filters['category'];
        }
        if (!empty($filters['date'])) {
            $where .= ' AND DATE(e.start_date) = ?';
            $params[] = $filters['date'];
        }
        if (!empty($filters['availability']) && $filters['availability'] === 'available') {
            $where .= ' AND EXISTS (
                SELECT 1 FROM ticket_types t
                WHERE t.event_id = e.id AND t.is_active = 1 AND t.quota > t.sold
            )';
        }
        return [$where, $params];
    }

    public function all(array $filters = []): array
    {
        $where = 'e.deleted_at IS NULL';
        $params = [];
        if (!empty($filters['q'])) {
            $where .= ' AND e.title LIKE ?';
            $params[] = '%' . $filters['q'] . '%';
        }
        if (!empty($filters['status'])) {
            $where .= ' AND e.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['category_id'])) {
            $where .= ' AND e.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }
        $stmt = $this->pdo->prepare(
            "SELECT e.*, c.name AS category_name,
                (SELECT COUNT(*) FROM ticket_types t WHERE t.event_id = e.id) AS ticket_type_count,
                (SELECT COALESCE(SUM(o.total),0) FROM orders o WHERE o.event_id = e.id AND o.status = 'paid') AS revenue
             FROM events e
             JOIN event_categories c ON c.id = e.category_id
             WHERE {$where}
             ORDER BY e.start_date DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Events assigned to a check-in officer.
     *
     * @return Event[]
     */
    public function forOfficer(int $userId, bool $publishedOnly = false): array
    {
        $sql = "SELECT e.*, c.name AS category_name FROM events e
                JOIN event_categories c ON c.id = e.category_id
                JOIN event_officers eo ON eo.event_id = e.id AND eo.user_id = ?
                WHERE e.deleted_at IS NULL";
        if ($publishedOnly) {
            $sql .= " AND e.status IN ('published','ongoing')";
        }
        $sql .= ' ORDER BY e.start_date ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return array_map([Event::class, 'fromRow'], $stmt->fetchAll());
    }

    public function isAssignedTo(int $eventId, int $userId): bool
    {
        return (bool) $this->fetchColumn(
            'SELECT COUNT(*) FROM event_officers WHERE event_id = ? AND user_id = ?',
            [$eventId, $userId]
        );
    }

    /**
     * Raw rows for officer-assigned events (history filters).
     */
    public function forOfficerRows(int $userId, bool $publishedOnly = false): array
    {
        $sql = "SELECT e.*, c.name AS category_name FROM events e
                JOIN event_categories c ON c.id = e.category_id
                JOIN event_officers eo ON eo.event_id = e.id AND eo.user_id = ?
                WHERE e.deleted_at IS NULL";
        if ($publishedOnly) {
            $sql .= " AND e.status IN ('published','ongoing')";
        }
        $sql .= ' ORDER BY e.start_date ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO events (category_id, created_by, title, slug, description, poster, venue_name, address, city, organizer, start_date, end_date, sales_start, sales_end, status, is_featured)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['category_id'],
            $data['created_by'],
            $data['title'],
            $data['slug'],
            $data['description'],
            $data['poster'],
            $data['venue_name'],
            $data['address'],
            $data['city'],
            $data['organizer'],
            $data['start_date'],
            $data['end_date'],
            $data['sales_start'],
            $data['sales_end'],
            $data['status'],
            $data['is_featured'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE events SET category_id = ?, title = ?, slug = ?, description = ?, poster = ?, venue_name = ?, address = ?, city = ?, organizer = ?, start_date = ?, end_date = ?, sales_start = ?, sales_end = ?, status = ?, is_featured = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['category_id'],
            $data['title'],
            $data['slug'],
            $data['description'],
            $data['poster'],
            $data['venue_name'],
            $data['address'],
            $data['city'],
            $data['organizer'],
            $data['start_date'],
            $data['end_date'],
            $data['sales_start'],
            $data['sales_end'],
            $data['status'],
            $data['is_featured'],
            $id,
        ]);
    }

    public function setStatus(int $id, string $status): void
    {
        $this->pdo->prepare('UPDATE events SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public function softDelete(int $id): void
    {
        $this->pdo->prepare('UPDATE events SET deleted_at = NOW() WHERE id = ?')->execute([$id]);
    }

    public function hasOrders(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE event_id = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM events WHERE slug = ?';
        $params = [$slug];
        if ($exceptId) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }
}
