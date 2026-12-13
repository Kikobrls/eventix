<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class SettingRepository extends BaseRepository
{
    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        $this->cache = [];
        foreach ($rows as $row) {
            $this->cache[$row['setting_key']] = $row['setting_value'];
        }
        return $this->cache;
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $all = $this->all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function set(string $key, string $value, string $group = 'general'): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO settings (setting_key, setting_value, group_name) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), group_name = VALUES(group_name)'
        );
        $stmt->execute([$key, $value, $group]);
        $this->cache = null;
    }

    public function grouped(): array
    {
        $rows = $this->pdo->query('SELECT * FROM settings ORDER BY group_name ASC, setting_key ASC')->fetchAll();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['group_name']][] = $row;
        }
        return $grouped;
    }
}
