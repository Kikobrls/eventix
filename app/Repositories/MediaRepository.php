<?php

declare(strict_types=1);

namespace App\Repositories;

class MediaRepository extends BaseRepository
{
    /** @param array<string,mixed> $data */
    public function create(array $data): int
    {
        $this->execute(
            'INSERT INTO media (public_id, url, resource_type, format, bytes, width, height, duration, original_name, folder, uploaded_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['public_id'],
                $data['url'],
                $data['resource_type'],
                $data['format'] ?? null,
                (int) ($data['bytes'] ?? 0),
                $data['width'] ?? null,
                $data['height'] ?? null,
                $data['duration'] ?? null,
                $data['original_name'] ?? null,
                $data['folder'] ?? null,
                $data['uploaded_by'] ?? null,
            ]
        );
        return (int) $this->pdo->lastInsertId();
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        return $this->fetchOne('SELECT * FROM media WHERE id = ?', [$id]);
    }

    /**
     * @param array<string,mixed> $filters resource_type, q
     * @return array<int, array<string,mixed>>
     */
    public function paginate(array $filters, int $limit = 24, int $offset = 0): array
    {
        [$where, $params] = $this->buildFilters($filters);
        $params[] = $limit;
        $params[] = $offset;
        return $this->fetchAll(
            'SELECT * FROM media' . $where . ' ORDER BY id DESC LIMIT ? OFFSET ?',
            $params
        );
    }

    /** @param array<string,mixed> $filters */
    public function count(array $filters = []): int
    {
        [$where, $params] = $this->buildFilters($filters);
        return (int) $this->fetchColumn('SELECT COUNT(*) FROM media' . $where, $params);
    }

    public function totalBytes(): int
    {
        return (int) $this->fetchColumn('SELECT COALESCE(SUM(bytes),0) FROM media');
    }

    public function delete(int $id): void
    {
        $this->execute('DELETE FROM media WHERE id = ?', [$id]);
    }

    /** @return array<int, array<string,mixed>> */
    public function forEvent(int $eventId): array
    {
        return $this->fetchAll(
            'SELECT m.*, em.sort_order FROM event_media em
             JOIN media m ON m.id = em.media_id
             WHERE em.event_id = ?
             ORDER BY em.sort_order ASC, em.id ASC',
            [$eventId]
        );
    }

    /** @return array<int,int> */
    public function attachedIds(int $eventId): array
    {
        $rows = $this->fetchAll('SELECT media_id FROM event_media WHERE event_id = ?', [$eventId]);
        return array_map(static fn (array $row): int => (int) $row['media_id'], $rows);
    }

    public function attach(int $eventId, int $mediaId): bool
    {
        if (!$this->fetchOne('SELECT id FROM event_media WHERE event_id = ? AND media_id = ?', [$eventId, $mediaId])) {
            $order = (int) $this->fetchColumn(
                'SELECT COALESCE(MAX(sort_order),0) + 1 FROM event_media WHERE event_id = ?',
                [$eventId]
            );
            $this->execute(
                'INSERT INTO event_media (event_id, media_id, sort_order) VALUES (?, ?, ?)',
                [$eventId, $mediaId, $order]
            );
            return true;
        }
        return false;
    }

    public function detach(int $eventId, int $mediaId): void
    {
        $this->execute('DELETE FROM event_media WHERE event_id = ? AND media_id = ?', [$eventId, $mediaId]);
    }

    public function attachedCount(int $eventId): int
    {
        return (int) $this->fetchColumn('SELECT COUNT(*) FROM event_media WHERE event_id = ?', [$eventId]);
    }

    /**
     * @param array<string,mixed> $filters
     * @return array{0:string,1:array<int,mixed>}
     */
    private function buildFilters(array $filters): array
    {
        $where = ' WHERE 1=1';
        $params = [];
        if (in_array($filters['resource_type'] ?? '', ['image', 'video'], true)) {
            $where .= ' AND resource_type = ?';
            $params[] = $filters['resource_type'];
        }
        if (!empty($filters['q'])) {
            $where .= ' AND original_name LIKE ?';
            $params[] = '%' . $filters['q'] . '%';
        }
        return [$where, $params];
    }
}
