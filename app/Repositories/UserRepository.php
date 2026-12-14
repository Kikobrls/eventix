<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class UserRepository extends BaseRepository
{

    public function all(): array
    {
        return $this->pdo->query(
            'SELECT u.*, r.name AS role, r.label AS role_label
             FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.name ASC'
        )->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, r.name AS role, r.label AS role_label
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, r.name AS role, r.label AS role_label
             FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch() ?: null;
    }

    public function roles(): array
    {
        return $this->pdo->query('SELECT * FROM roles ORDER BY id ASC')->fetchAll();
    }

    public function roleId(string $name): int
    {
        $stmt = $this->pdo->prepare('SELECT id FROM roles WHERE name = ?');
        $stmt->execute([$name]);
        return (int) $stmt->fetchColumn();
    }

    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO users (role_id, name, email, password_hash, phone, avatar, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['role_id'], $data['name'], $data['email'], password_hash($data['password'], PASSWORD_DEFAULT),
            $data['phone'], $data['avatar'], $data['is_active'],
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $sql = 'UPDATE users SET role_id = ?, name = ?, email = ?, phone = ?, avatar = ?, is_active = ?';
        $params = [$data['role_id'], $data['name'], $data['email'], $data['phone'], $data['avatar'], $data['is_active']];
        if (!empty($data['password'])) {
            $sql .= ', password_hash = ?';
            $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = ?';
        $params[] = $id;
        $this->pdo->prepare($sql)->execute($params);
    }

    public function touchLastLogin(int $id): void
    {
        $this->execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    public function updateProfile(int $id, string $name, string $email, ?string $phone, ?string $avatar): void
    {
        $this->execute(
            'UPDATE users SET name = ?, email = ?, phone = ?, avatar = ? WHERE id = ?',
            [$name, $email, $phone, $avatar, $id]
        );
    }

    public function setActive(int $id, bool $active): void
    {
        $this->pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$active ? 1 : 0, $id]);
    }

    public function emailExists(string $email, ?int $exceptId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = ?';
        $params = [$email];
        if ($exceptId) {
            $sql .= ' AND id <> ?';
            $params[] = $exceptId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function setResetToken(int $id, string $token, string $expiresAt): void
    {
        $this->pdo->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?')
            ->execute([$token, $expiresAt, $id]);
    }

    public function findByResetToken(string $token): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM users WHERE reset_token = ? AND reset_expires_at > NOW() LIMIT 1');
        $stmt->execute([$token]);
        return $stmt->fetch() ?: null;
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->pdo->prepare('UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    public function assignedEventIds(int $userId): array
    {
        $rows = $this->fetchAll('SELECT event_id FROM event_officers WHERE user_id = ?', [$userId]);
        return array_map(static fn ($row) => (int) $row['event_id'], $rows);
    }

    public function saveEventAssignments(int $userId, array $eventIds): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->execute('DELETE FROM event_officers WHERE user_id = ?', [$userId]);
            $stmt = $this->pdo->prepare('INSERT IGNORE INTO event_officers (event_id, user_id) VALUES (?, ?)');
            foreach (array_unique(array_map('intval', $eventIds)) as $eventId) {
                if ($eventId > 0) {
                    $stmt->execute([$eventId, $userId]);
                }
            }
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
