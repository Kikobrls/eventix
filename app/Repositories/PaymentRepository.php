<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

class PaymentRepository extends BaseRepository
{

    public function create(int $orderId, array $data): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payments (order_id, method, provider, reference, amount, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $orderId, $data['method'], $data['provider'] ?? null, $data['reference'] ?? null,
            $data['amount'], $data['status'] ?? 'pending', $data['notes'] ?? null,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, o.code AS order_code, o.customer_name, o.customer_email, o.total AS order_total
             FROM payments p JOIN orders o ON o.id = p.order_id WHERE p.id = ?'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function latestByOrder(int $orderId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$orderId]);
        return $stmt->fetch() ?: null;
    }

    public function findByOrder(int $orderId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC');
        $stmt->execute([$orderId]);
        return $stmt->fetchAll();
    }

    public function addProof(int $paymentId, array $file): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payment_proofs (payment_id, file_path, original_name, mime, size) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$paymentId, $file['path'], $file['name'], $file['mime'], $file['size']]);
        return (int) $this->pdo->lastInsertId();
    }

    public function proofs(int $paymentId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payment_proofs WHERE payment_id = ? ORDER BY id DESC');
        $stmt->execute([$paymentId]);
        return $stmt->fetchAll();
    }

    public function proofById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payment_proofs WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public function pending(): array
    {
        return $this->pdo->query(
            "SELECT p.*, o.code AS order_code, o.customer_name, o.customer_email, o.total AS order_total,
                (SELECT COUNT(*) FROM payment_proofs pp WHERE pp.payment_id = p.id) AS proof_count
             FROM payments p JOIN orders o ON o.id = p.order_id
             WHERE p.status IN ('waiting_verification','pending') AND p.method = 'manual'
             ORDER BY p.updated_at DESC"
        )->fetchAll();
    }

    public function findAllWithOrder(): array
    {
        return $this->pdo->query(
            "SELECT p.*, o.code AS order_code, o.customer_name, o.customer_email, o.total AS order_total
             FROM payments p JOIN orders o ON o.id = p.order_id
             ORDER BY p.created_at DESC LIMIT 200"
        )->fetchAll();
    }

    public function updateStatus(int $id, string $status, ?int $verifiedBy = null, ?string $notes = null): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE payments SET status = ?, verified_by = ?, verified_at = NOW(), notes = COALESCE(?, notes),
             paid_at = CASE WHEN ? = \'paid\' THEN NOW() ELSE paid_at END
             WHERE id = ?'
        );
        $stmt->execute([$status, $verifiedBy, $notes, $status, $id]);
    }

    public function findByReference(string $reference): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM payments WHERE reference = ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$reference]);
        return $stmt->fetch() ?: null;
    }

    public function updateGatewayMeta(int $id, string $snapToken, string $redirectUrl): void
    {
        $this->execute(
            'UPDATE payments SET snap_token = ?, redirect_url = ? WHERE id = ?',
            [$snapToken, $redirectUrl, $id]
        );
    }

    public function hasOpenGatewayPayment(int $orderId): bool
    {
        return (bool) $this->fetchColumn(
            "SELECT COUNT(*) FROM payments WHERE order_id = ? AND method = 'gateway' AND status = 'pending'",
            [$orderId]
        );
    }

    public function recordWebhook(string $provider, string $externalId, string $payload, ?string $signature, bool $valid): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO payment_webhooks (provider, external_id, payload, signature, is_valid, processed_at)
             VALUES (?, ?, ?, ?, ?, NOW())'
        );
        try {
            $stmt->execute([$provider, $externalId, $payload, $signature, $valid ? 1 : 0]);
            return true;
        } catch (\PDOException $e) {
            if ((string) $e->getCode() === '23000') {
                return false;
            }
            throw $e;
        }
    }

    public function markManuallyPaid(int $id, int $verifiedBy): void
    {
        $this->execute(
            'UPDATE payments SET paid_at = NOW(), verified_by = ?, verified_at = NOW() WHERE id = ?',
            [$verifiedBy, $id]
        );
    }

    public function failPendingForOrder(int $orderId, string $reason): void
    {
        $this->execute(
            "UPDATE payments SET status = 'failed', notes = ? WHERE order_id = ? AND status IN ('pending','waiting_verification')",
            [$reason, $orderId]
        );
    }

    public function refundForOrder(int $orderId): void
    {
        $this->execute(
            "UPDATE payments SET status = 'refunded' WHERE order_id = ? AND status = 'paid'",
            [$orderId]
        );
    }

    public function markOrderTicketIssued(int $orderId): void
    {
        $this->pdo->prepare('UPDATE orders SET notes = CONCAT(COALESCE(notes, ""), " [ticket-issued]") WHERE id = ?')
            ->execute([$orderId]);
    }
}
