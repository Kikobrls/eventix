<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class ActivityRepository extends BaseRepository
{

    public function record(?int $userId, string $action, string $description, ?string $ip): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO activity_logs (user_id, action, description, ip) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, $action, mb_substr($description, 0, 255), $ip]);
    }

    public function recent(int $limit = 50): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT a.*, u.name AS user_name FROM activity_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
