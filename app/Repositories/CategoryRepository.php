<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class CategoryRepository extends BaseRepository
{

    public function all(bool $onlyActive = false): array
    {
        $sql = 'SELECT c.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = c.id AND e.deleted_at IS NULL) AS event_count
                FROM event_categories c';
        if ($onlyActive) {
            $sql .= ' WHERE c.is_active = 1';
        }
        $sql .= ' ORDER BY c.name ASC';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM event_categories WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function create(string $name, string $slug, ?string $description, bool $active): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO event_categories (name, slug, description, is_active) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $slug, $description, $active ? 1 : 0]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, string $name, string $slug, ?string $description, bool $active): void
    {
        $stmt = $this->pdo->prepare('UPDATE event_categories SET name = ?, slug = ?, description = ?, is_active = ? WHERE id = ?');
        $stmt->execute([$name, $slug, $description, $active ? 1 : 0, $id]);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM events WHERE category_id = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            return false;
        }
        $this->pdo->prepare('DELETE FROM event_categories WHERE id = ?')->execute([$id]);
        return true;
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM event_categories WHERE slug = ?';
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
