<?php

declare(strict_types=1);

namespace App\Repositories;

class EmailLogRepository extends BaseRepository
{
    public function create(?int $orderId, string $toEmail, string $subject, string $body): int
    {
        $this->execute(
            'INSERT INTO email_logs (order_id, to_email, subject, body, status, created_at)
             VALUES (?, ?, ?, ?, ?, NOW())',
            [$orderId, $toEmail, $subject, $body, 'queued']
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function markSent(int $id): void
    {
        $this->execute('UPDATE email_logs SET status = ?, sent_at = NOW() WHERE id = ?', ['sent', $id]);
    }

    public function markFailed(int $id, string $error): void
    {
        $this->execute(
            'UPDATE email_logs SET status = ?, error = ? WHERE id = ?',
            ['failed', mb_substr($error, 0, 500), $id]
        );
    }
}
