<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use App\Repositories\OrderRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\RefundRepository;
use App\Repositories\TicketRepository;
use App\Repositories\TicketTypeRepository;
use RuntimeException;

/**
 * Full-order refund workflow with an auditable history:
 * requested -> approved -> completed, or requested -> rejected.
 */
class RefundService
{
    private RefundRepository $refunds;
    private OrderRepository $orders;
    private PaymentRepository $payments;
    private TicketRepository $tickets;
    private TicketTypeRepository $types;

    public function __construct()
    {
        $this->refunds = new RefundRepository();
        $this->orders = new OrderRepository();
        $this->payments = new PaymentRepository();
        $this->tickets = new TicketRepository();
        $this->types = new TicketTypeRepository();
    }

    public function request(int $orderId, string $reason, ?int $userId = null): int
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Alasan refund wajib diisi.');
        }
        if (mb_strlen($reason) > 255) {
            throw new RuntimeException('Alasan refund maksimal 255 karakter.');
        }

        $order = $this->orders->find($orderId);
        if (!$order) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($order->status !== 'paid') {
            throw new RuntimeException('Refund hanya dapat diproses untuk pesanan lunas.');
        }
        if ($this->refunds->hasRefund($orderId)) {
            throw new RuntimeException('Pesanan ini sudah memiliki pengajuan refund.');
        }
        if ($this->tickets->hasUsedForOrder($orderId)) {
            throw new RuntimeException('Refund tidak dapat diproses karena sudah ada tiket yang digunakan.');
        }

        $payment = $this->payments->latestByOrder($orderId);
        $refundId = $this->refunds->create(
            $orderId,
            $payment ? (int) $payment['id'] : null,
            $order->total,
            $reason,
            (int) ($userId ?? Auth::id() ?? 0)
        );

        (new ActivityService())->record(
            $userId,
            'refund.requested',
            'Refund pesanan ' . $order->code . ' diajukan sebesar ' . money($order->total) . ': ' . $reason
        );

        return $refundId;
    }

    public function approve(int $refundId, ?int $userId = null): void
    {
        $refund = $this->requireStatus($refundId, ['requested']);
        $this->refunds->updateStatus($refundId, 'approved', (int) ($userId ?? Auth::id() ?? 0));
        (new ActivityService())->record(
            $userId,
            'refund.approved',
            'Refund pesanan ' . $refund['order_code'] . ' disetujui'
        );
    }

    public function reject(int $refundId, ?int $userId = null): void
    {
        $refund = $this->requireStatus($refundId, ['requested', 'approved']);
        $this->refunds->updateStatus($refundId, 'rejected', (int) ($userId ?? Auth::id() ?? 0));
        (new ActivityService())->record(
            $userId,
            'refund.rejected',
            'Refund pesanan ' . $refund['order_code'] . ' ditolak'
        );
    }

    public function complete(int $refundId, ?int $userId = null): void
    {
        $refund = $this->requireStatus($refundId, ['approved']);
        $orderId = (int) $refund['order_id'];
        $order = $this->orders->find($orderId);
        if (!$order || $order->status !== 'paid') {
            throw new RuntimeException('Pesanan tidak berada pada status lunas.');
        }
        if ($this->tickets->hasUsedForOrder($orderId)) {
            throw new RuntimeException('Refund tidak dapat diselesaikan karena sudah ada tiket yang digunakan.');
        }

        Database::begin();
        try {
            $this->refunds->updateStatus($refundId, 'completed', (int) ($userId ?? Auth::id() ?? 0));
            $this->orders->updateStatus($orderId, 'refunded');
            $this->payments->refundForOrder($orderId);
            $this->tickets->refundForOrder($orderId);

            foreach ($this->orders->items($orderId) as $item) {
                $this->types->decrementSold((int) $item['ticket_type_id'], (int) $item['qty']);
            }

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollback();
            throw $e;
        }

        (new ActivityService())->record(
            $userId,
            'refund.completed',
            'Refund pesanan ' . $order->code . ' diselesaikan sebesar ' . money($refund['amount'])
        );
    }

    public function orderRefunds(int $orderId): array
    {
        return $this->refunds->byOrder($orderId);
    }

    public function canRequest(int $orderId): bool
    {
        $order = $this->orders->find($orderId);
        return $order !== null
            && $order->status === 'paid'
            && !$this->refunds->hasRefund($orderId)
            && !$this->tickets->hasUsedForOrder($orderId);
    }

    private function requireStatus(int $refundId, array $allowed): array
    {
        $refund = $this->refunds->find($refundId);
        if (!$refund) {
            throw new RuntimeException('Data refund tidak ditemukan.');
        }
        if (!in_array($refund['status'], $allowed, true)) {
            throw new RuntimeException('Refund berstatus ' . $refund['status'] . ' tidak dapat diproses pada tahap ini.');
        }
        return $refund;
    }
}
